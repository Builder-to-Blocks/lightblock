import type { MetricData, MetricId, Rating } from './types';
import { METRIC_ACRONYMS, METRIC_WEIGHTS } from './types';

export const PASS_THRESHOLD = 0.9;
export const AVERAGE_THRESHOLD = 0.5;

export function scoreToRating( score: number | null | undefined ): Rating {
	if ( score === null || score === undefined || Number.isNaN( score ) ) {
		return 'not-applicable';
	}
	if ( score >= PASS_THRESHOLD ) {
		return 'pass';
	}
	if ( score >= AVERAGE_THRESHOLD ) {
		return 'average';
	}
	return 'fail';
}

export function formatNumber( value: number ): string {
	const fixed = value.toFixed( 3 );
	const trimmed = fixed.replace( /\.?0+$/, '' );
	if ( trimmed === '' || trimmed === '-0' ) {
		return '0';
	}
	return trimmed;
}

export interface GaugeGeometry {
	radius: number;
	circumference: number;
	dash: number;
	gap: number;
	dasharray: string;
	rating: Rating;
	score: number | null;
	hasScore: boolean;
}

export function calculateGauge(
	score: number | null | undefined,
	radius = 56
): GaugeGeometry {
	const circumference = 2 * Math.PI * radius;

	if ( score === null || score === undefined || Number.isNaN( score ) ) {
		return {
			radius,
			circumference,
			dash: 0,
			gap: circumference,
			dasharray: `0 ${ formatNumber( circumference ) }`,
			rating: 'not-applicable',
			score: null,
			hasScore: false,
		};
	}

	const clamped = Math.max( 0, Math.min( 100, Math.round( score ) ) );
	const percent = clamped / 100;
	const dash = percent * circumference;
	const gap = Math.max( 0, circumference - dash );

	return {
		radius,
		circumference,
		dash,
		gap,
		dasharray: `${ formatNumber( dash ) } ${ formatNumber( gap ) }`,
		rating: scoreToRating( percent ),
		score: clamped,
		hasScore: true,
	};
}

export interface ExplodeyMetricGeometry {
	id: MetricId;
	acronym: string;
	rating: Rating;
	offset: string;
	index: number;
	maxDasharray: string;
	arrayStyle: string;
	hoverDasharray: string;
	points: number;
	valueText: string;
	labelX: string;
	labelY: string;
	valueX: string;
	valueY: string;
	labelAnchor: 'start' | 'middle' | 'end' | undefined;
	labelBaseline: 'hanging' | 'middle' | undefined;
	valueAnchor: 'start' | 'middle' | 'end' | undefined;
	valueBaseline: 'hanging' | 'middle' | undefined;
}

export interface ExplodeyGaugeGeometry {
	strokeWidth: number;
	circleMeas: string;
	radiusInner: number;
	radiusOuter: number;
	scaleInitial: number;
	coverRadius: number;
	strokeGap: number;
	score: number;
	gaugeDasharray: string;
	gaugeDashoffset: string;
	underHoverDasharray: string;
	metrics: ExplodeyMetricGeometry[];
}

