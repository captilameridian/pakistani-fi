<?php
/** Member submissions and reports. Everything waits for a moderator. */
defined( 'ABSPATH' ) || exit;

function pf_form_types(): array {
	return array(
		'event'   => array( 'pf_event', 'Event name', 'What will happen, and who is it for?', 'Send event' ),
		'highlight' => array( 'pf_highlight', 'Name of the event', 'How did it go? Tell the highlights', 'Send highlights' ),
		'funeral' => array( 'pf_funeral', 'Name of the person who passed away', 'Message from the family', 'Send announcement' ),
		'visit'   => array( 'pf_visit', 'What the visit is for, such as passport and NICOP services', 'Services offered, and who can come', 'Send visit' ),
		'listing' => array( 'pf_listing', 'Business name', 'What do you offer?', 'Send listing' ),
		'profile' => array( 'pf_profile', 'Your name', 'Your story: how you started, what you do, and what helped you in Finland', 'Send profile' ),
		'story'   => array( 'post', 'Title', 'Your story', 'Send story' ),
	);
}

/** Forms that visitors can send without an account. They ask for an email address, and take no pictures. */
function pf_open_form( string $type ): bool {
	return in_array( $type, array( 'funeral', 'visit' ), true );
}

/** The words the sender of each kind agrees to. */
function pf_declaration_for( string $type ): string {
	return array( 'funeral' => pf_funeral_declaration(), 'visit' => pf_visit_declaration() )[ $type ] ?? pf_declaration();
}

function pf_term_select( string $tax, string $name, string $label ): string {
	$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) );
	if ( is_wp_error( $terms ) || ! $terms ) {
		return '';
	}
	$html = sprintf( '<p><label for="%1$s">%2$s</label><select id="%1$s" name="%1$s" required><option value="">Choose</option>', esc_attr( $name ), esc_html( $label ) );
	foreach ( $terms as $t ) {
		$html .= sprintf( '<option value="%d">%s</option>', $t->term_id, esc_html( $t->name ) );
	}
	return $html . '</select></p>';
}

function pf_notice(): string {
	$messages = array(
		'sent'    => 'Thank you. A moderator will check it before it appears on the site.',
		'report'  => 'Thank you. A moderator will look at your report.',
		'contact' => 'Thank you. Your message has been received, and we will answer by email.',
		'failed'  => 'Your message could not be saved. Please try again later.',
		'missing' => 'Please fill in all the required fields and try again.',
		'partial' => 'Thank you, a moderator will check it. Some of the pictures could not be read, so please send those to us through the contact page.',
		'past'    => 'This event has already started. Please share its highlights instead.',
		'over'    => 'This visit is already over, or it ends before it starts. Please check the dates.',
		'future'  => 'The date of the event is still ahead. Please use the form for upcoming events.',
		'images'  => 'One of the pictures could not be used, or there were too many. Use JPG, PNG or WebP under 12 MB each. Nothing was sent.',
		'rights'  => 'Please give your full name and confirm that everyone in the post has agreed. Nothing was sent.',
		'video'   => 'Videos must be YouTube links, at most five. Nothing was sent.',
		'toobig'  => 'The pictures were too large to send together. Please choose fewer.',
		'slow'    => 'You have sent several in the last hour. Please try again later.',
		'wrong'    => 'That code is not right. Please check it and try again.',
		'codeover' => 'That code can no longer be used, and nothing was sent. Please fill in the form again to get a new one.',
		'codeslow' => 'Too many codes have been asked for. Please wait an hour before asking for another.',
		'nomail'   => 'The code could not be emailed. Please check the address and try again, or write to ' . pf_privacy_options()['email'] . '.',
		'office'   => 'Visits can only be announced from an official address' . ( pf_official_words() ? ' that ends in ' . pf_official_words() : '' ) . '. Nothing was sent.',
		'joined'   => 'Thank you. You are subscribed, and a confirmation is on its way to your email.',
		'topics'   => 'Please tick at least one topic.',
		'choices'  => 'Your choices are saved.',
		'left'     => 'You are unsubscribed, and your address is deleted from our list.',
		'stopped'  => 'Cancelled. Nothing was sent.',
		'expired' => 'The form had expired. Please try again.',
	);
	$key = isset( $_GET['pf'] ) ? sanitize_key( $_GET['pf'] ) : '';
	return isset( $messages[ $key ] )
		? sprintf( '<p class="pf-notice%s" role="status">%s</p>', in_array( $key, array( 'sent', 'partial', 'report', 'contact', 'stopped', 'joined', 'choices', 'left' ), true ) ? '' : ' is-error', esc_html( $messages[ $key ] ) )
		: '';
}

