( function () {
	'use strict';
	const track = document.getElementById( 'home-track' );
	const controls = document.querySelector( '.home-slider-controls' );
	if ( ! track || ! controls ) return;
	const slides = Array.from( track.children );
	const dots = Array.from( controls.querySelectorAll( '[data-hero-dot]' ) );
	let current = 0;
	function update() {
		dots.forEach( ( dot, index ) => dot.setAttribute( 'aria-pressed', String( index === current ) ) );
	}
	function show( index ) {
		current = ( index + slides.length ) % slides.length;
		slides[ current ].scrollIntoView( { behavior: matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth', block: 'nearest', inline: 'start' } );
		update();
	}
	controls.hidden = false;
	dots.forEach( ( dot, index ) => dot.addEventListener( 'click', () => show( index ) ) );
	track.addEventListener( 'scroll', () => {
		const bounds = track.getBoundingClientRect();
		let best = 0; let distance = Infinity;
		slides.forEach( ( slide, index ) => { const delta = Math.abs( slide.getBoundingClientRect().right - bounds.right ); if ( delta < distance ) { distance = delta; best = index; } } );
		current = best; update();
	}, { passive: true } );
	update();
}() );
