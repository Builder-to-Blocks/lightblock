import type { FormEvent } from 'react';
import { Page } from '@wordpress/admin-ui';
import apiFetch from '@wordpress/api-fetch';
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { chartBar, update } from '@wordpress/icons';
import {
	Badge,
	Button,
	Card,
	CheckboxControl,
	EmptyState,
	InputControl,
	Notice,
	RadioGroupControl,
	Stack,
	Text,
} from '@wordpress/ui';
import { scoreToRating } from '../shared/geometry';
import {
	CATEGORY_OPTIONS,
	METRIC_DEFINITIONS,
	type PagespeedApiResponse,
	type PagespeedData,
	type Rating,
	type Strategy,
} from '../shared/types';

export interface AdminSettingsPayload {
	has_api_key: boolean;
	strategy: Strategy;
	home_url: string;
	data: PagespeedData | null;
}

interface AppNotice {
	intent: 'success' | 'error';
	title: string;
	description: string;
}

interface SettingsAppProps {
	initial: AdminSettingsPayload;
}

function getRatingBadge( rating: Rating ): {
	intent: 'stable' | 'medium' | 'high' | 'none';
	label: string;
} {
	switch ( rating ) {
		case 'pass':
			return {
				intent: 'stable',
				label: __( 'Good', 'lightblock' ),
			};
		case 'average':
			return {
				intent: 'medium',
				label: __( 'Needs improvement', 'lightblock' ),
			};
		case 'fail':
			return {
				intent: 'high',
				label: __( 'Poor', 'lightblock' ),
			};
		default:
			return {
				intent: 'none',
				label: __( 'No data', 'lightblock' ),
			};
	}
}

function extractErrorMessage( err: unknown, fallback: string ): string {
	if (
		typeof err === 'object' &&
		err !== null &&
		'message' in err &&
		typeof ( err as { message: unknown } ).message === 'string'
	) {
		return ( err as { message: string } ).message;
	}
	return fallback;
}

