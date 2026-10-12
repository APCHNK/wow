<?php
/**
 * Booking request form (spec DEV-014).
 *
 * - Opened by any element with [data-open-lead-form] (footer button).
 * - POST /wp-json/g5/v1/lead → validated, rate-limited, honeypot + minimum
 *   fill time against bots, saved as a private "Lead" post (backup / CRM
 *   export) and e-mailed to info@golden5event.com.
 * - Mail goes straight to the domain's Google MX (no Reply-To: Gmail warns about
 *   it; the client's contacts open the body): the server also has a local
 *   mailbox for golden5event.com, so wp_mail() to info@ would stay on the
 *   server. wp_mail() is the fallback.
 * - Budget: the visitor's text is kept verbatim next to the parsed number and
 *   the separately chosen currency, so locale formats are never silently
 *   changed.
 * - Fires g5Track('form_submit') (inc/tracking.php) with first-touch UTM data.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

const WOW_LEAD_TO = 'info@golden5event.com';

add_action( 'init', function () {
	register_post_type( 'g5_lead', [
		'label'           => 'Leads',
		'public'          => false,
		'show_ui'         => true,
		'show_in_menu'    => true,
		'menu_icon'       => 'dashicons-email-alt',
		'supports'        => [ 'title', 'editor' ],
		'capability_type' => 'post',
	] );
} );

function wow_lead_strings( $ru ) {
	return $ru ? [
		'open'      => 'Оставить заявку',
		'title'     => 'Запрос предложения',
		'intro'     => 'Расскажите о мероприятии — мы ответим с индивидуальным предложением.',
		'type'      => 'Тип мероприятия',
		'types'     => [ 'Свадьба', 'Частная вечеринка', 'Корпоративное мероприятие', 'День рождения / юбилей', 'Бар / Бат Митцва', 'MICE / IT-мероприятие', 'Заказ артиста', 'Другое' ],
		'date'      => 'Дата',
		'place'     => 'Город / страна',
		'guests'    => 'Количество гостей',
		'budget'    => 'Бюджет (необязательно)',
		'name'      => 'Имя',
		'email'     => 'Email',
		'phone'     => 'Телефон / WhatsApp',
		'message'   => 'Комментарий',
		'consent'   => 'Я согласен(на) с <a href="%s" target="_blank" rel="noopener">политикой конфиденциальности</a>',
		'send'      => 'Отправить заявку',
		'sending'   => 'Отправка…',
		'ok'        => 'Спасибо! Заявка отправлена — мы свяжемся с вами в ближайшее время.',
		'err'       => 'Не удалось отправить. Напишите нам на info@golden5event.com или в WhatsApp.',
		'required'  => 'Заполните обязательные поля и подтвердите согласие.',
		'close'     => 'Закрыть',
	] : [
		'open'      => 'Request a proposal',
		'title'     => 'Request a proposal',
		'intro'     => 'Tell us about your event — we will reply with a tailored proposal.',
		'type'      => 'Event type',
		'types'     => [ 'Wedding', 'Private party', 'Corporate event', 'Birthday / anniversary', 'Bar / Bat Mitzvah', 'MICE / IT event', 'Artist booking', 'Other' ],
		'date'      => 'Date',
		'place'     => 'City / country',
		'guests'    => 'Number of guests',
		'budget'    => 'Budget (optional)',
		'name'      => 'Name',
		'email'     => 'Email',
		'phone'     => 'Phone / WhatsApp',
		'message'   => 'Message',
		'consent'   => 'I agree to the <a href="%s" target="_blank" rel="noopener">Privacy Policy</a>',
		'send'      => 'Send request',
		'sending'   => 'Sending…',
		'ok'        => 'Thank you! Your request has been sent — we will get back to you shortly.',
		'err'       => 'Sending failed. Please write to info@golden5event.com or message us on WhatsApp.',
		'required'  => 'Please fill in the required fields and accept the Privacy Policy.',
		'close'     => 'Close',
	];
}

/* ---------- markup ---------- */

