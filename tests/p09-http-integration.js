/* Explicit local HTTP fixture. A temporary theme copy changes only the fake-provider guard. */
'use strict';
const fs = require( 'fs' );
const os = require( 'os' );
const path = require( 'path' );
const crypto = require( 'crypto' );
const net = require( 'net' );
const { spawn, spawnSync } = require( 'child_process' );
const { request, chromium } = require( '@playwright/test' );

const root = path.resolve( __dirname, '..' );
const php = process.env.POUSTA_PHP || 'X:/apps/wamp/bin/php/php8.2.29/php.exe';
const phar = process.env.POUSTA_WP_CLI_PHAR || 'X:/apps/wamp/bin/wp-cli/wp-cli.phar';
const wpRoot = process.env.POUSTA_WP_ROOT || 'X:/apps/wamp/www/wp5';
const tmpBase = path.resolve( os.tmpdir() );
const tmp = fs.mkdtempSync( path.join( tmpBase, 'pousta-p09-http-' ) );
if ( path.dirname( tmp ) !== tmpBase || ! path.basename( tmp ).startsWith( 'pousta-p09-http-' ) ) throw new Error( 'Unsafe temporary path.' );
const theme = path.join( tmp, 'poustaTheme' );
const token = crypto.randomBytes( 32 ).toString( 'hex' );
const key = crypto.randomBytes( 32 ).toString( 'hex' );
const phone = '099' + String( crypto.randomInt( 10000000, 99999999 ) );
const coupon = 'p09b-' + crypto.randomBytes( 10 ).toString( 'hex' );
const couponMarker = crypto.randomBytes( 16 ).toString( 'hex' );
const orderMarker = crypto.randomBytes( 16 ).toString( 'hex' );
const wishMarker = crypto.randomBytes( 16 ).toString( 'hex' );
let phone2 = '099' + String( crypto.randomInt( 10000000, 99999999 ) );
while ( phone2 === phone ) phone2 = '099' + String( crypto.randomInt( 10000000, 99999999 ) );
const ip = '127.' + [ 1, 2, 3 ].map( () => crypto.randomInt( 1, 255 ) ).join( '.' );
const sink = path.join( tmp, 'delivery' );
const env = { ...process.env, WP_ENVIRONMENT_TYPE: 'local', POUSTA_OTP_IDENTITY_KEY: key };
let server;
let context;
let stale;
let second;
let browser;
let browserContext;
let secondBrowserContext;
let baseline;
let baseline2;
let flow = '';
let flow2 = '';
let completed = false;
let couponAttempt = false;
let orderAttempt = false;
let orderFixture;
let wishFixtureAttempt = false;
let purchaseUser = 0;
let zoneAttempt = false;
let purchaseAttempt = false;
let routineCleanup;
let routineGuestCleanup;

