<?php
/** A public form that asks for an email address is completed only after the sender types the code sent to that address. */
defined( 'ABSPATH' ) || exit;

const PF_CODE_MINUTES = 30;
const PF_CODE_TRIES   = 5;
const PF_CODE_SENDS   = 3;

/** The address proven by a code in this request, while the waiting form is being completed. */
function pf_proven( ?string $set = null ): string {
	static $email = '';
	if ( null !== $set ) {
		$email = $set;
	}
	return $email;
}

/** Form checks that were made before the code was sent, and can run out while someone looks for the email. */
function pf_form_ok( string $action ): bool {
	return pf_proven() || wp_verify_nonce( sanitize_key( $_POST['pf_nonce'] ?? '' ), $action );
}

/** Members confirmed their own address when they joined, so most forms do not ask them again. */
function pf_own_email( string $email ): bool {
	return is_user_logged_in() && 0 === strcasecmp( $email, wp_get_current_user()->user_email );
}

/** Call when a form is complete and correct. Returns only if the address is proven. Otherwise the form waits and the visitor is asked for the code. */
function pf_prove_email( string $email, string $form, bool $always = false ): void {
	if ( ( pf_proven() && 0 === strcasecmp( $email, pf_proven() ) ) || ( ! $always && pf_own_email( $email ) ) ) {
		return;
	}
	pf_ask_code( $email, array(
		'form' => $form,
		'post' => base64_encode( (string) wp_json_encode( array_filter( $_POST, 'is_string' ) ) ),
	) );
}

/** Emails a code and shows the form for typing it. What waits for the code is in $what. */
function pf_ask_code( string $email, array $what ): void {
	$token = bin2hex( random_bytes( 16 ) );
	$wait  = $what + array(
		'email' => $email,
		'user'  => get_current_user_id(),
		'tries' => 0,
		'sends' => 0,
		'until' => time() + PF_CODE_MINUTES * MINUTE_IN_SECONDS,
	);
	$result = pf_send_code( $token, $wait );
	if ( '' === $result[1] ) {
		pf_wait_drop( $token, $wait ); // No code went out, so nothing can complete it.
	}
	pf_back( ...$result );
}

/* A form with pictures cannot be kept as text. Its post is saved as a draft, which the code turns into a submission. */

function pf_is_unproven( int $id ): bool {
	return $id && 'draft' === get_post_status( $id ) && pf_meta( 'unproven', $id );
}

/** Ends the wait, and removes the draft and its pictures if there is one. */
function pf_wait_drop( string $token, array $wait ): void {
	delete_transient( 'pf_wait_' . $token );
	if ( pf_is_unproven( (int) ( $wait['id'] ?? 0 ) ) ) {
		wp_delete_post( (int) $wait['id'], true );
	}
}

function pf_finish_post( array $wait ): void {
	$id = (int) $wait['id'];
	if ( ! pf_is_unproven( $id ) ) {
		pf_back( 'codeover' );
	}
	delete_post_meta( $id, '_pf_unproven' );
	update_post_meta( $id, '_pf_email_ok', current_time( 'Y-m-d H:i' ) );
	wp_update_post( array( 'ID' => $id, 'post_status' => 'pending' ) );
	pf_tell_moderators( $id, (int) $wait['lost'] );
	pf_back( $wait['lost'] ? 'partial' : 'sent' );
}

add_filter( 'display_post_states', static fn( $states, $post ) => pf_is_unproven( $post->ID ) ? array( 'pf_unproven' => 'Waiting for the sender\'s email code' ) : $states, 10, 2 );

