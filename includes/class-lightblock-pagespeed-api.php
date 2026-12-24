<?php
/**
 * Google PageSpeed Insights v5 API client, cache manager, and SVG geometry helpers.
 *
 * @package Lightblock
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Fetches, parses, caches, and prepares PageSpeed Insights data for Lightblock blocks.
 */
class Lightblock_Pagespeed_Api {

	/**
	 * Option / post meta key for cached PageSpeed report data.
	 */
	const OPTION_KEY = 'lightblock_pagespeed_data';

	/**
	 * Option key for the Google PageSpeed Insights API key.
	 */
	const API_KEY_OPTION = 'lightblock_pagespeed_api_key';

	/**
	 * Option key for the default testing strategy ('mobile' or 'desktop').
	 */
	const STRATEGY_OPTION = 'lightblock_pagespeed_strategy';

	/**
	 * PageSpeed Insights v5 API endpoint.
	 */
	const API_ENDPOINT = 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed';

	/**
	 * Lighthouse performance metrics displayed by Lightblock, keyed by audit ID with score weight.
	 *
	 * @var array<string, int>
	 */
	const METRIC_WEIGHTS = array(
		'first-contentful-paint'   => 10,
		'largest-contentful-paint' => 25,
		'total-blocking-time'      => 30,
		'cumulative-layout-shift'  => 25,
		'speed-index'              => 10,
	);

	/**
	 * Lighthouse acronyms for each displayed performance metric.
	 *
	 * @var array<string, string>
	 */
	const METRIC_ACRONYMS = array(
		'first-contentful-paint'   => 'FCP',
		'largest-contentful-paint' => 'LCP',
		'total-blocking-time'      => 'TBT',
		'cumulative-layout-shift'  => 'CLS',
		'speed-index'              => 'SI',
	);

	/**
	 * Supported Lighthouse categories keyed by PSI category slug.
	 *
	 * @var array<string, string>
	 */
	const CATEGORIES = array(
		'performance'    => 'Performance',
		'accessibility'  => 'Accessibility',
		'best-practices' => 'Best Practices',
		'seo'            => 'SEO',
	);

	/**
	 * Allowed PSI testing strategies.
	 *
	 * @var string[]
	 */
	const STRATEGIES = array( 'mobile', 'desktop' );

	/**
	 * Lighthouse pass threshold (0-1 scale).
	 */
	const PASS_THRESHOLD = 0.9;

	/**
	 * Lighthouse average threshold (0-1 scale).
	 */
	const AVERAGE_THRESHOLD = 0.5;

	/**
	 * Returns the configured default testing strategy.
	 *
	 * @return string 'mobile' or 'desktop'.
	 */
	public static function get_default_strategy(): string {
		$strategy = (string) get_option( self::STRATEGY_OPTION, 'mobile' );

		return in_array( $strategy, self::STRATEGIES, true ) ? $strategy : 'mobile';
	}

	/**
	 * Checks whether a non-empty PageSpeed Insights API key is configured.
	 *
	 * @return bool
	 */
	public static function has_api_key(): bool {
		return '' !== trim( (string) get_option( self::API_KEY_OPTION, '' ) );
	}

	/**
	 * Returns cached PageSpeed data for the home page or a specific post, if available.
	 *
	 * @param int|null $post_id          Optional post ID whose cached data should be returned.
	 * @param bool     $fallback_to_home When true, falls back to the home option if the post has no cached data.
	 * @return array<string, mixed>|null
	 */
	public static function get_cached_data( ?int $post_id = null, bool $fallback_to_home = false ): ?array {
		$post = ( null !== $post_id && $post_id > 0 ) ? get_post( $post_id ) : null;
		$data = $post
			? get_post_meta( $post->ID, self::OPTION_KEY, true )
			: get_option( self::OPTION_KEY, null );

		if ( ( ! is_array( $data ) || empty( $data ) ) && $post && $fallback_to_home ) {
			$data = get_option( self::OPTION_KEY, null );
		}

		if ( ! is_array( $data ) || empty( $data ) ) {
			return null;
		}

		return self::normalize_data( $data );
	}

