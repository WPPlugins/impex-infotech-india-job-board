<?php
/**
 * Admin: the Applications screen.
 *
 * Applications hold personal data, so the screen and every action on it
 * require the "manage_options" capability (filterable through
 * "impexjb_applications_capability"). Every state-changing action is a POST
 * to admin-post.php that checks that capability and a nonce first.
 *
 * @package ImpexInfotechIndiaJobBoard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Capability required to see and manage applications.
 *
 * @return string
 */
function impexjb_applications_capability() {
	return (string) apply_filters( 'impexjb_applications_capability', 'manage_options' );
}

/**
 * Adds the Applications screen under the Job Board menu.
 *
 * @return void
 */
function impexjb_add_applications_page() {
	$hook = add_submenu_page(
		'edit.php?post_type=impexjb_job',
		__( 'Applications', 'impex-infotech-india-job-board' ),
		__( 'Applications', 'impex-infotech-india-job-board' ),
		impexjb_applications_capability(),
		'impexjb-applications',
		'impexjb_render_applications_page'
	);

	if ( $hook ) {
		add_action( 'admin_print_styles-' . $hook, 'impexjb_enqueue_admin_styles' );
	}
}
add_action( 'admin_menu', 'impexjb_add_applications_page' );

/**
 * Loads the admin stylesheet - only on the Applications screen.
 *
 * @return void
 */
function impexjb_enqueue_admin_styles() {
	wp_enqueue_style( 'impexjb-admin', IMPEXJB_URL . 'assets/css/admin.css', array(), IMPEXJB_VERSION );
}

/**
 * Builds a link to the Applications screen with filters. The filter values
 * travel with a nonce, which is verified before they are read.
 *
 * @param array $filters Optional. Keys: job, status, paged.
 * @return string
 */
function impexjb_applications_filter_url( $filters = array() ) {
	$args = array(
		'post_type' => 'impexjb_job',
		'page'      => 'impexjb-applications',
	);

	foreach ( array( 'job', 'status', 'paged' ) as $key ) {
		if ( ! empty( $filters[ $key ] ) ) {
			$args[ 'impexjb_' . $key ] = $filters[ $key ];
		}
	}

	if ( count( $args ) > 2 ) {
		$args['_impexjb_filter'] = wp_create_nonce( 'impexjb_filter_applications' );
	}

	return add_query_arg( $args, admin_url( 'edit.php' ) );
}

/**
 * Reads the current list filters. They are only read when the request
 * carries a valid filter nonce; otherwise the full list is shown.
 *
 * @return array Keys: job, status, paged.
 */
