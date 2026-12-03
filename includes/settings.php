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
 * Sanitizes the settings (also used to read them with bounded values).
 *
 * @param mixed $input Raw settings.
 * @return array
 */
function plco_sanitize_settings( $input ) {
	$input    = is_array( $input ) ? $input : array();
	$defaults = array(
		'film_height' => 80,
		'film_length' => 440,
		'film_mobile' => 'front',
		'auto_fetch'  => false,
	);
	$input    = wp_parse_args( $input, $defaults );

	return array(
		'film_height' => max( 60, min( 120, absint( $input['film_height'] ) ) ),
		'film_length' => max( 200, min( 800, absint( $input['film_length'] ) ) ),
		'film_mobile' => array_key_exists( (string) $input['film_mobile'], plco_film_mobile_choices() ) ? (string) $input['film_mobile'] : 'front',
		'auto_fetch'  => ! empty( $input['auto_fetch'] ),
	);
}

/**
 * Current settings, bounded.
 *
 * @return array{film_height:int, film_length:int, film_mobile:string, auto_fetch:bool}
 */
function plco_get_settings() {
	return plco_sanitize_settings( get_option( 'plco_settings', array() ) );
}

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
 * Renders the settings page.
 */
function plco_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$s     = plco_get_settings();
	$frame = plco_film_frame( $s['film_height'] );
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

		<form method="post" action="options.php">
			<?php settings_fields( 'plco_settings' ); ?>

			<h2><?php esc_html_e( 'Film display', 'planche-contact' ); ?></h2>
			<p><?php esc_html_e( 'A strip of negative that scrolls through the member photos. Use it with [planche_contact affichage="pellicule"]. On screens narrower than 900px, it is swiped with the finger instead of scrolling by itself.', 'planche-contact' ); ?></p>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="plco_film_height"><?php esc_html_e( 'Height', 'planche-contact' ); ?></label></th>
					<td>
						<input id="plco_film_height" name="plco_settings[film_height]" type="number" min="60" max="120" step="1" value="<?php echo esc_attr( $s['film_height'] ); ?>" class="small-text"> px
						<p class="description">
							<?php
							printf(
								/* translators: 1: frame width in pixels, 2: frame height in pixels. */
								esc_html__( 'From 60 to 120px. Current frames: %1$d × %2$d px.', 'planche-contact' ),
								(int) $frame['w'],
								(int) $frame['h']
							);
							?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="plco_film_length"><?php esc_html_e( 'Maximum length', 'planche-contact' ); ?></label></th>
					<td>
						<input id="plco_film_length" name="plco_settings[film_length]" type="number" min="200" max="800" step="10" value="<?php echo esc_attr( $s['film_length'] ); ?>" class="small-text"> px
						<p class="description"><?php esc_html_e( 'From 200 to 800px. The film gets shorter when there is not enough room.', 'planche-contact' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="plco_film_mobile"><?php esc_html_e( 'On phones', 'planche-contact' ); ?></label></th>
					<td>
						<select id="plco_film_mobile" name="plco_settings[film_mobile]">
							<?php foreach ( plco_film_mobile_choices() as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $s['film_mobile'], $value ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'Screens narrower than 900px.', 'planche-contact' ); ?></p>
					</td>
				</tr>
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
