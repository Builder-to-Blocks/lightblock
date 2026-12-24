<?php
/**
 * Block registration and shared server-side rendering helpers.
 *
 * @package Lightblock
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Registers Lightblock blocks and provides shared metadata/rendering utilities.
 */
class Lightblock_Blocks {

	/**
	 * Hooks block registration into WordPress initialization.
	 */
	public static function register(): void {
		add_action( 'init', array( __CLASS__, 'register_blocks' ) );
	}

	/**
	 * Registers all blocks from the compiled manifest.
	 */
	public static function register_blocks(): void {
		$manifest = LIGHTBLOCK_DIR . '/build/blocks-manifest.php';
		if ( ! file_exists( $manifest ) ) {
			return;
		}

		wp_register_block_types_from_metadata_collection( LIGHTBLOCK_DIR . '/build', $manifest );
	}

	/**
	 * Returns the translated label for a Lighthouse category slug.
	 *
	 * @param string $slug Category slug.
	 * @return string
	 */
	public static function get_category_label( string $slug ): string {
		return match ( $slug ) {
			'performance'    => __( 'Performance', 'lightblock' ),
			'accessibility'  => __( 'Accessibility', 'lightblock' ),
			'best-practices' => __( 'Best Practices', 'lightblock' ),
			'seo'            => __( 'SEO', 'lightblock' ),
			default          => __( 'Performance', 'lightblock' ),
		};
	}

	/**
	 * Returns the translated screen-reader label for a rating slug.
	 *
	 * @param string $rating Rating slug ('pass', 'average', 'fail', 'not-applicable').
	 * @return string
	 */
	public static function get_rating_label( string $rating ): string {
		return match ( $rating ) {
			'pass'    => __( 'Good', 'lightblock' ),
			'average' => __( 'Needs improvement', 'lightblock' ),
			'fail'    => __( 'Poor', 'lightblock' ),
			default   => __( 'No data', 'lightblock' ),
		};
	}

	/**
	 * Returns the definitions for all displayed Lighthouse performance metrics.
	 *
	 * @return array<string, array{title: string, acronym: string, description: string, learn_more: string}>
	 */
	public static function get_metric_definitions(): array {
		return array(
			'first-contentful-paint'   => array(
				'title'       => __( 'First Contentful Paint', 'lightblock' ),
				'acronym'     => 'FCP',
				'description' => __( 'First Contentful Paint marks the time at which the first text or image is painted.', 'lightblock' ),
				'learn_more'  => 'https://developer.chrome.com/docs/lighthouse/performance/first-contentful-paint/',
			),
			'largest-contentful-paint' => array(
				'title'       => __( 'Largest Contentful Paint', 'lightblock' ),
				'acronym'     => 'LCP',
				'description' => __( 'Largest Contentful Paint marks the time at which the largest text or image is painted.', 'lightblock' ),
				'learn_more'  => 'https://developer.chrome.com/docs/lighthouse/performance/lighthouse-largest-contentful-paint/',
			),
			'total-blocking-time'      => array(
				'title'       => __( 'Total Blocking Time', 'lightblock' ),
				'acronym'     => 'TBT',
				'description' => __( 'Sum of all time periods between FCP and Time to Interactive, when task length exceeded 50ms, expressed in milliseconds.', 'lightblock' ),
				'learn_more'  => 'https://developer.chrome.com/docs/lighthouse/performance/lighthouse-total-blocking-time/',
			),
			'cumulative-layout-shift'  => array(
				'title'       => __( 'Cumulative Layout Shift', 'lightblock' ),
				'acronym'     => 'CLS',
				'description' => __( 'Cumulative Layout Shift measures the movement of visible elements within the viewport.', 'lightblock' ),
				'learn_more'  => 'https://web.dev/articles/cls',
			),
			'speed-index'              => array(
				'title'       => __( 'Speed Index', 'lightblock' ),
				'acronym'     => 'SI',
				'description' => __( 'Speed Index shows how quickly the contents of a page are visibly populated.', 'lightblock' ),
				'learn_more'  => 'https://developer.chrome.com/docs/lighthouse/performance/speed-index/',
			),
		);
	}