add_action( 'pf_tidy', function () {
	foreach ( get_posts( array( 'post_type' => pf_sent_types(), 'post_status' => 'draft', 'meta_key' => '_pf_unproven', 'date_query' => array( array( 'column' => 'post_modified', 'before' => '1 hour ago' ) ), 'numberposts' => 200, 'fields' => 'ids' ) ) as $id ) {
		wp_delete_post( $id, true );
	}
	// A sender's email is only needed for checking, so it goes when contact messages go.
	foreach ( get_posts( array( 'post_type' => pf_sent_types(), 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'trash' ), 'meta_key' => '_pf_own_email', 'date_query' => array( array( 'before' => pf_privacy_options()['months'] . ' months ago' ) ), 'numberposts' => 500, 'fields' => 'ids' ) ) as $id ) {
		delete_post_meta( $id, '_pf_own_email' );
	}
} );

/** @return array{0:string,1:string} the message to show, and the waiting form's key */
function pf_send_code( string $token, array $wait ): array {
	// Limits by sender and by address, so that the form cannot be used to flood anyone's mailbox.
	if ( pf_too_many( 'code', 10 ) || pf_too_many( 'code_to', 5, strtolower( $wait['email'] ) ) ) {
		return array( 'codeslow', $wait['sends'] ? $token : '' );
	}
	$code          = str_pad( (string) random_int( 0, 999999 ), 6, '0', STR_PAD_LEFT );
	$wait['code']  = wp_hash( $token . $code );
	$wait['sends'] = $wait['sends'] + 1;
	if ( ! pf_wait_save( $token, $wait ) ) {
		return array( 'failed', '' );
	}
	$sent = wp_mail(
		$wait['email'],
		"$code is your Pakistani.fi code",
		"Your code is $code\n\nType it on the Pakistani.fi page you were on, to finish sending your form. It works for " . PF_CODE_MINUTES . " minutes from when you sent the form.\n\nIf you did not fill in a form on Pakistani.fi, ignore this email. Do not give the code to anyone."
	);
	if ( $sent ) {
		return array( 'code', $token );
	}
	if ( 1 === $wait['sends'] ) {
		delete_transient( 'pf_wait_' . $token );
		return array( 'nomail', '' );
	}
	return array( 'nomail', $token );
}

function pf_wait_save( string $token, array $wait ): bool {
	return set_transient( 'pf_wait_' . $token, $wait, max( 1, $wait['until'] - time() ) );
}

/** The form that waits for its code in this browser's address bar, if there is one. */
function pf_wait( string $token ): array {
	$wait = preg_match( '/^[0-9a-f]{32}$/', $token ) ? get_transient( 'pf_wait_' . $token ) : false;
	return is_array( $wait ) && $wait['until'] > time() && get_current_user_id() === $wait['user'] ? $wait : array();
}
function pf_wait_token(): string {
	return isset( $_GET['pf_t'] ) && is_string( $_GET['pf_t'] ) ? $_GET['pf_t'] : ''; // phpcs:ignore -- pf_wait() checks its form.
}

/** Shown in place of the form while it waits. Empty when nothing waits. */
function pf_code_form(): string {
	$token = pf_wait_token();
	$wait  = pf_wait( $token );
	if ( ! $wait ) {
		return '';
	}
	$error = in_array( $_GET['pf'] ?? '', array( 'wrong', 'codeslow', 'nomail' ), true ) ? pf_notice() : '';
	ob_start();
	?>
	<form class="pf-form pf-code" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<h2>Check your email</h2>
		<?php echo $error; // phpcs:ignore -- escaped inside. ?>
		<p role="status">We sent a 6-digit code to <strong><?php echo esc_html( $wait['email'] ); ?></strong>. Type it here to finish. <strong>Nothing has been sent in yet.</strong></p>
		<input type="hidden" name="action" value="pf_code">
		<input type="hidden" name="pf_t" value="<?php echo esc_attr( $token ); ?>">
		<?php wp_referer_field(); ?>
		<p><label for="pf_code">6-digit code</label><input id="pf_code" name="pf_code" inputmode="numeric" autocomplete="one-time-code" maxlength="12" required></p>
		<p><button>Confirm and send</button></p>
		<p class="small">The code can take a few minutes. Look in spam too. It works until <?php echo esc_html( wp_date( 'H:i', $wait['until'] ) ); ?>.</p>
		<p><?php if ( $wait['sends'] < PF_CODE_SENDS ) : ?><button class="as-link" name="pf_again" value="1" formnovalidate>Send a new code</button><?php endif; ?>
		<button class="as-link" name="pf_stop" value="1" formnovalidate>Cancel and start again</button></p>
	</form>
	<?php
	return ob_get_clean();
}

