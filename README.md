# Planche Contact – Member & Partner Showcase

WordPress plugin to showcase your members, benefactors and partners: manage them in a dedicated admin menu and display them as a logo grid or a scrolling film strip.

> Status: **0.2.0** (grid + film). More display modes, blocks and an import from the old Link Manager are planned for later releases.

## Features

- Dedicated **Planche Contact** admin menu (`plco_member` post type, not public, no single page).
- Per member: name, website (`_plco_url`), logo (featured image), film photo (`_plco_film_image`), order (`menu_order`), visible/hidden (`_plco_hidden`).
- Categories (`plco_category`): `adherent`, `bienfaiteur`, `partenaire` created on activation, extensible.
- Admin list with logo, category, link and order columns, sorted by order then name.
- Shortcode `[planche_contact categorie="adherent" affichage="pellicule"]`: `affichage` = `grille` (default) or `pellicule` (aliases `display` = `grid`/`film`, `category`, `title`). `[planche_contact_logos]` kept as a grid alias.
- Settings page: film height, length, display on phones, optional automatic photos from member websites (off by default, server-side, cached locally).
- Translation ready; French included.

## Development

See [CLAUDE.md](CLAUDE.md) for conventions, checks and the release procedure.

```bash
bin/i18n.sh                                                          # POT + .po merge + .mo
git archive --format=zip --prefix=planche-contact/ -o dist/planche-contact-0.2.0.zip HEAD
```

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
