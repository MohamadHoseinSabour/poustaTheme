<?php
/** Read-only local template checks with option filters and no persisted edits. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) || 'local-development' !== getenv( 'POUSTA_DEMO_ALLOW' ) ) { exit( 2 ); }
$page = get_page_by_path( 'pousta-about', OBJECT, 'page' );
if ( ! $page || get_post_meta( $page->ID, '_pousta_demo_key', true ) !== 'page-about-pousta' ) { throw new RuntimeException( 'Marked page unavailable.' ); }
$contact = array(); $home = array(); $faq = array(); $media = array();
add_filter( 'pre_option_pousta_contact', static function () use ( &$contact ) { return $contact; } );
add_filter( 'pre_option_pousta_homepage', static function () use ( &$home ) { return $home; } );
add_filter( 'pre_option_pousta_faq', static function () use ( &$faq ) { return $faq; } );
add_filter( 'pre_option_pousta_media', static function () use ( &$media ) { return $media; } );
function p10b_render( $id ) { global $wp_query, $post; $wp_query = new WP_Query( array( 'page_id' => $id ) ); $post = $wp_query->posts[0]; setup_postdata( $post ); ob_start(); include get_template_directory() . '/page-pousta-about.php'; return ob_get_clean(); }
$html = p10b_render( $page->ID );
if ( strpos( $html, 'id="story"' ) !== false || strpos( $html, 'id="gallery"' ) !== false || strpos( $html, 'id="team"' ) !== false || strpos( $html, 'id="faq"' ) !== false ) { throw new RuntimeException( 'Empty optional section shown.' ); }
$contact = array( 'about' => 'P10B test introduction', 'phone' => 'not-a-phone', 'social' => array( array( 'url' => 'javascript:alert(1)', 'label' => 'bad' ) ) );
$home = array( 'story_image' => 99999999 ); $media = array( 'gallery' => array( array( 'image' => 99999999 ) ) );
$html = p10b_render( $page->ID );
if ( strpos( $html, 'P10B test introduction' ) === false || strpos( $html, 'id="gallery"' ) !== false || strpos( $html, 'javascript:alert' ) !== false || strpos( $html, 'tel:' ) !== false ) { throw new RuntimeException( 'Populated or malformed input handling failed.' ); }
echo "About populated/empty, invalid media and unsafe link checks: passed.\n";
