<?php
/**
 * Front end: stylesheet, job listing shortcode, single job details and the
 * application form.
 *
 * Front-end filters are passed as registered public query vars and read with
 * get_query_var(), so WordPress parses them; they only choose what is listed
 * and never change any data.
 *
 * @package ImpexInfotechIndiaJobBoard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the query vars used by the listing filters, the listing
 * pagination and the message shown after an application is sent.
 *
 * @param array $vars Public query vars.
 * @return array
 */
function impexjb_query_vars( $vars ) {
	$vars[] = 'impexjb_q';
	$vars[] = 'impexjb_cat';
	$vars[] = 'impexjb_page';
	$vars[] = 'impexjb_notice';
	return $vars;
}
add_filter( 'query_vars', 'impexjb_query_vars' );

/**
 * Registers the stylesheet and loads it only where the plugin outputs markup.
 *
 * @return void
 */
function impexjb_enqueue_assets() {
	wp_register_style( 'impexjb-frontend', IMPEXJB_URL . 'assets/css/frontend.css', array(), IMPEXJB_VERSION );

	$needed = is_singular( 'impexjb_job' ) || is_post_type_archive( 'impexjb_job' ) || is_tax( 'impexjb_job_category' );

	if ( ! $needed && is_singular() ) {
		$post   = get_post();
		$needed = $post && has_shortcode( $post->post_content, 'impexjb_jobs' );
	}

	if ( $needed ) {
		wp_enqueue_style( 'impexjb-frontend' );
	}
}
add_action( 'wp_enqueue_scripts', 'impexjb_enqueue_assets' );

/**
 * Renders the details list (location, type, salary...) of a job.
 *
 * @param int $job_id Job ID.
 * @return string
 */
function impexjb_render_details( $job_id ) {
	$details = impexjb_job_details( $job_id );

	if ( ! $details ) {
		return '';
	}

	$html = '<ul class="impexjb-details">';
	foreach ( $details as $key => $detail ) {
		$html .= sprintf(
			'<li class="impexjb-detail impexjb-detail-%1$s"><span class="impexjb-detail-label">%2$s</span> <span class="impexjb-detail-value">%3$s</span></li>',
			esc_attr( $key ),
			esc_html( $detail[0] ),
			esc_html( $detail[1] )
		);
	}
	$html .= '</ul>';

	return $html;
}

/**
 * Adds the job details above, and the application form below, the content of
 * a single job page.
 *
 * @param string $content Post content.
 * @return string
 */
function impexjb_single_job_content( $content ) {
	static $running = false;

	if ( $running || is_admin() || is_feed() || ! is_singular( 'impexjb_job' ) || ! is_main_query() ) {
		return $content;
	}

	$job_id = get_the_ID();
	if ( ! $job_id || get_queried_object_id() !== $job_id ) {
		return $content;
	}

	$running = true;
	$before  = impexjb_render_details( $job_id );
	$after   = impexjb_render_apply_section( $job_id );
	$running = false;

	return '<div class="impexjb-job-summary">' . $before . '</div>' . $content . $after;
}
add_filter( 'the_content', 'impexjb_single_job_content', 20 );

/**
 * Returns the message for a notice code, or null for an unknown code.
 *
 * @param string $code Notice code.
 * @return array|null Array of [type, message].
 */
function impexjb_notice_message( $code ) {
	$messages = array(
		'sent'      => array( 'success', __( 'Thank you! Your application has been sent.', 'impex-infotech-india-job-board' ) ),
		'invalid'   => array( 'error', __( 'Please fill in your name, a valid email address and accept the privacy notice.', 'impex-infotech-india-job-board' ) ),
		'duplicate' => array( 'error', __( 'You have already applied for this job with this email address.', 'impex-infotech-india-job-board' ) ),
		'expired'   => array( 'error', __( 'Your session has expired. Please submit the form again.', 'impex-infotech-india-job-board' ) ),
		'closed'    => array( 'error', __( 'This job is no longer accepting applications.', 'impex-infotech-india-job-board' ) ),
		'failed'    => array( 'error', __( 'Your application could not be saved. Please try again.', 'impex-infotech-india-job-board' ) ),
	);

	return isset( $messages[ $code ] ) ? $messages[ $code ] : null;
}

