<?php
/**
 * WP-CLI commands for Lightblock.
 *
 * @package Lightblock
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Manages cached Google PageSpeed Insights reports for Lightblock.
 */
class Lightblock_CLI {

	/**
	 * Fetches a fresh PageSpeed Insights report and stores it in WordPress.
	 *
	 * ## OPTIONS
	 *
	 * [--post_id=<id>]
	 * : Optional post ID whose permalink should be tested. Defaults to the site home URL.
	 *
	 * [--strategy=<strategy>]
	 * : Testing strategy ('mobile' or 'desktop'). Defaults to the configured strategy.
	 *
	 * ## EXAMPLES
	 *
	 *     wp lightblock refresh
	 *     wp lightblock refresh --strategy=desktop
	 *     wp lightblock refresh --post_id=42 --strategy=mobile
	 *
	 * @param array<int, string>    $args       Positional arguments.
	 * @param array<string, string> $assoc_args Associative arguments.
	 */
	public function refresh( array $args, array $assoc_args ): void {
		$post_id  = isset( $assoc_args['post_id'] ) ? absint( $assoc_args['post_id'] ) : null;
		$strategy = isset( $assoc_args['strategy'] ) ? sanitize_key( (string) $assoc_args['strategy'] ) : null;

		if ( null !== $strategy && ! in_array( $strategy, Lightblock_Pagespeed_Api::STRATEGIES, true ) ) {
			WP_CLI::error( sprintf( 'Invalid strategy "%s". Use "mobile" or "desktop".', $strategy ) );
		}

		WP_CLI::log( 'Fetching PageSpeed Insights report...' );

		$result = Lightblock_Pagespeed_Api::refresh(
			( null !== $post_id && $post_id > 0 ) ? $post_id : null,
			$strategy
		);

		if ( is_wp_error( $result ) ) {
			WP_CLI::error( $result->get_error_message() );
		}

		$perf = $result['categories']['performance']['score'] ?? 'n/a';
		WP_CLI::success(
			sprintf(
				'Refreshed (%s). Performance: %s/100.',
				(string) ( $result['strategy'] ?? 'mobile' ),
				(string) $perf
			)
		);
	}

	/**
	 * Displays the currently cached PageSpeed Insights scores and metrics.
	 *
	 * ## OPTIONS
	 *
	 * [--post_id=<id>]
	 * : Optional post ID whose cached report should be shown. Defaults to the site home report.
	 *
	 * ## EXAMPLES
	 *
	 *     wp lightblock status
	 *     wp lightblock status --post_id=42
	 *
	 * @param array<int, string>    $args       Positional arguments.
	 * @param array<string, string> $assoc_args Associative arguments.
	 */
	public function status( array $args, array $assoc_args ): void {
		$post_id = isset( $assoc_args['post_id'] ) ? absint( $assoc_args['post_id'] ) : null;
		$data    = Lightblock_Pagespeed_Api::get_cached_data(
			( null !== $post_id && $post_id > 0 ) ? $post_id : null,
			false
		);

		if ( null === $data ) {
			WP_CLI::warning( 'No cached PageSpeed report found.' );
			return;
		}

		WP_CLI::log( 'URL: ' . ( '' !== $data['url'] ? $data['url'] : home_url( '/' ) ) );
		WP_CLI::log( 'Strategy: ' . $data['strategy'] );
		if ( null !== $data['fetched_at'] ) {
			WP_CLI::log( 'Captured: ' . gmdate( 'Y-m-d H:i:s', $data['fetched_at'] ) . ' UTC' );
		}

		$rows = array();
		foreach ( Lightblock_Pagespeed_Api::CATEGORIES as $slug => $label ) {
			$score  = $data['categories'][ $slug ]['score'] ?? null;
			$rows[] = array(
				'item'  => $label,
				'value' => null !== $score ? $score . '/100' : '—',
			);
		}

		foreach ( Lightblock_Blocks::get_metric_definitions() as $id => $definition ) {
			$display = (string) ( $data['metrics'][ $id ]['displayValue'] ?? '' );
			$rows[]  = array(
				'item'  => $definition['title'] . ' (' . $definition['acronym'] . ')',
				'value' => '' !== $display ? $display : '—',
			);
		}

		WP_CLI\Utils\format_items( 'table', $rows, array( 'item', 'value' ) );
	}
}

if ( class_exists( 'WP_CLI' ) ) {
	WP_CLI::add_command( 'lightblock', 'Lightblock_CLI' );
}
