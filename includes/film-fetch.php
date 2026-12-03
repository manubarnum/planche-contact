<?php
/**
 * Automatic film photos (opt-in setting "Automatic photos").
 *
 * For members of the categories chosen in the settings (by default all but
 * "partenaire") with a website and no chosen film photo, a photo is looked up,
 * in this order:
 *  1. a random photo from the Piwigo gallery API (ws.php) of the website;
 *  2. the cover of a random public album of a Lychee gallery (api/v2);
 *  3. the og:image of the home page (generic images excluded);
 *  4. the first jpg/webp/png <img> of the home page (Coppermine thumbnails
 *     replaced by their larger versions; a bare JavaScript or meta refresh
 *     redirection is followed once).
 *
 * The photo is downloaded by this server, cropped to 480×320 and stored in
 * uploads/planche-contact/: visitors never connect to member websites.
 * Refreshed weekly by WP-Cron, when a member is saved, and on demand from the
 * settings page. Nothing runs while the setting is off. Automatic photos are
 * only used by the film display.
 *
 * @package PlancheContact
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether automatic photos are enabled.
 *
 * @return bool
 */
function plco_fetch_enabled() {
	return plco_get_settings()['auto_fetch'];
}

/**
 * Whether a member may get an automatic photo: it belongs to at least one of
 * the categories checked in the settings (partners keep their logo).
 *
 * @param int $post_id Member ID.
 * @return bool
 */
function plco_fetch_member_eligible( $post_id ) {
	$categories = plco_get_settings()['fetch_categories'];
	return $categories && has_term( $categories, 'plco_category', $post_id );
}

/**
 * User agent of the requests. Not the default "WordPress/x.y; url", which
 * some shared hosts answer with HTTP 429.
 *
 * @return string
 */
function plco_fetch_user_agent() {
	return 'PlancheContact/' . PLCO_VERSION . '; +' . home_url( '/' );
}

/**
 * Storage folder of the automatic photos.
 *
 * @return array{dir:string, url:string}
 */
function plco_fetch_storage() {
	$up = wp_upload_dir();
	return array(
		'dir' => trailingslashit( $up['basedir'] ) . 'planche-contact',
		'url' => trailingslashit( $up['baseurl'] ) . 'planche-contact',
	);
}

/**
 * GET request returning the body, or a WP_Error.
 *
 * @param string $url URL.
 * @return string|WP_Error
 */
function plco_fetch_get( $url ) {
	$r = wp_safe_remote_get(
		$url,
		array(
			'timeout'             => 10,
			'redirection'         => 3,
			'user-agent'          => plco_fetch_user_agent(),
			'limit_response_size' => 2 * MB_IN_BYTES,
		)
	);
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	$code = (int) wp_remote_retrieve_response_code( $r );
	if ( 200 !== $code ) {
		/* translators: %d: HTTP status code. */
		return new WP_Error( 'plco_http', sprintf( __( 'HTTP error %d', 'planche-contact' ), $code ) );
	}
	return wp_remote_retrieve_body( $r );
}

/**
 * Random photo of a Piwigo gallery, or null when the website is not a Piwigo.
 *
 * @param string $site Website URL.
 * @return string|null
 */
function plco_fetch_from_piwigo( $site ) {
	$api  = untrailingslashit( preg_replace( '#/index\.php.*$#', '', $site ) ) . '/ws.php';
	$api  = add_query_arg(
		array(
			'format'    => 'json',
			'method'    => 'pwg.categories.getImages',
			'recursive' => 'true',
			'order'     => 'random',
			'per_page'  => 1,
		),
		$api
	);
	$body = plco_fetch_get( $api );
	if ( is_wp_error( $body ) ) {
		return null;
	}
	$data = json_decode( $body, true );
	if ( ! is_array( $data ) || 'ok' !== ( isset( $data['stat'] ) ? $data['stat'] : '' ) ) {
		return null;
	}
	$img = isset( $data['result']['images'][0] ) ? $data['result']['images'][0] : array();
	if ( ! empty( $img['derivatives']['medium']['url'] ) ) {
		return (string) $img['derivatives']['medium']['url'];
	}
	return ! empty( $img['element_url'] ) ? (string) $img['element_url'] : null;
}

/**
 * Cover of a random public album of a Lychee gallery (version 6 or later).
 *
 * Lychee's API needs a session: the home page is read first for its cookies
 * and XSRF token, then the public albums are listed (api/v2/Albums).
 *
 * @param string $site Website URL.
 * @return string[] Image URLs to try, best first (empty when not a Lychee).
 */