add_shortcode( 'pf_form', function ( $atts ) {
	$type  = $atts['type'] ?? '';
	$types = pf_form_types();
	if ( ! isset( $types[ $type ] ) ) {
		return '';
	}
	$funeral = 'funeral' === $type;
	$open    = pf_open_form( $type );
	if ( ! is_user_logged_in() && ! $open ) {
		return sprintf( '<p class="pf-notice">Members can send this in. <a href="%s">Log in</a>%s.</p>', esc_url( wp_login_url( get_permalink() ) ), get_option( 'users_can_register' ) ? sprintf( ' or <a href="%s">join for free</a>', esc_url( wp_registration_url() ) ) : '' );
	}
	$code = 'visit' === $type ? '' : pf_code_form();
	if ( $code ) {
		return $code;
	}
	list( $post_type, $title, $text, $button ) = $types[ $type ];
	ob_start();
	echo 'visit' === $type ? '' : pf_notice(); // phpcs:ignore -- escaped inside. The embassy page shows it at the top.
	?>
	<form class="pf-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="pf_submit">
		<input type="hidden" name="pf_type" value="<?php echo esc_attr( $type ); ?>">
		<?php wp_nonce_field( 'pf_submit_' . $type, 'pf_nonce' ); ?>
		<p><label for="pf_title"><?php echo esc_html( $title ); ?></label><input id="pf_title" name="pf_title" maxlength="150" required></p>
		<?php
		foreach ( pf_fields( $post_type ) as $key => $f ) {
			if ( 'textarea' === $f[1] ) {
				printf( '<p><label for="pf_%1$s">%2$s <small>optional</small></label><textarea id="pf_%1$s" name="pf_%1$s" rows="4" maxlength="2000"></textarea></p>', esc_attr( $key ), esc_html( $f[0] ) );
				continue;
			}
			printf(
				'<p><label for="pf_%1$s">%2$s%3$s</label><input id="pf_%1$s" name="pf_%1$s" type="%4$s"%5$s></p>',
				esc_attr( $key ), esc_html( $f[0] ), $f[2] ? '' : ' <small>optional</small>', esc_attr( $f[1] ), $f[2] ? ' required' : ''
			);
		}
		echo pf_term_select( 'pf_city', 'pf_city', 'City' ); // phpcs:ignore -- escaped inside.
		if ( 'listing' === $type ) {
			echo pf_term_select( 'pf_trade', 'pf_trade', 'Type of business' ); // phpcs:ignore
		}
		if ( 'profile' === $type ) {
			echo pf_term_select( 'pf_field', 'pf_field', 'Field of work' ); // phpcs:ignore
		}
		?>
		<p><label for="pf_text"><?php echo esc_html( $text ), $funeral ? ' <small>optional</small>' : ''; ?></label><textarea id="pf_text" name="pf_text" rows="7" maxlength="10000"<?php echo $funeral ? '' : ' required'; ?>></textarea></p>
		<?php
		$gallery = in_array( $post_type, pf_gallery_types(), true );
		$max     = $gallery ? pf_picture_limit() : 1;
		if ( ! $open ) :
		wp_enqueue_script( 'pf-submit', PF_URL . 'submit.js', array(), PF_VERSION, array( 'in_footer' => true ) );
		?>
		<div class="pf-pics">
			<p><label for="pf_images"><?php echo $gallery ? 'Pictures' : 'Picture'; ?> <small>optional<?php echo $gallery ? ', up to ' . (int) $max : ''; ?>. Made smaller automatically.</small></label><input id="pf_images" name="pf_images[]" type="file"<?php echo $gallery ? ' multiple' : ''; ?> accept="image/jpeg,image/png,image/webp" data-max="<?php echo (int) $max; ?>"></p>
			<p><strong>Blur anyone who has not agreed.</strong> After choosing a picture, press “Blur faces” under it and tap each face. If you are not sure that a person agrees, blur them.</p>
			<p id="pf_say" role="status"></p>
			<ul id="pf_chosen"></ul>
		</div>
		<?php endif; ?>
		<?php if ( $gallery ) : ?>
			<p><label for="pf_videos">YouTube links <small>optional, one on each line, up to <?php echo (int) PF_VIDEO_LIMIT; ?>. Video files cannot be uploaded.</small></label><textarea id="pf_videos" name="pf_videos" rows="2" maxlength="1000" placeholder="https://youtu.be/…"></textarea></p>
		<?php endif; ?>
		<?php if ( 'profile' !== $type ) : ?>
			<p><label for="pf_sender">Your full name <small><?php echo 'visit' === $type ? 'seen only by moderators' : 'shown on the post'; ?></small></label><input id="pf_sender" name="pf_sender" maxlength="100" autocomplete="name" required></p>
		<?php endif; ?>
		<?php // Not pf_email, which is the public address on a business listing. ?>
		<p><label for="pf_own_email">Your <?php echo 'visit' !== $type ? 'email <small>not shown. We send a 6-digit code to it, to check that it is yours</small>' : 'work email <small>' . esc_html( pf_official_words() ? 'must end in ' . pf_official_words() : 'an official address' ) . '. Not shown on the page</small>'; ?></label><input id="pf_own_email" name="pf_own_email" type="email" maxlength="200" autocomplete="email" required value="<?php echo esc_attr( 'visit' === $type ? '' : wp_get_current_user()->user_email ); ?>"<?php echo 'visit' === $type && pf_official_pattern() ? sprintf( ' pattern="%s" title="%s"', esc_attr( pf_official_pattern() ), esc_attr( 'Use an address that ends in ' . pf_official_words() ) ) : ''; ?>></p>
		<?php if ( 'profile' === $type ) : ?>
			<p><label class="pf-check"><input type="checkbox" name="pf_consent" value="1" required> This is my own profile, and I agree to it being public. I can ask for it to be changed or removed at any time.</label></p>
		<?php endif; ?>
		<p><label class="pf-check"><input type="checkbox" name="pf_declare" value="1" required> <?php echo esc_html( pf_declaration_for( $type ) ); ?></label></p>
		<p class="pf-hp" aria-hidden="true"><label>Leave empty <input name="pf_more" tabindex="-1" autocomplete="off"></label></p>
		<p><button><?php echo esc_html( $button ); ?></button></p>
	</form>
	<?php
	return ob_get_clean();
} );

