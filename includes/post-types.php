<?php
/**
 * Post types and taxonomy.
 *
 * Jobs are a public post type managed with the standard WordPress editor.
 * Applications are a private post type that is never exposed on the front end
 * or through the REST API; they are only shown on the plugin's own admin screen.
 *
 * @package ImpexInfotechIndiaJobBoard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the job and application post types and the job category taxonomy.
 *
 * @return void
 */
function impexjb_register_post_types() {
	register_post_type(
		'impexjb_job',
		array(
			'labels'        => array(
				'name'               => __( 'Jobs', 'impex-infotech-india-job-board' ),
				'singular_name'      => __( 'Job', 'impex-infotech-india-job-board' ),
				'menu_name'          => __( 'Job Board', 'impex-infotech-india-job-board' ),
				'all_items'          => __( 'All Jobs', 'impex-infotech-india-job-board' ),
				'add_new'            => __( 'Add New Job', 'impex-infotech-india-job-board' ),
				'add_new_item'       => __( 'Add New Job', 'impex-infotech-india-job-board' ),
				'edit_item'          => __( 'Edit Job', 'impex-infotech-india-job-board' ),
				'new_item'           => __( 'New Job', 'impex-infotech-india-job-board' ),
				'view_item'          => __( 'View Job', 'impex-infotech-india-job-board' ),
				'search_items'       => __( 'Search Jobs', 'impex-infotech-india-job-board' ),
				'not_found'          => __( 'No jobs found.', 'impex-infotech-india-job-board' ),
				'not_found_in_trash' => __( 'No jobs found in Trash.', 'impex-infotech-india-job-board' ),
			),
			'public'        => true,
			'has_archive'   => 'jobs',
			'rewrite'       => array(
				'slug'       => 'job',
				'with_front' => false,
			),
			'menu_icon'     => 'dashicons-businessman',
			'menu_position' => 26,
			'supports'      => array( 'title', 'editor', 'excerpt' ),
			'show_in_rest'  => true,
		)
	);

	register_taxonomy(
		'impexjb_job_category',
		'impexjb_job',
		array(
			'labels'            => array(
				'name'          => __( 'Job Categories', 'impex-infotech-india-job-board' ),
				'singular_name' => __( 'Job Category', 'impex-infotech-india-job-board' ),
				'menu_name'     => __( 'Categories', 'impex-infotech-india-job-board' ),
				'all_items'     => __( 'All Categories', 'impex-infotech-india-job-board' ),
				'edit_item'     => __( 'Edit Category', 'impex-infotech-india-job-board' ),
				'add_new_item'  => __( 'Add New Category', 'impex-infotech-india-job-board' ),
				'new_item_name' => __( 'New Category Name', 'impex-infotech-india-job-board' ),
				'search_items'  => __( 'Search Categories', 'impex-infotech-india-job-board' ),
			),
			'hierarchical'      => true,
			'public'            => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array(
				'slug'       => 'job-category',
				'with_front' => false,
			),
		)
	);

	register_post_type(
		'impexjb_application',
		array(
			'labels'              => array(
				'name'          => __( 'Applications', 'impex-infotech-india-job-board' ),
				'singular_name' => __( 'Application', 'impex-infotech-india-job-board' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => false,
			'show_in_menu'        => false,
			'show_in_nav_menus'   => false,
			'show_in_rest'        => false,
			'query_var'           => false,
			'rewrite'             => false,
			'can_export'          => false,
			'supports'            => array( 'title' ),
		)
	);
}
add_action( 'init', 'impexjb_register_post_types' );

/**
 * When a job is permanently deleted, delete its applications too.
 *
 * @param int $post_id Post being deleted.
 * @return void
 */
function impexjb_delete_job_applications( $post_id ) {
	if ( 'impexjb_job' !== get_post_type( $post_id ) ) {
		return;
	}

	$applications = get_posts(
		array(
			'post_type'      => 'impexjb_application',
			'post_status'    => 'any',
			'post_parent'    => $post_id,
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);

	foreach ( $applications as $application_id ) {
		wp_delete_post( $application_id, true );
	}
}
add_action( 'before_delete_post', 'impexjb_delete_job_applications' );
