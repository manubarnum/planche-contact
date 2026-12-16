<?php
/**
 * Settings page (Planche Contact → Settings).
 *
 * @package PlancheContact
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Choices for the film display on small screens (under 900px).
 *
 * @return array<string, string>
 */
function plco_film_mobile_choices() {
	return array(
		'front'      => __( 'Front page only', 'planche-contact' ),
		'everywhere' => __( 'All pages', 'planche-contact' ),
		'never'      => __( 'Never', 'planche-contact' ),
	);
}

/**
 * Choices for the grid alignment.
 *
 * @return array<string, string>
 */
function plco_grid_align_choices() {
	return array(
		'center' => __( 'Centered', 'planche-contact' ),
		'left'   => __( 'Left', 'planche-contact' ),
		'right'  => __( 'Right', 'planche-contact' ),
	);
}

/**
 * Choices for the slideshow frame ratio (value: CSS aspect-ratio).
 *
 * @return array<string, string>
 */
function plco_slideshow_ratio_choices() {
	return array(
		'3/2'  => __( '3:2 (photo)', 'planche-contact' ),
		'4/3'  => '4:3',
		'16/9' => '16:9',
		'1/1'  => __( 'Square', 'planche-contact' ),
	);
}

/**
 * Choices for the position of the featured frame in the film.
 *
 * @return array<string, string>
 */
function plco_featured_position_choices() {
	return array(
		'start'  => __( 'Start of the film', 'planche-contact' ),
		'middle' => __( 'Middle of the film', 'planche-contact' ),
		'end'    => __( 'End of the film', 'planche-contact' ),
	);
}

/**
 * Category slugs whose members get automatic photos by default: every
 * category except "partenaire" (partners keep their logo).
 *
 * @return string[]
 */
function plco_default_fetch_categories() {
	$slugs = get_terms(
		array(
			'taxonomy'   => 'plco_category',
			'hide_empty' => false,
			'fields'     => 'slugs',
		)
	);
	$slugs = is_array( $slugs ) ? $slugs : array();

	return array_values( array_diff( $slugs, array( 'partenaire' ) ) );
}

/**
 * Sanitizes the settings (also used to read them with bounded values).
 *
 * @param mixed $input Raw settings.
 * @return array
 */
function plco_sanitize_settings( $input ) {
	$input    = is_array( $input ) ? $input : array();
	$defaults = array(
		'grid_logo_height' => 90,
		'grid_logo_width'  => 180,
		'grid_gap'         => 40,
		'grid_align'       => 'center',
		'film_height'      => 80,
		'film_length'      => 440,
		'film_mobile'      => 'front',
		'slideshow_width'    => 300,
		'slideshow_ratio'    => '3/2',
		'slideshow_duration' => 5,
		'slideshow_names'    => true,
		'slideshow_controls' => false,
		'featured_enabled'  => false,
		'featured_image'    => 0,
		'featured_text'     => '',
		'featured_url'      => '',
		'featured_position' => 'start',
		'auto_fetch'       => false,
		'fetch_categories' => null,
	);
	$input    = wp_parse_args( $input, $defaults );

	$categories = is_array( $input['fetch_categories'] )
		? array_values( array_filter( array_map( 'sanitize_title', $input['fetch_categories'] ) ) )
		: plco_default_fetch_categories();

	// Featured frame image: an image of the media library only.
	$featured_image = absint( $input['featured_image'] );
	if ( $featured_image && ! wp_attachment_is_image( $featured_image ) ) {
		$featured_image = 0;
	}

	return array(
		'grid_logo_height' => max( 40, min( 200, absint( $input['grid_logo_height'] ) ) ),
		'grid_logo_width'  => max( 60, min( 400, absint( $input['grid_logo_width'] ) ) ),
		'grid_gap'         => max( 0, min( 80, absint( $input['grid_gap'] ) ) ),
		'grid_align'       => array_key_exists( (string) $input['grid_align'], plco_grid_align_choices() ) ? (string) $input['grid_align'] : 'center',
		'film_height'      => max( 60, min( 120, absint( $input['film_height'] ) ) ),
		'film_length'      => max( 200, min( 800, absint( $input['film_length'] ) ) ),
		'film_mobile'      => array_key_exists( (string) $input['film_mobile'], plco_film_mobile_choices() ) ? (string) $input['film_mobile'] : 'front',
		'slideshow_width'    => max( 160, min( 800, absint( $input['slideshow_width'] ) ) ),
		'slideshow_ratio'    => array_key_exists( (string) $input['slideshow_ratio'], plco_slideshow_ratio_choices() ) ? (string) $input['slideshow_ratio'] : '3/2',
		'slideshow_duration' => max( 2, min( 15, absint( $input['slideshow_duration'] ) ) ),
		'slideshow_names'    => ! empty( $input['slideshow_names'] ),
		'slideshow_controls' => ! empty( $input['slideshow_controls'] ),
		'featured_enabled'  => ! empty( $input['featured_enabled'] ),
		'featured_image'    => $featured_image,
		'featured_text'     => sanitize_text_field( (string) $input['featured_text'] ),
		'featured_url'      => esc_url_raw( trim( (string) $input['featured_url'] ), array( 'http', 'https' ) ),
		'featured_position' => array_key_exists( (string) $input['featured_position'], plco_featured_position_choices() ) ? (string) $input['featured_position'] : 'start',
		'auto_fetch'       => ! empty( $input['auto_fetch'] ),
		'fetch_categories' => $categories,
	);
}

