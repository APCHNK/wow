<?php
/**
 * Lead tracking (spec DEV-014).
 *
 * Contact clicks become analytics events — whatsapp_click, email_click,
 * phone_click, telegram_click, instagram_click — pushed to dataLayer (GTM) and
 * sent with gtag() when a GA4 tag is on the page. Each event carries the page,
 * language and the visitor's first-touch UTM / click-id data, which is kept
 * in localStorage from the landing page (also used by the booking form).
 */

if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'wp_footer', function () {
	$lang = function_exists( 'pll_current_language' ) ? (string) pll_current_language() : '';
	?>
<script>
(function () {
	var KEY = 'g5_attribution';
	var w = window;
	w.dataLayer = w.dataLayer || [];

	function read() { try { return JSON.parse(localStorage.getItem(KEY) || 'null'); } catch (e) { return null; } }
	function save(v) { try { localStorage.setItem(KEY, JSON.stringify(v)); } catch (e) {} }

	// first touch: keep the first campaign the visitor came from
	var q = new URLSearchParams(location.search), utm = {};
	['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid', 'msclkid'].forEach(function (k) {
		if (q.get(k)) utm[k] = q.get(k).slice(0, 150);
	});
	var stored = read();
	if (!stored || Object.keys(utm).length && !stored.utm_source && !stored.gclid) {
		stored = Object.assign({
			landing_page: location.pathname,
			referrer: document.referrer ? document.referrer.split('?')[0].slice(0, 200) : '(direct)',
			first_seen: new Date().toISOString().slice(0, 10)
		}, utm);
		save(stored);
	}
	w.g5Attribution = function () { return read() || {}; };

	function track(name, params) {
		var p = Object.assign({ page_path: location.pathname, page_language: <?php echo wp_json_encode( $lang ); ?> }, w.g5Attribution(), params || {});
		w.dataLayer.push(Object.assign({ event: name }, p));
		if (typeof w.gtag === 'function') w.gtag('event', name, p);
	}
	w.g5Track = track;

	document.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('a[href]');
		if (!a) return;
		var h = a.getAttribute('href') || '', name = '';
		if (/^mailto:/i.test(h)) name = 'email_click';
		else if (/^tel:/i.test(h)) name = 'phone_click';
		else if (/wa\.me|api\.whatsapp\.com|^whatsapp:/i.test(h)) name = 'whatsapp_click';
		else if (/(^|\/\/)(t\.me|telegram\.me)\//i.test(h)) name = 'telegram_click';
		else if (/instagram\.com/i.test(h)) name = 'instagram_click';
		if (!name) return;
		track(name, { link_url: h.slice(0, 200), link_text: (a.textContent || '').trim().slice(0, 80) });
	}, true);
})();
</script>
	<?php
}, 50 );