function plco_fetch_from_lychee( $site ) {
	$args = array(
		'timeout'             => 10,
		'redirection'         => 3,
		'user-agent'          => plco_fetch_user_agent(),
		'limit_response_size' => 2 * MB_IN_BYTES,
	);

	$home = wp_safe_remote_get( $site, $args );
	if ( is_wp_error( $home ) || 200 !== (int) wp_remote_retrieve_response_code( $home )
		|| ! preg_match( '/<meta[^>]+name=["\']generator["\'][^>]+content=["\']Lychee\s*v?(\d+)/i', wp_remote_retrieve_body( $home ), $m )
		|| (int) $m[1] < 6 ) {
		return array();
	}

	// The gallery may live in a subfolder reached by redirection (/public/).
	$base = $site;
	if ( isset( $home['http_response'] ) && is_object( $home['http_response'] ) && method_exists( $home['http_response'], 'get_response_object' ) ) {
		$base = (string) $home['http_response']->get_response_object()->url;
	}

	$cookies = wp_remote_retrieve_cookies( $home );
	$xsrf    = '';
	foreach ( $cookies as $cookie ) {
		if ( 'XSRF-TOKEN' === $cookie->name ) {
			$xsrf = rawurldecode( $cookie->value );
		}
	}

	$albums = wp_safe_remote_get(
		trailingslashit( $base ) . 'api/v2/Albums',
		array_merge(
			$args,
			array(
				'cookies' => $cookies,
				'headers' => array(
					'Accept'       => 'application/json',
					'Content-Type' => 'application/json',
					'X-XSRF-TOKEN' => $xsrf,
				),
			)
		)
	);
	if ( is_wp_error( $albums ) || 200 !== (int) wp_remote_retrieve_response_code( $albums ) ) {
		return array();
	}

	$data   = json_decode( wp_remote_retrieve_body( $albums ), true );
	$thumbs = array();
	foreach ( array( 'albums', 'pinned_albums' ) as $key ) {
		if ( empty( $data[ $key ] ) || ! is_array( $data[ $key ] ) ) {
			continue;
		}
		foreach ( $data[ $key ] as $album ) {
			if ( ! empty( $album['thumb']['thumb'] ) && is_string( $album['thumb']['thumb'] ) ) {
				$thumbs[] = $album['thumb']['thumb'];
			}
		}
	}
	if ( ! $thumbs ) {
		return array();
	}

	// The album cover is a small variant: larger ones first.
	$src = WP_Http::make_absolute_url( $thumbs[ wp_rand( 0, count( $thumbs ) - 1 ) ], $base );
	if ( preg_match( '#^(.*/uploads/)(?:thumb2x|thumb|small2x|small)(/.+)$#', $src, $v ) ) {
		return array( $v[1] . 'medium' . $v[2], $v[1] . 'small2x' . $v[2], $v[1] . 'small' . $v[2] );
	}
	return array( $src );
}

/**
 * og:image, otherwise the first usable <img> of the home page.
 *
 * A home page without images that only redirects in JavaScript or with a
 * meta refresh is followed once. For a Coppermine thumbnail (thumb_*), the
 * intermediate (normal_*) and original pictures are tried first.
 *
 * @param string $site  Website URL.
 * @param int    $depth Redirections already followed.
 * @return string[] Image URLs to try, best first (empty when none).
 */