function pf_back( string $result, string $token = '' ): void {
	$url = wp_get_referer() ?: home_url( '/' );
	wp_safe_redirect( add_query_arg( array_filter( array( 'pf' => $result, 'pf_t' => $token ) ), remove_query_arg( array( 'pf', 'pf_t' ), $url ) ) );
	exit;
}

/** Allows a few sends an hour from one member or address, or to one person. */
function pf_too_many( string $what, int $limit, string $to = '' ): bool {
	$who   = $to ? wp_hash( $to ) : ( get_current_user_id() ?: wp_hash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$key   = 'pf_rate_' . $what . '_' . $who;
	$count = (int) get_transient( $key );
	if ( $count >= $limit ) {
		return true;
	}
	set_transient( $key, $count + 1, HOUR_IN_SECONDS );
	return false;
}

function pf_handle_submit(): void {
	$type  = isset( $_POST['pf_type'] ) ? sanitize_key( $_POST['pf_type'] ) : '';
	$types = pf_form_types();
	if ( ! isset( $types[ $type ] ) || ! pf_form_ok( 'pf_submit_' . $type ) ) {
		pf_back( 'expired' );
	}
	$funeral = 'funeral' === $type;
	$open    = pf_open_form( $type );
	if ( ! is_user_logged_in() && ! $open ) {
		pf_back( 'expired' );
	}
	if ( ! empty( $_POST['pf_more'] ) ) {
		pf_back( 'sent' );
	}
	$post_type = $types[ $type ][0];
	$title     = sanitize_text_field( wp_unslash( (string) ( $_POST['pf_title'] ?? '' ) ) );
	$text      = sanitize_textarea_field( wp_unslash( (string) ( $_POST['pf_text'] ?? '' ) ) );
	$meta      = array();
	foreach ( pf_fields( $post_type ) as $key => $f ) {
		$meta[ $key ] = pf_clean( (string) ( $_POST[ 'pf_' . $key ] ?? '' ), $f[1] );
		if ( $f[2] && '' === $meta[ $key ] ) {
			pf_back( 'missing' );
		}
	}
	$email = sanitize_email( wp_unslash( (string) ( $_POST['pf_own_email'] ?? '' ) ) );
	if ( ! is_email( $email ) ) {
		pf_back( 'missing' );
	}
	if ( 'visit' === $type && ! pf_is_official( $email ) ) {
		pf_back( 'office' );
	}
	if ( '' === $title || ( '' === $text && ! $funeral ) || ( 'profile' === $type && empty( $_POST['pf_consent'] ) ) ) {
		pf_back( 'missing' );
	}
	if ( 'event' === $type && ( $meta['end'] ?: $meta['start'] ) < current_time( 'Y-m-d H:i' ) ) {
		pf_back( 'past' );
	}
	if ( 'visit' === $type && ( ( $meta['end'] && $meta['end'] < $meta['start'] && ! str_ends_with( $meta['end'], ' 00:00' ) ) || substr( max( $meta['start'], $meta['end'] ), 0, 10 ) < current_time( 'Y-m-d' ) ) ) {
		pf_back( 'over' );
	}
	if ( 'highlight' === $type && $meta['day'] > current_time( 'Y-m-d' ) ) {
		pf_back( 'future' );
	}
	$gallery = in_array( $post_type, pf_gallery_types(), true );
	$files   = $open ? array() : pf_sent_files();
	$sender  = 'profile' === $type ? $title : pf_clean( (string) ( $_POST['pf_sender'] ?? '' ), 'text' );
	if ( count( $files ) > ( $gallery ? pf_picture_limit() : 1 ) || count( array_filter( $files, 'pf_picture_ok' ) ) !== count( $files ) ) {
		pf_back( 'images' );
	}
	if ( empty( $_POST['pf_declare'] ) || mb_strlen( $sender ) < 3 ) {
		pf_back( 'rights' );
	}
	list( $videos, $videos_ok ) = $gallery ? pf_read_videos( sanitize_textarea_field( wp_unslash( (string) ( $_POST['pf_videos'] ?? '' ) ) ) ) : array( array(), true );
	if ( ! $videos_ok ) {
		pf_back( 'video' );
	}
	if ( $open ) {
		// Always, even from a member's own address. The other kinds can have pictures, so they ask for the code further down.
		pf_prove_email( $email, 'submit', true );
	}
	if ( pf_too_many( 'submit', 5 ) ) {
		pf_back( 'slow' );
	}
	$id = wp_insert_post( wp_slash( array(
		'post_type'    => $post_type,
		'post_status'  => $open ? 'pending' : 'draft',
		'post_title'   => mb_substr( $title, 0, 150 ),
		'post_content' => mb_substr( $text, 0, 10000 ),
		'post_author'  => get_current_user_id(),
	) ) );
	if ( ! $id ) {
		pf_back( 'missing' );
	}
	foreach ( array_filter( $meta ) as $key => $value ) {
		update_post_meta( $id, '_pf_' . $key, wp_slash( $value ) );
	}
	update_post_meta( $id, '_pf_sender', wp_slash( $sender ) );
	update_post_meta( $id, '_pf_declared', current_time( 'Y-m-d H:i' ) );
	update_post_meta( $id, '_pf_declared_text', pf_declaration_for( $type ) );
	// The open kinds keep it where requests for a copy or removal look for people without an account.
	update_post_meta( $id, $open ? '_pf_email' : '_pf_own_email', wp_slash( $email ) );
	if ( ! $open ) {
		update_post_meta( $id, '_pf_unproven', 1 );
	} else {
		update_post_meta( $id, '_pf_email_ok', current_time( 'Y-m-d H:i' ) );
	}
	if ( 'profile' === $type ) {
		update_post_meta( $id, '_pf_consent', current_time( 'Y-m-d H:i' ) );
	}
	foreach ( array( 'pf_city', 'pf_trade', 'pf_field' ) as $tax ) {
		$term = absint( $_POST[ $tax ] ?? 0 );
		if ( $term && term_exists( $term, $tax ) && is_object_in_taxonomy( $post_type, $tax ) ) {
			wp_set_object_terms( $id, $term, $tax );
		}
	}
	if ( $files ) {
		set_time_limit( 180 );
		$pics = array_values( array_filter( array_map( static fn( $f ) => pf_store_picture( $f, $id ), $files ) ) );
		if ( $pics ) {
			$gallery && update_post_meta( $id, '_pf_pictures', implode( ',', $pics ) );
			set_post_thumbnail( $id, $pics[0] );
		}
	}
	if ( $videos ) {
		update_post_meta( $id, '_pf_videos', implode( ',', $videos ) );
	}
	$lost = count( $files ) - count( $pics ?? array() );
	if ( ! $open ) {
		pf_ask_code( $email, array( 'id' => $id, 'lost' => $lost ) );
	}
	pf_tell_moderators( $id, $lost );
	pf_back( $lost ? 'partial' : 'sent' );
}

function pf_tell_moderators( int $id, int $lost ): void {
	$title  = html_entity_decode( get_post( $id )->post_title, ENT_QUOTES, 'UTF-8' );
	$sender = pf_sender( $id );
	wp_mail( pf_inbox(), ( 'pf_funeral' === get_post_type( $id ) ? 'Funeral announcement to check soon: ' : 'To check on Pakistani.fi: ' ) . $title, "$sender sent in: $title\n" . ( $lost ? "$lost of the pictures could not be read and are missing.\n" : '' ) . "\n" . admin_url( "post.php?post=$id&action=edit" ) );
}
add_action( 'admin_post_pf_submit', 'pf_handle_submit' );
// Only funeral announcements and consular visits are taken from visitors without an account.
add_action( 'admin_post_nopriv_pf_submit', 'pf_handle_submit' );

/* When a request is larger than the server accepts, PHP drops all of it, the form's action included. */
add_action( 'admin_post', function () {
	if ( ! $_POST && (int) ( $_SERVER['CONTENT_LENGTH'] ?? 0 ) > wp_convert_hr_to_bytes( ini_get( 'post_max_size' ) ) ) {
		pf_back( 'toobig' );
	}
} );

/* Reports: anyone can report content, as EU rules for user content expect. */
add_action( 'init', function () {
	register_post_type( 'pf_report', array(
		'labels'       => array( 'name' => 'Reports', 'singular_name' => 'Report' ),
		'public'       => false,
		'show_ui'      => true,
		'menu_icon'    => 'dashicons-flag',
		'supports'     => array( 'title', 'editor' ),
		// Reports can name people, so only editors and above see them.
		'capabilities' => array_fill_keys( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'create_posts', 'delete_posts' ), 'moderate_comments' ),
	) );
} );

