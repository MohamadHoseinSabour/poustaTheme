<?php
/** Disposable local WP-CLI checks for P03 Completion 02. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) { throw new Exception( 'Local WP-CLI only.' ); }
function pousta_correction_check( $condition, $label ) { if ( ! $condition ) { throw new Exception( 'FAIL ' . $label ); } echo 'PASS ' . $label . PHP_EOL; }
$id = 0;
try {
	pousta_correction_check( current_theme_supports( 'custom-logo' ), 'native custom logo' );
	$product = new WC_Product_Simple(); $product->set_name( 'Pousta disposable visibility test' ); $product->set_status( 'draft' ); $id = $product->save();
	pousta_correction_check( ! pousta_is_public_product( $id ), 'draft product rejected' );
	$product->set_status( 'publish' ); $product->set_catalog_visibility( 'hidden' ); $product->save();
	pousta_correction_check( ! pousta_is_public_product( $id ), 'hidden product rejected' );
	$product->set_catalog_visibility( 'visible' ); $product->save();
	pousta_correction_check( pousta_is_public_product( $id ), 'public product accepted' );
	wp_update_post( array( 'ID' => $id, 'post_password' => 'temporary-test' ) );
	pousta_correction_check( ! pousta_is_public_product( $id ), 'password-protected product rejected' );
	$override = static function () { return array( 'enabled' => true, 'integration' => 'unapproved' ); };
	add_filter( 'pre_option_pousta_chat', $override ); $chat = pousta_get_settings( 'chat' ); remove_filter( 'pre_option_pousta_chat', $override );
	pousta_correction_check( false === $chat['enabled'] && '' === $chat['integration'], 'unapproved chat disabled on read' );
	pousta_register_settings(); $chat = sanitize_option( 'pousta_chat', array( 'enabled' => '1', 'integration' => 'unapproved' ) );
	pousta_correction_check( false === $chat['enabled'] && '' === $chat['integration'], 'unapproved chat disabled on save' );
} finally { if ( $id ) { wp_delete_post( $id, true ); } }