	/**
	 * Builds the capture metadata list from cached PageSpeed data without fabricating details.
	 *
	 * @param array<string, mixed>|null $pagespeed_data Normalized PageSpeed data or null.
	 * @return array<int, array{icon: string, label: string, tooltip: string}>
	 */
	public static function get_meta_items( ?array $pagespeed_data ): array {
		if ( null === $pagespeed_data ) {
			return array(
				array(
					'icon'    => 'date',
					'label'   => __( 'No PageSpeed report captured yet.', 'lightblock' ),
					'tooltip' => '',
				),
			);
		}

		$items      = array();
		$fetched_at = isset( $pagespeed_data['fetched_at'] ) && is_numeric( $pagespeed_data['fetched_at'] )
			? (int) $pagespeed_data['fetched_at']
			: null;

		if ( null !== $fetched_at ) {
			$items[] = array(
				'icon'    => 'date',
				'label'   => sprintf(
					/* translators: %s: formatted date when the report was captured. */
					__( 'Captured on %s', 'lightblock' ),
					(string) wp_date( (string) get_option( 'date_format', 'F j, Y' ), $fetched_at )
				),
				'tooltip' => '',
			);
		}

		$env         = isset( $pagespeed_data['environment'] ) && is_array( $pagespeed_data['environment'] )
			? $pagespeed_data['environment']
			: array();
		$strategy    = isset( $pagespeed_data['strategy'] ) ? (string) $pagespeed_data['strategy'] : 'mobile';
		$form_factor = isset( $env['form_factor'] ) && '' !== (string) $env['form_factor']
			? (string) $env['form_factor']
			: $strategy;

		$device_label = 'desktop' === $form_factor
			? __( 'Emulated Desktop', 'lightblock' )
			: __( 'Emulated Mobile', 'lightblock' );

		$device_details = array();
		if ( isset( $env['benchmark_index'] ) && is_numeric( $env['benchmark_index'] ) ) {
			$device_details[] = sprintf(
				/* translators: %s: Lighthouse benchmark index number. */
				__( 'Benchmark index: %s', 'lightblock' ),
				Lightblock_Pagespeed_Api::format_number( (float) $env['benchmark_index'] )
			);
		}
		if ( isset( $env['cpu_slowdown'] ) && is_numeric( $env['cpu_slowdown'] ) ) {
			$device_details[] = sprintf(
				/* translators: %s: CPU slowdown multiplier. */
				__( 'CPU throttling: %sx slowdown', 'lightblock' ),
				Lightblock_Pagespeed_Api::format_number( (float) $env['cpu_slowdown'] )
			);
		}
		if ( ! empty( $env['screen_emulation'] ) ) {
			$device_details[] = sprintf(
				/* translators: %s: viewport dimensions and DPR string. */
				__( 'Screen emulation: %s', 'lightblock' ),
				(string) $env['screen_emulation']
			);
		}
		if ( ! empty( $env['axe_version'] ) ) {
			$device_details[] = sprintf(
				/* translators: %s: axe-core version. */
				__( 'Axe version: %s', 'lightblock' ),
				(string) $env['axe_version']
			);
		}

		$items[] = array(
			'icon'    => 'device',
			'label'   => $device_label,
			'tooltip' => implode( "\n", $device_details ),
		);

		$items[] = array(
			'icon'    => 'samples',
			'label'   => __( 'Single page session', 'lightblock' ),
			'tooltip' => __( 'This data is taken from a single page session, as opposed to field data summarizing many sessions.', 'lightblock' ),
		);

		$items[] = array(
			'icon'    => 'stopwatch',
			'label'   => __( 'Initial page load', 'lightblock' ),
			'tooltip' => '',
		);

		if ( isset( $env['rtt_ms'] ) && is_numeric( $env['rtt_ms'] ) ) {
			$network_details = array();
			$rtt_str         = Lightblock_Pagespeed_Api::format_number( (float) $env['rtt_ms'] );
			$line            = sprintf(
				/* translators: %s: round-trip time in milliseconds. */
				__( 'Network RTT: %s ms', 'lightblock' ),
				$rtt_str
			);

			if ( isset( $env['throughput_kbps'] ) && is_numeric( $env['throughput_kbps'] ) ) {
				$line .= ', ' . sprintf(
					/* translators: %s: throughput in kbps. */
					__( '%s kb/s throughput', 'lightblock' ),
					Lightblock_Pagespeed_Api::format_number( (float) $env['throughput_kbps'] )
				);
			}

			if ( ! empty( $env['throttling_method'] ) ) {
				$line .= ' (' . (string) $env['throttling_method'] . ')';
			}

			$network_details[] = $line;

			$items[] = array(
				'icon'    => 'network',
				'label'   => 'desktop' === $form_factor
					? __( 'Custom throttling', 'lightblock' )
					: __( 'Simulated throttling', 'lightblock' ),
				'tooltip' => implode( "\n", $network_details ),
			);
		}

		$lh_version = isset( $pagespeed_data['lighthouse_version'] ) ? (string) $pagespeed_data['lighthouse_version'] : '';
		if ( '' !== $lh_version || ! empty( $env['network_user_agent'] ) || ! empty( $env['host_user_agent'] ) ) {
			$engine_details = array();
			if ( ! empty( $env['network_user_agent'] ) ) {
				$engine_details[] = sprintf(
					/* translators: %s: network user agent string. */
					__( 'User agent (network): %s', 'lightblock' ),
					(string) $env['network_user_agent']
				);
			}
			if ( ! empty( $env['host_user_agent'] ) ) {
				$engine_details[] = sprintf(
					/* translators: %s: host user agent string. */
					__( 'User agent (host): %s', 'lightblock' ),
					(string) $env['host_user_agent']
				);
			}

			$items[] = array(
				'icon'    => 'engine',
				'label'   => '' !== $lh_version
					? sprintf(
						/* translators: %s: Lighthouse version string. */
						__( 'Lighthouse %s', 'lightblock' ),
						$lh_version
					)
					: __( 'Headless Chromium', 'lightblock' ),
				'tooltip' => implode( "\n", $engine_details ),
			);
		}

		return $items;
	}

