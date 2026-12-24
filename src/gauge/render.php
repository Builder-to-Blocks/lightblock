<?php
/**
 * Server-side render template for the Lightblock Gauge block.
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

$lightblock_category = isset( $attributes['category'] ) ? (string) $attributes['category'] : 'performance';
if ( ! array_key_exists( $lightblock_category, Lightblock_Pagespeed_Api::CATEGORIES ) ) {
	$lightblock_category = 'performance';
}

$lightblock_size = isset( $attributes['size'] ) ? (string) $attributes['size'] : 'medium';
if ( ! in_array( $lightblock_size, array( 'small', 'medium', 'large' ), true ) ) {
	$lightblock_size = 'medium';
}

$lightblock_show_label = array_key_exists( 'showLabel', $attributes ) ? (bool) $attributes['showLabel'] : true;
$lightblock_raw_score  = $lightblock_data['categories'][ $lightblock_category ]['score'] ?? null;
$lightblock_score      = is_numeric( $lightblock_raw_score ) ? (int) $lightblock_raw_score : null;
$lightblock_gauge      = Lightblock_Pagespeed_Api::calculate_gauge( $lightblock_score );
$lightblock_label      = Lightblock_Blocks::get_category_label( $lightblock_category );
$lightblock_rating_lbl = Lightblock_Blocks::get_rating_label( $lightblock_gauge['rating'] );

$lightblock_wrapper_classes = sprintf(
	'lb-gauge-wrapper is-size-%s is-%s',
	$lightblock_size,
	$lightblock_gauge['rating']
);
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'lb-root' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core. ?>>
	<div class="<?php echo esc_attr( $lightblock_wrapper_classes ); ?>">
		<div class="lb-gauge-svg-wrapper">
			<svg viewBox="0 0 120 120" class="lb-gauge" aria-hidden="true" focusable="false">
				<circle class="lb-gauge-base" r="<?php echo esc_attr( (string) $lightblock_gauge['radius'] ); ?>" cx="60" cy="60" stroke-width="8"></circle>
				<?php if ( $lightblock_gauge['has_score'] ) : ?>
					<circle class="lb-gauge-arc" r="<?php echo esc_attr( (string) $lightblock_gauge['radius'] ); ?>" cx="60" cy="60" stroke-width="8" style="stroke-dasharray: <?php echo esc_attr( $lightblock_gauge['dasharray'] ); ?>;"></circle>
				<?php endif; ?>
			</svg>
			<div class="lb-gauge-percentage">
				<?php if ( $lightblock_gauge['has_score'] ) : ?>
					<span><?php echo esc_html( (string) $lightblock_gauge['score'] ); ?></span>
					<span class="lb-visually-hidden">
						<?php
						printf(
							/* translators: %s: rating label such as Good, Needs improvement, or Poor. */
							esc_html__( ' out of 100 (%s)', 'lightblock' ),
							esc_html( $lightblock_rating_lbl )
						);
						?>
					</span>
				<?php else : ?>
					<span aria-hidden="true">—</span>
					<span class="lb-visually-hidden"><?php esc_html_e( 'No data available', 'lightblock' ); ?></span>
				<?php endif; ?>
			</div>
		</div>
		<div class="<?php echo $lightblock_show_label ? 'lb-gauge-label' : 'lb-visually-hidden'; ?>">
			<?php echo esc_html( $lightblock_label ); ?>
		</div>
	</div>
</div>
