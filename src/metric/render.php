<?php
/**
 * Server-side render template for the Lightblock Metric block.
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

$lightblock_title             = isset( $attributes['title'] ) ? (string) $attributes['title'] : __( 'Metrics', 'lightblock' );
$lightblock_show_descriptions = ! empty( $attributes['showDescriptions'] );
$lightblock_show_meta         = array_key_exists( 'showMeta', $attributes ) ? (bool) $attributes['showMeta'] : true;

$lightblock_grid_id          = wp_unique_id( 'lb-metrics-grid-' );
$lightblock_metric_defs      = Lightblock_Blocks::get_metric_definitions();
$lightblock_meta_items       = $lightblock_show_meta ? Lightblock_Blocks::get_meta_items( $lightblock_data ) : array();
$lightblock_expand_label     = __( 'Expand view', 'lightblock' );
$lightblock_collapse_label   = __( 'Collapse view', 'lightblock' );
$lightblock_initial_btn_text = $lightblock_show_descriptions ? $lightblock_collapse_label : $lightblock_expand_label;
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'lb-root' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core. ?>>
	<div class="lb-metric-block">
		<div class="lb-metric-header">
			<?php if ( '' !== trim( $lightblock_title ) ) : ?>
				<h2 class="lb-metric-heading"><?php echo esc_html( $lightblock_title ); ?></h2>
			<?php endif; ?>
			<button
				type="button"
				class="lb-metrics-toggle"
				aria-expanded="<?php echo $lightblock_show_descriptions ? 'true' : 'false'; ?>"
				aria-controls="<?php echo esc_attr( $lightblock_grid_id ); ?>"
				data-label-expand="<?php echo esc_attr( $lightblock_expand_label ); ?>"
				data-label-collapse="<?php echo esc_attr( $lightblock_collapse_label ); ?>"
			>
				<?php echo esc_html( $lightblock_initial_btn_text ); ?>
			</button>
		</div>

		<div id="<?php echo esc_attr( $lightblock_grid_id ); ?>" class="lb-metrics-grid<?php echo $lightblock_show_descriptions ? ' is-expanded' : ''; ?>">
			<?php foreach ( $lightblock_metric_defs as $lightblock_metric_id => $lightblock_definition ) : ?>
				<?php
				$lightblock_metric    = $lightblock_data['metrics'][ $lightblock_metric_id ] ?? null;
				$lightblock_raw_score = isset( $lightblock_metric['score'] ) && is_numeric( $lightblock_metric['score'] ) ? (float) $lightblock_metric['score'] : null;
				$lightblock_rating    = Lightblock_Pagespeed_Api::score_to_rating( $lightblock_raw_score );
				$lightblock_value     = isset( $lightblock_metric['displayValue'] ) && '' !== (string) $lightblock_metric['displayValue']
					? (string) $lightblock_metric['displayValue']
					: '—';
				?>
				<div class="lb-metric-item is-<?php echo esc_attr( $lightblock_rating ); ?>">
					<div class="lb-metric-inner">
						<span class="lb-metric-icon" aria-hidden="true"></span>
						<span class="lb-metric-title"><?php echo esc_html( $lightblock_definition['title'] ); ?></span>
						<div class="lb-metric-value">
							<span><?php echo esc_html( $lightblock_value ); ?></span>
							<span class="lb-visually-hidden"> (<?php echo esc_html( Lightblock_Blocks::get_rating_label( $lightblock_rating ) ); ?>)</span>
						</div>
						<div class="lb-metric-description">
							<span>
								<?php echo esc_html( $lightblock_definition['description'] ); ?>
								<a rel="noopener noreferrer" target="_blank" href="<?php echo esc_url( $lightblock_definition['learn_more'] ); ?>">
									<?php
									printf(
										/* translators: %s: metric title, e.g. "First Contentful Paint". */
										esc_html__( 'Learn more about the %s metric', 'lightblock' ),
										esc_html( $lightblock_definition['title'] )
									);
									?>
								</a>.
							</span>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<?php if ( $lightblock_show_meta && ! empty( $lightblock_meta_items ) ) : ?>
			<ul class="lb-meta-list" role="list">
				<?php foreach ( $lightblock_meta_items as $lightblock_item ) : ?>
					<li class="lb-meta-item">
						<?php echo wp_kses( Lightblock_Blocks::render_meta_icon( $lightblock_item['icon'] ), Lightblock_Blocks::get_allowed_svg_html() ); ?>
						<?php if ( '' !== $lightblock_item['tooltip'] ) : ?>
							<?php $lightblock_tooltip_id = wp_unique_id( 'lb-metric-tip-' ); ?>
							<button
								type="button"
								class="lb-meta-trigger"
								popovertarget="<?php echo esc_attr( $lightblock_tooltip_id ); ?>"
								aria-expanded="false"
							>
								<?php echo esc_html( $lightblock_item['label'] ); ?>
							</button>
							<div
								id="<?php echo esc_attr( $lightblock_tooltip_id ); ?>"
								class="lb-tooltip"
								popover="auto"
								role="tooltip"
							><?php echo esc_html( $lightblock_item['tooltip'] ); ?></div>
						<?php else : ?>
							<span><?php echo esc_html( $lightblock_item['label'] ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
</div>