	/**
	 * Returns a strict wp_kses allowlist for inline metadata SVG icons.
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function get_allowed_svg_html(): array {
		return array(
			'svg'    => array(
				'aria-hidden' => true,
				'focusable'   => true,
				'class'       => true,
				'viewbox'     => true,
				'width'       => true,
				'height'      => true,
				'fill'        => true,
			),
			'path'   => array(
				'd' => true,
			),
			'circle' => array(
				'cx' => true,
				'cy' => true,
				'r'  => true,
			),
		);
	}

	/**
	 * Returns an inline decorative SVG icon inheriting currentColor for metadata items.
	 *
	 * @param string $name Icon identifier.
	 * @return string SVG markup.
	 */
	public static function render_meta_icon( string $name ): string {
		$path = match ( $name ) {
			'date'      => '<path d="M7 11h2v2H7v-2zm14-5v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6c0-1.1.9-2 2-2h1V2h2v2h8V2h2v2h1a2 2 0 0 1 2 2zM5 8h14V6H5v2zm14 12V10H5v10h14z"/>',
			'device'    => '<path d="M4 6h18V4H4a2 2 0 0 0-2 2v11H0v3h14v-3H4V6zm19 2h-6a1 1 0 0 0-1 1v10c0 .6.5 1 1 1h6c.6 0 1-.5 1-1V9c0-.6-.5-1-1-1zm-1 9h-4v-7h4v7z"/>',
			'samples'   => '<circle cx="7" cy="14" r="3"/><path d="M7 18a4 4 0 1 1 0-8 4 4 0 0 1 0 8zm4-12a4 4 0 1 1 8 0 4 4 0 0 1-8 0zm6 11a4 4 0 1 1 0-8 4 4 0 0 1 0 8z"/>',
			'stopwatch' => '<path d="M15 1H9v2h6V1zm-4 13h2V8h-2v6zm8.1-6.6L20.5 6l-1.4-1.4L17.7 6A9 9 0 0 0 3 13a9 9 0 1 0 16-5.6zm-7 12.6a7 7 0 1 1 0-14 7 7 0 0 1 0 14z"/>',
			'network'   => '<path d="M15.9 5a.4.4 0 0 0-.4.2L10.1 17a2 2 0 0 0 4 .4l2.4-12.9c0-.3-.2-.5-.6-.5zM1 9l2 2c2.9-2.9 6.8-4 10.5-3.6l1.2-2.7C10 3.8 4.7 5.3 1 9zm20 2 2-2a15.4 15.4 0 0 0-5.6-3.6L17 8.2c1.5.7 2.9 1.6 4.1 2.8zM5 13l2 2a7.1 7.1 0 0 1 4-2l1.3-2.9C9.7 10.1 7 11 5 13z"/>',
			'engine'    => '<path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 4a6 6 0 0 1 5.2 3H12a3 3 0 0 0-2.6 1.5L7.1 6.6A6 6 0 0 1 12 6zm-6 6c0-.9.2-1.8.6-2.6l2.6 4.5A3 3 0 0 0 12 15l-2.6 4.5A6 6 0 0 1 6 12zm6 6a6 6 0 0 1-1.3-.1l2.6-4.5A3 3 0 0 0 14.9 11h4.9A6 6 0 0 1 12 18z"/>',
			default     => '',
		};

		if ( '' === $path ) {
			return '';
		}

		return '<svg aria-hidden="true" focusable="false" class="lb-meta-icon" viewBox="0 0 24 24" width="16" height="16" fill="currentColor">' . $path . '</svg>';
	}
}