/**
 * Renders the "Apply for this job" section of a single job.
 *
 * @param int $job_id Job ID.
 * @return string
 */
function impexjb_render_apply_section( $job_id ) {
	$notice = impexjb_notice_message( sanitize_key( (string) get_query_var( 'impexjb_notice' ) ) );

	ob_start();
	?>
	<section id="impexjb-apply" class="impexjb-apply">
		<h2 class="impexjb-apply-title"><?php esc_html_e( 'Apply for this job', 'impex-infotech-india-job-board' ); ?></h2>

		<?php if ( $notice ) : ?>
			<div class="impexjb-notice impexjb-notice-<?php echo esc_attr( $notice[0] ); ?>" role="<?php echo esc_attr( 'error' === $notice[0] ? 'alert' : 'status' ); ?>">
				<?php echo esc_html( $notice[1] ); ?>
			</div>
		<?php endif; ?>

		<?php if ( ! impexjb_job_is_open( $job_id ) ) : ?>
			<p class="impexjb-closed"><?php esc_html_e( 'This job is no longer accepting applications.', 'impex-infotech-india-job-board' ); ?></p>
		<?php elseif ( ! $notice || 'success' !== $notice[0] ) : ?>
			<?php
			$user  = wp_get_current_user();
			$name  = $user->exists() ? $user->display_name : '';
			$email = $user->exists() ? $user->user_email : '';
			?>
			<form class="impexjb-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="impexjb_apply">
				<input type="hidden" name="impexjb_job_id" value="<?php echo esc_attr( $job_id ); ?>">
				<?php wp_nonce_field( 'impexjb_apply', 'impexjb_apply_nonce' ); ?>

				<p class="impexjb-hp" aria-hidden="true">
					<label for="impexjb-website"><?php esc_html_e( 'Leave this field empty', 'impex-infotech-india-job-board' ); ?></label>
					<input type="text" id="impexjb-website" name="impexjb_website" value="" tabindex="-1" autocomplete="off">
				</p>

				<p class="impexjb-field">
					<label for="impexjb-name"><?php esc_html_e( 'Full name', 'impex-infotech-india-job-board' ); ?> <span class="impexjb-required">*</span></label>
					<input type="text" id="impexjb-name" name="impexjb_name" value="<?php echo esc_attr( $name ); ?>" maxlength="100" required>
				</p>

				<p class="impexjb-field">
					<label for="impexjb-email"><?php esc_html_e( 'Email address', 'impex-infotech-india-job-board' ); ?> <span class="impexjb-required">*</span></label>
					<input type="email" id="impexjb-email" name="impexjb_email" value="<?php echo esc_attr( $email ); ?>" maxlength="100" required>
				</p>

				<p class="impexjb-field">
					<label for="impexjb-phone"><?php esc_html_e( 'Phone number', 'impex-infotech-india-job-board' ); ?></label>
					<input type="tel" id="impexjb-phone" name="impexjb_phone" value="" maxlength="30">
				</p>

				<p class="impexjb-field">
					<label for="impexjb-link"><?php esc_html_e( 'Resume or portfolio link', 'impex-infotech-india-job-board' ); ?></label>
					<input type="url" id="impexjb-link" name="impexjb_link" value="" maxlength="255" placeholder="https://">
					<small><?php esc_html_e( 'For example a LinkedIn profile or a shared link to your resume.', 'impex-infotech-india-job-board' ); ?></small>
				</p>

				<p class="impexjb-field">
					<label for="impexjb-message"><?php esc_html_e( 'Cover letter', 'impex-infotech-india-job-board' ); ?></label>
					<textarea id="impexjb-message" name="impexjb_message" rows="6" maxlength="5000"></textarea>
				</p>

				<p class="impexjb-field impexjb-consent">
					<label>
						<input type="checkbox" name="impexjb_consent" value="1" required>
						<?php
						$privacy_url = get_privacy_policy_url();
						if ( $privacy_url ) {
							printf(
								wp_kses(
									/* translators: %s: privacy policy URL. */
									__( 'I agree that my details are stored to process this application, as described in the <a href="%s" target="_blank">privacy policy</a>.', 'impex-infotech-india-job-board' ),
									array(
										'a' => array(
											'href'   => array(),
											'target' => array(),
										),
									)
								),
								esc_url( $privacy_url )
							);
						} else {
							esc_html_e( 'I agree that my details are stored to process this application.', 'impex-infotech-india-job-board' );
						}
						?>
						<span class="impexjb-required">*</span>
					</label>
				</p>

				<p class="impexjb-submit">
					<button type="submit" class="impexjb-button"><?php esc_html_e( 'Send application', 'impex-infotech-india-job-board' ); ?></button>
				</p>
			</form>
		<?php endif; ?>
	</section>
	<?php
	return (string) ob_get_clean();
}

