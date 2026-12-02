<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }


class StartBookingComAPI {

public $connection = null;
public $runtime_cache = array();
public $scope = null;
public $token = null;
public $token_name = null;
public $args = array();

	function __construct() {
		$this->connection = get_option( 'cbsb_connection', false );
		$this->runtime_cache = array();
	}

	public function defaultArgs() {
		global $wp_version;
		if ( $this->scope === 'wp-admin' ) {
			$this->token = isset( $this->connection['wp-admin'] ) ? $this->connection['wp-admin'] : null;
			$this->token_name = isset( $this->connection['wp-admin'] ) ? 'wp-admin' : null;
		} else {
			$this->token = isset( $this->connection['booking-flow'] ) ? $this->connection['booking-flow'] : null;
			$this->token_name = isset( $this->connection['booking-flow'] ) ? 'booking-flow' : null;
		}

		$this->args = array(
			'user-agent'  => 'WP:BK:API/' . $wp_version . ':' . CBSB_VERSION . ':StartBookingComAPI; ' . home_url(),
			'blocking'    => true,
			'headers'     => array(
				'Accept'              => 'application/json',
				'Authorization'       => 'Bearer ' . $this->token,
				'Content-Type'        => 'application/json',
				'X-Requested-With'    => 'XMLHttpRequest',
				'X-WP-Version'        => $wp_version,
				'X-WP-Plugin-Version' => CBSB_VERSION,
				'X-Token-Scope'       => $this->token_name
			),
			'timeout' => 30,
		);
	}

	public function proxy( $request ) {
		$offered_token = $request->get_header( 'x-startbooking-token' );

		$token_status = cbsb_check_admin_token( $offered_token );
		if ( 'invalid' !== $token_status ) {
			$this->scope = 'wp-admin';
		} else {
			$token_status = cbsb_check_token( $offered_token );
			if ( 'invalid' !== $token_status ) {
				$this->scope = 'booking-flow';
			}
		}

		if ( 'invalid' !== $token_status ) {
			$this->defaultArgs();
			$method = $request->get_method();

			$route = str_replace( ['/startbooking/v1/', '/startbooking/v2/'] , '', $request->get_route() );
			if ( strpos( $route, 'customer-auth/' ) === 0 ) {
				return $this->customer_auth_proxy( $request, substr( $route, strlen( 'customer-auth/' ) ) );
			}
			$receipt = $request->get_header( 'x-customer-form-receipt' );
			if ( is_string( $receipt ) && strlen( $receipt ) <= 65536 && $receipt !== '' ) {
				$this->args['headers']['X-Customer-Form-Receipt'] = $receipt;
			}

			if ( 'GET' == $method ) {
				$route = CBSB_API_URL . 'api/v1/' . $route;
				$route = add_query_arg( $request->get_params(), $route );
			} else {
				$route = CBSB_APP_URL . 'api/v1/' . $route;
				$this->args['body'] = json_encode( $request->get_params() );
			}

			$this->args['method']  = $method;
			$this->args['headers']['X-WP-Token-Status'] = $token_status;
			if ( $request->get_header( 'x-startbooking-timezone' ) ) {
				$this->args['headers']['X-Visitor-Timezone'] = $request->get_header( 'x-startbooking-timezone' );
			}
			do_action( 'cbsb_request', $request->get_route(), $request->get_params(), $this->args );
			do_action( 'cbsb_request_' . $request->get_route(), $request->get_params(), $this->args );
			$response = wp_remote_request( $route, $this->args );
			do_action( 'cbsb_response', $request->get_route(), $request->get_params(), $this->args, $response );
			do_action( 'cbsb_response_' . $request->get_route(), $request->get_params(), $this->args, $response );
			if ( is_wp_error( $response ) ) {
				wp_send_json( array( 'errors' => array( 'general' => array( 'Booking service is unavailable. Retry the same request.' ) ) ), 502 );
				return;
			}
			$status_code = wp_remote_retrieve_response_code( $response );
			wp_send_json( $this->upstream_body( json_decode( wp_remote_retrieve_body( $response ) ) ), $status_code );
		} else {
			wp_send_json( array( 'code' => 'startbooking_token_invalid' ), 403 );
		}
	}