// The page with the waiting form is for one person, so no cache may keep it.
add_action( 'template_redirect', function () {
	if ( pf_wait_token() ) {
		nocache_headers();
		header( 'Referrer-Policy: same-origin' );
	}
}, 1 );

function pf_handle_code(): void {
	$token = isset( $_POST['pf_t'] ) && is_string( $_POST['pf_t'] ) ? $_POST['pf_t'] : ''; // phpcs:ignore -- pf_wait() checks its form.
	$wait  = pf_wait( $token );
	if ( ! $wait ) {
		pf_back( 'codeover' );
	}
	if ( ! empty( $_POST['pf_stop'] ) ) {
		pf_wait_drop( $token, $wait );
		pf_back( 'stopped' );
	}
	if ( ! empty( $_POST['pf_again'] ) ) {
		$wait['sends'] < PF_CODE_SENDS ? pf_back( ...pf_send_code( $token, $wait ) ) : pf_back( 'codeslow', $token );
	}
	$code = preg_replace( '/\D/', '', (string) ( $_POST['pf_code'] ?? '' ) );
	if ( ! hash_equals( $wait['code'], wp_hash( $token . $code ) ) ) {
		$wait['tries']++;
		if ( $wait['tries'] >= PF_CODE_TRIES ) {
			pf_wait_drop( $token, $wait );
			pf_back( 'codeover' );
		}
		pf_wait_save( $token, $wait );
		pf_back( 'wrong', $token );
	}
	// Only the request that removes the waiting form may complete it, so pressing twice sends it once.
	if ( ! delete_transient( 'pf_wait_' . $token ) ) {
		pf_back( 'codeover' );
	}
	if ( isset( $wait['id'] ) ) {
		pf_finish_post( $wait );
	}
	$_POST = (array) json_decode( (string) base64_decode( $wait['post'] ), true );
	pf_proven( $wait['email'] );
	array( 'submit' => 'pf_handle_submit', 'contact' => 'pf_handle_contact', 'report' => 'pf_handle_report', 'newsletter' => 'pf_handle_newsletter' )[ $wait['form'] ]();
}
add_action( 'admin_post_pf_code', 'pf_handle_code' );
add_action( 'admin_post_nopriv_pf_code', 'pf_handle_code' );

/* ---- Official addresses, the only ones that can announce a consular visit ---- */

/** Whole domains, or single addresses. */
function pf_official(): array {
	return (array) get_option( 'pf_official', array( 'pakistanembassy.se', 'honoraryconsulatepakistan.fi' ) );
}

function pf_is_official( string $email ): bool {
	$email = strtolower( $email );
	$at    = strrpos( $email, '@' );
	return $at && ( in_array( $email, pf_official(), true ) || in_array( substr( $email, $at + 1 ), pf_official(), true ) );
}

/** The accepted endings in words, for the form. Single addresses belong to one person, so they are not shown. */
function pf_official_words(): string {
	$ends = array_map( static fn( $d ) => '@' . $d, array_filter( pf_official(), static fn( $d ) => ! str_contains( $d, '@' ) ) );
	$last = array_pop( $ends );
	return $last ? ( $ends ? implode( ', ', $ends ) . ' or ' . $last : $last ) : '';
}

