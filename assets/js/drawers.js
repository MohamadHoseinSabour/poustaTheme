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
	const reduceMotion = () => window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	const closeTimers = new WeakMap();
	function sync( dialog, expanded ) {
		buttons.forEach( ( button ) => {
			if ( button.dataset.drawer === dialog.id ) button.setAttribute( 'aria-expanded', String( expanded ) );
		} );
		updateBottomNavNotch();
	}
	function buildNotchPath( width, height, cx ) {
		const r = 24;
		const depth = 22;
		const half = 34;
		const left = Math.max( 6, cx - half );
		const right = Math.min( width - 6, cx + half );
		const tl = Math.min( r, left );
		const tr = Math.min( r, width - right );
		const segL = Math.max( 8, cx - left );
		const segR = Math.max( 8, right - cx );
		return [
			`M ${ tl.toFixed( 1 ) } 0`,
			`L ${ left.toFixed( 1 ) } 0`,
			`C ${ ( left + ( segL * 0.48 ) ).toFixed( 1 ) } 0, ${ ( cx - ( segL * 0.46 ) ).toFixed( 1 ) } ${ depth }, ${ cx.toFixed( 1 ) } ${ depth }`,
			`C ${ ( cx + ( segR * 0.46 ) ).toFixed( 1 ) } ${ depth }, ${ ( right - ( segR * 0.48 ) ).toFixed( 1 ) } 0, ${ right.toFixed( 1 ) } 0`,
			`L ${ ( width - tr ).toFixed( 1 ) } 0`,
			`Q ${ width } 0 ${ width } ${ tr.toFixed( 1 ) }`,
			`L ${ width } ${ ( height - r ).toFixed( 1 ) }`,
			`Q ${ width } ${ height } ${ ( width - r ).toFixed( 1 ) } ${ height }`,
			`L ${ r } ${ height }`,
			`Q 0 ${ height } 0 ${ ( height - r ).toFixed( 1 ) }`,
			`L 0 ${ tl.toFixed( 1 ) }`,
			`Q 0 0 ${ tl.toFixed( 1 ) } 0`,
			'Z',
		].join( ' ' );
	}
	function updateBottomNavNotch() {
		const nav = document.querySelector( '.bottom-nav' );
		const svg = nav?.querySelector( '.bottom-nav-surface' );
		const path = nav?.querySelector( '.bottom-nav-path' );
		if ( ! nav || ! svg || ! path ) return;
		const navRect = nav.getBoundingClientRect();
		if ( ! navRect.width || ! navRect.height ) return;
		const drawerActive = nav.querySelector( '[aria-expanded="true"]' );
		nav.classList.toggle( 'has-drawer-active', Boolean( drawerActive ) );
		const active = drawerActive || nav.querySelector( '[aria-current="page"]' );
		if ( ! active ) {
			nav.classList.remove( 'is-notched' );
			return;
		}
		const target = active.querySelector( '.pousta-icon' ) || active;
		const targetRect = target.getBoundingClientRect();
		const cx = targetRect.left - navRect.left + ( targetRect.width / 2 );
		svg.setAttribute( 'viewBox', `0 0 ${ navRect.width.toFixed( 1 ) } ${ navRect.height.toFixed( 1 ) }` );
		path.setAttribute( 'd', buildNotchPath( navRect.width, navRect.height, cx ) );
		nav.classList.add( 'is-notched' );
	}
	// Keep all footer groups open on desktop and accordion-style on mobile.
	const footerGroups = document.querySelectorAll( '.footer-group' );
	const desktopMq = window.matchMedia( '(min-width: 768px)' );
	function syncFooterGroups() {
		if ( desktopMq.matches ) {
			footerGroups.forEach( ( group ) => {
				group.removeAttribute( 'name' );
				group.setAttribute( 'open', '' );
			} );
		} else {
			footerGroups.forEach( ( group, index ) => {
				group.setAttribute( 'name', 'pousta-footer-acc' );
				if ( index === 0 ) {
					group.setAttribute( 'open', '' );
				} else {
					group.removeAttribute( 'open' );
				}
			} );
		}
	}
	if ( typeof desktopMq.addEventListener === 'function' ) {
		desktopMq.addEventListener( 'change', syncFooterGroups );
	}
	syncFooterGroups();
	window.addEventListener( 'resize', updateBottomNavNotch );
	window.addEventListener( 'load', updateBottomNavNotch );
	updateBottomNavNotch();
	function clearCloseTimer( dialog ) {
		const timer = closeTimers.get( dialog );
		if ( timer ) {
			window.clearTimeout( timer );
			closeTimers.delete( dialog );
		}
	}
	function requestClose( dialog ) {
		if ( ! dialog.open || dialog.classList.contains( 'is-closing' ) ) return;
		if ( reduceMotion() ) {
			dialog.close();
			return;
		}
		dialog.classList.remove( 'is-open' );
		dialog.classList.add( 'is-closing' );
		const finish = () => {
			clearCloseTimer( dialog );
			dialog.removeEventListener( 'transitionend', onEnd );
			if ( dialog.open ) dialog.close();
		};
		const onEnd = ( event ) => {
			if ( event.target === dialog && event.propertyName === 'transform' ) finish();
		};
		dialog.addEventListener( 'transitionend', onEnd );
		closeTimers.set( dialog, window.setTimeout( finish, 320 ) );
	}
	buttons.forEach( ( button ) => button.addEventListener( 'click', () => {
		const dialog = document.getElementById( button.dataset.drawer );
		if ( ! dialog || typeof dialog.showModal !== 'function' ) return;
		if ( document.querySelector( 'dialog.pousta-drawer[open]' ) ) return;
		clearCloseTimer( dialog );
		dialog.classList.remove( 'is-closing' );
		openers.set( dialog, button );
		dialog.showModal();
		if ( reduceMotion() ) {
			dialog.classList.add( 'is-open' );
		} else {
			dialog.getBoundingClientRect();
			window.requestAnimationFrame( () => dialog.classList.add( 'is-open' ) );
		}
		updatePriceRegions();
		document.body.classList.add( 'drawer-open' );
		sync( dialog, true );
		dialog.querySelector( '[data-close-drawer]' )?.focus();
		if ( dialog.id === 'pousta-cart' && document.body.classList.contains( 'woocommerce-cart' ) ) {
			const container = dialog.querySelector( '[data-routine-minicart]' );
			const ajaxUrl = document.querySelector( '[data-routine]' )?.dataset.ajax || '';
			if ( container && ajaxUrl ) {
				const wcAjax = ajaxUrl.replace( /wp-admin\/admin-ajax\.php.*$/, '?wc-ajax=get_refreshed_fragments' );
				window.fetch( wcAjax, { method: 'POST', credentials: 'same-origin', cache: 'no-store' } )
					.then( ( r ) => ( r.ok ? r.json() : null ) )
					.then( ( data ) => {
						const html = data?.fragments?.['div.widget_shopping_cart_content'];
						if ( html ) container.innerHTML = html;
					} )
					.catch( () => {} );
			}
		}
	} ) );
	dialogs.forEach( ( dialog ) => {
		dialog.querySelector( '[data-close-drawer]' )?.addEventListener( 'click', () => requestClose( dialog ) );
		dialog.addEventListener( 'cancel', ( event ) => {
			event.preventDefault();
			requestClose( dialog );
		} );
		dialog.addEventListener( 'keydown', ( event ) => {
			if ( event.key !== 'Tab' ) return;
			const focusable = Array.from( dialog.querySelectorAll( 'a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled]),summary,[tabindex]:not([tabindex="-1"])' ) ).filter( ( item ) => item.getClientRects().length );
			if ( ! focusable.length ) { event.preventDefault(); return; }
			const first = focusable[ 0 ];
			const last = focusable[ focusable.length - 1 ];
			if ( event.shiftKey && document.activeElement === first ) { event.preventDefault(); last.focus(); }
			if ( ! event.shiftKey && document.activeElement === last ) { event.preventDefault(); first.focus(); }
		} );
		dialog.addEventListener( 'click', ( event ) => {
			const box = dialog.getBoundingClientRect();
			if ( event.target === dialog && ( event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom ) ) requestClose( dialog );
		} );
		dialog.addEventListener( 'close', () => {
			clearCloseTimer( dialog );
			dialog.classList.remove( 'is-open', 'is-closing' );
			sync( dialog, false );
			const anotherOpen = document.querySelector( 'dialog.pousta-drawer[open]' );
			if ( ! anotherOpen ) document.body.classList.remove( 'drawer-open' );
			const opener = openers.get( dialog );
			if ( opener && ! anotherOpen ) opener.focus();
			openers.delete( dialog );
		} );
	} );
	document.querySelectorAll( '[data-scroll-top]' ).forEach( ( button ) => {
		button.addEventListener( 'click', () => {
			window.scrollTo( { top: 0, behavior: reduceMotion() ? 'auto' : 'smooth' } );
		} );
	} );
	document.querySelectorAll( '.home-products, .home-terms, .catalog-categories' ).forEach( ( strip ) => {
		let down = false;
		let dragged = false;
		let startX = 0;
		let startScroll = 0;
		strip.addEventListener( 'pointerdown', ( event ) => {
			if ( event.pointerType !== 'mouse' || event.button !== 0 ) return;
			down = true;
			dragged = false;
			startX = event.clientX;
			startScroll = strip.scrollLeft;
		} );
		strip.addEventListener( 'pointermove', ( event ) => {
			if ( ! down ) return;
			const dx = event.clientX - startX;
			if ( ! dragged && Math.abs( dx ) > 6 ) dragged = true;
			if ( dragged ) strip.scrollLeft = startScroll - dx;
		} );
		const endDrag = () => { down = false; };
		strip.addEventListener( 'pointerup', endDrag );
		strip.addEventListener( 'pointercancel', endDrag );
		strip.addEventListener( 'pointerleave', endDrag );
		strip.addEventListener( 'click', ( event ) => {
			if ( dragged ) {
				event.preventDefault();
				event.stopPropagation();
				dragged = false;
			}
		}, true );
	} );
}() );
