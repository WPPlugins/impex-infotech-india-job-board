<?php
/**
 * Privacy: suggested policy text, and personal data export and erasure for
 * applications (Tools > Export / Erase Personal Data).
 *
 * @package ImpexInfotechIndiaJobBoard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds suggested text to the privacy policy guide.
 *
 * @return void
 */
function impexjb_privacy_policy_content() {
	if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
		return;
	}

	$content = '<p>' . esc_html__( 'When you apply for a job on this site, we store the name, email address, phone number, link and cover letter you enter in the application form, together with the job you applied for and the date. This information is used only to assess your application and to contact you about it. It is visible only to the site administrators and is not shared with third parties.', 'impex-infotech-india-job-board' ) . '</p>';

	wp_add_privacy_policy_content( __( 'Impex Infotech India Job Board', 'impex-infotech-india-job-board' ), wp_kses_post( $content ) );
}
add_action( 'admin_init', 'impexjb_privacy_policy_content' );

/**
 * Returns the IDs of a page of applications sent with an email address.
 *
 * @param string $email Email address.
 * @param int    $page  Page number, starting at 1.
 * @return int[]
 */
function impexjb_privacy_applications( $email, $page ) {
	return get_posts(
		array(
			'post_type'      => 'impexjb_application',
			'post_status'    => 'any',
			'posts_per_page' => 50,
			'paged'          => max( 1, (int) $page ),
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'meta_key'       => '_impexjb_email', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- only runs from the privacy tools.
			'meta_value'     => strtolower( $email ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- only runs from the privacy tools.
		)
	);
}

/**
 * Registers the exporter.
 *
 * @param array $exporters Exporters.
 * @return array
 */
function impexjb_register_exporter( $exporters ) {
	$exporters['impex-infotech-india-job-board'] = array(
		'exporter_friendly_name' => __( 'Job applications', 'impex-infotech-india-job-board' ),
		'callback'               => 'impexjb_privacy_exporter',
	);
	return $exporters;
}
add_filter( 'wp_privacy_personal_data_exporters', 'impexjb_register_exporter' );

/**
 * Exports the applications sent with an email address.
 *
 * @param string $email Email address.
 * @param int    $page  Page number.
 * @return array
 */
function impexjb_privacy_exporter( $email, $page = 1 ) {
	$ids  = impexjb_privacy_applications( $email, $page );
	$data = array();

	foreach ( $ids as $id ) {
		$application = get_post( $id );
		$job         = $application ? get_post( $application->post_parent ) : null;

		$data[] = array(
			'group_id'    => 'impexjb-applications',
			'group_label' => __( 'Job applications', 'impex-infotech-india-job-board' ),
			'item_id'     => 'impexjb-application-' . $id,
			'data'        => array(
				array(
					'name'  => __( 'Job', 'impex-infotech-india-job-board' ),
					'value' => $job ? $job->post_title : '',
				),
				array(
					'name'  => __( 'Date', 'impex-infotech-india-job-board' ),
					'value' => $application ? $application->post_date : '',
				),
				array(
					'name'  => __( 'Name', 'impex-infotech-india-job-board' ),
					'value' => $application ? $application->post_title : '',
				),
				array(
					'name'  => __( 'Email', 'impex-infotech-india-job-board' ),
					'value' => get_post_meta( $id, '_impexjb_email', true ),
				),
				array(
					'name'  => __( 'Phone', 'impex-infotech-india-job-board' ),
					'value' => get_post_meta( $id, '_impexjb_phone', true ),
				),
				array(
					'name'  => __( 'Link', 'impex-infotech-india-job-board' ),
					'value' => get_post_meta( $id, '_impexjb_link', true ),
				),
				array(
					'name'  => __( 'Cover letter', 'impex-infotech-india-job-board' ),
					'value' => $application ? $application->post_content : '',
				),
			),
		);
	}

	return array(
		'data' => $data,
		'done' => count( $ids ) < 50,
	);
}

/**
 * Registers the eraser.
 *
 * @param array $erasers Erasers.
 * @return array
 */
function impexjb_register_eraser( $erasers ) {
	$erasers['impex-infotech-india-job-board'] = array(
		'eraser_friendly_name' => __( 'Job applications', 'impex-infotech-india-job-board' ),
		'callback'             => 'impexjb_privacy_eraser',
	);
	return $erasers;
}
add_filter( 'wp_privacy_personal_data_erasers', 'impexjb_register_eraser' );

/**
 * Deletes the applications sent with an email address.
 *
 * Always reads the first page: deleted rows drop out of the next query.
 *
 * @param string $email Email address.
 * @param int    $page  Page number (unused, see above).
 * @return array
 */
function impexjb_privacy_eraser( $email, $page = 1 ) {
	unset( $page );

	$ids     = impexjb_privacy_applications( $email, 1 );
	$removed = false;

	foreach ( $ids as $id ) {
		if ( wp_delete_post( $id, true ) ) {
			$removed = true;
		}
	}

	return array(
		'items_removed'  => $removed,
		'items_retained' => false,
		'messages'       => array(),
		'done'           => count( $ids ) < 50,
	);
}