function pf_report_link(): string {
	$page = get_page_by_path( 'report' );
	return $page ? sprintf( '<a class="pf-report" rel="nofollow" href="%s">Report this</a>', esc_url( add_query_arg( 'about', get_the_ID(), get_permalink( $page ) ) ) ) : '';
}

add_shortcode( 'pf_report', function () {
	$code = pf_code_form();
	if ( $code ) {
		return $code;
	}
	$about = absint( $_GET['about'] ?? 0 );
	$url   = $about && is_post_publicly_viewable( $about ) ? get_permalink( $about ) : '';
	ob_start();
	echo pf_notice(); // phpcs:ignore
	?>
	<form class="pf-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="pf_report">
		<?php wp_nonce_field( 'pf_report', 'pf_nonce' ); ?>
		<p><label for="pf_url">Link to the page</label><input id="pf_url" name="pf_url" type="url" required value="<?php echo esc_url( $url ); ?>"></p>
		<p><label for="pf_kind">What is it about?</label><select id="pf_kind" name="pf_kind"><option value="wrong">Illegal, harmful or wrong content</option><option value="remove"<?php selected( 'remove' === ( $_GET['why'] ?? '' ) ); ?>>I or my child am in it and want to be removed</option></select></p>
		<p><label for="pf_why">Tell us more <small>for a picture, say which person</small></label><textarea id="pf_why" name="pf_why" rows="5" maxlength="3000" required></textarea></p>
		<p><label for="pf_from">Your email <small>optional, so we can tell you what we decided. We send a code to it, to check that it is yours</small></label><input id="pf_from" name="pf_from" type="email"></p>
		<p class="pf-hp" aria-hidden="true"><label>Leave empty <input name="pf_more" tabindex="-1" autocomplete="off"></label></p>
		<p><button>Send report</button></p>
	</form>
	<?php
	return ob_get_clean();
} );

