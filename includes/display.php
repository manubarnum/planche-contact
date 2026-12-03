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
	wp_register_style( 'planche-contact-film', PLCO_URL . 'assets/css/film.css', array(), PLCO_VERSION );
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
			'film' => 'plco_render_film',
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
 * URL of a member's film photo, or an empty string.
 *
 * Public API (also meant for other plugins and apps): the photo chosen in the
 * member's "Film photo" field, otherwise the one provided by the
 * `plco_member_film_image_url` filter (automatic photos).
 *
 * @param int    $post_id Member ID.
 * @param string $size    Image size for a media library photo.
 * @return string
 */
function plco_get_member_film_image_url( $post_id, $size = 'medium' ) {
	$url     = '';
	$film_id = (int) get_post_meta( $post_id, '_plco_film_image', true );
	if ( $film_id ) {
		$url = (string) wp_get_attachment_image_url( $film_id, $size );
	}

	/**
	 * Filters the film photo URL of a member.
	 *
	 * @param string $url     Photo URL ('' when the member has no chosen photo).
	 * @param int    $post_id Member ID.
	 */
	return (string) apply_filters( 'plco_member_film_image_url', $url, (int) $post_id );
}

/**
 * Film strip: member photos scrolling in a strip of negative.
 * Members without a film photo are left out.
 *
 * @param WP_Post[] $members Members to display.
 * @param array     $args    `title`: accessible name of the strip.
 * @return string
 */
function plco_render_film( $members, $args ) {
	$items = array();
	foreach ( $members as $member ) {
		$img = plco_get_member_film_image_url( $member->ID );
		if ( '' === $img ) {
			continue;
		}
		$items[] = array(
			'url'  => (string) get_post_meta( $member->ID, '_plco_url', true ),
			'img'  => $img,
			'name' => wp_strip_all_tags( get_the_title( $member ) ),
		);
	}

	if ( ! $items ) {
		return '';
	}

	wp_enqueue_style( 'planche-contact-film' );

	$s     = plco_get_settings();
	$frame = plco_film_frame( $s['film_height'] );

	// Under 900px, the strip only shows with this class.
	$mobile = 'everywhere' === $s['film_mobile'] || ( 'front' === $s['film_mobile'] && is_front_page() );

	// Two passes: the second one, hidden from assistive technologies, makes
	// the loop seamless (scrolls by -50%).
	$html = '';
	foreach ( array( false, true ) as $clone ) {
		foreach ( $items as $item ) {
			$inner = sprintf(
				'<img src="%1$s" alt="" width="%2$d" height="%3$d" loading="lazy" decoding="async"><span class="plco-film__name">%4$s</span>',
				esc_url( $item['img'] ),
				$frame['w'],
				$frame['h'],
				esc_html( $item['name'] )
			);

			if ( '' !== $item['url'] ) {
				$label = sprintf(
					/* translators: %s: member name. */
					__( '%s (website, opens in a new tab)', 'planche-contact' ),
					$item['name']
				);
				$inner = sprintf(
					'<a href="%1$s" target="_blank" rel="noopener"%2$s>%3$s</a>',
					esc_url( $item['url'] ),
					$clone ? ' tabindex="-1"' : ' aria-label="' . esc_attr( $label ) . '"',
					$inner
				);
			} else {
				$inner = '<span class="plco-film__still">' . $inner . '</span>';
			}

			$html .= '<li class="plco-film__frame"' . ( $clone ? ' aria-hidden="true"' : '' ) . '>' . $inner . '</li>';
		}
	}

	$label = '' !== $args['title'] ? $args['title'] : __( 'Member websites', 'planche-contact' );

	return sprintf(
		'<nav class="plco-film%1$s" aria-label="%2$s" style="--plco-film-duration:%3$ds;--plco-film-max:%4$dpx;--plco-film-frame-w:%5$dpx;--plco-film-frame-h:%6$dpx"><ul class="plco-film__track">%7$s</ul></nav>',
		$mobile ? ' plco-film--mobile' : '',
		esc_attr( $label ),
		// Constant speed: 22px per second.
		(int) max( 1, round( count( $items ) * $frame['step'] / 22 ) ),
		(int) $s['film_length'],
		(int) $frame['w'],
		(int) $frame['h'],
		$html
	);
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
