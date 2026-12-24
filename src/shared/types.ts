import { __ } from '@wordpress/i18n';

export type CategorySlug =
	'performance' | 'accessibility' | 'best-practices' | 'seo';

export type MetricId =
	| 'first-contentful-paint'
	| 'largest-contentful-paint'
	| 'total-blocking-time'
	| 'cumulative-layout-shift'
	| 'speed-index';

export type Rating = 'pass' | 'average' | 'fail' | 'not-applicable';

export type DataSource = 'site' | 'current';

export type Strategy = 'mobile' | 'desktop';

export type GaugeSize = 'small' | 'medium' | 'large';

export type ExpGaugeInitialState = 'expanded' | 'collapsed';

export interface CategoryFraction {
	passed: number;
	total: number;
}

export interface CategoryData {
	score: number | null;
	fraction: CategoryFraction | null;
}

export interface MetricData {
	displayValue: string;
	score: number | null;
	weight: number;
}

export interface EnvironmentData {
	form_factor?: string;
	screen_emulation?: string;
	throttling_method?: string;
	rtt_ms?: number | null;
	throughput_kbps?: number | null;
	cpu_slowdown?: number | null;
	benchmark_index?: number | null;
	network_user_agent?: string;
	host_user_agent?: string;
	axe_version?: string;
}

export interface PagespeedData {
	fetched_at: number | null;
	url: string;
	strategy: Strategy;
	lighthouse_version: string;
	environment: EnvironmentData;
	categories: Record< CategorySlug, CategoryData >;
	metrics: Record< MetricId, MetricData >;
}

export interface PagespeedApiResponse {
	has_data: boolean;
	has_api_key: boolean;
	can_refresh: boolean;
	strategy: Strategy;
	source: DataSource;
	post_id: number;
	data: PagespeedData | null;
}

export interface MetricDefinition {
	id: MetricId;
	title: string;
	acronym: string;
	description: string;
	learnMore: string;
	weight: number;
}

export const METRIC_WEIGHTS: Record< MetricId, number > = {
	'first-contentful-paint': 10,
	'largest-contentful-paint': 25,
	'total-blocking-time': 30,
	'cumulative-layout-shift': 25,
	'speed-index': 10,
};

export const METRIC_ACRONYMS: Record< MetricId, string > = {
	'first-contentful-paint': 'FCP',
	'largest-contentful-paint': 'LCP',
	'total-blocking-time': 'TBT',
	'cumulative-layout-shift': 'CLS',
	'speed-index': 'SI',
};

export const CATEGORY_OPTIONS: Array< {
	label: string;
	value: CategorySlug;
} > = [
	{
		label: __( 'Performance', 'lightblock' ),
		value: 'performance',
	},
	{
		label: __( 'Accessibility', 'lightblock' ),
		value: 'accessibility',
	},
	{
		label: __( 'Best Practices', 'lightblock' ),
		value: 'best-practices',
	},
	{
		label: __( 'SEO', 'lightblock' ),
		value: 'seo',
	},
];

export const DATA_SOURCE_OPTIONS: Array< {
	label: string;
	value: DataSource;
} > = [
	{
		label: __( 'Site home page', 'lightblock' ),
		value: 'site',
	},
	{
		label: __( 'Current post/page (fallback to site home)', 'lightblock' ),
		value: 'current',
	},
];

export const METRIC_DEFINITIONS: MetricDefinition[] = [
	{
		id: 'first-contentful-paint',
		title: __( 'First Contentful Paint', 'lightblock' ),
		acronym: 'FCP',
		description: __(
			'First Contentful Paint marks the time at which the first text or image is painted.',
			'lightblock'
		),
		learnMore:
			'https://developer.chrome.com/docs/lighthouse/performance/first-contentful-paint/',
		weight: 10,
	},
	{
		id: 'largest-contentful-paint',
		title: __( 'Largest Contentful Paint', 'lightblock' ),
		acronym: 'LCP',
		description: __(
			'Largest Contentful Paint marks the time at which the largest text or image is painted.',
			'lightblock'
		),
		learnMore:
			'https://developer.chrome.com/docs/lighthouse/performance/lighthouse-largest-contentful-paint/',
		weight: 25,
	},
	{
		id: 'total-blocking-time',
		title: __( 'Total Blocking Time', 'lightblock' ),
		acronym: 'TBT',
		description: __(
			'Sum of all time periods between FCP and Time to Interactive, when task length exceeded 50ms, expressed in milliseconds.',
			'lightblock'
		),
		learnMore:
			'https://developer.chrome.com/docs/lighthouse/performance/lighthouse-total-blocking-time/',
		weight: 30,
	},
	{
		id: 'cumulative-layout-shift',
		title: __( 'Cumulative Layout Shift', 'lightblock' ),
		acronym: 'CLS',
		description: __(
			'Cumulative Layout Shift measures the movement of visible elements within the viewport.',
			'lightblock'
		),
		learnMore: 'https://web.dev/articles/cls',
		weight: 25,
	},
	{
		id: 'speed-index',
		title: __( 'Speed Index', 'lightblock' ),
		acronym: 'SI',
		description: __(
			'Speed Index shows how quickly the contents of a page are visibly populated.',
			'lightblock'
		),
		learnMore:
			'https://developer.chrome.com/docs/lighthouse/performance/speed-index/',
		weight: 10,
	},
];