	// This code is a promise of NO upstream dispatch. Never relay it from an
	// upstream response: replaying a dispatched write could duplicate effects.
	public function upstream_body( $body ) {
		if ( is_object( $body ) && isset( $body->code ) && $body->code === 'startbooking_token_invalid' ) {
			$body->code = 'startbooking_upstream_error';
		}
		return $body;
	}

	// A deliberately narrow customer-proof transport, not an arbitrary URL
	// proxy. Connection credentials authorize the booking API only; customer
	// credentials are forwarded separately and never replaced by that token.
	public function customer_auth_proxy( $request, $endpoint ) {
		$packages = $endpoint === 'packages' && $request->get_method() === 'GET';
		if ( ! $packages && ( $request->get_method() !== 'POST' || ! preg_match( '#^(custom_form|login|send_recovery_message|validate_recovery_code|password_reset/[A-Za-z0-9_-]+)$#D', $endpoint ) ) ) {
			wp_send_json( array( 'errors' => array( 'general' => array( 'Unsupported customer action.' ) ) ), 403 );
			return;
		}
		$this->scope = 'booking-flow';
		$this->defaultArgs();
		if ( ! is_string( $this->token ) || $this->token === '' ) {
			wp_send_json( array(), 403 );
			return;
		}
		// Derive the tenant from the installed connection, never a visitor
		// parameter or a stale WordPress account cache.
$account_args = $this->args;
$account_args['redirection'] = 0;
$account_response = wp_remote_request( CBSB_API_URL . 'api/v1/account/details', $account_args );
		$account = is_wp_error( $account_response ) ? null : json_decode( wp_remote_retrieve_body( $account_response ) );
		if ( ! $account || wp_remote_retrieve_response_code( $account_response ) !== 200 || empty( $account->url_string ) ) {
			wp_send_json( array( 'errors' => array( 'general' => array( 'Could not verify the booking account.' ) ) ), 502 );
			return;
		}
		$headers = array( 'Accept' => 'application/json', 'Content-Type' => 'application/json',
			'X-Requested-With' => 'XMLHttpRequest', 'X-Startbooking-Account' => $account->url_string );
		$customer_auth = $request->get_header( 'x-startbooking-customer-authorization' );
		if ( $customer_auth ) {
			if ( ! is_string( $customer_auth ) || strlen( $customer_auth ) > 8192 || ! preg_match( '/^Bearer [A-Za-z0-9._~-]+$/D', $customer_auth ) ) {
				wp_send_json( array(), 403 );
				return;
			}
			$headers['Authorization'] = $customer_auth;
		}
		if ( $packages ) {
			if ( ! $customer_auth ) {
				wp_send_json( array( 'errors' => array( 'general' => array( 'Sign in to view your packages.' ) ) ), 403 );
				return;
			}
			$args = array( 'method' => 'GET', 'headers' => $headers, 'timeout' => 30, 'blocking' => true, 'redirection' => 0 );
			$profile_response = wp_remote_request( CBSB_APP_URL . 'customers-api/v1/whoami', $args );
			$profile = is_wp_error( $profile_response ) ? null : json_decode( wp_remote_retrieve_body( $profile_response ) );
			if ( ! $profile || wp_remote_retrieve_response_code( $profile_response ) !== 200 ||
				empty( $profile->data->url_string ) || ! isset( $profile->message ) || $profile->message !== 'success' ) {
				wp_send_json( array( 'errors' => array( 'general' => array( 'Could not verify this customer for the connected account.' ) ) ), 403 );
				return;
			}
			$package_response = wp_remote_request( CBSB_APP_URL . 'customers-api/v1/packages', $args );
			$package_data = is_wp_error( $package_response ) ? null : json_decode( wp_remote_retrieve_body( $package_response ) );
			if ( ! $package_data || wp_remote_retrieve_response_code( $package_response ) !== 200 || ! isset( $package_data->data ) ) {
				wp_send_json( array( 'errors' => array( 'general' => array( 'Your packages could not load. Please retry.' ) ) ), 502 );
				return;
			}
			wp_send_json( array( 'customer' => $profile->data, 'data' => $package_data->data ), 200 );
			return;
		}
$path = '/customers-api/wordpress/v1/' . $endpoint;
$body = json_encode( $request->get_params() );
if ( $body === false ) {
wp_send_json( array( 'errors' => array( 'general' => array( 'Customer answers could not be encoded. Please retry.' ) ) ), 422 );
return;
}
// Public booking authorization identifies the account, not the customer or
// a trusted WordPress installation. No credential provisioning or reconnect.
$headers['X-Startbooking-Booking-Authorization'] = 'Bearer ' . $this->token;
$response = wp_remote_request( rtrim( CBSB_APP_URL, '/' ) . $path, array(
			'method' => 'POST', 'headers' => $headers, 'timeout' => 30, 'blocking' => true,
'body' => $body, 'redirection' => 0,
		) );
		if ( is_wp_error( $response ) ) {
			wp_send_json( array( 'errors' => array( 'general' => array( 'Customer verification is unavailable. Your answers have been retained.' ) ) ), 502 );
			return;
		}
$status = wp_remote_retrieve_response_code( $response );
if ( in_array( $status, array( 404, 405, 501 ), true ) ) {
wp_send_json( array( 'errors' => array( 'configuration' => array( 'WordPress customer verification requires a booking server update. Your answers are retained. Please retry after the update.' ) ) ), 503 );
return;
}
$decoded = json_decode( wp_remote_retrieve_body( $response ) );
if ( ! is_object( $decoded ) ) {
wp_send_json( array( 'errors' => array( 'general' => array( 'Customer verification returned an invalid response. Your answers are retained. Please retry.' ) ) ), 502 );
return;
}
wp_send_json( $this->upstream_body( $decoded ), $status );
	}

