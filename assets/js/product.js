( function () {
	'use strict';
	const gallery = document.querySelector( '.woocommerce-product-gallery' );
	if ( ! gallery ) return;
	function enhanceThumbnails() {
		gallery.querySelectorAll( '.flex-control-thumbs img' ).forEach( ( thumb, index ) => {
			thumb.setAttribute( 'tabindex', '0' );
			thumb.setAttribute( 'role', 'button' );
			thumb.setAttribute( 'aria-label', 'نمایش تصویر ' + ( index + 1 ) );
			thumb.setAttribute( 'aria-pressed', String( thumb.classList.contains( 'flex-active' ) ) );
		} );
	}
	gallery.addEventListener( 'keydown', ( event ) => {
		const thumb = event.target instanceof Element ? event.target.closest( '.flex-control-thumbs img' ) : null;
		if ( thumb && ( event.key === 'Enter' || event.key === ' ' ) ) { event.preventDefault(); thumb.click(); }
	} );
	new MutationObserver( enhanceThumbnails ).observe( gallery, { childList: true, subtree: true, attributes: true, attributeFilter: [ 'class' ] } );
	enhanceThumbnails();
}() );
