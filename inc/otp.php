<?php
/** OTP storage and authentication for native WordPress customers.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

/** OTP private tables; never drop them on theme deactivation.
 *
 * @return array Table names.
 */
function pousta_otp_tables() {
	global $wpdb;
	return array(
		'challenge' => $wpdb->prefix . 'pousta_otp_challenge',
		'identity'  => $wpdb->prefix . 'pousta_otp_identity',
		'rate'      => $wpdb->prefix . 'pousta_otp_rate',
	);
}

/** Create only the versioned private OTP tables when first used.
 *
 * @return bool Whether schema creation succeeded.
 */
function pousta_otp_install() {
	global $wpdb;
	$tables = pousta_otp_tables();
	if ( '3' === get_option( 'pousta_otp_schema' ) ) {
		return true;
	}
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$charset = $wpdb->get_charset_collate();
	dbDelta(
		"CREATE TABLE {$tables['challenge']} (
		flow char(64) NOT NULL,
		phone char(64) NOT NULL,
		challenge char(32) NOT NULL,
		digest char(64) NOT NULL,
		sent_at bigint unsigned NOT NULL,
		expires bigint unsigned NOT NULL,
		attempts int unsigned NOT NULL DEFAULT 0,
		consumed tinyint unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (flow),
		KEY phone_sent (phone,sent_at)
	) $charset;"
	);
	dbDelta(
		"CREATE TABLE {$tables['identity']} (
		phone char(64) NOT NULL,
		user_id bigint unsigned NOT NULL,
		key_version tinyint unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (phone),
		UNIQUE KEY user_id (user_id)
	) $charset;"
	);
	dbDelta(
		"CREATE TABLE {$tables['rate']} (
		bucket_key char(64) NOT NULL,
		bucket bigint unsigned NOT NULL,
		amount int unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (bucket_key,bucket),
		KEY bucket (bucket)
	) $charset;"
	);
	foreach ( $tables as $table ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic security state must not be cached.
		if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
			return false;
		}
	}
	$required = array(
		'challenge' => array( 'PRIMARY' => array( 'flow' ) ),
		'identity'  => array(
			'PRIMARY' => array( 'phone' ),
			'user_id' => array( 'user_id' ),
		),
		'rate'      => array( 'PRIMARY' => array( 'bucket_key', 'bucket' ) ),
	);
	foreach ( $required as $kind => $indexes ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Verify actual unique schema before enabling authentication.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SHOW INDEX FROM %i', $tables[ $kind ] ), 'ARRAY_A' );
		if ( ! is_array( $rows ) ) {
			return false;
		}
		$found = array();
		foreach ( $rows as $row ) {
			if ( 0 === (int) $row['Non_unique'] ) {
				$found[ $row['Key_name'] ][ (int) $row['Seq_in_index'] ] = $row['Column_name'];
			}
		}
		foreach ( $indexes as $name => $columns ) {
			if ( ! isset( $found[ $name ] ) ) {
				return false;
			}
			ksort( $found[ $name ] );
			if ( array_values( $found[ $name ] ) !== $columns ) {
				return false;
			}
		}
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Verify legacy rows retain version zero.
	$column = $wpdb->get_row( $wpdb->prepare( 'SHOW COLUMNS FROM %i LIKE %s', $tables['identity'], 'key_version' ), 'ARRAY_A' );
	if ( ! is_array( $column ) || '0' !== (string) $column['Default'] ) {
		return false;
	}
	update_option( 'pousta_otp_schema', '3', false );
	return true;
}

/** Key a privacy-sensitive value without keeping it in storage.
 *
 * @param string $purpose Domain separator.
 * @param string $value Value to hash.
 * @return string Hex HMAC.
 */
function pousta_otp_hash( $purpose, $value ) {
	return hash_hmac( 'sha256', $purpose . "\0" . $value, wp_salt( 'auth' ) );
}

