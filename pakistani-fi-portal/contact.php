<?php
/** Contact form, and the mailbox the site sends its email through. */
defined( 'ABSPATH' ) || exit;

/* Every message is saved here first, so none is lost if email fails. */
add_action( 'init', function () {
	register_post_type( 'pf_message', array(
		'labels'       => array( 'name' => 'Messages', 'singular_name' => 'Message', 'edit_item' => 'Message', 'not_found' => 'No messages yet.' ),
		'public'       => false,
		'show_ui'      => true,
		'menu_icon'    => 'dashicons-email',
		'supports'     => array( 'title', 'editor' ),
		'capabilities' => array_fill_keys( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts' ), 'manage_options' ) + array( 'create_posts' => 'do_not_allow' ),
	) );
} );
add_filter( 'manage_pf_message_posts_columns', static fn() => array( 'cb' => '<input type="checkbox">', 'title' => 'Subject', 'pf_from' => 'From', 'pf_mail' => 'Emailed to you', 'date' => 'Date' ) );
add_action( 'manage_pf_message_posts_custom_column', function ( string $col, int $id ) {
	if ( 'pf_from' === $col ) {
		printf( '%s<br><a href="mailto:%2$s">%2$s</a>', esc_html( pf_meta( 'name', $id ) ), esc_attr( pf_meta( 'email', $id ) ) );
	} elseif ( 'pf_mail' === $col ) {
		echo pf_meta( 'mailed', $id ) ? 'Yes' : '<strong>No</strong>, read it here';
	}
}, 10, 2 );

function pf_topics(): array {
	return array(
		'general'  => 'General question',
		'business' => 'Business listing or profile',
		'partner'  => 'Partnership or event',
		'tech'     => 'Something is not working',
		'privacy'  => 'My personal data',
	);
}

add_shortcode( 'pf_contact', function () {
	$code = pf_code_form();
	if ( $code ) {
		return $code;
	}
	$user = wp_get_current_user();
	ob_start();
	echo pf_notice(); // phpcs:ignore -- escaped inside.
	?>
	<form class="pf-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="pf_contact">
		<?php wp_nonce_field( 'pf_contact', 'pf_nonce' ); ?>
		<p><label for="pf_name">Your name</label><input id="pf_name" name="pf_name" maxlength="100" autocomplete="name" required value="<?php echo esc_attr( $user->display_name ); ?>"></p>
		<p><label for="pf_email">Your email<?php echo is_user_logged_in() ? '' : ' <small>we send a code to it, to check that it is yours</small>'; ?></label><input id="pf_email" name="pf_email" type="email" maxlength="200" autocomplete="email" required value="<?php echo esc_attr( $user->user_email ); ?>"></p>
		<p><label for="pf_topic">What is it about?</label><select id="pf_topic" name="pf_topic">
		<?php
		foreach ( pf_topics() as $key => $label ) {
			printf( '<option value="%s">%s</option>', esc_attr( $key ), esc_html( $label ) );
		}
		?>
		</select></p>
		<p><label for="pf_text">Message</label><textarea id="pf_text" name="pf_text" rows="7" maxlength="5000" required></textarea></p>
		<p class="pf-hp" aria-hidden="true"><label>Leave empty <input name="pf_more" tabindex="-1" autocomplete="off"></label></p>
		<?php if ( get_privacy_policy_url() ) : ?><p class="small">We use your details only to answer you. See the <a href="<?php echo esc_url( get_privacy_policy_url() ); ?>">privacy notice</a>.</p><?php endif; ?>
		<p><button>Send message</button></p>
	</form>
	<?php
	return ob_get_clean();
} );

function pf_handle_contact(): void {
	if ( ! pf_form_ok( 'pf_contact' ) ) {
		pf_back( 'expired' );
	}
	if ( ! empty( $_POST['pf_more'] ) ) {
		pf_back( 'contact' );
	}
	$get   = static fn( string $k ) => isset( $_POST[ $k ] ) && is_string( $_POST[ $k ] ) ? wp_unslash( $_POST[ $k ] ) : '';
	$name  = mb_substr( trim( preg_replace( '/[<>",;:\s]+/u', ' ', sanitize_text_field( $get( 'pf_name' ) ) ) ), 0, 100 );
	$email = sanitize_email( $get( 'pf_email' ) );
	$text  = mb_substr( sanitize_textarea_field( $get( 'pf_text' ) ), 0, 5000 );
	$topic = pf_topics()[ sanitize_key( $get( 'pf_topic' ) ) ] ?? 'General question';
	if ( '' === $name || ! is_email( $email ) || '' === $text ) {
		pf_back( 'missing' );
	}
	pf_prove_email( $email, 'contact' );
	if ( pf_too_many( 'contact', 5 ) ) {
		pf_back( 'slow' );
	}
	$id = wp_insert_post( wp_slash( array(
		'post_type'    => 'pf_message',
		'post_status'  => 'private',
		'post_title'   => "$topic, from $name",
		'post_content' => $text,
	) ) );
	$sent = wp_mail(
		pf_inbox(),
		"Pakistani.fi contact: $topic",
		"From: $name\nEmail: $email\nAbout: $topic\n\n$text\n\nReply to this email to answer them.",
		array( "Reply-To: $name <$email>" )
	);
	if ( $id ) {
		update_post_meta( $id, '_pf_name', wp_slash( $name ) );
		update_post_meta( $id, '_pf_email', wp_slash( $email ) );
		update_post_meta( $id, '_pf_mailed', $sent ? 1 : 0 );
	}
	pf_back( $id || $sent ? 'contact' : 'failed' );
}
add_action( 'admin_post_pf_contact', 'pf_handle_contact' );
add_action( 'admin_post_nopriv_pf_contact', 'pf_handle_contact' );

/* ---- Outgoing mailbox ---- */

function pf_mail_options(): array {
	return wp_parse_args( (array) get_option( 'pf_mail', array() ), array( 'host' => 'smtp.ionos.com', 'port' => 465, 'user' => 'editor@pakistani.fi', 'pass' => '', 'to' => 'editor@pakistani.fi' ) );
}

/** Where the site's own notices and contact messages go. */
function pf_inbox(): string {
	return pf_mail_options()['to'] ?: get_option( 'admin_email' );
}

function pf_mail_key(): string {
	return sodium_crypto_generichash( wp_salt( 'secure_auth' ) . 'pf_mail', '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES );
}

/** The password is stored encrypted with this site's own keys. wp-config.php can hold it instead, as PF_SMTP_PASSWORD. */
function pf_mail_password(): string {
	if ( defined( 'PF_SMTP_PASSWORD' ) ) {
		return (string) PF_SMTP_PASSWORD;
	}
	$raw = base64_decode( pf_mail_options()['pass'], true );
	if ( ! $raw || strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
		return '';
	}
	$n     = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
	$plain = sodium_crypto_secretbox_open( substr( $raw, $n ), substr( $raw, 0, $n ), pf_mail_key() );
	return false === $plain ? '' : $plain;
}

function pf_mail_ready(): bool {
	$o = pf_mail_options();
	return $o['host'] && $o['user'] && '' !== pf_mail_password();
}

add_action( 'phpmailer_init', function ( $m ) {
	if ( ! pf_mail_ready() ) {
		return;
	}
	$o = pf_mail_options();
	$m->isSMTP();
	$m->Host       = $o['host'];
	$m->Port       = (int) $o['port'];
	$m->SMTPAuth   = true;
	$m->SMTPSecure = 465 === (int) $o['port'] ? 'ssl' : 'tls';
	$m->Username   = $o['user'];
	$m->Password   = pf_mail_password();
	$m->Timeout    = 15;
} );
// Mail servers refuse a sender other than the mailbox that logged in.
add_filter( 'wp_mail_from', static fn( $from ) => pf_mail_ready() && is_email( pf_mail_options()['user'] ) ? pf_mail_options()['user'] : $from, 99 );
add_filter( 'wp_mail_from_name', static fn( $name ) => 'WordPress' === $name ? get_option( 'blogname' ) : $name );

add_action( 'admin_menu', function () {
	add_submenu_page( 'pakistani-fi', 'Email settings', 'Email settings', 'manage_options', 'pakistani-fi-mail', 'pf_mail_page' );
}, 20 );

function pf_mail_page(): void {
	$o     = pf_mail_options();
	$fixed = defined( 'PF_SMTP_PASSWORD' );
	$has   = '' !== pf_mail_password();
	echo '<div class="wrap"><h1>Email settings</h1><p>The site sends contact messages, sign-up confirmations and notices through this mailbox. Use its outgoing (SMTP) details, not IMAP. The username is normally the full email address.</p>';
	$note = get_transient( 'pf_mail_note_' . get_current_user_id() );
	if ( $note ) {
		delete_transient( 'pf_mail_note_' . get_current_user_id() );
		printf( '<div class="notice notice-%s"><p>%s</p></div>', $note[0] ? 'success' : 'error', esc_html( $note[1] ) );
	}
	printf( '<form method="post" action="%s" autocomplete="off"><input type="hidden" name="action" value="pf_mail">', esc_url( admin_url( 'admin-post.php' ) ) );
	wp_nonce_field( 'pf_mail' );
	echo '<table class="form-table">';
	printf( '<tr><th><label for="host">Outgoing server</label></th><td><input id="host" name="host" class="regular-text" value="%s" required></td></tr>', esc_attr( $o['host'] ) );
	printf( '<tr><th><label for="port">Port</label></th><td><select id="port" name="port"><option value="465"%s>465 (SSL/TLS)</option><option value="587"%s>587 (STARTTLS)</option></select></td></tr>', selected( (int) $o['port'], 465, false ), selected( (int) $o['port'], 587, false ) );
	printf( '<tr><th><label for="user">Mailbox (username)</label></th><td><input id="user" name="user" type="email" class="regular-text" value="%s" required></td></tr>', esc_attr( $o['user'] ) );
	echo '<tr><th><label for="pass">Password</label></th><td>';
	if ( $fixed ) {
		echo 'Set in wp-config.php.';
	} else {
		printf( '<input id="pass" name="pass" type="password" class="regular-text" autocomplete="new-password" placeholder="%s"%s><p class="description">Stored encrypted and never shown again.</p>', $has ? 'Saved. Leave empty to keep it' : '', $has ? '' : ' required' );
	}
	printf( '</td></tr><tr><th><label for="to">Send messages and notices to</label></th><td><input id="to" name="to" type="email" class="regular-text" value="%s" placeholder="%s"><p class="description">Contact messages, reports and new submissions go here. Leave empty to use the site admin address.</p></td></tr></table>', esc_attr( $o['to'] ), esc_attr( get_option( 'admin_email' ) ) );
	echo '<p><button class="button button-primary" name="do" value="test">Save and send a test email</button> <button class="button" name="do" value="save">Save only</button></p></form></div>';
}

add_action( 'admin_post_pf_mail', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'pf_mail' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$old  = pf_mail_options();
	$pass = isset( $_POST['pass'] ) && is_string( $_POST['pass'] ) ? wp_unslash( $_POST['pass'] ) : '';
	$new  = array(
		'host' => sanitize_text_field( wp_unslash( (string) ( $_POST['host'] ?? '' ) ) ),
		'port' => 587 === absint( $_POST['port'] ?? 465 ) ? 587 : 465,
		'user' => sanitize_email( wp_unslash( (string) ( $_POST['user'] ?? '' ) ) ),
		'to'   => sanitize_email( wp_unslash( (string) ( $_POST['to'] ?? '' ) ) ),
		'pass' => $old['pass'],
	);
	if ( '' !== $pass ) {
		$nonce       = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$new['pass'] = base64_encode( $nonce . sodium_crypto_secretbox( $pass, $nonce, pf_mail_key() ) );
	}
	update_option( 'pf_mail', $new, false );
	$note = array( true, 'Saved.' );
	if ( 'test' === ( $_POST['do'] ?? '' ) ) {
		$error = '';
		add_action( 'wp_mail_failed', function ( WP_Error $e ) use ( &$error ) {
			$error = $e->get_error_message();
		} );
		$to   = pf_inbox();
		$note = wp_mail( $to, 'Test from Pakistani.fi', 'Email from the site works. Contact messages will arrive at this address.' )
			? array( true, "Saved. A test email was sent to $to. Check that it arrived, and look in spam too." )
			: array( false, 'Saved, but the test email could not be sent. ' . $error );
	}
	set_transient( 'pf_mail_note_' . get_current_user_id(), $note, 60 );
	wp_safe_redirect( admin_url( 'admin.php?page=pakistani-fi-mail' ) );
	exit;
} );