/**
 * Current settings, bounded.
 *
 * @return array
 */
function plco_get_settings() {
	return plco_sanitize_settings( get_option( 'plco_settings', array() ) );
}

/**
 * Imports the film settings of the SPIPHOTO Site plugin (its [sites_adherents]
 * filmstrip was the model of the film display), once, when Planche Contact
 * has no settings yet.
 */
function plco_import_legacy_settings() {
	if ( false !== get_option( 'plco_settings' ) ) {
		return;
	}
	$legacy = get_option( 'sps_film_settings' );
	if ( ! is_array( $legacy ) ) {
		return;
	}

	$mobile = array(
		'accueil' => 'front',
		'partout' => 'everywhere',
		'jamais'  => 'never',
	);
	$import = array();
	if ( isset( $legacy['hauteur'] ) ) {
		$import['film_height'] = $legacy['hauteur'];
	}
	if ( isset( $legacy['largeur'] ) ) {
		$import['film_length'] = $legacy['largeur'];
	}
	if ( isset( $legacy['mobile'], $mobile[ $legacy['mobile'] ] ) ) {
		$import['film_mobile'] = $mobile[ $legacy['mobile'] ];
	}

	add_option( 'plco_settings', plco_sanitize_settings( $import ) );
}
add_action( 'init', 'plco_import_legacy_settings', 20 );

/**
 * Frame size for a film height. Sprocket bands are 11px at the top and the
 * bottom; the frame width is a multiple of the sprocket period (11px), close
 * to 3:2, so the loop stays seamless. 80px gives 88×58 frames on a 99px step.
 *
 * @param int $height Film height in pixels.
 * @return array{w:int, h:int, step:int}
 */
function plco_film_frame( $height ) {
	$h = (int) $height - 22;
	$w = max( 22, 11 * (int) round( 1.5 * $h / 11 ) );

	return array(
		'w'    => $w,
		'h'    => $h,
		'step' => $w + 11,
	);
}

/**
 * Creates the plco-film size of the featured frame image when the settings
 * are saved (an image uploaded before the plugin has no such size).
 *
 * @param mixed $old_value Previous value (or option name on add_option).
 * @param mixed $value     New value.
 */
function plco_featured_image_size( $old_value, $value ) {
	if ( is_array( $value ) && ! empty( $value['featured_image'] ) ) {
		plco_ensure_film_size( absint( $value['featured_image'] ) );
	}
}
add_action( 'add_option_plco_settings', 'plco_featured_image_size', 10, 2 );
add_action( 'update_option_plco_settings', 'plco_featured_image_size', 10, 2 );

/**
 * Registers the option.
 */
function plco_register_settings() {
	register_setting(
		'plco_settings',
		'plco_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'plco_sanitize_settings',
			'default'           => array(),
		)
	);
}
add_action( 'admin_init', 'plco_register_settings' );

/**
 * Adds the Settings submenu under Planche Contact.
 */
