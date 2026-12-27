/*!
 * This file is part of the Sonata Project package.
 *
 * (c) Thomas Rabaix <thomas.rabaix@sonata-project.org>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

const ONE_YEAR_IN_SECONDS = 31536000;

jQuery(() => {
  jQuery(document).on('click', '[data-sonata-theme-choice]', (event) => {
    const theme = event.currentTarget.getAttribute('data-sonata-theme-choice');

    document.cookie = `sonata_theme=${theme};path=/;max-age=${ONE_YEAR_IN_SECONDS};samesite=lax`;
    // The server renders the theme, so there is no flash of the previous one
    window.location.reload();
  });
});