function db( payload ) {
	const result = spawnSync( php, [ phar, '--path=' + wpRoot, 'eval-file', path.join( __dirname, 'p09-http-db.php' ) ], {
		env, input: JSON.stringify( payload ), encoding: 'utf8', windowsHide: true,
	} );
	if ( result.status !== 0 ) throw new Error( 'Local fixture database check failed.' );
	return result.stdout.trim();
}
function dbAsync( payload ) {
	return new Promise( ( resolve, reject ) => {
		const child = spawn( php, [ phar, '--path=' + wpRoot, 'eval-file', path.join( __dirname, 'p09-http-db.php' ) ], { env, windowsHide: true } );
		let output = '';
		child.stdout.on( 'data', ( data ) => { output += data; } );
		child.on( 'error', reject );
		child.on( 'close', ( status ) => status === 0 ? resolve( JSON.parse( output ) ) : reject( new Error( 'Concurrent fixture failed.' ) ) );
		child.stdin.end( JSON.stringify( payload ) );
	} );
}
function check( value, message ) { if ( ! value ) throw new Error( message ); }
async function json( response, label ) {
	try { return await response.json(); } catch ( error ) { throw new Error( label + ' did not return JSON (HTTP ' + response.status() + ').' ); }
}
async function port() {
	return new Promise( ( resolve, reject ) => {
		const listener = net.createServer();
		listener.once( 'error', reject );
		listener.listen( 0, '127.0.0.1', () => { const p = listener.address().port; listener.close( () => resolve( p ) ); } );
	} );
}
async function browserPurchase( localPort, origin ) {
	browser = await chromium.launch( { executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true } );
	browserContext = await browser.newContext( { viewport: { width: 390, height: 844 }, extraHTTPHeaders: { 'X-Pousta-Test-Token': token } } );
	const page = await browserContext.newPage();
	page.setDefaultTimeout( 18000 );
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( error.message ) );
	check( baseline.variation && baseline.products.length && baseline.zones === 0 && Number.isFinite( baseline.stock ) && baseline.stock >= 2, 'Missing safe stock-managed demo variation or shipping baseline.' );
	const tag = crypto.randomBytes( 6 ).toString( 'hex' );
	const shots = path.join( root, '.private', 'p09d-' + tag );
	fs.mkdirSync( shots, { recursive: true } );
	async function capture( name ) {
		for ( const width of [ 390, 1280 ] ) {
			await page.setViewportSize( { width, height: width === 390 ? 844 : 900 } );
			check( await page.evaluate( () => document.documentElement.scrollWidth <= document.documentElement.clientWidth ), name + ' overflow at ' + width );
			await page.screenshot( { path: path.join( shots, name + '-' + width + '.png' ), fullPage: true, maskColor: '#e9e5dc', mask: [ page.locator( 'input, textarea, .woocommerce-customer-details, .woocommerce-order-overview__email, .woocommerce-MyAccount-content address, #customer_details' ) ] } );
		}
	}
	await page.goto( origin + '/wp5/?p=' + baseline.products[ 0 ] );
	const wishlistButton = page.locator( '[data-wishlist-toggle="' + baseline.products[ 0 ] + '"]' ).first();
	await wishlistButton.waitFor();
	await page.waitForFunction( ( id ) => ! document.querySelector( '[data-wishlist-toggle="' + id + '"]' ).disabled, baseline.products[ 0 ] );
	await wishlistButton.click();
	await page.waitForFunction( () => JSON.parse( localStorage.getItem( 'pousta-wishlist-v1' ) || '[]' ).length === 1 );
	await page.goto( origin + '/wp5/?p=' + baseline.variation_parent );
	await page.locator( 'form.variations_form' ).waitFor();
	for ( const [ name, value ] of Object.entries( baseline.variation_attributes ) ) {
		check( value, 'Demo variation has an unspecified attribute.' );
		await page.locator( 'form.variations_form select[name="' + name + '"]' ).selectOption( value );
	}
	await page.waitForFunction( ( variation ) => Number( document.querySelector( 'form.variations_form input.variation_id' )?.value ) === variation, baseline.variation );
	await page.locator( 'form.variations_form input.qty' ).fill( '2' );
	await page.locator( 'form.variations_form .single_add_to_cart_button' ).click();
	await page.waitForTimeout( 1000 );
	await page.goto( origin + '/wp5/cart/' );
	const cart = await page.evaluate( async ( fixture ) => {
		const url = ( route ) => '/wp5/index.php?rest_route=' + encodeURIComponent( '/wc/store/v1/' + route );
		const initial = await fetch( url( 'cart' ), { credentials: 'same-origin' } );
		const nonce = initial.headers.get( 'Nonce' );
		const call = ( route, data ) => fetch( url( route ), { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Nonce: nonce }, body: JSON.stringify( data ) } );
		const discounted = await call( 'cart/apply-coupon', { code: fixture.coupon } );
		return discounted.ok ? discounted.json() : { failed: 'coupon' };
	}, { variation: baseline.variation, coupon } );
	check( ! cart.failed && cart.items.length === 1 && cart.items[0].id === baseline.variation && cart.items[0].quantity === 2 && cart.coupons.some( ( item ) => item.code === coupon ), 'Guest cart setup failed.' );
	await page.goto( origin + '/wp5/checkout/' );
	await page.locator( '#pousta-phone' ).waitFor();
	await page.locator( '#pousta-phone' ).focus();
	await page.keyboard.press( 'Tab' );
	check( await page.evaluate( () => document.activeElement.matches( ':focus-visible' ) ), 'Keyboard focus was not visible.' );
	await capture( 'phone-entry' );
	await page.locator( '#pousta-phone' ).fill( phone );
	await page.locator( '[data-auth-phone] button[type=submit]' ).click();
	await page.locator( '[data-auth-code]:visible' ).waitFor();
	flow = ( await browserContext.cookies() ).find( ( cookie ) => cookie.name === 'pousta_otp_flow' )?.value || '';
	await capture( 'otp-verification' );
	let code = fs.readFileSync( sink, 'utf8' ); fs.unlinkSync( sink );
	await page.locator( '#pousta-code' ).fill( code === '999999' ? '000000' : '999999' );
	await page.locator( '[data-auth-code] button[type=submit]' ).click();
	await page.getByText( 'کد نادرست یا منقضی است', { exact: false } ).waitFor();
	await capture( 'otp-error' );
	await page.locator( '#pousta-code' ).fill( code );
	code = '';
	await page.locator( '[data-auth-code] button[type=submit]' ).click();
	await page.locator( 'form.checkout' ).waitFor();
	await page.waitForFunction( () => JSON.parse( localStorage.getItem( 'pousta-wishlist-v1' ) || '[]' ).length === 0 && document.querySelector( '[data-wishlist-count]' ).textContent.includes( '۱' ) );
	const probeUrl = origin + '/wp5/wp-admin/admin-ajax.php';
	const probe = await browserContext.request.post( probeUrl, { headers: { 'X-Pousta-Test-Token': token }, form: { action: 'pousta_http_probe' } } );
	const user = ( await json( probe, 'Authenticated customer' ) ).data;
	purchaseUser = user.id;
	check( user.proof && ! baseline.users.includes( purchaseUser ), 'Verified synthetic customer missing.' );
	const cacheResponse = await page.goto( origin + '/wp5/my-account/' );
	check( /no-store|private/i.test( cacheResponse.headers()['cache-control'] || '' ), 'Account response permits public caching.' );
	await capture( 'account-dashboard' );
	const wishUrl = origin + '/wp5/index.php?rest_route=' + encodeURIComponent( '/pousta/v1/wishlist' );
	const wishResponse = await browserContext.request.get( wishUrl, { headers: { 'X-Pousta-Test-Token': token, 'X-WP-Nonce': user.nonce } } );
	check( /no-store|private/i.test( wishResponse.headers()['cache-control'] || '' ) && ( await json( wishResponse, 'Private wishlist' ) ).items.includes( baseline.products[ 0 ] ), 'Private wishlist cache or merge failed.' );
	await page.locator( '[data-drawer="pousta-wishlist"]' ).first().click();
	await page.locator( '#pousta-wishlist [data-wishlist-toggle][aria-pressed="true"]' ).waitFor();
	await capture( 'wishlist-drawer' );
	await page.locator( '#pousta-wishlist [data-close-drawer]' ).click();
	await page.locator( '.woocommerce-MyAccount-navigation a[href*="pousta-wishlist"]' ).click();
	await page.locator( '.woocommerce-MyAccount-content [data-wishlist-toggle][aria-pressed="true"]' ).waitFor();
	await capture( 'account-wishlist' );
	await page.goto( origin + '/wp5/my-account/edit-account/' );
	await page.locator( '#account_email' ).waitFor();
	await capture( 'profile' );
	await page.goto( origin + '/wp5/my-account/edit-address/' );
	await page.locator( '.woocommerce-MyAccount-content' ).waitFor();
	await capture( 'addresses' );
	await page.goto( origin + '/wp5/checkout/' );
	const existing = await page.evaluate( async () => { const r = await fetch( '/wp5/index.php?rest_route=' + encodeURIComponent( '/wc/store/v1/cart' ), { credentials: 'same-origin' } ); return { body: await r.json(), nonce: r.headers.get( 'Nonce' ) }; } );
	check( existing.body.items.length === 1 && existing.body.items[0].id === baseline.variation && existing.body.items[0].quantity === 2 && existing.body.coupons.some( ( item ) => item.code === coupon ), 'OTP changed cart or coupon.' );
	const address = { first_name: 'آزمایش', last_name: 'پوستا', address_1: 'نشانی آزمایشی', city: 'اهواز', state: 'KHZ', postcode: '1234567890', country: 'IR', email: 'p09d-' + tag + '@example.com', phone };
	purchaseAttempt = true;
	const missing = await browserContext.request.post( origin + '/wp5/index.php?rest_route=' + encodeURIComponent( '/wc/store/v1/checkout' ), { headers: { 'X-Pousta-Test-Token': token, Nonce: existing.nonce, 'X-WP-Nonce': user.nonce }, data: { billing_address: address, shipping_address: address, payment_method: 'cod', payment_data: [] } } );
	const missingBody = await json( missing, 'Missing shipping checkout' );
	check( missing.status() === 400 && missingBody.code === 'pousta_shipping_unavailable', 'Authenticated Store API missing-shipping result: HTTP ' + missing.status() + ', code=' + missingBody.code );
	check( db( { mode: 'expire-proof', phone, ip, flow, user_id: purchaseUser, users: baseline.users } ) === 'expired', 'Could not expire synthetic proof.' );
	const expired = await browserContext.request.post( origin + '/wp5/index.php?rest_route=' + encodeURIComponent( '/wc/store/v1/checkout' ), { headers: { 'X-Pousta-Test-Token': token, Nonce: existing.nonce, 'X-WP-Nonce': user.nonce }, data: { billing_address: address, shipping_address: address, payment_method: 'cod' } } );
	check( expired.status() === 401, 'Expired OTP session could initiate Store API order.' );
	const expiredClassic = await browserContext.request.post( origin + '/wp5/?wc-ajax=checkout', { headers: { 'X-Pousta-Test-Token': token }, form: { 'woocommerce-process-checkout-nonce': user.checkout_nonce } } );
	const expiredClassicBody = await json( expiredClassic, 'Expired classic checkout' );
	check( expiredClassicBody.result === 'failure' && String( expiredClassicBody.messages ).includes( 'تأیید شماره' ), 'Expired OTP session passed classic checkout.' );
	await page.goto( origin + '/wp5/checkout/' );
	await page.locator( '#pousta-phone' ).fill( phone );
	await page.locator( '[data-auth-phone] button[type=submit]' ).click();
	await page.locator( '[data-auth-code]:visible' ).waitFor();
	code = fs.readFileSync( sink, 'utf8' ); fs.unlinkSync( sink );
	await page.locator( '#pousta-code' ).fill( code ); code = '';
	await page.locator( '[data-auth-code] button[type=submit]' ).click();
	await page.locator( 'form.checkout' ).waitFor();
	zoneAttempt = true;
	const zone = JSON.parse( db( { mode: 'p09d-zone-create', phone, ip, marker: orderMarker } ) );
	check( zone.zone && zone.method, 'Temporary native shipping setup failed.' );
	await page.reload();
	await page.locator( '#billing_first_name' ).waitFor();
	await capture( 'authenticated-checkout' );
	await page.locator( '#billing_first_name' ).fill( address.first_name );
	await page.locator( '#billing_last_name' ).fill( address.last_name );
	await page.locator( '#billing_address_1' ).fill( address.address_1 );
	await page.locator( '#billing_postcode' ).fill( address.postcode );
	await page.locator( '#billing_phone' ).fill( phone );
	await page.locator( '#billing_email' ).fill( address.email );
	const state = page.locator( '#billing_state' );
	if ( await state.count() && await state.evaluate( ( el ) => el.tagName.toLowerCase() ) === 'select' ) { const choices = await state.locator( 'option' ).evaluateAll( ( nodes ) => nodes.map( ( node ) => node.value ).filter( Boolean ) ); if ( choices.length ) await state.selectOption( choices[0] ); }
	const city = page.locator( '#billing_city' );
	if ( await city.evaluate( ( el ) => el.tagName.toLowerCase() ) === 'select' ) { await page.waitForTimeout( 2000 ); const choices = await city.locator( 'option' ).evaluateAll( ( nodes ) => nodes.map( ( node ) => node.value ).filter( Boolean ) ); check( choices.length, 'No synthetic city available.' ); await city.selectOption( choices[0] ); } else await city.fill( address.city );
	await page.locator( 'input[name^="shipping_method"]' ).first().waitFor( { state: 'attached' } );
	check( await page.locator( 'input[name^="shipping_method"]' ).first().inputValue() === 'flat_rate:' + zone.method, 'Native test shipping method not selected.' );
	await page.locator( '#payment_method_cod' ).waitFor( { state: 'attached' } );
	await page.locator( '#payment_method_cod' ).check( { force: true } );
	await page.waitForTimeout( 2500 );
	await page.locator( '#place_order' ).click();
	await page.waitForURL( /order-received/, { timeout: 60000 } ).catch( async () => {
		const messages = ( await page.locator( '.woocommerce-error' ).allTextContents() ).join( ' ' ).replace( /[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/g, '[email]' ).replace( /[0-9۰-۹٠-٩]{7,}/g, '[number]' );
		throw new Error( 'Native checkout did not reach receipt: ' + messages.slice( 0, 300 ) );
	} );
	const receipt = new URL( page.url() );
	check( receipt.origin === origin, 'Unexpected order receipt origin.' );
	await page.locator( '.woocommerce-order' ).waitFor();
	await capture( 'order-confirmation' );
	const orders = JSON.parse( db( { mode: 'p09d-orders-inspect', phone, ip, user_id: purchaseUser, users: baseline.users, marker: orderMarker } ) );
	const created = orders.find( ( order ) => order.created_via === 'checkout' );
	check( created && created.customer_id === purchaseUser && created.payment === 'cod' && Number( created.shipping ) === 40000 && Number( created.discount ) === 1 && created.lines.length === 1 && created.lines[0].variation === baseline.variation && created.lines[0].qty === 2 && Number( created.lines[0].reduced ) === 2 && Number( created.total ) === Number( created.lines[0].total ) + Number( created.shipping ) && created.notifications === 0, 'Native order totals, ownership, stock or notification evidence failed.' );
	const stock = JSON.parse( db( { mode: 'p09d-state', phone, ip, stock_id: baseline.stock_id } ) );
	check( Number( stock.stock ) === Number( baseline.stock ) - 2, 'Native stock was not reduced as expected.' );
	await page.goto( origin + '/wp5/my-account/orders/' );
	await page.locator( '.woocommerce-orders-table' ).waitFor();
	check( ( await page.locator( '.woocommerce-orders-table' ).innerText() ).includes( String( created.id ) ), 'New checkout order missing from account.' );
	await capture( 'order-history' );
	await page.goto( origin + '/wp5/my-account/?pousta-wishlist=1' );
	await page.locator( '.woocommerce-MyAccount-content [data-wishlist-toggle][aria-pressed="true"]' ).waitFor();
	await page.locator( '.woocommerce-MyAccount-navigation a[href*="customer-logout"]' ).click();
	await page.locator( '[data-auth-phone]:visible' ).waitFor();
	await page.goBack( { waitUntil: 'domcontentloaded' } );
	await page.waitForTimeout( 500 );
	check( await page.locator( '.woocommerce-MyAccount-content [data-wishlist-toggle]' ).count() === 0 && await page.locator( '[data-auth-phone]:visible' ).count() === 1, 'Browser Back exposed previous customer wishlist.' );
	await page.goBack( { waitUntil: 'domcontentloaded' } );
	await page.waitForTimeout( 500 );
	check( await page.locator( '.woocommerce-orders-table' ).count() === 0 && await page.locator( '[data-auth-phone]:visible' ).count() === 1, 'Browser Back exposed previous customer orders.' );
	await page.goto( origin + '/wp5/my-account/?pousta-wishlist=1' );
	check( await page.locator( '.woocommerce-MyAccount-navigation' ).count() === 0, 'Logout exposed account information.' );
	const password = crypto.randomBytes( 32 ).toString( 'hex' );
	const passwordUser = JSON.parse( db( { mode: 'test-password', phone, ip, user_id: purchaseUser, users: baseline.users, password } ) );
	const passwordContext = await browser.newContext( { extraHTTPHeaders: { 'X-Pousta-Test-Token': token } } );
	const passwordPage = await passwordContext.newPage();
	await passwordPage.goto( origin + '/wp5/wp-login.php?redirect_to=' + encodeURIComponent( origin + '/wp5/my-account/' ) );
	await passwordPage.locator( '#user_login' ).fill( passwordUser.login );
	await passwordPage.locator( '#user_pass' ).fill( password );
	await passwordPage.locator( '#wp-submit' ).click();
	await passwordPage.locator( '[data-auth-phone]:visible' ).waitFor();
	const passProbe = ( await json( await passwordContext.request.post( probeUrl, { headers: { 'X-Pousta-Test-Token': token }, form: { action: 'pousta_http_probe' } } ), 'Password-only customer' ) ).data;
	check( passProbe.id === purchaseUser && ! passProbe.proof, 'Password-only fixture not authenticated correctly.' );
	const passwordCheckout = await passwordContext.request.post( origin + '/wp5/index.php?rest_route=' + encodeURIComponent( '/wc/store/v1/checkout' ), { headers: { 'X-Pousta-Test-Token': token, 'X-WP-Nonce': passProbe.nonce }, data: { billing_address: address, shipping_address: address, payment_method: 'cod' } } );
	check( passwordCheckout.status() === 401, 'Password-only session could initiate Store API order.' );
	await passwordPage.goto( origin + '/wp5/cart/' );
	const passCart = await passwordPage.evaluate( async ( variation ) => {
		const url = ( route ) => '/wp5/index.php?rest_route=' + encodeURIComponent( '/wc/store/v1/' + route );
		const first = await fetch( url( 'cart' ), { credentials: 'same-origin' } );
		const response = await fetch( url( 'cart/add-item' ), { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Nonce: first.headers.get( 'Nonce' ) }, body: JSON.stringify( { id: variation, quantity: 1 } ) } );
		return response.ok;
	}, baseline.variation );
	check( passCart, 'Password-only test could not create native cart.' );
	const passClassic = await passwordContext.request.post( origin + '/wp5/?wc-ajax=checkout', { headers: { 'X-Pousta-Test-Token': token }, form: { 'woocommerce-process-checkout-nonce': passProbe.checkout_nonce } } );
	const passClassicBody = await json( passClassic, 'Password-only classic checkout' );
	check( passClassicBody.result === 'failure' && String( passClassicBody.messages ).includes( 'تأیید شماره' ), 'Password-only session passed classic checkout.' );
	await passwordContext.close();
	check( errors.length === 0, 'Browser errors: ' + errors.join( '; ' ).slice( 0, 300 ) );
	console.log( 'P09-D screenshots: .private/p09d-' + tag );
	completed = true;
}
async function browserJourney( localPort, origin ) {
	browser = await chromium.launch( { executablePath: 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true } );
	browserContext = await browser.newContext( { viewport: { width: 390, height: 844 }, extraHTTPHeaders: { 'X-Pousta-Test-Token': token } } );
	const page = await browserContext.newPage();
	page.setDefaultTimeout( 12000 );
	const noJsContext = await browser.newContext( { javaScriptEnabled: false, extraHTTPHeaders: { 'X-Pousta-Test-Token': token } } );
	const noJsPage = await noJsContext.newPage();
	await noJsPage.goto( origin + '/wp5/my-account/' );
	check( await noJsPage.locator( '[data-auth-phone]' ).getAttribute( 'method' ) === 'post' && await noJsPage.locator( '[data-auth-code]' ).getAttribute( 'method' ) === 'post' && await noJsPage.locator( '#pousta-phone' ).isDisabled() && await noJsPage.locator( '#pousta-code' ).isDisabled(), 'Uninitialized OTP form was not fail-closed.' );
	await noJsContext.close();
	const corruptContext = await browser.newContext( { extraHTTPHeaders: { 'X-Pousta-Test-Token': token } } );
	const corruptPage = await corruptContext.newPage();
	await corruptPage.goto( origin + '/wp5/my-account/' );
	await corruptPage.evaluate( () => localStorage.setItem( 'pousta-wishlist-v1', '{broken' ) );
	await corruptPage.reload();
	await corruptPage.waitForFunction( () => document.querySelector( '[data-wishlist-status]' ).textContent.includes( 'نامعتبر' ) );
	await corruptContext.close();
	const blockedStorage = await browser.newContext( { extraHTTPHeaders: { 'X-Pousta-Test-Token': token } } );
	await blockedStorage.addInitScript( () => { Object.defineProperty( window, 'localStorage', { get() { throw new Error( 'storage-disabled' ); } } ); } );
	const blockedPage = await blockedStorage.newPage();
	await blockedPage.goto( origin + '/wp5/my-account/' );
	await blockedPage.waitForFunction( () => document.querySelector( '[data-wishlist-status]' ).textContent.includes( 'دسترس نیست' ) );
	await blockedStorage.close();
	const unauthorized = await browserContext.request.get( origin + '/wp5/index.php?rest_route=' + encodeURIComponent( '/pousta/v1/wishlist' ), { headers: { 'X-Pousta-Test-Token': token } } );
	check( [ 401, 403 ].includes( unauthorized.status() ), 'Guest accessed private wishlist.' );
	await page.clock.install();
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( error.message ) );
	check( baseline.variation > 0, 'No suitable demo variation for cart test.' );
	check( baseline.products.length >= 2, 'Need two existing public demo products.' );
	const productId = baseline.products[ 0 ];
	await page.goto( origin + '/wp5/?p=' + productId );
	const wishButton = page.locator( '[data-wishlist-toggle="' + productId + '"]' ).first();
	await wishButton.waitFor();
	await page.waitForFunction( ( id ) => ! document.querySelector( '[data-wishlist-toggle="' + id + '"]' ).disabled, productId );
	await wishButton.click();
	await page.waitForFunction( ( id ) => JSON.parse( localStorage.getItem( 'pousta-wishlist-v1' ) || '[]' ).includes( id ), productId );
	await page.reload();
	await page.waitForFunction( ( id ) => document.querySelector( '[data-wishlist-toggle="' + id + '"]' ).getAttribute( 'aria-pressed' ) === 'true', productId );
	await wishButton.click();
	await page.waitForFunction( () => JSON.parse( localStorage.getItem( 'pousta-wishlist-v1' ) || '[]' ).length === 0 );
	await wishButton.click();
	await page.waitForFunction( ( id ) => JSON.parse( localStorage.getItem( 'pousta-wishlist-v1' ) || '[]' ).includes( id ), productId );
	await page.goto( origin + '/wp5/cart/', { waitUntil: 'domcontentloaded' } );
	const cartBefore = await page.evaluate( async ( fixture ) => {
		const url = ( route ) => '/wp5/index.php?rest_route=' + encodeURIComponent( '/wc/store/v1/' + route );
		const first = await fetch( url( 'cart' ), { credentials: 'same-origin' } );
		const nonce = first.headers.get( 'Nonce' );
		if ( ! first.ok || ! nonce ) return { error: 'cart-init' };
		const call = ( route, data ) => fetch( url( route ), { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Nonce: nonce }, body: JSON.stringify( data ) } );
		const added = await call( 'cart/add-item', { id: fixture.variation, quantity: 2 } );
		if ( ! added.ok ) return { error: 'cart-add', status: added.status };
		const discounted = await call( 'cart/apply-coupon', { code: fixture.coupon } );
		if ( ! discounted.ok ) return { error: 'coupon', status: discounted.status };
		return discounted.json();
	}, { variation: baseline.variation, coupon } );
	check( ! cartBefore.error && cartBefore.items.length === 1 && cartBefore.items[0].id === baseline.variation && cartBefore.items[0].quantity === 2 && cartBefore.coupons.some( ( item ) => item.code === coupon ), 'Guest variation cart or coupon setup failed: ' + ( cartBefore.error || '' ) );
	await page.goto( origin + '/wp5/checkout/?redirect_to=https%3A%2F%2Fforeign.invalid%2F', { waitUntil: 'domcontentloaded' } );
	await page.locator( '[data-pousta-auth]' ).waitFor();
	check( await page.locator( 'html' ).getAttribute( 'dir' ) === 'rtl', 'Account direction is not RTL.' );
	check( await page.evaluate( () => document.documentElement.scrollWidth <= document.documentElement.clientWidth ), 'Mobile account overflow.' );
	const screenshots = path.join( root, '.private' );
	fs.mkdirSync( screenshots, { recursive: true } );
	const tag = crypto.randomBytes( 6 ).toString( 'hex' );
	await page.screenshot( { path: path.join( screenshots, 'p09b-auth-' + tag + '.png' ), fullPage: true } );
	await page.setViewportSize( { width: 1280, height: 900 } );
	await page.screenshot( { path: path.join( screenshots, 'p09b-auth-desktop-' + tag + '.png' ), fullPage: true } );
	await page.setViewportSize( { width: 390, height: 844 } );
	const localizedPhone = phone.replace( /[0-9]/g, ( digit ) => '۰۱۲۳۴۵۶۷۸۹'[ Number( digit ) ] );
	await page.locator( '#pousta-phone' ).fill( localizedPhone );
	fs.writeFileSync( sink + '.fail', '1' );
	await page.locator( '[data-auth-phone] button[type=submit]' ).click();
	await page.getByText( 'ارسال کد انجام نشد.', { exact: false } ).waitFor();
	fs.unlinkSync( sink + '.fail' );
	await page.locator( '[data-auth-phone] button[type=submit]' ).click();
	await page.locator( '[data-auth-code]:visible' ).waitFor();
	flow = ( await browserContext.cookies() ).find( ( cookie ) => cookie.name === 'pousta_otp_flow' )?.value || '';
	check( /^[a-f0-9]{64}$/.test( flow ) && fs.existsSync( sink ), 'Browser flow or synthetic delivery missing.' );
	let code = fs.readFileSync( sink, 'utf8' ); fs.unlinkSync( sink );
	await page.locator( '#pousta-code' ).fill( code === '999999' ? '000000' : '999999' );
	await page.locator( '[data-auth-code] button[type=submit]' ).click();
	await page.getByText( 'کد نادرست یا منقضی است', { exact: false } ).waitFor();
	check( await page.locator( '[data-auth-resend]' ).isDisabled(), 'Resend cooldown was not displayed.' );
	check( db( { mode: 'cooldown', phone, ip, flow } ) === 'updated', 'Cooldown fixture failed.' );
	await page.clock.fastForward( 61000 );
	await page.locator( '[data-auth-resend]' ).click();
	await page.waitForFunction( () => document.querySelector( '[data-auth-status]' ).textContent.includes( 'اگر ارسال' ) );
	code = fs.readFileSync( sink, 'utf8' ); fs.unlinkSync( sink );
	check( db( { mode: 'expire', phone, ip, flow } ) === 'updated', 'Expiry fixture failed.' );
	await page.locator( '#pousta-code' ).fill( code );
	await page.locator( '[data-auth-code] button[type=submit]' ).click();
	await page.getByText( 'کد نادرست یا منقضی است', { exact: false } ).waitFor();
	await page.locator( '[data-auth-change]' ).click();
	check( await page.locator( '[data-auth-phone]' ).isVisible(), 'Change phone failed.' );
	check( db( { mode: 'cooldown', phone, ip, flow } ) === 'updated', 'Second cooldown fixture failed.' );
	await page.locator( '[data-auth-phone] button[type=submit]' ).click();
	await page.locator( '[data-auth-code]:visible' ).waitFor();
	code = fs.readFileSync( sink, 'utf8' ); fs.unlinkSync( sink );
	await page.locator( '#pousta-code' ).fill( code.replace( /[0-9]/g, ( digit ) => '٠١٢٣٤٥٦٧٨٩'[ Number( digit ) ] ) );
	let failMerge = true;
	await page.route( '**/*', async ( route ) => {
		if ( failMerge && route.request().method() === 'POST' && route.request().url().includes( 'wishlist' ) && ( route.request().postData() || '' ).includes( '"merge"' ) ) {
			failMerge = false;
			await route.fulfill( { status: 503, body: '{}' } );
		} else { await route.continue(); }
	} );
	await Promise.all( [ page.waitForURL( /checkout/ ), page.locator( '[data-auth-code] button[type=submit]' ).click() ] );
	await page.locator( 'form.checkout' ).waitFor();
	await page.waitForFunction( () => document.querySelector( '[data-wishlist-status]' ).textContent.includes( 'انتقال' ) );
	check( await page.evaluate( ( id ) => JSON.parse( localStorage.getItem( 'pousta-wishlist-v1' ) || '[]' ).includes( id ), productId ), 'Failed merge lost guest data.' );
	await page.unrouteAll();
	await page.reload();
	await page.waitForFunction( () => JSON.parse( localStorage.getItem( 'pousta-wishlist-v1' ) || '[]' ).length === 0 );
	await page.waitForFunction( () => document.querySelector( '[data-wishlist-count]' ).textContent.includes( '۱' ) );
	await page.locator( '[data-drawer="pousta-wishlist"]' ).first().click();
	await page.locator( '#pousta-wishlist [data-wishlist-toggle="' + productId + '"][aria-pressed="true"]' ).waitFor();
	await page.screenshot( { path: path.join( screenshots, 'p09c-wishlist-mobile-' + tag + '.png' ), fullPage: true } );
	await page.locator( '#pousta-wishlist [data-close-drawer]' ).click();
	check( page.url().startsWith( origin + '/wp5/checkout/' ), 'Checkout return escaped the site.' );
	const cartAfter = await page.evaluate( async () => {
		const response = await fetch( '/wp5/index.php?rest_route=' + encodeURIComponent( '/wc/store/v1/cart' ), { credentials: 'same-origin' } );
		return response.json();
	} );
	check( cartAfter.items.length === 1 && cartAfter.items[0].id === baseline.variation && cartAfter.items[0].quantity === 2 && cartAfter.coupons.some( ( item ) => item.code === coupon ), 'Cart, variation, quantity or coupon changed during login.' );
	await page.goto( origin + '/wp5/my-account/' );
	await page.locator( '.woocommerce-MyAccount-navigation' ).waitFor();
	await page.locator( '.woocommerce-MyAccount-navigation a[href*="pousta-wishlist"]' ).click();
	await page.waitForSelector( '[data-wishlist-products] [data-wishlist-toggle="' + productId + '"][aria-pressed="true"]' );
	check( await page.locator( '.woocommerce-MyAccount-navigation a[aria-current="page"][href*="pousta-wishlist"]' ).count() === 1, 'Wishlist navigation current state is incorrect.' );
	await page.setViewportSize( { width: 1280, height: 900 } );
	await page.screenshot( { path: path.join( screenshots, 'p09c-wishlist-desktop-' + tag + '.png' ), fullPage: true } );
	await page.goto( origin + '/wp5/my-account/' );
	check( ( await browserContext.cookies() ).some( ( cookie ) => cookie.name.startsWith( 'wordpress_logged_in_' ) ), 'Browser did not receive native login cookie.' );
	await page.setViewportSize( { width: 1280, height: 900 } );
	check( await page.evaluate( () => document.documentElement.scrollWidth <= document.documentElement.clientWidth ), 'Desktop account overflow.' );
	await page.screenshot( { path: path.join( screenshots, 'p09b-account-' + tag + '.png' ), fullPage: true } );
	await page.setViewportSize( { width: 390, height: 844 } );
	check( await page.evaluate( () => document.documentElement.scrollWidth <= document.documentElement.clientWidth ), 'Mobile account overflow.' );
	await page.screenshot( { path: path.join( screenshots, 'p09b-account-mobile-' + tag + '.png' ), fullPage: true } );
	await page.setViewportSize( { width: 1280, height: 900 } );
	await page.goto( origin + '/wp5/my-account/edit-account/' );
	await page.locator( '#account_email' ).waitFor();
	check( await page.locator( 'input[type=password]' ).count() === 0, 'Customer password form is visible.' );
	await page.locator( '#account_first_name' ).fill( 'نمونه' );
	await page.locator( '#account_last_name' ).fill( 'آزمایشی' );
	await page.locator( '#account_display_name' ).fill( 'مشتری آزمایشی' );
	await page.locator( '#account_email' ).fill( 'not-an-email' );
	await page.locator( 'form.edit-account' ).evaluate( ( form ) => { form.noValidate = true; } );
	await Promise.all( [ page.waitForNavigation( { waitUntil: 'domcontentloaded' } ), page.locator( 'form.edit-account button[type=submit]' ).click() ] );
	await page.locator( '.woocommerce-error' ).waitFor();
	await page.locator( '#account_first_name' ).fill( 'نمونه' );
	await page.locator( '#account_last_name' ).fill( 'آزمایشی' );
	await page.locator( '#account_display_name' ).fill( 'مشتری آزمایشی' );
	await page.locator( '#account_email' ).fill( 'p09b-' + tag + '@example.com' );
	await Promise.all( [ page.waitForNavigation( { waitUntil: 'domcontentloaded' } ), page.locator( 'form.edit-account button[type=submit]' ).click() ] );
	await page.locator( '.woocommerce-message' ).waitFor().catch( async () => { throw new Error( 'Valid account save failed: ' + ( await page.locator( '.woocommerce-error' ).allTextContents() ).join( ' ' ).replace( /[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/g, '[email]' ).slice( 0, 300 ) ); } );
	check( await page.locator( '#account_display_name' ).inputValue() === 'مشتری آزمایشی', 'Native account details were not saved.' );
	await page.goto( origin + '/wp5/my-account/edit-address/' );
	check( await page.locator( '.woocommerce-MyAccount-content' ).count() === 1, 'Native addresses not displayed.' );
	await page.goto( origin + '/wp5/my-account/edit-address/billing/' );
	const billing = page.locator( 'form' ).filter( { has: page.locator( '#billing_first_name' ) } );
	await billing.waitFor();
	await billing.evaluate( ( form ) => { form.noValidate = true; } );
	await billing.locator( 'button[type=submit]' ).click();
	await page.locator( '.woocommerce-error' ).waitFor();
	await page.goto( origin + '/wp5/my-account/orders/' );
	check( await page.locator( '.woocommerce-MyAccount-content' ).count() === 1, 'Native orders not displayed.' );
	const probeUrl = origin + '/wp5/wp-admin/admin-ajax.php';
	let probe = await browserContext.request.post( probeUrl, { headers: { 'X-Pousta-Test-Token': token }, form: { action: 'pousta_http_probe' } } );
	const firstProbe = ( await json( probe, 'Browser account probe' ) ).data;
	const firstId = firstProbe.id;
	const wishlistUrl = origin + '/wp5/index.php?rest_route=' + encodeURIComponent( '/pousta/v1/wishlist' );
	const wishHeaders = { 'X-Pousta-Test-Token': token, 'X-WP-Nonce': firstProbe.nonce };
	const privatePost = ( data, headers = wishHeaders ) => browserContext.request.post( wishlistUrl, { headers, data } );
	check( ( await browserContext.request.get( wishlistUrl, { headers: { 'X-Pousta-Test-Token': token, 'X-WP-Nonce': 'invalid' } } ) ).status() === 403, 'Invalid wishlist nonce accepted.' );
	let wishResult = await json( await privatePost( { operation: 'merge', ids: [ productId, productId, baseline.products[ 1 ], -1, 'bad' ] } ), 'Wishlist merge' );
	check( wishResult.items.length === 2 && wishResult.rejected.length === 2, 'Deduplication or invalid-ID rejection failed.' );
	wishResult = await json( await privatePost( { operation: 'merge', ids: [ productId, baseline.products[ 1 ] ] } ), 'Repeated wishlist merge' );
	check( wishResult.items.length === 2 && wishResult.accepted.length === 2, 'Repeated wishlist merge changed result.' );
	wishResult = await json( await privatePost( { operation: 'remove', ids: [ baseline.products[ 1 ] ] } ), 'Wishlist removal' );
	check( wishResult.items.length === 1 && wishResult.items[ 0 ] === productId, 'Authenticated removal failed.' );
	wishFixtureAttempt = true;
	const synthetic = JSON.parse( db( { mode: 'wish-fixtures-create', phone, ip, marker: wishMarker } ) );
	check( synthetic.length === 103, 'Wishlist product fixtures missing.' );
	const publicUrl = origin + '/wp5/index.php?rest_route=' + encodeURIComponent( '/pousta/v1/wishlist/products' );
	const visibilityResponse = await browserContext.request.post( publicUrl, { headers: { 'X-Pousta-Test-Token': token }, data: { ids: [ synthetic[ 100 ], synthetic[ 101 ], synthetic[ 102 ], 2147483647 ] } } );
	const visible = await json( visibilityResponse, 'Public product visibility' );
	check( visible.products.length === 1 && visible.products[ 0 ].id === synthetic[ 100 ] && visible.products[ 0 ].html.includes( 'ناموجود' ), 'Private, protected, deleted or out-of-stock product handling failed.' );
	wishResult = await json( await privatePost( { operation: 'merge', ids: synthetic.slice( 0, 100 ) } ), 'Capacity merge' );
	check( wishResult.items.length === 100 && wishResult.accepted.length === 99 && wishResult.excess.length === 1 && wishResult.rejected.length === 0, 'Wishlist capacity was not enforced.' );
	check( db( { mode: 'wish-fixture-delete', phone, ip, marker: wishMarker, product_id: synthetic[ 0 ] } ) === 'removed', 'Deleted-product fixture failed.' );
	wishResult = await json( await browserContext.request.get( wishlistUrl, { headers: wishHeaders } ), 'Deleted product pruning' );
	check( ! wishResult.items.includes( synthetic[ 0 ] ) && wishResult.items.length === 99, 'Deleted product remained in wishlist.' );
	check( db( { mode: 'wish-clear', phone, ip, user_id: firstId, users: baseline.users } ) === 'cleared', 'Could not reset disposable wishlist.' );
	const workers = [ synthetic[ 1 ], synthetic[ 2 ] ].map( ( product_id ) => dbAsync( { mode: 'wish-add', phone, ip, user_id: firstId, users: baseline.users, product_id } ) );
	await Promise.all( workers );
	wishResult = await json( await browserContext.request.get( wishlistUrl, { headers: wishHeaders } ), 'Concurrent wishlist' );
	check( wishResult.items.includes( synthetic[ 1 ] ) && wishResult.items.includes( synthetic[ 2 ] ) && wishResult.items.length === 2, 'Concurrent updates lost a product.' );
	check( db( { mode: 'wish-clear', phone, ip, user_id: firstId, users: baseline.users } ) === 'cleared', 'Could not reset concurrent fixtures.' );
	await privatePost( { operation: 'add', ids: [ productId ] } );
	check( db( { mode: 'wish-fixtures-remove', phone, ip, marker: wishMarker } ) === 'removed', 'Wishlist fixtures cleanup failed.' );
	wishFixtureAttempt = false;
	orderAttempt = true;
	orderFixture = JSON.parse( db( { mode: 'order-create', phone, ip, user_id: firstId, users: baseline.users, marker: orderMarker } ) );
	check( orderFixture.id > 0 && orderFixture.key, 'Offline order fixture failed.' );
	await page.goto( origin + '/wp5/my-account/view-order/' + orderFixture.id + '/' );
	await page.locator( '.woocommerce-order-details' ).waitFor();
	const payPage = await page.goto( origin + '/wp5/checkout/order-pay/' + orderFixture.id + '/?pay_for_order=true&key=' + encodeURIComponent( orderFixture.key ) );
	check( payPage.status() === 200 && await page.locator( '[data-pousta-auth]' ).count() === 0, 'Existing order payment route was intercepted.' );
	const receipt = await page.goto( origin + '/wp5/checkout/order-received/' + orderFixture.id + '/?key=' + encodeURIComponent( orderFixture.key ) );
	check( receipt.status() === 200 && await page.locator( '[data-pousta-auth]' ).count() === 0, 'Order confirmation route was intercepted.' );
	secondBrowserContext = await browser.newContext( { viewport: { width: 390, height: 844 }, extraHTTPHeaders: { 'X-Pousta-Test-Token': token } } );
	const otherPage = await secondBrowserContext.newPage();
	await otherPage.goto( origin + '/wp5/my-account/' );
	await otherPage.locator( '#pousta-phone' ).fill( phone2 );
	await otherPage.locator( '[data-auth-phone] button[type=submit]' ).click();
	await otherPage.locator( '[data-auth-code]:visible' ).waitFor();
	flow2 = ( await secondBrowserContext.cookies() ).find( ( cookie ) => cookie.name === 'pousta_otp_flow' )?.value || '';
	let otherCode = fs.readFileSync( sink, 'utf8' ); fs.unlinkSync( sink );
	await otherPage.locator( '#pousta-code' ).fill( otherCode );
	otherCode = '';
	await otherPage.locator( '[data-auth-code] button[type=submit]' ).click();
	await otherPage.locator( '.woocommerce-MyAccount-navigation' ).waitFor();
	const secondProbe = ( await json( await secondBrowserContext.request.post( probeUrl, { headers: { 'X-Pousta-Test-Token': token }, form: { action: 'pousta_http_probe' } } ), 'Second customer probe' ) ).data;
	const secondWishlist = await secondBrowserContext.request.get( wishlistUrl, { headers: { 'X-Pousta-Test-Token': token, 'X-WP-Nonce': secondProbe.nonce } } );
	check( ( await json( secondWishlist, 'Second wishlist' ) ).items.length === 0, 'Customer wishlists leaked across accounts.' );
	const secondMutation = await secondBrowserContext.request.post( wishlistUrl, { headers: { 'X-Pousta-Test-Token': token, 'X-WP-Nonce': secondProbe.nonce }, data: { operation: 'add', ids: [ baseline.products[ 1 ] ], user_id: firstId } } );
	check( ( await json( secondMutation, 'Second wishlist mutation' ) ).items.includes( baseline.products[ 1 ] ), 'Second customer could not save own wishlist.' );
	wishResult = await json( await browserContext.request.get( wishlistUrl, { headers: wishHeaders } ), 'First wishlist isolation' );
	check( wishResult.items.length === 1 && wishResult.items[ 0 ] === productId, 'Client user ID changed another customer wishlist.' );
	await otherPage.goto( origin + '/wp5/my-account/view-order/' + orderFixture.id + '/' );
	check( await otherPage.locator( '.woocommerce-order-details' ).count() === 0 && await otherPage.locator( '.woocommerce-error, .woocommerce-notice--error' ).count() > 0, 'Another customer accessed the order.' );
	await page.goto( origin + '/wp5/my-account/orders/' );
	await page.locator( '.woocommerce-MyAccount-navigation a[href*="customer-logout"]' ).click();
	await page.locator( '[data-auth-phone]:visible' ).waitFor().catch( () => { throw new Error( 'Returning login form missing at ' + new URL( page.url() ).pathname ); } );
	await page.waitForFunction( () => document.querySelector( '[data-wishlist-count]' ).hidden );
	check( await page.evaluate( () => JSON.parse( localStorage.getItem( 'pousta-wishlist-v1' ) || '[]' ).length === 0 ), 'Private wishlist leaked to guest storage after logout.' );
	check( db( { mode: 'cooldown', phone, ip, flow } ) === 'updated', 'Returning login cooldown fixture failed.' );
	await page.locator( '#pousta-phone' ).fill( phone );
	await page.locator( '[data-auth-phone] button[type=submit]' ).click();
	await page.locator( '[data-auth-code]:visible' ).waitFor();
	code = fs.readFileSync( sink, 'utf8' ); fs.unlinkSync( sink );
	await page.locator( '#pousta-code' ).fill( code );
	await page.locator( '[data-auth-code] button[type=submit]' ).click();
	await page.locator( '.woocommerce-MyAccount-navigation' ).waitFor();
	await page.waitForFunction( () => document.querySelector( '[data-wishlist-count]' ).textContent.includes( '۱' ) );
	probe = await browserContext.request.post( probeUrl, { headers: { 'X-Pousta-Test-Token': token }, form: { action: 'pousta_http_probe' } } );
	check( ( await json( probe, 'Returning account probe' ) ).data.id === firstId, 'Returning login created a different customer.' );
	await page.goto( origin + '/wp5/cart/' );
	const refilled = await page.evaluate( async ( variation ) => {
		const url = ( route ) => '/wp5/index.php?rest_route=' + encodeURIComponent( '/wc/store/v1/' + route );
		const current = await fetch( url( 'cart' ), { credentials: 'same-origin' } );
		const cart = await current.json();
		if ( cart.items.length ) return true;
		const added = await fetch( url( 'cart/add-item' ), { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Nonce: current.headers.get( 'Nonce' ) }, body: JSON.stringify( { id: variation, quantity: 1 } ) } );
		return added.ok;
	}, baseline.variation );
	check( refilled, 'Could not prepare cart for proof expiry.' );
	check( db( { mode: 'expire-proof', phone, ip, flow, user_id: firstId, users: baseline.users } ) === 'expired', 'Proof expiry fixture failed.' );
	const expiredWish = await browserContext.request.get( wishlistUrl, { headers: wishHeaders } );
	check( expiredWish.status() === 403, 'Expired OTP proof accessed private wishlist.' );
	await page.goto( origin + '/wp5/checkout/' );
	await page.locator( '[data-auth-phone]:visible' ).waitFor().catch( () => { throw new Error( 'Expired-proof form missing at ' + new URL( page.url() ).pathname ); } );
	await page.locator( '#pousta-phone' ).fill( phone );
	await page.locator( '[data-auth-phone] button[type=submit]' ).click();
	await page.locator( '[data-auth-code]:visible' ).waitFor();
	code = fs.readFileSync( sink, 'utf8' ); fs.unlinkSync( sink );
	await page.locator( '#pousta-code' ).fill( code );
	await page.locator( '[data-auth-code] button[type=submit]' ).click();
	await page.locator( 'form.checkout' ).waitFor();
	const password = crypto.randomBytes( 32 ).toString( 'hex' );
	const passwordFixture = JSON.parse( db( { mode: 'test-password', phone, ip, user_id: firstId, users: baseline.users, password } ) );
	const passwordContext = await browser.newContext( { extraHTTPHeaders: { 'X-Pousta-Test-Token': token } } );
	const passwordPage = await passwordContext.newPage();
	await passwordPage.goto( origin + '/wp5/wp-login.php?redirect_to=' + encodeURIComponent( origin + '/wp5/my-account/' ) );
	check( await passwordPage.locator( '#user_login' ).count() === 1 && await passwordPage.locator( '#user_pass' ).count() === 1, 'Native administrator login unavailable.' );
	await passwordPage.locator( '#user_login' ).fill( passwordFixture.login );
	await passwordPage.locator( '#user_pass' ).fill( password );
	await passwordPage.locator( '#wp-submit' ).click();
	await passwordPage.locator( '[data-auth-phone]:visible' ).waitFor();
	check( ( await passwordContext.cookies() ).some( ( cookie ) => cookie.name.startsWith( 'wordpress_logged_in_' ) ), 'Native password session not issued.' );
	check( await passwordPage.locator( '.woocommerce-MyAccount-navigation' ).count() === 0, 'Password-only session exposed account.' );
	const passwordProbe = await passwordContext.request.post( probeUrl, { headers: { 'X-Pousta-Test-Token': token }, form: { action: 'pousta_http_probe' } } );
	const passwordJson = await json( passwordProbe, 'Password account probe' );
	check( passwordJson && passwordJson.data, 'Password account probe failed: HTTP ' + passwordProbe.status() );
	const passwordData = passwordJson.data;
	check( passwordData.id === firstId && ! passwordData.proof, 'Password-only fixture session invalid.' );
	const directProfile = await passwordContext.request.post( origin + '/wp5/', { headers: { 'X-Pousta-Test-Token': token }, form: { action: 'save_account_details', 'save-account-details-nonce': passwordData.account_nonce, account_display_name: 'blocked' } } );
	const directAddress = await passwordContext.request.post( origin + '/wp5/', { headers: { 'X-Pousta-Test-Token': token }, form: { action: 'edit_address', 'woocommerce-edit-address-nonce': passwordData.address_nonce, billing_country: 'IR' } } );
	const directPayment = await passwordContext.request.post( origin + '/wp5/', { headers: { 'X-Pousta-Test-Token': token }, form: { woocommerce_add_payment_method: '1', payment_method: 'synthetic', 'woocommerce-add-payment-method-nonce': passwordData.payment_nonce } } );
	check( directProfile.status() === 403 && directAddress.status() === 403 && directPayment.status() === 403, 'Direct valid-nonce account mutation was not rejected.' );
	const afterDenied = ( await json( await passwordContext.request.post( probeUrl, { headers: { 'X-Pousta-Test-Token': token }, form: { action: 'pousta_http_probe' } } ), 'Post-denial probe' ) ).data;
	check( afterDenied.display === passwordData.display && afterDenied.billing_country === passwordData.billing_country, 'Rejected mutation changed account data.' );
	const deniedWish = await passwordContext.request.get( origin + '/wp5/index.php?rest_route=' + encodeURIComponent( '/pousta/v1/wishlist' ), { headers: { 'X-Pousta-Test-Token': token, 'X-WP-Nonce': passwordData.nonce } } );
	check( deniedWish.status() === 403, 'Password-only wishlist access was allowed.' );
	await passwordContext.close();
	check( errors.length === 0, 'Browser page errors detected: ' + errors.join( '; ' ).slice( 0, 500 ) );
	console.log( 'Private screenshots: .private/p09b-auth-' + tag + '.png and .private/p09b-account-' + tag + '.png' );
	completed = true;
}
async function main() {
	baseline = JSON.parse( db( { mode: 'baseline', phone, ip } ) );
	baseline2 = JSON.parse( db( { mode: 'baseline', phone: phone2, ip } ) );
	fs.mkdirSync( theme );
	fs.cpSync( path.join( root, 'inc' ), path.join( theme, 'inc' ), { recursive: true } );
	for ( const file of fs.readdirSync( root ).filter( ( name ) => name.endsWith( '.php' ) || name === 'style.css' ) ) fs.copyFileSync( path.join( root, file ), path.join( theme, file ) );
	for ( const directory of [ 'assets', 'template-parts', 'woocommerce' ] ) if ( fs.existsSync( path.join( root, directory ) ) ) fs.cpSync( path.join( root, directory ), path.join( theme, directory ), { recursive: true } );
	const copy = path.join( theme, 'inc', 'otp.php' );
	const source = fs.readFileSync( copy, 'utf8' );
	const original = "defined( 'WP_CLI' ) && WP_CLI && defined( 'POUSTA_LOCAL_OTP_TEST' )";
	const replacement = "defined( 'POUSTA_HTTP_TEST_HARNESS' ) && POUSTA_HTTP_TEST_HARNESS && defined( 'POUSTA_LOCAL_OTP_TEST' )";
	check( source.split( original ).length === 2, 'Fake-provider guard changed; fixture needs review.' );
	fs.writeFileSync( copy, source.replace( original, replacement ), { mode: 0o600 } );
	const localPort = await port();
	const host = 'localhost:' + localPort;
	const origin = 'http://' + host;
	const endpoint = 'http://127.0.0.1:' + localPort + '/wp5/index.php?rest_route=';
	const childEnv = { ...env, POUSTA_HTTP_TEST_TOKEN: token, POUSTA_HTTP_TEST_THEME: theme, POUSTA_HTTP_TEST_HOME: origin + '/wp5', POUSTA_HTTP_TEST_SITEURL: baseline.siteurl, POUSTA_HTTP_TEST_WP_ROOT: wpRoot, POUSTA_HTTP_TEST_IP: ip, POUSTA_HTTP_TEST_SINK: sink, POUSTA_HTTP_TEST_PURCHASE: process.env.POUSTA_P09D_BROWSER === '1' ? '1' : '', POUSTA_HTTP_TEST_ORDER_MARKER: orderMarker };
	server = spawn( php, [ '-S', '127.0.0.1:' + localPort, path.join( __dirname, 'p09-http-router.php' ) ], { env: childEnv, windowsHide: true, stdio: 'ignore' } );
	if ( process.env.POUSTA_P09B_BROWSER === '1' || process.env.POUSTA_P09D_BROWSER === '1' ) {
		couponAttempt = true;
		check( db( { mode: 'coupon-create', phone, ip, coupon, marker: couponMarker } ) === 'created', 'Coupon fixture failed.' );
		await new Promise( ( resolve ) => setTimeout( resolve, 1000 ) );
		if ( process.env.POUSTA_P09D_BROWSER === '1' ) await browserPurchase( localPort, origin );
		else await browserJourney( localPort, origin );
		return;
	}
	context = await request.newContext( { extraHTTPHeaders: { Host: host, 'X-Pousta-Test-Token': token }, timeout: 10000 } );
	let init;
	for ( let i = 0; i < 30; i++ ) {
		try { init = await context.get( endpoint + '/pousta/v1/otp/flow' ); break; } catch ( error ) { await new Promise( ( resolve ) => setTimeout( resolve, 100 ) ); }
	}
	check( init && init.status() === 200, 'Flow cookie request failed.' );
	const noHarnessToken = await request.newContext( { extraHTTPHeaders: { Host: host } } );
	try { check( ( await noHarnessToken.get( endpoint + '/pousta/v1/otp/flow' ) ).status() === 404, 'Private harness accepted a missing test token.' ); } finally { await noHarnessToken.dispose(); }
	const csrf = ( await json( init, 'Flow' ) ).token;
	flow = ( await context.storageState() ).cookies.find( ( cookie ) => cookie.name === 'pousta_otp_flow' )?.value || '';
	check( /^[a-f0-9]{64}$/.test( flow ) && /^[a-f0-9]{64}$/.test( csrf ), 'Flow cookie or CSRF token missing.' );
	const send = await context.post( endpoint + '/pousta/v1/otp/request', { headers: { Origin: origin, 'X-Pousta-Flow': csrf }, data: { phone } } );
	check( send.status() === 200 && fs.existsSync( sink ), 'Synthetic delivery failed.' );
	const code = fs.readFileSync( sink, 'utf8' );
	fs.unlinkSync( sink );
	check( /^[0-9]{6}$/.test( code ), 'Synthetic code invalid.' );
	const verify = await context.post( endpoint + '/pousta/v1/otp/verify', { headers: { Origin: origin, 'X-Pousta-Flow': csrf }, data: { phone, code } } );
	check( verify.status() === 200, 'HTTP verification failed.' );
	const state = await context.storageState();
	check( state.cookies.some( ( cookie ) => cookie.name.startsWith( 'wordpress_logged_in_' ) ), 'Native authentication cookie missing.' );
	const probe = await context.post( 'http://127.0.0.1:' + localPort + '/wp5/wp-admin/admin-ajax.php', { headers: { 'X-Pousta-Test-Token': token }, form: { action: 'pousta_http_probe' } } );
	check( probe.status() === 200 && probe.url().includes( 'admin-ajax.php' ), 'Authenticated session probe failed or redirected (' + new URL( probe.url() ).pathname + ').' );
	const account = ( await json( probe, 'Account probe' ) ).data;
	check( account.id > 0 && account.proof && account.nonce, 'Native customer proof missing.' );
	const authHeaders = { 'X-Pousta-Test-Token': token, 'X-WP-Nonce': account.nonce };
	if ( process.env.POUSTA_P11B_CART === '1' ) {
		const routine = await context.post( endpoint + '/pousta/v1/routine', { headers: authHeaders, data: { skin: 'dry', concern: 'hydration', time: 'am', budget: null } } );
		check( routine.status() === 200, 'Routine selection unavailable.' );
		const choices = ( await json( routine, 'Routine' ) ).slots;
		const selected = choices.find( ( slot ) => slot.items.some( ( item ) => item.choices.some( ( choice ) => choice.id === 0 ) ) );
		check( selected, 'No eligible simple routine candidate.' );
		const product = selected.items.find( ( item ) => item.choices.some( ( choice ) => choice.id === 0 ) );
		const ajax = 'http://127.0.0.1:' + localPort + '/wp5/wp-admin/admin-ajax.php';
		const setup = await context.post( ajax, { headers: { Origin: origin }, form: { action: 'pousta_routine_bootstrap' } } );
		const issued = ( await json( setup, 'Routine session' ) ).data;
		check( setup.status() === 200 && issued && issued.operation && issued.token, 'Customer routine session unavailable.' );
		const wcCookie = ( await context.storageState() ).cookies.find( ( cookie ) => cookie.name.startsWith( 'wp_woocommerce_session_' ) );
		check( wcCookie, 'Customer WC session cookie missing.' );
		let decodedCookie = wcCookie.value;
		for ( let i = 0; i < 3 && ! decodedCookie.includes( '|' ); i++ ) decodedCookie = decodeURIComponent( decodedCookie );
		routineCleanup = { user_id: account.id, operation: issued.operation, token: issued.token, session: decodedCookie.split( '|' )[0] };
		const payload = { ...issued, skin: 'dry', concern: 'hydration', time: 'am', budget: null, items: [ { product: product.id, variation: 0, attributes: [], quantity: 1, step: selected.slot, period: 'am' } ] };
		const add = await context.post( ajax, { headers: { Origin: origin }, form: { action: 'pousta_routine_add', payload: JSON.stringify( payload ) } } );
		const added = ( await json( add, 'Routine cart' ) ).data;
		check( add.status() === 200 && added.state === 'complete' && added.items[0].ok, 'Verified customer routine cart failed.' );
		const current = await context.post( ajax, { form: { action: 'pousta_http_probe' } } );
		check( ( await json( current, 'Post-cart proof' ) ).data.proof, 'Routine cart altered verified checkout proof.' );
		console.log( 'Verified OTP customer native HTTP routine add and checkout proof passed.' );
		const guest = await request.newContext( { extraHTTPHeaders: { Host: host, 'X-Pousta-Test-Token': token }, timeout: 10000 } );
		try {
			const guestSetup = await guest.post( ajax, { headers: { Origin: origin }, form: { action: 'pousta_routine_bootstrap' } } );
			const guestIssued = ( await json( guestSetup, 'Guest routine session' ) ).data;
			check( guestSetup.status() === 200 && guestIssued && guestIssued.operation && guestIssued.token, 'Guest routine session unavailable.' );
			const guestCookie = ( await guest.storageState() ).cookies.find( ( cookie ) => cookie.name.startsWith( 'wp_woocommerce_session_' ) );
			check( guestCookie, 'Guest WC session cookie missing.' );
			let decoded = guestCookie.value;
			for ( let i = 0; i < 3 && ! decoded.includes( '|' ); i++ ) decoded = decodeURIComponent( decoded );
			routineGuestCleanup = { session: decoded.split( '|' )[0], operation: guestIssued.operation, token: guestIssued.token };
			const guestPayload = { ...payload, ...guestIssued };
			const guestAdd = await guest.post( ajax, { headers: { Origin: origin }, form: { action: 'pousta_routine_add', payload: JSON.stringify( guestPayload ) } } );
			const guestResult = ( await json( guestAdd, 'Guest routine cart' ) ).data;
			check( guestAdd.status() === 200 && guestResult.state === 'complete' && guestResult.items[0].ok, 'Guest routine cart failed.' );
			const guestReplay = await guest.post( ajax, { headers: { Origin: origin }, form: { action: 'pousta_routine_add', payload: JSON.stringify( guestPayload ) } } );
			check( ( await json( guestReplay, 'Guest replay' ) ).data.count === guestResult.count, 'Guest replay changed the cart.' );
			const checkout = await guest.get( endpoint + '/wc/store/v1/checkout' );
			check( checkout.status() === 401, 'Guest Store API checkout guard did not reject access.' );
			console.log( 'Isolated guest native HTTP routine add and replay passed; mail and outbound HTTP blocked.' );
		} finally { await guest.dispose(); }
	}
	const sessionPath = endpoint + '/pousta-test/v1/session';
	check( ( await context.get( sessionPath, { headers: { 'X-Pousta-Test-Token': token } } ) ).status() === 401, 'REST accepted missing nonce.' );
	const session = await context.get( sessionPath, { headers: authHeaders } );
	check( session.status() === 200 && ( await json( session, 'Session' ) ).proof, 'Authenticated REST nonce or proof failed.' );
	const replay = await context.post( endpoint + '/pousta/v1/otp/verify', { headers: { ...authHeaders, Origin: origin, 'X-Pousta-Flow': csrf }, data: { phone, code } } );
	check( replay.status() === 400, 'Replay was not rejected.' );
	const foreign = await context.post( endpoint + '/pousta/v1/otp/request', { headers: { ...authHeaders, Origin: 'http://foreign.invalid', 'X-Pousta-Flow': csrf }, data: { phone } } );
	check( [ 401, 403 ].includes( foreign.status() ), 'Foreign origin was accepted.' );
	const badCsrf = await context.post( endpoint + '/pousta/v1/otp/request', { headers: { ...authHeaders, Origin: origin, 'X-Pousta-Flow': 'invalid' }, data: { phone } } );
	check( [ 401, 403 ].includes( badCsrf.status() ), 'Invalid CSRF token was accepted.' );
	const unrelated = await request.newContext( { extraHTTPHeaders: { Host: host, 'X-Pousta-Test-Token': token } } );
	try { const status = ( await unrelated.get( sessionPath, { headers: authHeaders } ) ).status(); check( [ 401, 403 ].includes( status ), 'Unrelated session response was ' + status + '.' ); } finally { await unrelated.dispose(); }
	second = await request.newContext( { extraHTTPHeaders: { Host: host, 'X-Pousta-Test-Token': token }, timeout: 10000 } );
	const init2 = await second.get( endpoint + '/pousta/v1/otp/flow' );
	check( init2.status() === 200, 'Second flow failed.' );
	const csrf2 = ( await json( init2, 'Second flow' ) ).token;
	flow2 = ( await second.storageState() ).cookies.find( ( cookie ) => cookie.name === 'pousta_otp_flow' )?.value || '';
	check( /^[a-f0-9]{64}$/.test( flow2 ), 'Second flow cookie missing.' );
	const send2 = await second.post( endpoint + '/pousta/v1/otp/request', { headers: { Origin: origin, 'X-Pousta-Flow': csrf2 }, data: { phone: phone2 } } );
	check( send2.status() === 200 && fs.existsSync( sink ), 'Second delivery failed.' );
	const code2 = fs.readFileSync( sink, 'utf8' );
	fs.unlinkSync( sink );
	const verify2 = await second.post( endpoint + '/pousta/v1/otp/verify', { headers: { Origin: origin, 'X-Pousta-Flow': csrf2 }, data: { phone: phone2, code: code2 } } );
	check( verify2.status() === 200, 'Second customer login failed.' );
	const probe2 = await second.post( 'http://127.0.0.1:' + localPort + '/wp5/wp-admin/admin-ajax.php', { headers: { 'X-Pousta-Test-Token': token }, form: { action: 'pousta_http_probe' } } );
	const account2 = ( await json( probe2, 'Second account probe' ) ).data;
	check( account2.id > 0 && account2.id !== account.id && account2.proof, 'Second customer identity failed.' );
	check( ( await second.get( sessionPath, { headers: authHeaders } ) ).status() === 403, 'Another customer accepted the first customer nonce.' );
	const secondHeaders = { 'X-Pousta-Test-Token': token, 'X-WP-Nonce': account2.nonce };
	check( ( await second.get( sessionPath, { headers: secondHeaders } ) ).status() === 200, 'Second customer nonce was rejected.' );
	stale = await request.newContext( { storageState: state, extraHTTPHeaders: { Host: host, 'X-Pousta-Test-Token': token } } );
	const logout = await context.post( sessionPath, { headers: authHeaders } );
	check( logout.status() === 200 && ( await json( logout, 'Logout' ) ).logged_out, 'Native logout failed.' );
	check( [ 401, 403 ].includes( ( await stale.get( sessionPath, { headers: authHeaders } ) ).status() ), 'Revoked session was accepted.' );
	check( ( await second.post( sessionPath, { headers: secondHeaders } ) ).status() === 200, 'Second customer logout failed.' );
	completed = true;
}
( async () => {
	let failed;
	try { await main(); } catch ( error ) { failed = error; }
	finally {
		if ( secondBrowserContext ) await secondBrowserContext.close();
		if ( browserContext ) await browserContext.close();
		if ( browser ) await browser.close();
		if ( stale ) await stale.dispose();
		if ( second ) await second.dispose();
		if ( context ) await context.dispose();
		if ( server && server.exitCode === null ) { server.kill(); await Promise.race( [ new Promise( ( resolve ) => server.once( 'exit', resolve ) ), new Promise( ( resolve ) => setTimeout( resolve, 3000 ) ) ] ); }
		let cleanupFailed = false;
		if ( routineGuestCleanup ) {
			try { check( db( { mode: 'p11b-guest-cleanup', phone, ip, ...routineGuestCleanup } ) === 'clean', 'Routine guest session cleanup failed.' ); }
			catch ( error ) { failed = failed || error; cleanupFailed = true; }
		}
		if ( routineCleanup && baseline ) {
			try { check( db( { mode: 'p11b-routine-cleanup', phone, ip, users: baseline.users, ...routineCleanup } ) === 'clean', 'Routine customer session cleanup failed.' ); }
			catch ( error ) { failed = failed || error; cleanupFailed = true; }
		}
		if ( purchaseAttempt && purchaseUser ) {
			try { check( JSON.parse( db( { mode: 'p09d-orders-remove', phone, ip, user_id: purchaseUser, users: baseline.users, marker: orderMarker } ) ) === 'removed', 'Purchase order cleanup failed.' ); }
			catch ( error ) { failed = failed || error; cleanupFailed = true; }
		}
		if ( zoneAttempt ) {
			try { check( db( { mode: 'p09d-zone-remove', phone, ip, marker: orderMarker } ) === 'removed', 'Shipping zone cleanup failed.' ); }
			catch ( error ) { failed = failed || error; cleanupFailed = true; }
		}
		if ( purchaseAttempt && baseline ) {
			try {
				const after = JSON.parse( db( { mode: 'p09d-state', phone, ip, stock_id: baseline.stock_id } ) );
				check( after.stock === baseline.stock && after.zones === baseline.zones && after.cod_fingerprint === baseline.cod_fingerprint, 'Original stock, shipping or COD settings were not restored.' );
			} catch ( error ) { failed = failed || error; cleanupFailed = true; }
		}
		if ( wishFixtureAttempt ) {
			try { check( db( { mode: 'wish-fixtures-remove', phone, ip, marker: wishMarker } ) === 'removed', 'Wishlist fixture cleanup failed.' ); }
			catch ( error ) { failed = failed || error; cleanupFailed = true; }
		}
		if ( orderAttempt ) {
			try { check( db( { mode: 'order-remove', phone, ip, order_id: orderFixture?.id || 0, marker: orderMarker } ) === 'removed', 'Order fixture cleanup failed.' ); }
			catch ( error ) { failed = failed || error; cleanupFailed = true; }
		}
		if ( couponAttempt ) {
			try { check( db( { mode: 'coupon-remove', phone, ip, coupon, marker: couponMarker } ) === 'removed', 'Coupon fixture cleanup failed.' ); }
			catch ( error ) { failed = failed || error; cleanupFailed = true; }
		}
		if ( baseline && ! cleanupFailed ) {
			try { check( db( { mode: 'cleanup', phone, ip, flow, users: baseline.users, keep_marker: Boolean( baseline2 ) } ) === 'clean', 'Fixture cleanup failed.' ); }
			catch ( error ) { failed = failed || error; cleanupFailed = true; }
			if ( baseline2 ) {
				try { check( db( { mode: 'cleanup', phone: phone2, ip, flow: flow2, users: baseline2.users } ) === 'clean', 'Second fixture cleanup failed.' ); }
				catch ( error ) { failed = failed || error; cleanupFailed = true; }
			}
		}
		if ( cleanupFailed ) {
			fs.writeFileSync( path.join( tmp, 'recovery.json' ), JSON.stringify( { key, phone, phone2, ip, flow, flow2, baseline, baseline2, coupon, couponMarker, orderFixture, orderMarker, wishMarker, purchaseUser, routineCleanup, routineGuestCleanup } ), { mode: 0o600 } );
			console.error( 'Private fixture recovery data retained in ' + tmp );
		} else fs.rmSync( tmp, { recursive: true, force: true } );
	}
	if ( failed ) { console.error( failed.stack ); process.exitCode = 1; }
	else if ( completed ) console.log( 'Real HTTP OTP lifecycle and isolated cleanup: passed.' );
} )();
