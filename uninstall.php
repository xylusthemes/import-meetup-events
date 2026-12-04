<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @link       http://xylusthemes.com
 * @since      1.0.0
 *
 * @package    Import_Meetup_Events
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$ime_options     = (array) get_option( 'xtmi_meetup_options', array() );
$delete_settings = isset( $ime_options['delete_settings_on_uninstall'] ) && 'yes' === $ime_options['delete_settings_on_uninstall'];
$delete_events   = isset( $ime_options['delete_events_on_uninstall'] ) && 'yes' === $ime_options['delete_events_on_uninstall'];

if ( $delete_events ) {
	// Delete only this plugin's own event post type (never third-party calendar CPTs).
	$meetup_event_ids = get_posts(
		array(
			'post_type'   => 'meetup_events',
			'post_status' => 'any',
			'fields'      => 'ids',
			'numberposts' => -1,
		)
	);
	if ( ! empty( $meetup_event_ids ) ) {
		foreach ( $meetup_event_ids as $event_id ) {
			if ( ! empty( $event_id ) ) {
				wp_delete_post( $event_id, true );
			}
		}
	}
}

if ( $delete_settings ) {
	// Remove options and transients.
	delete_option( 'xtmi_meetup_options' );
	delete_option( 'ime_user_token_options' );
	delete_option( 'ime_authorized_user' );
	delete_option( 'ime_google_maps_api_key' );
	delete_option( 'ime_plugin_activated' );
	delete_transient( 'ime_meetup_auth_token' );

	if ( function_exists( 'as_unschedule_all_actions' ) ) {
		as_unschedule_all_actions( '', array(), 'ime-import' );
	}

	// Remove scheduled imports.
	$scheduled_imports = get_posts(
		array(
			'post_type'   => 'ime_scheduled_import',
			'post_status' => 'any',
			'fields'      => 'ids',
			'numberposts' => -1,
		)
	);
	if ( ! empty( $scheduled_imports ) ) {
		foreach ( $scheduled_imports as $import_id ) {
			if ( ! empty( $import_id ) ) {
				wp_delete_post( $import_id, true );
			}
		}
	}

	// Remove import history.
	$ime_import_histories = get_posts(
		array(
			'post_type'   => 'ime_import_history',
			'post_status' => 'any',
			'fields'      => 'ids',
			'numberposts' => -1,
		)
	);
	if ( ! empty( $ime_import_histories ) ) {
		foreach ( $ime_import_histories as $history_id ) {
			if ( ! empty( $history_id ) ) {
				wp_delete_post( $history_id, true );
			}
		}
	}
}
