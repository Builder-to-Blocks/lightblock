import type { CSSProperties } from 'react';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import type { BlockEditProps } from '@wordpress/blocks';
import { PanelBody, SelectControl, ToggleControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import './editor.scss';
import type { ExpGaugeAttributes } from './index';
import { calculateExplodeyGauge, scoreToRating } from '../shared/geometry';
import RefreshPanel from '../shared/refresh-panel';
import type { ExpGaugeInitialState } from '../shared/types';
import { usePagespeedData } from '../shared/use-pagespeed-data';

const STATE_OPTIONS: Array< {
	label: string;
	value: ExpGaugeInitialState;
} > = [
	{ label: __( 'Expanded', 'lightblock' ), value: 'expanded' },
	{ label: __( 'Collapsed', 'lightblock' ), value: 'collapsed' },
];

export default function Edit( {
	attributes,
	setAttributes,
}: BlockEditProps< ExpGaugeAttributes > ) {
	const { source, initialState, showLabel } = attributes;
	const pagespeed = usePagespeedData( source );

	const perfScore = pagespeed.data?.categories?.performance?.score ?? null;
	const hasScore = typeof perfScore === 'number';
	const rating = hasScore
		? scoreToRating( perfScore / 100 )
		: 'not-applicable';
	const gauge = hasScore
		? calculateExplodeyGauge(
				perfScore / 100,
				pagespeed.data?.metrics ?? {}
			)
		: null;

	const blockProps = useBlockProps( {
		className: 'lb-root',
	} );

	const svgStyle = gauge
		? ( {
				'--lb-exp-stroke-width': `${ gauge.strokeWidth }px`,
				'--lb-exp-circle-meas': gauge.circleMeas,
				'--lb-exp-radius': `${ gauge.radiusInner }px`,
			} as CSSProperties )
		: ( {
				'--lb-exp-stroke-width': '4px',
				'--lb-exp-circle-meas': '6.2832',
				'--lb-exp-radius': '32px',
			} as CSSProperties );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Exp Gauge settings', 'lightblock' ) }>
					<SelectControl
						label={ __( 'Initial state', 'lightblock' ) }
						value={ initialState }
						options={ STATE_OPTIONS }
						onChange={ ( value ) =>
							setAttributes( {
								initialState: value as ExpGaugeInitialState,
							} )
						}
						help={ __(
							'Expanded shows all weighted metric arcs by default. Collapsed reveals them on hover or focus.',
							'lightblock'
						) }
					/>
					<ToggleControl
						label={ __( 'Show label', 'lightblock' ) }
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
				<div className={ `lb-exp-gauge-wrapper is-${ rating }` }>
					<svg
						className={ `lb-exp-gauge${
							hasScore && initialState === 'expanded'
								? ' is-expanded'
								: ''
						}` }
						viewBox="-64 -64 128 128"
						style={ svgStyle }
						aria-hidden="true"
						focusable="false"
					>
						<g className="lb-exp-gauge-inner">
							<circle className="lb-exp-gauge-bg" />
							<circle className="lb-exp-gauge-base lb-exp-gauge-faded" />
							{ gauge && (
								<circle
									className="lb-exp-gauge-arc"
									strokeDasharray={ gauge.gaugeDasharray }
									strokeDashoffset={ gauge.gaugeDashoffset }
								/>
							) }
							<text className="lb-exp-gauge-percentage">
								{ gauge ? String( gauge.score ) : '—' }
							</text>
						</g>
						{ gauge && (
							<g
								className="lb-exp-gauge-outer"
								style={
									{
										'--lb-exp-scale-initial':
											gauge.scaleInitial,
										'--lb-exp-radius': `${ gauge.radiusOuter }px`,
									} as CSSProperties
								}
							>
								<circle
									className="lb-exp-gauge-arc lb-exp-gauge-arc-metric lb-exp-gauge-hovertarget lb-exp-gauge-underhovertarget"
									strokeDasharray={
										gauge.underHoverDasharray
									}
								/>
								<circle
									className="lb-exp-cover"
									strokeWidth={ gauge.strokeGap }
									style={
										{
											'--lb-exp-radius': `${ gauge.coverRadius }px`,
										} as CSSProperties
									}
								/>
								{ gauge.metrics.map( ( metric ) => (
									<g
										key={ metric.id }
										className={ `lb-exp-metric is-${ metric.rating }` }
										style={
											{
												'--lb-metric-offset':
													metric.offset,
												'--lb-metric-index':
													metric.index,
											} as CSSProperties
										}
									>
										<circle
											className="lb-exp-gauge-arc lb-exp-gauge-arc-metric lb-exp-gauge-faded"
											strokeDasharray={
												metric.maxDasharray
											}
										/>
										<circle
											className="lb-exp-gauge-arc lb-exp-gauge-arc-metric lb-exp-gauge-miniarc"
											style={
												{
													'--lb-metric-array':
														metric.arrayStyle,
												} as CSSProperties
											}
										/>
										<circle
											className="lb-exp-gauge-arc lb-exp-gauge-arc-metric lb-exp-gauge-hovertarget"
											strokeDasharray={
												metric.hoverDasharray
											}
										/>
										<text
											className="lb-exp-metric-label"
											textAnchor={ metric.labelAnchor }
											dominantBaseline={
												metric.labelBaseline
											}
											x={ metric.labelX }
											y={ metric.labelY }
										>
											{ metric.acronym }
										</text>
										<text
											className="lb-exp-metric-value"
											textAnchor={ metric.valueAnchor }
											dominantBaseline={
												metric.valueBaseline
											}
											x={ metric.valueX }
											y={ metric.valueY }
										>
											{ metric.valueText }
										</text>
									</g>
								) ) }
							</g>
						) }
						{ showLabel && (
							<text
								className="lb-exp-gauge-label"
								textAnchor="middle"
								x="0"
								y="60"
							>
								{ __( 'Performance', 'lightblock' ) }
							</text>
						) }
					</svg>
				</div>
			</div>
		</>
	);
}