function plco_fetch_from_html( $site, $depth = 0 ) {
	$r = wp_safe_remote_get(
		$site,
		array(
			'timeout'             => 10,
			'redirection'         => 3,
			'user-agent'          => plco_fetch_user_agent(),
			'limit_response_size' => 2 * MB_IN_BYTES,
		)
	);
	if ( is_wp_error( $r ) || 200 !== (int) wp_remote_retrieve_response_code( $r ) ) {
		return array();
	}
	$html = wp_remote_retrieve_body( $r );

	// Base of relative URLs: the address reached after HTTP redirections.
	$base = $site;
	if ( isset( $r['http_response'] ) && is_object( $r['http_response'] ) && method_exists( $r['http_response'], 'get_response_object' ) ) {
		$base = (string) $r['http_response']->get_response_object()->url;
	}

	$candidates = array();
	if ( preg_match( '/<meta[^>]+property=["\']og:image["\'][^>]*>/i', $html, $m )
		&& preg_match( '/content=["\']([^"\']+)/i', $m[0], $c ) ) {
		$candidates[] = $c[1];
	}
	if ( preg_match_all( '/<img[^>]+src=["\']([^"\']+\.(?:jpe?g|webp|png)(?:\?[^"\']*)?)["\']/i', $html, $m ) ) {
		$candidates = array_merge( $candidates, $m[1] );
	}

	$urls = array();
	foreach ( $candidates as $src ) {
		$src = html_entity_decode( $src, ENT_QUOTES );
		// Generic images (Lychee: dist/cat.webp), logos, icons and badges.
		if ( preg_match( '#(^|/)dist/|logo|icon|avatar|favicon|badge|button|licensebuttons|88x31#i', $src ) ) {
			continue;
		}
		$src = WP_Http::make_absolute_url( $src, $base );

		// Coppermine: thumb_x.jpg -> normal_x.jpg (intermediate), x.jpg (original).
		if ( preg_match( '#^(.*/)thumb_([^/?]+)$#', $src, $t ) ) {
			array_push( $urls, $t[1] . 'normal_' . $t[2], $t[1] . $t[2], $src );
		} else {
			$urls[] = $src;
		}
		// A few images are enough: too small ones are skipped when stored.
		if ( count( $urls ) >= 6 ) {
			break;
		}
	}
	if ( $urls ) {
		return array_values( array_unique( $urls ) );
	}

	// No image: follow a JavaScript or meta refresh redirection, once.
	if ( ! $depth
		&& ( preg_match( '/(?:window|document)\.location(?:\.href)?\s*=\s*["\']([^"\']+)["\']/i', $html, $m )
			|| preg_match( '/<meta[^>]+http-equiv=["\']?refresh["\']?[^>]+content=["\'][^"\']*url=([^"\'>\s]+)/i', $html, $m ) ) ) {
		return plco_fetch_from_html( WP_Http::make_absolute_url( html_entity_decode( $m[1], ENT_QUOTES ), $base ), 1 );
	}

	return array();
}

/**
 * Downloads an image, crops it to 480×320 and stores it.
 *
 * @param string $src     Image URL.
 * @param int    $post_id Member ID.
 * @return string|WP_Error Path of the stored file.
 */
function plco_fetch_store( $src, $post_id ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';

	$tmp = wp_tempnam( 'plco-film' );
	$r   = wp_safe_remote_get(
		$src,
		array(
			'timeout'             => 15,
			'stream'              => true,
			'filename'            => $tmp,
			'user-agent'          => plco_fetch_user_agent(),
			'limit_response_size' => 15 * MB_IN_BYTES,
		)
	);
	if ( is_wp_error( $r ) ) {
		wp_delete_file( $tmp );
		return $r;
	}
	$code = (int) wp_remote_retrieve_response_code( $r );
	if ( 200 !== $code ) {
		wp_delete_file( $tmp );
		/* translators: %d: HTTP status code. */
		return new WP_Error( 'plco_http', sprintf( __( 'HTTP error %d', 'planche-contact' ), $code ) );
	}

	// GD rather than Imagick: Imagick keeps EXIF/ICC/XMP metadata, which can
	// weigh more than the thumbnail itself. Falls back to the default editor.
	$use_gd = static function () {
		return array( 'WP_Image_Editor_GD' );
	};
	add_filter( 'wp_image_editors', $use_gd );
	$editor = wp_get_image_editor( $tmp );
	remove_filter( 'wp_image_editors', $use_gd );
	if ( is_wp_error( $editor ) ) {
		$editor = wp_get_image_editor( $tmp );
	}
	if ( is_wp_error( $editor ) ) {
		wp_delete_file( $tmp );
		return $editor;
	}

	// Badges, buttons and spacers are not photos.
	$size = $editor->get_size();
	if ( empty( $size['width'] ) || empty( $size['height'] ) || $size['width'] < 120 || $size['height'] < 80 ) {
		wp_delete_file( $tmp );
		return new WP_Error( 'plco_small', __( 'Image too small.', 'planche-contact' ) );
	}

	$editor->set_quality( 75 );
	$editor->resize( 480, 320, true );

	$storage = plco_fetch_storage();
	wp_mkdir_p( $storage['dir'] );
	$base  = $storage['dir'] . '/' . absint( $post_id );
	$saved = new WP_Error( 'plco_save', __( 'The photo could not be saved.', 'planche-contact' ) );
	if ( $editor->supports_mime_type( 'image/webp' ) ) {
		$saved = $editor->save( $base . '.webp', 'image/webp' );
	}
	// WebP can fail (palette PNG with GD): JPEG instead.
	if ( is_wp_error( $saved ) || empty( $saved['path'] ) || ! filesize( $saved['path'] ) ) {
		$saved = $editor->save( $base . '.jpg', 'image/jpeg' );
		if ( file_exists( $base . '.webp' ) ) {
			wp_delete_file( $base . '.webp' );
		}
	}
	wp_delete_file( $tmp );

	return is_wp_error( $saved ) ? $saved : $saved['path'];
}

