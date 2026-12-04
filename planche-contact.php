<?php
/**
 * Plugin Name:       Planche Contact – Member & Partner Showcase
 * Plugin URI:        https://github.com/manubarnum/planche-contact
 * Description:       Showcase your members, benefactors and partners: manage them in a dedicated admin menu and display them as a logo grid, a scrolling film strip or a slideshow.
 * Version:           0.3.3
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Emmanuel
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       planche-contact
 * Domain Path:       /languages
 *
 * @package PlancheContact
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PLCO_VERSION', '0.3.3' );
define( 'PLCO_FILE', __FILE__ );
define( 'PLCO_DIR', plugin_dir_path( __FILE__ ) );
define( 'PLCO_URL', plugin_dir_url( __FILE__ ) );

require_once PLCO_DIR . 'includes/post-type.php';
require_once PLCO_DIR . 'includes/settings.php';
require_once PLCO_DIR . 'includes/display.php';
require_once PLCO_DIR . 'includes/slideshow.php';
require_once PLCO_DIR . 'includes/film-fetch.php';

if ( is_admin() ) {
	require_once PLCO_DIR . 'includes/admin.php';
}

/**
 * Loads the bundled translations.
 */
function plco_load_textdomain() {
	load_plugin_textdomain( 'planche-contact', false, dirname( plugin_basename( PLCO_FILE ) ) . '/languages' );
}
add_action( 'init', 'plco_load_textdomain', 0 );

/**
 * Activation: registers the content types and creates the default categories.
 */
function plco_activate() {
	plco_load_textdomain();
	plco_register_content_types();
	plco_create_default_terms();
}
register_activation_hook( __FILE__, 'plco_activate' );

/**
 * Deactivation: removes the scheduled events. Data is kept.
 */
function plco_deactivate() {
	plco_fetch_unschedule();
}
register_deactivation_hook( __FILE__, 'plco_deactivate' );
