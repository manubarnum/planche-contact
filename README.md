# Planche Contact – Member & Partner Showcase

[![Buy Me a Coffee](https://img.shields.io/badge/Buy%20Me%20a%20Coffee-support-FFDD00?logo=buymeacoffee&logoColor=black)](https://buymeacoffee.com/manubarnum)

WordPress plugin to showcase your members, benefactors and partners: manage them in a dedicated admin menu and display them as a logo grid, a scrolling film strip or a slideshow.

> Status: **0.4.1** (grid, film, slideshow). More display modes, blocks and an import from the old Link Manager are planned for later releases.

## Features

- Dedicated **Planche Contact** admin menu (`plco_member` post type, not public, no single page).
- Per member: name, website (`_plco_url`), logo (featured image), film photo (`_plco_film_image`), order (`menu_order`), visible/hidden (`_plco_hidden`).
- Categories (`plco_category`): `adherent`, `bienfaiteur`, `partenaire` created on activation, extensible.
- Admin list with logo, category, link and order columns, sorted by order then name.
- Shortcode `[planche_contact categorie="adherent" affichage="pellicule"]`: `affichage` = `grille` (default), `pellicule` or `diaporama` (aliases `display` = `grid`/`film`/`slideshow`, `category`, `title`). `mobile` (same values as `affichage`) shows another display at 900px and below, e.g. `affichage="grille" mobile="diaporama"`. `[planche_contact_logos]` kept as a grid alias.
- Settings page: grid (logo size, spacing, alignment), film (height, length, phones, optional featured frame: image, text, link, start/middle/end, off by default), slideshow (width, format, duration, names), optional automatic photos from member websites for chosen categories (off by default, server-side, cached locally, film only; partners keep their logo).
- Film featured frame: shown once per loop, class `plco-featured`; it is not a member. Filter `plco_filmstrip_items` to add or change film frames.
- Translation ready; French included.

## Development

See [CLAUDE.md](CLAUDE.md) for conventions, checks and the release procedure.

```bash
bin/i18n.sh                                                          # POT + .po merge + .mo
git archive --format=zip --prefix=planche-contact/ -o dist/planche-contact-0.3.0.zip HEAD
```

## Support

Planche Contact is a personal project by Emmanuel Enkirche, developed in his spare time and offered free of charge to the [SPIPHOTO](https://www.spiphoto.fr) photo club. [Buy Me a Coffee](https://buymeacoffee.com/manubarnum) contributions go to the author, not to the club.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
