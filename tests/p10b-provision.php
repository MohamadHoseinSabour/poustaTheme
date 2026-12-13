<?php
/** Explicit idempotent local development page provisioning. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) || 'local-development' !== getenv( 'POUSTA_DEMO_ALLOW' ) ) { exit( 2 ); }
$slug = 'pousta-about';
$page = get_page_by_path( $slug, OBJECT, 'page' );
if ( $page ) {
	if ( 'page-about-pousta' !== get_post_meta( $page->ID, '_pousta_demo_key', true ) ) { throw new RuntimeException( 'Slug belongs to an unrelated page.' ); }
	echo "Existing marked page retained.\n";
	exit;
}
$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => 'درباره و تماس با پوستا', 'post_content' => '', 'meta_input' => array( '_pousta_demo_key' => 'page-about-pousta' ) ), true );
if ( is_wp_error( $id ) || ! $id ) { throw new RuntimeException( 'Page creation failed.' ); }
echo "Marked development page created.\n";
