=== Planche Contact – Member & Partner Showcase ===
Contributors: manubarnum
Tags: partners, sponsors, logos, members, showcase
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.5.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Showcase your members, benefactors and partners in a dedicated admin menu, and display them as a logo grid, a scrolling film strip or a slideshow.

== Description ==

Planche Contact gives associations, clubs and small organizations a simple place to manage the people and organizations that support them, and to choose how to showcase them on the site.

**Features**

* A dedicated "Planche Contact" admin menu to manage members.
* For each member: name, website, logo (featured image), film photo, display order and a visible/hidden switch.
* Categories to group members. "Member", "Benefactor" and "Partner" are created on activation; add as many as you need.
* Admin list with logo, category, link and order columns, sorted by order then name.
* Three display modes, each with its settings:
    * **Grid**: a grid of logos (size, spacing, alignment). Members without a logo are shown by name.
    * **Film**: a strip of negative scrolling through member photos, paused on hover, swiped with the finger on phones. Pure CSS, no JavaScript on the front end.
    * **Slideshow**: one member at a time, fading to the next by itself, made for a column or a sidebar (width, format, duration, names, optional buttons). Pauses on hover.
* Optional automatic photos for the film, fetched from member websites by the server for the categories you choose (off by default, see "External services"). Partners keep their logo.
* Links open in a new tab. No single page per member, no tracking.
* Translation ready. French translation included.

**Shortcode**

`[planche_contact]` displays every visible member as a grid.

Attributes:

* `affichage` (or `display`): `grille` / `grid` (default), `pellicule` / `film` or `diaporama` / `slideshow`.
* `categorie` (or `category`): category slug, or several slugs separated by commas. Example: `categorie="partenaire"`.
* `titre` (or `title`): heading above the grid or the slideshow; for the film, the accessible name of the strip.
* `mobile`: another display for screens of 900px and narrower, same values as `affichage`. Both displays are in the page and only one is shown, with its title. On phones, the slideshow is at most 320px wide and the film always shows, whatever its "On phones" setting. Without it, or with the same value as `affichage`, nothing changes.

Examples:

`[planche_contact categorie="partenaire" titre="Our partners"]`

`[planche_contact categorie="adherent" affichage="pellicule"]`

`[planche_contact categorie="partenaire" affichage="diaporama"]`

`[planche_contact categorie="partenaire" affichage="grille" mobile="diaporama"]`

`[planche_contact_logos]` (version 0.1) still works and shows the grid.

Default category slugs are `adherent`, `bienfaiteur` and `partenaire`. They stay the same whatever the site language, so shortcodes keep working if you translate the category names.

**Film photos**

Each member can have a "Film photo", chosen from the media library and cropped to 3:2. Members without a film photo are left out of the film, unless automatic photos are enabled and one was found.

**Slideshow pictures**

Each slide shows the member's film photo, otherwise its logo, otherwise an automatic photo (members without a logo only), otherwise its name. Automatic photos are never shown instead of a logo.

**Settings**

**Planche Contact → Settings** holds the grid (logo height and width, spacing, alignment), film (height, length, display on phones), slideshow (width, format, duration, names, buttons) and automatic photos (on/off, categories) settings. If the SPIPHOTO Site plugin was used before, its filmstrip settings are imported once.

**Styling**

The grid uses the classes `plco-logos`, `plco-logos__list`, `plco-logos__item` and `plco-logos__name`; its sizes come from the settings.

The film uses `plco-film`, `plco-film__track`, `plco-film__frame` and `plco-film__name`. Its colours are `--plco-film-bg`, `--plco-film-hole` and `--plco-film-mark`. The featured frame has the extra class `plco-featured` (and `plco-film__text` when it has no image); its colours are `--plco-featured-accent`, `--plco-featured-bg` and `--plco-featured-color`. On phones, set `--plco-film-gutter` on a parent to the side margin of your header so the strip runs from edge to edge.

The slideshow uses `plco-slideshow`, `plco-slideshow__slide`, `plco-slideshow__media`, `plco-slideshow__name` and `plco-slideshow__controls`. Its backgrounds are `--plco-slideshow-bg` and `--plco-slideshow-logo-bg`.

**For developers**