function plco_add_settings_page() {
	add_submenu_page(
		'edit.php?post_type=plco_member',
		__( 'Planche Contact Settings', 'planche-contact' ),
		__( 'Settings', 'planche-contact' ),
		'manage_options',
		'plco-settings',
		'plco_render_settings_page'
	);
}
add_action( 'admin_menu', 'plco_add_settings_page' );

/**
 * Prints a number field row of the settings table.
 *
 * @param string $key         Setting key.
 * @param string $label       Field label.
 * @param int    $value       Current value.
 * @param int    $min         Minimum.
 * @param int    $max         Maximum.
 * @param string $description Description (already translated, escaped here).
 * @param string $unit        Unit after the field.
 */
function plco_settings_number_row( $key, $label, $value, $min, $max, $description, $unit = 'px' ) {
	$id = 'plco_' . $key;
	?>
	<tr>
		<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
		<td>
			<input id="<?php echo esc_attr( $id ); ?>" name="plco_settings[<?php echo esc_attr( $key ); ?>]" type="number" min="<?php echo (int) $min; ?>" max="<?php echo (int) $max; ?>" step="1" value="<?php echo esc_attr( $value ); ?>" class="small-text"> <?php echo esc_html( $unit ); ?>
			<p class="description"><?php echo esc_html( $description ); ?></p>
		</td>
	</tr>
	<?php
}

/**
 * Prints a select row of the settings table.
 *
 * @param string $key     Setting key.
 * @param string $label   Field label.
 * @param string $value   Current value.
 * @param array  $choices Value => label.
 * @param string $description Description (already translated, escaped here).
 */
