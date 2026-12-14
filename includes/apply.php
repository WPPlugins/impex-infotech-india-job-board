<?php
/**
 * Handles the public application form.
 *
 * The form posts to admin-post.php. It does not create, log in or modify any
 * WordPress user and it does not accept file uploads: an application is saved
 * as a private post that only site administrators can read.
 *
 * @package ImpexInfotechIndiaJobBoard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Redirects back to the job with a notice code and stops.
 *
 * @param int    $job_id Job ID.
 * @param string $code   Notice code.
 * @return void
 */
function impexjb_apply_redirect( $job_id, $code ) {
	$url = $job_id ? get_permalink( $job_id ) : false;
	$url = $url ? $url : home_url( '/' );

	wp_safe_redirect( add_query_arg( 'impexjb_notice', $code, $url ) . '#impexjb-apply' );
	exit;
}

/**
 * Processes a submitted application.
 *
 * @return void
 */
function impexjb_handle_apply() {
	if ( ! isset( $_POST['impexjb_apply_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['impexjb_apply_nonce'] ) ), 'impexjb_apply' ) ) {
		$referer = wp_get_referer();
		wp_safe_redirect( add_query_arg( 'impexjb_notice', 'expired', $referer ? $referer : home_url( '/' ) ) . '#impexjb-apply' );
		exit;
	}

	$job_id = isset( $_POST['impexjb_job_id'] ) ? absint( wp_unslash( $_POST['impexjb_job_id'] ) ) : 0;

	// Only published jobs that are still open accept applications.
	if ( ! impexjb_job_is_open( $job_id ) ) {
		impexjb_apply_redirect( $job_id, 'closed' );
	}

	// Honeypot: real visitors never see or fill this field.
	$honeypot = isset( $_POST['impexjb_website'] ) ? sanitize_text_field( wp_unslash( $_POST['impexjb_website'] ) ) : '';
	if ( '' !== $honeypot ) {
		impexjb_apply_redirect( $job_id, 'sent' );
	}

	$name    = isset( $_POST['impexjb_name'] ) ? sanitize_text_field( wp_unslash( $_POST['impexjb_name'] ) ) : '';
	$email   = isset( $_POST['impexjb_email'] ) ? sanitize_email( wp_unslash( $_POST['impexjb_email'] ) ) : '';
	$phone   = isset( $_POST['impexjb_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['impexjb_phone'] ) ) : '';
	$link    = isset( $_POST['impexjb_link'] ) ? esc_url_raw( wp_unslash( $_POST['impexjb_link'] ), array( 'http', 'https' ) ) : '';
	$message = isset( $_POST['impexjb_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['impexjb_message'] ) ) : '';
	$consent = ! empty( $_POST['impexjb_consent'] );

	$name    = mb_substr( $name, 0, 100 );
	$phone   = mb_substr( preg_replace( '/[^0-9+()\-\s.]/', '', $phone ), 0, 30 );
	$link    = mb_substr( $link, 0, 255 );
	$message = mb_substr( $message, 0, 5000 );

	if ( '' === $name || ! is_email( $email ) || ! $consent ) {
		impexjb_apply_redirect( $job_id, 'invalid' );
	}

	$email = strtolower( $email );

	if ( impexjb_find_application( $job_id, $email ) ) {
		impexjb_apply_redirect( $job_id, 'duplicate' );
	}

	$application_id = wp_insert_post(
		array(
			'post_type'    => 'impexjb_application',
			'post_status'  => 'publish',
			'post_title'   => $name,
			'post_content' => $message,
			'post_parent'  => $job_id,
			'post_author'  => get_current_user_id(),
			'meta_input'   => array(
				'_impexjb_email'   => $email,
				'_impexjb_phone'   => $phone,
				'_impexjb_link'    => $link,
				'_impexjb_status'  => 'new',
				'_impexjb_consent' => current_time( 'mysql', true ),
			),
		),
		true
	);

	if ( is_wp_error( $application_id ) || ! $application_id ) {
		impexjb_apply_redirect( $job_id, 'failed' );
	}

	impexjb_notify_new_application( $application_id );

	/**
	 * Fires after a new application has been saved.
	 *
	 * @param int $application_id Application post ID.
	 * @param int $job_id         Job post ID.
	 */
	do_action( 'impexjb_application_created', $application_id, $job_id );

	impexjb_apply_redirect( $job_id, 'sent' );
}
add_action( 'admin_post_impexjb_apply', 'impexjb_handle_apply' );
add_action( 'admin_post_nopriv_impexjb_apply', 'impexjb_handle_apply' );

/**
 * Returns the ID of an existing application for a job and email, or 0.
 *
 * @param int    $job_id Job ID.
 * @param string $email  Applicant email.
 * @return int
 */
function impexjb_find_application( $job_id, $email ) {
	$found = get_posts(
		array(
			'post_type'      => 'impexjb_application',
			'post_status'    => 'any',
			'post_parent'    => $job_id,
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_key'       => '_impexjb_email', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- limited to the applications of one job (post_parent), so the set is small.
			'meta_value'     => $email, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- see above.
		)
	);

	return $found ? (int) $found[0] : 0;
}

/**
 * Emails the site owner about a new application, if enabled.
 *
 * @param int $application_id Application post ID.
 * @return void
 */
function impexjb_notify_new_application( $application_id ) {
	if ( ! impexjb_get_setting( 'notify' ) ) {
		return;
	}

	$to = sanitize_email( (string) impexjb_get_setting( 'notify_email' ) );
	if ( ! is_email( $to ) ) {
		return;
	}

	$application = get_post( $application_id );
	$job         = $application ? get_post( $application->post_parent ) : null;
	if ( ! $application || ! $job ) {
		return;
	}

	$email = get_post_meta( $application_id, '_impexjb_email', true );
	$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

	/* translators: 1: site name, 2: job title. */
	$subject = sprintf( __( '[%1$s] New application: %2$s', 'impex-infotech-india-job-board' ), $site, $job->post_title );

	$lines = array(
		/* translators: %s: job title. */
		sprintf( __( 'Job: %s', 'impex-infotech-india-job-board' ), $job->post_title ),
		/* translators: %s: applicant name. */
		sprintf( __( 'Name: %s', 'impex-infotech-india-job-board' ), $application->post_title ),
		/* translators: %s: applicant email. */
		sprintf( __( 'Email: %s', 'impex-infotech-india-job-board' ), $email ),
		/* translators: %s: applicant phone. */
		sprintf( __( 'Phone: %s', 'impex-infotech-india-job-board' ), get_post_meta( $application_id, '_impexjb_phone', true ) ),
		/* translators: %s: resume or portfolio link. */
		sprintf( __( 'Link: %s', 'impex-infotech-india-job-board' ), get_post_meta( $application_id, '_impexjb_link', true ) ),
		'',
		$application->post_content,
		'',
		/* translators: %s: admin URL of the applications screen. */
		sprintf( __( 'View it in the dashboard: %s', 'impex-infotech-india-job-board' ), impexjb_application_admin_url() ),
	);

	$headers = array();
	if ( is_email( $email ) ) {
		$headers[] = 'Reply-To: ' . $email;
	}

	wp_mail( $to, $subject, implode( "\n", $lines ), $headers );
}

/**
 * Admin URL of the applications screen.
 *
 * @return string
 */
function impexjb_application_admin_url() {
	return add_query_arg(
		array(
			'post_type' => 'impexjb_job',
			'page'      => 'impexjb-applications',
		),
		admin_url( 'edit.php' )
	);
}
