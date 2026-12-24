<?php
/**
 * WordPress 6.9+ Abilities API integration for Lightblock.
 *
 * @package Lightblock
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Registers Lightblock abilities when the WordPress Abilities API is available.
 */
class Lightblock_Abilities {

	/**
	 * Hooks Abilities API registration (no-op on WordPress < 6.9).
	 */
	public static function register(): void {
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ) );
	}

	/**
	 * Registers the Lightblock ability category.
	 */
	public static function register_category(): void {
		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}

		wp_register_ability_category(
			'lightblock',
			array(
				'label'       => __( 'Lightblock', 'lightblock' ),
				'description' => __( 'Abilities for reading and refreshing Google PageSpeed Insights reports.', 'lightblock' ),
			)
		);
	}

	/**
	 * Registers read and refresh PageSpeed abilities.
	 */
	public static function register_abilities(): void {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		wp_register_ability(
			'lightblock/get-pagespeed-data',
			array(
				'label'               => __( 'Get PageSpeed Data', 'lightblock' ),
				'description'         => __( 'Returns the cached Google PageSpeed Insights report for the site home page or a specific post.', 'lightblock' ),
				'category'            => 'lightblock',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'post_id' => array(
							'type'        => 'integer',
							'description' => __( 'Optional post ID to retrieve cached data for.', 'lightblock' ),
							'minimum'     => 0,
						),
					),
					'default'    => array(),
				),
				'output_schema'       => array(
					'type' => array( 'object', 'null' ),
				),
				'permission_callback' => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
				'execute_callback'    => static function ( $input ): ?array {
					$post_id = is_array( $input ) && isset( $input['post_id'] ) ? absint( $input['post_id'] ) : 0;

					return Lightblock_Pagespeed_Api::get_cached_data( $post_id > 0 ? $post_id : null, false );
				},
				'meta'                => array(
					'show_in_rest' => true,
					'annotations'  => array(
						'readonly' => true,
					),
				),
			)
		);

		wp_register_ability(
			'lightblock/refresh-pagespeed-data',
			array(
				'label'               => __( 'Refresh PageSpeed Data', 'lightblock' ),
				'description'         => __( 'Fetches a fresh Google PageSpeed Insights report for the site home page or a specific post and updates the cache.', 'lightblock' ),
				'category'            => 'lightblock',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'  => array(
							'type'        => 'integer',
							'description' => __( 'Optional post ID whose permalink should be tested.', 'lightblock' ),
							'minimum'     => 0,
						),
						'strategy' => array(
							'type'        => 'string',
							'enum'        => Lightblock_Pagespeed_Api::STRATEGIES,
							'description' => __( 'Testing strategy: mobile or desktop.', 'lightblock' ),
						),
					),
					'default'    => array(),
				),
				'output_schema'       => array(
					'type' => 'object',
				),
				'permission_callback' => static function (): bool {
					$capability = (string) apply_filters( 'lightblock_refresh_capability', 'manage_options', null );

					return current_user_can( $capability );
				},
				'execute_callback'    => static function ( $input ) {
					$post_id  = is_array( $input ) && isset( $input['post_id'] ) ? absint( $input['post_id'] ) : 0;
					$strategy = is_array( $input ) && isset( $input['strategy'] ) ? sanitize_key( (string) $input['strategy'] ) : null;
					$strategy = ( null !== $strategy && '' !== $strategy ) ? $strategy : null;

					return Lightblock_Pagespeed_Api::refresh( $post_id > 0 ? $post_id : null, $strategy );
				},
				'meta'                => array(
					'show_in_rest' => true,
				),
			)
		);
	}
}
