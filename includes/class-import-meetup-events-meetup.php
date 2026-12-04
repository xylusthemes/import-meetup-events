<?php
/**
 * Class for meetup Imports.
 *
 * @link       http://xylusthemes.com/
 * @since      1.0.0
 *
 * @package    Import_Meetup_Events
 * @subpackage Import_Meetup_Events/includes
 */
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) exit;

class Import_Meetup_Events_Meetup {

	public $api_key;
	public $access_token;

	public $is_public_api;
	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {
		global $ime_events;
		
		$options = ime_get_import_options( 'meetup' );
		$this->api_key = isset( $options['meetup_api_key'] ) ? $options['meetup_api_key'] : '';
		$this->is_public_api = ( isset($options['using_public_api'] ) && $options['using_public_api'] === 'yes' );
		if( empty( $this->api_key) && !$this->is_public_api ){
			$auth_token = $this->get_user_auth_token();
			$this->access_token = $auth_token;
		}
	}

	/**
	 * import Eventbrite events by oraganiser or by user.
	 *
	 * @since    1.0.0
	 * @param array $eventdata  import event data.
	 * @return /boolean
	 */
	public function import_events( $event_data = array() ){

		global $ime_errors;
		$imported_events = array();
		$import_by       = isset( $event_data['import_by'] ) ? $event_data['import_by'] : '';
		$event_ids       = isset( $event_data['ime_event_ids'] ) ? $event_data['ime_event_ids'] : array();
		$meetup_url      = isset( $event_data['meetup_url'] ) ? $event_data['meetup_url'] : '';
		if( !$this->is_public_api ){
			$api             = new Import_Meetup_Events_API();
			if( empty($this->api_key) && empty($this->access_token) ){
				$ime_errors[] = __( 'Please insert "Meetup API key" Or OAuth key and secret in settings.', 'import-meetup-events');
				return;
			}
		}else{
			$api             = new Import_Meetup_Events_Public_API();
		}

		if( 'group_url' === $import_by ){

			$meetup_group_id = $this->fetch_group_slug_from_url( $meetup_url );
			if( $meetup_group_id == '' ){ return; }
							
				$itemsnum       = 50;
				$endcursor      = null;
				$have_next_page = true;
				$stopLoop       = false;
				$page_count     = 0;
				$max_pages      = max( 1, absint( apply_filters( 'ime_max_upcoming_pages', 40 ) ) );
				while ( true === $have_next_page && ! $stopLoop ) {
					if ( $page_count >= $max_pages ) {
						break;
					}
					$meetup_event_data = $api->getGroupEvents( $meetup_group_id, $itemsnum, $endcursor );
					if ( empty( $meetup_event_data ) || ! isset( $meetup_event_data['data']['groupByUrlname']['events'] ) || ! is_array( $meetup_event_data['data']['groupByUrlname']['events'] ) ) {
						break;
					}
					$get_upcoming_events = $meetup_event_data['data']['groupByUrlname']['events'];
					$meetup_events       = ( isset( $get_upcoming_events['edges'] ) && is_array( $get_upcoming_events['edges'] ) ) ? $get_upcoming_events['edges'] : array();

					if( !empty( $meetup_events ) ){
						foreach ($meetup_events as $meetup_event ) {

							if( isset( $meetup_event['node']['series'] ) && !empty( $meetup_event['node']['series'] ) ){
								$end =  $meetup_event['node']['endTime'];
								$unixTimestamp = strtotime( $end );
								$nextfiveyear   =  strtotime('+2 years', time() );
								if( $unixTimestamp > $nextfiveyear ){
									$stopLoop = true;
									break 2;
								}
							}
							$imported_events[] = $this->save_meetup_event( $meetup_event['node'], $event_data );
						}	
					}
					$endcursor      = isset( $get_upcoming_events['pageInfo']['endCursor'] ) ? $get_upcoming_events['pageInfo']['endCursor'] : null;
					$have_next_page = ! empty( $get_upcoming_events['pageInfo']['hasNextPage'] );
					$page_count++;
				}
				if ( !empty( $event_data['import_past_events'] ) ) {
					$endcursor      = null;
					$have_next_page = true;
					$stopLoop       = false;
					$pageCount      = 0;

					$meetup_options = get_option( IME_OPTIONS );
					$past_events_limit = isset( $meetup_options['import_past_events_limit'] ) ? (int)$meetup_options['import_past_events_limit'] : 500;
					$max_pages = max( 1, (int)( $past_events_limit / 50 ) );

					while ( true === $have_next_page && ! $stopLoop ) {
						// Limit past events to prevent extreme timeouts on huge groups
						if ( $pageCount >= $max_pages ) {
							break;
						}
						
						$meetup_past_event_data = $api->getGroupPastEvents( $meetup_group_id, $itemsnum, $endcursor );
						
						if ( isset( $meetup_past_event_data['data']['groupByUrlname']['pastEvents'] ) ) {
							$get_past_events = $meetup_past_event_data['data']['groupByUrlname']['pastEvents'];
							$meetup_events   = $get_past_events['edges'];

							if ( ! empty( $meetup_events ) ) {
								foreach ( $meetup_events as $meetup_event ) {
									$imported_events[] = $this->save_meetup_event( $meetup_event['node'], $event_data );
								}
							}
							
							$endcursor      = $get_past_events['pageInfo']['endCursor'];
							$have_next_page = $get_past_events['pageInfo']['hasNextPage'];
						} else {
							$have_next_page = false;
						}
						$pageCount++;
					}
				}

			// Meetup group reviews sync (12h transient controlled, Pro feature).
			if ( ! empty( $ime_events->reviews ) && method_exists( $ime_events->reviews, 'sync_group_reviews' ) ) {
				$ime_events->reviews->sync_group_reviews( $meetup_group_id );
			}

			return $imported_events;

		}elseif( $import_by === 'event_id' ) {
			if( !empty( $event_ids ) ){
				foreach ( $event_ids as $event_id ) {
					if ( ! empty( $event_id ) ) {
						$meetup_event_data = $api->getEvent( $event_id );
						$meetup_event      = isset( $meetup_event_data['data']['event'] ) ? $meetup_event_data['data']['event'] : null;				
						if( !empty( $meetup_event ) ){
							$imported_events[] = $this->save_meetup_event( $meetup_event, $event_data );	
							if ( ! empty( $meetup_event['group']['urlname'] ) && ! empty( $ime_events->reviews ) && method_exists( $ime_events->reviews, 'sync_group_reviews' ) ) {
								$ime_events->reviews->sync_group_reviews( $meetup_event['group']['urlname'] );
							}
						}else{
							$ime_errors[] = __( 'Please insert valid Meetup Event ID.', 'import-meetup-events');
							return;
						}
					}
				}
			}
			return $imported_events;
		}

	}

	
	/**
	 * Save (Create or update) Meetup imported to The Event Calendar Events from a Meetup.com event.
	 *
	 * @since  1.0.0
	 * @param array  $meetup_event Event array get from Meetup.com.
	 * @param string $event_data events import data
	 * @return void
	 */
	public function save_meetup_event( $meetup_event = array(), $event_args = array() ) {
		global $ime_events;
		if ( ! empty( $meetup_event ) && is_array( $meetup_event ) && array_key_exists( 'id', $meetup_event ) ) {
			$centralize_array = $this->generate_centralize_array( $meetup_event );
			return $ime_events->common->import_events_into( $centralize_array, $event_args );
		}
	}

