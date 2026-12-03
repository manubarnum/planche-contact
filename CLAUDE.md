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
| Shortcode | `[planche_contact_logos categorie="…" titre="…"]` (aliases `category`, `title`) |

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

# Translations: regenerate the POT after changing strings
xgettext --language=PHP --from-code=UTF-8 --add-comments=translators: \
  --keyword=__ --keyword=_e --keyword=esc_html__ --keyword=esc_html_e \
  --keyword=esc_attr__ --keyword=esc_attr_e --keyword=_x:1,2c --keyword=_ex:1,2c \
  --keyword=esc_html_x:1,2c --keyword=esc_attr_x:1,2c --keyword=_n:1,2 --keyword=_nx:1,2,4c \
  --package-name="Planche Contact" --msgid-bugs-address="https://github.com/manubarnum/planche-contact/issues" \
  -o languages/planche-contact.pot $(git ls-files '*.php')
msgmerge --update --backup=none languages/planche-contact-fr_FR.po languages/planche-contact.pot
msgfmt --check -o languages/planche-contact-fr_FR.mo languages/planche-contact-fr_FR.po
```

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
- `includes/shortcode.php` — `[planche_contact_logos]` rendering.
- `assets/css/planche-contact.css` — front-end grid styles (enqueued only when the shortcode renders).
- `languages/` — POT + bundled translations.
