type PopoverToggleEvent = Event & {
	newState?: string;
};

function initDescriptionToggles(): void {
	document
		.querySelectorAll< HTMLButtonElement >(
			'.lb-metrics-toggle[aria-controls]'
		)
		.forEach( ( button ) => {
			if ( button.dataset.lbInitialized === '1' ) {
				return;
			}
			button.dataset.lbInitialized = '1';

			const gridId = button.getAttribute( 'aria-controls' );
			if ( ! gridId ) {
				return;
			}
			const grid = document.getElementById( gridId );
			if ( ! grid ) {
				return;
			}

			button.addEventListener( 'click', () => {
				const expanded = grid.classList.toggle( 'is-expanded' );
				button.setAttribute(
					'aria-expanded',
					expanded ? 'true' : 'false'
				);
				const expandLabel = button.dataset.labelExpand ?? 'Expand view';
				const collapseLabel =
					button.dataset.labelCollapse ?? 'Collapse view';
				button.textContent = expanded ? collapseLabel : expandLabel;
			} );
		} );
}

function initMetaPopovers(): void {
	const hasNativePopover = Object.hasOwn( HTMLElement.prototype, 'popover' );

	if ( hasNativePopover ) {
		// Popover toggle events do not bubble, so listen in the capture phase.
		document.addEventListener(
			'toggle',
			( event ) => {
				const target = event.target;
				if (
					! ( target instanceof HTMLElement ) ||
					! target.classList.contains( 'lb-tooltip' ) ||
					! target.id
				) {
					return;
				}
				const isOpen =
					( event as PopoverToggleEvent ).newState === 'open';
				document
					.querySelectorAll< HTMLButtonElement >(
						`.lb-meta-trigger[popovertarget="${ CSS.escape(
							target.id
						) }"]`
					)
					.forEach( ( trigger ) => {
						trigger.setAttribute(
							'aria-expanded',
							isOpen ? 'true' : 'false'
						);
					} );
			},
			true
		);
		return;
	}

	const closeAllFallback = ( exceptId?: string ): void => {
		document
			.querySelectorAll< HTMLElement >( '.lb-tooltip.is-fallback-open' )
			.forEach( ( tip ) => {
				if ( exceptId && tip.id === exceptId ) {
					return;
				}
				tip.classList.remove( 'is-fallback-open' );
				document
					.querySelectorAll< HTMLButtonElement >(
						`.lb-meta-trigger[popovertarget="${ CSS.escape(
							tip.id
						) }"]`
					)
					.forEach( ( trigger ) => {
						trigger.setAttribute( 'aria-expanded', 'false' );
					} );
			} );
	};

	document
		.querySelectorAll< HTMLButtonElement >(
			'.lb-meta-trigger[popovertarget]'
		)
		.forEach( ( trigger ) => {
			if ( trigger.dataset.lbInitialized === '1' ) {
				return;
			}
			trigger.dataset.lbInitialized = '1';

			const targetId = trigger.getAttribute( 'popovertarget' );
			if ( ! targetId ) {
				return;
			}
			const tooltip = document.getElementById( targetId );
			if ( ! tooltip ) {
				return;
			}

			trigger.addEventListener( 'click', ( event ) => {
				event.stopPropagation();
				const willOpen =
					! tooltip.classList.contains( 'is-fallback-open' );
				closeAllFallback( willOpen ? targetId : undefined );
				tooltip.classList.toggle( 'is-fallback-open', willOpen );
				trigger.setAttribute(
					'aria-expanded',
					willOpen ? 'true' : 'false'
				);
			} );
		} );

	document.addEventListener( 'click', ( event ) => {
		const target = event.target as Node | null;
		if (
			target instanceof Element &&
			( target.closest( '.lb-tooltip' ) ||
				target.closest( '.lb-meta-trigger' ) )
		) {
			return;
		}
		closeAllFallback();
	} );

	document.addEventListener( 'keydown', ( event ) => {
		if ( event.key === 'Escape' ) {
			closeAllFallback();
		}
	} );
}

function initMetricBlocks(): void {
	initDescriptionToggles();
	initMetaPopovers();
}

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', initMetricBlocks );
} else {
	initMetricBlocks();
}
