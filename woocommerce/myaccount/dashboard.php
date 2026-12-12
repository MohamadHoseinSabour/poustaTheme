<?php
/** Native account dashboard with Pousta welcome copy.
 *
 * @package Pousta
 * @version 4.4.0
 */

defined( 'ABSPATH' ) || exit;
pousta_account_dashboard();
do_action( 'woocommerce_account_dashboard' );
do_action( 'woocommerce_before_my_account' );
do_action( 'woocommerce_after_my_account' );
