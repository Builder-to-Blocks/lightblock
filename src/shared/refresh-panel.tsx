import {
	Button,
	Notice,
	PanelBody,
	SelectControl,
	Spinner,
} from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';
import type { DataSource } from './types';
import { DATA_SOURCE_OPTIONS } from './types';
import type { UsePagespeedDataResult } from './use-pagespeed-data';

interface RefreshPanelProps {
	source: DataSource;
	onSourceChange: ( source: DataSource ) => void;
	pagespeed: UsePagespeedDataResult;
}

export default function RefreshPanel( {
	source,
	onSourceChange,
	pagespeed,
}: RefreshPanelProps ) {
	const { response, data, isRefreshing, error, statusNotice, refresh } =
		pagespeed;

	const formattedDate =
		data?.fetched_at !== null && data?.fetched_at !== undefined
			? new Date( data.fetched_at * 1000 ).toLocaleDateString()
			: null;

	const strategyLabel =
		data?.strategy === 'desktop'
			? __( 'Desktop', 'lightblock' )
			: __( 'Mobile', 'lightblock' );

	return (
		<PanelBody title={ __( 'PageSpeed Insights', 'lightblock' ) }>
			<SelectControl
				label={ __( 'Data source', 'lightblock' ) }
				value={ source }
				options={ DATA_SOURCE_OPTIONS }
				onChange={ ( value ) => onSourceChange( value as DataSource ) }
				help={
					source === 'current'
						? __(
								'Uses this post’s cached report when available, falling back to the site home report.',
								'lightblock'
							)
						: __(
								'Uses the site home page cached report across every block.',
								'lightblock'
							)
				}
			/>

			{ formattedDate ? (
				<p>
					{ sprintf(
						/* translators: 1: date string, 2: strategy label (Mobile or Desktop). */
						__( 'Last captured: %1$s (%2$s)', 'lightblock' ),
						formattedDate,
						strategyLabel
					) }
				</p>
			) : (
				<p>
					{ __(
						'No cached PageSpeed report found yet.',
						'lightblock'
					) }
				</p>
			) }

			{ response && ! response.has_api_key && (
				<Notice status="warning" isDismissible={ false }>
					{ __(
						'No API key configured. Add one in Settings → Lightblock for reliable refreshes.',
						'lightblock'
					) }
				</Notice>
			) }

			{ error && (
				<Notice status="error" isDismissible={ false }>
					{ error }
				</Notice>
			) }

			{ response?.can_refresh && (
				<>
					<div
						style={ {
							display: 'flex',
							alignItems: 'center',
							gap: '8px',
							marginTop: '12px',
						} }
					>
						<Button
							variant="secondary"
							onClick={ refresh }
							disabled={ isRefreshing }
						>
							{ isRefreshing
								? __( 'Refreshing…', 'lightblock' )
								: __( 'Refresh PageSpeed data', 'lightblock' ) }
						</Button>
						{ isRefreshing && <Spinner /> }
					</div>
					{ statusNotice && (
						<div style={ { marginTop: '12px' } }>
							<Notice
								status={ statusNotice.type }
								isDismissible={ false }
							>
								{ statusNotice.message }
							</Notice>
						</div>
					) }
				</>
			) }
		</PanelBody>
	);
}
