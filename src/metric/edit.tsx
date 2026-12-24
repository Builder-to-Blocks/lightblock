import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import type { BlockEditProps } from '@wordpress/blocks';
import { PanelBody, TextControl, ToggleControl } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import './editor.scss';
import type { MetricAttributes } from './index';
import { scoreToRating } from '../shared/geometry';
import RefreshPanel from '../shared/refresh-panel';
import { METRIC_DEFINITIONS } from '../shared/types';
import { usePagespeedData } from '../shared/use-pagespeed-data';

export default function Edit( {
	attributes,
	setAttributes,
}: BlockEditProps< MetricAttributes > ) {
	const { title, source, showDescriptions, showMeta } = attributes;
	const pagespeed = usePagespeedData( source );
	const [ previewExpanded, setPreviewExpanded ] =
		useState< boolean >( showDescriptions );

	const isExpanded = previewExpanded;
	const blockProps = useBlockProps( {
		className: 'lb-root',
	} );

	const formattedDate =
		pagespeed.data?.fetched_at !== null &&
		pagespeed.data?.fetched_at !== undefined
			? new Date( pagespeed.data.fetched_at * 1000 ).toLocaleDateString()
			: null;

	const strategyLabel =
		pagespeed.data?.strategy === 'desktop'
			? __( 'Emulated Desktop', 'lightblock' )
			: __( 'Emulated Mobile', 'lightblock' );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Metric settings', 'lightblock' ) }>
					<TextControl
						label={ __( 'Heading', 'lightblock' ) }
						value={ title }
						onChange={ ( value ) =>
							setAttributes( { title: value } )
						}
						placeholder={ __( 'Metrics', 'lightblock' ) }
					/>
					<ToggleControl
						label={ __(
							'Expand descriptions by default',
							'lightblock'
						) }
						checked={ showDescriptions }
						onChange={ ( value ) => {
							setAttributes( { showDescriptions: value } );
							setPreviewExpanded( value );
						} }
					/>
					<ToggleControl
						label={ __( 'Show capture metadata', 'lightblock' ) }
						checked={ showMeta }
						onChange={ ( value ) =>
							setAttributes( { showMeta: value } )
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
				<div className="lb-metric-block">
					<div className="lb-metric-header">
						{ title && (
							<h2 className="lb-metric-heading">{ title }</h2>
						) }
						<button
							type="button"
							className="lb-metrics-toggle"
							aria-expanded={ isExpanded }
							onClick={ () => setPreviewExpanded( ! isExpanded ) }
						>
							{ isExpanded
								? __( 'Collapse view', 'lightblock' )
								: __( 'Expand view', 'lightblock' ) }
						</button>
					</div>

					<div
						className={ `lb-metrics-grid${
							isExpanded ? ' is-expanded' : ''
						}` }
					>
						{ METRIC_DEFINITIONS.map( ( definition ) => {
							const metric =
								pagespeed.data?.metrics?.[ definition.id ];
							const rating = scoreToRating(
								metric?.score ?? null
							);
							const displayValue =
								metric?.displayValue &&
								metric.displayValue.trim() !== ''
									? metric.displayValue
									: '—';

							return (
								<div
									key={ definition.id }
									className={ `lb-metric-item is-${ rating }` }
								>
									<div className="lb-metric-inner">
										<span
											className="lb-metric-icon"
											aria-hidden="true"
										/>
										<span className="lb-metric-title">
											{ definition.title }
										</span>
										<div className="lb-metric-value">
											{ displayValue }
										</div>
										<div className="lb-metric-description">
											{ definition.description }
										</div>
									</div>
								</div>
							);
						} ) }
					</div>

					{ showMeta && (
						<ul className="lb-meta-list">
							<li className="lb-meta-item">
								<span>
									{ formattedDate
										? sprintf(
												/* translators: %s: formatted capture date. */
												__(
													'Captured on %s',
													'lightblock'
												),
												formattedDate
											)
										: __(
												'No PageSpeed report captured yet.',
												'lightblock'
											) }
								</span>
							</li>
							{ pagespeed.data && (
								<>
									<li className="lb-meta-item">
										<span>{ strategyLabel }</span>
									</li>
									<li className="lb-meta-item">
										<span>
											{ __(
												'Single page session',
												'lightblock'
											) }
										</span>
									</li>
									<li className="lb-meta-item">
										<span>
											{ __(
												'Initial page load',
												'lightblock'
											) }
										</span>
									</li>
									{ pagespeed.data.lighthouse_version && (
										<li className="lb-meta-item">
											<span>
												{ `Lighthouse ${ pagespeed.data.lighthouse_version }` }
											</span>
										</li>
									) }
								</>
							) }
						</ul>
					) }
				</div>
			</div>
		</>
	);
}
