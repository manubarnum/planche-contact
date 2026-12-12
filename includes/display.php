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
	// The slideshow reuses .plco-sr-only from the main stylesheet: load it too.
	wp_register_style( 'planche-contact-slideshow', PLCO_URL . 'assets/css/slideshow.css', array( 'planche-contact' ), PLCO_VERSION );
	wp_register_script( 'planche-contact-slideshow', PLCO_URL . 'assets/js/slideshow.js', array(), PLCO_VERSION, true );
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
		'update_post_term_cache' => (bool) $categories,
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

	// Checked again in PHP: another plugin may rewrite the query (some do it
	// during REST requests) and drop the meta or tax query.
	return array_values(
		array_filter(
			get_posts( $args ),
			function ( $post ) use ( $categories ) {
				return 'plco_member' === $post->post_type
					&& 'publish' === $post->post_status
					&& ! get_post_meta( $post->ID, '_plco_hidden', true )
					&& ( ! $categories || has_term( $categories, 'plco_category', $post ) );
			}
		)
	);
}

/**
 * Available display modes: mode => render callback.
 *
 * Each callback receives the members (WP_Post[]) and an array of arguments
 * (`title`, `categories`: category slugs of the shortcode, and `mobile`: true
 * when it renders the phone version of a [planche_contact mobile="…"]
 * shortcode) and returns HTML.
 *
 * @return array<string, callable>
 */
function plco_display_modes() {
	return apply_filters(
		'plco_display_modes',
		array(
			'grid'      => 'plco_render_grid',
			'film'      => 'plco_render_film',
			'slideshow' => 'plco_render_slideshow',
		)
	);
}

/**
 * Normalizes a display mode name (French aliases accepted).
 *
 * @param string $mode    Requested mode.
 * @param string $default Returned for an unknown mode.
 * @return string Known mode, or $default.
 */
function plco_normalize_mode( $mode, $default = 'grid' ) {
	$aliases = array(
		'grille'    => 'grid',
		'pellicule' => 'film',
		'diaporama' => 'slideshow',
	);
	$mode    = sanitize_key( $mode );
	$mode    = isset( $aliases[ $mode ] ) ? $aliases[ $mode ] : $mode;

	return isset( plco_display_modes()[ $mode ] ) ? $mode : $default;
}

/**
 * Renders members with a display mode, and optionally another one on phones.
 *
 * With a phone mode different from the main one, both are rendered, each in
 * its own container (.plco-ecran-large, .plco-ecran-mobile); the stylesheet
 * shows only one of them, switching at 900px like the film.
 *
 * @param string   $mode        Display mode (see plco_display_modes()).
 * @param string[] $categories  Category slugs (empty = all).
 * @param array    $args        Arguments passed to the renderer (`title`).
 * @param string   $mobile_mode Display mode under 900px ('' = same as $mode).
 * @return string
 */
function plco_render( $mode, $categories = array(), $args = array(), $mobile_mode = '' ) {
	$members = plco_get_members( $categories );
	if ( ! $members ) {
		return '';
	}

	$args        = wp_parse_args(
		$args,
		array(
			'title'  => '',
			'mobile' => false,
		)
	);
	// Categories of the shortcode, for filters (plco_filmstrip_items).
	$args['categories'] = $categories;
	$modes       = plco_display_modes();
	$mode        = plco_normalize_mode( $mode );
	$mobile_mode = plco_normalize_mode( $mobile_mode, '' );

	if ( '' === $mobile_mode || $mobile_mode === $mode ) {
		return (string) call_user_func( $modes[ $mode ], $members, $args );
	}

	$large = (string) call_user_func( $modes[ $mode ], $members, array_merge( $args, array( 'mobile' => false ) ) );
	$small = (string) call_user_func( $modes[ $mobile_mode ], $members, array_merge( $args, array( 'mobile' => true ) ) );
	if ( '' === $large && '' === $small ) {
		return '';
	}

	// The switch rules are in the main stylesheet.
	wp_enqueue_style( 'planche-contact' );

	return '<div class="plco-ecran-large">' . $large . '</div>'
		. '<div class="plco-ecran-mobile">' . $small . '</div>';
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

	$s       = plco_get_settings();
	$justify = array(
		'center' => 'center',
		'left'   => 'flex-start',
		'right'  => 'flex-end',
	);
	$style   = sprintf(
		'--plco-logo-max-height:%1$dpx;--plco-logo-max-width:%2$dpx;--plco-gap-column:%3$dpx;--plco-gap-row:%4$dpx;--plco-grid-justify:%5$s;--plco-grid-text-align:%6$s',
		$s['grid_logo_height'],
		$s['grid_logo_width'],
		$s['grid_gap'],
		(int) round( $s['grid_gap'] * 0.6 ),
		$justify[ $s['grid_align'] ],
		$s['grid_align']
	);

	return '<section class="plco-logos" aria-label="' . esc_attr( $label ) . '" style="' . esc_attr( $style ) . '">'
		. $heading
		. '<ul class="plco-logos__list">' . $items . '</ul>'
		. '</section>';
}

