<?php
/**
 * Responsive images for theme templates.
 *
 * Templates print ACF image URLs as plain <img src="…original.jpg">, so every
 * visitor (phones included) downloaded the full-size uploads — up to 1.8 MB
 * each, ~7 MB per page. This pass adds the attachment's srcset/sizes (the
 * smaller sizes WordPress already generated) and lazy loading below the
 * first screen. Layout is untouched: no width/height attributes are added.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function wow_attachment_id_from_url( $url ) {
	static $cache = [];
	$key = preg_replace( '/-\d+x\d+(?=\.\w+$)/', '', strtok( $url, '?' ) );
	if ( ! array_key_exists( $key, $cache ) ) {
		$cache[ $key ] = (int) attachment_url_to_postid( $key );
	}
	return $cache[ $key ];
}

function wow_responsive_images( $html ) {
	$uploads = wp_get_upload_dir()['baseurl'];
	$count   = 0;
	return preg_replace_callback( '/<img\b[^>]*>/i', function ( $m ) use ( $uploads, &$count ) {
		$tag = $m[0];
		if ( ! preg_match( '/\ssrc="([^"]+)"/i', $tag, $src ) || strpos( $src[1], $uploads ) !== 0 ) return $tag;
		$count++;
		if ( stripos( $tag, ' srcset=' ) === false ) {
			$id = wow_attachment_id_from_url( $src[1] );
			$srcset = $id ? wp_get_attachment_image_srcset( $id, 'full' ) : '';
			if ( $srcset ) {
				$lazy  = stripos( $tag, 'loading="lazy"' ) !== false || $count > 2;
				$sizes = $lazy ? 'auto, (max-width: 768px) 100vw, 60vw' : '100vw';
				$tag   = preg_replace( '/<img\b/i', '<img srcset="' . esc_attr( $srcset ) . '" sizes="' . esc_attr( $sizes ) . '"', $tag, 1 );
			}
		}
		if ( $count > 2 && stripos( $tag, ' loading=' ) === false ) {
			$tag = preg_replace( '/<img\b/i', '<img loading="lazy" decoding="async"', $tag, 1 );
		}
		return $tag;
	}, $html );
}

add_action( 'template_redirect', function () {
	if ( is_admin() || wp_doing_ajax() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) return;
	ob_start( 'wow_responsive_images' );
}, 100 );