	public function check_permission_scope() {
		return true;
	}

	public function init() {
		$uri = explode( 'startbooking', $_SERVER['REQUEST_URI'] );
		if ( count( $uri ) > 1 ) {
			$route = $uri[1];

			if ( strpos( $_SERVER['REQUEST_URI'], 'index.php?rest_route' ) ) {
				$match = explode( '&', $route );
			} else {
				$match = explode( '?', $route );
			}

			register_rest_route(
				'startbooking',
				$match[0],
				array(
					'methods'  => WP_REST_Server::ALLMETHODS,
					'callback' => array( $this, 'proxy' ),
					'permission_callback' => array( $this, 'check_permission_scope' )
				) 
			);
		}
	}

	public function internal_proxy( $route, $params, $method, $duration ) {
		$this->scope = 'wp-admin';
		$this->defaultArgs();
		$key = md5( serialize( func_get_args() ) );
		if ( 'GET' == $method ) {
			if ( isset( $this->runtime_cache[ $key ] ) ) {
				return json_decode( $this->runtime_cache[ $key ] );
			}
			if ( $duration > 0 ) {
				$cache = get_transient( $key );
				if ( $cache ) {
					return json_decode( $cache );
				}
			}
		}
		$route = CBSB_API_URL . 'api/v1/' . $route;
		if ( 'GET' == $method ) {
			$route = add_query_arg( $params, $route );
		} else {
			$this->args['body'] = json_encode( $params );
		}
		global $wp_version;
		$this->args['user-agent'] = 'WP:BK:API/' . $wp_version . ':' . CBSB_VERSION . ':StartBookingComAPI; ' . home_url();

		$this->args['method'] = $method;

		$response = wp_remote_request( $route, $this->args );
		$response_body = wp_remote_retrieve_body( $response );
		if ( 'GET' == $method ) {
			$this->runtime_cache[ $key ] = $response_body;
			if ( $duration > 0 && ! is_wp_error( $response ) ) {
				set_transient( $key, $response_body, $duration );
			}
		}
		return json_decode( $response_body );
	}
}
add_action( 'rest_api_init', array( new StartBookingComAPI, 'init' ) );

function cbsb_api_request( $route, $params = array(), $method = 'GET', $duration = 30 ) {
	$sbc = new StartBookingComAPI;
	return $sbc->internal_proxy( $route, $params, $method, $duration );
}
