<?php
/** Isolated checkout-boundary checks; no WordPress database or order side effects. */
define( 'ABSPATH', __DIR__ );
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function is_user_logged_in() { return $GLOBALS['logged_in']; }
function wp_get_current_user() { return (object) array( 'ID' => 7, 'roles' => $GLOBALS['roles'] ); }
function pousta_otp_customer_eligible( $user ) { return array( 'customer' ) === $user->roles; }
function wp_get_session_token() { return $GLOBALS['token']; }
function pousta_otp_identity_valid( $id, $identity ) { return 7 === $id && 'verified-test-identity' === $identity; }
function esc_html__( $text, $domain ) { return $text; }
function __( $text, $domain ) { return $text; }
class WP_Session_Tokens {
	public static function get_instance( $id ) { return new self(); }
	public function get( $token ) { return $GLOBALS['sessions'][ $token ] ?? null; }
}
class WP_Error {
	public $code;
	public function __construct( $code, $message, $data ) { $this->code = $code; }
}
class Test_Request {
	private $route;
	public function __construct( $route ) { $this->route = $route; }
	public function get_route() { return $this->route; }
}
require dirname( __DIR__ ) . '/inc/checkout.php';
function expect_guard( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, $message . "\n" );
		exit( 1 );
	}
}
$GLOBALS['logged_in'] = true;
$GLOBALS['roles'] = array( 'customer' );
$GLOBALS['token'] = 'session-one';
$GLOBALS['sessions'] = array( 'session-one' => array( 'expiration' => time() + 300 ) );
expect_guard( ! pousta_checkout_has_otp_proof(), 'Password session must fail.' );
try {
	pousta_checkout_require_authentication();
	expect_guard( false, 'Classic checkout must reject without proof.' );
} catch ( Exception $expected ) {}
$request = new Test_Request( '/wc/store/v1/checkout' );
expect_guard( pousta_store_checkout_require_authentication( null, null, $request ) instanceof WP_Error, 'Store API must reject without proof.' );
expect_guard( null === pousta_store_checkout_require_authentication( null, null, new Test_Request( '/wc/store/v1/checkout/123' ) ), 'Existing-order route must remain untouched.' );
$GLOBALS['sessions']['session-one']['pousta_otp_until'] = time() + 60;
$GLOBALS['sessions']['session-one']['pousta_otp_identity'] = 'verified-test-identity';
expect_guard( pousta_checkout_has_otp_proof(), 'Verified customer session should pass.' );
expect_guard( null === pousta_store_checkout_require_authentication( null, null, $request ), 'Verified checkout should pass this guard.' );
$GLOBALS['token'] = 'session-two';
expect_guard( ! pousta_checkout_has_otp_proof(), 'Another session must fail.' );
$GLOBALS['token'] = 'session-one';
$GLOBALS['sessions']['session-one']['pousta_otp_until'] = time() - 1;
expect_guard( ! pousta_checkout_has_otp_proof(), 'Expired proof must fail.' );
$GLOBALS['sessions']['session-one']['pousta_otp_until'] = time() + 60;
$GLOBALS['roles'] = array( 'administrator' );
expect_guard( ! pousta_checkout_has_otp_proof(), 'Administrator must fail.' );
$GLOBALS['roles'] = array( 'customer' );
$GLOBALS['logged_in'] = false;
expect_guard( ! pousta_checkout_has_otp_proof(), 'Guest must fail.' );
echo "Session checkout boundary: 9 cases passed.\n";
