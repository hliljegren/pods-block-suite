import { store, getElement, withSyncEvent } from '@wordpress/interactivity';

const NAMESPACE = 'pods-block-suite/item-list';
const DEBOUNCE_MS = 350;

let debounceTimer;

const getForm = () => getElement().ref.closest( 'form' );

const getPodSlug = ( form ) => {
	const region = form.closest( '[data-wp-router-region]' );
	return region
		? region.getAttribute( 'data-wp-router-region' ).replace( 'pods-item-list-', '' )
		: '';
};

// Builds a URL from the current location with this list's params replaced by the form values.
const buildUrl = ( form ) => {
	const pod = getPodSlug( form );
	const url = new URL( window.location.href );
	const ownPrefixes = [ `pods_filter_${ pod }`, `pods_search_${ pod }`, `pods_page_${ pod }` ];

	for ( const key of [ ...url.searchParams.keys() ] ) {
		if ( ownPrefixes.some( ( prefix ) => key.startsWith( prefix ) ) ) {
			url.searchParams.delete( key );
		}
	}

	const data = new FormData( form );
	for ( const [ key, value ] of data.entries() ) {
		if ( typeof value !== 'string' || ! ownPrefixes.some( ( p ) => key.startsWith( p ) ) ) {
			continue;
		}
		// Operator-only params are meaningless without a value.
		if ( key.endsWith( '_op' ) ) {
			const base = key.slice( 0, -3 );
			if ( ! data.get( base ) ) {
				continue;
			}
			if ( value === '=' ) {
				continue;
			}
		}
		if ( value !== '' ) {
			url.searchParams.set( key, value );
		}
	}

	return url.toString();
};

const { state, actions } = store( NAMESPACE, {
	state: {
		isLoading: false,
		isLive: false,
	},
	callbacks: {
		// Server renders isLive as false; flipping it on the client hides the no-JS Filter button.
		markLive() {
			state.isLive = true;
		},
	},
	actions: {
		*navigate( href ) {
			state.isLoading = true;
			try {
				const router = yield import( '@wordpress/interactivity-router' );
				yield router.actions.navigate( href );
			} catch ( e ) {
				window.location.href = href;
			} finally {
				state.isLoading = false;
			}
		},
		submit: withSyncEvent( ( event ) => {
			event.preventDefault();
			clearTimeout( debounceTimer );
			return actions.navigate( buildUrl( event.currentTarget ) );
		} ),
		change( event ) {
			const target = event.target;
			// Free-text inputs are handled by the debounced input action.
			if ( target.matches( 'input[type="text"], input[type="search"]' ) ) {
				return;
			}
			clearTimeout( debounceTimer );
			return actions.navigate( buildUrl( getForm() ) );
		},
		input( event ) {
			const target = event.target;
			if ( ! target.matches( 'input[type="text"], input[type="search"], input[type="number"]' ) ) {
				return;
			}
			const form = getForm();
			clearTimeout( debounceTimer );
			debounceTimer = setTimeout( () => {
				actions.navigate( buildUrl( form ) );
			}, DEBOUNCE_MS );
		},
		navigateLink: withSyncEvent( ( event ) => {
			if (
				event.defaultPrevented ||
				event.button !== 0 ||
				event.metaKey ||
				event.ctrlKey ||
				event.shiftKey ||
				event.altKey
			) {
				return;
			}
			event.preventDefault();
			return actions.navigate( event.currentTarget.href );
		} ),
	},
} );
