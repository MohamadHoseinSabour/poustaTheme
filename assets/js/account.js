( function () {
	'use strict';
	const config = window.poustaAccount;
	if ( ! config ) return;
	const digits = ( value ) => value.replace( /[۰-۹٠-٩]/g, ( digit ) => String( '۰۱۲۳۴۵۶۷۸۹'.indexOf( digit ) >= 0 ? '۰۱۲۳۴۵۶۷۸۹'.indexOf( digit ) : '٠١٢٣٤٥٦٧٨٩'.indexOf( digit ) ) );
	document.querySelectorAll( '[data-pousta-auth]' ).forEach( ( root ) => {
		const phoneForm = root.querySelector( '[data-auth-phone]' );
		const codeForm = root.querySelector( '[data-auth-code]' );
		const status = root.querySelector( '[data-auth-status]' );
		const phoneInput = phoneForm.querySelector( 'input' );
		const codeInput = codeForm.querySelector( 'input' );
		const resend = root.querySelector( '[data-auth-resend]' );
		const change = root.querySelector( '[data-auth-change]' );
		let token = '';
		let phone = '';
		let busy = false;
		let waitUntil = 0;
		let timer;
		function updateResend() {
			const seconds = Math.max( 0, Math.ceil( ( waitUntil - Date.now() ) / 1000 ) );
			resend.disabled = busy || seconds > 0;
			resend.textContent = seconds ? 'ارسال دوباره کد (' + seconds + ')' : 'ارسال دوباره کد';
			if ( seconds ) timer = window.setTimeout( updateResend, 1000 );
		}
		function setBusy( state ) {
			busy = state;
			root.querySelectorAll( 'button' ).forEach( ( button ) => { button.disabled = state; } );
			if ( ! state ) updateResend();
		}
		async function call( route, payload ) {
			const headers = {};
			if ( config.nonce ) headers[ 'X-WP-Nonce' ] = config.nonce;
			if ( payload ) { headers[ 'Content-Type' ] = 'application/json'; headers[ 'X-Pousta-Flow' ] = token; }
			const response = await fetch( config.base + route, { method: payload ? 'POST' : 'GET', credentials: 'same-origin', headers, body: payload ? JSON.stringify( payload ) : undefined, cache: 'no-store' } );
			if ( ! response.ok ) throw new Error( 'request-failed' );
			return response.json();
		}
		async function requestCode() {
			if ( busy ) return;
			setBusy( true );
			status.textContent = 'در حال درخواست کد…';
			try {
				if ( ! token ) token = ( await call( 'flow' ) ).token;
				await call( 'request', { phone } );
				phoneForm.hidden = true;
				codeForm.hidden = false;
				codeInput.value = '';
				codeInput.focus();
				status.textContent = 'اگر ارسال کد انجام شده باشد، آن را وارد کنید.';
				waitUntil = Date.now() + 60000;
			} catch ( error ) {
				status.textContent = 'ارسال کد انجام نشد. شماره را بررسی کنید یا پس از مدتی دوباره تلاش کنید.';
			} finally { setBusy( false ); }
		}
		phoneForm.addEventListener( 'submit', ( event ) => {
			event.preventDefault();
			phone = digits( phoneInput.value.trim() );
			if ( ! phone ) { status.textContent = 'شماره موبایل را وارد کنید.'; return; }
			requestCode();
		} );
		codeForm.addEventListener( 'submit', async ( event ) => {
			event.preventDefault();
			if ( busy ) return;
			const code = digits( codeInput.value.trim() );
			if ( ! /^[0-9]{6}$/.test( code ) ) { status.textContent = 'کد شش‌رقمی را وارد کنید.'; return; }
			setBusy( true );
			status.textContent = 'در حال بررسی کد…';
			try {
				await call( 'verify', { phone, code } );
				const destination = new URL( root.dataset.return, window.location.href );
				if ( destination.origin !== window.location.origin || ! /^https?:$/.test( destination.protocol ) ) throw new Error( 'invalid-return' );
				window.location.assign( destination.pathname + destination.search + destination.hash );
			} catch ( error ) {
				status.textContent = 'کد نادرست یا منقضی است، یا امکان تأیید فعلاً وجود ندارد. دوباره تلاش کنید.';
			} finally { setBusy( false ); }
		} );
		resend.addEventListener( 'click', () => { if ( Date.now() >= waitUntil ) requestCode(); } );
		change.addEventListener( 'click', () => {
			clearTimeout( timer );
			codeForm.hidden = true;
			phoneForm.hidden = false;
			codeInput.value = '';
			status.textContent = '';
			phoneInput.focus();
		} );
		root.querySelectorAll( '[data-auth-fields]' ).forEach( ( fieldset ) => { fieldset.disabled = false; } );
	} );
}() );