	/**
	 * Format events arguments as per TEC
	 *
	 * @since    1.0.0
	 * @param array $eventbrite_event Eventbrite event.
	 * @return array
	 */
	public function generate_centralize_array( $meetup_event ) {

		if( ! isset( $meetup_event['id'] ) ){
			return false;
		}

		$parsedown         = new IMEParsedown();
		$parsedown->setSafeMode( true );
		$start             = isset( $meetup_event['dateTime'] ) ? $meetup_event['dateTime'] : ''; 
		$end               = isset( $meetup_event['endTime'] ) ? $meetup_event['endTime'] : '';
		$timezone          = $this->ime_get_timezone_from_datetime( $start );
		$start_time        = strtotime( $this->convert_datetime_to_timezone_wise_datetime( $start, $timezone ) );
		$end_time          = strtotime( $this->convert_datetime_to_timezone_wise_datetime( $end, $timezone ) );
		$event_name        = isset( $meetup_event['title']) ? sanitize_text_field( $meetup_event['title'] ) : '';
		$event_url         = isset( $meetup_event['eventUrl'] ) ? esc_url_raw( $meetup_event['eventUrl'] ) : '';
		$image_url         = isset( $meetup_event['featuredEventPhoto']['highResUrl'] ) ? esc_url_raw( $meetup_event['featuredEventPhoto']['highResUrl'] ) : '';
		$event_description = isset( $meetup_event['description'] ) ? $parsedown->text($meetup_event['description']) : '';
		$status            = isset( $meetup_event['status'] ) ? sanitize_text_field( $meetup_event['status'] ) : '';
		$isOnline          = isset( $meetup_event['eventType'] ) ? sanitize_text_field( $meetup_event['eventType'] ) : '';
		$event_id          = isset( $meetup_event['id'] ) ? sanitize_text_field( str_replace( '!chp', '', $meetup_event['id']  ) ) : '';
		$is_series         = !empty( $meetup_event['series'] ) ? $meetup_event['series'] : '';
		$is_series         = !empty( $is_series ) ? true : false;
		$alternative_iurl  = isset( $meetup_event['group']['keyGroupPhoto']['standardUrl'] ) ? esc_url_raw( $meetup_event['group']['keyGroupPhoto']['standardUrl'] ) : '';

		if( empty( $image_url ) ){
			$image_url = $alternative_iurl;
		}

		$guest_limit = '';
		if ( isset( $meetup_event['guestLimit'] ) ) {
			$guest_limit = $meetup_event['guestLimit'];
		} elseif ( isset( $meetup_event['numberOfAllowedGuests'] ) ) {
			$guest_limit = $meetup_event['numberOfAllowedGuests'];
		}
		if ( isset( $meetup_event['guestsAllowed'] ) && false === $meetup_event['guestsAllowed'] ) {
			$guest_limit = 0;
		}

		$topics = array();
		if ( isset( $meetup_event['topics']['edges'] ) && is_array( $meetup_event['topics']['edges'] ) ) {
			foreach ( $meetup_event['topics']['edges'] as $topic_edge ) {
				if ( ! empty( $topic_edge['node']['name'] ) ) {
					$topics[] = sanitize_text_field( $topic_edge['node']['name'] );
				}
			}
		}

		$category = '';
		if ( ! empty( $meetup_event['group']['topicCategory']['name'] ) ) {
			$category = sanitize_text_field( $meetup_event['group']['topicCategory']['name'] );
		}

		$xt_event = array(
			'origin'          => 'meetup',
			'ID'              => $event_id,
			'name'            => $event_name,
			'description'     => $event_description,
			'starttime_local' => $start_time,
			'endtime_local'   => $end_time,
			'startime_utc'    => $start_time,
			'endtime_utc'     => $end_time,
			'timezone'        => $timezone,
			'timezone_name'   => $timezone,
			'utc_offset_hours'=> $this->get_utc_offset( $timezone),
			'utc_offset'      => $this->get_utc_offset( $timezone),
			'is_all_day'      => '',
			'url'             => $event_url,
			'image_url'       => $image_url,
			'shortDescription'=> '',
			'status'          => $status,
			'isOnline'        => $isOnline,
			'is_series'       => $is_series,
			'maxTickets'      => isset( $meetup_event['maxTickets'] ) ? $meetup_event['maxTickets'] : '',
			'guestLimit'      => $guest_limit,
			'category'        => $category,
			'topics'          => $topics,
		);

		if ( array_key_exists( 'group', $meetup_event ) ) {
			$xt_event['organizer'] = $this->get_organizer( $meetup_event );
		}

		if ( array_key_exists( 'venues', $meetup_event ) ) {
			$xt_event['location'] = $this->get_location( $meetup_event );
		}
		return $xt_event;
	}

