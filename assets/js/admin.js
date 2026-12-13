/* global jQuery, wp */
( function ( $ ) {
	'use strict';
	let nextIndex = Date.now();
	$( document ).on( 'click', '.pousta-add', function () {
		const repeater = $( this ).closest( '.pousta-repeater' );
		const rows = repeater.children( '.pousta-rows' );
		if ( rows.children( '.pousta-row' ).length >= Number( repeater.data( 'max' ) ) ) { return; }
		const template = repeater.children( 'template' ).html().replaceAll( '__index__', String( nextIndex++ ) );
		rows.append( template );
		$( document.body ).trigger( 'wc-enhanced-select-init' );
	} ).on( 'click', '.pousta-remove', function () { $( this ).closest( '.pousta-row' ).remove();
	} ).on( 'click', '.pousta-up', function () { const row = $( this ).closest( '.pousta-row' ); row.prev( '.pousta-row' ).before( row );
	} ).on( 'click', '.pousta-down', function () { const row = $( this ).closest( '.pousta-row' ); row.next( '.pousta-row' ).after( row );
	} ).on( 'click', '.pousta-clear', function () { const box = $( this ).closest( '.pousta-media' ); box.find( 'input' ).val( 0 ).trigger( 'change' ); box.find( '.pousta-media-name' ).text( '' );
	} ).on( 'click', '.pousta-pick', function () {
		const box = $( this ).closest( '.pousta-media' );
		const picker = wp.media( { library: { type: $( this ).data( 'kind' ) }, multiple: false } );
		picker.on( 'select', function () { const selected = picker.state().get( 'selection' ).first().toJSON(); box.find( 'input' ).val( selected.id ).trigger( 'change' ); box.find( '.pousta-media-name' ).text( selected.title ); } );
		picker.open();
	} ).on( 'change', 'input[name="pousta_media[video]"],input[name="pousta_media[poster]"],input[name="pousta_media[caption_id]"]', function () {
		$( 'input[name="pousta_media[video_verified]"]' ).prop( 'checked', false );
	} );
}( jQuery ) );
