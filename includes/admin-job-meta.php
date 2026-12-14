<?php
/**
 * Admin: the "Job details" meta box and the extra columns of the jobs list.
 *
 * @package ImpexInfotechIndiaJobBoard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds the job details meta box.
 *
 * @return void
 */
function impexjb_add_job_meta_box() {
	add_meta_box(
		'impexjb-job-details',
		__( 'Job details', 'impex-infotech-india-job-board' ),
		'impexjb_render_job_meta_box',
		'impexjb_job',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'impexjb_add_job_meta_box' );

/**
 * Renders the job details meta box.
 *
 * @param WP_Post $post Current job.
 * @return void
 */
function impexjb_render_job_meta_box( $post ) {
	$location   = get_post_meta( $post->ID, '_impexjb_location', true );
	$type       = get_post_meta( $post->ID, '_impexjb_employment_type', true );
	$level      = get_post_meta( $post->ID, '_impexjb_experience_level', true );
	$salary_min = get_post_meta( $post->ID, '_impexjb_salary_min', true );
	$salary_max = get_post_meta( $post->ID, '_impexjb_salary_max', true );
	$period     = get_post_meta( $post->ID, '_impexjb_salary_period', true );
	$status     = get_post_meta( $post->ID, '_impexjb_status', true );

	wp_nonce_field( 'impexjb_save_job_' . $post->ID, 'impexjb_job_nonce' );
	?>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="impexjb-location"><?php esc_html_e( 'Location', 'impex-infotech-india-job-board' ); ?></label></th>
			<td><input type="text" class="regular-text" id="impexjb-location" name="impexjb_location" value="<?php echo esc_attr( $location ); ?>" placeholder="<?php esc_attr_e( 'e.g. Remote, or Rajkot, India', 'impex-infotech-india-job-board' ); ?>"></td>
		</tr>
		<tr>
			<th scope="row"><label for="impexjb-type"><?php esc_html_e( 'Job type', 'impex-infotech-india-job-board' ); ?></label></th>
			<td>
				<select id="impexjb-type" name="impexjb_employment_type">
					<option value=""><?php esc_html_e( '— Select —', 'impex-infotech-india-job-board' ); ?></option>
					<?php foreach ( impexjb_employment_types() as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $type, $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="impexjb-level"><?php esc_html_e( 'Experience level', 'impex-infotech-india-job-board' ); ?></label></th>
			<td>
				<select id="impexjb-level" name="impexjb_experience_level">
					<option value=""><?php esc_html_e( '— Select —', 'impex-infotech-india-job-board' ); ?></option>
					<?php foreach ( impexjb_experience_levels() as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $level, $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Salary', 'impex-infotech-india-job-board' ); ?></th>
			<td>
				<label for="impexjb-salary-min" class="screen-reader-text"><?php esc_html_e( 'Minimum salary', 'impex-infotech-india-job-board' ); ?></label>
				<input type="number" min="0" step="1" class="small-text" id="impexjb-salary-min" name="impexjb_salary_min" value="<?php echo esc_attr( $salary_min ); ?>" placeholder="<?php esc_attr_e( 'Min', 'impex-infotech-india-job-board' ); ?>">
				&ndash;
				<label for="impexjb-salary-max" class="screen-reader-text"><?php esc_html_e( 'Maximum salary', 'impex-infotech-india-job-board' ); ?></label>
				<input type="number" min="0" step="1" class="small-text" id="impexjb-salary-max" name="impexjb_salary_max" value="<?php echo esc_attr( $salary_max ); ?>" placeholder="<?php esc_attr_e( 'Max', 'impex-infotech-india-job-board' ); ?>">
				<label for="impexjb-salary-period" class="screen-reader-text"><?php esc_html_e( 'Salary period', 'impex-infotech-india-job-board' ); ?></label>
				<select id="impexjb-salary-period" name="impexjb_salary_period">
					<?php foreach ( impexjb_salary_periods() as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $period, $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description">
					<?php
					/* translators: %s: currency set on the settings screen. */
					echo esc_html( sprintf( __( 'Optional. Amounts are shown in %s (change it under Job Board > Settings).', 'impex-infotech-india-job-board' ), impexjb_get_setting( 'currency' ) ) );
					?>
				</p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="impexjb-status"><?php esc_html_e( 'Applications', 'impex-infotech-india-job-board' ); ?></label></th>
			<td>
				<select id="impexjb-status" name="impexjb_status">
					<option value="open" <?php selected( 'closed' !== $status ); ?>><?php esc_html_e( 'Open - accepting applications', 'impex-infotech-india-job-board' ); ?></option>
					<option value="closed" <?php selected( 'closed', $status ); ?>><?php esc_html_e( 'Closed', 'impex-infotech-india-job-board' ); ?></option>
				</select>
			</td>
		</tr>
	</table>
	<?php
}

/**
 * Saves the job details meta box.
 *
 * @param int $post_id Job ID.
 * @return void
 */
function impexjb_save_job_meta( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! isset( $_POST['impexjb_job_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['impexjb_job_nonce'] ) ), 'impexjb_save_job_' . $post_id ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$location = isset( $_POST['impexjb_location'] ) ? sanitize_text_field( wp_unslash( $_POST['impexjb_location'] ) ) : '';
	$type     = isset( $_POST['impexjb_employment_type'] ) ? sanitize_key( wp_unslash( $_POST['impexjb_employment_type'] ) ) : '';
	$level    = isset( $_POST['impexjb_experience_level'] ) ? sanitize_key( wp_unslash( $_POST['impexjb_experience_level'] ) ) : '';
	$min      = isset( $_POST['impexjb_salary_min'] ) ? absint( wp_unslash( $_POST['impexjb_salary_min'] ) ) : 0;
	$max      = isset( $_POST['impexjb_salary_max'] ) ? absint( wp_unslash( $_POST['impexjb_salary_max'] ) ) : 0;
	$period   = isset( $_POST['impexjb_salary_period'] ) ? sanitize_key( wp_unslash( $_POST['impexjb_salary_period'] ) ) : 'month';
	$status   = isset( $_POST['impexjb_status'] ) ? sanitize_key( wp_unslash( $_POST['impexjb_status'] ) ) : 'open';

	// Only accept values from the known lists.
	$type   = array_key_exists( $type, impexjb_employment_types() ) ? $type : '';
	$level  = array_key_exists( $level, impexjb_experience_levels() ) ? $level : '';
	$period = array_key_exists( $period, impexjb_salary_periods() ) ? $period : 'month';
	$status = 'closed' === $status ? 'closed' : 'open';

	if ( $min && $max && $min > $max ) {
		list( $min, $max ) = array( $max, $min );
	}

	update_post_meta( $post_id, '_impexjb_location', $location );
	update_post_meta( $post_id, '_impexjb_employment_type', $type );
	update_post_meta( $post_id, '_impexjb_experience_level', $level );
	update_post_meta( $post_id, '_impexjb_salary_min', $min );
	update_post_meta( $post_id, '_impexjb_salary_max', $max );
	update_post_meta( $post_id, '_impexjb_salary_period', $period );
	update_post_meta( $post_id, '_impexjb_status', $status );
}
add_action( 'save_post_impexjb_job', 'impexjb_save_job_meta' );

/**
 * Adds the Location, Status and Applications columns to the jobs list.
 *
 * @param array $columns List table columns.
 * @return array
 */
function impexjb_job_columns( $columns ) {
	$date = isset( $columns['date'] ) ? $columns['date'] : null;
	unset( $columns['date'] );

	$columns['impexjb_location']     = __( 'Location', 'impex-infotech-india-job-board' );
	$columns['impexjb_status']       = __( 'Status', 'impex-infotech-india-job-board' );
	$columns['impexjb_applications'] = __( 'Applications', 'impex-infotech-india-job-board' );

	if ( null !== $date ) {
		$columns['date'] = $date;
	}

	return $columns;
}
add_filter( 'manage_impexjb_job_posts_columns', 'impexjb_job_columns' );

/**
 * Counts the applications of the jobs shown on the current list screen with
 * a single query, and returns the count for one job.
 *
 * @param int $job_id Job ID.
 * @return int
 */
function impexjb_list_application_count( $job_id ) {
	static $counts = null;

	if ( null === $counts ) {
		global $wp_query;

		$counts  = array();
		$job_ids = ( $wp_query && $wp_query->posts ) ? wp_list_pluck( $wp_query->posts, 'ID' ) : array();

		if ( $job_ids ) {
			$apps = get_posts(
				array(
					'post_type'       => 'impexjb_application',
					'post_status'     => 'any',
					'post_parent__in' => array_map( 'absint', $job_ids ),
					'posts_per_page'  => -1,
					'fields'          => 'id=>parent',
					'no_found_rows'   => true,
				)
			);
			foreach ( $apps as $app ) {
				$parent            = (int) $app->post_parent;
				$counts[ $parent ] = isset( $counts[ $parent ] ) ? $counts[ $parent ] + 1 : 1;
			}
		}
	}

	return isset( $counts[ $job_id ] ) ? $counts[ $job_id ] : 0;
}

/**
 * Renders the extra job list columns.
 *
 * @param string $column  Column key.
 * @param int    $post_id Job ID.
 * @return void
 */
function impexjb_job_column_content( $column, $post_id ) {
	switch ( $column ) {
		case 'impexjb_location':
			echo esc_html( get_post_meta( $post_id, '_impexjb_location', true ) );
			break;

		case 'impexjb_status':
			if ( 'closed' === get_post_meta( $post_id, '_impexjb_status', true ) ) {
				esc_html_e( 'Closed', 'impex-infotech-india-job-board' );
			} else {
				esc_html_e( 'Open', 'impex-infotech-india-job-board' );
			}
			break;

		case 'impexjb_applications':
			$count = impexjb_list_application_count( $post_id );
			if ( $count && current_user_can( impexjb_applications_capability() ) ) {
				printf(
					'<a href="%1$s">%2$s</a>',
					esc_url( impexjb_applications_filter_url( array( 'job' => $post_id ) ) ),
					esc_html( number_format_i18n( $count ) )
				);
			} else {
				echo esc_html( number_format_i18n( $count ) );
			}
			break;
	}
}
add_action( 'manage_impexjb_job_posts_custom_column', 'impexjb_job_column_content', 10, 2 );