add_action( 'wp_footer', function () {
	$ru = function_exists( 'pll_current_language' ) && pll_current_language() === 'ru';
	$s  = wow_lead_strings( $ru );
	$privacy = home_url( '/privacy-policy/' );
	?>
<div class="lead-modal" id="lead-modal" hidden>
	<div class="lead-modal__backdrop" data-close-lead-form></div>
	<div class="lead-modal__card" role="dialog" aria-modal="true" aria-labelledby="lead-modal-title">
		<button type="button" class="lead-modal__close" data-close-lead-form aria-label="<?php echo esc_attr( $s['close'] ); ?>">×</button>
		<p class="lead-modal__title" id="lead-modal-title"><?php echo esc_html( $s['title'] ); ?></p>
		<p class="lead-modal__intro"><?php echo esc_html( $s['intro'] ); ?></p>
		<form class="lead-form" novalidate>
			<input type="hidden" name="lang" value="<?php echo $ru ? 'ru' : 'en'; ?>">
			<input type="hidden" name="started" value="">
			<div class="lead-form__hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
			<label class="lead-form__field lead-form__field--wide"><span><?php echo esc_html( $s['type'] ); ?> *</span>
				<select name="event_type" required>
					<option value=""></option>
					<?php foreach ( $s['types'] as $t ) : ?><option><?php echo esc_html( $t ); ?></option><?php endforeach; ?>
				</select>
			</label>
			<label class="lead-form__field"><span><?php echo esc_html( $s['date'] ); ?></span><input type="date" name="event_date"></label>
			<label class="lead-form__field"><span><?php echo esc_html( $s['place'] ); ?> *</span><input type="text" name="place" required maxlength="120"></label>
			<label class="lead-form__field"><span><?php echo esc_html( $s['guests'] ); ?></span><input type="number" name="guests" min="1" max="100000" inputmode="numeric"></label>
			<div class="lead-form__field lead-form__budget"><span><?php echo esc_html( $s['budget'] ); ?></span>
				<div><input type="text" name="budget" inputmode="decimal" maxlength="30" aria-label="<?php echo esc_attr( $s['budget'] ); ?>">
				<select name="currency" aria-label="Currency"><option>EUR</option><option>USD</option><option>GBP</option><option>CHF</option></select></div>
			</div>
			<label class="lead-form__field"><span><?php echo esc_html( $s['name'] ); ?> *</span><input type="text" name="name" required maxlength="100" autocomplete="name"></label>
			<label class="lead-form__field"><span><?php echo esc_html( $s['email'] ); ?> *</span><input type="email" name="email" required maxlength="150" autocomplete="email"></label>
			<label class="lead-form__field"><span><?php echo esc_html( $s['phone'] ); ?></span><input type="tel" name="phone" maxlength="40" autocomplete="tel"></label>
			<label class="lead-form__field lead-form__field--wide"><span><?php echo esc_html( $s['message'] ); ?></span><textarea name="message" rows="3" maxlength="2000"></textarea></label>
			<label class="lead-form__consent lead-form__field--wide"><input type="checkbox" name="consent" value="1" required> <span><?php echo wp_kses( sprintf( $s['consent'], esc_url( $privacy ) ), [ 'a' => [ 'href' => [], 'target' => [], 'rel' => [] ] ] ); ?></span></label>
			<p class="lead-form__status lead-form__field--wide" role="status" aria-live="polite"></p>
			<button type="submit" class="lead-form__submit"><?php echo esc_html( $s['send'] ); ?></button>
		</form>
	</div>
</div>
<script>
(function () {
	var modal = document.getElementById('lead-modal');
	if (!modal) return;
	var form = modal.querySelector('form'), status = modal.querySelector('.lead-form__status'), btn = modal.querySelector('.lead-form__submit');
	var T = <?php echo wp_json_encode( [ 'sending' => $s['sending'], 'send' => $s['send'], 'ok' => $s['ok'], 'err' => $s['err'], 'required' => $s['required'] ] ); ?>;
	function open(e) { if (e) e.preventDefault(); modal.hidden = false; document.documentElement.classList.add('lead-open'); form.started.value = Date.now(); if (window.lenis) window.lenis.stop(); setTimeout(function () { form.event_type.focus(); }, 50); if (window.g5Track) window.g5Track('form_open', {}); }
	function close() { modal.hidden = true; document.documentElement.classList.remove('lead-open'); if (window.lenis) window.lenis.start(); }
	document.addEventListener('click', function (e) {
		if (e.target.closest('[data-open-lead-form]')) open(e);
		else if (e.target.closest('[data-close-lead-form]')) close();
	});
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) close(); });
	form.addEventListener('submit', function (e) {
		e.preventDefault();
		if (!form.checkValidity()) { status.textContent = T.required; form.reportValidity && form.reportValidity(); return; }
		var data = Object.fromEntries(new FormData(form).entries());
		data.attribution = window.g5Attribution ? window.g5Attribution() : {};
		data.page = location.href.split('#')[0];
		btn.disabled = true; btn.textContent = T.sending; status.textContent = '';
		fetch(<?php echo wp_json_encode( rest_url( 'g5/v1/lead' ) ); ?>, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) })
			.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
			.then(function (res) {
				if (!res.ok) throw new Error(res.j && res.j.message || 'error');
				status.textContent = T.ok; form.reset(); btn.textContent = T.send; btn.disabled = false;
				if (window.g5Track) window.g5Track('form_submit', { event_type: data.event_type, lead_place: data.place });
			})
			.catch(function () { status.textContent = T.err; btn.textContent = T.send; btn.disabled = false; });
	});
})();
</script>
	<?php
}, 40 );

