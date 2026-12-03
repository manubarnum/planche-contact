<?php
/**
 * Post type, taxonomy and meta registration.
 *
 * @package PlancheContact
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the plco_member post type, the plco_category taxonomy and their meta.
 */
function plco_register_content_types() {
	register_post_type(
		'plco_member',
		array(
			'labels'              => array(
				'name'                  => _x( 'Members', 'post type general name', 'planche-contact' ),
				'singular_name'         => _x( 'Member', 'post type singular name', 'planche-contact' ),
				'menu_name'             => __( 'Planche Contact', 'planche-contact' ),
				'all_items'             => __( 'All Members', 'planche-contact' ),
				'add_new'               => __( 'Add New', 'planche-contact' ),
				'add_new_item'          => __( 'Add New Member', 'planche-contact' ),
				'edit_item'             => __( 'Edit Member', 'planche-contact' ),
				'new_item'              => __( 'New Member', 'planche-contact' ),
				'search_items'          => __( 'Search Members', 'planche-contact' ),
				'not_found'             => __( 'No members found.', 'planche-contact' ),
				'not_found_in_trash'    => __( 'No members found in Trash.', 'planche-contact' ),
				'featured_image'        => __( 'Logo', 'planche-contact' ),
				'set_featured_image'    => __( 'Set logo', 'planche-contact' ),
				'remove_featured_image' => __( 'Remove logo', 'planche-contact' ),
				'use_featured_image'    => __( 'Use as logo', 'planche-contact' ),
				'item_updated'          => __( 'Member updated.', 'planche-contact' ),
				'item_published'        => __( 'Member published.', 'planche-contact' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_nav_menus'   => false,
			'show_in_admin_bar'   => false,
			'show_in_rest'        => false,
			'menu_position'       => 21,
			'menu_icon'           => 'dashicons-groups',
			'hierarchical'        => false,
			'has_archive'         => false,
			'rewrite'             => false,
			'query_var'           => false,
			'supports'            => array( 'title', 'thumbnail', 'page-attributes' ),
		)
	);

	register_taxonomy(
		'plco_category',
		'plco_member',
		array(
			'labels'             => array(
				'name'          => _x( 'Categories', 'taxonomy general name', 'planche-contact' ),
				'singular_name' => _x( 'Category', 'taxonomy singular name', 'planche-contact' ),
				'all_items'     => __( 'All Categories', 'planche-contact' ),
				'edit_item'     => __( 'Edit Category', 'planche-contact' ),
				'update_item'   => __( 'Update Category', 'planche-contact' ),
				'add_new_item'  => __( 'Add New Category', 'planche-contact' ),
				'new_item_name' => __( 'New Category Name', 'planche-contact' ),
				'search_items'  => __( 'Search Categories', 'planche-contact' ),
				'not_found'     => __( 'No categories found.', 'planche-contact' ),
			),
			'public'             => false,
			'publicly_queryable' => false,
			'show_ui'            => true,
			'show_in_menu'       => true,
			'show_in_nav_menus'  => false,
			'show_tagcloud'      => false,
			'show_in_rest'       => false,
			'show_admin_column'  => true,
			'hierarchical'       => true,
			'rewrite'            => false,
			'query_var'          => false,
		)
	);

	register_post_meta(
		'plco_member',
		'_plco_url',
		array(
			'type'              => 'string',
			'single'            => true,
			'sanitize_callback' => 'esc_url_raw',
			'auth_callback'     => 'plco_meta_auth',
		)
	);

	register_post_meta(
		'plco_member',
		'_plco_film_image',
		array(
			'type'              => 'integer',
			'single'            => true,
			'sanitize_callback' => 'absint',
			'auth_callback'     => 'plco_meta_auth',
		)
	);

	register_post_meta(
		'plco_member',
		'_plco_hidden',
		array(
			'type'              => 'boolean',
			'single'            => true,
			'sanitize_callback' => 'rest_sanitize_boolean',
			'auth_callback'     => 'plco_meta_auth',
		)
	);
}
add_action( 'init', 'plco_register_content_types' );

/**
 * Authorization callback for the plugin's protected meta.
 *
 * @param bool   $allowed  Whether the user can edit the meta (unused).
 * @param string $meta_key Meta key (unused).
 * @param int    $post_id  Post ID.
 * @return bool
 */
function plco_meta_auth( $allowed, $meta_key, $post_id ) {
	return current_user_can( 'edit_post', $post_id );
}

/**
 * Creates the default categories if they do not exist yet.
 *
 * Slugs are fixed (used by the shortcode); names are translatable.
 */
function plco_create_default_terms() {
	$terms = array(
		'adherent'    => __( 'Member', 'planche-contact' ),
		'bienfaiteur' => __( 'Benefactor', 'planche-contact' ),
		'partenaire'  => __( 'Partner', 'planche-contact' ),
	);

	foreach ( $terms as $slug => $name ) {
		if ( ! term_exists( $slug, 'plco_category' ) ) {
			wp_insert_term( $name, 'plco_category', array( 'slug' => $slug ) );
		}
	}
}
