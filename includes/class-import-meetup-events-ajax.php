<?php
/**
 * Ajax functions class for Import Meetup Events.
 *
 * @link       http://xylusthemes.com/
 * @since      1.0.0
 *
 * @package    Import_Meetup_Events
 * @subpackage Import_Meetup_Events/includes
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Import_Meetup_Events_Ajax {

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {
		add_action( 'wp_ajax_ime_load_paged_events',  array( $this, 'ime_load_paged_events_callback' ) );
        add_action( 'wp_ajax_nopriv_ime_load_paged_events',  array( $this, 'ime_load_paged_events_callback' ) );
	}

	public function ime_load_paged_events_callback() {
		$remote_ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		if ( '' !== $remote_ip ) {
			$rate_key   = 'ime_ajax_rl_' . md5( $remote_ip );
			$rate_count = absint( get_transient( $rate_key ) );
			if ( $rate_count >= 30 ) {
				wp_send_json_error( 'Rate limit exceeded', 429 );
			}
			set_transient( $rate_key, $rate_count + 1, MINUTE_IN_SECONDS );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Public read-only pagination endpoint; protected by attribute allowlist and IP rate limit.
		if ( empty( $_POST['atts'] ) || ! is_string( $_POST['atts'] ) || empty( $_POST['page'] ) || ! is_scalar( $_POST['page'] ) ) {
			wp_send_json_error( 'Missing params' );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON decoded and validated field-by-field below.
		$raw_atts = json_decode( wp_unslash( $_POST['atts'] ), true );
		if ( ! is_array( $raw_atts ) ) {
			wp_send_json_error( 'Invalid params' );
		}

		$allowed_atts = array(
			'col',
			'posts_per_page',
			'category',
			'past_events',
			'order',
			'orderby',
			'start_date',
			'end_date',
			'layout',
			'group_id',
			'ajaxpagi',
			'paged',
			'className',
		);

		$atts = array();
		foreach ( $raw_atts as $key => $value ) {
			if ( ! is_string( $key ) || ! in_array( $key, $allowed_atts, true ) || ! is_scalar( $value ) ) {
				continue;
			}

			if ( 'className' === $key ) {
				$class_names       = preg_split( '/\s+/', (string) $value, -1, PREG_SPLIT_NO_EMPTY );
				$atts['className'] = implode( ' ', array_map( 'sanitize_html_class', $class_names ) );
			} elseif ( 'past_events' === $key && is_bool( $value ) ) {
				$atts['past_events'] = $value ? 'yes' : '';
			} else {
				$atts[ $key ] = sanitize_text_field( (string) $value );
			}
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Public read-only pagination endpoint; protected by attribute allowlist and IP rate limit.
		$atts['paged'] = min( 1000, max( 1, absint( wp_unslash( $_POST['page'] ) ) ) );

		$ime = function_exists( 'run_import_meetup_events' ) ? run_import_meetup_events() : null;
		if ( ! $ime || empty( $ime->cpt ) || ! method_exists( $ime->cpt, 'meetup_events_archive' ) ) {
			wp_send_json_error( 'Events handler unavailable' );
		}

		$html = $ime->cpt->meetup_events_archive( $atts );

		wp_send_json_success( $html );
	}
}