/** Obtain the separately configured, persistent identity key.
 *
 * Existing salt-derived identities cannot be migrated without verified phone
 * ownership. Leave them untouched and refuse all identity operations until an
 * owner-assisted migration is available. Never generate a replacement key.
 *
 * @return string Identity key, or empty string when recovery is required.
 */
function pousta_otp_identity_key() {
	global $wpdb;
	$key = getenv( 'POUSTA_OTP_IDENTITY_KEY' );
	if ( ! is_string( $key ) || ! preg_match( '/^[a-fA-F0-9]{64}$/D', $key ) ) {
		return '';
	}
	$key         = strtolower( $key );
	$fingerprint = hash( 'sha256', 'pousta-identity-key-v1:' . $key );
	$table       = pousta_otp_tables()['identity'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Fail closed whenever any old identity needs migration.
	$legacy = $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE key_version<>1 OR key_version IS NULL', $table ) );
	if ( null === $legacy || 0 !== (int) $legacy ) {
		return '';
	}
	$stored = get_option( 'pousta_otp_identity_key_id', '' );
	if ( is_string( $stored ) && '' !== $stored ) {
		return hash_equals( $stored, $fingerprint ) ? $key : '';
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Legacy identities must be detected before initializing a key.
	$count = $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table ) );
	if ( null === $count || 0 !== (int) $count ) {
		return '';
	}
	add_option( 'pousta_otp_identity_key_id', $fingerprint, '', false );
	$stored = get_option( 'pousta_otp_identity_key_id', '' );
	return is_string( $stored ) && hash_equals( $stored, $fingerprint ) ? $key : '';
}

/** Hash a canonical phone with the independently managed identity key.
 *
 * @param string $phone Canonical phone.
 * @return string Hash, or empty when identity recovery is required.
 */
function pousta_otp_identity_hash( $phone ) {
	$key = pousta_otp_identity_key();
	return $key ? hash_hmac( 'sha256', "pousta-phone-v1\0" . $phone, hex2bin( $key ) ) : '';
}

/** Check the database state after a platform query.
 *
 * @return bool Whether the last query failed.
 */
function pousta_otp_database_failed() {
	global $wpdb;
	return '' !== $wpdb->last_error;
}

/** Obtain sorted database locks; failure is closed.
 *
 * @param string[] $keys Lock identifiers.
 * @return string[]|false Held database lock names.
 */
function pousta_otp_lock( $keys ) {
	global $wpdb;
	$names = array();
	foreach ( array_unique( $keys ) as $key ) {
		$names[] = 'pousta_' . substr( pousta_otp_hash( 'lock', $key ), 0, 48 );
	}
	sort( $names );
	$held = array();
	foreach ( $names as $name ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic security state must not be cached.
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 3)', $name ) ) ) {
			pousta_otp_unlock( $held );
			return false;
		}
		$held[] = $name;
	}
	return $held;
}

/** Release locks held by this connection.
 *
 * @param string[] $names Lock identifiers.
 */
function pousta_otp_unlock( $names ) {
	global $wpdb;
	foreach ( $names as $name ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic security state must not be cached.
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $name ) );
	}
}

/** Atomically count a fixed-window limit using a hashed key.
 *
 * @param string $kind Limit category.
 * @param string $value Phone or server-observed IP.
 * @param int    $limit Maximum operations per hour.
 * @return bool Whether the operation remains within the limit.
 */
