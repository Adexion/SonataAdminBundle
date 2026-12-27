#!/usr/bin/env bash
# Exercises sync-upstream.sh against throwaway repositories, with gh and the asset build stubbed.
set -euo pipefail

SCRIPT="$(cd "$(dirname "$0")" && pwd)/sync-upstream.sh"
ROOT="$(mktemp -d)"
trap 'rm -rf "$ROOT"' EXIT
export GIT_AUTHOR_NAME=t GIT_AUTHOR_EMAIL=t@t GIT_COMMITTER_NAME=t GIT_COMMITTER_EMAIL=t@t

mkdir "$ROOT/bin"
cat > "$ROOT/bin/gh" <<'EOF'
#!/usr/bin/env bash
if [ "$1 $2" = "pr list" ]; then echo "${OPEN_SYNC_PRS:-0}"; else echo "$*" >> "$GH_LOG"; fi
EOF
chmod +x "$ROOT/bin/gh"
export PATH="$ROOT/bin:$PATH"

failures=0
check() {
    if eval "$2"; then echo "ok   $1"; else echo "FAIL $1"; failures=$((failures + 1)); fi
}

commit() { # repo file content
    mkdir -p "$1/$(dirname "$2")"
    echo "$3" > "$1/$2"
    git -C "$1" add -A
    git -C "$1" commit -qm "$2"
}

setup() { # creates upstream, fork (origin) and a work clone under $ROOT/$1
    local dir="$ROOT/$1"
    git init -q -b 4.x "$dir/upstream"
    commit "$dir/upstream" src/a.txt base
    commit "$dir/upstream" src/Resources/public/app.css base
    git clone -q --bare "$dir/upstream" "$dir/origin.git"
    git clone -q "$dir/origin.git" "$dir/work"
    git -C "$dir/work" switch -qc theme
    commit "$dir/work" src/Resources/public/app.css fork-build
    commit "$dir/work" src/b.txt fork
    git -C "$dir/work" push -q origin theme
    git -C "$dir/work" remote add upstream "$dir/upstream"
    export GH_LOG="$dir/gh.log"
    : > "$GH_LOG"
}

run() {
    (cd "$ROOT/$1/work" && TARGET_BRANCH=theme UPSTREAM_BRANCH=4.x \
        BUILD_COMMAND='echo rebuilt > src/Resources/public/app.css' bash "$SCRIPT" > "$ROOT/$1/out.log" 2>&1)
}

origin() { git -C "$ROOT/$1/origin.git" "${@:2}"; }
sync_branch() { origin "$1" for-each-ref --format='%(refname:short)' 'refs/heads/sync/*'; }

setup uptodate
run uptodate
check 'up to date: no branch' '[ -z "$(sync_branch uptodate)" ]'
check 'up to date: no PR' '[ ! -s "$GH_LOG" ]'

setup clean
commit "$ROOT/clean/upstream" src/a.txt changed
target_before="$(origin clean rev-parse theme)"
run clean
branch="$(sync_branch clean)"
check 'clean: mirror branch fast-forwarded' '[ "$(origin clean rev-parse 4.x)" = "$(git -C "$ROOT/clean/upstream" rev-parse 4.x)" ]'
check 'clean: target branch untouched' '[ "$(origin clean rev-parse theme)" = "$target_before" ]'
check 'clean: merge with upstream change' '[ "$(origin clean show "$branch:src/a.txt")" = changed ]'
check 'clean: assets rebuilt' '[ "$(origin clean show "$branch:src/Resources/public/app.css")" = rebuilt ]'
check 'clean: PR to target' 'grep -q "pr create.*--base theme" "$GH_LOG"'

setup assets
commit "$ROOT/assets/upstream" src/Resources/public/app.css upstream-build
run assets
branch="$(sync_branch assets)"
check 'asset conflict: resolved by rebuild' '[ "$(origin assets show "$branch:src/Resources/public/app.css")" = rebuilt ]'
check 'asset conflict: PR to target' 'grep -q "pr create.*--base theme" "$GH_LOG"'

setup conflict
commit "$ROOT/conflict/upstream" src/b.txt upstream
run conflict
branch="$(sync_branch conflict)"
check 'source conflict: branch is plain upstream' '[ "$(origin conflict rev-parse "$branch")" = "$(git -C "$ROOT/conflict/upstream" rev-parse 4.x)" ]'
check 'source conflict: PR names the file' 'grep -q "src/b.txt" "$GH_LOG"'

setup pending
commit "$ROOT/pending/upstream" src/a.txt changed
OPEN_SYNC_PRS=1 run pending
check 'open sync PR: left alone' '[ -z "$(sync_branch pending)" ] && [ ! -s "$GH_LOG" ]'

exit "$failures"
