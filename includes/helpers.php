<?php
/**
 * Shared helpers: settings, field choices and formatting.
 *
 * @package ImpexInfotechIndiaJobBoard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default plugin settings.
 *
 * @return array
 */
function impexjb_default_settings() {
	return array(
		'notify'          => 1,
		'notify_email'    => get_option( 'admin_email' ),
		'currency'        => 'PHP',
		'per_page'        => 10,
		'delete_on_unins' => 0,
	);
}

/**
 * Returns one setting, falling back to its default.
 *
 * @param string $key Setting key.
 * @return mixed
 */
function impexjb_get_setting( $key ) {
	$defaults = impexjb_default_settings();
	$settings = get_option( 'impexjb_settings', array() );
	$settings = is_array( $settings ) ? wp_parse_args( $settings, $defaults ) : $defaults;

	return isset( $settings[ $key ] ) ? $settings[ $key ] : null;
}

/**
 * Employment type choices.
 *
 * @return array
 */
function impexjb_employment_types() {
	return array(
		'full-time'  => __( 'Full-time', 'impex-infotech-india-job-board' ),
		'part-time'  => __( 'Part-time', 'impex-infotech-india-job-board' ),
		'contract'   => __( 'Contract', 'impex-infotech-india-job-board' ),
		'freelance'  => __( 'Freelance', 'impex-infotech-india-job-board' ),
		'internship' => __( 'Internship', 'impex-infotech-india-job-board' ),
	);
}

/**
 * Experience level choices.
 *
 * @return array
 */
function impexjb_experience_levels() {
	return array(
		'entry'   => __( 'Entry level', 'impex-infotech-india-job-board' ),
		'mid'     => __( 'Mid level', 'impex-infotech-india-job-board' ),
		'senior'  => __( 'Senior level', 'impex-infotech-india-job-board' ),
		'manager' => __( 'Manager', 'impex-infotech-india-job-board' ),
	);
}

/**
 * Salary period choices.
 *
 * @return array
 */
function impexjb_salary_periods() {
	return array(
		'month' => __( 'per month', 'impex-infotech-india-job-board' ),
		'year'  => __( 'per year', 'impex-infotech-india-job-board' ),
		'hour'  => __( 'per hour', 'impex-infotech-india-job-board' ),
	);
}

/**
 * Application status choices.
 *
 * @return array
 */
function impexjb_application_statuses() {
	return array(
		'new'         => __( 'New', 'impex-infotech-india-job-board' ),
		'reviewed'    => __( 'Reviewed', 'impex-infotech-india-job-board' ),
		'shortlisted' => __( 'Shortlisted', 'impex-infotech-india-job-board' ),
		'rejected'    => __( 'Rejected', 'impex-infotech-india-job-board' ),
		'hired'       => __( 'Hired', 'impex-infotech-india-job-board' ),
	);
}

/**
 * Whether a job is published and accepting applications.
 *
 * @param int|WP_Post $job Job ID or post.
 * @return bool
 */
function impexjb_job_is_open( $job ) {
	$job = get_post( $job );

	if ( ! $job || 'impexjb_job' !== $job->post_type || 'publish' !== $job->post_status ) {
		return false;
	}

	return 'closed' !== get_post_meta( $job->ID, '_impexjb_status', true );
}

/**
 * Formats the salary range of a job, or returns an empty string.
 *
 * @param int $job_id Job ID.
 * @return string
 */
function impexjb_format_salary( $job_id ) {
	$min = absint( get_post_meta( $job_id, '_impexjb_salary_min', true ) );
	$max = absint( get_post_meta( $job_id, '_impexjb_salary_max', true ) );

	if ( ! $min && ! $max ) {
		return '';
	}

	$currency = (string) impexjb_get_setting( 'currency' );
	$periods  = impexjb_salary_periods();
	$period   = get_post_meta( $job_id, '_impexjb_salary_period', true );
	$period   = isset( $periods[ $period ] ) ? $periods[ $period ] : $periods['month'];

	if ( $min && $max && $min !== $max ) {
		$amount = number_format_i18n( $min ) . ' – ' . number_format_i18n( $max );
	} else {
		$amount = number_format_i18n( $max ? $max : $min );
	}

	return trim( $currency . ' ' . $amount ) . ' ' . $period;
}

/**
 * Returns the label-value pairs shown for a job.
 *
 * @param int $job_id Job ID.
 * @return array
 */
function impexjb_job_details( $job_id ) {
	$details = array();

	$location = get_post_meta( $job_id, '_impexjb_location', true );
	if ( '' !== $location ) {
		$details['location'] = array( __( 'Location', 'impex-infotech-india-job-board' ), $location );
	}

	$types = impexjb_employment_types();
	$type  = get_post_meta( $job_id, '_impexjb_employment_type', true );
	if ( isset( $types[ $type ] ) ) {
		$details['type'] = array( __( 'Job type', 'impex-infotech-india-job-board' ), $types[ $type ] );
	}

	$levels = impexjb_experience_levels();
	$level  = get_post_meta( $job_id, '_impexjb_experience_level', true );
	if ( isset( $levels[ $level ] ) ) {
		$details['level'] = array( __( 'Experience', 'impex-infotech-india-job-board' ), $levels[ $level ] );
	}

	$salary = impexjb_format_salary( $job_id );
	if ( '' !== $salary ) {
		$details['salary'] = array( __( 'Salary', 'impex-infotech-india-job-board' ), $salary );
	}

	$terms = get_the_terms( $job_id, 'impexjb_job_category' );
	if ( is_array( $terms ) && $terms ) {
		$details['category'] = array( __( 'Category', 'impex-infotech-india-job-board' ), implode( ', ', wp_list_pluck( $terms, 'name' ) ) );
	}

	return $details;
}
