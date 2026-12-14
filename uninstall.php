<?php
/**
 * Uninstall.
 *
 * Always removes the plugin's settings. Jobs, job categories and applications
 * are removed only when "Delete all ... when the plugin is deleted" is ticked
 * under Job Board > Settings, so deleting the plugin by mistake does not lose
 * the site's recruitment history.
 *
 * @package ImpexInfotechIndiaJobBoard
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$impexjb_settings = get_option( 'impexjb_settings', array() );

if ( is_array( $impexjb_settings ) && ! empty( $impexjb_settings['delete_on_unins'] ) ) {
	foreach ( array( 'impexjb_application', 'impexjb_job' ) as $impexjb_post_type ) {
		do {
			$impexjb_ids = get_posts(
				array(
					'post_type'      => $impexjb_post_type,
					'post_status'    => 'any',
					'posts_per_page' => 100,
					'fields'         => 'ids',
					'no_found_rows'  => true,
				)
			);
			$impexjb_deleted = 0;
			foreach ( $impexjb_ids as $impexjb_id ) {
				if ( wp_delete_post( $impexjb_id, true ) ) {
					++$impexjb_deleted;
				}
			}
		} while ( $impexjb_ids && $impexjb_deleted );
	}

	// The taxonomy is not registered while uninstalling, so register it
	// briefly to be able to remove its terms through the core API.
	register_taxonomy( 'impexjb_job_category', array() );
	$impexjb_terms = get_terms(
		array(
			'taxonomy'   => 'impexjb_job_category',
			'hide_empty' => false,
			'fields'     => 'ids',
		)
	);
	if ( is_array( $impexjb_terms ) ) {
		foreach ( $impexjb_terms as $impexjb_term ) {
			wp_delete_term( $impexjb_term, 'impexjb_job_category' );
		}
	}
}

delete_option( 'impexjb_settings' );
