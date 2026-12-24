import apiFetch from '@wordpress/api-fetch';
import { useSelect } from '@wordpress/data';
import { useCallback, useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import type { DataSource, PagespeedApiResponse, PagespeedData } from './types';

export interface StatusNotice {
	type: 'success' | 'error';
	message: string;
}

export interface UsePagespeedDataResult {
	response: PagespeedApiResponse | null;
	data: PagespeedData | null;
	postId: number | null;
	isLoading: boolean;
	isRefreshing: boolean;
	error: string | null;
	statusNotice: StatusNotice | null;
	refresh: () => Promise< void >;
}

type Listener = ( payload: PagespeedApiResponse ) => void;

const cache = new Map< string, PagespeedApiResponse >();
const inflight = new Map< string, Promise< PagespeedApiResponse > >();
const listeners = new Map< string, Set< Listener > >();

function buildCacheKey( source: DataSource, postId: number | null ): string {
	if ( source === 'current' && postId !== null ) {
		return `current:${ postId }`;
	}
	return 'site';
}

function subscribe( key: string, listener: Listener ): () => void {
	let set = listeners.get( key );
	if ( ! set ) {
		set = new Set();
		listeners.set( key, set );
	}
	set.add( listener );

	return () => {
		set?.delete( listener );
		if ( set && set.size === 0 ) {
			listeners.delete( key );
		}
	};
}

function notify( key: string, payload: PagespeedApiResponse ): void {
	cache.set( key, payload );
	listeners.get( key )?.forEach( ( listener ) => listener( payload ) );
}

function fetchData(
	key: string,
	source: DataSource,
	postId: number | null
): Promise< PagespeedApiResponse > {
	const existing = inflight.get( key );
	if ( existing ) {
		return existing;
	}

	const params = new URLSearchParams( { source } );
	if ( source === 'current' && postId !== null ) {
		params.set( 'post_id', String( postId ) );
	}

	const promise = apiFetch< PagespeedApiResponse >( {
		path: `/lightblock/v1/data?${ params.toString() }`,
	} )
		.then( ( payload ) => {
			notify( key, payload );
			return payload;
		} )
		.finally( () => {
			inflight.delete( key );
		} );

	inflight.set( key, promise );
	return promise;
}

function extractErrorMessage( err: unknown ): string {
	if (
		typeof err === 'object' &&
		err !== null &&
		'message' in err &&
		typeof ( err as { message: unknown } ).message === 'string'
	) {
		return ( err as { message: string } ).message;
	}
	return __( 'Unable to load PageSpeed Insights data.', 'lightblock' );
}

export function usePagespeedData( source: DataSource ): UsePagespeedDataResult {
	const postId = useSelect( ( select ) => {
		const editor = select( 'core/editor' ) as
			{ getCurrentPostId?: () => unknown } | undefined;
		const id = editor?.getCurrentPostId?.();
		return typeof id === 'number' && id > 0 ? id : null;
	}, [] );

	const key = buildCacheKey( source, postId );

	const [ response, setResponse ] = useState< PagespeedApiResponse | null >(
		() => cache.get( key ) ?? null
	);
	const [ isLoading, setIsLoading ] = useState< boolean >(
		() => ! cache.has( key )
	);
	const [ isRefreshing, setIsRefreshing ] = useState< boolean >( false );
	const [ error, setError ] = useState< string | null >( null );
	const [ statusNotice, setStatusNotice ] = useState< StatusNotice | null >(
		null
	);

	useEffect( () => {
		let isMounted = true;

		const unsubscribe = subscribe( key, ( payload ) => {
			if ( isMounted ) {
				setResponse( payload );
				setError( null );
				setIsLoading( false );
			}
		} );

		const cached = cache.get( key );
		if ( cached ) {
			setResponse( cached );
			setIsLoading( false );
			setError( null );
		} else {
			setIsLoading( true );
			setError( null );
			fetchData( key, source, postId ).catch( ( err: unknown ) => {
				if ( isMounted ) {
					setError( extractErrorMessage( err ) );
					setIsLoading( false );
				}
			} );
		}

		return () => {
			isMounted = false;
			unsubscribe();
		};
	}, [ key, source, postId ] );

	const refresh = useCallback( async () => {
		setIsRefreshing( true );
		setStatusNotice( null );
		setError( null );

		try {
			const payload = await apiFetch< PagespeedApiResponse >( {
				path: '/lightblock/v1/refresh',
				method: 'POST',
				data:
					source === 'current' && postId !== null
						? { post_id: postId }
						: {},
			} );

			notify( key, payload );

			const score = payload.data?.categories?.performance?.score;
			setStatusNotice( {
				type: 'success',
				message:
					typeof score === 'number'
						? sprintf(
								/* translators: %d: PageSpeed performance score out of 100. */
								__(
									'Refreshed. Performance score: %d/100.',
									'lightblock'
								),
								score
							)
						: __( 'PageSpeed data refreshed.', 'lightblock' ),
			} );
		} catch ( err ) {
			setStatusNotice( {
				type: 'error',
				message: extractErrorMessage( err ),
			} );
		} finally {
			setIsRefreshing( false );
		}
	}, [ key, source, postId ] );

	return {
		response,
		data: response?.data ?? null,
		postId,
		isLoading,
		isRefreshing,
		error,
		statusNotice,
		refresh,
	};
}
