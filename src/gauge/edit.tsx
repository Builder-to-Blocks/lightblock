import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import type { BlockEditProps } from '@wordpress/blocks';
import { PanelBody, SelectControl, ToggleControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import './editor.scss';
import type { GaugeAttributes } from './index';
import { calculateGauge } from '../shared/geometry';
import RefreshPanel from '../shared/refresh-panel';
import { CATEGORY_OPTIONS } from '../shared/types';
import type { CategorySlug, GaugeSize } from '../shared/types';
import { usePagespeedData } from '../shared/use-pagespeed-data';

const SIZE_OPTIONS: Array< { label: string; value: GaugeSize } > = [
	{ label: __( 'Small', 'lightblock' ), value: 'small' },
	{ label: __( 'Medium', 'lightblock' ), value: 'medium' },
	{ label: __( 'Large', 'lightblock' ), value: 'large' },
];

export default function Edit( {
	attributes,
	setAttributes,
}: BlockEditProps< GaugeAttributes > ) {
	const { category, source, size, showLabel } = attributes;
	const pagespeed = usePagespeedData( source );

	const rawScore = pagespeed.data?.categories?.[ category ]?.score ?? null;
	const gauge = calculateGauge( rawScore );
	const categoryLabel =
		CATEGORY_OPTIONS.find( ( option ) => option.value === category )
			?.label ?? __( 'Performance', 'lightblock' );

	const blockProps = useBlockProps( {
		className: 'lb-root',
	} );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Gauge settings', 'lightblock' ) }>
					<SelectControl
						label={ __( 'Category', 'lightblock' ) }
						value={ category }
						options={ CATEGORY_OPTIONS }
						onChange={ ( value ) =>
							setAttributes( {
								category: value as CategorySlug,
							} )
						}
					/>
					<SelectControl
						label={ __( 'Size', 'lightblock' ) }
						value={ size }
						options={ SIZE_OPTIONS }
						onChange={ ( value ) =>
							setAttributes( { size: value as GaugeSize } )
						}
					/>
					<ToggleControl
						label={ __( 'Show category label', 'lightblock' ) }
						checked={ showLabel }
						onChange={ ( value ) =>
							setAttributes( { showLabel: value } )
						}
					/>
				</PanelBody>
				<RefreshPanel
					source={ source }
					onSourceChange={ ( value ) =>
						setAttributes( { source: value } )
					}
					pagespeed={ pagespeed }
				/>
			</InspectorControls>

			<div { ...blockProps }>
				<div
					className={ `lb-gauge-wrapper is-size-${ size } is-${ gauge.rating }` }
				>
					<div className="lb-gauge-svg-wrapper">
						<svg
							viewBox="0 0 120 120"
							className="lb-gauge"
							aria-hidden="true"
							focusable="false"
						>
							<circle
								className="lb-gauge-base"
								r={ gauge.radius }
								cx="60"
								cy="60"
								strokeWidth="8"
							/>
							{ gauge.hasScore && (
								<circle
									className="lb-gauge-arc"
									r={ gauge.radius }
									cx="60"
									cy="60"
									strokeWidth="8"
									style={ {
										strokeDasharray: gauge.dasharray,
									} }
								/>
							) }
						</svg>
						<div className="lb-gauge-percentage">
							{ gauge.hasScore ? String( gauge.score ) : '—' }
						</div>
					</div>
					{ showLabel && (
						<div className="lb-gauge-label">{ categoryLabel }</div>
					) }
				</div>
			</div>
		</>
	);
}
