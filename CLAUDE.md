# CLAUDE.md — Planche Contact

WordPress plugin "Planche Contact – Member & Partner Showcase". Public repo, GPL-2.0-or-later, targeted at wordpress.org.

## Frozen identifiers (never rename)

| What | Value |
|---|---|
| Slug / text domain | `planche-contact` |
| PHP prefix (functions, hooks, options, CSS classes) | `plco_` / `PLCO_` / `plco-` |
| Post type | `plco_member` (not public, no single page) |
| Taxonomy | `plco_category` (default term slugs: `adherent`, `bienfaiteur`, `partenaire`) |
| Meta: website | `_plco_url` |
| Meta: hidden flag | `_plco_hidden` (`1` = hidden; absent = visible) |
| Shortcode | `[planche_contact categorie="…" affichage="grille|pellicule" titre="…"]` (aliases `category`, `display` = `grid|film`, `title`) |
| Legacy shortcode (keep) | `[planche_contact_logos …]` = `[planche_contact affichage="grille" …]` |

Logo = featured image, order = `menu_order`, name = post title.

## Rules

- All user-facing strings in English, wrapped in i18n functions (`__()`, `esc_html__()`, `esc_attr__()`, `_x()`…) with the `planche-contact` text domain. Add a `translators:` comment for every placeholder.
- Escape late (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`), sanitize early (`sanitize_*`, `esc_url_raw`, `absint`), always `wp_unslash()` `$_POST` data.
- Every form: nonce (`wp_nonce_field` / `wp_verify_nonce`) + `current_user_can()`.
- No external calls (no remote HTTP, CDN, fonts, tracking). Assets are local only.
- No PHP short tags, no closures stored in options; PHP 7.4 compatible syntax (no `match`, no named arguments, no union types).
- Every PHP file starts with the `ABSPATH` guard.
- Do not delete user data on uninstall (deliberate choice for now).
- Line endings LF (enforced by `.gitattributes`).
- Small commits with conventional prefixes (`feat:`, `fix:`, `docs:`, `chore:`, `refactor:`). Work on feature branches; never push to `main`.

## Checks (run before every push)

```bash
# PHP syntax
find . -name '*.php' -not -path './dist/*' -print0 | xargs -0 -n1 php -l

# Translations: after changing any string (POT + merge into .po + compile .mo)
bin/i18n.sh
```

`bin/i18n.sh` needs GNU gettext only (no WP-CLI). It also extracts the plugin header strings (Plugin Name, Description). After running it, translate any new empty `msgstr` in `languages/planche-contact-fr_FR.po` and run it again to rebuild the `.mo`. Only files tracked by git are scanned, so `git add` new PHP files first.

## Release zip

Bump the version in `planche-contact.php` (header + `PLCO_VERSION`) and `readme.txt` (`Stable tag`), commit, then:

```bash
mkdir -p dist
git archive --format=zip --prefix=planche-contact/ -o dist/planche-contact-X.Y.Z.zip HEAD
unzip -l dist/planche-contact-X.Y.Z.zip   # must not contain CLAUDE.md, .git*, docs/
```

`dist/` is git-ignored. Excluded from the zip via `export-ignore` in `.gitattributes`.

## Layout

- `planche-contact.php` — header, constants, includes, activation hook.
- `includes/post-type.php` — post type, taxonomy, meta registration, default terms.
- `includes/admin.php` — meta box, save handler, list columns, ordering, post states.
- `includes/display.php` — `[planche_contact]` shortcode, display modes registry (`plco_display_modes` filter), grid renderer.
- `assets/css/planche-contact.css` — front-end grid styles (enqueued only when the shortcode renders).
- `languages/` — POT + bundled translations.
- `bin/` — dev scripts (excluded from the zip).