	/**
	 * Resolves cached PageSpeed data for a block based on its `source` attribute.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @param int|null             $post_id    Current post ID, if any.
	 * @return array<string, mixed>|null
	 */
	public static function get_data_for_block( array $attributes, ?int $post_id = null ): ?array {
		$source = isset( $attributes['source'] ) ? (string) $attributes['source'] : 'site';

		if ( 'current' === $source && null !== $post_id && $post_id > 0 && ! is_front_page() && ! is_home() ) {
			return self::get_cached_data( $post_id, true );
		}

		return self::get_cached_data( null, false );
	}

	/**
	 * Normalizes cached report arrays, including legacy data using the old `scores` key.
	 *
	 * @param array<string, mixed> $data Raw cached data array.
	 * @return array<string, mixed>
	 */
	public static function normalize_data( array $data ): array {
		$strategy = isset( $data['strategy'] ) ? (string) $data['strategy'] : 'mobile';
		if ( ! in_array( $strategy, self::STRATEGIES, true ) ) {
			$strategy = 'mobile';
		}

		$raw_categories = isset( $data['categories'] ) && is_array( $data['categories'] ) ? $data['categories'] : array();
		$categories     = array();
		foreach ( array_keys( self::CATEGORIES ) as $slug ) {
			$entry = isset( $raw_categories[ $slug ] ) && is_array( $raw_categories[ $slug ] )
				? $raw_categories[ $slug ]
				: array();

			$raw_score = $entry['score'] ?? ( $entry['scores'] ?? null );
			$score     = is_numeric( $raw_score ) ? max( 0, min( 100, (int) round( (float) $raw_score ) ) ) : null;
			$fraction  = isset( $entry['fraction'] ) && is_array( $entry['fraction'] )
				? array(
					'passed' => (int) ( $entry['fraction']['passed'] ?? 0 ),
					'total'  => (int) ( $entry['fraction']['total'] ?? 0 ),
				)
				: null;

			$categories[ $slug ] = array(
				'score'    => $score,
				'fraction' => $fraction,
			);
		}

		$raw_metrics = isset( $data['metrics'] ) && is_array( $data['metrics'] ) ? $data['metrics'] : array();
		$metrics     = array();
		foreach ( self::METRIC_WEIGHTS as $id => $weight ) {
			$entry     = isset( $raw_metrics[ $id ] ) && is_array( $raw_metrics[ $id ] ) ? $raw_metrics[ $id ] : array();
			$raw_score = $entry['score'] ?? ( $entry['scores'] ?? null );
			$score     = is_numeric( $raw_score ) ? max( 0.0, min( 1.0, (float) $raw_score ) ) : null;

			$metrics[ $id ] = array(
				'displayValue' => isset( $entry['displayValue'] ) ? (string) $entry['displayValue'] : '',
				'score'        => $score,
				'weight'       => isset( $entry['weight'] ) && is_numeric( $entry['weight'] ) ? (int) $entry['weight'] : $weight,
			);
		}

		$fetched_at = isset( $data['fetched_at'] ) && is_numeric( $data['fetched_at'] )
			? (int) $data['fetched_at']
			: null;

		$environment = isset( $data['environment'] ) && is_array( $data['environment'] )
			? $data['environment']
			: array();

		return array(
			'fetched_at'         => $fetched_at,
			'url'                => isset( $data['url'] ) ? (string) $data['url'] : '',
			'strategy'           => $strategy,
			'lighthouse_version' => isset( $data['lighthouse_version'] ) ? (string) $data['lighthouse_version'] : '',
			'environment'        => $environment,
			'categories'         => $categories,
			'metrics'            => $metrics,
		);
	}

