#!/usr/bin/env bash
# Mirrors the upstream branch into the fork and proposes merging it into the fork's own branch.
# Never pushes to TARGET_BRANCH: it is consumed downstream, so CI and a review come first.
set -euo pipefail

: "${TARGET_BRANCH:?}" "${UPSTREAM_BRANCH:?}"
BUILD_COMMAND="${BUILD_COMMAND:-npm ci --ignore-scripts --no-audit --no-fund && npx encore production}"
ASSETS=src/Resources/public

git fetch -q upstream "$UPSTREAM_BRANCH"
git fetch -q origin "$TARGET_BRANCH"

# Not forced on purpose: it fails if the fork ever gets its own commits on the mirror branch
git push -q origin "refs/remotes/upstream/$UPSTREAM_BRANCH:refs/heads/$UPSTREAM_BRANCH"

if git merge-base --is-ancestor "upstream/$UPSTREAM_BRANCH" "origin/$TARGET_BRANCH"; then
    echo "Already up to date with upstream."
    exit 0
fi

# Someone may be resolving conflicts on an earlier proposal
if [ "$(gh pr list --state open --json headRefName \
    --jq '[.[] | select(.headRefName | startswith("sync/upstream-"))] | length')" != 0 ]; then
    echo "::warning::A sync PR is already open, merge or close it first."
    exit 0
fi

sha="$(git rev-parse --short "upstream/$UPSTREAM_BRANCH")"
branch="sync/upstream-$sha"
title="chore: merge upstream $UPSTREAM_BRANCH ($sha)"
body="Automated sync with sonata-project/SonataAdminBundle. Merge with a merge commit, not squash or rebase."

git switch -qc "$branch" "origin/$TARGET_BRANCH"
git merge -q --no-commit --no-ff "upstream/$UPSTREAM_BRANCH" || true
git rev-parse -q --verify MERGE_HEAD > /dev/null

# Compiled assets always collide and are rebuilt anyway; anything else needs a person
conflicts="$(git diff --name-only --diff-filter=U | grep -v "^$ASSETS/" || true)"

if [ -n "$conflicts" ]; then
    git merge --abort
    git switch -qC "$branch" "upstream/$UPSTREAM_BRANCH"
    body="$body

Conflicts to resolve by hand, then rebuild the assets:
$conflicts"
    echo "::warning::Upstream conflicts with $TARGET_BRANCH, see the PR."
else
    # The build runs third-party code, so it must not see the token
    env -u GH_TOKEN bash -c "$BUILD_COMMAND"
    git add -A "$ASSETS"
    git commit -qm "$title"
fi

git push -q origin "$branch"
gh pr create --base "$TARGET_BRANCH" --head "$branch" --title "$title" --body "$body"
