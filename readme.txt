=== Planche Contact – Member & Partner Showcase ===
Contributors: manubarnum
Tags: partners, sponsors, logos, members, showcase
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Showcase your members, benefactors and partners: a dedicated admin menu and a responsive grid of their logos, displayed with a shortcode.

== Description ==

Planche Contact gives associations, clubs and small organizations a simple place to manage the people and organizations that support them, and to display their logos anywhere on the site.

**Features**

* A dedicated "Planche Contact" admin menu to manage members.
* For each member: name, website, logo (featured image), display order and a visible/hidden switch.
* Categories to group members. "Member", "Benefactor" and "Partner" are created on activation; add as many as you need.
* Admin list with logo, category, link and order columns, sorted by order then name.
* A shortcode to display a grid of logos. Members without a logo are shown by name. Links open in a new tab.
* No single page per member, no tracking, no external requests.
* Translation ready. French translation included.

**Shortcode**

`[planche_contact_logos]` displays every visible member.

Attributes:

* `categorie` (or `category`): category slug, or several slugs separated by commas. Example: `categorie="partenaire"`.
* `titre` (or `title`): optional heading displayed above the grid.

Example:

`[planche_contact_logos categorie="partenaire" titre="Our partners"]`

Default category slugs are `adherent`, `bienfaiteur` and `partenaire`. They stay the same whatever the site language, so shortcodes keep working if you translate the category names.

**Styling**

The grid uses the classes `plco-logos`, `plco-logos__list`, `plco-logos__item` and `plco-logos__name`. You can adjust sizes with CSS custom properties on `.plco-logos`: `--plco-logo-max-height`, `--plco-logo-max-width`, `--plco-gap-row`, `--plco-gap-column` and `--plco-max-width`.

== Installation ==

1. Upload the `planche-contact` folder to `/wp-content/plugins/`, or install the plugin from the Plugins screen.
2. Activate the plugin.
3. Go to **Planche Contact** in the admin menu and add your members: name, website, logo and category.
4. Insert `[planche_contact_logos]` in a page, a post or a Shortcode block.

== Frequently Asked Questions ==

= How do I change the order of the logos? =

Edit a member and set the "Order" field in the "Attributes" box. Lower numbers come first; members with the same order are sorted by name.

= How do I temporarily remove a member from the display? =

Edit the member and tick "Hide this member from the public display". The member stays in the admin list, marked "Hidden".

= What happens to my data if I delete the plugin? =

Your members and categories are kept in the database.

== Changelog ==

= 0.1.0 =
* Initial release: member post type, categories, admin columns and `[planche_contact_logos]` shortcode.

== Upgrade Notice ==

= 0.1.0 =
Initial release.
