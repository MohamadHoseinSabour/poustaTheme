( function () {
	'use strict';
	const config = window.poustaWishlist;
	if ( ! config ) return;
	const key = 'pousta-wishlist-v1';
	let items = [];
	let ready = false;
	let busy = false;
	let storageOk = true;
	let notice = '';
	function message( value ) {
		document.querySelectorAll( '[data-wishlist-status]' ).forEach( ( node ) => { node.textContent = value; } );
	}
	function guestRead() {
		try {
			const data = JSON.parse( localStorage.getItem( key ) || '[]' );
			if ( ! Array.isArray( data ) ) throw new Error( 'storage' );
			return [ ...new Set( data.filter( ( id ) => Number.isSafeInteger( id ) && id > 0 ) ) ].slice( 0, 100 );
		} catch ( error ) { storageOk = false; return []; }
	}
	function guestWrite( value ) {
		try { localStorage.setItem( key, JSON.stringify( value ) ); return true; } catch ( error ) { storageOk = false; return false; }
	}
	async function call( url, data, privateRequest ) {
		const headers = {};
		if ( privateRequest && config.nonce ) headers[ 'X-WP-Nonce' ] = config.nonce;
		if ( data ) headers[ 'Content-Type' ] = 'application/json';
		const response = await fetch( url, { method: data ? 'POST' : 'GET', credentials: 'same-origin', headers, body: data ? JSON.stringify( data ) : undefined, cache: 'no-store' } );
		if ( ! response.ok ) throw new Error( 'wishlist-request' );
		return response.json();
	}
	function controls() {
		document.querySelectorAll( '[data-wishlist-toggle]' ).forEach( ( button ) => {
			const selected = items.includes( Number( button.dataset.wishlistToggle ) );
			button.disabled = ! ready || busy;
			button.setAttribute( 'aria-pressed', String( selected ) );
			const label = selected ? 'حذف از علاقه‌مندی‌ها' : 'افزودن به علاقه‌مندی‌ها';
			button.setAttribute( 'aria-label', label );
			if ( button.classList.contains( 'pousta-product-wish' ) ) button.textContent = label;
		} );
		document.querySelectorAll( '[data-wishlist-count]' ).forEach( ( node ) => { node.textContent = new Intl.NumberFormat( 'fa-IR' ).format( items.length ); node.hidden = items.length === 0; } );
	}
	async function render() {
		controls();
		const containers = document.querySelectorAll( '[data-wishlist-products]' );
		if ( ! containers.length ) return;
		if ( ! items.length ) {
			containers.forEach( ( container ) => { container.replaceChildren(); } );
			message( notice || ( storageOk ? 'هنوز محصولی به علاقه‌مندی‌ها اضافه نکرده‌اید.' : 'ذخیره‌سازی مرورگر در دسترس نیست یا داده‌ها نامعتبرند.' ) );
			if ( config.shop ) containers.forEach( ( container ) => { const link = document.createElement( 'a' ); link.href = config.shop; link.textContent = 'مشاهده فروشگاه'; container.appendChild( link ); } );
			return;
		}
		const result = await call( config.base + '/products', { ids: items }, false );
		containers.forEach( ( container ) => { container.innerHTML = result.products.map( ( product ) => product.html ).join( '' ); } );
		document.dispatchEvent( new Event( 'pousta:cards-added' ) );
		message( notice || ( result.products.length < items.length ? 'بعضی محصولات دیگر در دسترس نیستند.' : '' ) );
		controls();
	}
	async function initialize() {
		const guest = guestRead();
		if ( config.verified ) {
			const current = await call( config.base, null, true );
			items = current.items;
			if ( guest.length ) {
				try {
					const merged = await call( config.base, { operation: 'merge', ids: guest }, true );
					items = merged.items;
					const remaining = guest.filter( ( id ) => ! merged.accepted.includes( id ) );
					if ( ! guestWrite( remaining ) ) throw new Error( 'storage' );
					if ( remaining.length ) notice = 'انتقال انجام نشد: ' + merged.rejected.length + ' محصول نامعتبر و ' + merged.excess.length + ' محصول بیش از ظرفیت ۱۰۰ کالا.';
				} catch ( error ) { notice = 'انتقال علاقه‌مندی‌های مهمان انجام نشد؛ اطلاعات مرورگر حفظ شد.'; }
			}
		} else {
			const resolved = await call( config.base + '/products', { ids: guest }, false );
			items = resolved.products.map( ( product ) => product.id );
			if ( storageOk && guest.length !== items.length ) guestWrite( items );
		}
		ready = true;
		await render();
	}
	document.addEventListener( 'click', async ( event ) => {
		const button = event.target instanceof Element ? event.target.closest( '[data-wishlist-toggle]' ) : null;
		if ( ! button || ! ready || busy ) return;
		const id = Number( button.dataset.wishlistToggle );
		if ( ! Number.isSafeInteger( id ) || id < 1 ) return;
		busy = true;
		controls();
		try {
			notice = '';
			const removing = items.includes( id );
			if ( config.verified ) {
				const result = await call( config.base, { operation: removing ? 'remove' : 'add', ids: [ id ] }, true );
				if ( result.rejected.length || result.excess.length ) throw new Error( 'rejected' );
				items = result.items;
			} else {
				if ( ! storageOk ) throw new Error( 'storage' );
				if ( ! removing && items.length >= 100 ) throw new Error( 'full' );
				if ( ! removing ) {
					const result = await call( config.base + '/products', { ids: [ id ] }, false );
					if ( ! result.products.some( ( product ) => product.id === id ) ) throw new Error( 'invalid' );
				}
				const next = removing ? items.filter( ( value ) => value !== id ) : [ ...items, id ];
				if ( ! guestWrite( next ) ) throw new Error( 'storage' );
				items = next;
			}
			await render();
		} catch ( error ) { message( 'تغییر ذخیره نشد؛ محصول، ظرفیت فهرست و دسترسی مرورگر را بررسی کنید.' ); }
		finally { busy = false; controls(); }
	} );
	document.addEventListener( 'pousta:cards-added', controls );
	window.addEventListener( 'storage', ( event ) => { if ( ! config.verified && event.key === key ) initialize().catch( () => message( 'دریافت علاقه‌مندی‌ها انجام نشد.' ) ); } );
	initialize().catch( () => { message( 'دریافت علاقه‌مندی‌ها انجام نشد؛ دوباره تلاش کنید.' ); controls(); } );
}() );
