( function () {
	'use strict';
	const openers = new WeakMap();
	const buttons = document.querySelectorAll( '[data-drawer]' );
	const dialogs = document.querySelectorAll( 'dialog.pousta-drawer' );
	// Only exceptional prices that overflow become keyboard-scrollable regions.
	function updatePriceRegions() {
		document.querySelectorAll( '.card-price' ).forEach( ( price ) => {
			if ( ! price.clientWidth ) return;
			if ( price.scrollWidth > price.clientWidth + 1 ) {
				price.tabIndex = 0;
				price.setAttribute( 'role', 'region' );
				price.setAttribute( 'aria-label', 'قیمت محصول؛ برای مشاهده مقدار کامل از کلیدهای جهت استفاده کنید' );
			} else {
				price.removeAttribute( 'tabindex' );
				price.removeAttribute( 'role' );
				price.removeAttribute( 'aria-label' );
			}
		} );
	}
	window.addEventListener( 'resize', updatePriceRegions );
	document.addEventListener( 'pousta:cards-added', updatePriceRegions );
	window.addEventListener( 'load', updatePriceRegions );
	// Use WooCommerce's nonce-bearing removal URL with a full reload so the header count stays current.
	document.addEventListener( 'click', ( event ) => {
		const link = event.target instanceof Element ? event.target.closest( '#pousta-cart a.remove_from_cart_button' ) : null;
		if ( ! link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ) return;
		event.preventDefault();
		event.stopPropagation();
		window.location.assign( link.href );
	}, true );
	function sync( dialog, expanded ) {
		buttons.forEach( ( button ) => {
			if ( button.dataset.drawer === dialog.id ) button.setAttribute( 'aria-expanded', String( expanded ) );
		} );
	}
	buttons.forEach( ( button ) => button.addEventListener( 'click', () => {
		const dialog = document.getElementById( button.dataset.drawer );
		if ( ! dialog || typeof dialog.showModal !== 'function' ) return;
		if ( document.querySelector( 'dialog.pousta-drawer[open]' ) ) return;
		openers.set( dialog, button );
		dialog.showModal();
		updatePriceRegions();
		document.body.classList.add( 'drawer-open' );
		sync( dialog, true );
		dialog.querySelector( '[data-close-drawer]' )?.focus();
	} ) );
	dialogs.forEach( ( dialog ) => {
		dialog.querySelector( '[data-close-drawer]' )?.addEventListener( 'click', () => dialog.close() );
		dialog.addEventListener( 'keydown', ( event ) => {
			if ( event.key !== 'Tab' ) return;
			const focusable = Array.from( dialog.querySelectorAll( 'a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])' ) ).filter( ( item ) => item.getClientRects().length );
			if ( ! focusable.length ) { event.preventDefault(); return; }
			const first = focusable[ 0 ];
			const last = focusable[ focusable.length - 1 ];
			if ( event.shiftKey && document.activeElement === first ) { event.preventDefault(); last.focus(); }
			if ( ! event.shiftKey && document.activeElement === last ) { event.preventDefault(); first.focus(); }
		} );
		dialog.addEventListener( 'click', ( event ) => {
			const box = dialog.getBoundingClientRect();
			if ( event.target === dialog && ( event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom ) ) dialog.close();
		} );
		dialog.addEventListener( 'close', () => {
			sync( dialog, false );
			const anotherOpen = document.querySelector( 'dialog.pousta-drawer[open]' );
			if ( ! anotherOpen ) document.body.classList.remove( 'drawer-open' );
			const opener = openers.get( dialog );
			if ( opener && ! anotherOpen ) opener.focus();
			openers.delete( dialog );
		} );
	} );
}() );