	/**
	 * Get organizer args for event.
	 *
	 * @since    1.0.0
	 * @param array $meetup_event Meetup event.
	 * @return array
	 */
	public function get_organizer( $meetup_event ) {
		if ( ! array_key_exists( 'group', $meetup_event ) ) {
			return null;
		}
		$organizer       = $meetup_event['group'];
		$urlname         = isset( $organizer['urlname'] ) ? sanitize_title( $organizer['urlname'] ) : '';
		$event_organizer = array(
			'ID'          => isset( $organizer['id'] ) ? sanitize_text_field( $organizer['id'] ) : '',
			'name'        => isset( $organizer['name'] ) ? sanitize_text_field( $organizer['name'] ) : '',
			'description' => isset( $organizer['description'] ) ? wp_kses_post( $organizer['description'] ) : '',
			'email'       => isset( $organizer['emailAnnounceAddress'] ) ? sanitize_email( $organizer['emailAnnounceAddress'] ) : '',
			'phone'       => '',
			'url'         => ! empty( $urlname ) ? esc_url_raw( 'https://www.meetup.com/' . $urlname . '/' ) : '',
			'image_url'   => isset( $organizer['keyGroupPhoto']['standardUrl'] ) ? esc_url_raw( $organizer['keyGroupPhoto']['standardUrl'] ) : '',
		);
		return $event_organizer;
	}