function pousta_otp_rate( $kind, $value, $limit ) {
	global $wpdb;
	$table  = pousta_otp_tables()['rate'];
	$key    = pousta_otp_hash( 'rate:' . $kind, $value );
	$bucket = (int) floor( time() / 3600 );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic security state must not be cached.
	$done = $wpdb->query( $wpdb->prepare( 'INSERT INTO %i (bucket_key,bucket,amount) VALUES (%s,%d,1) ON DUPLICATE KEY UPDATE amount=amount+1', $table, $key, $bucket ) );
	if ( false === $done ) {
		return false;
	}
	if ( ! wp_next_scheduled( 'pousta_otp_cleanup' ) ) {
		wp_schedule_single_event( time() + 7200, 'pousta_otp_cleanup' );
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic security state must not be cached.
	$count = $wpdb->get_var( $wpdb->prepare( 'SELECT amount FROM %i WHERE bucket_key=%s AND bucket=%d', $table, $key, $bucket ) );
	return null !== $count && (int) $count <= $limit;
}

/** Delete expired security records in small batches without touching identities. */
function pousta_otp_cleanup() {
	global $wpdb;
	$tables = pousta_otp_tables();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Expired security state is deleted atomically.
	$rates = $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE bucket < %d LIMIT 500', $tables['rate'], (int) floor( time() / 3600 ) - 1 ) );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Expired challenges are not cached.
	$challenges = $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE expires < %d LIMIT 500', $tables['challenge'], time() - 3600 ) );
	if ( ( 500 === $rates || 500 === $challenges ) && ! wp_next_scheduled( 'pousta_otp_cleanup' ) ) {
		wp_schedule_single_event( time() + 300, 'pousta_otp_cleanup' );
	}
}
add_action( 'pousta_otp_cleanup', 'pousta_otp_cleanup' );

/** Obtain only the server-observed peer, never forwarded headers.
 *
 * @return string IP or empty string when unavailable.
 */
function pousta_otp_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
}

/** Deliver OTP via local WP-CLI test guard or live MeliPayamak pattern API.
 *
 * Production delivery fails closed whenever MeliPayamak is disabled or unconfigured.
 *
 * @param string $phone Canonical mobile.
 * @param string $code One-time verification code.
 * @return bool Whether delivery was accepted.
 */
function pousta_otp_deliver( $phone, $code ) {
	if ( defined( 'WP_CLI' ) && WP_CLI && defined( 'POUSTA_LOCAL_OTP_TEST' ) && true === POUSTA_LOCAL_OTP_TEST
		&& 'local' === wp_get_environment_type() && 'localhost' === wp_parse_url( home_url(), PHP_URL_HOST ) ) {
		return (bool) apply_filters( 'pousta_local_otp_test_delivery', false, $phone, $code );
	}
	if ( function_exists( 'pousta_sms_send_otp' ) ) {
		return pousta_sms_send_otp( $phone, $code );
	}
	return false;
}

/** Validate, throttle and lock a challenge operation.
 *
 * @param string $phone Submitted phone.
 * @param string $flow Browser secret.
 * @param string $ip Server-observed IP.
 * @param string $operation Either send or verify.
 * @return array|false Locked operation context.
 */
function pousta_otp_begin( $phone, $flow, $ip, $operation ) {
	$phone = pousta_normalize_mobile( $phone );
	if ( ! in_array( $operation, array( 'send', 'verify' ), true ) || ! preg_match( '/^[a-f0-9]{64}$/D', $flow ) || ! filter_var( $ip, FILTER_VALIDATE_IP ) || ! pousta_otp_install() ) {
		return false;
	}
	$ip_allowed    = pousta_otp_rate( $operation . '-ip', $ip, 'send' === $operation ? 20 : 100 );
	$phone_allowed = $phone ? pousta_otp_rate( $operation . '-phone', $phone, 'send' === $operation ? 5 : 25 ) : false;
	if ( ! $ip_allowed || ! $phone_allowed ) {
		return false;
	}
	$phone_hash = pousta_otp_identity_hash( $phone );
	if ( ! $phone_hash ) {
		return false;
	}
	$flow_hash = pousta_otp_hash( 'flow', $flow );
	$locks     = pousta_otp_lock( array( 'phone:' . $phone_hash, 'flow:' . $flow_hash ) );
	return false === $locks ? false : array(
		'phone'      => $phone,
		'phone_hash' => $phone_hash,
		'flow_hash'  => $flow_hash,
		'locks'      => $locks,
	);
}

/** Send a browser-bound, single-active challenge.
 *
 * @param string $phone User input.
 * @param string $flow Opaque browser cookie.
 * @param string $ip Server-observed IP.
 * @return bool Whether a challenge was issued.
 */