/**
 * Shortcode [impexjb_jobs] - lists published jobs.
 *
 * Attributes:
 *   per_page     Number of jobs per page. Default: the plugin setting.
 *   category     Job category slug to limit the list to. Default: all.
 *   show_filters "yes" or "no". Shows the search box and category filter.
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function impexjb_jobs_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'per_page'     => impexjb_get_setting( 'per_page' ),
			'category'     => '',
			'show_filters' => 'yes',
		),
		$atts,
		'impexjb_jobs'
	);

	wp_enqueue_style( 'impexjb-frontend' );

	$per_page     = max( 1, min( 50, absint( $atts['per_page'] ) ) );
	$show_filters = 'no' !== strtolower( (string) $atts['show_filters'] );
	$search       = $show_filters ? sanitize_text_field( (string) get_query_var( 'impexjb_q' ) ) : '';
	$category     = sanitize_title( (string) $atts['category'] );
	$paged        = max( 1, absint( get_query_var( 'impexjb_page' ) ) );

	if ( '' === $category && $show_filters ) {
		$category = sanitize_title( (string) get_query_var( 'impexjb_cat' ) );
	}

	$args = array(
		'post_type'           => 'impexjb_job',
		'post_status'         => 'publish',
		'posts_per_page'      => $per_page,
		'paged'               => $paged,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => false,
	);
	if ( '' !== $search ) {
		$args['s'] = $search;
	}
	if ( '' !== $category ) {
		$args['impexjb_job_category'] = $category;
	}

	$jobs = new WP_Query( $args );

	ob_start();
	echo '<div class="impexjb-jobs">';

	if ( $show_filters ) {
		impexjb_render_filters( $search, $category, '' !== sanitize_title( (string) $atts['category'] ) );
	}

	if ( $jobs->have_posts() ) {
		echo '<ul class="impexjb-job-list">';
		while ( $jobs->have_posts() ) {
			$jobs->the_post();
			$job_id = get_the_ID();
			$job    = get_post( $job_id );
			$intro  = has_excerpt( $job_id ) ? $job->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $job->post_content ) ), 30 );
			?>
			<li class="impexjb-job-card">
				<h3 class="impexjb-job-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
					<?php if ( ! impexjb_job_is_open( $job_id ) ) : ?>
						<span class="impexjb-badge"><?php esc_html_e( 'Closed', 'impex-infotech-india-job-board' ); ?></span>
					<?php endif; ?>
				</h3>
				<?php echo impexjb_render_details( $job_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every value is escaped inside impexjb_render_details(). ?>
				<?php if ( '' !== $intro ) : ?>
					<p class="impexjb-job-intro"><?php echo esc_html( $intro ); ?></p>
				<?php endif; ?>
				<p class="impexjb-job-meta">
					<?php
					/* translators: %s: how long ago the job was posted, e.g. "3 days". */
					echo esc_html( sprintf( __( 'Posted %s ago', 'impex-infotech-india-job-board' ), human_time_diff( get_post_time( 'U', true, $job_id ), time() ) ) );
					?>
					<a class="impexjb-button impexjb-button-small" href="<?php the_permalink(); ?>"><?php esc_html_e( 'View & apply', 'impex-infotech-india-job-board' ); ?></a>
				</p>
			</li>
			<?php
		}
		echo '</ul>';

		if ( $jobs->max_num_pages > 1 ) {
			$links = paginate_links(
				array(
					'base'      => esc_url_raw( add_query_arg( 'impexjb_page', '%#%' ) ),
					'format'    => '',
					'current'   => $paged,
					'total'     => (int) $jobs->max_num_pages,
					'prev_text' => __( '&laquo; Previous', 'impex-infotech-india-job-board' ),
					'next_text' => __( 'Next &raquo;', 'impex-infotech-india-job-board' ),
				)
			);
			echo '<nav class="impexjb-pagination" aria-label="' . esc_attr__( 'Jobs pagination', 'impex-infotech-india-job-board' ) . '">' . wp_kses_post( $links ) . '</nav>';
		}
	} else {
		echo '<p class="impexjb-empty">' . esc_html__( 'No jobs found.', 'impex-infotech-india-job-board' ) . '</p>';
	}

	echo '</div>';
	wp_reset_postdata();

	return (string) ob_get_clean();
}
add_shortcode( 'impexjb_jobs', 'impexjb_jobs_shortcode' );