* `plco_get_member_film_image_url( $post_id, $size )` returns the film photo URL of a member (default size `plco-film`, 480×320 cropped).
* The `plco_display_modes` filter registers new display modes (mode => render callback).
* The `plco_member_film_image_url` filter changes the film photo of a member.
* The `plco_filmstrip_items` filter adds, removes or changes the frames of a film, once per loop (`$items`, `$args` with `title`, `mobile` and `categories`). Each frame is an array: `url`, `img`, `srcset`, `name`, `label`, `external`, `class`.
* The `plco_allowed_meta_boxes` filter lists the meta boxes kept on the member edit screen (the plugin's own `plco_` boxes are always kept).
* The `plco_allowed_row_actions` filter lists the row actions kept in the members list.

== External services ==

This plugin connects to external services only if you enable **Automatic photos** in Planche Contact → Settings. This setting is off by default.

When it is on, the server of your site requests, for each visible member of the chosen categories (by default all but "Partner") that has a website and no film photo of its own:

* the Piwigo web service of the member website (`ws.php`, method `pwg.categories.getImages`), to get a random photo when the website is a Piwigo gallery;
* otherwise, when the website is a Lychee gallery (version 6 or later), its home page (for a session cookie) and its public albums list (`api/v2/Albums`), to get the cover of a random album;
* otherwise, the home page of the member website, to read its page image (`og:image`) or first image (a page that only redirects in JavaScript is followed once; for a Coppermine gallery, the larger version of a thumbnail is requested);
* then the chosen image file, which is cropped and stored in your uploads folder.

These requests are made once a week (WP-Cron), when a member is saved, and when you click "Refresh photos now". They send no personal data: only the URLs above and a user agent containing the plugin version and your site address. Visitors of your site never connect to member websites; they are served the local copies.

The services are the websites of your own members: their terms and privacy policies are those of each website, which you have listed yourself.

== Installation ==

1. Upload the `planche-contact` folder to `/wp-content/plugins/`, or install the plugin from the Plugins screen.
2. Activate the plugin.
3. Go to **Planche Contact** in the admin menu and add your members: name, website, logo, film photo and category.
4. Insert `[planche_contact]` in a page, a post, a template part or a Shortcode block.

== Frequently Asked Questions ==

= How do I change the order of the members? =

Edit a member and set the "Order" field in the "Attributes" box. Lower numbers come first; members with the same order are sorted by name.

= How do I temporarily remove a member from the display? =

Edit the member and tick "Hide this member from the public display". The member stays in the admin list, marked "Hidden".

= Why is a member missing from the film? =

The film only shows members with a photo: a film photo chosen in the member page, or an automatic photo when that setting is on.

= Why does a partner show its logo and not a photo? =

Partners keep their logo. Automatic photos are only fetched for the categories checked in the settings (by default all but "Partner"), and they are only used by the film: in the grid and the slideshow, a member with a logo always shows it.

= What happens to my data if I delete the plugin? =

Your members, categories and stored photos are kept.

== Changelog ==

= 0.5.0 =
* New featured frame in the film (Settings → Film display): your own image, text and link, shown once per loop at the start, in the middle or at the end. Off by default. It is not a member and does not appear anywhere else.
* New `plco_filmstrip_items` filter to add or change the frames of a film.
* Display callbacks also receive the shortcode categories (`categories` argument).

= 0.4.1 =
* Fix: grid and slideshow titles are aligned left, with space above them.
* Fix: the slideshow title sits on the left edge of the column instead of being shifted towards the centre.

= 0.4.0 =
* New `mobile` shortcode attribute: another display on screens of 900px and narrower, for example `[planche_contact affichage="grille" mobile="diaporama"]`.

= 0.3.3 =
* Fix: meta boxes added by other plugins (SEO, sharing…) no longer appear on the member edit screen. Filter: `plco_allowed_meta_boxes`.
* Fix: row actions added by other plugins (AI suggestions…) no longer appear in the members list. Filter: `plco_allowed_row_actions`.

= 0.3.2 =
* Fix: in the slideshow, the screen reader text "(opens in a new tab)" was visible when no grid was on the same page.

= 0.3.1 =
* Fix: hidden members could still be listed when another plugin rewrites queries (for example during REST API requests). They are now also left out after the query.

= 0.3.0 =
* New automatic slideshow display: `[planche_contact affichage="diaporama"]`, for a column or a sidebar, with optional previous / pause / next buttons.
* Grid settings: logo height and width, spacing, alignment.
* Automatic photos limited to chosen categories (by default all but "Partner"), stored at 480×320.
* Film settings of the SPIPHOTO Site plugin imported once.

= 0.2.0 =
* New film display: `[planche_contact affichage="pellicule"]`.
* New `[planche_contact]` shortcode with display modes; `[planche_contact_logos]` kept as an alias of the grid.
* New "Film photo" field and settings page (film height, length, display on phones).
* Optional automatic photos from member websites (off by default).
* Fix: the stylesheet now loads in block themes.

= 0.1.0 =
* Initial release: member post type, categories, admin columns and `[planche_contact_logos]` shortcode.

== Upgrade Notice ==

= 0.5.0 =
New optional featured frame in the film, off by default.

= 0.4.1 =
Titles aligned left, with space above them.

= 0.4.0 =
New `mobile` attribute to show another display on phones. Existing shortcodes keep working.

= 0.3.3 =
The member edit screen and the members list no longer show the boxes and actions of other plugins.

= 0.3.2 =
The slideshow no longer shows "(opens in a new tab)" next to linked logos.

= 0.3.1 =
Hidden members stay hidden even when another plugin rewrites queries.

= 0.3.0 =
New slideshow display and grid settings. Automatic photos are no longer fetched for partners.

= 0.2.0 =
New film display and settings page. Existing shortcodes keep working.
