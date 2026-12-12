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
| Meta: film photo | `_plco_film_image` (attachment ID) |
| Meta: automatic photo state | `_plco_film_auto` (array: file, source, origin, site, fetched_at / error) |
| Option | `plco_settings` (grid_logo_height, grid_logo_width, grid_gap, grid_align, film_height, film_length, film_mobile, slideshow_width, slideshow_ratio, slideshow_duration, slideshow_names, slideshow_controls, featured_enabled, featured_image, featured_text, featured_url, featured_position, auto_fetch, fetch_categories) |
| Image size | `plco-film` (480×320 cropped) |
| Cron hooks | `plco_film_refresh` (weekly), `plco_film_refresh_one` |
| Public API | `plco_get_member_film_image_url()`, filters `plco_display_modes`, `plco_member_film_image_url`, `plco_filmstrip_items`, `plco_allowed_meta_boxes`, `plco_allowed_row_actions` |
| Shortcode | `[planche_contact categorie="…" affichage="grille\|pellicule\|diaporama" titre="…"]` (aliases `category`, `display` = `grid\|film\|slideshow`, `title`) |
| Legacy shortcode (keep) | `[planche_contact_logos …]` = `[planche_contact affichage="grille" …]` |

Logo = featured image, order = `menu_order`, name = post title.

Featured frame of the film (0.5.0): set in the settings (off by default, no default image, text or link), rendered only by `plco_render_film()` through the `plco_filmstrip_items` filter. Deliberately NOT a `plco_member`: it never enters member queries, the other displays, the app API or exports. Added once per loop before the seamless-loop copy, so the copy stays `aria-hidden` like the others. Text is required (it is the accessible name); internal links open in the same tab.

## Rules

- All user-facing strings in English, wrapped in i18n functions (`__()`, `esc_html__()`, `esc_attr__()`, `_x()`…) with the `planche-contact` text domain. Add a `translators:` comment for every placeholder.
- Escape late (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`), sanitize early (`sanitize_*`, `esc_url_raw`, `absint`), always `wp_unslash()` `$_POST` data.
- Every form: nonce (`wp_nonce_field` / `wp_verify_nonce`) + `current_user_can()`.
- No external calls (no remote HTTP, CDN, fonts, tracking). Assets are local only. Single exception: automatic film photos (`includes/film-fetch.php`), opt-in setting off by default, server-side only, documented in readme.txt "External services". Keep that section in sync with any change.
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

GitHub release, only from `main` after the version PR is merged (tag = version, no `v`, like the
wordpress.org SVN tags):

```bash
git switch main && git pull --ff-only
git archive --format=zip --prefix=planche-contact/ -o dist/planche-contact-X.Y.Z.zip HEAD
gh release create X.Y.Z dist/planche-contact-X.Y.Z.zip --target main --title "X.Y.Z" --notes "…"
```

Notes: the readme.txt changelog entry for that version.

## Layout

- `planche-contact.php` — header, constants, includes, activation hook.
- `includes/post-type.php` — post type, taxonomy, meta registration, default terms.
- `includes/admin.php` — meta box, save handler, list columns, ordering, post states.
- `includes/settings.php` — settings page (Settings API), `plco_get_settings()`, film frame geometry.
- `includes/display.php` — `[planche_contact]` shortcode, display modes registry (`plco_display_modes` filter), grid and film renderers (featured frame, `plco_filmstrip_items` filter), `plco_get_member_film_image_url()`.
- `includes/slideshow.php` — slideshow renderer (film photo → logo → automatic photo → name).
- `includes/film-fetch.php` — opt-in automatic film photos (Piwigo / Lychee / og:image / Coppermine), limited to chosen categories (partners excluded by default), used by the film only; cron, refresh button.
- `assets/css/planche-contact.css`, `assets/css/film.css`, `assets/css/slideshow.css`, `assets/js/slideshow.js` — front-end styles, registered on `init` and enqueued only when a display renders (block themes render template parts before `wp_head`).
- `assets/js/admin-media.js` — image picker: member film photo and featured frame image (admin only).
- `languages/` — POT + bundled translations.
- `bin/` — dev scripts (excluded from the zip).
