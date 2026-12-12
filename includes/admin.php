<?php
/**
 * Admin screens: meta box, list columns and ordering.
 *
 * @package PlancheContact
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Title placeholder on the member edit screen.
 *
 * @param string  $text Placeholder text.
 * @param WP_Post $post Current post.
 * @return string
 */
function plco_title_placeholder( $text, $post ) {
	if ( 'plco_member' === $post->post_type ) {
		return __( 'Member name', 'planche-contact' );
	}
	return $text;
}
add_filter( 'enter_title_here', 'plco_title_placeholder', 10, 2 );

/* ---------------------------------------------------------------- meta box */

/**
 * Registers the "Details" meta box.
 */
function plco_add_meta_box() {
	add_meta_box(
		'plco_details',
		__( 'Details', 'planche-contact' ),
		'plco_render_meta_box',
		'plco_member',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes_plco_member', 'plco_add_meta_box' );

/**
 * Removes the meta boxes added by other plugins (SEO, sharing, cookies…) from
 * the member edit screen: a member is not a public page, they do not apply.
 * Kept: publish, logo, attributes (order), category and the plugin's own
 * boxes (`plco_` prefix).
 */
function plco_filter_meta_boxes() {
	global $wp_meta_boxes;

	if ( empty( $wp_meta_boxes['plco_member'] ) || ! is_array( $wp_meta_boxes['plco_member'] ) ) {
		return;
	}

	/**
	 * Filters the meta boxes kept on the member edit screen, besides the
	 * plugin's own boxes (IDs starting with `plco_`), which are always kept.
	 *
	 * @param string[] $allowed Meta box IDs.
	 */
	$allowed = (array) apply_filters(
		'plco_allowed_meta_boxes',
		array( 'submitdiv', 'postimagediv', 'pageparentdiv', 'plco_categorydiv' )
	);

	foreach ( $wp_meta_boxes['plco_member'] as $context => $priorities ) {
		foreach ( (array) $priorities as $priority => $boxes ) {
			foreach ( (array) $boxes as $id => $box ) {
				if ( false === $box || 0 === strpos( (string) $id, 'plco_' ) || in_array( $id, $allowed, true ) ) {
					continue;
				}
				remove_meta_box( $id, 'plco_member', $context );
			}
		}
	}
}
add_action( 'add_meta_boxes_plco_member', 'plco_filter_meta_boxes', PHP_INT_MAX );

/**
 * Renders the "Details" meta box.
 *
 * @param WP_Post $post Current post.
 */
function plco_render_meta_box( $post ) {
	$url    = get_post_meta( $post->ID, '_plco_url', true );
	$hidden = (bool) get_post_meta( $post->ID, '_plco_hidden', true );

	wp_nonce_field( 'plco_save_member', 'plco_member_nonce' );
	?>
	<p>
		<label for="plco_url"><strong><?php esc_html_e( 'Website', 'planche-contact' ); ?></strong></label>
		<input type="url" id="plco_url" name="plco_url" value="<?php echo esc_attr( $url ); ?>" class="widefat" placeholder="https://">
	</p>
	<p class="description"><?php esc_html_e( 'Optional. The logo will link to this address (opens in a new tab).', 'planche-contact' ); ?></p>
	<p>
		<label for="plco_hidden">
			<input type="checkbox" id="plco_hidden" name="plco_hidden" value="1" <?php checked( $hidden ); ?>>
			<?php esc_html_e( 'Hide this member from the public display', 'planche-contact' ); ?>
		</label>
	</p>
	<p class="description"><?php esc_html_e( 'Display order: use the "Order" field of the "Attributes" box (lowest first, then by name).', 'planche-contact' ); ?></p>

	<?php
	$film_id  = (int) get_post_meta( $post->ID, '_plco_film_image', true );
	$film_img = $film_id ? wp_get_attachment_image( $film_id, 'thumbnail' ) : '';
	?>
	<hr>
	<p><strong><?php esc_html_e( 'Film photo', 'planche-contact' ); ?></strong></p>
	<div class="plco-film-field">
		<input type="hidden" id="plco_film_image" name="plco_film_image" value="<?php echo esc_attr( $film_img ? $film_id : '' ); ?>">
		<div class="plco-film-field__preview"><?php echo wp_kses_post( $film_img ); ?></div>
		<p>
			<button type="button" class="button plco-film-field__choose"><?php esc_html_e( 'Choose a photo', 'planche-contact' ); ?></button>
			<button type="button" class="button-link plco-film-field__remove"<?php echo $film_img ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove photo', 'planche-contact' ); ?></button>
		</p>
	</div>
	<p class="description"><?php esc_html_e( 'Photo shown in the film display (cropped to 3:2). Separate from the logo.', 'planche-contact' ); ?></p>
	<?php
	/**
	 * Fires at the end of the film photo section of the member meta box.
	 *
	 * @param WP_Post $post Current member.
	 */
	do_action( 'plco_film_meta_box', $post );
}

/**
 * Loads the media library and the photo picker script on the member edit
 * screen and on the settings page (featured frame image).
 *
 * @param string $hook_suffix Current admin page.
 */
function plco_admin_enqueue( $hook_suffix ) {
	$screen = get_current_screen();
	if ( ! $screen ) {
		return;
	}

	$edit     = in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) && 'plco_member' === $screen->post_type;
	$settings = 'plco_member_page_plco-settings' === $screen->id;
	if ( ! $edit && ! $settings ) {
		return;
	}

	wp_enqueue_media();
	wp_enqueue_script( 'plco-admin-media', PLCO_URL . 'assets/js/admin-media.js', array( 'jquery' ), PLCO_VERSION, true );
	wp_localize_script(
		'plco-admin-media',
		'plcoMedia',
		$edit
			? array(
				'title'  => __( 'Film photo', 'planche-contact' ),
				'button' => __( 'Use this photo', 'planche-contact' ),
			)
			: array(
				'title'  => __( 'Featured frame image', 'planche-contact' ),
				'button' => __( 'Use this image', 'planche-contact' ),
			)
	);
}
add_action( 'admin_enqueue_scripts', 'plco_admin_enqueue' );

/**
 * Saves the meta box fields.
 *
 * @param int $post_id Post ID.
 */
function plco_save_member( $post_id ) {
	if ( ! isset( $_POST['plco_member_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['plco_member_nonce'] ) ), 'plco_save_member' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$url = isset( $_POST['plco_url'] ) ? esc_url_raw( trim( wp_unslash( $_POST['plco_url'] ) ), array( 'http', 'https' ) ) : '';
	if ( '' !== $url ) {
		update_post_meta( $post_id, '_plco_url', $url );
	} else {
		delete_post_meta( $post_id, '_plco_url' );
	}

	if ( ! empty( $_POST['plco_hidden'] ) ) {
		update_post_meta( $post_id, '_plco_hidden', 1 );
	} else {
		delete_post_meta( $post_id, '_plco_hidden' );
	}

	$film_id = isset( $_POST['plco_film_image'] ) ? absint( $_POST['plco_film_image'] ) : 0;
	if ( $film_id && wp_attachment_is_image( $film_id ) ) {
		update_post_meta( $post_id, '_plco_film_image', $film_id );
		plco_ensure_film_size( $film_id );
	} else {
		delete_post_meta( $post_id, '_plco_film_image' );
	}
}
add_action( 'save_post_plco_member', 'plco_save_member' );

/* ------------------------------------------------------------ list columns */

/**
 * Columns of the members list: logo, name, category, link, order.
 *
 * @param array $columns Default columns.
 * @return array
 */
function plco_list_columns( $columns ) {
	return array(
		'cb'                     => $columns['cb'],
		'plco_logo'              => __( 'Logo', 'planche-contact' ),
		'title'                  => __( 'Name', 'planche-contact' ),
		'taxonomy-plco_category' => __( 'Category', 'planche-contact' ),
		'plco_url'               => __( 'Link', 'planche-contact' ),
		'plco_order'             => __( 'Order', 'planche-contact' ),
	);
}
add_filter( 'manage_plco_member_posts_columns', 'plco_list_columns' );

/**
 * Renders the custom columns.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post ID.
 */
function plco_render_list_column( $column, $post_id ) {
	switch ( $column ) {
		case 'plco_logo':
			$logo = get_the_post_thumbnail( $post_id, array( 80, 80 ), array( 'style' => 'max-height:50px;max-width:80px;width:auto;height:auto' ) );
			echo $logo ? wp_kses_post( $logo ) : '&mdash;';
			break;

		case 'plco_url':
			$url = get_post_meta( $post_id, '_plco_url', true );
			if ( $url ) {
				printf(
					'<a href="%1$s" target="_blank" rel="noopener">%2$s</a>',
					esc_url( $url ),
					esc_html( preg_replace( '#^https?://#', '', untrailingslashit( $url ) ) )
				);
			} else {
				echo '&mdash;';
			}
			break;

		case 'plco_order':
			echo (int) get_post_field( 'menu_order', $post_id );
			break;
	}
}
add_action( 'manage_plco_member_posts_custom_column', 'plco_render_list_column', 10, 2 );

/**
 * Makes the Order column sortable.
 *
 * @param array $columns Sortable columns.
 * @return array
 */
function plco_sortable_columns( $columns ) {
	$columns['plco_order'] = 'menu_order';
	return $columns;
}
add_filter( 'manage_edit-plco_member_sortable_columns', 'plco_sortable_columns' );

/**
 * Default admin list order: by order, then by name.
 *
 * @param WP_Query $query Current query.
 */
function plco_admin_default_order( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || 'plco_member' !== $query->get( 'post_type' ) ) {
		return;
	}
	if ( ! $query->get( 'orderby' ) ) {
		$query->set(
			'orderby',
			array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			)
		);
	}
}
add_action( 'pre_get_posts', 'plco_admin_default_order' );

/**
 * Adds a "Hidden" state next to hidden members in the list.
 *
 * @param array   $states Post states.
 * @param WP_Post $post   Current post.
 * @return array
 */
function plco_post_states( $states, $post ) {
	if ( 'plco_member' === $post->post_type && get_post_meta( $post->ID, '_plco_hidden', true ) ) {
		$states['plco_hidden'] = __( 'Hidden', 'planche-contact' );
	}
	return $states;
}
add_filter( 'display_post_states', 'plco_post_states', 10, 2 );

/**
 * Removes the row actions added by other plugins (AI suggestions, duplication,
 * SEO…) from the members list. Kept: WordPress's own actions.
 *
 * @param string[] $actions Row actions, keyed by name.
 * @param WP_Post  $post    Current post.
 * @return string[]
 */
function plco_filter_row_actions( $actions, $post ) {
	if ( ! $post instanceof WP_Post || 'plco_member' !== $post->post_type ) {
		return $actions;
	}

	/**
	 * Filters the row actions kept in the members list.
	 *
	 * @param string[] $allowed Row action keys.
	 */
	$allowed = (array) apply_filters(
		'plco_allowed_row_actions',
		array( 'edit', 'inline hide-if-no-js', 'trash', 'untrash', 'delete', 'view' )
	);

	return array_intersect_key( $actions, array_flip( $allowed ) );
}
add_filter( 'post_row_actions', 'plco_filter_row_actions', PHP_INT_MAX, 2 );
