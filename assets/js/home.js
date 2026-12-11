( function () {
	'use strict';
	const track = document.getElementById( 'home-track' );
	const controls = document.querySelector( '.home-slider-controls' );
	if ( ! track || ! controls ) return;
	const slides = Array.from( track.children );
	const status = controls.querySelector( '[data-hero-status]' );
	let current = 0;
	function show( index ) {
		current = ( index + slides.length ) % slides.length;
		slides[ current ].scrollIntoView( { behavior: matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth', block: 'nearest', inline: 'start' } );
		status.textContent = ( current + 1 ) + ' / ' + slides.length;
	}
	controls.hidden = false;
	controls.querySelector( '[data-hero-prev]' ).addEventListener( 'click', () => show( current - 1 ) );
	controls.querySelector( '[data-hero-next]' ).addEventListener( 'click', () => show( current + 1 ) );
	track.addEventListener( 'scroll', () => {
		const bounds = track.getBoundingClientRect();
		let best = 0; let distance = Infinity;
		slides.forEach( ( slide, index ) => { const delta = Math.abs( slide.getBoundingClientRect().right - bounds.right ); if ( delta < distance ) { distance = delta; best = index; } } );
		current = best; status.textContent = ( current + 1 ) + ' / ' + slides.length;
	}, { passive: true } );
	status.textContent = '1 / ' + slides.length;
}() );