	/**
	 * Get location args for event
	 *
	 * @since    1.0.0
	 * @param array $meetup_event meetup event.
	 * @return array
	 */
	public function get_location( $meetup_event ) {
		if ( ! array_key_exists( 'venues', $meetup_event ) ) {
			return null;
		}

		$venue          = isset( $meetup_event['venues'][0] ) ? $meetup_event['venues'][0] : array();
		$event_location = array(
			'ID'           => isset( $venue['id'] ) ? sanitize_text_field( $venue['id'] ) : '',
			'name'         => isset( $venue['name'] ) ? sanitize_text_field( $venue['name'] ) : '',
			'full_address' => isset( $venue['address'] ) ? sanitize_text_field( $venue['address'] ) : '',
			'city'         => isset( $venue['city'] ) ? sanitize_text_field( $venue['city'] ) : '',
			'state'        => isset( $venue['state'] ) ? sanitize_text_field( $venue['state'] ) : '',
			'country'      => isset( $venue['country'] ) ? sanitize_text_field( strtoupper( $venue['country'] ) ) : '',
			'lat'          => ( isset( $venue['lat'] ) && is_numeric( $venue['lat'] ) ) ? (float) $venue['lat'] : '',
			'long'         => ( isset( $venue['lon'] ) && is_numeric( $venue['lon'] ) ) ? (float) $venue['lon'] : '',
			'zip'          => isset( $venue['postalCode'] ) ? sanitize_text_field( $venue['postalCode'] ) : '',
		);
		return $event_location;
	}
	
	/**
	 * Get organizer Name based on Organiser ID.
	 *
	 * @since    1.0.0
	 * @param array $meetup_url Meetup event.
	 * @return array
	 */
	public function get_meetup_group_name_by_url( $meetup_url ) {
		
		if( !$meetup_url || $meetup_url == '' ){
			return;
		}
		
		if( !$this->is_public_api ){
			if( empty($this->api_key) && empty($this->access_token) ){
				$ime_errors[] = __( 'Please insert "Meetup API key" Or OAuth key and secret in settings.', 'import-meetup-events');
				return;
			}
		}

		$url_group_slug = $this->fetch_group_slug_from_url( $meetup_url );
		if( $url_group_slug == '' ){ return; }
		
		if( !$this->is_public_api ){
			$api               = new Import_Meetup_Events_API();
		}else{
			$api               = new Import_Meetup_Events_Public_API();
		}
		$meetup_group_data = $api->getGroupName( $url_group_slug );
		$get_group         = isset( $meetup_group_data['data']['groupByUrlname'] ) ? $meetup_group_data['data']['groupByUrlname'] : null;
					
		if ( is_array( $get_group ) && ! isset( $get_group['errors'] ) ) {
			if ( ! empty( $get_group ) && array_key_exists( 'id', $get_group ) ) {
				$group_name = isset( $get_group['name'] ) ? $get_group['name'] : '';
				return $group_name;
			}
		}
		return '';
	}

	/**
	 * Fetch group slug from group url.
	 *
	 * @since    1.0.0
	 * @param string $url Meetup group url.
	 * @return string
	 */
	public function fetch_group_slug_from_url( $url = '' ) {
		$url = str_replace( 'https://www.meetup.com/', '', $url );
		$url = str_replace( 'http://www.meetup.com/', '', $url );

		// Remove last slash and make grab slug upto slash.
		$slash_position = strpos( $url, '/' );
		if ( false !== $slash_position ) {
			$url = substr( $url, 0, $slash_position );
		}
		return $url;
	}