/* ---------- endpoint ---------- */

add_action( 'rest_api_init', function () {
	register_rest_route( 'g5/v1', '/lead', [
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'wow_lead_submit',
	] );
} );

/** Number from a budget typed in any common format ("10 000", "10.000,50", "10,000.50"). */
function wow_parse_amount( $raw ) {
	$s = preg_replace( '/[^\d.,]/u', '', (string) $raw );
	if ( $s === '' ) return null;
	$last_dot = strrpos( $s, '.' );
	$last_com = strrpos( $s, ',' );
	if ( $last_dot !== false && $last_com !== false ) {
		$dec = max( $last_dot, $last_com );
		$s   = str_replace( [ '.', ',' ], '', substr( $s, 0, $dec ) ) . '.' . substr( $s, $dec + 1 );
	} elseif ( $last_dot !== false || $last_com !== false ) {
		$sep  = $last_dot !== false ? '.' : ',';
		$tail = substr( $s, strrpos( $s, $sep ) + 1 );
		$s    = ( substr_count( $s, $sep ) > 1 || strlen( $tail ) === 3 ) ? str_replace( $sep, '', $s ) : str_replace( $sep, '.', $s );
	}
	return is_numeric( $s ) ? (float) $s : null;
}

function wow_lead_submit( WP_REST_Request $req ) {
	$p  = (array) $req->get_json_params();
	$ru = ( $p['lang'] ?? '' ) === 'ru';

	// bots: honeypot, filled faster than 3 s, rate limit per IP
	if ( ! empty( $p['website'] ) ) return new WP_REST_Response( [ 'ok' => true ], 200 );
	$started = (int) ( $p['started'] ?? 0 );
	if ( $started && ( round( microtime( true ) * 1000 ) - $started ) < 3000 ) return new WP_REST_Response( [ 'ok' => true ], 200 );
	$ip  = $_SERVER['REMOTE_ADDR'] ?? '';
	$key = 'g5_lead_' . md5( $ip );
	$hits = (int) get_transient( $key );
	if ( $hits >= 5 ) return new WP_Error( 'rate', 'Too many requests', [ 'status' => 429 ] );
	set_transient( $key, $hits + 1, HOUR_IN_SECONDS );

	$f = [
		'event_type' => sanitize_text_field( $p['event_type'] ?? '' ),
		'event_date' => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $p['event_date'] ?? '' ) ? $p['event_date'] : '',
		'place'      => sanitize_text_field( $p['place'] ?? '' ),
		'guests'     => absint( $p['guests'] ?? 0 ) ?: '',
		'budget_raw' => sanitize_text_field( $p['budget'] ?? '' ),
		'currency'   => in_array( $p['currency'] ?? '', [ 'EUR', 'USD', 'GBP', 'CHF' ], true ) ? $p['currency'] : 'EUR',
		'name'       => sanitize_text_field( $p['name'] ?? '' ),
		'email'      => sanitize_email( $p['email'] ?? '' ),
		'phone'      => sanitize_text_field( $p['phone'] ?? '' ),
		'message'    => sanitize_textarea_field( $p['message'] ?? '' ),
		'page'       => esc_url_raw( $p['page'] ?? '' ),
		'lang'       => $ru ? 'ru' : 'en',
	];
	if ( ! $f['event_type'] || ! $f['place'] || ! $f['name'] || ! is_email( $f['email'] ) || empty( $p['consent'] ) ) {
		return new WP_Error( 'invalid', 'Missing required fields', [ 'status' => 400 ] );
	}
	$amount = wow_parse_amount( $f['budget_raw'] );
	$attr   = array_map( 'sanitize_text_field', array_slice( (array) ( $p['attribution'] ?? [] ), 0, 12, true ) );

	$lines = [
		'Event type'   => $f['event_type'],
		'Date'         => $f['event_date'],
		'City/country' => $f['place'],
		'Guests'       => $f['guests'],
		'Budget'       => $f['budget_raw'] !== '' ? $f['budget_raw'] . ' ' . $f['currency'] . ( $amount !== null ? ' (parsed: ' . number_format( $amount, 2, '.', ' ' ) . ' ' . $f['currency'] . ')' : '' ) : '',
		'Name'         => $f['name'],
		'Email'        => $f['email'],
		'Phone'        => $f['phone'],
		'Message'      => $f['message'],
		'Language'     => $f['lang'],
		'Page'         => $f['page'],
	];
	foreach ( $attr as $k => $v ) $lines[ 'Source: ' . $k ] = $v;
	$body = 'Reply to the client: ' . $f['email'] . ( $f['phone'] ? ' / ' . $f['phone'] : '' ) . "\n\n";
	foreach ( $lines as $k => $v ) if ( $v !== '' && $v !== null ) $body .= $k . ': ' . $v . "\n";

	$subject = sprintf( 'Golden5Event request: %s — %s%s', $f['event_type'], $f['place'], $f['event_date'] ? ' — ' . $f['event_date'] : '' );

	// keep a copy in the admin (Leads), whatever happens to the mail
	$lead_id = wp_insert_post( [ 'post_type' => 'g5_lead', 'post_status' => 'private', 'post_title' => $subject . ' — ' . $f['name'], 'post_content' => $body ] );
	if ( $lead_id && ! is_wp_error( $lead_id ) ) {
		foreach ( $f as $k => $v ) update_post_meta( $lead_id, $k, $v );
		update_post_meta( $lead_id, 'budget_amount', $amount );
		update_post_meta( $lead_id, 'attribution', $attr );
	}

	$sent = wow_lead_mail( WOW_LEAD_TO, $subject, $body, $f['email'], $f['name'] );
	if ( $lead_id && ! is_wp_error( $lead_id ) ) update_post_meta( $lead_id, 'mail_sent', $sent ? 'yes' : 'no' );
	return new WP_REST_Response( [ 'ok' => true ], 200 );
}

function wow_lead_mail( $to, $subject, $body, $reply_to, $reply_name ) {
	require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
	require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php';
	require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';
	try {
		$m = new PHPMailer\PHPMailer\PHPMailer( true );
		$m->isSMTP();
		$m->Host       = 'aspmx.l.google.com'; // golden5event.com MX (Google Workspace)
		$m->Port       = 25;
		$m->SMTPAuth   = false;
		$m->SMTPAutoTLS = true;
		$m->Timeout    = 20;
		$m->CharSet    = 'UTF-8';
		$m->setFrom( 'noreply@golden5event.com', 'Golden5Event website' );
		$m->addAddress( $to );
		// no Reply-To: Gmail flags mail "from golden5event.com" whose replies go
		// elsewhere; the visitor's address is the first line of the body instead
		$m->Subject = $subject;
		$m->Body    = $body;
		return $m->send();
	} catch ( Exception $e ) {
		return wp_mail( $to, $subject, $body );
	}
}