/** Lets the browser refuse other addresses before anything is sent, so that nobody has to type the form again. */
function pf_official_pattern(): string {
	$list = pf_official();
	if ( ! $list || array_filter( $list, static fn( $d ) => str_contains( $d, '@' ) ) ) {
		return '';
	}
	$any = static fn( string $d ) => preg_replace_callback( '/[a-z]|\./', static fn( $m ) => '.' === $m[0] ? '\.' : '[' . $m[0] . strtoupper( $m[0] ) . ']', $d );
	return '[^@]+@(' . implode( '|', array_map( $any, $list ) ) . ')';
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=pf_visit', 'Who can announce visits', 'Who can announce', 'manage_options', 'pf-official', 'pf_official_page' );
} );
function pf_official_page(): void {
	echo '<div class="wrap"><h1>Who can announce visits</h1>' . ( isset( $_GET['done'] ) ? '<div class="notice notice-success"><p>Saved.</p></div>' : '' );
	printf( '<p>The visit form accepts only these email addresses, and sends a code to the address to check it.</p><form method="post" action="%s"><input type="hidden" name="action" value="pf_official">', esc_url( admin_url( 'admin-post.php' ) ) );
	wp_nonce_field( 'pf_official' );
	printf( '<p><label for="pf_official"><strong>One on each line</strong></label><br><textarea id="pf_official" name="pf_official" rows="6" class="large-text code">%s</textarea></p><p class="description">Write the part after the @ to accept everyone there, such as pakistanembassy.se. Write a full address to accept one person. Never add a public service such as gmail.com.</p><p><button class="button button-primary">Save</button></p></form></div>', esc_textarea( implode( "\n", pf_official() ) ) );
}
add_action( 'admin_post_pf_official', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'pf_official' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$list = preg_split( '/[\s,;]+/', strtolower( sanitize_textarea_field( wp_unslash( (string) ( $_POST['pf_official'] ?? '' ) ) ) ) );
	$list = array_map( static fn( $l ) => ltrim( $l, '@' ), $list );
	$list = array_filter( $list, static fn( $l ) => is_email( str_contains( $l, '@' ) ? $l : "name@$l" ) );
	update_option( 'pf_official', array_values( array_unique( $list ) ) );
	wp_safe_redirect( admin_url( 'edit.php?post_type=pf_visit&page=pf-official&done=1' ) );
	exit;
} );

/* ---- The privacy notice ---- */

const PF_CODE_BASIS  = 'Moderators see the email that was confirmed for a post, and we delete it after [pf_months] months. Basis: our legitimate interest in stopping false messages.';
const PF_CODE_NOTICE = '<li><strong>Email codes:</strong> when a form asks for your email, we send a code to it to check that it is yours. The form waits on our site until you type the code. If you do not, it is deleted within about a day. ' . PF_CODE_BASIS . '</li>' . "\n";
add_action( 'init', function () {
	if ( ! get_option( 'pf_built' ) || ! pf_once( 'pf_code_notice_added' ) ) {
		return;
	}
	$notice = get_post( (int) get_option( 'wp_page_for_privacy_policy' ) );
	if ( $notice && ! str_contains( $notice->post_content, 'Email codes:' ) && str_contains( $notice->post_content, PF_NOTICE_REPORTS ) ) {
		wp_update_post( wp_slash( array( 'ID' => $notice->ID, 'post_content' => str_replace( PF_NOTICE_REPORTS, PF_CODE_NOTICE . PF_NOTICE_REPORTS, $notice->post_content ) ) ) );
	}
}, 56 );
// Notices that got the line in version 1.8.6 do not mention the email kept with a post yet.
add_action( 'init', function () {
	if ( ! get_option( 'pf_built' ) || ! pf_once( 'pf_code_notice_2' ) ) {
		return;
	}
	$notice = get_post( (int) get_option( 'wp_page_for_privacy_policy' ) );
	$old    = 'deleted within about a day. Basis: our legitimate interest in stopping false messages.';
	if ( $notice && str_contains( $notice->post_content, $old ) ) {
		wp_update_post( wp_slash( array( 'ID' => $notice->ID, 'post_content' => str_replace( $old, 'deleted within about a day. ' . PF_CODE_BASIS, $notice->post_content ) ) ) );
	}
}, 57 );
// WordPress clears old transients once a day as well. This also covers sites where that job is off.
add_action( 'pf_tidy', static fn() => delete_expired_transients( true ) );