/**
 * Image size of film photos: 480×320, cropped to 3:2 (a frame at 2× density,
 * and small slideshows).
 */
function plco_register_image_size() {
	add_image_size( 'plco-film', 480, 320, true );
}
add_action( 'init', 'plco_register_image_size' );

/**
 * Creates the plco-film size of a photo chosen before the size existed.
 *
 * @param int $attachment_id Attachment ID.
 */
function plco_ensure_film_size( $attachment_id ) {
	$meta = wp_get_attachment_metadata( $attachment_id );
	if ( ! is_array( $meta ) || ! empty( $meta['sizes']['plco-film'] ) ) {
		return;
	}
	$file = get_attached_file( $attachment_id );
	if ( ! $file || ! file_exists( $file ) ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$resized = image_make_intermediate_size( $file, 480, 320, true );
	if ( $resized ) {
		$meta['sizes']['plco-film'] = $resized;
		wp_update_attachment_metadata( $attachment_id, $meta );
	}
}

/**
 * Size to use for a film photo from the media library: the requested size
 * when it exists for this image, otherwise "medium" (never the full image).
 *
 * @param int    $attachment_id Attachment ID.
 * @param string $size          Requested size.
 * @return string
 */
function plco_film_image_size( $attachment_id, $size ) {
	$meta = wp_get_attachment_metadata( $attachment_id );
	return ( is_array( $meta ) && ! empty( $meta['sizes'][ $size ] ) ) ? $size : 'medium';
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
function plco_get_member_film_image_url( $post_id, $size = 'plco-film' ) {
	$url     = '';
	$film_id = (int) get_post_meta( $post_id, '_plco_film_image', true );
	if ( $film_id ) {
		$url = (string) wp_get_attachment_image_url( $film_id, plco_film_image_size( $film_id, $size ) );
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
 * Whether a URL leads to another website than this one.
 *
 * @param string $url URL.
 * @return bool
 */
function plco_is_external_url( $url ) {
	$host = wp_parse_url( $url, PHP_URL_HOST );
	if ( ! $host ) {
		return false;
	}
	$home = wp_parse_url( home_url(), PHP_URL_HOST );

	return strtolower( (string) $host ) !== strtolower( (string) $home );
}

/**
 * Featured frame of the film, from the settings, or null when it is off or
 * has no text. It is not a member: it only exists in the film items.
 *
 * @return array|null Film item (see plco_render_film()).
 */
function plco_get_featured_film_item() {
	$s = plco_get_settings();
	if ( ! $s['featured_enabled'] || '' === $s['featured_text'] ) {
		return null;
	}

	$img    = '';
	$srcset = '';
	if ( $s['featured_image'] ) {
		$size   = plco_film_image_size( $s['featured_image'], 'plco-film' );
		$img    = (string) wp_get_attachment_image_url( $s['featured_image'], $size );
		$srcset = (string) wp_get_attachment_image_srcset( $s['featured_image'], $size );
	}

	$url      = $s['featured_url'];
	$external = '' !== $url && plco_is_external_url( $url );

	return array(
		'url'      => $url,
		'img'      => $img,
		'srcset'   => $srcset,
		'name'     => $s['featured_text'],
		'label'    => $external
			? sprintf(
				/* translators: %s: text of the featured frame. */
				__( '%s (opens in a new tab)', 'planche-contact' ),
				$s['featured_text']
			)
			: $s['featured_text'],
		'external' => $external,
		'class'    => 'plco-featured',
	);
}

/**
 * Film strip: member photos scrolling in a strip of negative.
 * Members without a film photo are left out. The featured frame (settings)
 * is added once per loop, at the start, in the middle or at the end.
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
		// Media library photo: several sizes, the browser picks the smallest fit.
		$film_id = (int) get_post_meta( $member->ID, '_plco_film_image', true );
		$srcset  = $film_id ? (string) wp_get_attachment_image_srcset( $film_id, plco_film_image_size( $film_id, 'plco-film' ) ) : '';
		$name    = wp_strip_all_tags( get_the_title( $member ) );

		$items[] = array(
			'url'      => (string) get_post_meta( $member->ID, '_plco_url', true ),
			'img'      => $img,
			'srcset'   => $srcset,
			'name'     => $name,
			'label'    => sprintf(
				/* translators: %s: member name. */
				__( '%s (website, opens in a new tab)', 'planche-contact' ),
				$name
			),
			'external' => true,
			'class'    => '',
		);
	}

	$featured = plco_get_featured_film_item();
	if ( $featured ) {
		$position = plco_get_settings()['featured_position'];
		if ( 'end' === $position ) {
			$items[] = $featured;
		} elseif ( 'middle' === $position ) {
			// After the first half of the members (rounded down).
			array_splice( $items, (int) floor( count( $items ) / 2 ), 0, array( $featured ) );
		} else {
			array_unshift( $items, $featured );
		}
	}

	/**
	 * Filters the frames of a film, once per loop (the copy that makes the
	 * loop seamless is built afterwards).
	 *
	 * Each item is an array: `url` (link, '' for none), `img` (image URL,
	 * '' for a text frame), `srcset`, `name` (text on the frame), `label`
	 * (accessible name of the link), `external` (opens in a new tab) and
	 * `class` (extra CSS classes, 'plco-featured' for the featured frame).
	 *
	 * @param array[] $items Film items.
	 * @param array   $args  Display arguments (`title`, `mobile`, `categories`).
	 */
	$items = apply_filters( 'plco_filmstrip_items', $items, $args );
	$items = is_array( $items ) ? array_values( array_filter( $items, 'is_array' ) ) : array();

	if ( ! $items ) {
		return '';
	}

	wp_enqueue_style( 'planche-contact-film' );

	$s     = plco_get_settings();
	$frame = plco_film_frame( $s['film_height'] );

	// Under 900px, the strip only shows with this class. The phone version of
	// [planche_contact mobile="pellicule"] always shows it.
	$mobile = ! empty( $args['mobile'] )
		|| 'everywhere' === $s['film_mobile']
		|| ( 'front' === $s['film_mobile'] && is_front_page() );

	// Two passes: the second one, hidden from assistive technologies, makes
	// the loop seamless (scrolls by -50%).
	$html = '';
	foreach ( array( false, true ) as $clone ) {
		foreach ( $items as $item ) {
			$item = wp_parse_args(
				$item,
				array(
					'url'      => '',
					'img'      => '',
					'srcset'   => '',
					'name'     => '',
					'label'    => '',
					'external' => true,
					'class'    => '',
				)
			);
			$name = (string) $item['name'];
			$url  = (string) $item['url'];

			if ( '' !== (string) $item['img'] ) {
				$inner = sprintf(
					'<img src="%1$s"%5$s alt="" width="%2$d" height="%3$d" loading="lazy" decoding="async"><span class="plco-film__name">%4$s</span>',
					esc_url( $item['img'] ),
					$frame['w'],
					$frame['h'],
					esc_html( $name ),
					'' !== (string) $item['srcset'] ? sprintf( ' srcset="%1$s" sizes="%2$dpx"', esc_attr( $item['srcset'] ), $frame['w'] ) : ''
				);
			} else {
				$inner = '<span class="plco-film__text">' . esc_html( $name ) . '</span>';
			}

			if ( '' !== $url ) {
				$label = '' !== (string) $item['label'] ? (string) $item['label'] : $name;
				$inner = sprintf(
					'<a href="%1$s"%2$s%3$s>%4$s</a>',
					esc_url( $url ),
					$item['external'] ? ' target="_blank" rel="noopener"' : '',
					$clone ? ' tabindex="-1"' : ' aria-label="' . esc_attr( $label ) . '"',
					$inner
				);
			} else {
				$inner = '<span class="plco-film__still">' . $inner . '</span>';
			}

			$class = trim( 'plco-film__frame ' . (string) $item['class'] );
			$html .= '<li class="' . esc_attr( $class ) . '"' . ( $clone ? ' aria-hidden="true"' : '' ) . '>' . $inner . '</li>';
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
 * Displays: grille (grid), pellicule (film), diaporama (slideshow).
 * English aliases: category, display, title.
 * mobile="…" (same values as affichage): another display under 900px.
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
			'mobile'    => '',
		),
		$atts,
		$tag
	);

	$slugs = array_values( array_filter( array_map( 'sanitize_title', explode( ',', plco_shortcode_att( $atts, 'categorie', 'category' ) ) ) ) );
	$mode  = 'planche_contact_logos' === $tag ? 'grid' : plco_shortcode_att( $atts, 'affichage', 'display' );

	return plco_render(
		$mode,
		$slugs,
		array( 'title' => sanitize_text_field( plco_shortcode_att( $atts, 'titre', 'title' ) ) ),
		(string) $atts['mobile']
	);
}
add_shortcode( 'planche_contact', 'plco_shortcode' );

// Lot 1 shortcode, kept as an alias of the grid display.
add_shortcode( 'planche_contact_logos', 'plco_shortcode' );