/**
 * Stored state of a member's automatic photo.
 *
 * @param int $post_id Member ID.
 * @return array
 */
function plco_fetch_entry( $post_id ) {
	$entry = get_post_meta( $post_id, '_plco_film_auto', true );
	return is_array( $entry ) ? $entry : array();
}

/**
 * Deletes a member's automatic photo and its state.
 *
 * @param int $post_id Member ID.
 */
function plco_fetch_forget( $post_id ) {
	$entry = plco_fetch_entry( $post_id );
	if ( ! empty( $entry['file'] ) ) {
		wp_delete_file( plco_fetch_storage()['dir'] . '/' . basename( $entry['file'] ) );
	}
	delete_post_meta( $post_id, '_plco_film_auto' );
}

/**
 * Updates a member's automatic photo. On failure, the previous photo is kept.
 *
 * @param int $post_id Member ID.
 * @return string Status: piwigo, lychee, page, failed, manual (has a chosen photo) or skipped.
 */
function plco_fetch_refresh_member( $post_id ) {
	$post_id = absint( $post_id );
	if ( 'plco_member' !== get_post_type( $post_id ) ) {
		return 'skipped';
	}
	if ( get_post_meta( $post_id, '_plco_film_image', true ) ) {
		return 'manual';
	}
	if ( ! plco_fetch_member_eligible( $post_id ) ) {
		plco_fetch_forget( $post_id );
		return 'skipped';
	}

	$site = (string) get_post_meta( $post_id, '_plco_url', true );
	if ( '' === $site ) {
		plco_fetch_forget( $post_id );
		return 'skipped';
	}

	$entry      = plco_fetch_entry( $post_id );
	$source     = 'piwigo';
	$piwigo     = plco_fetch_from_piwigo( $site );
	$candidates = $piwigo ? array( $piwigo ) : array();
	if ( ! $candidates ) {
		$source     = 'lychee';
		$candidates = plco_fetch_from_lychee( $site );
	}
	if ( ! $candidates ) {
		$source     = 'page';
		$candidates = plco_fetch_from_html( $site );
	}

	$src  = '';
	$file = new WP_Error( 'plco_none', __( 'No photo found on the website.', 'planche-contact' ) );
	foreach ( $candidates as $src ) {
		$file = plco_fetch_store( $src, $post_id );
		if ( ! is_wp_error( $file ) ) {
			break;
		}
	}

	if ( is_wp_error( $file ) ) {
		$entry['error']      = $file->get_error_message();
		$entry['checked_at'] = time();
		$entry['site']       = $site;
		update_post_meta( $post_id, '_plco_film_auto', $entry );
		return 'failed';
	}

	// Previous file with another extension (jpg -> webp).
	if ( ! empty( $entry['file'] ) && basename( $entry['file'] ) !== basename( $file ) ) {
		wp_delete_file( plco_fetch_storage()['dir'] . '/' . basename( $entry['file'] ) );
	}

	update_post_meta(
		$post_id,
		'_plco_film_auto',
		array(
			'file'       => basename( $file ),
			'source'     => $source,
			'origin'     => esc_url_raw( $src ),
			'site'       => $site,
			'fetched_at' => time(),
		)
	);
	return $source;
}

/**
 * Refreshes every visible member of the chosen categories with a website and
 * no chosen photo.
 *
 * @return array<string, int> Status => number of members.
 */