function impexjb_get_applications_filters() {
	$filters = array(
		'job'    => 0,
		'status' => '',
		'paged'  => 1,
	);

	if ( ! isset( $_GET['_impexjb_filter'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_impexjb_filter'] ) ), 'impexjb_filter_applications' ) ) {
		return $filters;
	}

	$filters['job']    = isset( $_GET['impexjb_job'] ) ? absint( wp_unslash( $_GET['impexjb_job'] ) ) : 0;
	$filters['status'] = isset( $_GET['impexjb_status'] ) ? sanitize_key( wp_unslash( $_GET['impexjb_status'] ) ) : '';
	$filters['paged']  = isset( $_GET['impexjb_paged'] ) ? max( 1, absint( wp_unslash( $_GET['impexjb_paged'] ) ) ) : 1;

	if ( ! array_key_exists( $filters['status'], impexjb_application_statuses() ) ) {
		$filters['status'] = '';
	}

	return $filters;
}

/**
 * Stores a one-time admin notice for the current user.
 *
 * @param string $code Notice code.
 * @return void
 */
function impexjb_set_admin_notice( $code ) {
	set_transient( 'impexjb_notice_' . get_current_user_id(), sanitize_key( $code ), MINUTE_IN_SECONDS );
}

/**
 * Prints and clears the one-time admin notice of the current user.
 *
 * @return void
 */
function impexjb_print_admin_notice() {
	$key  = 'impexjb_notice_' . get_current_user_id();
	$code = get_transient( $key );

	if ( ! $code ) {
		return;
	}
	delete_transient( $key );

	$messages = array(
		'updated' => __( 'Application status updated.', 'impex-infotech-india-job-board' ),
		'deleted' => __( 'Application deleted.', 'impex-infotech-india-job-board' ),
	);

	if ( isset( $messages[ $code ] ) ) {
		printf( '<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html( $messages[ $code ] ) );
	}
}

/**
 * Renders the Applications screen.
 *
 * @return void
 */
function impexjb_render_applications_page() {
	if ( ! current_user_can( impexjb_applications_capability() ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'impex-infotech-india-job-board' ), 403 );
	}

	$filters  = impexjb_get_applications_filters();
	$statuses = impexjb_application_statuses();
	$per_page = 20;

	$args = array(
		'post_type'      => 'impexjb_application',
		'post_status'    => 'any',
		'posts_per_page' => $per_page,
		'paged'          => $filters['paged'],
		'orderby'        => 'date',
		'order'          => 'DESC',
	);
	if ( $filters['job'] ) {
		$args['post_parent'] = $filters['job'];
	}
	if ( $filters['status'] ) {
		$args['meta_key']   = '_impexjb_status'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin-only filter chosen by the site owner.
		$args['meta_value'] = $filters['status']; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- see above.
	}

	$query = new WP_Query( $args );
	$jobs  = get_posts(
		array(
			'post_type'      => 'impexjb_job',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page' => 200,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		)
	);
	?>
	<div class="wrap impexjb-admin">
		<h1 class="wp-heading-inline"><?php esc_html_e( 'Applications', 'impex-infotech-india-job-board' ); ?></h1>
		<hr class="wp-header-end">

		<?php impexjb_print_admin_notice(); ?>

		<form method="get" action="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>" class="impexjb-admin-filters">
			<input type="hidden" name="post_type" value="impexjb_job">
			<input type="hidden" name="page" value="impexjb-applications">
			<input type="hidden" name="_impexjb_filter" value="<?php echo esc_attr( wp_create_nonce( 'impexjb_filter_applications' ) ); ?>">

			<label class="screen-reader-text" for="impexjb-filter-job"><?php esc_html_e( 'Filter by job', 'impex-infotech-india-job-board' ); ?></label>
			<select id="impexjb-filter-job" name="impexjb_job">
				<option value="0"><?php esc_html_e( 'All jobs', 'impex-infotech-india-job-board' ); ?></option>
				<?php foreach ( $jobs as $job ) : ?>
					<option value="<?php echo esc_attr( $job->ID ); ?>" <?php selected( $filters['job'], $job->ID ); ?>><?php echo esc_html( $job->post_title ? $job->post_title : __( '(no title)', 'impex-infotech-india-job-board' ) ); ?></option>
				<?php endforeach; ?>
			</select>

			<label class="screen-reader-text" for="impexjb-filter-status"><?php esc_html_e( 'Filter by status', 'impex-infotech-india-job-board' ); ?></label>
			<select id="impexjb-filter-status" name="impexjb_status">
				<option value=""><?php esc_html_e( 'All statuses', 'impex-infotech-india-job-board' ); ?></option>
				<?php foreach ( $statuses as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $filters['status'], $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>

			<?php submit_button( __( 'Filter', 'impex-infotech-india-job-board' ), 'secondary', '', false ); ?>
		</form>

		<p class="impexjb-count">
			<?php
			/* translators: %s: number of applications. */
			echo esc_html( sprintf( _n( '%s application', '%s applications', (int) $query->found_posts, 'impex-infotech-india-job-board' ), number_format_i18n( (int) $query->found_posts ) ) );
			?>
		</p>

		<table class="widefat striped impexjb-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Applicant', 'impex-infotech-india-job-board' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Job', 'impex-infotech-india-job-board' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Applied', 'impex-infotech-india-job-board' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Status', 'impex-infotech-india-job-board' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Actions', 'impex-infotech-india-job-board' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php if ( ! $query->have_posts() ) : ?>
				<tr><td colspan="5"><?php esc_html_e( 'No applications found.', 'impex-infotech-india-job-board' ); ?></td></tr>
			<?php endif; ?>

			<?php foreach ( $query->posts as $application ) : ?>
				<?php
				$app_id = (int) $application->ID;
				$job    = get_post( $application->post_parent );
				$email  = get_post_meta( $app_id, '_impexjb_email', true );
				$phone  = get_post_meta( $app_id, '_impexjb_phone', true );
				$link   = get_post_meta( $app_id, '_impexjb_link', true );
				$status = get_post_meta( $app_id, '_impexjb_status', true );
				$status = isset( $statuses[ $status ] ) ? $status : 'new';
				?>
				<tr>
					<td>
						<strong><?php echo esc_html( $application->post_title ); ?></strong><br>
						<?php if ( $email ) : ?>
							<a href="<?php echo esc_url( 'mailto:' . $email ); ?>"><?php echo esc_html( $email ); ?></a><br>
						<?php endif; ?>
						<?php if ( $phone ) : ?>
							<?php echo esc_html( $phone ); ?><br>
						<?php endif; ?>
						<?php if ( $link ) : ?>
							<a href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener noreferrer nofollow"><?php esc_html_e( 'Resume / portfolio link', 'impex-infotech-india-job-board' ); ?></a>
						<?php endif; ?>
						<?php if ( '' !== trim( $application->post_content ) ) : ?>
							<details class="impexjb-letter">
								<summary><?php esc_html_e( 'Cover letter', 'impex-infotech-india-job-board' ); ?></summary>
								<div><?php echo nl2br( esc_html( $application->post_content ) ); ?></div>
							</details>
						<?php endif; ?>
					</td>
					<td>
						<?php if ( $job ) : ?>
							<a href="<?php echo esc_url( impexjb_applications_filter_url( array( 'job' => $job->ID ) ) ); ?>"><?php echo esc_html( $job->post_title ); ?></a>
						<?php else : ?>
							<em><?php esc_html_e( 'Deleted job', 'impex-infotech-india-job-board' ); ?></em>
						<?php endif; ?>
					</td>
					<td><?php echo esc_html( get_date_from_gmt( $application->post_date_gmt, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ); ?></td>
					<td>
						<span class="impexjb-status impexjb-status-<?php echo esc_attr( $status ); ?>"><?php echo esc_html( $statuses[ $status ] ); ?></span>
					</td>
					<td>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="impexjb-inline-form">
							<input type="hidden" name="action" value="impexjb_update_application">
							<input type="hidden" name="application_id" value="<?php echo esc_attr( $app_id ); ?>">
							<?php wp_nonce_field( 'impexjb_application_action', 'impexjb_nonce', false ); ?>
							<label class="screen-reader-text" for="impexjb-status-<?php echo esc_attr( $app_id ); ?>"><?php esc_html_e( 'Change status', 'impex-infotech-india-job-board' ); ?></label>
							<select id="impexjb-status-<?php echo esc_attr( $app_id ); ?>" name="status">
								<?php foreach ( $statuses as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $status, $key ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
							<?php submit_button( __( 'Update', 'impex-infotech-india-job-board' ), 'secondary small', '', false ); ?>
						</form>

						<details class="impexjb-delete">
							<summary><?php esc_html_e( 'Delete', 'impex-infotech-india-job-board' ); ?></summary>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="impexjb_delete_application">
								<input type="hidden" name="application_id" value="<?php echo esc_attr( $app_id ); ?>">
								<?php wp_nonce_field( 'impexjb_application_action', 'impexjb_nonce', false ); ?>
								<?php submit_button( __( 'Delete permanently', 'impex-infotech-india-job-board' ), 'delete small', '', false ); ?>
							</form>
						</details>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<?php
		if ( $query->max_num_pages > 1 ) {
			$base  = impexjb_applications_filter_url(
				array(
					'job'    => $filters['job'],
					'status' => $filters['status'],
					'paged'  => 999999999,
				)
			);
			$links = paginate_links(
				array(
					'base'    => str_replace( '999999999', '%#%', $base ),
					'format'  => '',
					'current' => $filters['paged'],
					'total'   => (int) $query->max_num_pages,
				)
			);
			echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( $links ) . '</div></div>';
		}
		?>
	</div>
	<?php
}

/**
 * Checks the capability and nonce of an application action and returns the
 * application post. Stops the request when a check fails.
 *
 * @return WP_Post
 */
function impexjb_verify_application_request() {
	if ( ! current_user_can( impexjb_applications_capability() ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'impex-infotech-india-job-board' ), 403 );
	}

	check_admin_referer( 'impexjb_application_action', 'impexjb_nonce' );

	$app_id = isset( $_POST['application_id'] ) ? absint( wp_unslash( $_POST['application_id'] ) ) : 0;

	$application = $app_id ? get_post( $app_id ) : null;
	if ( ! $application || 'impexjb_application' !== $application->post_type ) {
		wp_die( esc_html__( 'Application not found.', 'impex-infotech-india-job-board' ), 404 );
	}

	return $application;
}

/**
 * Returns to the screen the action was sent from.
 *
 * @return void
 */
function impexjb_redirect_to_applications() {
	$back = wp_get_referer();
	wp_safe_redirect( $back ? $back : impexjb_application_admin_url() );
	exit;
}

/**
 * Updates the status of an application.
 *
 * @return void
 */
function impexjb_handle_update_application() {
	$application = impexjb_verify_application_request();

	$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in impexjb_verify_application_request().
	if ( array_key_exists( $status, impexjb_application_statuses() ) ) {
		update_post_meta( $application->ID, '_impexjb_status', $status );
		impexjb_set_admin_notice( 'updated' );
	}

	impexjb_redirect_to_applications();
}
add_action( 'admin_post_impexjb_update_application', 'impexjb_handle_update_application' );

/**
 * Permanently deletes an application.
 *
 * @return void
 */
function impexjb_handle_delete_application() {
	$application = impexjb_verify_application_request();

	wp_delete_post( $application->ID, true );
	impexjb_set_admin_notice( 'deleted' );

	impexjb_redirect_to_applications();
}
add_action( 'admin_post_impexjb_delete_application', 'impexjb_handle_delete_application' );