export default function SettingsApp( { initial }: SettingsAppProps ) {
	const [ hasApiKey, setHasApiKey ] = useState< boolean >(
		initial.has_api_key
	);
	const [ apiKeyInput, setApiKeyInput ] = useState< string >( '' );
	const [ clearApiKey, setClearApiKey ] = useState< boolean >( false );
	const [ strategy, setStrategy ] = useState< Strategy >( initial.strategy );
	const [ homeUrl, setHomeUrl ] = useState< string >( initial.home_url );
	const [ reportData, setReportData ] = useState< PagespeedData | null >(
		initial.data
	);
	const [ isSaving, setIsSaving ] = useState< boolean >( false );
	const [ isRefreshing, setIsRefreshing ] = useState< boolean >( false );
	const [ notice, setNotice ] = useState< AppNotice | null >( null );

	const handleSave = async ( event: FormEvent< HTMLFormElement > ) => {
		event.preventDefault();
		setIsSaving( true );
		setNotice( null );

		try {
			const payload = await apiFetch< AdminSettingsPayload >( {
				path: '/lightblock/v1/settings',
				method: 'POST',
				data: {
					api_key: apiKeyInput,
					clear_api_key: clearApiKey,
					strategy,
				},
			} );

			setHasApiKey( payload.has_api_key );
			setStrategy( payload.strategy );
			setHomeUrl( payload.home_url );
			setApiKeyInput( '' );
			setClearApiKey( false );
			setNotice( {
				intent: 'success',
				title: __( 'Settings saved', 'lightblock' ),
				description: __(
					'Your Lightblock configuration has been updated.',
					'lightblock'
				),
			} );
		} catch ( err ) {
			setNotice( {
				intent: 'error',
				title: __( 'Could not save settings', 'lightblock' ),
				description: extractErrorMessage(
					err,
					__( 'An unexpected error occurred.', 'lightblock' )
				),
			} );
		} finally {
			setIsSaving( false );
		}
	};

	const handleRefresh = async () => {
		setIsRefreshing( true );
		setNotice( null );

		try {
			const payload = await apiFetch< PagespeedApiResponse >( {
				path: '/lightblock/v1/refresh',
				method: 'POST',
				data: { strategy },
			} );

			setReportData( payload.data );
			setHasApiKey( payload.has_api_key );

			const perfScore = payload.data?.categories?.performance?.score;
			setNotice( {
				intent: 'success',
				title: __( 'PageSpeed report refreshed', 'lightblock' ),
				description:
					typeof perfScore === 'number'
						? sprintf(
								/* translators: %d: performance score from 0 to 100. */
								__(
									'Performance score: %d/100.',
									'lightblock'
								),
								perfScore
							)
						: __(
								'The site home report cache has been updated.',
								'lightblock'
							),
			} );
		} catch ( err ) {
			setNotice( {
				intent: 'error',
				title: __( 'Refresh failed', 'lightblock' ),
				description: extractErrorMessage(
					err,
					__(
						'Unable to fetch PageSpeed Insights data.',
						'lightblock'
					)
				),
			} );
		} finally {
			setIsRefreshing( false );
		}
	};

	const formattedDate =
		reportData?.fetched_at !== null && reportData?.fetched_at !== undefined
			? new Date( reportData.fetched_at * 1000 ).toLocaleString()
			: null;

	const reportStrategyLabel =
		reportData?.strategy === 'desktop'
			? __( 'Desktop', 'lightblock' )
			: __( 'Mobile', 'lightblock' );

	const strategyItems = [
		{
			label: __( 'Mobile', 'lightblock' ),
			value: 'mobile',
			description: __(
				'Tests the site using the simulated mobile device profile.',
				'lightblock'
			),
		},
		{
			label: __( 'Desktop', 'lightblock' ),
			value: 'desktop',
			description: __(
				'Tests the site using the desktop browser profile.',
				'lightblock'
			),
		},
	];

	return (
		<Page
			title={ __( 'Lightblock', 'lightblock' ) }
			subTitle={ __(
				'Configure Google PageSpeed Insights and monitor your site’s Lighthouse scores.',
				'lightblock'
			) }
			hasPadding
			showSidebarToggle={ false }
		>
			<Stack direction="column" gap="lg">
				<Notice.List>
					{ notice && (
						<Notice.Root intent={ notice.intent }>
							<Notice.Title>{ notice.title }</Notice.Title>
							<Notice.Description>
								{ notice.description }
							</Notice.Description>
							<Notice.CloseIconButton
								onClick={ () => setNotice( null ) }
							/>
						</Notice.Root>
					) }
				</Notice.List>

				<div className="lb-settings-grid">
					<Card.Root>
						<Card.Header>
							<Stack
								direction="row"
								align="center"
								justify="space-between"
								gap="sm"
								wrap="wrap"
							>
								<Card.Title>
									{ __( 'Configuration', 'lightblock' ) }
								</Card.Title>
								<Badge
									intent={ hasApiKey ? 'stable' : 'medium' }
								>
									{ hasApiKey
										? __( 'Configured', 'lightblock' )
										: __( 'Not set', 'lightblock' ) }
								</Badge>
							</Stack>
						</Card.Header>
						<Card.Content>
							<form onSubmit={ handleSave }>
								<Stack direction="column" gap="lg">
									<InputControl
										type="password"
										label={ __(
											'PageSpeed Insights API key',
											'lightblock'
										) }
										value={ apiKeyInput }
										onValueChange={ setApiKeyInput }
										disabled={ clearApiKey || isSaving }
										autoComplete="new-password"
										placeholder={
											hasApiKey
												? __(
														'Leave blank to keep saved key',
														'lightblock'
													)
												: __(
														'Enter Google API key',
														'lightblock'
													)
										}
										description={
											hasApiKey
												? __(
														'For security, the saved key is never sent back to the browser.',
														'lightblock'
													)
												: __(
														'An API key is recommended for reliable PageSpeed Insights refreshes.',
														'lightblock'
													)
										}
									/>

									{ hasApiKey && (
										<CheckboxControl
											label={ __(
												'Remove saved API key',
												'lightblock'
											) }
											checked={ clearApiKey }
											onCheckedChange={ ( checked ) => {
												setClearApiKey( checked );
												if ( checked ) {
													setApiKeyInput( '' );
												}
											} }
											disabled={ isSaving }
										/>
									) }

									<RadioGroupControl
										label={ __(
											'Default strategy',
											'lightblock'
										) }
										description={ __(
											'Choose whether refreshes test the mobile or desktop profile by default.',
											'lightblock'
										) }
										value={ strategy }
										onValueChange={ ( value ) =>
											setStrategy( value as Strategy )
										}
										items={ strategyItems }
										disabled={ isSaving }
									/>

									<Stack
										direction="row"
										gap="sm"
										align="center"
									>
										<Button
											type="submit"
											variant="solid"
											tone="brand"
											loading={ isSaving }
											loadingAnnouncement={ __(
												'Saving settings',
												'lightblock'
											) }
											disabled={
												isSaving || isRefreshing
											}
										>
											{ __(
												'Save settings',
												'lightblock'
											) }
										</Button>
									</Stack>
								</Stack>
							</form>
						</Card.Content>
					</Card.Root>

					<Card.Root>
						<Card.Header>
							<Stack
								direction="row"
								align="center"
								justify="space-between"
								gap="md"
								wrap="wrap"
							>
								<Stack direction="column" gap="xs">
									<Card.Title>
										{ __(
											'Site Home Report',
											'lightblock'
										) }
									</Card.Title>
									<Stack
										direction="row"
										align="center"
										gap="sm"
										wrap="wrap"
									>
										<Text
											variant="body-sm"
											className="lb-admin-muted"
										>
											{ reportData?.url || homeUrl }
										</Text>
										{ reportData && (
											<Badge intent="informational">
												{ reportStrategyLabel }
											</Badge>
										) }
										{ formattedDate && (
											<Text
												variant="body-sm"
												className="lb-admin-muted"
											>
												{ sprintf(
													/* translators: %s: formatted capture date/time. */
													__(
														'Captured %s',
														'lightblock'
													),
													formattedDate
												) }
											</Text>
										) }
									</Stack>
								</Stack>

								<Button
									variant="outline"
									tone="brand"
									onClick={ handleRefresh }
									loading={ isRefreshing }
									loadingAnnouncement={ __(
										'Refreshing PageSpeed data',
										'lightblock'
									) }
									disabled={ isRefreshing || isSaving }
								>
									<Button.Icon icon={ update } />
									{ __(
										'Refresh PageSpeed data',
										'lightblock'
									) }
								</Button>
							</Stack>
						</Card.Header>
						<Card.Content>
							{ ! reportData ? (
								<EmptyState.Root>
									<EmptyState.Icon icon={ chartBar } />
									<EmptyState.Title>
										{ __(
											'No PageSpeed report captured yet',
											'lightblock'
										) }
									</EmptyState.Title>
									<EmptyState.Description>
										{ __(
											'Run a PageSpeed Insights scan to populate Lighthouse scores and Core Web Vitals for your blocks.',
											'lightblock'
										) }
									</EmptyState.Description>
									<EmptyState.Actions>
										<Button
											variant="solid"
											tone="brand"
											onClick={ handleRefresh }
											loading={ isRefreshing }
											loadingAnnouncement={ __(
												'Refreshing PageSpeed data',
												'lightblock'
											) }
											disabled={
												isRefreshing || isSaving
											}
										>
											<Button.Icon icon={ update } />
											{ __(
												'Refresh PageSpeed data',
												'lightblock'
											) }
										</Button>
									</EmptyState.Actions>
								</EmptyState.Root>
							) : (
								<Stack direction="column" gap="xl">
									<Stack direction="column" gap="sm">
										<Text
											variant="heading-sm"
											render={ <h3 /> }
										>
											{ __(
												'Category Scores',
												'lightblock'
											) }
										</Text>
										<table className="lb-report-table">
											<thead>
												<tr>
													<th scope="col">
														{ __(
															'Category',
															'lightblock'
														) }
													</th>
													<th scope="col">
														{ __(
															'Score',
															'lightblock'
														) }
													</th>
													<th scope="col">
														{ __(
															'Rating',
															'lightblock'
														) }
													</th>
												</tr>
											</thead>
											<tbody>
												{ CATEGORY_OPTIONS.map(
													( category ) => {
														const score =
															reportData
																.categories?.[
																category.value
															]?.score ?? null;
														const rating =
															scoreToRating(
																typeof score ===
																	'number'
																	? score /
																			100
																	: null
															);
														const badge =
															getRatingBadge(
																rating
															);

														return (
															<tr
																key={
																	category.value
																}
															>
																<td>
																	{
																		category.label
																	}
																</td>
																<td className="lb-report-value">
																	{ typeof score ===
																	'number'
																		? `${ score }/100`
																		: '—' }
																</td>
																<td>
																	<Badge
																		intent={
																			badge.intent
																		}
																	>
																		{
																			badge.label
																		}
																	</Badge>
																</td>
															</tr>
														);
													}
												) }
											</tbody>
										</table>
									</Stack>

									<Stack direction="column" gap="sm">
										<Text
											variant="heading-sm"
											render={ <h3 /> }
										>
											{ __(
												'Core Performance Metrics',
												'lightblock'
											) }
										</Text>
										<table className="lb-report-table">
											<thead>
												<tr>
													<th scope="col">
														{ __(
															'Metric',
															'lightblock'
														) }
													</th>
													<th scope="col">
														{ __(
															'Value',
															'lightblock'
														) }
													</th>
													<th scope="col">
														{ __(
															'Rating',
															'lightblock'
														) }
													</th>
												</tr>
											</thead>
											<tbody>
												{ METRIC_DEFINITIONS.map(
													( definition ) => {
														const metric =
															reportData
																.metrics?.[
																definition.id
															];
														const display =
															metric?.displayValue &&
															metric.displayValue.trim() !==
																''
																? metric.displayValue
																: '—';
														const rating =
															scoreToRating(
																metric?.score ??
																	null
															);
														const badge =
															getRatingBadge(
																rating
															);

														return (
															<tr
																key={
																	definition.id
																}
															>
																<td>
																	<span className="lb-report-metric-name">
																		{
																			definition.title
																		}
																		<span className="lb-report-metric-acronym">
																			{
																				definition.acronym
																			}
																		</span>
																	</span>
																</td>
																<td className="lb-report-value">
																	{ display }
																</td>
																<td>
																	<Badge
																		intent={
																			badge.intent
																		}
																	>
																		{
																			badge.label
																		}
																	</Badge>
																</td>
															</tr>
														);
													}
												) }
											</tbody>
										</table>
									</Stack>

									{ reportData.lighthouse_version && (
										<Text
											variant="body-sm"
											className="lb-admin-muted"
										>
											{ sprintf(
												/* translators: %s: Lighthouse version string. */
												__(
													'Powered by Lighthouse %s',
													'lightblock'
												),
												reportData.lighthouse_version
											) }
										</Text>
									) }
								</Stack>
							) }
						</Card.Content>
					</Card.Root>
				</div>
			</Stack>
		</Page>
	);
}