function plco_fetch_refresh_all() {
	$categories = plco_get_settings()['fetch_categories'];
	if ( ! plco_fetch_enabled() || ! $categories ) {
		return array();
	}
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}

	$ids = get_posts(
		array(
			'post_type'      => 'plco_member',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'plco_category',
					'field'    => 'slug',
					'terms'    => $categories,
				),
			),
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'relation' => 'AND',
				array(
					'key'     => '_plco_url',
					'compare' => 'EXISTS',
				),
				array(
					'key'     => '_plco_film_image',
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'     => '_plco_hidden',
					'compare' => 'NOT EXISTS',
				),
			),
		)
	);

	$count = array();
	$retry = array();
	foreach ( $ids as $i => $id ) {
		// Member websites often share a host, which may answer HTTP 429
		// (Too Many Requests) to close requests.
		if ( $i ) {
			sleep( 3 );
		}
		$status           = plco_fetch_refresh_member( $id );
		$count[ $status ] = ( isset( $count[ $status ] ) ? $count[ $status ] : 0 ) + 1;

		if ( 'failed' === $status && empty( plco_fetch_entry( $id )['file'] ) ) {
			$retry[] = $id;
		}
	}

	// Website still without any photo after a failure: isolated, spaced retry.
	foreach ( $retry as $i => $id ) {
		wp_schedule_single_event( time() + ( $i + 1 ) * 10 * MINUTE_IN_SECONDS, 'plco_film_refresh_one', array( $id ) );
	}

	// Members no longer concerned (category, hidden, chosen photo…): their
	// automatic photo is deleted.
	$stale = get_posts(
		array(
			'post_type'      => 'plco_member',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'post__not_in'   => $ids ? $ids : array( 0 ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
			'meta_key'       => '_plco_film_auto', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		)
	);
	foreach ( $stale as $id ) {
		plco_fetch_forget( $id );
	}

	return $count;
}
add_action( 'plco_film_refresh', 'plco_fetch_refresh_all' );

/**
 * Cron callback for a single member.
 *
 * @param int $post_id Member ID.
 */
function plco_fetch_refresh_one( $post_id ) {
	if ( plco_fetch_enabled() ) {
		plco_fetch_refresh_member( $post_id );
	}
}
add_action( 'plco_film_refresh_one', 'plco_fetch_refresh_one' );

/**
 * Keeps the weekly event in line with the setting. Checked on init rather
 * than on activation: an update by zip does not run the activation hook.
 */
function plco_fetch_schedule() {
	$next = wp_next_scheduled( 'plco_film_refresh' );
	if ( plco_fetch_enabled() && ! $next ) {
		wp_schedule_event( time() + MINUTE_IN_SECONDS, 'weekly', 'plco_film_refresh' );
	} elseif ( ! plco_fetch_enabled() && $next ) {
		plco_fetch_unschedule();
	}
}
add_action( 'init', 'plco_fetch_schedule' );

/**
 * Removes the scheduled events (setting off, plugin deactivated).
 */
function plco_fetch_unschedule() {
	wp_clear_scheduled_hook( 'plco_film_refresh' );
	wp_unschedule_hook( 'plco_film_refresh_one' );
}

/**
 * Member saved: fetches a photo right away when the website changed or none
 * was fetched yet (not through WP-Cron, which some sites disable).
 *
 * @param int     $post_id Member ID.
 * @param WP_Post $post    Member.
 */
function plco_fetch_on_save( $post_id, $post ) {
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! plco_fetch_enabled() ) {
		return;
	}
	if ( 'publish' !== $post->post_status || get_post_meta( $post_id, '_plco_hidden', true ) || get_post_meta( $post_id, '_plco_film_image', true ) ) {
		return;
	}

	$site  = (string) get_post_meta( $post_id, '_plco_url', true );
	$entry = plco_fetch_entry( $post_id );
	if ( '' === $site || ! plco_fetch_member_eligible( $post_id ) ) {
		plco_fetch_forget( $post_id );
		return;
	}
	if ( empty( $entry['file'] ) || ( isset( $entry['site'] ) ? $entry['site'] : '' ) !== $site ) {
		plco_fetch_refresh_member( $post_id );
	}
}
add_action( 'save_post_plco_member', 'plco_fetch_on_save', 20, 2 );

/**
 * Deletes the automatic photo of a deleted member.
 *
 * @param int $post_id Post ID.
 */
function plco_fetch_on_delete( $post_id ) {
	if ( 'plco_member' === get_post_type( $post_id ) ) {
		plco_fetch_forget( $post_id );
	}
}
add_action( 'before_delete_post', 'plco_fetch_on_delete' );

/**
 * Provides the automatic photo when the member has no chosen photo.
 *
 * @param string $url     Photo URL so far.
 * @param int    $post_id Member ID.
 * @return string
 */