function pousta_otp_request_code( $phone, $flow, $ip ) {
	global $wpdb;
	$context = pousta_otp_begin( $phone, $flow, $ip, 'send' );
	if ( false === $context ) {
		return false;
	}
	try {
		$phone      = $context['phone'];
		$phone_hash = $context['phone_hash'];
		$flow_hash  = $context['flow_hash'];
		$table      = pousta_otp_tables()['challenge'];
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic security state must not be cached.
		$last = $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(sent_at) FROM %i WHERE phone=%s', $table, $phone_hash ) );
		if ( null !== $last && (int) $last > time() - 60 ) {
			return false;
		}
		$challenge = bin2hex( random_bytes( 16 ) );
		$code      = str_pad( (string) random_int( 0, 999999 ), 6, '0', STR_PAD_LEFT );
		$digest    = pousta_otp_hash( 'code', $challenge . ':' . $flow_hash . ':' . $phone_hash . ':' . $code );
		if ( ! pousta_otp_deliver( $phone, $code ) ) {
			return false;
		}
		$now = time();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic security state must not be cached.
		if ( false === $wpdb->query( $wpdb->prepare( 'UPDATE %i SET consumed=1 WHERE phone=%s', $table, $phone_hash ) ) ) {
			return false;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic security state must not be cached.
		$ok = $wpdb->query( $wpdb->prepare( 'INSERT INTO %i (flow,phone,challenge,digest,sent_at,expires,attempts,consumed) VALUES (%s,%s,%s,%s,%d,%d,0,0) ON DUPLICATE KEY UPDATE phone=VALUES(phone),challenge=VALUES(challenge),digest=VALUES(digest),sent_at=VALUES(sent_at),expires=VALUES(expires),attempts=0,consumed=0', $table, $flow_hash, $phone_hash, $challenge, $digest, $now, $now + 300 ) );
		return false !== $ok;
	} finally {
		pousta_otp_unlock( $context['locks'] );
	}
}

/** Detect exact or potentially matching malformed legacy phone values.
 *
 * @param mixed  $value Stored metadata value.
 * @param string $phone Canonical mobile.
 * @return bool Whether the value may refer to this mobile.
 */
function pousta_otp_legacy_value_matches( $value, $phone ) {
	if ( ! is_string( $value ) ) {
		return false;
	}
	if ( pousta_normalize_mobile( $value ) === $phone ) {
		return true;
	}
	$digits = pousta_ascii_digits( $value );
	$digits = preg_replace( '/[^0-9]/', '', $digits );
	return is_string( $digits ) && false !== strpos( $digits, substr( $phone, -8 ) );
}

/** Detect unverified phone metadata or login-name collisions without linking them.
 *
 * @param string $phone Canonical mobile number.
 * @param int    $allowed Existing verified owner, or zero.
 * @return bool Whether any other legacy account matches.
 */
function pousta_otp_legacy_collision( $phone, $allowed = 0 ) {
	global $wpdb;
	$last_id = 0;
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Check all identities without filtered user queries or stale cache.
		$users = $wpdb->get_results( $wpdb->prepare( 'SELECT ID,user_login FROM %i WHERE ID>%d ORDER BY ID ASC LIMIT 100', $wpdb->users, $last_id ) );
		if ( $wpdb->last_error || ! is_array( $users ) ) {
			return true;
		}
		foreach ( $users as $user ) {
			$last_id = (int) $user->ID;
			if ( (int) $user->ID === $allowed ) {
				continue;
			}
			if ( pousta_normalize_mobile( $user->user_login ) === $phone ) {
				return true;
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Check only phone metadata without a stale identity cache.
			$metadata = $wpdb->get_col( $wpdb->prepare( 'SELECT meta_value FROM %i WHERE user_id=%d AND (LOWER(meta_key) LIKE %s OR LOWER(meta_key) LIKE %s)', $wpdb->usermeta, $user->ID, '%phone%', '%mobile%' ) );
			if ( pousta_otp_database_failed() || ! is_array( $metadata ) ) {
				return true;
			}
			foreach ( $metadata as $value ) {
				if ( pousta_otp_legacy_value_matches( $value, $phone ) ) {
					return true;
				}
			}
		}
		$page_count = count( $users );
	} while ( 100 === $page_count );
	return false;
}

/** Restrict public OTP to ordinary customer-only accounts.
 *
 * Unknown extra granted capabilities need owner-assisted review.
 *
 * @param mixed $user Candidate user.
 * @return bool Whether this account is safe for customer OTP.
 */
function pousta_otp_customer_eligible( $user ) {
	if ( ! $user instanceof WP_User || array( 'customer' ) !== $user->roles || is_super_admin( $user->ID ) ) {
		return false;
	}
	foreach ( $user->allcaps as $capability => $granted ) {
		if ( $granted && ! in_array( $capability, array( 'read', 'level_0', 'customer' ), true ) ) {
			return false;
		}
	}
	return true;
}

/** Resolve one verified identity, creating a native customer only when safe.
 * Caller must hold the phone lock.
 *
 * @param string $phone Canonical phone.
 * @return WP_User|false Eligible customer, or false on any collision/failure.
 */
function pousta_otp_customer( $phone ) {
	global $wpdb;
	$table = pousta_otp_tables()['identity'];
	$hash  = pousta_otp_identity_hash( $phone );
	if ( ! $hash ) {
		return false;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic security state must not be cached.
	$id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT user_id FROM %i WHERE phone=%s', $table, $hash ) );
	if ( $wpdb->last_error ) {
		return false;
	}
	if ( pousta_otp_legacy_collision( $phone, $id ) ) {
		return false;
	}
	if ( $id ) {
		$user = get_user_by( 'id', $id );
		return pousta_otp_customer_eligible( $user ) ? $user : false;
	}
	$name = 'pousta_' . bin2hex( random_bytes( 16 ) );
	$id   = wp_insert_user(
		array(
			'user_login' => $name,
			'user_pass'  => wp_generate_password( 48 ),
			'user_email' => '',
			'role'       => 'customer',
		)
	);
	if ( is_wp_error( $id ) ) {
		return false;
	}
	$created = get_user_by( 'id', $id );
	if ( ! pousta_otp_customer_eligible( $created ) ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $id );
		return false;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic security state must not be cached.
	$ok = $wpdb->insert(
		$table,
		array(
			'phone'       => $hash,
			'user_id'     => $id,
			'key_version' => 1,
		),
		array( '%s', '%d', '%d' )
	);
	if ( 1 !== $ok ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $id );
		return false;
	}
	$user = get_user_by( 'id', $id );
	return pousta_otp_customer_eligible( $user ) ? $user : false;
}

/** Check the verified identity associated with a session.
 *
 * @param int   $user_id Customer ID.
 * @param mixed $phone_hash Opaque verified phone key.
 * @return bool Whether the binding remains valid.
 */
function pousta_otp_identity_valid( $user_id, $phone_hash ) {
	global $wpdb;
	if ( ! pousta_otp_identity_key() || ! is_string( $phone_hash ) || ! preg_match( '/^[a-f0-9]{64}$/D', $phone_hash ) ) {
		return false;
	}
	$table = pousta_otp_tables()['identity'];
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic security state must not be cached.
	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT user_id FROM %i WHERE phone=%s', $table, $phone_hash ) ) === (int) $user_id && $user_id > 0;
}

/** Consume a challenge once and issue a native session only after verification.
 *
 * @param string $phone User input.
 * @param mixed  $code Six ASCII digits.
 * @param string $flow Browser secret.
 * @param string $ip Server-observed IP.
 * @return bool Whether a verified customer session was created.
 */
function pousta_otp_verify_code( $phone, $code, $flow, $ip ) {
	global $wpdb;
	if ( is_user_logged_in() && ! pousta_otp_customer_eligible( wp_get_current_user() ) ) {
		return false;
	}
	$context = pousta_otp_begin( $phone, $flow, $ip, 'verify' );
	if ( false === $context ) {
		return false;
	}
	try {
		if ( ! is_string( $code ) || ! preg_match( '/^[0-9]{6}$/D', $code ) ) {
			return false;
		}
		$phone      = $context['phone'];
		$phone_hash = $context['phone_hash'];
		$flow_hash  = $context['flow_hash'];
		$table      = pousta_otp_tables()['challenge'];
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic security state must not be cached.
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE flow=%s AND phone=%s', $table, $flow_hash, $phone_hash ), 'ARRAY_A' );
		if ( ! is_array( $row ) || (int) $row['consumed'] || (int) $row['attempts'] >= 5 || (int) $row['expires'] <= time() ) {
			return false;
		}
		$digest = pousta_otp_hash( 'code', $row['challenge'] . ':' . $flow_hash . ':' . $phone_hash . ':' . $code );
		if ( ! hash_equals( $row['digest'], $digest ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic security state must not be cached.
			$wpdb->query( $wpdb->prepare( 'UPDATE %i SET attempts=attempts+1 WHERE flow=%s AND consumed=0 AND attempts<5', $table, $flow_hash ) );
			return false;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic security state must not be cached.
		$consumed = $wpdb->query( $wpdb->prepare( 'UPDATE %i SET consumed=1 WHERE flow=%s AND phone=%s AND digest=%s AND consumed=0 AND attempts<5 AND expires>%d', $table, $flow_hash, $phone_hash, $digest, time() ) );
		if ( 1 !== $consumed ) {
			return false;
		}
		if ( is_user_logged_in() && ! pousta_otp_identity_valid( get_current_user_id(), $phone_hash ) ) {
			return false;
		}
		$user = pousta_otp_customer( $phone );
		if ( ! $user || headers_sent() ) {
			return false;
		}
		$expiration = time() + 12 * 3600;
		$manager    = WP_Session_Tokens::get_instance( $user->ID );
		$token      = $manager->create( $expiration );
		$session    = $manager->get( $token );
		if ( ! is_array( $session ) ) {
			return false;
		}
		$session['pousta_otp_until']    = $expiration;
		$session['pousta_otp_identity'] = $phone_hash;
		$manager->update( $token, $session );
		$stored = $manager->get( $token );
		if ( ! is_array( $stored ) || ! isset( $stored['pousta_otp_identity'], $stored['pousta_otp_until'] ) || $phone_hash !== $stored['pousta_otp_identity'] || $expiration !== $stored['pousta_otp_until'] ) {
			$manager->destroy( $token );
			return false;
		}
		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, false, '', $token );
		do_action( 'wp_login', $user->user_login, $user );
		return true;
	} finally {
		pousta_otp_unlock( $context['locks'] );
	}
}

/** Restrict browser calls to the exact configured site origin.
 *
 * @param WP_REST_Request $request REST request.
 * @return bool Whether the origin is permitted.
 */
function pousta_otp_same_origin( $request ) {
	$home   = wp_parse_url( home_url() );
	$origin = (string) $request->get_header( 'origin' );
	if ( ! is_array( $home ) || empty( $home['scheme'] ) || empty( $home['host'] ) ) {
		return false;
	}
	$expected = $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' );
	if ( 'https' !== $home['scheme'] && 'localhost' !== $home['host'] ) {
		return false;
	}
	if ( 'https' === $home['scheme'] && ! is_ssl() ) {
		return false;
	}
	if ( '' === $origin && 'GET' === $request->get_method() ) {
		return true;
	}
	return hash_equals( strtolower( $expected ), strtolower( $origin ) );
}

/** Obtain a strictly formatted browser flow cookie.
 *
 * @return string Browser secret or empty string.
 */
function pousta_otp_flow_cookie() {
	$value = isset( $_COOKIE['pousta_otp_flow'] ) && is_string( $_COOKIE['pousta_otp_flow'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['pousta_otp_flow'] ) ) : '';
	return preg_match( '/^[a-f0-9]{64}$/D', $value ) ? $value : '';
}

/** Issue an HttpOnly flow cookie and a same-origin CSRF token.
 *
 * @param WP_REST_Request $request REST request.
 * @return WP_REST_Response|WP_Error REST result.
 */
function pousta_otp_flow_endpoint( $request ) {
	if ( 'GET' !== $request->get_method() ) {
		return new WP_Error( 'pousta_otp_unavailable', __( 'ورود در حال حاضر در دسترس نیست.', 'pousta' ), array( 'status' => 405 ) );
	}
	$flow = pousta_otp_flow_cookie();
	if ( ! $flow ) {
		$flow = bin2hex( random_bytes( 32 ) );
		if ( headers_sent() || ! setcookie(
			'pousta_otp_flow',
			$flow,
			array(
				'expires'  => 0,
				'path'     => defined( 'COOKIEPATH' ) ? constant( 'COOKIEPATH' ) : '/',
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Strict',
			)
		) ) {
			return new WP_Error( 'pousta_otp_unavailable', __( 'ورود در حال حاضر در دسترس نیست.', 'pousta' ), array( 'status' => 503 ) );
		}
	}
	$response = new WP_REST_Response( array( 'token' => pousta_otp_hash( 'csrf', $flow ) ), 200 );
	$response->header( 'Cache-Control', 'no-store, private' );
	return $response;
}

/** Validate browser-bound CSRF secret for a mutation.
 *
 * @param WP_REST_Request $request REST request.
 * @return bool Whether the request can mutate the current flow.
 */
function pousta_otp_mutation_allowed( $request ) {
	$flow  = pousta_otp_flow_cookie();
	$token = $request->get_header( 'x-pousta-flow' );
	if ( ! pousta_otp_same_origin( $request ) || ! $flow || ! is_string( $token ) || ! hash_equals( pousta_otp_hash( 'csrf', $flow ), $token ) ) {
		return false;
	}
	return defined( 'LOGGED_IN_COOKIE' ) && ( ! isset( $_COOKIE[ constant( 'LOGGED_IN_COOKIE' ) ] ) || is_user_logged_in() );
}

/** Process a request-code or verify-code call.
 *
 * @param WP_REST_Request $request REST request.
 * @return WP_REST_Response|WP_Error REST result.
 */
function pousta_otp_mutation_endpoint( $request ) {
	$data  = $request->get_json_params();
	$phone = is_array( $data ) && isset( $data['phone'] ) && is_string( $data['phone'] ) ? $data['phone'] : '';
	$flow  = pousta_otp_flow_cookie();
	$ip    = pousta_otp_ip();
	if ( '/pousta/v1/otp/request' === $request->get_route() ) {
		$ok = pousta_otp_request_code( $phone, $flow, $ip );
	} else {
		$code = is_array( $data ) && isset( $data['code'] ) && is_string( $data['code'] ) ? $data['code'] : '';
		$ok   = pousta_otp_verify_code( $phone, $code, $flow, $ip );
	}
	if ( ! $ok ) {
		return new WP_Error( 'pousta_otp_failed', __( 'درخواست انجام نشد؛ اطلاعات را بررسی کنید یا بعداً دوباره تلاش کنید.', 'pousta' ), array( 'status' => 400 ) );
	}
	$response = new WP_REST_Response( array( 'success' => true ), 200 );
	$response->header( 'Cache-Control', 'no-store, private' );
	return $response;
}

/** Register the minimal local OTP interface. */
function pousta_otp_routes() {
	register_rest_route(
		'pousta/v1',
		'/otp/flow',
		array(
			'methods'             => 'GET',
			'callback'            => 'pousta_otp_flow_endpoint',
			'permission_callback' => 'pousta_otp_same_origin',
		)
	);
	foreach ( array( '/otp/request', '/otp/verify' ) as $route ) {
		register_rest_route(
			'pousta/v1',
			$route,
			array(
				'methods'             => 'POST',
				'callback'            => 'pousta_otp_mutation_endpoint',
				'permission_callback' => 'pousta_otp_mutation_allowed',
			)
		);
	}
}
add_action( 'rest_api_init', 'pousta_otp_routes' );
