<?php
/**
 * Slideshow display ([planche_contact affichage="diaporama"]).
 *
 * One member at a time, fading to the next by itself. It pauses on hover and
 * while a link has the keyboard focus. Previous / pause / next buttons are an
 * option (off by default). Each member shows,
 * in this order: its film photo, its logo, an automatic photo (members without
 * a logo only), its name.
 *
 * @package PlancheContact
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Picture of a member in the slideshow.
 *
 * @param int    $post_id Member ID.
 * @param string $alt     Alternative text.
 * @param int    $width   Maximum display width, for the sizes attribute.
 * @return array{type:string, html:string} type: photo, logo or text.
 */
function plco_slideshow_picture( $post_id, $alt, $width ) {
	$sizes = sprintf( '(max-width: %1$dpx) 100vw, %1$dpx', $width );
	$attrs = array(
		'alt'      => $alt,
		'loading'  => 'lazy',
		'decoding' => 'async',
		'sizes'    => $sizes,
		'class'    => 'plco-slideshow__img',
	);

	// 1. Film photo chosen from the media library.
	$film_id = (int) get_post_meta( $post_id, '_plco_film_image', true );
	if ( $film_id ) {
		$html = wp_get_attachment_image( $film_id, plco_film_image_size( $film_id, 'plco-film' ), false, $attrs );
		if ( $html ) {
			return array(
				'type' => 'photo',
				'html' => $html,
			);
		}
	}

	// 2. Logo: partners and members with a logo always show it.
	$logo = get_the_post_thumbnail( $post_id, 'medium', $attrs );
	if ( $logo ) {
		return array(
			'type' => 'logo',
			'html' => $logo,
		);
	}

	// 3. Automatic photo (only for the categories chosen in the settings).
	$url = plco_get_member_film_image_url( $post_id );
	if ( '' !== $url ) {
		return array(
			'type' => 'photo',
			'html' => sprintf(
				'<img src="%1$s" alt="%2$s" width="480" height="320" loading="lazy" decoding="async" class="plco-slideshow__img">',
				esc_url( $url ),
				esc_attr( $alt )
			),
		);
	}

	return array(
		'type' => 'text',
		'html' => '',
	);
}

/**
 * Slideshow renderer.
 *
 * @param WP_Post[] $members Members to display.
 * @param array     $args    `title`: optional heading; `mobile`: phone version
 *                           of [planche_contact mobile="diaporama"] (at most 320px wide).
 * @return string
 */
function plco_render_slideshow( $members, $args ) {
	wp_enqueue_style( 'planche-contact-slideshow' );
	wp_enqueue_script( 'planche-contact-slideshow' );

	$s     = plco_get_settings();
	$total = count( $members );
	$width = empty( $args['mobile'] ) ? (int) $s['slideshow_width'] : min( (int) $s['slideshow_width'], 320 );

	$slides = '';
	foreach ( array_values( $members ) as $i => $member ) {
		$name    = wp_strip_all_tags( get_the_title( $member ) );
		$url     = (string) get_post_meta( $member->ID, '_plco_url', true );
		$picture = plco_slideshow_picture( $member->ID, $s['slideshow_names'] ? '' : $name, $width );

		$media = 'text' === $picture['type']
			? '<span class="plco-slideshow__media plco-slideshow__media--text">' . esc_html( $name ) . '</span>'
			: '<span class="plco-slideshow__media plco-slideshow__media--' . esc_attr( $picture['type'] ) . '">' . $picture['html'] . '</span>';

		$caption = '';
		if ( $s['slideshow_names'] && 'text' !== $picture['type'] ) {
			$caption = '<span class="plco-slideshow__name">' . esc_html( $name ) . '</span>';
		}

		$inner = $media . $caption;
		if ( '' !== $url ) {
			$inner = sprintf(
				'<a class="plco-slideshow__link" href="%1$s" target="_blank" rel="noopener">%2$s<span class="plco-sr-only"> %3$s</span></a>',
				esc_url( $url ),
				$inner,
				esc_html__( '(opens in a new tab)', 'planche-contact' )
			);
		}

		$slides .= sprintf(
			'<div class="plco-slideshow__slide%1$s" role="group" aria-roledescription="%2$s" aria-label="%3$s"%4$s>%5$s</div>',
			0 === $i ? ' is-active' : '',
			esc_attr__( 'slide', 'planche-contact' ),
			/* translators: 1: slide number, 2: number of slides. */
			esc_attr( sprintf( __( '%1$d of %2$d', 'planche-contact' ), $i + 1, $total ) ),
			0 === $i ? '' : ' inert',
			$inner
		);
	}

	// Optional buttons (setting), shown by the script.
	$controls = '';
	if ( $s['slideshow_controls'] && $total > 1 ) {
		$controls = sprintf(
			'<div class="plco-slideshow__controls" hidden>'
			. '<button type="button" class="plco-slideshow__prev" aria-label="%1$s"><span aria-hidden="true">&#8249;</span></button>'
			. '<button type="button" class="plco-slideshow__toggle" aria-label="%2$s" data-label-pause="%2$s" data-label-play="%3$s"><span class="plco-slideshow__icon-pause" aria-hidden="true">&#10074;&#10074;</span><span class="plco-slideshow__icon-play" aria-hidden="true">&#9654;</span></button>'
			. '<button type="button" class="plco-slideshow__next" aria-label="%4$s"><span aria-hidden="true">&#8250;</span></button>'
			. '</div>',
			esc_attr__( 'Previous slide', 'planche-contact' ),
			esc_attr__( 'Pause the slideshow', 'planche-contact' ),
			esc_attr__( 'Play the slideshow', 'planche-contact' ),
			esc_attr__( 'Next slide', 'planche-contact' )
		);
	}

	$title   = $args['title'];
	$heading = '' !== $title ? '<h2 class="plco-slideshow__title">' . esc_html( $title ) . '</h2>' : '';
	$label   = '' !== $title ? $title : __( 'Members', 'planche-contact' );

	return sprintf(
		'<section class="plco-slideshow" aria-roledescription="%1$s" aria-label="%2$s" data-duration="%3$d" style="--plco-slideshow-max:%4$dpx;--plco-slideshow-ratio:%5$s">%6$s<div class="plco-slideshow__viewport"%8$s>%7$s</div>%9$s</section>',
		esc_attr__( 'carousel', 'planche-contact' ),
		esc_attr( $label ),
		$s['slideshow_duration'] * 1000,
		$width,
		esc_attr( $s['slideshow_ratio'] ),
		$heading,
		$slides,
		'' !== $controls ? ' aria-live="off"' : '',
		$controls
	);
}
