# Contributing

Thanks for your interest in Asset Manager. Issues and pull requests are welcome.

Found a **security vulnerability**? Do not open a public issue — follow
[SECURITY.md](SECURITY.md) instead.

## Good first contributions

- **Translations.** The template is at `languages/asset-manager.pot`.
- **Accessibility.** Keyboard support for the drag-and-drop list, and an audit of the
  gallery table markup.
- **Testing reports** against current WordPress and PHP releases.
- **Bulk admin actions** — deleting or toggling several assets at once.

### Styling conventions

`assets/public-style.css` is token-driven: every colour is a CSS custom property defined in
three blocks at the top (light, `prefers-color-scheme: dark`, and explicit `.scheme-dark`).
Two rules keep it that way:

- **No `!important`.** The stylesheet currently has zero, and rules are scoped under
  `.asset-manager-gallery` so they win on specificity. Raise specificity instead of reaching
  for `!important`.
- **No hard-coded colours** outside the token blocks. Use `var(--am-*)` so both palettes stay
  in sync — and check contrast, since both are WCAG AA today.

## Setting up

There is no build step and no dependencies. Clone the repository straight into a WordPress
install:

```bash
git clone https://github.com/SurefireStudios/AssetManager.git \
  wp-content/plugins/asset-manager
```

Activate **Asset Manager** under **Plugins**, then work on the files in place. A local
WordPress with `WP_DEBUG` enabled is strongly recommended:

```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

## Coding conventions

Match the surrounding code — it follows WordPress plugin conventions:

- **Escape on output**: `esc_html()`, `esc_attr()`, `esc_url()`, `esc_textarea()`
- **Sanitize on input**: `sanitize_text_field()`, `sanitize_textarea_field()`, `intval()`
- **Guard every write**: `current_user_can('manage_options')` *and* `wp_verify_nonce()`
- **Query safely**: use `$wpdb->prepare()`, `$wpdb->insert()`, `$wpdb->update()`
- **Make strings translatable**: wrap user-facing text in `__()`, `esc_html_e()`,
  `esc_attr_e()` and friends, always with the `asset-manager` text domain

### Where hooks belong

Register `wp_ajax_*` handlers in `asset-manager.php`, not in `admin/admin-page.php`. That
file is only loaded while the Asset Manager screen renders, so a handler declared there
never exists during an `admin-ajax.php` request. (This was a real bug — see `v1.0.1`.)

### After changing strings

Regenerate the translation template so `languages/asset-manager.pot` stays in sync:

```bash
wp i18n make-pot . languages/asset-manager.pot
```

## Before opening a pull request

1. **Lint.** Every PHP file must parse. CI runs this on PHP 7.4 and 8.3:
   ```bash
   find . -name '*.php' -print0 | xargs -0 -n1 php -l
   ```
2. **Test in a real WordPress install.** At minimum, check that the plugin activates
   without notices, an asset can be added and edited, the reorder saves, and
   `[asset_gallery]` renders.
3. **Describe your change** — what it fixes, plus the WordPress and PHP versions you tested
   against.

Keep one logical change per pull request, and prefer a small, reviewable diff over a
reformat.

## Reporting a bug

[Open an issue](https://github.com/SurefireStudios/AssetManager/issues) with the plugin
version, your WordPress and PHP versions, the steps to reproduce, and any PHP error or
debug-log output.

## License

By contributing, you agree that your work is released under the
[GNU General Public License v3.0](LICENSE), the same terms as the rest of this project.