	/*
	* Refresh Meetup user access token
	*/
    function ime_refresh_user_token() {
    	$ime_user_token_options = (array) get_option( 'ime_user_token_options', array() );
    	$meetup_options = get_option( IME_OPTIONS );
		$meetup_oauth_key = isset( $meetup_options['meetup_oauth_key'] ) ? $meetup_options['meetup_oauth_key'] : '';
		$meetup_oauth_secret = isset( $meetup_options['meetup_oauth_secret'] ) ? $meetup_options['meetup_oauth_secret'] : '';
		$refresh_token = isset( $ime_user_token_options['refresh_token'] ) ? $ime_user_token_options['refresh_token'] : '';

		if( $meetup_oauth_key != '' && $meetup_oauth_secret != '' && $refresh_token != '' ){
			$token_url = 'https://secure.meetup.com/oauth2/access';
			$args = array(
				'method'  => 'POST',
				'headers' => array( 'content-type' => 'application/x-www-form-urlencoded' ),
				'body'    => array(
					'client_id'     => $meetup_oauth_key,
					'client_secret' => $meetup_oauth_secret,
					'grant_type'    => 'refresh_token',
					'refresh_token' => $refresh_token,
				),
			);
			$access_token = "";
			$ime_user_token_options = array();
			$response = wp_remote_post( $token_url, $args );
			if ( is_wp_error( $response ) ) {
				return false;
			}
			$body = wp_remote_retrieve_body( $response );
			$body_response = json_decode( $body );
			if ($body != '' && isset( $body_response->access_token ) ) {
				$access_token = $body_response->access_token;
				delete_transient('ime_meetup_auth_token');
			    update_option( 'ime_user_token_options', (array) $body_response, false );
			    return $access_token;
			}else{
				return false;
			}
		} else {
			return false;
		}
		return false;
    }

	/**
	 * Get User Auth Token
	 *
	 * @return string
	 */
	public function get_user_auth_token(){
		$ime_transient_key = 'ime_meetup_auth_token';
		$auth_token = get_transient( $ime_transient_key );
		if ( false === $auth_token ) {
			$ime_user_token_options = (array) get_option( 'ime_user_token_options', array() );
			if( !empty( $ime_user_token_options['refresh_token'] ) ){
				$auth_token = $this->ime_refresh_user_token();
				if($auth_token){
					// Set transient.
					set_transient( $ime_transient_key, $auth_token, 1800 );
				}
			}
		}
		return $auth_token;
	}

	/**
	 * Convert datetime to desired timezone.
	 *
	 * @param string $date_string     Date string to possibly convert
	 * @param string $timezone timezone to be conterted
	 *
	 * @return string
	 */
    public function convert_datetime_to_timezone_wise_datetime( $datetime, $timezone = false ) {
		try {
			$e_datetime = ( new DateTime( $datetime ) )->format('Y-m-d H:i:s');
			return $e_datetime;
		}
		catch ( Exception $e ) {
			return $datetime;
		}
	}

	/**
	 * Get UTC offset for given timezone.
	 */
	public function get_utc_offset( $timezone = '') {
		$tz = new DateTimeZone($timezone);
		$utc_tz = new DateTimeZone('UTC');
		$now = new DateTime("now", $tz);
		$utc_now = new DateTime("now", $utc_tz);
		$offset = ( ( $tz->getOffset($now) - $utc_tz->getOffset($utc_now) ) / 3600 );
		return $offset;
	}

	/**
	 * Get timezone from datetime string.
	 *
	 * @param string $dateTimeString Date time string.
	 *
	 * @return string|bool
	 */
	public function ime_get_timezone_from_datetime( $dateTimeString ) {
		if ( empty( $dateTimeString ) ) {
			return 'Etc/UTC';
		}
	
		try {
			$date          = new DateTime( $dateTimeString );
			$timezone      = $date->getTimezone();	
			$offsetSeconds = $timezone->getOffset( $date );

			// Try to find timezone name from offset
			$timezoneName  = timezone_name_from_abbr( "", $offsetSeconds, 0 );
	
			// If not found, use fallback
			if ( $timezoneName === false || $timezoneName === '' ) {
				$timezoneName = $timezone->getName();
			}
	
			return $timezoneName;
	
		} catch ( Exception $e ) {
			return 'Etc/UTC';
		}
	}
}
