<?php
/**
 * Admin: the Settings screen, built on the Settings API.
 *
 * @package ImpexInfotechIndiaJobBoard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds the Settings screen under the Job Board menu.
 *
 * @return void
 */
function impexjb_add_settings_page() {
	add_submenu_page(
		'edit.php?post_type=impexjb_job',
		__( 'Job Board Settings', 'impex-infotech-india-job-board' ),
		__( 'Settings', 'impex-infotech-india-job-board' ),
		'manage_options',
		'impexjb-settings',
		'impexjb_render_settings_page'
	);
}
add_action( 'admin_menu', 'impexjb_add_settings_page' );

/**
 * Registers the setting, its section and its fields.
 *
 * @return void
 */
function impexjb_register_settings() {
	register_setting(
		'impexjb_settings_group',
		'impexjb_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'impexjb_sanitize_settings',
			'default'           => impexjb_default_settings(),
		)
	);

	add_settings_section( 'impexjb_main', '', '__return_false', 'impexjb-settings' );

	$fields = array(
		'notify'          => __( 'Email notifications', 'impex-infotech-india-job-board' ),
		'notify_email'    => __( 'Notification email', 'impex-infotech-india-job-board' ),
		'currency'        => __( 'Salary currency', 'impex-infotech-india-job-board' ),
		'per_page'        => __( 'Jobs per page', 'impex-infotech-india-job-board' ),
		'delete_on_unins' => __( 'Uninstall', 'impex-infotech-india-job-board' ),
	);

	foreach ( $fields as $key => $label ) {
		add_settings_field(
			'impexjb_' . $key,
			$label,
			'impexjb_render_settings_field',
			'impexjb-settings',
			'impexjb_main',
			array(
				'key'       => $key,
				'label_for' => 'impexjb-setting-' . $key,
			)
		);
	}
}
add_action( 'admin_init', 'impexjb_register_settings' );

/**
 * Sanitizes the settings array.
 *
 * @param mixed $input Raw value.
 * @return array
 */
function impexjb_sanitize_settings( $input ) {
	$input    = is_array( $input ) ? $input : array();
	$defaults = impexjb_default_settings();
	$output   = array();

	$output['notify']          = empty( $input['notify'] ) ? 0 : 1;
	$output['delete_on_unins'] = empty( $input['delete_on_unins'] ) ? 0 : 1;

	$email                  = isset( $input['notify_email'] ) ? sanitize_email( $input['notify_email'] ) : '';
	$output['notify_email'] = is_email( $email ) ? $email : $defaults['notify_email'];

	$currency           = isset( $input['currency'] ) ? sanitize_text_field( $input['currency'] ) : '';
	$output['currency'] = mb_substr( $currency, 0, 10 );

	$per_page           = isset( $input['per_page'] ) ? absint( $input['per_page'] ) : $defaults['per_page'];
	$output['per_page'] = max( 1, min( 50, $per_page ) );

	return $output;
}

/**
 * Renders one settings field.
 *
 * @param array $args Field arguments.
 * @return void
 */
function impexjb_render_settings_field( $args ) {
	$key   = $args['key'];
	$id    = 'impexjb-setting-' . $key;
	$name  = 'impexjb_settings[' . $key . ']';
	$value = impexjb_get_setting( $key );

	switch ( $key ) {
		case 'notify':
			?>
			<label><input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( 1, (int) $value ); ?>> <?php esc_html_e( 'Send me an email when a new application arrives', 'impex-infotech-india-job-board' ); ?></label>
			<?php
			break;

		case 'notify_email':
			printf( '<input type="email" class="regular-text" id="%1$s" name="%2$s" value="%3$s">', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
			break;

		case 'currency':
			printf( '<input type="text" class="small-text" id="%1$s" name="%2$s" value="%3$s" maxlength="10">', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
			echo '<p class="description">' . esc_html__( 'Shown before salary amounts, for example PHP, INR, USD or $.', 'impex-infotech-india-job-board' ) . '</p>';
			break;

		case 'per_page':
			printf( '<input type="number" class="small-text" min="1" max="50" id="%1$s" name="%2$s" value="%3$s">', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
			echo '<p class="description">' . esc_html__( 'Used by the [impexjb_jobs] shortcode unless it sets its own per_page.', 'impex-infotech-india-job-board' ) . '</p>';
			break;

		case 'delete_on_unins':
			?>
			<label><input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( 1, (int) $value ); ?>> <?php esc_html_e( 'Delete all jobs, job categories and applications when the plugin is deleted', 'impex-infotech-india-job-board' ); ?></label>
			<?php
			break;
	}
}

/**
 * Renders the Settings screen.
 *
 * @return void
 */
function impexjb_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Job Board Settings', 'impex-infotech-india-job-board' ); ?></h1>

		<form method="post" action="options.php">
			<?php
			settings_fields( 'impexjb_settings_group' );
			do_settings_sections( 'impexjb-settings' );
			submit_button();
			?>
		</form>

		<h2><?php esc_html_e( 'How to use', 'impex-infotech-india-job-board' ); ?></h2>
		<ol>
			<li><?php esc_html_e( 'Add your openings under Job Board > Add New Job.', 'impex-infotech-india-job-board' ); ?></li>
			<li>
				<?php
				printf(
					/* translators: %s: the shortcode. */
					esc_html__( 'Add the %s shortcode to any page to list your jobs. Each job has its own page with an application form.', 'impex-infotech-india-job-board' ),
					'<code>[impexjb_jobs]</code>'
				);
				?>
			</li>
			<li>
				<?php
				printf(
					/* translators: 1: example shortcode, 2: example shortcode. */
					esc_html__( 'Optional attributes: %1$s or %2$s.', 'impex-infotech-india-job-board' ),
					'<code>[impexjb_jobs per_page="5"]</code>',
					'<code>[impexjb_jobs category="design" show_filters="no"]</code>'
				);
				?>
			</li>
			<li><?php esc_html_e( 'Applications appear under Job Board > Applications.', 'impex-infotech-india-job-board' ); ?></li>
		</ol>
	</div>
	<?php
}
