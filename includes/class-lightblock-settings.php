<?php
/**
 * Admin settings page bootstrap for Lightblock.
 *
 * @package Lightblock
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Registers the Settings -> Lightblock screen in wp-admin.
 */
class Lightblock_Settings {

	/**
	 * Settings page slug.
	 */
	const PAGE_SLUG = 'lightblock';

	/**
	 * Settings group slug.
	 */
	const OPTION_GROUP = 'lightblock_settings';

	/**
	 * Hooks admin registration and asset loading.
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'filter_admin_body_class' ) );
	}

	/**
	 * Registers the options submenu under Settings.
	 */
	public static function add_menu_page(): void {
		add_options_page(
			__( 'Lightblock Settings', 'lightblock' ),
			__( 'Lightblock', 'lightblock' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Adds a body class on the Lightblock settings screen so the modern Page layout sits flush.
	 *
	 * @param string $classes Existing admin body classes.
	 * @return string
	 */
	public static function filter_admin_body_class( string $classes ): string {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'settings_page_' . self::PAGE_SLUG === $screen->id ) {
			$classes .= ' lightblock-settings-page';
		}

		return $classes;
	}

	/**
	 * Enqueues the compiled React Admin UI script and styles on Settings -> Lightblock.
	 *
	 * @param string $hook_suffix Current admin screen hook suffix.
	 */
	public static function enqueue_assets( string $hook_suffix ): void {
		if ( 'settings_page_' . self::PAGE_SLUG !== $hook_suffix ) {
			return;
		}

		$asset_path = LIGHTBLOCK_DIR . '/build/admin/settings.asset.php';
		if ( ! file_exists( $asset_path ) ) {
			return;
		}

		$asset = require $asset_path;
		$deps  = isset( $asset['dependencies'] ) && is_array( $asset['dependencies'] ) ? $asset['dependencies'] : array();
		$ver   = isset( $asset['version'] ) ? (string) $asset['version'] : LIGHTBLOCK_VERSION;

		$script_url = plugins_url( 'build/admin/settings.js', LIGHTBLOCK_DIR . '/lightblock.php' );

		wp_enqueue_script(
			'lightblock-admin-settings',
			$script_url,
			$deps,
			$ver,
			true
		);

		wp_set_script_translations( 'lightblock-admin-settings', 'lightblock' );

		wp_add_inline_script(
			'lightblock-admin-settings',
			'window.lightblockSettings = ' . wp_json_encode( Lightblock_Rest_Controller::build_settings_payload() ) . ';',
			'before'
		);

		$style_path = LIGHTBLOCK_DIR . '/build/admin/style-settings.css';
		if ( file_exists( $style_path ) ) {
			$style_deps = array( 'wp-components' );
			if ( wp_style_is( 'wp-theme', 'registered' ) ) {
				$style_deps[] = 'wp-theme';
			}

			wp_enqueue_style(
				'lightblock-admin-settings',
				plugins_url( 'build/admin/style-settings.css', LIGHTBLOCK_DIR . '/lightblock.php' ),
				$style_deps,
				$ver
			);
			wp_style_add_data( 'lightblock-admin-settings', 'rtl', 'replace' );
		}
	}

	/**
	 * Registers plugin options.
	 */
	public static function register_settings(): void {
		register_setting(
			self::OPTION_GROUP,
			Lightblock_Pagespeed_Api::API_KEY_OPTION,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_api_key' ),
				'default'           => '',
				'show_in_rest'      => false,
			)
		);

		register_setting(
			self::OPTION_GROUP,
			Lightblock_Pagespeed_Api::STRATEGY_OPTION,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_strategy' ),
				'default'           => 'mobile',
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Sanitizes the API key option.
	 *
	 * @param mixed $value Submitted option value.
	 * @return string
	 */
	public static function sanitize_api_key( mixed $value ): string {
		return is_string( $value ) ? trim( sanitize_text_field( $value ) ) : '';
	}

	/**
	 * Sanitizes the default strategy option.
	 *
	 * @param mixed $value Submitted option value.
	 * @return string
	 */
	public static function sanitize_strategy( mixed $value ): string {
		$strategy = is_string( $value ) ? sanitize_key( $value ) : '';

		return in_array( $strategy, Lightblock_Pagespeed_Api::STRATEGIES, true ) ? $strategy : 'mobile';
	}

	/**
	 * Renders the mount container for the Lightblock Admin UI settings app.
	 */
	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div id="lightblock-settings-root" class="lb-admin-root"></div>
		<noscript>
			<div class="notice notice-warning">
				<p><?php esc_html_e( 'Lightblock settings require JavaScript to be enabled.', 'lightblock' ); ?></p>
			</div>
		</noscript>
		<?php
	}
}