/**
 * Renders the search and category filter form of the listing.
 *
 * @param string $search          Current search term.
 * @param string $category        Current category slug.
 * @param bool   $category_locked Whether the shortcode fixes the category.
 * @return void
 */
function impexjb_render_filters( $search, $category, $category_locked ) {
	$action = get_permalink();
	$action = $action ? $action : home_url( '/' );

	// A GET form replaces the query string of its action, so keep any that the
	// page URL needs (for example ?page_id=12 with plain permalinks).
	$keep  = array();
	$query = wp_parse_url( $action, PHP_URL_QUERY );
	if ( $query ) {
		wp_parse_str( $query, $keep );
	}

	$terms = $category_locked ? array() : get_terms(
		array(
			'taxonomy'   => 'impexjb_job_category',
			'hide_empty' => true,
		)
	);
	?>
	<form class="impexjb-filters" method="get" action="<?php echo esc_url( $action ); ?>" role="search">
		<?php foreach ( $keep as $key => $value ) : ?>
			<?php if ( is_scalar( $value ) ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>">
			<?php endif; ?>
		<?php endforeach; ?>

		<label class="screen-reader-text" for="impexjb-q"><?php esc_html_e( 'Search jobs', 'impex-infotech-india-job-board' ); ?></label>
		<input type="search" id="impexjb-q" name="impexjb_q" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search jobs…', 'impex-infotech-india-job-board' ); ?>">

		<?php if ( is_array( $terms ) && $terms ) : ?>
			<label class="screen-reader-text" for="impexjb-cat"><?php esc_html_e( 'Category', 'impex-infotech-india-job-board' ); ?></label>
			<select id="impexjb-cat" name="impexjb_cat">
				<option value=""><?php esc_html_e( 'All categories', 'impex-infotech-india-job-board' ); ?></option>
				<?php foreach ( $terms as $term ) : ?>
					<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $category, $term->slug ); ?>><?php echo esc_html( $term->name ); ?></option>
				<?php endforeach; ?>
			</select>
		<?php endif; ?>

		<button type="submit" class="impexjb-button"><?php esc_html_e( 'Filter', 'impex-infotech-india-job-board' ); ?></button>
	</form>
	<?php
}
