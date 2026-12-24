<?php
/**
 * REST API endpoints for reading cached PageSpeed data, managing settings, and triggering refreshes.
 *
 * @package Lightblock
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Registers the `lightblock/v1` REST API routes.
 */
class Lightblock_Rest_Controller {

	/**
	 * REST namespace.
	 */
	const REST_NAMESPACE = 'lightblock/v1';

	/**
	 * Hooks REST route registration.
	 */
	public static function register(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Registers `/data`, `/refresh`, and `/settings`.
	 */
	public static function register_routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/data',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_data' ),
				'permission_callback' => array( __CLASS__, 'can_read_data' ),
				'args'                => array(
					'source'  => array(
						'type'              => 'string',
						'enum'              => array( 'site', 'current' ),
						'default'           => 'site',
						'sanitize_callback' => 'sanitize_key',
					),
					'post_id' => array(
						'type'              => 'integer',
						'default'           => 0,
						'minimum'           => 0,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/refresh',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'refresh_data' ),
				'permission_callback' => array( __CLASS__, 'can_refresh_data' ),
				'args'                => array(
					'post_id'  => array(
						'type'              => 'integer',
						'default'           => 0,
						'minimum'           => 0,
						'sanitize_callback' => 'absint',
					),
					'strategy' => array(
						'type'              => 'string',
						'enum'              => Lightblock_Pagespeed_Api::STRATEGIES,
						'required'          => false,
						'sanitize_callback' => 'sanitize_key',
					),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/settings',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_settings' ),
					'permission_callback' => array( __CLASS__, 'can_manage_settings' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'update_settings' ),
					'permission_callback' => array( __CLASS__, 'can_manage_settings' ),
					'args'                => array(
						'api_key'       => array(
							'type'     => 'string',
							'required' => false,
						),
						'clear_api_key' => array(
							'type'     => 'boolean',
							'required' => false,
							'default'  => false,
						),
						'strategy'      => array(
							'type'              => 'string',
							'enum'              => Lightblock_Pagespeed_Api::STRATEGIES,
							'required'          => false,
							'sanitize_callback' => 'sanitize_key',
						),
					),
				),
			)
		);
	}

	/**
	 * Checks whether the current user can manage Lightblock plugin settings.
	 *
	 * @return bool
	 */
	public static function can_manage_settings(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Builds the admin settings payload without ever exposing the saved API key.
	 *
	 * @return array<string, mixed>
	 */
	public static function build_settings_payload(): array {
		return array(
			'has_api_key' => Lightblock_Pagespeed_Api::has_api_key(),
			'strategy'    => Lightblock_Pagespeed_Api::get_default_strategy(),
			'home_url'    => home_url( '/' ),
			'data'        => Lightblock_Pagespeed_Api::get_cached_data( null, false ),
		);
	}

	/**
	 * Handles `GET /lightblock/v1/settings`.
	 *
	 * @return WP_REST_Response
	 */
	public static function get_settings(): WP_REST_Response {
		return rest_ensure_response( self::build_settings_payload() );
	}

	/**
	 * Handles `POST /lightblock/v1/settings`.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return WP_REST_Response
	 */
	public static function update_settings( WP_REST_Request $request ): WP_REST_Response {
		$clear_api_key = (bool) $request->get_param( 'clear_api_key' );
		$api_key_param = $request->get_param( 'api_key' );
		$strategy      = $request->get_param( 'strategy' );

		if ( $clear_api_key ) {
			update_option( Lightblock_Pagespeed_Api::API_KEY_OPTION, '', false );
		} elseif ( is_string( $api_key_param ) ) {
			$trimmed = trim( sanitize_text_field( $api_key_param ) );
			if ( '' !== $trimmed ) {
				update_option( Lightblock_Pagespeed_Api::API_KEY_OPTION, $trimmed, false );
			}
		}

		if ( is_string( $strategy ) && in_array( $strategy, Lightblock_Pagespeed_Api::STRATEGIES, true ) ) {
			update_option( Lightblock_Pagespeed_Api::STRATEGY_OPTION, $strategy, false );
		}

		return rest_ensure_response( self::build_settings_payload() );
	}

	/**
	 * Checks whether the current user can read cached PageSpeed data inside the editor.
	 *
	 * @return bool
	 */
	public static function can_read_data(): bool {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * Checks whether the current user can trigger a PageSpeed Insights refresh.
	 *
	 * @param WP_REST_Request $request Incoming REST request.
	 * @return bool
	 */
	public static function can_refresh_data( WP_REST_Request $request ): bool {
		/**
		 * Filters the capability required to trigger a PageSpeed Insights refresh via REST.
		 *
		 * @param string          $capability Default capability (`manage_options`).
		 * @param WP_REST_Request $request    REST request object.
		 */
		$capability = (string) apply_filters( 'lightblock_refresh_capability', 'manage_options', $request );

		if ( ! current_user_can( $capability ) ) {
			return false;
		}

		$post_id = (int) $request->get_param( 'post_id' );
		if ( $post_id > 0 && ! current_user_can( 'edit_post', $post_id ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Builds the standardized response payload without exposing sensitive options.
	 *
	 * @param array<string, mixed>|null $data    Cached or freshly fetched report data.
	 * @param string                    $source  Data source (`site` or `current`).
	 * @param int                       $post_id Optional post ID.
	 * @return array<string, mixed>
	 */
	public static function build_payload( ?array $data, string $source = 'site', int $post_id = 0 ): array {
		$capability = (string) apply_filters( 'lightblock_refresh_capability', 'manage_options', null );
		$can_edit   = $post_id > 0 ? current_user_can( 'edit_post', $post_id ) : true;

		return array(
			'has_data'    => null !== $data,
			'has_api_key' => Lightblock_Pagespeed_Api::has_api_key(),
			'can_refresh' => current_user_can( $capability ) && $can_edit,
			'strategy'    => $data['strategy'] ?? Lightblock_Pagespeed_Api::get_default_strategy(),
			'source'      => $source,
			'post_id'     => $post_id,
			'data'        => $data,
		);
	}

	/**
	 * Handles `GET /lightblock/v1/data`.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return WP_REST_Response
	 */
	public static function get_data( WP_REST_Request $request ): WP_REST_Response {
		$source  = 'current' === $request->get_param( 'source' ) ? 'current' : 'site';
		$post_id = (int) $request->get_param( 'post_id' );

		$data = ( 'current' === $source && $post_id > 0 )
			? Lightblock_Pagespeed_Api::get_cached_data( $post_id, true )
			: Lightblock_Pagespeed_Api::get_cached_data( null, false );

		return rest_ensure_response( self::build_payload( $data, $source, $post_id ) );
	}

	/**
	 * Handles `POST /lightblock/v1/refresh`.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function refresh_data( WP_REST_Request $request ) {
		$post_id  = (int) $request->get_param( 'post_id' );
		$strategy = $request->get_param( 'strategy' );
		$strategy = is_string( $strategy ) && '' !== $strategy ? $strategy : null;

		$result = Lightblock_Pagespeed_Api::refresh( $post_id > 0 ? $post_id : null, $strategy );

		if ( is_wp_error( $result ) ) {
			$code   = $result->get_error_code();
			$status = in_array( $code, array( 'lightblock_invalid_post', 'lightblock_invalid_url' ), true ) ? 400 : 502;

			return new WP_Error(
				$code,
				$result->get_error_message(),
				array( 'status' => $status )
			);
		}

		$source = $post_id > 0 ? 'current' : 'site';

		return rest_ensure_response( self::build_payload( $result, $source, $post_id ) );
	}
}
