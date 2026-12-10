<?php
/**
 * Technical SEO layer (golden5event SEO audit, Oct 2026).
 *
 * - wow_heading_tag(): the first page-title block on a page renders as <h1>,
 *   every later one (e.g. the FAQ title under a project hero) as <h2>, so a
 *   page has exactly one H1.
 * - Front page translations live at /{lang}/: the RU front page slug URL
 *   (/ru/golden-5-event/) and /page/N/ copies of the front page 301 there.
 * - x-default hreflang → the English version.
 * - One brand entity in the Yoast graph: Organization "Golden5Event" with
 *   the public email, phone and social profiles; WebSite name without the
 *   unsupported "Best Event Agency" tagline.
 * - Breadcrumbs (visible Yoast trail + BreadcrumbList) follow the real
 *   hierarchy: Home → service → country → city.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

const WOW_BRAND = 'Golden5Event';

function wow_heading_tag() {
	static $h1_done = false;
	if ( $h1_done ) return 'h2';
	$h1_done = true;
	return 'h1';
}

/* ---------- front page translations / pagination duplicates ---------- */

add_action( 'template_redirect', function () {
	if ( is_preview() || ! function_exists( 'pll_get_post_translations' ) ) return;
	$front = (int) get_option( 'page_on_front' );
	if ( ! $front ) return;

	// /page/N/ (and /ru/page/N/) only repeats the front page: the request
	// carries nothing but the page number and the language
	global $wp;
	$qv     = array_diff_key( (array) $wp->query_vars, [ 'paged' => 1, 'page' => 1, 'lang' => 1 ] );
	$paged  = max( (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
	if ( $paged > 1 && ( is_front_page() || ( ! $qv && ! is_search() ) ) ) {
		$lang = (string) get_query_var( 'lang' );
		$home = untrailingslashit( get_option( 'home' ) ) . '/';
		wp_safe_redirect( $lang && function_exists( 'pll_default_language' ) && $lang !== pll_default_language() ? $home . $lang . '/' : $home, 301 );
		exit;
	}

	// a front page translation requested by its own slug (/ru/golden-5-event/)
	if ( ! is_page() ) return;
	$id   = (int) get_queried_object_id();
	$lang = array_search( $id, array_map( 'intval', (array) pll_get_post_translations( $front ) ), true );
	if ( ! $lang || $lang === pll_default_language() ) return;
	$target = untrailingslashit( get_option( 'home' ) ) . '/' . $lang . '/';
	$path   = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );
	if ( trailingslashit( $path ) !== wp_parse_url( $target, PHP_URL_PATH ) ) {
		wp_safe_redirect( $target, 301 );
		exit;
	}
}, 5 );

/* ---------- hreflang x-default ---------- */

add_filter( 'pll_rel_hreflang_attributes', function ( $hreflangs ) {
	if ( isset( $hreflangs['x-default'] ) || ! function_exists( 'pll_default_language' ) ) return $hreflangs;
	$default = pll_default_language( 'slug' );
	foreach ( $hreflangs as $code => $url ) {
		if ( $code === $default || strpos( $code, $default . '-' ) === 0 ) {
			$hreflangs['x-default'] = $url;
			break;
		}
	}
	return $hreflangs;
} );

/* ---------- brand entity ---------- */

add_filter( 'wpseo_schema_organization', function ( $data ) {
	$data['name']          = WOW_BRAND;
	$data['alternateName'] = 'Golden 5 Event';
	$data['email']         = 'info@golden5event.com';
	$data['telephone']     = '+34658574201';
	$data['sameAs']        = array_values( array_unique( array_merge(
		(array) ( $data['sameAs'] ?? [] ),
		[ 'https://www.instagram.com/golden5_global/' ]
	) ) );
	$data['contactPoint'] = [
		'@type'             => 'ContactPoint',
		'contactType'       => 'customer service',
		'email'             => 'info@golden5event.com',
		'telephone'         => '+34658574201',
		'availableLanguage' => [ 'English', 'Russian' ],
	];
	return $data;
} );

add_filter( 'wpseo_schema_website', function ( $data ) {
	$data['name'] = WOW_BRAND;
	unset( $data['description'] ); // "Best Event Agency" — an unsupported superlative
	if ( isset( $data['alternateName'] ) && $data['alternateName'] === WOW_BRAND ) $data['alternateName'] = 'Golden 5 Event';
	return $data;
} );

/* ---------- breadcrumbs follow the catalog hierarchy ---------- */

/** Ancestors (top-level first) + the post itself, for project_catalog / wedding_project. */
function wow_breadcrumb_chain( $post ) {
	$chain = [];
	if ( 'wedding_project' === $post->post_type ) {
		$catalog = (int) get_post_meta( $post->ID, 'project_catalog', true );
		$cat     = $catalog ? get_post( $catalog ) : null;
		if ( $cat ) $chain = wow_breadcrumb_chain( $cat );
	} elseif ( 'project_catalog' === $post->post_type ) {
		foreach ( array_reverse( get_post_ancestors( $post ) ) as $aid ) {
			if ( $a = get_post( $aid ) ) $chain[] = $a;
		}
	} else {
		return [];
	}
	$chain[] = $post;
	return $chain;
}

add_filter( 'wpseo_breadcrumb_links', function ( $links ) {
	if ( ! is_singular( [ 'project_catalog', 'wedding_project' ] ) ) return $links;
	$chain = wow_breadcrumb_chain( get_queried_object() );
	if ( ! $chain ) return $links;
	$home = $links ? [ $links[0] ] : [ [ 'url' => function_exists( 'pll_home_url' ) ? pll_home_url() : home_url( '/' ), 'text' => 'Home' ] ];
	foreach ( $chain as $p ) {
		$home[] = [ 'url' => get_permalink( $p ), 'text' => html_entity_decode( get_post_field( 'post_title', $p ), ENT_QUOTES, 'UTF-8' ), 'id' => $p->ID ];
	}
	return $home;
} );

/* ---------- card links that point to the wrong service ---------- */

/**
 * Lowercase word tokens of a title without connector words and without
 * "organisation / planning" words: page titles add those ("Организация
 * корпоративных мероприятий в Португалии") while card titles do not, and they
 * never tell which place a card means.
 */
function wow_title_tokens( $s ) {
	static $stop = [ 'in', 'the', 'and', 'of', 'for', 'at', 'on', 'a', 'an', 'to', 'by', 'with', 'в', 'во', 'на', 'и', 'для', 'по', 'с', 'со', 'к', 'из',
		'организация', 'организации', 'организацию', 'organization', 'organisation', 'planning', 'planner', 'planners' ];
	// titles arrive HTML-escaped ("Weddings &#038; Love Stories" from get_the_title(),
	// "&amp;" from ACF text): decode first so the entity is not read as a word
	$plain = html_entity_decode( wp_strip_all_tags( (string) $s ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$words = preg_split( '/[^\p{L}\p{N}]+/u', mb_strtolower( $plain ), -1, PREG_SPLIT_NO_EMPTY );
	return array_values( array_diff( $words, $stop ) );
}

/** Two words are the same when they differ only in the ending (Вена/Вене, Австрия/Австрии). */
function wow_same_word( $a, $b ) {
	if ( $a === $b ) return true;
	$min = min( mb_strlen( $a ), mb_strlen( $b ) );
	if ( $min < 3 ) return false;
	$common = 0;
	while ( $common < $min && mb_substr( $a, $common, 1 ) === mb_substr( $b, $common, 1 ) ) $common++;
	if ( $common === $min && abs( mb_strlen( $a ) - mb_strlen( $b ) ) <= 2 ) return true; // Рим / Риме, not Бат / Батуми
	// only the ending differs: Вена / Вене, Австрия / Австрии — not Paris / Party, Porto / Portugal
	if ( $min >= 4 && $common >= $min - 1 && abs( mb_strlen( $a ) - mb_strlen( $b ) ) <= 2 ) return true;
	return $min >= 5 && wow_edit_distance_1( $a, $b );          // Мицва / Митцва
}

/** True when two words differ by one inserted, deleted or replaced letter. */
function wow_edit_distance_1( $a, $b ) {
	$a = preg_split( '//u', $a, -1, PREG_SPLIT_NO_EMPTY );
	$b = preg_split( '//u', $b, -1, PREG_SPLIT_NO_EMPTY );
	if ( abs( count( $a ) - count( $b ) ) > 1 ) return false;
	if ( count( $a ) > count( $b ) ) [ $a, $b ] = [ $b, $a ];
	$i = $j = $diff = 0;
	while ( $i < count( $a ) && $j < count( $b ) ) {
		if ( $a[ $i ] === $b[ $j ] ) { $i++; $j++; continue; }
		if ( ++$diff > 1 ) return false;
		if ( count( $a ) === count( $b ) ) $i++;
		$j++;
	}
	return $diff + ( count( $b ) - $j ) + ( count( $a ) - $i ) <= 1;
}

/** Pages a card in the current context may link to: [ id => title ]. */
function wow_card_candidates() {
	static $cache = null;
	if ( null !== $cache ) return $cache;
	$cache = [];
	$lang  = function_exists( 'pll_current_language' ) ? pll_current_language() : '';
	if ( is_front_page() ) {
		$ids = get_posts( [ 'post_type' => 'project_catalog', 'post_status' => 'publish', 'post_parent' => 0, 'numberposts' => -1, 'fields' => 'ids', 'lang' => $lang ] );
	} elseif ( is_singular( 'project_catalog' ) ) {
		$root = (int) get_queried_object_id();
		$cats = get_pages( [ 'post_type' => 'project_catalog', 'child_of' => $root, 'post_status' => 'publish', 'lang' => $lang ] );
		$ids  = wp_list_pluck( $cats, 'ID' );
		$in   = array_merge( [ $root ], $ids );
		$ids  = array_merge( $ids, get_posts( [
			'post_type' => 'wedding_project', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'lang' => $lang,
			'meta_query' => [ [ 'key' => 'project_catalog', 'value' => array_map( 'strval', $in ), 'compare' => 'IN' ] ],
		] ) );
	} else {
		return $cache;
	}
	foreach ( $ids as $id ) $cache[ (int) $id ] = get_the_title( $id );
	return $cache;
}

/**
 * The URL a card should link to. Keeps the stored link when it points into the
 * current section (or, on the front page, to a top-level service); otherwise
 * picks the page of this section whose title matches the card title; returns
 * '' when there is no such page — better no button than one that opens an
 * unrelated service (e.g. "Hostess" → a birthday in Rome).
 */
function wow_card_link( $link, $title, $country = '' ) {
	if ( ! $link || ! ( is_front_page() || is_singular( 'project_catalog' ) ) ) return $link;
	$candidates = wow_card_candidates();

	// already pointing at a page of this section (candidates never include the current page)
	static $urls = null;
	if ( null === $urls ) {
		$urls = [];
		foreach ( array_keys( $candidates ) as $id ) $urls[ untrailingslashit( (string) get_permalink( $id ) ) ] = $id;
	}
	$stored_in_section = isset( $urls[ untrailingslashit( $link ) ] );

	$card = wow_title_tokens( $title . ' ' . $country );
	if ( ! $card ) return '';

	// Words every page of the section shares ("Corporate Events", "Свадьба")
	// say nothing about which page a card means: compare only the rest —
	// the place (country / city), in whatever language the card mixes in.
	static $distinct = null, $common = [], $section = [];
	if ( null === $distinct ) {
		$distinct = [];
		$all      = array_map( 'wow_title_tokens', $candidates );
		$df       = [];
		foreach ( $all as $tokens ) foreach ( array_unique( $tokens ) as $w ) $df[ $w ] = ( $df[ $w ] ?? 0 ) + 1;
		$section  = is_singular( 'project_catalog' ) ? wow_title_tokens( get_the_title( get_queried_object_id() ) ) : [];
		foreach ( $df as $w => $n ) if ( count( $all ) > 2 && $n > count( $all ) * 0.4 ) $common[] = $w;
		foreach ( $all as $id => $tokens ) {
			$keep = [];
			foreach ( $tokens as $w ) {
				if ( count( $all ) > 2 && ( $df[ $w ] ?? 0 ) > count( $all ) * 0.4 ) continue;
				foreach ( $section as $sw ) if ( wow_same_word( $w, $sw ) ) continue 2;
				$keep[] = $w;
			}
			$distinct[ $id ] = $keep ?: $tokens;
		}
	}

	$best = 0; $best_n = 0;
	foreach ( $distinct as $id => $ct ) {
		if ( count( $ct ) <= $best_n ) continue;
		foreach ( $ct as $w ) {
			$hit = false;
			foreach ( $card as $cw ) if ( wow_same_word( $w, $cw ) ) { $hit = true; break; }
			if ( ! $hit ) continue 2;
		}
		$best = $id; $best_n = count( $ct );
	}
	if ( $best ) return get_permalink( $best );

	// No page of this section matches. A stored in-section link is kept only
	// when the card names no place of its own (nothing beyond the section's
	// shared words); a card for a place without a page gets no button.
	if ( $stored_in_section ) {
		$own = array_filter( $card, function ( $w ) use ( $common, $section ) {
			foreach ( array_merge( $common, $section ) as $x ) if ( wow_same_word( $w, $x ) ) return false;
			return true;
		} );
		if ( ! $own ) return $link;
	}
	return '';
}

/**
 * Front page service cards in a translation: when the stored link is wrong,
 * use the translation of the page the same card links to on the
 * default-language front page; then fall back to wow_card_link().
 */
function wow_front_card_link( $link, $title, $index ) {
	if ( ! is_front_page() || ! function_exists( 'pll_current_language' ) || pll_current_language() === pll_default_language() ) {
		return wow_card_link( $link, $title );
	}
	$candidates = wow_card_candidates();
	foreach ( array_keys( $candidates ) as $id ) {
		if ( untrailingslashit( (string) get_permalink( $id ) ) === untrailingslashit( (string) $link ) ) return $link;
	}
	static $default_cards = null;
	if ( null === $default_cards ) {
		$default_cards = [];
		$front = (int) get_option( 'page_on_front' );
		$def   = $front ? (int) pll_get_post( $front, pll_default_language() ) : 0;
		foreach ( (array) ( $def ? get_field( 'page_sections', $def ) : [] ) as $row ) {
			if ( ( $row['acf_fc_layout'] ?? '' ) === 'specialise' ) { $default_cards = (array) ( $row['specialise_cards'] ?? [] ); break; }
		}
	}
	$def_link = wow_resolve_link( $default_cards[ $index ]['link'] ?? '' );
	if ( $def_link ) {
		$top = get_posts( [ 'post_type' => 'project_catalog', 'post_status' => 'publish', 'post_parent' => 0, 'numberposts' => -1, 'fields' => 'ids', 'lang' => pll_default_language() ] );
		foreach ( $top as $id ) {
			if ( untrailingslashit( (string) get_permalink( $id ) ) !== untrailingslashit( $def_link ) ) continue;
			$tr = (int) pll_get_post( $id, pll_current_language() );
			if ( $tr && 'publish' === get_post_status( $tr ) ) return get_permalink( $tr );
			break;
		}
	}
	return wow_card_link( $link, $title );
}

/* ---------- old / broken addresses ---------- */

/**
 * 301 for addresses of the previous site structure that crawlers still
 * request, and for client-side artefacts like ".../null". Runs before the
 * theme's empty-page handling; anything left over is a real 404.
 */
add_action( 'template_redirect', function () {
	if ( ! is_404() ) return;
	$path = '/' . trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' ) . '/';
	$home = untrailingslashit( get_option( 'home' ) );

	$map = [
		'/services/artists-booking-for-events/'             => '/artists-booking/',
		'/services/project/wedding-in-italy/'               => '/wedding/italy/',
		'/services/project/birthday-celebration-in-vienna/' => '/birthday-party/austria/vienna/',
		'/services/project/corporate-in-warsaw/'            => '/corporate-events/',
		'/golden-5-projects/'                               => '/wedding-projects/',
		'/golden5-by-yulia-shkuropat/'                      => '/',
		'/about-golden-5-event/'                            => '/',
		'/golden-5-event-provide/'                          => '/',
		'/contact/'                                         => '/',
		'/contact-us/'                                      => '/',
		'/faq/'                                             => '/faq-weddings/',
	];
	$target = $map[ $path ] ?? '';

	// "/some/page/null" (a script appended "null" to the current URL)
	if ( ! $target && preg_match( '#^(.*/)null/$#', $path, $m ) && $m[1] !== $path ) {
		$target = $m[1];
	}
	if ( $target ) {
		wp_safe_redirect( $home . $target, 301 );
		exit;
	}
}, 1 );

/* ---------- /wedding-projects/ archive description ---------- */

add_filter( 'wpseo_metadesc', function ( $desc ) {
	if ( $desc || ! is_post_type_archive( 'wedding_project' ) ) return $desc;
	return ( function_exists( 'pll_current_language' ) && pll_current_language() === 'ru' )
		? 'Все проекты Golden5Event: свадьбы, частные вечеринки, корпоративные мероприятия, дни рождения и Бар и Бат Митцвы в странах Европы.'
		: 'All Golden5Event projects: weddings, private parties, corporate events, birthdays and Bar & Bat Mitzvahs across Europe.';
} );

/* ---------- IndexNow: tell Bing / Yandex / Seznam about changed pages ---------- */

/**
 * Key lives in the option wow_indexnow_key, the matching <key>.txt file in
 * the site root. On every publish/update of a page, catalog or project the
 * URL (and its translations) is sent once to api.indexnow.org.
 */
add_action( 'save_post', function ( $post_id, $post ) {
	$key = (string) get_option( 'wow_indexnow_key' );
	if ( ! $key || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) return;
	if ( 'publish' !== $post->post_status || ! in_array( $post->post_type, [ 'page', 'project_catalog', 'wedding_project' ], true ) ) return;
	static $sent = [];
	$ids = function_exists( 'pll_get_post_translations' ) ? array_values( (array) pll_get_post_translations( $post_id ) ) : [];
	$ids[] = $post_id;
	$urls = [];
	foreach ( array_unique( array_map( 'intval', $ids ) ) as $id ) {
		if ( isset( $sent[ $id ] ) || 'publish' !== get_post_status( $id ) ) continue;
		$sent[ $id ] = 1;
		$urls[] = get_permalink( $id );
	}
	if ( ! $urls ) return;
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	wp_remote_post( 'https://api.indexnow.org/indexnow', [
		'blocking' => false,
		'timeout'  => 5,
		'headers'  => [ 'Content-Type' => 'application/json; charset=utf-8' ],
		'body'     => wp_json_encode( [ 'host' => $host, 'key' => $key, 'keyLocation' => home_url( "/{$key}.txt" ), 'urlList' => $urls ] ),
	] );
}, 20, 2 );

/* ---------- audit follow-ups (independent review, 2026-10-12) ---------- */

/** Language home URL (/ for EN, /ru/ for RU) — never the RU front page slug. */
function wow_lang_home( $lang = '' ) {
	$lang = $lang ?: ( function_exists( 'pll_current_language' ) ? pll_current_language() : '' );
	$root = untrailingslashit( get_option( 'home' ) ) . '/';
	return ( $lang && function_exists( 'pll_default_language' ) && $lang !== pll_default_language() ) ? $root . $lang . '/' : $root;
}

// Breadcrumb "Home" points at the language home (was /ru/golden-5-event/, a 301).
add_filter( 'wpseo_breadcrumb_links', function ( $links ) {
	if ( $links && isset( $links[0]['url'] ) ) $links[0]['url'] = wow_lang_home();
	return $links;
}, 20 );

// One Organization (and one WebSite) entity for both languages.
add_filter( 'wpseo_schema_graph', function ( $graph ) {
	if ( ! is_array( $graph ) ) return $graph;
	$root = untrailingslashit( get_option( 'home' ) );
	array_walk_recursive( $graph, function ( &$v, $k ) use ( $root ) {
		if ( '@id' !== $k || ! is_string( $v ) ) return;
		$v = preg_replace( '#^' . preg_quote( $root, '#' ) . '/[a-z]{2}/\#(organization|website|/schema/logo/image/)$#', $root . '/#$1', $v );
	} );
	return $graph;
}, 30 );

// RU projects archive title ("Архив Projects").
add_filter( 'wpseo_title', function ( $title ) {
	if ( is_post_type_archive( 'wedding_project' ) ) {
		return ( function_exists( 'pll_current_language' ) && pll_current_language() === 'ru' ) ? 'Все проекты | Golden5Event' : 'All Projects | Golden5Event';
	}
	return $title;
} );

// /{lang}/<another language's front page slug>/ (e.g. /ru/home/) -> /{lang}/
add_action( 'template_redirect', function () {
	if ( ! function_exists( 'pll_languages_list' ) || ! is_page() ) return;
	$path = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );
	if ( ! preg_match( '#^/([a-z]{2})/#', $path, $m ) || ! in_array( $m[1], pll_languages_list(), true ) || $m[1] === pll_default_language() ) return;
	$tr = array_map( 'intval', (array) pll_get_post_translations( (int) get_option( 'page_on_front' ) ) );
	if ( in_array( (int) get_queried_object_id(), $tr, true ) && trailingslashit( $path ) !== '/' . $m[1] . '/' ) {
		wp_safe_redirect( wow_lang_home( $m[1] ), 301 );
		exit;
	}
}, 3 );

/**
 * Missing addresses: no WordPress slug guessing (it sent /birthday-party/italy/rome/
 * to the wedding page). Instead: pages moved by the audit (option wow_moved_urls,
 * old path => new path), then a near-miss slug under the same parent path
 * (salzburg -> salsburg, tallinn -> tallin); everything else is a real 404.
 */
add_filter( 'do_redirect_guess_404_permalink', '__return_false' );
add_action( 'template_redirect', function () {
	if ( ! is_404() ) return;
	$path  = '/' . trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' ) . '/';
	$moved = (array) get_option( 'wow_moved_urls', [] );
	if ( isset( $moved[ $path ] ) ) { wp_safe_redirect( home_url( $moved[ $path ] ), 301 ); exit; }
	if ( ! preg_match( '#^(/.+/)([^/]+)/$#', $path, $m ) ) return;
	[ , $parent, $slug ] = $m;
	$best = ''; $best_d = 3;
	foreach ( get_posts( [ 'post_type' => [ 'project_catalog', 'wedding_project' ], 'post_status' => 'publish', 'numberposts' => -1, 'lang' => '' ] ) as $p ) {
		$pp = (string) wp_parse_url( get_permalink( $p ), PHP_URL_PATH );
		if ( strpos( $pp, $parent ) !== 0 || substr_count( $pp, '/' ) !== substr_count( $path, '/' ) ) continue;
		$d = levenshtein( $slug, $p->post_name );
		if ( $d < $best_d ) { $best_d = $d; $best = $pp; }
	}
	if ( $best ) { wp_safe_redirect( home_url( $best ), 301 ); exit; }
}, 2 );

/**
 * Hero / gallery image alt on a place page: media items are reused across
 * pages, so an alt may name another place ("Wedding in Porto" on the
 * Saint-Tropez page). Such alts are replaced by the page title.
 */
function wow_place_alt( $alt ) {
	static $place = null, $title = '';
	if ( null === $place ) {
		$place = '';
		$title = html_entity_decode( get_post_field( 'post_title', get_queried_object_id() ), ENT_QUOTES, 'UTF-8' );
		if ( preg_match( '/\s(?:in|at|в|во|на|у)\s+(.+)$/u', $title, $m ) ) $place = mb_strtolower( trim( $m[1] ) );
	}
	$alt = (string) $alt;
	if ( ! $place || ! preg_match( '/\b(?:in|в|во|на)\s+(\p{Lu}[\p{L}\-]+(?:[ -]\p{Lu}[\p{L}\-]+)?)/u', $alt, $m ) ) return $alt;
	$named = mb_strtolower( $m[1] );
	$stem  = fn( $s ) => mb_substr( $s, 0, max( 4, mb_strlen( $s ) - 2 ) );
	if ( strpos( $place, $stem( $named ) ) !== false || strpos( $named, $stem( $place ) ) !== false ) return $alt;
	return $title . ' — Golden5Event';
}
