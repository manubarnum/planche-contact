<?php
/**
 * Front-end display: [planche_contact] shortcode and its display modes.
 *
 * @package PlancheContact
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the front-end stylesheets (enqueued only when a display renders).
 *
 * Registered on init, not wp_enqueue_scripts: block themes render template
 * parts (and their shortcodes) before wp_head, so the styles must already exist.
 */
function plco_register_assets() {
	wp_register_style( 'planche-contact', PLCO_URL . 'assets/css/planche-contact.css', array(), PLCO_VERSION );
}
add_action( 'init', 'plco_register_assets' );

/**
 * Returns the visible members, optionally restricted to category slugs.
 *
 * @param string[] $categories Category slugs (empty = all).
 * @return WP_Post[]
 */
function plco_get_members( $categories = array() ) {
	$args = array(
		'post_type'              => 'plco_member',
		'post_status'            => 'publish',
		'posts_per_page'         => -1,
		'orderby'                => array(
			'menu_order' => 'ASC',
			'title'      => 'ASC',
		),
		'no_found_rows'          => true,
		'update_post_term_cache' => false,
		'meta_query'             => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			array(
				'key'     => '_plco_hidden',
				'compare' => 'NOT EXISTS',
			),
		),
	);

	if ( $categories ) {
		$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			array(
				'taxonomy' => 'plco_category',
				'field'    => 'slug',
				'terms'    => $categories,
			),
		);
	}

	return get_posts( $args );
}

/**
 * Available display modes: mode => render callback.
 *
 * Each callback receives the members (WP_Post[]) and an array of arguments
 * (`title`) and returns HTML.
 *
 * @return array<string, callable>
 */
function plco_display_modes() {
	return apply_filters(
		'plco_display_modes',
		array(
			'grid' => 'plco_render_grid',
		)
	);
}

/**
 * Normalizes a display mode name (French aliases accepted).
 *
 * @param string $mode Requested mode.
 * @return string Known mode, or 'grid'.
 */
function plco_normalize_mode( $mode ) {
	$aliases = array(
		'grille'    => 'grid',
		'pellicule' => 'film',
	);
	$mode    = sanitize_key( $mode );
	$mode    = isset( $aliases[ $mode ] ) ? $aliases[ $mode ] : $mode;

	return isset( plco_display_modes()[ $mode ] ) ? $mode : 'grid';
}

/**
 * Renders members with a display mode.
 *
 * @param string   $mode       Display mode (see plco_display_modes()).
 * @param string[] $categories Category slugs (empty = all).
 * @param array    $args       Arguments passed to the renderer (`title`).
 * @return string
 */
function plco_render( $mode, $categories = array(), $args = array() ) {
	$members = plco_get_members( $categories );
	if ( ! $members ) {
		return '';
	}

	$args     = wp_parse_args( $args, array( 'title' => '' ) );
	$renderer = plco_display_modes()[ plco_normalize_mode( $mode ) ];

	return (string) call_user_func( $renderer, $members, $args );
}

/**
 * Grid of logos. Members without a logo are shown by name.
 *
 * @param WP_Post[] $members Members to display.
 * @param array     $args    `title`: optional heading.
 * @return string
 */
function plco_render_grid( $members, $args ) {
	wp_enqueue_style( 'planche-contact' );

	$items = '';
	foreach ( $members as $member ) {
		$name = get_the_title( $member );
		$logo = get_the_post_thumbnail(
			$member->ID,
			'medium',
			array(
				'alt'     => $name,
				'loading' => 'lazy',
			)
		);

		$inner = $logo ? $logo : '<span class="plco-logos__name">' . esc_html( $name ) . '</span>';
		$url   = get_post_meta( $member->ID, '_plco_url', true );

		if ( $url ) {
			$inner = sprintf(
				'<a href="%1$s" target="_blank" rel="noopener">%2$s<span class="plco-sr-only"> %3$s</span></a>',
				esc_url( $url ),
				$inner,
				esc_html__( '(opens in a new tab)', 'planche-contact' )
			);
		}

		$items .= '<li class="plco-logos__item' . ( $logo ? '' : ' plco-logos__item--text' ) . '">' . $inner . '</li>';
	}

	$title   = $args['title'];
	$heading = '' !== $title ? '<h2 class="plco-logos__title">' . esc_html( $title ) . '</h2>' : '';
	$label   = '' !== $title ? $title : __( 'Logos', 'planche-contact' );

	return '<section class="plco-logos" aria-label="' . esc_attr( $label ) . '">'
		. $heading
		. '<ul class="plco-logos__list">' . $items . '</ul>'
		. '</section>';
}

/**
 * Reads a shortcode attribute given in French or English.
 *
 * @param array  $atts Attributes.
 * @param string $fr   French name.
 * @param string $en   English name.
 * @return string
 */
function plco_shortcode_att( $atts, $fr, $en ) {
	return '' !== $atts[ $fr ] ? (string) $atts[ $fr ] : (string) $atts[ $en ];
}

/**
 * [planche_contact] shortcode.
 *
 * Usage: [planche_contact categorie="adherent" affichage="pellicule" titre="Our members"]
 * English aliases: category, display (grid, film), title.
 * Several categories: categorie="partenaire,bienfaiteur".
 *
 * @param array|string $atts Shortcode attributes.
 * @param string       $content Unused.
 * @param string       $tag Shortcode tag.
 * @return string
 */
function plco_shortcode( $atts, $content = '', $tag = 'planche_contact' ) {
	$atts = shortcode_atts(
		array(
			'categorie' => '',
			'category'  => '',
			'titre'     => '',
			'title'     => '',
			'affichage' => '',
			'display'   => '',
		),
		$atts,
		$tag
	);

	$slugs = array_values( array_filter( array_map( 'sanitize_title', explode( ',', plco_shortcode_att( $atts, 'categorie', 'category' ) ) ) ) );
	$mode  = 'planche_contact_logos' === $tag ? 'grid' : plco_shortcode_att( $atts, 'affichage', 'display' );

	return plco_render(
		$mode,
		$slugs,
		array( 'title' => sanitize_text_field( plco_shortcode_att( $atts, 'titre', 'title' ) ) )
	);
}
add_shortcode( 'planche_contact', 'plco_shortcode' );

// Lot 1 shortcode, kept as an alias of the grid display.
add_shortcode( 'planche_contact_logos', 'plco_shortcode' );