	/**
	 * Fetches fresh data from the PageSpeed Insights API and stores it in WordPress.
	 *
	 * @param int|null    $post_id  Optional post ID whose permalink should be tested. Null tests the site home URL.
	 * @param string|null $strategy Optional strategy ('mobile' or 'desktop'). Defaults to the configured strategy.
	 * @return array<string, mixed>|WP_Error Parsed report data on success, WP_Error on failure.
	 */
	public static function refresh( ?int $post_id = null, ?string $strategy = null ) {
		$post = null;
		if ( null !== $post_id && $post_id > 0 ) {
			$post = get_post( $post_id );
			if ( ! $post ) {
				return new WP_Error(
					'lightblock_invalid_post',
					__( 'The specified post could not be found.', 'lightblock' )
				);
			}
		}

		$url = $post ? (string) get_permalink( $post ) : (string) home_url( '/' );
		if ( '' === $url || ! wp_http_validate_url( $url ) ) {
			return new WP_Error(
				'lightblock_invalid_url',
				__( 'The target URL is not valid for PageSpeed Insights testing.', 'lightblock' )
			);
		}

		$resolved_strategy = ( null !== $strategy && in_array( $strategy, self::STRATEGIES, true ) )
			? $strategy
			: self::get_default_strategy();

		$api_key = trim( (string) get_option( self::API_KEY_OPTION, '' ) );

		$parsed = self::fetch_categories(
			$url,
			$api_key,
			$resolved_strategy,
			array_keys( self::CATEGORIES )
		);

		if ( is_wp_error( $parsed ) ) {
			return $parsed;
		}

		$data = self::normalize_data( $parsed );

		if ( $post ) {
			update_post_meta( $post->ID, self::OPTION_KEY, $data );
		} else {
			update_option( self::OPTION_KEY, $data, false );
		}

		return $data;
	}

