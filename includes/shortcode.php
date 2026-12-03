<?php
/**
 * [planche_contact_logos] shortcode: grid of member logos.
 *
 * @package PlancheContact
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the front-end stylesheet (enqueued only when the shortcode renders).
 *
 * Registered on init, not wp_enqueue_scripts: block themes render template
 * parts (and their shortcodes) before wp_head, so the style must already exist.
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
 * Builds the HTML of the logo grid.
 *
 * @param string[] $categories Category slugs (empty = all).
 * @param string   $title      Optional heading.
 * @return string
 */
function plco_logos_html( $categories = array(), $title = '' ) {
	$members = plco_get_members( $categories );
	if ( ! $members ) {
		return '';
	}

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

	$heading = '' !== $title ? '<h2 class="plco-logos__title">' . esc_html( $title ) . '</h2>' : '';
	$label   = '' !== $title ? $title : __( 'Logos', 'planche-contact' );

	return '<section class="plco-logos" aria-label="' . esc_attr( $label ) . '">'
		. $heading
		. '<ul class="plco-logos__list">' . $items . '</ul>'
		. '</section>';
}

/**
 * Shortcode callback.
 *
 * Usage: [planche_contact_logos categorie="partenaire" titre="Our partners"]
 * English aliases: category, title. Several categories: categorie="partenaire,bienfaiteur".
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function plco_logos_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'categorie' => '',
			'category'  => '',
			'titre'     => '',
			'title'     => '',
		),
		$atts,
		'planche_contact_logos'
	);

	$category = '' !== $atts['categorie'] ? $atts['categorie'] : $atts['category'];
	$title    = '' !== $atts['titre'] ? $atts['titre'] : $atts['title'];

	$slugs = array_values( array_filter( array_map( 'sanitize_title', explode( ',', $category ) ) ) );

	return plco_logos_html( $slugs, sanitize_text_field( $title ) );
}
add_shortcode( 'planche_contact_logos', 'plco_logos_shortcode' );
