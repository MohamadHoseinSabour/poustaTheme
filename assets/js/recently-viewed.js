( function () {
	'use strict';
	const config = window.poustaRecent;
	if ( ! config ) return;
	const key = 'pousta-recently-viewed-v1';
	const maxItems = 8;
	function readIds() {
		try {
			const raw = JSON.parse( localStorage.getItem( key ) || '[]' );
			if ( ! Array.isArray( raw ) ) return [];
			return [ ...new Set( raw.filter( ( id ) => Number.isSafeInteger( id ) && id > 0 ) ) ].slice( 0, maxItems );
		} catch ( error ) {
			return [];
		}
	}
	function writeIds( ids ) {
		try {
			if ( ids.length ) {
				localStorage.setItem( key, JSON.stringify( ids.slice( 0, maxItems ) ) );
			} else {
				localStorage.removeItem( key );
			}
			return true;
		} catch ( error ) {
			return false;
		}
	}
	if ( Number.isSafeInteger( config.productId ) && config.productId > 0 ) {
		const updated = [ config.productId, ...readIds().filter( ( id ) => id !== config.productId ) ].slice( 0, maxItems );
		writeIds( updated );
	}
	const section = document.getElementById( 'recently-viewed' );
	if ( ! section ) return;
	const list = section.querySelector( '[data-recent-list]' );
	const status = section.querySelector( '[data-recent-status]' );
	const clearBtn = section.querySelector( '[data-recent-clear]' );
	if ( ! list ) return;
	if ( clearBtn ) {
		clearBtn.addEventListener( 'click', () => {
			writeIds( [] );
			list.replaceChildren();
			section.hidden = true;
			if ( status ) status.textContent = 'تاریخچه بازدید این مرورگر پاک شد.';
		} );
	}
	const saved = readIds();
	if ( ! saved.length ) return;
	fetch( config.endpoint, {
		method: 'POST',
		credentials: 'same-origin',
		headers: { 'Content-Type': 'application/json' },
		body: JSON.stringify( { ids: saved } ),
		cache: 'no-store',
	} )
		.then( ( res ) => ( res.ok ? res.json() : null ) )
		.then( ( data ) => {
			if ( ! data || ! Array.isArray( data.products ) ) return;
			const byId = new Map( data.products.map( ( item ) => [ Number( item.id ), item.html ] ) );
			const validIds = saved.filter( ( id ) => byId.has( id ) );
			if ( validIds.length !== saved.length ) writeIds( validIds );
			if ( ! validIds.length ) return;
			list.innerHTML = validIds.map( ( id ) => `<li>${ byId.get( id ) }</li>` ).join( '' );
			section.hidden = false;
			document.dispatchEvent( new Event( 'pousta:cards-added' ) );
		} )
		.catch( () => {} );
}() );