function plco_settings_select_row( $key, $label, $value, $choices, $description = '' ) {
	$id = 'plco_' . $key;
	?>
	<tr>
		<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
		<td>
			<select id="<?php echo esc_attr( $id ); ?>" name="plco_settings[<?php echo esc_attr( $key ); ?>]">
				<?php foreach ( $choices as $choice => $choice_label ) : ?>
					<option value="<?php echo esc_attr( $choice ); ?>" <?php selected( $value, $choice ); ?>><?php echo esc_html( $choice_label ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php if ( '' !== $description ) : ?>
				<p class="description"><?php echo esc_html( $description ); ?></p>
			<?php endif; ?>
		</td>
	</tr>
	<?php
}

/**
 * Renders the settings page.
 */
function plco_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$s     = plco_get_settings();
	$frame = plco_film_frame( $s['film_height'] );
	$terms = get_terms(
		array(
			'taxonomy'   => 'plco_category',
			'hide_empty' => false,
		)
	);
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

		<form method="post" action="options.php">
			<?php settings_fields( 'plco_settings' ); ?>

			<h2><?php esc_html_e( 'Grid display', 'planche-contact' ); ?></h2>
			<p><?php esc_html_e( 'Logos side by side, wrapping to the next line. Members without a logo are shown by name. Use it with [planche_contact] or [planche_contact affichage="grille"].', 'planche-contact' ); ?></p>
			<table class="form-table" role="presentation">
				<?php
				plco_settings_number_row( 'grid_logo_height', __( 'Logo maximum height', 'planche-contact' ), $s['grid_logo_height'], 40, 200, __( 'From 40 to 200px.', 'planche-contact' ) );
				plco_settings_number_row( 'grid_logo_width', __( 'Logo maximum width', 'planche-contact' ), $s['grid_logo_width'], 60, 400, __( 'From 60 to 400px.', 'planche-contact' ) );
				plco_settings_number_row( 'grid_gap', __( 'Spacing', 'planche-contact' ), $s['grid_gap'], 0, 80, __( 'Space between two logos, from 0 to 80px.', 'planche-contact' ) );
				plco_settings_select_row( 'grid_align', __( 'Alignment', 'planche-contact' ), $s['grid_align'], plco_grid_align_choices() );
				?>
			</table>

			<h2><?php esc_html_e( 'Film display', 'planche-contact' ); ?></h2>
			<p><?php esc_html_e( 'A strip of negative that scrolls through the member photos. Use it with [planche_contact affichage="pellicule"]. On screens narrower than 900px, it is swiped with the finger instead of scrolling by itself.', 'planche-contact' ); ?></p>
			<table class="form-table" role="presentation">
				<?php
				plco_settings_number_row(
					'film_height',
					__( 'Height', 'planche-contact' ),
					$s['film_height'],
					60,
					120,
					sprintf(
						/* translators: 1: frame width in pixels, 2: frame height in pixels. */
						__( 'From 60 to 120px. Current frames: %1$d × %2$d px.', 'planche-contact' ),
						(int) $frame['w'],
						(int) $frame['h']
					)
				);
				plco_settings_number_row( 'film_length', __( 'Maximum length', 'planche-contact' ), $s['film_length'], 200, 800, __( 'From 200 to 800px. The film gets shorter when there is not enough room.', 'planche-contact' ) );
				plco_settings_select_row( 'film_mobile', __( 'On phones', 'planche-contact' ), $s['film_mobile'], plco_film_mobile_choices(), __( 'Screens narrower than 900px.', 'planche-contact' ) );
				?>
			</table>

			<h3><?php esc_html_e( 'Featured frame', 'planche-contact' ); ?></h3>
			<p><?php esc_html_e( 'A frame of your own in the film, shown once per loop, for example a link to an app or to a "Become a partner" page. It is not a member: it does not appear in the members list or in the other displays.', 'planche-contact' ); ?></p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Featured frame', 'planche-contact' ); ?></th>
					<td>
						<input type="hidden" name="plco_settings[featured_enabled]" value="0">
						<label for="plco_featured_enabled">
							<input id="plco_featured_enabled" name="plco_settings[featured_enabled]" type="checkbox" value="1" <?php checked( $s['featured_enabled'] ); ?>>
							<?php esc_html_e( 'Show a featured frame in the film', 'planche-contact' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Image', 'planche-contact' ); ?></th>
					<td>
						<?php $featured_img = $s['featured_image'] ? wp_get_attachment_image( $s['featured_image'], 'thumbnail' ) : ''; ?>
						<div class="plco-film-field">
							<input type="hidden" id="plco_featured_image" name="plco_settings[featured_image]" value="<?php echo esc_attr( $featured_img ? $s['featured_image'] : '' ); ?>">
							<div class="plco-film-field__preview"><?php echo wp_kses_post( $featured_img ); ?></div>
							<p>
								<button type="button" class="button plco-film-field__choose"><?php esc_html_e( 'Choose an image', 'planche-contact' ); ?></button>
								<button type="button" class="button-link plco-film-field__remove"<?php echo $featured_img ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove image', 'planche-contact' ); ?></button>
							</p>
						</div>
						<p class="description"><?php esc_html_e( 'Optional, from the media library (cropped to 3:2). Without an image, the frame shows its text.', 'planche-contact' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="plco_featured_text"><?php esc_html_e( 'Text', 'planche-contact' ); ?></label></th>
					<td>
						<input id="plco_featured_text" name="plco_settings[featured_text]" type="text" value="<?php echo esc_attr( $s['featured_text'] ); ?>" class="regular-text">
						<p class="description"><?php esc_html_e( 'Required: shown on the frame and read by screen readers. The frame is not shown without it.', 'planche-contact' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="plco_featured_url"><?php esc_html_e( 'Link', 'planche-contact' ); ?></label></th>
					<td>
						<input id="plco_featured_url" name="plco_settings[featured_url]" type="url" value="<?php echo esc_attr( $s['featured_url'] ); ?>" class="regular-text" placeholder="https://">
						<p class="description"><?php esc_html_e( 'Optional. A link to another website opens in a new tab.', 'planche-contact' ); ?></p>
					</td>
				</tr>
				<?php plco_settings_select_row( 'featured_position', __( 'Position', 'planche-contact' ), $s['featured_position'], plco_featured_position_choices(), __( 'Where the frame sits in each loop of the film.', 'planche-contact' ) ); ?>
			</table>

			<h2><?php esc_html_e( 'Slideshow display', 'planche-contact' ); ?></h2>
			<p><?php esc_html_e( 'One member at a time, fading to the next by itself, with optional buttons. Made for a column or a sidebar. Use it with [planche_contact affichage="diaporama"]. Each member shows its film photo, otherwise its logo, otherwise an automatic photo, otherwise its name.', 'planche-contact' ); ?></p>
			<table class="form-table" role="presentation">
				<?php
				plco_settings_number_row( 'slideshow_width', __( 'Maximum width', 'planche-contact' ), $s['slideshow_width'], 160, 800, __( 'From 160 to 800px. The slideshow gets narrower in a narrow column.', 'planche-contact' ) );
				plco_settings_select_row( 'slideshow_ratio', __( 'Format', 'planche-contact' ), $s['slideshow_ratio'], plco_slideshow_ratio_choices() );
				plco_settings_number_row( 'slideshow_duration', __( 'Duration of a slide', 'planche-contact' ), $s['slideshow_duration'], 2, 15, __( 'From 2 to 15 seconds. The slideshow pauses on hover; for visitors who prefer reduced motion, slides change without fading.', 'planche-contact' ), __( 's', 'planche-contact' ) );
				?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Names', 'planche-contact' ); ?></th>
					<td>
						<input type="hidden" name="plco_settings[slideshow_names]" value="0">
						<label for="plco_slideshow_names">
							<input id="plco_slideshow_names" name="plco_settings[slideshow_names]" type="checkbox" value="1" <?php checked( $s['slideshow_names'] ); ?>>
							<?php esc_html_e( 'Show the member name under each slide', 'planche-contact' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Buttons', 'planche-contact' ); ?></th>
					<td>
						<input type="hidden" name="plco_settings[slideshow_controls]" value="0">
						<label for="plco_slideshow_controls">
							<input id="plco_slideshow_controls" name="plco_settings[slideshow_controls]" type="checkbox" value="1" <?php checked( $s['slideshow_controls'] ); ?>>
							<?php esc_html_e( 'Show previous, pause and next buttons under the slideshow', 'planche-contact' ); ?>
						</label>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Another display on phones', 'planche-contact' ); ?></h2>
			<p><?php esc_html_e( 'Add the mobile attribute to show another display on screens of 900px and narrower, for example [planche_contact affichage="grille" mobile="diaporama"]. It takes the same values as affichage. Both displays are in the page and only one is shown, with its title. On phones, the slideshow is at most 320px wide and the film always shows, whatever its "On phones" setting.', 'planche-contact' ); ?></p>

			<?php
			/**
			 * Fires after the built-in display sections of the settings form.
			 *
			 * @param array $settings Current settings.
			 */
			do_action( 'plco_settings_sections', $s );
			?>

			<h2><?php esc_html_e( 'Automatic photos', 'planche-contact' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Automatic photos', 'planche-contact' ); ?></th>
					<td>
						<label for="plco_auto_fetch">
							<input id="plco_auto_fetch" name="plco_settings[auto_fetch]" type="checkbox" value="1" <?php checked( $s['auto_fetch'] ); ?>>
							<?php esc_html_e( 'Fetch a photo from the website of members who have no film photo', 'planche-contact' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Off by default. When on, this server contacts each member website once a week (a random photo from a Piwigo or Lychee gallery, otherwise the page image of the home page). Photos are cropped and stored on this site: visitors never connect to member websites.', 'planche-contact' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Categories', 'planche-contact' ); ?></th>
					<td>
						<fieldset>
							<legend class="screen-reader-text"><?php esc_html_e( 'Categories', 'planche-contact' ); ?></legend>
							<?php // Empty value: an unchecked list is saved as "none", not as "default". ?>
							<input type="hidden" name="plco_settings[fetch_categories][]" value="">
							<?php foreach ( is_array( $terms ) ? $terms : array() as $term ) : ?>
								<label>
									<input type="checkbox" name="plco_settings[fetch_categories][]" value="<?php echo esc_attr( $term->slug ); ?>" <?php checked( in_array( $term->slug, $s['fetch_categories'], true ) ); ?>>
									<?php echo esc_html( $term->name ); ?>
								</label><br>
							<?php endforeach; ?>
						</fieldset>
						<p class="description"><?php esc_html_e( 'Only members of these categories get an automatic photo. It is used by the film only; elsewhere, a member with a logo always shows the logo. A partner who is also in a checked category gets a photo for the film.', 'planche-contact' ); ?></p>
					</td>
				</tr>
			</table>

			<?php submit_button(); ?>
		</form>

		<?php
		/**
		 * Fires at the end of the settings page, outside the settings form.
		 *
		 * @param array $settings Current settings.
		 */
		do_action( 'plco_settings_page_after', $s );
		?>
	</div>
	<?php
}
