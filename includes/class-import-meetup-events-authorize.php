<?php
/**
 * class for Meetup User Authorization
 *
 * @link       http://xylusthemes.com/
 * @since      1.0.0
 *
 * @package    Import_Meetup_Events
 * @subpackage Import_Meetup_Events/includes
 */
// Exit if accessed directly
if ( ! defined( "ABSPATH" ) ) exit;

class Import_Meetup_Events_Authorize {

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {
		add_action( "admin_post_ime_authorize_action", array( $this, "ime_authorize_user" ) );
		add_action( "admin_post_ime_deauthorize_action", array( $this, "ime_deauthorize_user" ) );
		add_action( "admin_post_ime_authorize_callback", array( $this, "ime_authorize_user_callback" ) );
	}

	/*
	* Authorize Meetup user to get access token
	*/
    function ime_authorize_user() {
		if ( ! current_user_can( "manage_options" ) ) {
			wp_die( esc_html__( "You do not have sufficient permissions to perform this action.", "import-meetup-events" ) );
		}

		if ( isset( $_POST["ime_authorize_nonce"] ) && ! empty( $_POST ) && wp_verify_nonce( esc_attr( sanitize_text_field( wp_unslash( $_POST["ime_authorize_nonce"] ) ) ), "ime_authorize_action" ) ) {
			$meetup_options = get_option( IME_OPTIONS );
			$meetup_oauth_key = isset( $meetup_options["meetup_oauth_key"] ) ? $meetup_options["meetup_oauth_key"] : "";
			$meetup_oauth_secret = isset( $meetup_options["meetup_oauth_secret"] ) ? $meetup_options["meetup_oauth_secret"] : "";
			$redirect_url = admin_url( "admin-post.php?action=ime_authorize_callback" );
			$param_url = urlencode($redirect_url);
			if( $meetup_oauth_key != "" && $meetup_oauth_secret != "" ){
				$ime_oauth_state = wp_generate_password( 32, false );
				set_transient( "ime_oauth_state_" . get_current_user_id(), $ime_oauth_state, 15 * MINUTE_IN_SECONDS );

				$dialog_url = "https://secure.meetup.com/oauth2/authorize?client_id="
				        . rawurlencode( $meetup_oauth_key ) . "&response_type=code&redirect_uri=" . $param_url . "&state=" . rawurlencode( $ime_oauth_state );
				wp_redirect( $dialog_url );
				exit();
			}else{
				wp_die( esc_html__( "Please insert Meetup Oauth Key and Secret.", "import-meetup-events" ) );
			}
        } else {
            wp_die( esc_html__( "You do not have permission to perform this action.", "import-meetup-events" ) );
        }
    }

