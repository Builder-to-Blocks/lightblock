<?php
/**
 * Server-side render template for the Lightblock Exp Gauge block.
 *
 * @var array<string, mixed> $attributes Block attributes.
 * @var string               $content    Block default content.
 * @var WP_Block             $block      Block instance.
 *
 * @package Lightblock
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$lightblock_post_id = get_the_ID();
$lightblock_data    = Lightblock_Pagespeed_Api::get_data_for_block( $attributes, $lightblock_post_id ? (int) $lightblock_post_id : null );

$lightblock_initial_state = isset( $attributes['initialState'] ) && 'collapsed' === $attributes['initialState']
	? 'collapsed'
	: 'expanded';
$lightblock_show_label    = array_key_exists( 'showLabel', $attributes ) ? (bool) $attributes['showLabel'] : true;

$lightblock_raw_score = $lightblock_data['categories']['performance']['score'] ?? null;
$lightblock_has_score = is_numeric( $lightblock_raw_score );
$lightblock_rating    = 'not-applicable';
$lightblock_gauge     = null;
$lightblock_label     = Lightblock_Blocks::get_category_label( 'performance' );
$lightblock_defs      = Lightblock_Blocks::get_metric_definitions();

if ( $lightblock_has_score ) {
	$lightblock_percent = max( 0.0, min( 1.0, (float) $lightblock_raw_score / 100 ) );
	$lightblock_rating  = Lightblock_Pagespeed_Api::score_to_rating( $lightblock_percent );
	$lightblock_gauge   = Lightblock_Pagespeed_Api::calculate_explodey_gauge( $lightblock_percent, $lightblock_data['metrics'] ?? array() );
}

$lightblock_svg_classes = 'lb-exp-gauge';
if ( $lightblock_gauge && 'expanded' === $lightblock_initial_state ) {
	$lightblock_svg_classes .= ' is-expanded';
}

$lightblock_svg_style = $lightblock_gauge
	? sprintf(
		'--lb-exp-stroke-width: %spx; --lb-exp-circle-meas: %s; --lb-exp-radius: %spx;',
		Lightblock_Pagespeed_Api::format_number( (float) $lightblock_gauge['stroke_width'] ),
		$lightblock_gauge['circle_meas'],
		Lightblock_Pagespeed_Api::format_number( (float) $lightblock_gauge['radius_inner'] )
	)
	: '--lb-exp-stroke-width: 4px; --lb-exp-circle-meas: 6.2832; --lb-exp-radius: 32px;';

$lightblock_svg_label = $lightblock_gauge
	? sprintf(
		/* translators: 1: Performance score 0-100, 2: rating label. */
		__( 'Performance score: %1$d out of 100 (%2$s)', 'lightblock' ),
		$lightblock_gauge['score'],
		Lightblock_Blocks::get_rating_label( $lightblock_rating )
	)
	: __( 'Performance score: No data available', 'lightblock' );
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'lb-root' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core. ?>>
	<div class="lb-exp-gauge-wrapper is-<?php echo esc_attr( $lightblock_rating ); ?>">
		<svg
			class="<?php echo esc_attr( $lightblock_svg_classes ); ?>"
			viewBox="-64 -64 128 128"
			style="<?php echo esc_attr( $lightblock_svg_style ); ?>"
			role="group"
			aria-label="<?php echo esc_attr( $lightblock_svg_label ); ?>"
			data-initial-state="<?php echo esc_attr( $lightblock_initial_state ); ?>"
		>
			<g
				class="lb-exp-gauge-inner"
				<?php if ( $lightblock_gauge ) : ?>
					tabindex="0"
					role="button"
					aria-expanded="<?php echo 'expanded' === $lightblock_initial_state ? 'true' : 'false'; ?>"
					aria-label="<?php echo esc_attr( $lightblock_svg_label . '. ' . __( 'Toggle metric breakdown', 'lightblock' ) ); ?>"
				<?php endif; ?>
			>
				<circle class="lb-exp-gauge-bg" aria-hidden="true"></circle>
				<circle class="lb-exp-gauge-base lb-exp-gauge-faded" aria-hidden="true"></circle>
				<?php if ( $lightblock_gauge ) : ?>
					<circle
						class="lb-exp-gauge-arc"
						stroke-dasharray="<?php echo esc_attr( $lightblock_gauge['gauge_dasharray'] ); ?>"
						stroke-dashoffset="<?php echo esc_attr( $lightblock_gauge['gauge_dashoffset'] ); ?>"
						aria-hidden="true"
					></circle>
				<?php endif; ?>
				<text class="lb-exp-gauge-percentage" aria-hidden="true"><?php echo esc_html( $lightblock_gauge ? (string) $lightblock_gauge['score'] : '—' ); ?></text>
			</g>

			<?php if ( $lightblock_gauge ) : ?>
				<g
					class="lb-exp-gauge-outer"
					style="<?php echo esc_attr( sprintf( '--lb-exp-scale-initial: %s; --lb-exp-radius: %spx;', Lightblock_Pagespeed_Api::format_number( (float) $lightblock_gauge['scale_initial'] ), Lightblock_Pagespeed_Api::format_number( (float) $lightblock_gauge['radius_outer'] ) ) ); ?>"
				>
					<circle
						class="lb-exp-gauge-arc lb-exp-gauge-arc-metric lb-exp-gauge-hovertarget lb-exp-gauge-underhovertarget"
						stroke-dasharray="<?php echo esc_attr( $lightblock_gauge['under_hover_dasharray'] ); ?>"
						aria-hidden="true"
					></circle>
					<circle
						class="lb-exp-cover"
						stroke-width="<?php echo esc_attr( Lightblock_Pagespeed_Api::format_number( (float) $lightblock_gauge['stroke_gap'] ) ); ?>"
						style="<?php echo esc_attr( '--lb-exp-radius: ' . Lightblock_Pagespeed_Api::format_number( (float) $lightblock_gauge['cover_radius'] ) . 'px;' ); ?>"
						aria-hidden="true"
					></circle>
					<?php foreach ( $lightblock_gauge['metrics'] as $lightblock_metric ) : ?>
						<?php
						$lightblock_metric_title = $lightblock_defs[ $lightblock_metric['id'] ]['title'] ?? $lightblock_metric['acronym'];
						$lightblock_metric_aria  = sprintf(
							/* translators: 1: full metric title, 2: score contribution points, 3: rating label. */
							__( '%1$s: %2$s points (%3$s)', 'lightblock' ),
							$lightblock_metric_title,
							$lightblock_metric['value_text'],
							Lightblock_Blocks::get_rating_label( $lightblock_metric['rating'] )
						);
						?>
						<g
							class="lb-exp-metric is-<?php echo esc_attr( $lightblock_metric['rating'] ); ?>"
							tabindex="0"
							role="button"
							aria-label="<?php echo esc_attr( $lightblock_metric_aria ); ?>"
							data-rating="<?php echo esc_attr( $lightblock_metric['rating'] ); ?>"
							style="<?php echo esc_attr( sprintf( '--lb-metric-offset: %s; --lb-metric-index: %d;', $lightblock_metric['offset'], (int) $lightblock_metric['index'] ) ); ?>"
						>
							<circle class="lb-exp-gauge-arc lb-exp-gauge-arc-metric lb-exp-gauge-faded" stroke-dasharray="<?php echo esc_attr( $lightblock_metric['max_dasharray'] ); ?>" aria-hidden="true"></circle>
							<circle class="lb-exp-gauge-arc lb-exp-gauge-arc-metric lb-exp-gauge-miniarc" style="<?php echo esc_attr( '--lb-metric-array: ' . $lightblock_metric['array_style'] . ';' ); ?>" aria-hidden="true"></circle>
							<circle class="lb-exp-gauge-arc lb-exp-gauge-arc-metric lb-exp-gauge-hovertarget" stroke-dasharray="<?php echo esc_attr( $lightblock_metric['hover_dasharray'] ); ?>" aria-hidden="true"></circle>
							<text
								class="lb-exp-metric-label"
								aria-hidden="true"
								<?php if ( ! empty( $lightblock_metric['label_anchor'] ) ) : ?>
									text-anchor="<?php echo esc_attr( $lightblock_metric['label_anchor'] ); ?>"
								<?php endif; ?>
								<?php if ( ! empty( $lightblock_metric['label_baseline'] ) ) : ?>
									dominant-baseline="<?php echo esc_attr( $lightblock_metric['label_baseline'] ); ?>"
								<?php endif; ?>
								x="<?php echo esc_attr( $lightblock_metric['label_x'] ); ?>"
								y="<?php echo esc_attr( $lightblock_metric['label_y'] ); ?>"
							><?php echo esc_html( $lightblock_metric['acronym'] ); ?></text>
							<text
								class="lb-exp-metric-value"
								aria-hidden="true"
								<?php if ( ! empty( $lightblock_metric['value_anchor'] ) ) : ?>
									text-anchor="<?php echo esc_attr( $lightblock_metric['value_anchor'] ); ?>"
								<?php endif; ?>
								<?php if ( ! empty( $lightblock_metric['value_baseline'] ) ) : ?>
									dominant-baseline="<?php echo esc_attr( $lightblock_metric['value_baseline'] ); ?>"
								<?php endif; ?>
								x="<?php echo esc_attr( $lightblock_metric['value_x'] ); ?>"
								y="<?php echo esc_attr( $lightblock_metric['value_y'] ); ?>"
							><?php echo esc_html( $lightblock_metric['value_text'] ); ?></text>
						</g>
					<?php endforeach; ?>
				</g>
			<?php endif; ?>

			<?php if ( $lightblock_show_label ) : ?>
				<text class="lb-exp-gauge-label" text-anchor="middle" x="0" y="60" aria-hidden="true"><?php echo esc_html( $lightblock_label ); ?></text>
			<?php endif; ?>
		</svg>
		<?php if ( ! $lightblock_gauge ) : ?>
			<span class="lb-visually-hidden"><?php esc_html_e( 'No PageSpeed report captured yet.', 'lightblock' ); ?></span>
		<?php endif; ?>
	</div>
</div>
