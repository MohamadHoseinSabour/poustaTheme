/* Explicit local HTTP fixture. A temporary theme copy changes only the fake-provider guard. */
'use strict';
const fs = require( 'fs' );
const os = require( 'os' );
const path = require( 'path' );
const crypto = require( 'crypto' );
const net = require( 'net' );
const { spawn, spawnSync } = require( 'child_process' );
const { request } = require( '@playwright/test' );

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
let phone2 = '099' + String( crypto.randomInt( 10000000, 99999999 ) );
while ( phone2 === phone ) phone2 = '099' + String( crypto.randomInt( 10000000, 99999999 ) );
const ip = '127.' + [ 1, 2, 3 ].map( () => crypto.randomInt( 1, 255 ) ).join( '.' );
const sink = path.join( tmp, 'delivery' );
const env = { ...process.env, WP_ENVIRONMENT_TYPE: 'local', POUSTA_OTP_IDENTITY_KEY: key };
let server;
let context;
let stale;
let second;
let baseline;
let baseline2;
let flow = '';
let flow2 = '';
let completed = false;

function db( payload ) {
	const result = spawnSync( php, [ phar, '--path=' + wpRoot, 'eval-file', path.join( __dirname, 'p09-http-db.php' ) ], {
		env, input: JSON.stringify( payload ), encoding: 'utf8', windowsHide: true,
	} );
	if ( result.status !== 0 ) throw new Error( 'Local fixture database check failed.' );
	return result.stdout.trim();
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
async function main() {
	baseline = JSON.parse( db( { mode: 'baseline', phone, ip } ) );
	baseline2 = JSON.parse( db( { mode: 'baseline', phone: phone2, ip } ) );
	fs.mkdirSync( theme );
	fs.cpSync( path.join( root, 'inc' ), path.join( theme, 'inc' ), { recursive: true } );
	for ( const file of [ 'functions.php', 'style.css', 'index.php' ] ) fs.copyFileSync( path.join( root, file ), path.join( theme, file ) );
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
	const childEnv = { ...env, POUSTA_HTTP_TEST_TOKEN: token, POUSTA_HTTP_TEST_THEME: theme, POUSTA_HTTP_TEST_HOME: origin + '/wp5', POUSTA_HTTP_TEST_WP_ROOT: wpRoot, POUSTA_HTTP_TEST_IP: ip, POUSTA_HTTP_TEST_SINK: sink };
	server = spawn( php, [ '-S', '127.0.0.1:' + localPort, path.join( __dirname, 'p09-http-router.php' ) ], { env: childEnv, windowsHide: true, stdio: 'ignore' } );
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
		if ( stale ) await stale.dispose();
		if ( second ) await second.dispose();
		if ( context ) await context.dispose();
		if ( server && server.exitCode === null ) { server.kill(); await Promise.race( [ new Promise( ( resolve ) => server.once( 'exit', resolve ) ), new Promise( ( resolve ) => setTimeout( resolve, 3000 ) ) ] ); }
		let cleanupFailed = false;
		if ( baseline ) {
			try { check( db( { mode: 'cleanup', phone, ip, flow, users: baseline.users, keep_marker: Boolean( baseline2 ) } ) === 'clean', 'Fixture cleanup failed.' ); }
			catch ( error ) { failed = failed || error; cleanupFailed = true; }
			if ( baseline2 ) {
				try { check( db( { mode: 'cleanup', phone: phone2, ip, flow: flow2, users: baseline2.users } ) === 'clean', 'Second fixture cleanup failed.' ); }
				catch ( error ) { failed = failed || error; cleanupFailed = true; }
			}
		}
		if ( cleanupFailed ) {
			fs.writeFileSync( path.join( tmp, 'recovery.json' ), JSON.stringify( { key, phone, phone2, ip, flow, flow2, baseline, baseline2 } ), { mode: 0o600 } );
			console.error( 'Private fixture recovery data retained in ' + tmp );
		} else fs.rmSync( tmp, { recursive: true, force: true } );
	}
	if ( failed ) { console.error( failed.message ); process.exitCode = 1; }
	else if ( completed ) console.log( 'Real HTTP OTP lifecycle and isolated cleanup: passed.' );
} )();