    /*
	* Remove Meetup user connection
	*/
    function ime_deauthorize_user() {
		if ( ! isset( $_GET["_wpnonce"] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET["_wpnonce"] ) ), "ime_deauthorize_nonce" ) ) {
			wp_die( esc_html__( "Sorry, you are not allowed to access this page.", "import-meetup-events" ) );
		}
		if ( ! current_user_can( "manage_options" ) ) {
			wp_die( esc_html__( "You do not have sufficient permissions to perform this action.", "import-meetup-events" ) );
		}

    	delete_option("ime_authorized_user");
    	delete_option("ime_user_token_options");
		delete_transient("ime_meetup_auth_token");
		$redirect_url = admin_url("admin.php?page=meetup_import&tab=settings");
	    wp_safe_redirect( $redirect_url );
	    exit();
    }

    /*
	* Authorize meetup user on callback to get access token
	*/
    function ime_authorize_user_callback() {
		global $ime_success_msg;

		if ( ! current_user_can( "manage_options" ) ) {
			wp_die( esc_html__( "You do not have sufficient permissions to perform this action.", "import-meetup-events" ) );
		}

		$user_id        = get_current_user_id();
		$stored_state   = get_transient( "ime_oauth_state_" . $user_id );
		$returned_state = isset( $_GET["state"] ) ? sanitize_text_field( wp_unslash( $_GET["state"] ) ) : "";

		if ( empty( $stored_state ) || empty( $returned_state ) || ! hash_equals( $stored_state, $returned_state ) ) {
			wp_die( esc_html__( "Invalid or expired authorization state.", "import-meetup-events" ) );
		}
		delete_transient( "ime_oauth_state_" . $user_id );

		if ( isset( $_GET["code"] ) && !empty( $_GET["code"] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended

				$code = sanitize_text_field( wp_unslash( $_GET["code"] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$meetup_options = get_option( IME_OPTIONS );
				$meetup_oauth_key = isset( $meetup_options["meetup_oauth_key"] ) ? $meetup_options["meetup_oauth_key"] : "";
				$meetup_oauth_secret = isset( $meetup_options["meetup_oauth_secret"] ) ? $meetup_options["meetup_oauth_secret"] : "";
				$redirect_url = admin_url("admin-post.php?action=ime_authorize_callback");
				$param_url = urlencode($redirect_url);
				
				if( $meetup_oauth_key != "" && $meetup_oauth_secret != "" ){

					$token_url = "https://secure.meetup.com/oauth2/access";
					$args = array(
						"method"  => "POST",
						"headers" => array( "content-type" => "application/x-www-form-urlencoded" ),
						"body"    => array(
							"client_id"     => $meetup_oauth_key,
							"client_secret" => $meetup_oauth_secret,
							"grant_type"    => "authorization_code",
							"redirect_uri"  => $redirect_url,
							"code"          => $code,
						),
					);
					$access_token = "";
					$ime_user_token_options = $ime_authorized_user = array();
					$response = wp_remote_post( $token_url, $args );
					if ( is_wp_error( $response ) ) {
						$redirect_url = admin_url( "admin.php?page=meetup_import&tab=settings&m_authorize=0" );
						wp_safe_redirect( $redirect_url );
						exit();
					}
					$body = wp_remote_retrieve_body( $response );
					$body_response = json_decode( $body );
					if ( $body != "" && isset( $body_response->access_token ) ) {
						delete_transient( "ime_meetup_auth_token" );
						$access_token = $body_response->access_token;
						update_option( "ime_user_token_options", (array) $body_response, false );

						$api       = new Import_Meetup_Events_API( $access_token );
						$auth_user = $api->getAuthUser();
						if ( empty( $auth_user ) || ! is_array( $auth_user ) || empty( $auth_user["data"]["self"] ) || ! is_array( $auth_user["data"]["self"] ) ) {
							$redirect_url = admin_url( "admin.php?page=meetup_import&tab=settings&m_authorize=0" );
							wp_safe_redirect( $redirect_url );
							exit();
						}
						$user_data = $auth_user["data"]["self"];

						$profile  = array(
							"ID"    => isset( $user_data["id"] ) ? sanitize_text_field( $user_data["id"] ) : "",
							"name"  => isset( $user_data["name"] ) ? sanitize_text_field( $user_data["name"] ) : "",
							"email" => isset( $user_data["email"] ) ? sanitize_email( $user_data["email"] ) : "",
						);
						update_option( "ime_authorized_user", $profile, false );

						$redirect_url = admin_url("admin.php?page=meetup_import&tab=settings&m_authorize=1");
					    wp_safe_redirect($redirect_url);
					    exit();
					}else{
						$redirect_url = admin_url("admin.php?page=meetup_import&tab=settings&m_authorize=0");
					    wp_safe_redirect($redirect_url);
					    exit();
					}
				} else {
					$redirect_url = admin_url("admin.php?page=meetup_import&tab=settings&m_authorize=2");
					wp_safe_redirect($redirect_url);
					exit();
				}

            } else {
				wp_die( esc_html__("You do not have access to doing this operation.", "import-meetup-events" ) );
            }
    }
}