function pf_handle_report(): void {
	if ( ! pf_form_ok( 'pf_report' ) ) {
		pf_back( 'expired' );
	}
	if ( ! empty( $_POST['pf_more'] ) ) {
		pf_back( 'report' );
	}
	$url  = esc_url_raw( wp_unslash( (string) ( $_POST['pf_url'] ?? '' ) ) );
	$why  = sanitize_textarea_field( wp_unslash( (string) ( $_POST['pf_why'] ?? '' ) ) );
	$from = sanitize_email( wp_unslash( (string) ( $_POST['pf_from'] ?? '' ) ) );
	if ( ! $url || ! $why ) {
		pf_back( 'missing' );
	}
	if ( is_email( $from ) ) {
		pf_prove_email( $from, 'report' );
	}
	if ( pf_too_many( 'report', 10 ) ) {
		pf_back( 'slow' );
	}
	$tag = 'remove' === ( $_POST['pf_kind'] ?? '' ) ? 'REMOVAL: ' : '';
	$id  = wp_insert_post( wp_slash( array(
		'post_type'    => 'pf_report',
		'post_status'  => 'private',
		'post_title'   => $tag . mb_substr( $url, 0, 200 ),
		'post_content' => mb_substr( $why, 0, 3000 ) . "\n\nFrom: " . ( $from ?: 'not given' ),
	) ) );
	if ( $from ) {
		$id && update_post_meta( $id, '_pf_email', wp_slash( $from ) );
		wp_mail( $from, 'We received your report', "Thank you for reporting this page to Pakistani.fi:\n$url\n\nA moderator will look at it and tell you what was decided." );
	}
	wp_mail( pf_inbox(), $tag . 'New report on Pakistani.fi', "$url\n\n$why\n\n" . admin_url( 'edit.php?post_type=pf_report' ) );
	pf_back( 'report' );
}
add_action( 'admin_post_pf_report', 'pf_handle_report' );
add_action( 'admin_post_nopriv_pf_report', 'pf_handle_report' );

/* A hidden field stops simple sign-up bots. */
add_action( 'bp_before_registration_submit_buttons', function () {
	echo '<p class="pf-hp" aria-hidden="true"><label>Leave empty <input name="pf_more" tabindex="-1" autocomplete="off"></label></p>';
} );
add_action( 'bp_signup_validate', function () {
	if ( ! empty( $_POST['pf_more'] ) ) {
		buddypress()->signup->errors['signup_username'] = 'Please try again.';
	}
} );