function plco_fetch_image_url( $url, $post_id ) {
	if ( '' !== $url || ! plco_fetch_enabled() || ! plco_fetch_member_eligible( $post_id ) ) {
		return $url;
	}
	$entry = plco_fetch_entry( $post_id );
	if ( empty( $entry['file'] ) ) {
		return $url;
	}
	$storage = plco_fetch_storage();
	$file    = basename( $entry['file'] );
	if ( ! file_exists( $storage['dir'] . '/' . $file ) ) {
		return $url;
	}
	return $storage['url'] . '/' . rawurlencode( $file ) . '?v=' . (int) $entry['fetched_at'];
}
add_filter( 'plco_member_film_image_url', 'plco_fetch_image_url', 10, 2 );

/* ------------------------------------------------------------------- admin */

/**
 * Status of the automatic photo in the member meta box.
 *
 * @param WP_Post $post Member.
 */
function plco_fetch_meta_box_status( $post ) {
	if ( ! plco_fetch_enabled() || get_post_meta( $post->ID, '_plco_film_image', true ) || ! plco_fetch_member_eligible( $post->ID ) ) {
		return;
	}

	$entry = plco_fetch_entry( $post->ID );
	$url   = plco_fetch_image_url( '', $post->ID );

	echo '<div class="plco-film-auto">';
	if ( $url ) {
		echo '<p><img src="' . esc_url( $url ) . '" alt="" width="120" height="80" style="object-fit:cover"></p><p class="description">';
		printf(
			/* translators: %s: date. */
			esc_html__( 'Automatic photo, fetched on %s from the member website.', 'planche-contact' ),
			esc_html( wp_date( get_option( 'date_format' ), (int) $entry['fetched_at'] ) )
		);
		echo '</p>';
	} elseif ( ! empty( $entry['error'] ) ) {
		echo '<p class="description">';
		printf(
			/* translators: %s: error message. */
			esc_html__( 'No automatic photo: %s', 'planche-contact' ),
			esc_html( $entry['error'] )
		);
		echo '</p>';
	} else {
		echo '<p class="description">' . esc_html__( 'An automatic photo will be fetched from the website when the member is saved.', 'planche-contact' ) . '</p>';
	}
	echo '</div>';
}
add_action( 'plco_film_meta_box', 'plco_fetch_meta_box_status' );

/**
 * "Refresh photos now" button on the settings page.
 *
 * @param array $settings Current settings.
 */
function plco_fetch_settings_button( $settings ) {
	if ( empty( $settings['auto_fetch'] ) ) {
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display of the result of a nonce-checked action.
	if ( isset( $_GET['plco_refreshed'] ) ) {
		$updated = isset( $_GET['plco_updated'] ) ? absint( $_GET['plco_updated'] ) : 0;
		$failed  = isset( $_GET['plco_failed'] ) ? absint( $_GET['plco_failed'] ) : 0;
		echo '<div class="notice notice-success is-dismissible"><p>';
		printf(
			/* translators: 1: number of updated photos, 2: number of failures. */
			esc_html__( 'Photos refreshed: %1$d updated, %2$d failed.', 'planche-contact' ),
			(int) $updated,
			(int) $failed
		);
		echo '</p></div>';
	}
	// phpcs:enable
	?>
	<h2><?php esc_html_e( 'Automatic photos', 'planche-contact' ); ?></h2>
	<p><?php esc_html_e( 'Photos are refreshed once a week. You can also refresh them now; this can take a minute.', 'planche-contact' ); ?></p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="plco_film_refresh">
		<?php wp_nonce_field( 'plco_film_refresh' ); ?>
		<?php submit_button( __( 'Refresh photos now', 'planche-contact' ), 'secondary', 'submit', false ); ?>
	</form>
	<?php
}
add_action( 'plco_settings_page_after', 'plco_fetch_settings_button' );

/**
 * Handles the "Refresh photos now" button.
 */
function plco_fetch_handle_refresh() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'planche-contact' ), 403 );
	}
	check_admin_referer( 'plco_film_refresh' );

	$count   = plco_fetch_refresh_all();
	$updated = 0;
	foreach ( array( 'piwigo', 'lychee', 'page' ) as $source ) {
		$updated += isset( $count[ $source ] ) ? $count[ $source ] : 0;
	}

	wp_safe_redirect(
		add_query_arg(
			array(
				'post_type'      => 'plco_member',
				'page'           => 'plco-settings',
				'plco_refreshed' => 1,
				'plco_updated'   => $updated,
				'plco_failed'    => isset( $count['failed'] ) ? $count['failed'] : 0,
			),
			admin_url( 'edit.php' )
		)
	);
	exit;
}
add_action( 'admin_post_plco_film_refresh', 'plco_fetch_handle_refresh' );
