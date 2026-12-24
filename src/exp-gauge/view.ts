const RATING_COLOR_VARS: Record< string, string > = {
	pass: 'var(--lb-color-pass)',
	average: 'var(--lb-color-average)',
	fail: 'var(--lb-color-fail)',
	'not-applicable': 'var(--lb-color-neutral)',
};

function setExpanded(
	svg: SVGElement,
	inner: Element | null,
	expanded: boolean
): void {
	svg.classList.toggle( 'is-expanded', expanded );
	if ( inner ) {
		inner.setAttribute( 'aria-expanded', expanded ? 'true' : 'false' );
	}
}

function clearHighlight( svg: SVGElement ): void {
	svg.classList.remove( 'is-highlight' );
	svg.style.removeProperty( '--lb-color-highlight' );
	svg.querySelectorAll( '.lb-exp-metric.is-metric-highlight' ).forEach(
		( metric ) => {
			metric.classList.remove( 'is-metric-highlight' );
		}
	);
}

function highlightMetric( svg: SVGElement, metric: Element ): void {
	if ( ! svg.classList.contains( 'is-expanded' ) ) {
		return;
	}
	clearHighlight( svg );
	const rating = metric.getAttribute( 'data-rating' ) ?? 'not-applicable';
	const colorVar =
		RATING_COLOR_VARS[ rating ] ?? RATING_COLOR_VARS[ 'not-applicable' ];
	svg.style.setProperty( '--lb-color-highlight', colorVar );
	svg.classList.add( 'is-highlight' );
	metric.classList.add( 'is-metric-highlight' );
}

function initExpGauge( svg: SVGElement ): void {
	if ( svg.dataset.lbInitialized === '1' ) {
		return;
	}
	svg.dataset.lbInitialized = '1';

	const initialState =
		svg.getAttribute( 'data-initial-state' ) === 'collapsed'
			? 'collapsed'
			: 'expanded';
	const inner = svg.querySelector( '.lb-exp-gauge-inner' );
	const metrics = svg.querySelectorAll( '.lb-exp-metric' );

	const toggleExpanded = (): void => {
		const next = ! svg.classList.contains( 'is-expanded' );
		if ( ! next ) {
			clearHighlight( svg );
		}
		setExpanded( svg, inner, next );
	};

	if ( inner && metrics.length > 0 ) {
		inner.addEventListener( 'click', toggleExpanded );
		inner.addEventListener( 'keydown', ( event ) => {
			const kb = event as KeyboardEvent;
			if ( kb.key === 'Enter' || kb.key === ' ' ) {
				kb.preventDefault();
				toggleExpanded();
			}
		} );
	}

	if ( initialState === 'collapsed' && metrics.length > 0 ) {
		svg.addEventListener( 'pointerenter', () => {
			setExpanded( svg, inner, true );
		} );

		svg.addEventListener( 'pointerleave', () => {
			if ( ! svg.contains( svg.ownerDocument.activeElement ) ) {
				clearHighlight( svg );
				setExpanded( svg, inner, false );
			}
		} );

		svg.addEventListener( 'focusin', () => {
			setExpanded( svg, inner, true );
		} );

		svg.addEventListener( 'focusout', ( event ) => {
			const nextTarget = ( event as FocusEvent )
				.relatedTarget as Node | null;
			if ( ! nextTarget || ! svg.contains( nextTarget ) ) {
				clearHighlight( svg );
				setExpanded( svg, inner, false );
			}
		} );
	}

	metrics.forEach( ( metric ) => {
		metric.addEventListener( 'pointerenter', () => {
			highlightMetric( svg, metric );
		} );

		metric.addEventListener( 'pointerleave', () => {
			clearHighlight( svg );
		} );

		metric.addEventListener( 'focusin', () => {
			highlightMetric( svg, metric );
		} );

		metric.addEventListener( 'focusout', () => {
			clearHighlight( svg );
		} );
	} );

	svg.addEventListener( 'keydown', ( event ) => {
		const kb = event as KeyboardEvent;
		if ( kb.key === 'Escape' ) {
			clearHighlight( svg );
			if ( initialState === 'collapsed' ) {
				setExpanded( svg, inner, false );
			}
		}
	} );
}

function initAllExpGauges(): void {
	document
		.querySelectorAll< SVGElement >( '.lb-exp-gauge[data-initial-state]' )
		.forEach( initExpGauge );
}

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', initAllExpGauges );
} else {
	initAllExpGauges();
}