	/**
	 * Calls the PageSpeed Insights v5 API for the given categories and parses the response.
	 *
	 * @param string   $url        Target URL to analyze.
	 * @param string   $api_key    PageSpeed Insights API key (may be empty).
	 * @param string   $strategy   Testing strategy ('mobile' or 'desktop').
	 * @param string[] $categories Category slugs to request.
	 * @return array<string, mixed>|WP_Error
	 */
	private static function fetch_categories( string $url, string $api_key, string $strategy, array $categories ) {
		$query = array(
			'url'      => $url,
			'strategy' => $strategy,
		);

		if ( '' !== $api_key ) {
			$query['key'] = $api_key;
		}

		$request_url = self::API_ENDPOINT . '?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 );

		foreach ( $categories as $category ) {
			$request_url .= '&category=' . rawurlencode( $category );
		}

		// PageSpeed Insights runs a full remote Lighthouse audit and can take up to a minute; invoked strictly on demand by admins, never during front-end page loads.
		$response = wp_remote_get(
			esc_url_raw( $request_url ),
			array(
				'timeout' => 60,
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'lightblock_pagespeed_request_failed',
				self::redact_api_key( $response->get_error_message(), $api_key )
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $code || ! is_array( $body ) ) {
			$message = isset( $body['error']['message'] ) && is_string( $body['error']['message'] )
				? $body['error']['message']
				: __( 'Unexpected PageSpeed Insights API response.', 'lightblock' );

			return new WP_Error(
				'lightblock_pagespeed_api_error',
				self::redact_api_key( $message, $api_key )
			);
		}

		return self::parse_response( $body, $url, $strategy );
	}

	/**
	 * Ensures an API key is never accidentally exposed inside error messages.
	 *
	 * @param string $message Error message text.
	 * @param string $api_key Configured API key.
	 * @return string
	 */
	private static function redact_api_key( string $message, string $api_key ): string {
		if ( '' === $api_key ) {
			return $message;
		}

		return str_replace( $api_key, '[redacted]', $message );
	}

	/**
	 * Extracts category scores, performance metrics, and real environment metadata from a PSI v5 response.
	 *
	 * @param array<string, mixed> $body         Decoded JSON response body.
	 * @param string               $fallback_url URL originally requested.
	 * @param string               $strategy     Strategy originally requested.
	 * @return array<string, mixed>
	 */
	private static function parse_response( array $body, string $fallback_url, string $strategy ): array {
		$lh_result     = isset( $body['lighthouseResult'] ) && is_array( $body['lighthouseResult'] ) ? $body['lighthouseResult'] : array();
		$lh_categories = isset( $lh_result['categories'] ) && is_array( $lh_result['categories'] ) ? $lh_result['categories'] : array();
		$audits        = isset( $lh_result['audits'] ) && is_array( $lh_result['audits'] ) ? $lh_result['audits'] : array();
		$config        = isset( $lh_result['configSettings'] ) && is_array( $lh_result['configSettings'] ) ? $lh_result['configSettings'] : array();
		$lh_env        = isset( $lh_result['environment'] ) && is_array( $lh_result['environment'] ) ? $lh_result['environment'] : array();
		$screen        = isset( $config['screenEmulation'] ) && is_array( $config['screenEmulation'] ) ? $config['screenEmulation'] : array();
		$throttling    = isset( $config['throttling'] ) && is_array( $config['throttling'] ) ? $config['throttling'] : array();
		$credits       = isset( $lh_env['credits'] ) && is_array( $lh_env['credits'] ) ? $lh_env['credits'] : array();

		$categories = array();
		foreach ( array_keys( self::CATEGORIES ) as $slug ) {
			$lh_category = isset( $lh_categories[ $slug ] ) && is_array( $lh_categories[ $slug ] )
				? $lh_categories[ $slug ]
				: null;
			$score       = ( $lh_category && isset( $lh_category['score'] ) && is_numeric( $lh_category['score'] ) )
				? (float) $lh_category['score']
				: null;

			$display_mode = $lh_category['categoryScoreDisplayMode'] ?? '';
			$audit_refs   = ( $lh_category && isset( $lh_category['auditRefs'] ) && is_array( $lh_category['auditRefs'] ) )
				? $lh_category['auditRefs']
				: array();

			$categories[ $slug ] = array(
				'score'    => null !== $score ? (int) round( $score * 100 ) : null,
				'fraction' => 'fraction' === $display_mode
					? self::calculate_fraction( $audit_refs, $audits )
					: null,
			);
		}

		$metrics = array();
		foreach ( self::METRIC_WEIGHTS as $id => $weight ) {
			$audit = isset( $audits[ $id ] ) && is_array( $audits[ $id ] ) ? $audits[ $id ] : array();
			$score = isset( $audit['score'] ) && is_numeric( $audit['score'] ) ? (float) $audit['score'] : null;

			$metrics[ $id ] = array(
				'displayValue' => isset( $audit['displayValue'] ) ? (string) $audit['displayValue'] : '',
				'score'        => $score,
				'weight'       => $weight,
			);
		}

		$fetched_at = time();
		if ( ! empty( $lh_result['fetchTime'] ) && is_string( $lh_result['fetchTime'] ) ) {
			$parsed_time = strtotime( $lh_result['fetchTime'] );
			if ( false !== $parsed_time ) {
				$fetched_at = $parsed_time;
			}
		}

		$final_url = $fallback_url;
		if ( ! empty( $lh_result['finalDisplayedUrl'] ) && is_string( $lh_result['finalDisplayedUrl'] ) ) {
			$final_url = $lh_result['finalDisplayedUrl'];
		} elseif ( ! empty( $lh_result['finalUrl'] ) && is_string( $lh_result['finalUrl'] ) ) {
			$final_url = $lh_result['finalUrl'];
		}

		$screen_emulation = '';
		if ( isset( $screen['width'], $screen['height'] ) && is_numeric( $screen['width'] ) && is_numeric( $screen['height'] ) ) {
			$screen_emulation = (int) $screen['width'] . 'x' . (int) $screen['height'];
			if ( isset( $screen['deviceScaleFactor'] ) && is_numeric( $screen['deviceScaleFactor'] ) ) {
				$screen_emulation .= ', DPR ' . self::format_number( (float) $screen['deviceScaleFactor'] );
			}
		}

		$environment = array(
			'form_factor'        => isset( $config['formFactor'] ) ? (string) $config['formFactor'] : $strategy,
			'screen_emulation'   => $screen_emulation,
			'throttling_method'  => isset( $config['throttlingMethod'] ) ? (string) $config['throttlingMethod'] : '',
			'rtt_ms'             => isset( $throttling['rttMs'] ) && is_numeric( $throttling['rttMs'] ) ? (float) $throttling['rttMs'] : null,
			'throughput_kbps'    => isset( $throttling['throughputKbps'] ) && is_numeric( $throttling['throughputKbps'] ) ? (float) $throttling['throughputKbps'] : null,
			'cpu_slowdown'       => isset( $throttling['cpuSlowdownMultiplier'] ) && is_numeric( $throttling['cpuSlowdownMultiplier'] ) ? (float) $throttling['cpuSlowdownMultiplier'] : null,
			'benchmark_index'    => isset( $lh_env['benchmarkIndex'] ) && is_numeric( $lh_env['benchmarkIndex'] ) ? (float) $lh_env['benchmarkIndex'] : null,
			'network_user_agent' => isset( $lh_env['networkUserAgent'] ) ? (string) $lh_env['networkUserAgent'] : '',
			'host_user_agent'    => isset( $lh_env['hostUserAgent'] ) ? (string) $lh_env['hostUserAgent'] : '',
			'axe_version'        => isset( $credits['axe-core'] ) ? (string) $credits['axe-core'] : '',
		);

		return array(
			'fetched_at'         => $fetched_at,
			'url'                => $final_url,
			'strategy'           => $strategy,
			'lighthouse_version' => isset( $lh_result['lighthouseVersion'] ) ? (string) $lh_result['lighthouseVersion'] : '',
			'environment'        => $environment,
			'categories'         => $categories,
			'metrics'            => $metrics,
		);
	}

	/**
	 * Counts passed vs. applicable audits for a Lighthouse "fraction" category.
	 *
	 * @param array<int, array<string, mixed>>   $audit_refs Category audit references.
	 * @param array<string, array<string,mixed>> $audits     Full audits map from the response.
	 * @return array{passed: int, total: int}
	 */
	private static function calculate_fraction( array $audit_refs, array $audits ): array {
		$passed = 0;
		$total  = 0;

		foreach ( $audit_refs as $ref ) {
			$id = isset( $ref['id'] ) ? (string) $ref['id'] : '';
			if ( '' === $id || ! isset( $audits[ $id ] ) ) {
				continue;
			}

			$mode = (string) ( $audits[ $id ]['scoreDisplayMode'] ?? '' );
			if ( in_array( $mode, array( 'notApplicable', 'informative' ), true ) ) {
				continue;
			}

			++$total;

			$score = $audits[ $id ]['score'] ?? null;
			if ( is_numeric( $score ) && (float) $score >= self::PASS_THRESHOLD ) {
				++$passed;
			}
		}

		return array(
			'passed' => $passed,
			'total'  => $total,
		);
	}

	/**
	 * Maps a normalized Lighthouse score (0-1) to a rating slug.
	 *
	 * @param float|null $score Score between 0 and 1, or null when unavailable.
	 * @return string 'pass', 'average', 'fail', or 'not-applicable'.
	 */
	public static function score_to_rating( ?float $score ): string {
		if ( null === $score ) {
			return 'not-applicable';
		}

		return match ( true ) {
			$score >= self::PASS_THRESHOLD    => 'pass',
			$score >= self::AVERAGE_THRESHOLD => 'average',
			default                           => 'fail',
		};
	}

	/**
	 * Backwards-compatible alias for score_to_rating().
	 *
	 * @param float|null $scores Score between 0 and 1, or null when unavailable.
	 * @return string 'pass', 'average', 'fail', or 'not-applicable'.
	 */
	public static function scores_to_rating( ?float $scores ): string {
		return self::score_to_rating( $scores );
	}

	/**
	 * Formats a float for SVG/CSS numeric attributes without trailing zeros or "-0".
	 *
	 * @param float $number Number to format.
	 * @return string
	 */
	public static function format_number( float $number ): string {
		$formatted = rtrim( rtrim( number_format( $number, 3, '.', '' ), '0' ), '.' );

		if ( '' === $formatted || '-0' === $formatted ) {
			return '0';
		}

		return $formatted;
	}

	/**
	 * Computes SVG circle dash geometry for a standard Lighthouse category gauge.
	 *
	 * @param int|null $score  Category score (0-100) or null if unavailable.
	 * @param float    $radius SVG circle radius.
	 * @return array{
	 *     radius: float,
	 *     circumference: float,
	 *     dash: float,
	 *     gap: float,
	 *     dasharray: string,
	 *     rating: string,
	 *     score: int|null,
	 *     has_score: bool,
	 * }
	 */
	public static function calculate_gauge( ?int $score, float $radius = 56.0 ): array {
		$circumference = 2 * M_PI * $radius;

		if ( null === $score ) {
			return array(
				'radius'        => $radius,
				'circumference' => $circumference,
				'dash'          => 0.0,
				'gap'           => $circumference,
				'dasharray'     => '0 ' . self::format_number( $circumference ),
				'rating'        => 'not-applicable',
				'score'         => null,
				'has_score'     => false,
			);
		}

		$clamped = max( 0, min( 100, $score ) );
		$percent = $clamped / 100;
		$dash    = $percent * $circumference;
		$gap     = max( 0.0, $circumference - $dash );

		return array(
			'radius'        => $radius,
			'circumference' => $circumference,
			'dash'          => $dash,
			'gap'           => $gap,
			'dasharray'     => self::format_number( $dash ) . ' ' . self::format_number( $gap ),
			'rating'        => self::score_to_rating( $percent ),
			'score'         => $clamped,
			'has_score'     => true,
		);
	}

	/**
	 * Computes SVG geometry for the Lighthouse "explodey" performance gauge.
	 *
	 * @param float                               $percent      Overall performance score (0-1).
	 * @param array<string, array<string, mixed>> $metrics_data Metrics keyed by audit ID.
	 * @return array{
	 *     stroke_width: float,
	 *     circle_meas: string,
	 *     radius_inner: float,
	 *     radius_outer: float,
	 *     scale_initial: float,
	 *     cover_radius: float,
	 *     stroke_gap: float,
	 *     score: int,
	 *     scores: int,
	 *     gauge_dasharray: string,
	 *     gauge_dashoffset: string,
	 *     under_hover_dasharray: string,
	 *     metrics: array<int, array<string, mixed>>,
	 * }
	 */
	public static function calculate_explodey_gauge( float $percent, array $metrics_data ): array {
		$percent      = max( 0.0, min( 1.0, $percent ) );
		$size_svg     = 128;
		$stroke_width = $size_svg / 32;
		$radius_inner = $size_svg / $stroke_width;
		$stroke_gap   = 0.5 * $stroke_width;
		$radius_outer = $radius_inner + $stroke_gap + $stroke_width;

		$circumference_inner = 2 * M_PI * $radius_inner;
		$end_diff_inner      = acos( 1 - 0.5 * ( ( 0.5 * $stroke_width ) / $radius_inner ) ** 2 ) * $radius_inner;

		$circumference_outer = 2 * M_PI * $radius_outer;
		$end_diff_outer      = acos( 1 - 0.5 * ( ( 0.5 * $stroke_width ) / $radius_outer ) ** 2 ) * $radius_outer;

		$get_metric_arc_length = static function ( float $weighting_pct, bool $is_butt = false ) use ( $circumference_outer, $stroke_gap, $end_diff_outer ): float {
			$linecap_factor = $is_butt ? 0.0 : 2 * $end_diff_outer;

			return max( 0.0, $weighting_pct * $circumference_outer - $stroke_gap - $linecap_factor );
		};

		$radius_text_outer = $radius_outer + $stroke_width;
		$radius_text_inner = $radius_outer - $stroke_width;

		$total_weight = array_sum( self::METRIC_WEIGHTS );
		$offset_adder = 0.25 * $circumference_outer - $end_diff_outer - 0.5 * $stroke_gap;
		$angle_adder  = -0.5 * M_PI;

		$metric_rows = array();
		$i           = 0;

		foreach ( self::METRIC_WEIGHTS as $id => $weight ) {
			$entry         = isset( $metrics_data[ $id ] ) && is_array( $metrics_data[ $id ] ) ? $metrics_data[ $id ] : array();
			$raw_score     = $entry['score'] ?? ( $entry['scores'] ?? null );
			$score         = is_numeric( $raw_score ) ? max( 0.0, min( 1.0, (float) $raw_score ) ) : null;
			$weighting_pct = $weight / $total_weight;

			$metric_length_max   = $get_metric_arc_length( $weighting_pct );
			$metric_percent      = null !== $score ? $score * $weighting_pct : 0.0;
			$metric_length       = $get_metric_arc_length( $metric_percent );
			$metric_offset       = $weighting_pct * $circumference_outer;
			$metric_hover_length = $get_metric_arc_length( $weighting_pct, true );

			$mid_angle = $angle_adder + $weighting_pct * M_PI;
			$cos       = cos( $mid_angle );
			$sin       = sin( $mid_angle );

			$label_anchor = null;
			$value_anchor = null;
			if ( $cos > 0 ) {
				$value_anchor = 'end';
			} elseif ( $cos < 0 ) {
				$label_anchor = 'end';
			} else {
				$label_anchor = 'middle';
				$value_anchor = 'middle';
			}

			$label_baseline = null;
			$value_baseline = null;
			if ( $sin > 0 ) {
				$label_baseline = 'hanging';
			} elseif ( $sin < 0 ) {
				$value_baseline = 'hanging';
			} else {
				$label_baseline = 'middle';
				$value_baseline = 'middle';
			}

			$points = (int) round( $metric_percent * 100 );

			$metric_rows[] = array(
				'id'              => $id,
				'acronym'         => self::METRIC_ACRONYMS[ $id ],
				'rating'          => self::score_to_rating( $score ),
				'offset'          => self::format_number( $offset_adder ),
				'index'           => $i,
				'max_dasharray'   => self::format_number( $metric_length_max ) . ' ' . self::format_number( $circumference_outer - $metric_length_max ),
				'array_style'     => self::format_number( $metric_length ) . ' ' . self::format_number( $circumference_outer - $metric_length ),
				'hover_dasharray' => self::format_number( $metric_hover_length ) . ' ' . self::format_number( $circumference_outer - $metric_hover_length - $end_diff_outer ),
				'points'          => $points,
				'value_text'      => '+' . $points,
				'label_x'         => self::format_number( $radius_text_outer * $cos ),
				'label_y'         => self::format_number( $radius_text_outer * $sin ),
				'value_x'         => self::format_number( $radius_text_inner * $cos ),
				'value_y'         => self::format_number( $radius_text_inner * $sin ),
				'label_anchor'    => $label_anchor,
				'label_baseline'  => $label_baseline,
				'value_anchor'    => $value_anchor,
				'value_baseline'  => $value_baseline,
			);

			$offset_adder -= $metric_offset;
			$angle_adder  += $weighting_pct * 2 * M_PI;
			++$i;
		}

		$under_hover_length = $get_metric_arc_length( 1.0, true );
		$arc_length         = max( 0.0, $percent * $circumference_inner );
		$score_int          = (int) round( $percent * 100 );

		return array(
			'stroke_width'          => $stroke_width,
			'circle_meas'           => number_format( 2 * M_PI, 4, '.', '' ),
			'radius_inner'          => $radius_inner,
			'radius_outer'          => $radius_outer,
			'scale_initial'         => $radius_inner / $radius_outer,
			'cover_radius'          => 0.5 * ( $radius_inner + $radius_outer ),
			'stroke_gap'            => $stroke_gap,
			'score'                 => $score_int,
			'scores'                => $score_int,
			'gauge_dasharray'       => self::format_number( $arc_length ) . ' ' . self::format_number( $circumference_inner - $arc_length ),
			'gauge_dashoffset'      => self::format_number( 0.25 * $circumference_inner - $end_diff_inner ),
			'under_hover_dasharray' => self::format_number( $under_hover_length ) . ' ' . self::format_number( $circumference_outer - $under_hover_length - $end_diff_outer ),
			'metrics'               => $metric_rows,
		);
	}
}