export function calculateExplodeyGauge(
	rawPercent: number,
	metricsData: Partial< Record< MetricId, MetricData > >
): ExplodeyGaugeGeometry {
	const percent = Math.max( 0, Math.min( 1, rawPercent ) );
	const sizeSvg = 128;
	const strokeWidth = sizeSvg / 32;
	const radiusInner = sizeSvg / strokeWidth;
	const strokeGap = 0.5 * strokeWidth;
	const radiusOuter = radiusInner + strokeGap + strokeWidth;

	const circumferenceInner = 2 * Math.PI * radiusInner;
	const endDiffInner =
		Math.acos( 1 - 0.5 * ( ( 0.5 * strokeWidth ) / radiusInner ) ** 2 ) *
		radiusInner;

	const circumferenceOuter = 2 * Math.PI * radiusOuter;
	const endDiffOuter =
		Math.acos( 1 - 0.5 * ( ( 0.5 * strokeWidth ) / radiusOuter ) ** 2 ) *
		radiusOuter;

	const getMetricArcLength = (
		weightingPct: number,
		isButt = false
	): number => {
		const linecapFactor = isButt ? 0 : 2 * endDiffOuter;
		return Math.max(
			0,
			weightingPct * circumferenceOuter - strokeGap - linecapFactor
		);
	};

	const radiusTextOuter = radiusOuter + strokeWidth;
	const radiusTextInner = radiusOuter - strokeWidth;

	const metricIds = Object.keys( METRIC_WEIGHTS ) as MetricId[];
	const totalWeight = metricIds.reduce(
		( sum, id ) => sum + METRIC_WEIGHTS[ id ],
		0
	);

	let offsetAdder =
		0.25 * circumferenceOuter - endDiffOuter - 0.5 * strokeGap;
	let angleAdder = -0.5 * Math.PI;

	const metrics: ExplodeyMetricGeometry[] = metricIds.map( ( id, index ) => {
		const weight = METRIC_WEIGHTS[ id ];
		const entry = metricsData[ id ];
		const rawScore = entry?.score;
		const score =
			typeof rawScore === 'number' && ! Number.isNaN( rawScore )
				? Math.max( 0, Math.min( 1, rawScore ) )
				: null;

		const weightingPct = weight / totalWeight;
		const metricLengthMax = getMetricArcLength( weightingPct );
		const metricPercent = score !== null ? score * weightingPct : 0;
		const metricLength = getMetricArcLength( metricPercent );
		const metricOffset = weightingPct * circumferenceOuter;
		const metricHoverLength = getMetricArcLength( weightingPct, true );

		const midAngle = angleAdder + weightingPct * Math.PI;
		const cos = Math.cos( midAngle );
		const sin = Math.sin( midAngle );

		let labelAnchor: 'start' | 'middle' | 'end' | undefined;
		let valueAnchor: 'start' | 'middle' | 'end' | undefined;
		if ( cos > 0 ) {
			valueAnchor = 'end';
		} else if ( cos < 0 ) {
			labelAnchor = 'end';
		} else {
			labelAnchor = 'middle';
			valueAnchor = 'middle';
		}

		let labelBaseline: 'hanging' | 'middle' | undefined;
		let valueBaseline: 'hanging' | 'middle' | undefined;
		if ( sin > 0 ) {
			labelBaseline = 'hanging';
		} else if ( sin < 0 ) {
			valueBaseline = 'hanging';
		} else {
			labelBaseline = 'middle';
			valueBaseline = 'middle';
		}

		const points = Math.round( metricPercent * 100 );

		const row: ExplodeyMetricGeometry = {
			id,
			acronym: METRIC_ACRONYMS[ id ],
			rating: scoreToRating( score ),
			offset: formatNumber( offsetAdder ),
			index,
			maxDasharray: `${ formatNumber( metricLengthMax ) } ${ formatNumber(
				circumferenceOuter - metricLengthMax
			) }`,
			arrayStyle: `${ formatNumber( metricLength ) } ${ formatNumber(
				circumferenceOuter - metricLength
			) }`,
			hoverDasharray: `${ formatNumber(
				metricHoverLength
			) } ${ formatNumber(
				circumferenceOuter - metricHoverLength - endDiffOuter
			) }`,
			points,
			valueText: `+${ points }`,
			labelX: formatNumber( radiusTextOuter * cos ),
			labelY: formatNumber( radiusTextOuter * sin ),
			valueX: formatNumber( radiusTextInner * cos ),
			valueY: formatNumber( radiusTextInner * sin ),
			labelAnchor,
			labelBaseline,
			valueAnchor,
			valueBaseline,
		};

		offsetAdder -= metricOffset;
		angleAdder += weightingPct * 2 * Math.PI;

		return row;
	} );

	const underHoverLength = getMetricArcLength( 1, true );
	const arcLength = Math.max( 0, percent * circumferenceInner );

	return {
		strokeWidth,
		circleMeas: ( 2 * Math.PI ).toFixed( 4 ),
		radiusInner,
		radiusOuter,
		scaleInitial: radiusInner / radiusOuter,
		coverRadius: 0.5 * ( radiusInner + radiusOuter ),
		strokeGap,
		score: Math.round( percent * 100 ),
		gaugeDasharray: `${ formatNumber( arcLength ) } ${ formatNumber(
			circumferenceInner - arcLength
		) }`,
		gaugeDashoffset: formatNumber(
			0.25 * circumferenceInner - endDiffInner
		),
		underHoverDasharray: `${ formatNumber(
			underHoverLength
		) } ${ formatNumber(
			circumferenceOuter - underHoverLength - endDiffOuter
		) }`,
		metrics,
	};
}
