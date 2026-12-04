<?php
/**
 * Class for manane Imports submissions.
 *
 * @link       http://xylusthemes.com/
 * @since      1.0.0
 *
 * @package    Import_Meetup_Events
 * @subpackage Import_Meetup_Events/includes
 */
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) exit;

class Import_Meetup_Events_Manage_Import {

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'setup_success_messages' ) );
		add_action( 'admin_init', array( $this, 'handle_import_form_submit' ) , 99);
		add_action( 'admin_init', array( $this, 'handle_import_settings_submit' ), 99 );
		add_action( 'admin_init', array( $this, 'handle_listtable_oprations' ), 99 );
		add_action( 'admin_init', array( $this, 'handle_gma_settings_submit' ), 99 );
	}

	/**
	 * Process insert group form for TEC.
	 *
	 * @since    1.0.0
	 */
	public function handle_import_form_submit() {
		global $ime_errors; 
		$event_data = array();

		if ( isset( $_POST['ime_action'] ) && $_POST['ime_action'] == 'ime_import_submit' &&  check_admin_referer( 'ime_import_form_nonce_action', 'ime_import_form_nonce' ) ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to perform this action.', 'import-meetup-events' ) );
			}
			
			$event_data['import_into'] = isset( $_POST['event_plugin'] ) ? sanitize_text_field( wp_unslash( $_POST['event_plugin'] ) ) : '';
			if( $event_data['import_into'] == '' ){
				$ime_errors[] = esc_html__( 'Please provide an import plugin for Event import.', 'import-meetup-events' );
				return;
			}
			
			$allowed_statuses               = array( 'publish', 'pending', 'draft' );
			$raw_status                     = isset( $_POST['event_status'] ) ? sanitize_key( wp_unslash( $_POST['event_status'] ) ) : 'pending';
			$event_data['import_type']      = 'onetime';
			$event_data['import_frequency'] = 'daily';
			$event_data['event_status']     = in_array( $raw_status, $allowed_statuses, true ) ? $raw_status : 'pending';
			$event_data['event_cats']       = ( isset( $_POST['event_cats'] ) && is_array( $_POST['event_cats'] ) ) ? array_map( 'absint', wp_unslash( $_POST['event_cats'] ) ) : array();
			$raw_author                     = ! empty( $_POST['event_author'] ) ? absint( wp_unslash( $_POST['event_author'] ) ) : 0;
			$event_data['event_author']     = ( $raw_author > 0 && get_userdata( $raw_author ) ) ? $raw_author : get_current_user_id();
			$event_origin                   = isset( $_POST['import_origin'] ) ? sanitize_text_field( wp_unslash( $_POST['import_origin'] ) ) : 'meetup';

			$this->handle_meetup_import_form_submit( $event_data );
		}
	}

	/**
	 * Process insert google maps api key for embed maps
	 *
	 * @since    1.5.8
	 */
	public function handle_gma_settings_submit() {
		global $ime_errors, $ime_success_msg;
		if ( isset( $_POST['ime_gma_action'] ) && 'ime_save_gma_settings' === sanitize_text_field( wp_unslash( $_POST['ime_gma_action'] ) ) && check_admin_referer( 'ime_gma_setting_form_nonce_action', 'ime_gma_setting_form_nonce' ) ) { // input var okay.
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to perform this action.', 'import-meetup-events' ) );
			}
			$gma_option = array();
			$gma_option['ime_google_maps_api_key'] = isset( $_POST['ime_google_maps_api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['ime_google_maps_api_key'] ) ) : ''; // input var okay.
			$is_update = update_option( 'ime_google_maps_api_key', $gma_option['ime_google_maps_api_key'] );
			if ( $is_update ) {
				$ime_success_msg[] = __( 'Google Maps API Key has been saved successfully.', 'import-meetup-events' );
			} else {
				$ime_errors[] = __( 'Something went wrong! please try again.', 'import-meetup-events' );
			}
		}
	}

	/**
	 * Process insert group form for TEC.
	 *
	 * @since    1.0.0
	 */
	public function handle_import_settings_submit() {
		global $ime_errors, $ime_success_msg;
		if ( isset( $_POST['ime_action'] ) && $_POST['ime_action'] == 'ime_save_settings' &&  check_admin_referer( 'ime_setting_form_nonce_action', 'ime_setting_form_nonce' ) ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to perform this action.', 'import-meetup-events' ) );
			}

			$allowed_keys = apply_filters(
				'ime_allowed_setting_keys',
				array(
					'using_public_api',
					'meetup_oauth_key',
					'meetup_oauth_secret',
					'meetup_api_key',
					'update_events',
					'move_peit',
					'import_past_events_limit',
					'import_category',
					'import_tags',
					'skip_trash',
					'direct_link',
					'advanced_sync',
					'dont_update',
					'import_event_reviews',
					'display_event_reviews',
					'accent_color',
					'event_slug',
					'show_organizer_email',
					'time_format',
					'delete_settings_on_uninstall',
					'delete_events_on_uninstall',
				)
			);

			$raw_options = ( isset( $_POST['meetup'] ) && is_array( $_POST['meetup'] ) ) ? wp_unslash( $_POST['meetup'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$ime_options = array();

			foreach ( $raw_options as $key => $value ) {
				if ( ! is_string( $key ) || ! in_array( $key, $allowed_keys, true ) ) {
					continue;
				}
				if ( 'dont_update' === $key && is_array( $value ) ) {
					$ime_options['dont_update'] = array();
					foreach ( array( 'status', 'category' ) as $sub_key ) {
						if ( isset( $value[ $sub_key ] ) && is_scalar( $value[ $sub_key ] ) ) {
							$ime_options['dont_update'][ $sub_key ] = sanitize_text_field( (string) $value[ $sub_key ] );
						}
					}
				} elseif ( 'accent_color' === $key && is_scalar( $value ) ) {
					$hex                         = sanitize_hex_color( (string) $value );
					$ime_options['accent_color'] = $hex ? $hex : '#039ED7';
				} elseif ( is_scalar( $value ) ) {
					$ime_options[ $key ] = sanitize_text_field( (string) $value );
				}
			}
			$is_update = update_option( IME_OPTIONS, $ime_options );
			if( $is_update ){
				$ime_success_msg[] = __( 'Import settings has been saved successfully.', 'import-meetup-events' );
			}else{
				$ime_errors[] = __( 'Something went wrong! please try again.', 'import-meetup-events' );
			}
		}
	}

	/**
	 * Delete scheduled import from list table.
	 *
	 * @since    1.0.0
	 */
	public function handle_listtable_oprations() {

		global $ime_success_msg, $ime_events;
		if ( isset( $_GET['ime_action'] ) && $_GET['ime_action'] == 'ime_simport_delete' && isset($_GET['_wpnonce']) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'ime_delete_import_nonce') ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to perform this action.', 'import-meetup-events' ) );
			}
			$import_id = isset( $_GET['import_id'] ) ? absint( wp_unslash( $_GET['import_id'] ) ) : 0;
			$page = isset($_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'meetup_import';
			$tab = isset($_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'scheduled';
			$wp_redirect = admin_url( 'admin.php?page='.$page );
			if ( $import_id > 0 ) {
				$post_type = get_post_type( $import_id );
				if ( $post_type == 'ime_scheduled_import' ) {
					wp_delete_post( $import_id, true );
					$query_args = array( 'ime_msg' => 'import_del', 'tab' => $tab );
					wp_safe_redirect( add_query_arg( $query_args, $wp_redirect ) );
					exit;
				}
			}
		}

		if ( isset( $_GET['ime_action'] ) && $_GET['ime_action'] == 'ime_history_delete' && isset($_GET['_wpnonce']) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'ime_delete_history_nonce' ) ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to perform this action.', 'import-meetup-events' ) );
			}
			$history_id = isset( $_GET['history_id'] ) ? absint( wp_unslash( $_GET['history_id'] ) ) : 0;
			$page = isset($_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'meetup_import';
			$tab = isset($_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'history';
			$wp_redirect = admin_url( 'admin.php?page='.$page );
			if ( $history_id > 0 && 'ime_import_history' === get_post_type( $history_id ) ) {
				wp_delete_post( $history_id, true );
				$query_args = array( 'ime_msg' => 'history_del', 'tab' => $tab );
				wp_safe_redirect(  add_query_arg( $query_args, $wp_redirect ) );
				exit;
			}
		}

		if ( isset( $_GET['ime_action'] ) && $_GET['ime_action'] == 'ime_run_import' && isset($_GET['_wpnonce']) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'ime_run_import_nonce') ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to perform this action.', 'import-meetup-events' ) );
			}
			$import_id = isset( $_GET['import_id'] ) ? absint( wp_unslash( $_GET['import_id'] ) ) : 0;
			$page = isset($_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'meetup_import';
			$tab = isset($_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'scheduled';
			$wp_redirect = admin_url( 'admin.php?page='.$page );
			if ( $import_id > 0 && 'ime_scheduled_import' === get_post_type( $import_id ) ) {
				do_action( 'ime_run_scheduled_import', $import_id );
				$query_args = array( 'ime_msg' => 'import_success', 'tab' => $tab );
				wp_safe_redirect(  add_query_arg( $query_args, $wp_redirect ) );
				exit;
			}
		}

		$is_bulk_delete = ( ( isset( $_GET['action'] ) && $_GET['action'] == 'delete' ) || ( isset( $_GET['action2'] ) && sanitize_text_field( wp_unslash( $_GET['action2'] ) )  == 'delete' ) );

		if ( $is_bulk_delete && isset($_GET['_wpnonce']) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'bulk-ime_scheduled_import') ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to perform this action.', 'import-meetup-events' ) );
			}
			$tab = isset($_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'scheduled';
			$referer     = ( isset( $_REQUEST['_wp_http_referer'] ) && is_string( $_REQUEST['_wp_http_referer'] ) ) ? esc_url_raw( wp_unslash( $_REQUEST['_wp_http_referer'] ) ) : '';
			$wp_redirect = ! empty( $referer ) ? get_site_url() . $referer : admin_url( 'admin.php?page=meetup_import&tab=' . $tab );
			$delete_ids  = isset( $_REQUEST['xt_scheduled_import'] ) ? array_map( 'absint', (array) wp_unslash( $_REQUEST['xt_scheduled_import'] ) ) : array();

			if ( ! empty( $delete_ids ) && class_exists( 'ActionScheduler' ) ) {
				$store = ActionScheduler::store();

				foreach ( $delete_ids as $delete_id ) {
					if ( $delete_id <= 0 || get_post_type( $delete_id ) !== 'ime_scheduled_import' ) {
						continue;
					}

					$ime_events->common->ime_delete_main_schedule_action( $delete_id );
					$ime_events->common->ime_delete_batch_import_actions( $delete_id );
					wp_delete_post( $delete_id, true );
				}
			}
			$query_args = array( 'ime_msg' => 'import_dels', 'tab' => $tab );
			wp_safe_redirect(  add_query_arg( $query_args, $wp_redirect ) );
			exit;
		}

		if ( $is_bulk_delete && isset($_GET['_wpnonce']) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'bulk-ime_import_histories') ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to perform this action.', 'import-meetup-events' ) );
			}
			$tab = isset($_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'history';
			$referer     = ( isset( $_REQUEST['_wp_http_referer'] ) && is_string( $_REQUEST['_wp_http_referer'] ) ) ? esc_url_raw( wp_unslash( $_REQUEST['_wp_http_referer'] ) ) : '';
			$wp_redirect = ! empty( $referer ) ? get_site_url() . $referer : admin_url( 'admin.php?page=meetup_import&tab=' . $tab );
			$delete_ids  = isset( $_REQUEST['import_history'] ) ? array_map( 'absint', (array) wp_unslash( $_REQUEST['import_history'] ) ) : array();
			if( !empty( $delete_ids ) ){
				foreach ($delete_ids as $delete_id ) {
					if ( $delete_id > 0 && 'ime_import_history' === get_post_type( $delete_id ) ) {
						wp_delete_post( $delete_id, true );
					}
				}
			}
			$query_args = array( 'ime_msg' => 'history_dels', 'tab' => $tab );
			wp_safe_redirect(  add_query_arg( $query_args, $wp_redirect ) );
			exit;
		}

		// Delete All History Data 
		if ( isset( $_GET['ime_action'] ) && $_GET['ime_action'] == 'ime_all_history_delete' && isset( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'ime_delete_all_history_nonce' ) ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to perform this action.', 'import-meetup-events' ) );
			}
			$page        = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'meetup_import';
			$tab         = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'history';
			$wp_redirect = admin_url( 'admin.php?page=' . $page );

			$delete_ids  = get_posts( array( 'numberposts' => -1,'fields' => 'ids', 'post_type' => 'ime_import_history' ) );

			if ( ! empty( $delete_ids ) ) {
				foreach ( $delete_ids as $delete_id ) {
					wp_delete_post( $delete_id, true );
				}
			}		
			$query_args = array(
				'ime_msg' => 'history_dels',
				'tab'     => $tab,
			);			
			wp_safe_redirect( add_query_arg( $query_args, $wp_redirect ) );
			exit;
		}

	}

	/**
	 * Handle meetup import form submit.
	 *
	 * @since    1.0.0
	 */
	public function handle_meetup_import_form_submit( $event_data ){
		global $ime_errors, $ime_success_msg, $ime_events;

		$event_data['import_origin'] = 'meetup';
		$event_data['import_by']     = isset( $_POST['meetup_import_by'] ) ? sanitize_text_field( wp_unslash( $_POST['meetup_import_by'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$raw_event_ids               = ( isset( $_POST['ime_event_ids'] ) && is_string( $_POST['ime_event_ids'] ) ) ? sanitize_textarea_field( wp_unslash( $_POST['ime_event_ids'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$event_data['ime_event_ids'] = ! empty( $raw_event_ids ) ? array_map( 'trim', array_map( 'sanitize_text_field', explode( "\n", preg_replace( "/^\n+|^[\t\s]*\n+/m", '', $raw_event_ids ) ) ) ) : array();
		$event_data['meetup_url']    = isset( $_POST['meetup_url'] ) ? esc_url_raw( wp_unslash( $_POST['meetup_url'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$event_data['import_past_events'] = isset( $_POST['import_past_events'] ) ? true : false; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( 'group_url' === $event_data['import_by'] && !empty( $event_data['meetup_url'] ) ) {
			if ( filter_var( $event_data['meetup_url'], FILTER_VALIDATE_URL) === false ) {
				$ime_errors[] = esc_html__( 'Please provide valid Meetup group URL.', 'import-meetup-events' );
				return;
			}
			$event_data['meetup_url'] = esc_url_raw( $event_data['meetup_url'] );
		}

		$import_events = $ime_events->meetup->import_events( $event_data );
		if( $import_events && !empty( $import_events ) ){
			$ime_events->common->display_import_success_message( $import_events, $event_data );
		}
	}
	
	/**
	 * Setup Success message.
	 *
	 * @since    1.0.0
	 */
	public function setup_success_messages(){
		global $ime_success_msg;
		if( isset( $_GET['ime_msg'] ) && $_GET['ime_msg'] != '' ){ // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			switch ( $_GET['ime_msg'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				case 'import_del':
					$ime_success_msg[] = esc_html__( 'Scheduled import deleted successfully.', 'import-meetup-events' );
					break;

				case 'import_dels':
					$ime_success_msg[] = esc_html__( 'Scheduled imports are deleted successfully.', 'import-meetup-events' );
					break;

				case 'import_success':
					$ime_success_msg[] = esc_html__( 'Scheduled import has been run successfully.', 'import-meetup-events' );
					break;

				case 'history_del':
					$ime_success_msg[] = esc_html__( 'Import history deleted successfully.', 'import-meetup-events' );
					break;

				case 'history_dels':
					$ime_success_msg[] = esc_html__( 'Import histories are deleted successfully.', 'import-meetup-events' );
					break;					
								
				default:
					$ime_success_msg[] = esc_html__( 'Scheduled imports are deleted successfully.', 'import-meetup-events' );
					break;
			}
		}
	}
}
