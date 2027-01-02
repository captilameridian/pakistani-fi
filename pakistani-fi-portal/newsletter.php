<?php
/** The weekly newsletter: sign-up, the Friday email, and leaving again. */
defined( 'ABSPATH' ) || exit;

function pf_news_topics(): array {
	return array(
		'events'   => array( 'Upcoming events of the week', 'What is on from Monday to Sunday' ),
		'funerals' => array( 'Upcoming funeral congregations', 'Funeral prayers and burials, this weekend and next week' ),
		'news'     => array( 'News of the past week', 'Headlines from Finland' ),
		'updates'  => array( 'Other community updates', 'New guides, stories, businesses, people and consular visits' ),
	);
}

function pf_newsletter_agreement(): string {
	return 'I am at least 13 years old and want the weekly Pakistani.fi newsletter with the topics I ticked, sent to this address. I can unsubscribe at any time.';
}

/* Subscribers are kept as private items, so that exporting and erasing a person's data covers them too. */
add_action( 'init', function () {
	register_post_type( 'pf_subscriber', array(
		'labels'       => array( 'name' => 'Newsletter subscribers', 'menu_name' => 'Newsletter', 'all_items' => 'Subscribers', 'singular_name' => 'Subscriber', 'not_found' => 'No subscribers yet.', 'search_items' => 'Search subscribers' ),
		'public'       => false,
		'show_ui'      => true,
		'menu_icon'    => 'dashicons-email-alt',
		'supports'     => false,
		'capabilities' => array_fill_keys( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts' ), 'manage_options' ) + array( 'create_posts' => 'do_not_allow' ),
	) );
} );
add_filter( 'manage_pf_subscriber_posts_columns', static fn() => array( 'cb' => '<input type="checkbox">', 'title' => 'Email', 'pf_topics' => 'Topics', 'date' => 'Since' ) );
add_action( 'manage_pf_subscriber_posts_custom_column', function ( string $col, int $id ) {
	if ( 'pf_topics' === $col ) {
		echo esc_html( implode( ', ', array_map( static fn( $t ) => pf_news_topics()[ $t ][0], pf_subscriber_topics( $id ) ) ) );
	}
}, 10, 2 );
add_filter( 'post_row_actions', static fn( $actions, $post ) => 'pf_subscriber' === $post->post_type ? array_intersect_key( $actions, array( 'trash' => 1, 'untrash' => 1, 'delete' => 1 ) ) : $actions, 10, 2 );

const PF_SUBSCRIBED = array( 'private', 'publish' );

/** @return int[] */
function pf_subscribers( array $meta = array() ): array {
	return get_posts( array( 'post_type' => 'pf_subscriber', 'post_status' => PF_SUBSCRIBED, 'numberposts' => -1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC', 'meta_query' => $meta ) );
}
function pf_subscriber_topics( int $id ): array {
	return array_values( array_intersect( array_keys( pf_news_topics() ), explode( ',', pf_meta( 'topics', $id ) ) ) );
}

/* ---- Signing up ---- */

/** The private link that changes or ends one subscription. */
function pf_subscriber_url( int $id ): string {
	return add_query_arg( 'pf_s', pf_meta( 'token', $id ), home_url( '/newsletter/' ) );
}
function pf_subscriber_token(): string {
	return isset( $_GET['pf_s'] ) && is_string( $_GET['pf_s'] ) ? $_GET['pf_s'] : ''; // phpcs:ignore -- pf_subscriber() checks its form.
}
function pf_subscriber( string $token ): int {
	return preg_match( '/^[0-9a-f]{32}$/', $token ) ? (int) ( pf_subscribers( array( array( 'key' => '_pf_token', 'value' => $token ) ) )[0] ?? 0 ) : 0;
}

/** @param string[] $on */
function pf_topic_boxes( array $on = array() ): string {
	$html = '<fieldset class="pf-topics"><legend>What would you like to get?</legend>';
	foreach ( pf_news_topics() as $key => $t ) {
		$html .= sprintf( '<p><label class="pf-check"><input type="checkbox" name="pf_topic_%s" value="1"%s><span><strong>%s</strong><br><small>%s</small></span></label></p>', esc_attr( $key ), checked( in_array( $key, $on, true ), true, false ), esc_html( $t[0] ), esc_html( $t[1] ) );
	}
	return $html . '</fieldset>';
}
/** @return string[] the topics ticked in this request */
function pf_ticked_topics(): array {
	return array_values( array_filter( array_keys( pf_news_topics() ), static fn( $t ) => ! empty( $_POST[ "pf_topic_$t" ] ) ) );
}

add_shortcode( 'pf_newsletter', function () {
	$code = pf_code_form();
	if ( $code ) {
		return $code;
	}
	$id    = pf_subscriber( pf_subscriber_token() );
	$gone  = ! $id && pf_subscriber_token() ? '<p class="pf-notice" role="status">This address is no longer subscribed. You can sign up again below.</p>' : '';
	$error = pf_notice();
	if ( $id ) {
		return $error . sprintf(
			'<form class="pf-form" method="post"><h2>Your newsletter</h2><p>Sent every Friday to <strong>%s</strong>.</p>%s<p><button name="pf_save" value="1">Save my choices</button></p><p><button class="pf-leave" name="pf_leave" value="1">Unsubscribe</button></p><p class="small">Unsubscribing deletes your address from our list at once.</p></form>',
			esc_html( pf_meta( 'email', $id ) ), pf_topic_boxes( pf_subscriber_topics( $id ) )
		);
	}
	ob_start();
	echo $gone . $error; // phpcs:ignore -- escaped inside.
	?>
	<form class="pf-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="pf_newsletter">
		<?php wp_nonce_field( 'pf_newsletter', 'pf_nonce' ); ?>
		<?php echo pf_topic_boxes(); // phpcs:ignore -- escaped inside. ?>
		<p><label for="pf_email">Your email<?php echo is_user_logged_in() ? '' : ' <small>we send a code to it, to check that it is yours</small>'; ?></label><input id="pf_email" name="pf_email" type="email" maxlength="200" autocomplete="email" required value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>"></p>
		<p><label class="pf-check"><input type="checkbox" name="pf_agree" value="1" required> <?php echo esc_html( pf_newsletter_agreement() ); ?></label></p>
		<p class="pf-hp" aria-hidden="true"><label>Leave empty <input name="pf_more" tabindex="-1" autocomplete="off"></label></p>
		<p><button>Subscribe</button></p>
		<p class="pf-promise"><strong>We will not sell your data.</strong> We use your email only for this newsletter, and we do not track whether you open it.<?php if ( get_privacy_policy_url() ) : ?> See the <a href="<?php echo esc_url( get_privacy_policy_url() ); ?>">privacy notice</a>.<?php endif; ?></p>
	</form>
	<?php
	return ob_get_clean();
} );

function pf_handle_newsletter(): void {
	if ( ! pf_form_ok( 'pf_newsletter' ) ) {
		pf_back( 'expired' );
	}
	if ( ! empty( $_POST['pf_more'] ) ) {
		pf_back( 'joined' );
	}
	$email  = isset( $_POST['pf_email'] ) && is_string( $_POST['pf_email'] ) ? sanitize_email( wp_unslash( $_POST['pf_email'] ) ) : '';
	$topics = pf_ticked_topics();
	if ( ! $topics ) {
		pf_back( 'topics' );
	}
	if ( ! is_email( $email ) || empty( $_POST['pf_agree'] ) ) {
		pf_back( 'missing' );
	}
	pf_prove_email( $email, 'newsletter' );
	if ( pf_too_many( 'newsletter', 5 ) ) {
		pf_back( 'slow' );
	}
	pf_back( pf_subscribe( $email, $topics ) ? 'joined' : 'failed' );
}
add_action( 'admin_post_pf_newsletter', 'pf_handle_newsletter' );
add_action( 'admin_post_nopriv_pf_newsletter', 'pf_handle_newsletter' );

/** Someone who signs up again gets the new choices, not a second email each week. */
function pf_subscribe( string $email, array $topics ): bool {
	$id = pf_subscribers( array( array( 'key' => '_pf_email', 'value' => $email ) ) )[0] ?? 0;
	if ( ! $id ) {
		$id = wp_insert_post( wp_slash( array(
			'post_type'   => 'pf_subscriber',
			'post_status' => 'private',
			'post_title'  => $email,
			'post_author' => 0,
			'meta_input'  => array(
				'_pf_email' => $email,
				'_pf_token' => bin2hex( random_bytes( 16 ) ),
				// The issue this person is up to date with, so the first one they get is next Friday's.
				'_pf_issue' => pf_issue_key( pf_issue_last( time() ) ),
			),
		) ) );
	}
	if ( ! $id ) {
		return false;
	}
	update_post_meta( $id, '_pf_topics', implode( ',', $topics ) );
	update_post_meta( $id, '_pf_declared', current_time( 'Y-m-d H:i' ) );
	update_post_meta( $id, '_pf_declared_text', pf_newsletter_agreement() );
	$list = implode( "\n", array_map( static fn( $t ) => '- ' . pf_news_topics()[ $t ][0], $topics ) );
	wp_mail( $email, 'You are subscribed to the Pakistani.fi newsletter', "Thank you for subscribing. You will get an email every Friday at 16:00 Finnish time, when there is something new in your topics:\n\n$list\n\nThe next one is on " . pf_issue_next( time() )->format( 'j F' ) . ".\n\nChange your topics or unsubscribe here:\n" . pf_subscriber_url( $id ) . "\n\nWe will not sell your data. We use your email only for this newsletter." );
	return true;
}

/* ---- Changing and leaving, with the link in each email. The link is the proof, so no login or code is needed. ---- */

add_action( 'template_redirect', function () {
	if ( '' === pf_subscriber_token() || ! is_page( 'newsletter' ) ) {
		return;
	}
	nocache_headers();
	header( 'Referrer-Policy: no-referrer' );
	header( 'X-Robots-Tag: noindex' );
	// Opening the link changes nothing, because mail programs open links by themselves to check them.
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		return;
	}
	$id   = pf_subscriber( pf_subscriber_token() );
	$page = home_url( '/newsletter/' );
	// The unsubscribe button that Gmail and others show sends this.
	if ( 'One-Click' === ( $_POST['List-Unsubscribe'] ?? '' ) ) {
		$id && wp_delete_post( $id, true );
		header( 'Content-Type: text/plain; charset=utf-8' );
		echo 'Unsubscribed.';
		exit;
	}
	if ( ! $id || ! empty( $_POST['pf_leave'] ) ) {
		$id && wp_delete_post( $id, true );
		wp_safe_redirect( add_query_arg( 'pf', 'left', $page ) );
		exit;
	}
	$topics = pf_ticked_topics();
	$topics && update_post_meta( $id, '_pf_topics', implode( ',', $topics ) );
	wp_safe_redirect( add_query_arg( 'pf', $topics ? 'choices' : 'topics', pf_subscriber_url( $id ) ) );
	exit;
}, -5 );

/* ---- When: Fridays at 16:00 in Helsinki, also when the clocks change ---- */

function pf_issue_next( int $after ): DateTimeImmutable {
	$day = ( new DateTimeImmutable( "@$after" ) )->setTimezone( new DateTimeZone( 'Europe/Helsinki' ) );
	$at  = $day->modify( 'friday this week' )->setTime( 16, 0 );
	return $at->getTimestamp() > $after ? $at : $at->modify( '+7 days' );
}
function pf_issue_last( int $now ): DateTimeImmutable {
	return pf_issue_next( $now )->modify( '-7 days' );
}
function pf_issue_key( DateTimeImmutable $at ): string {
	return $at->format( 'Y-m-d' );
}
/** @return array{0:string,1:string} the Monday and the Sunday that an issue covers */
function pf_issue_week( DateTimeImmutable $at ): array {
	return array( $at->modify( '+3 days' )->format( 'Y-m-d' ), $at->modify( '+9 days' )->format( 'Y-m-d' ) );
}
function pf_issue_dates( DateTimeImmutable $at ): string {
	$from = $at->modify( '+3 days' );
	$to   = $at->modify( '+9 days' );
	return $from->format( $from->format( 'm' ) === $to->format( 'm' ) ? 'j' : 'j F' ) . ' to ' . $to->format( 'j F' );
}

function pf_newsletter_on(): bool {
	return '0' !== get_option( 'pf_newsletter', '1' );
}

add_action( 'init', function () {
	wp_next_scheduled( 'pf_issue' ) || wp_schedule_single_event( pf_issue_next( time() )->getTimestamp(), 'pf_issue' );
} );

/* ---- What is in it ---- */

function pf_plain_title( int $id ): string {
	return html_entity_decode( get_the_title( $id ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/** An entry is a title, a link and lines of plain text. */
function pf_issue_events( DateTimeImmutable $at ): array {
	list( $from, $to ) = pf_issue_week( $at );
	$posts = get_posts( array( 'post_type' => 'pf_event', 'numberposts' => -1, 'meta_query' => array( pf_upcoming(), array( 'key' => '_pf_start', 'value' => "$to 23:59", 'compare' => '<=' ) ) ) );
	$posts = array_filter( $posts, static fn( $p ) => substr( max( pf_meta( 'start', $p->ID ), pf_meta( 'end', $p->ID ) ), 0, 10 ) >= $from );
	usort( $posts, static fn( $a, $b ) => pf_meta( 'start', $a->ID ) <=> pf_meta( 'start', $b->ID ) );
	return array_map( static function ( $p ) {
		$place = pf_meta( 'venue', $p->ID );
		$city  = pf_term( 'pf_city', $p->ID );
		return array( pf_plain_title( $p->ID ), get_permalink( $p ), array(
			// 23:59 stands for "no end time", as it does on the site.
			str_replace( array( ' to 23:59', ', 23:59' ), '', pf_visit_when( $p->ID ) ),
			$city && false === mb_stripos( $place, $city ) ? ltrim( "$place, $city", ', ' ) : $place,
		) );
	}, $posts );
}

/** From the moment of sending, not from Monday: a funeral at the weekend would otherwise be in no issue at all. */
function pf_issue_funerals( DateTimeImmutable $at ): array {
	$now  = wp_date( 'Y-m-d H:i', max( time(), $at->getTimestamp() ) );
	$to   = pf_issue_week( $at )[1] . ' 23:59';
	$soon = static fn( string $t ) => $t && $t <= $to && ( str_ends_with( $t, ' 00:00' ) ? substr( $t, 0, 10 ) >= substr( $now, 0, 10 ) : $t >= $now );
	$out  = array();
	foreach ( get_posts( array( 'post_type' => 'pf_funeral', 'numberposts' => -1, 'date_query' => array( array( 'after' => '3 months ago' ) ) ) ) as $p ) {
		$prayer = pf_meta( 'prayer', $p->ID );
		$burial = pf_meta( 'burial_at', $p->ID );
		$lines  = array();
		if ( $soon( $prayer ) ) {
			$lines[] = 'Funeral prayer: ' . pf_prayer_when( $p->ID );
			$lines[] = pf_funeral_place( 'prayer', $p->ID );
		}
		if ( $soon( $burial ) ) {
			$lines[] = 'Burial: ' . pf_prayer_when( $p->ID, 'burial_at' );
			$lines[] = pf_funeral_place( 'burial', $p->ID );
		}
		if ( ! $prayer && ! $burial && get_post_time( 'U', true, $p ) > $at->getTimestamp() - WEEK_IN_SECONDS ) {
			$lines = array( 'The time is not announced yet. Open the announcement for the latest details.', pf_funeral_place( 'prayer', $p->ID ) );
		}
		if ( $lines ) {
			$out[ min( array_filter( array( $soon( $prayer ) ? $prayer : '', $soon( $burial ) ? $burial : '' ) ) ?: array( '9' ) ) . $p->ID ] = array( pf_plain_title( $p->ID ), get_permalink( $p ), $lines );
		}
	}
	ksort( $out, SORT_STRING );
	return array_values( $out );
}

/** What was published in the seven days before an issue. */
function pf_issue_recent( $type, DateTimeImmutable $at ): array {
	return get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => 200, 'date_query' => array( array( 'column' => 'post_date_gmt', 'after' => gmdate( 'Y-m-d H:i:s', $at->getTimestamp() - WEEK_IN_SECONDS ), 'before' => gmdate( 'Y-m-d H:i:s', $at->getTimestamp() ), 'inclusive' => true ) ) ) );
}

function pf_issue_news( DateTimeImmutable $at ): array {
	$out = array();
	$per = array();
	foreach ( pf_issue_recent( 'pf_news', $at ) as $p ) {
		// Yle's terms allow its headlines on one's own website or app. They do not mention email.
		if ( preg_match( '~^https?://([^/]+\.)?yle\.fi/~i', pf_meta( 'url', $p->ID ) ) ) {
			continue;
		}
		$from         = pf_meta( 'source', $p->ID );
		$per[ $from ] = ( $per[ $from ] ?? 0 ) + 1;
		if ( $per[ $from ] > 4 || count( $out ) >= 15 ) {
			continue;
		}
		$was   = pf_meta( 'was', $p->ID ) ? ', translated automatically' : '';
		$out[] = array( html_entity_decode( $p->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ), pf_meta( 'url', $p->ID ), array( $from . ', ' . get_the_date( 'j F', $p ) . $was . ( pf_meta( 'cc', $p->ID ) ? ', CC BY 4.0 (creativecommons.org/licenses/by/4.0)' : '' ) ) );
	}
	return $out;
}

function pf_issue_updates( DateTimeImmutable $at ): array {
	$out = array();
	$to  = pf_issue_week( $at )[1];
	foreach ( pf_current_visits() as $p ) {
		$new = get_post_time( 'U', true, $p ) > $at->getTimestamp() - WEEK_IN_SECONDS;
		if ( $new || substr( pf_meta( 'start', $p->ID ), 0, 10 ) <= $to ) {
			$out[] = array( pf_plain_title( $p->ID ), home_url( '/embassy/#visit-' . $p->ID ), array( 'Consular visit: ' . pf_visit_when( $p->ID ), implode( ', ', array_filter( array( pf_meta( 'venue', $p->ID ), pf_term( 'pf_city', $p->ID ) ) ) ) ) );
		}
	}
	foreach ( array( 'post' => 'Guides and stories', 'pf_highlight' => 'Event highlights', 'pf_listing' => 'New in the directory', 'pf_profile' => 'People' ) as $type => $label ) {
		foreach ( array_slice( pf_issue_recent( $type, $at ), 0, 5 ) as $p ) {
			$out[] = array( pf_plain_title( $p->ID ), get_permalink( $p ), array( implode( ', ', array_filter( array( $label, 'pf_profile' === $type ? pf_meta( 'role', $p->ID ) : '', pf_term( 'pf_city', $p->ID ) ) ) ) ) );
		}
	}
	return $out;
}

/** Everything in one issue, by topic: entries, what to say when there are none, and a link to more. */
function pf_issue_build( DateTimeImmutable $at ): array {
	return array(
		'events'   => array( pf_issue_events( $at ), 'No events are listed for this week.', 'All events', home_url( '/events/' ) ),
		'funerals' => array( pf_issue_funerals( $at ), 'No funerals are announced for these days.', 'All funeral announcements', home_url( '/funerals/' ) ),
		'news'     => array( pf_issue_news( $at ), 'No headlines this week.', 'All news', home_url( '/news/' ) ),
		'updates'  => array( pf_issue_updates( $at ), 'Nothing new this week.', 'Visit Pakistani.fi', home_url( '/' ) ),
	);
}

/** @return array{0:string,1:string} the email as HTML and as plain text, or two empty texts when there is nothing to tell */
function pf_issue_write( array $issue, array $topics, DateTimeImmutable $at, string $leave ): array {
	$issue = array_intersect_key( $issue, array_flip( $topics ) );
	if ( ! array_filter( array_column( $issue, 0 ) ) ) {
		return array( '', '' );
	}
	$dates = pf_issue_dates( $at );
	$html  = '';
	$text  = "PAKISTANI.FI WEEKLY\n$dates\n";
	foreach ( $issue as $topic => list( $entries, $none, $more, $url ) ) {
		$name  = pf_news_topics()[ $topic ][0];
		$html .= sprintf( '<h2 style="margin:32px 0 4px;font-size:21px;line-height:1.3;color:#0a4a35">%s</h2>', esc_html( $name ) );
		$text .= "\n\n" . mb_strtoupper( $name ) . "\n";
		if ( ! $entries ) {
			$html .= sprintf( '<p style="margin:8px 0;color:#4c5d55">%s</p>', esc_html( $none ) );
			$text .= "\n$none\n";
		}
		foreach ( array_slice( $entries, 0, 20 ) as list( $title, $link, $lines ) ) {
			$lines = array_filter( $lines );
			$html .= sprintf( '<p style="margin:0;padding:12px 0;border-top:1px solid #d9e0dc"><a href="%s" style="color:#0a4a35;font-weight:bold;font-size:17px">%s</a>%s</p>', esc_url( $link ), esc_html( $title ), $lines ? '<br>' . implode( '<br>', array_map( 'esc_html', $lines ) ) : '' );
			$text .= "\n$title\n" . ( $lines ? implode( "\n", $lines ) . "\n" : '' ) . "$link\n";
		}
		$left  = count( $entries ) - 20;
		$html .= sprintf( '<p style="margin:4px 0 0"><a href="%s" style="color:#c9184f">%s</a>%s</p>', esc_url( $url ), esc_html( $more ), $left > 0 ? esc_html( " ($left more this week)" ) : '' );
		$text .= "\n$more: $url\n";
	}
	$who   = pf_privacy_options();
	$html  = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>' . esc_html( "Pakistani.fi weekly, $dates" ) . '</title></head><body style="margin:0;padding:0;background:#eef2f0">'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:16px 8px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:1.5;color:#12241d;text-align:left">'
		. '<tr><td style="background:#0a4a35;border-bottom:6px solid #ffb81c;padding:22px 24px;color:#ffffff"><span style="font-size:26px;font-weight:bold">Pakistani.fi weekly</span><br>' . esc_html( $dates ) . '</td></tr>'
		. '<tr><td style="padding:0 24px 28px">' . $html . '</td></tr>'
		. '<tr><td style="background:#fff3d1;padding:20px 24px;font-size:14px">You get this because you subscribed on Pakistani.fi. <strong>We will not sell your data.</strong><br><a href="' . esc_url( $leave ) . '" style="color:#0a4a35">Change your topics or unsubscribe</a><br><br>' . esc_html( $who['name'] ) . '<br>' . esc_html( $who['email'] ) . '</td></tr></table></td></tr></table></body></html>';
	$text .= "\n\n--\nYou get this because you subscribed on Pakistani.fi. We will not sell your data.\nChange your topics or unsubscribe: $leave\n{$who['name']}, {$who['email']}\n";
	return array( $html, $text );
}

function pf_issue_mail( string $to, string $html, string $text, DateTimeImmutable $at, string $leave, string $mark = '' ): bool {
	$plain = static function ( $m ) use ( $text ) {
		$m->AltBody = $text;
	};
	add_action( 'phpmailer_init', $plain );
	$ok = wp_mail( $to, $mark . 'Pakistani.fi weekly: ' . pf_issue_dates( $at ), $html, array( 'Content-Type: text/html; charset=UTF-8', "List-Unsubscribe: <$leave>", 'List-Unsubscribe-Post: List-Unsubscribe=One-Click' ) );
	remove_action( 'phpmailer_init', $plain );
	return $ok;
}

/* ---- Sending, a few at a time ---- */

const PF_ISSUE_TRIES = 3;

/** IONOS allows 50 emails an hour in a mailbox's first week, 100 in its second, 400 after that and 500 from day 30.
 *  The mailbox dates from about 1 January 2027, and it also sends the codes and notices. One batch goes every 15 minutes. */
function pf_issue_batch(): int {
	return time() < strtotime( '2027-01-16' ) ? 10 : 50;
}

add_action( 'pf_issue', 'pf_issue_send' );
add_action( 'pf_issue_more', 'pf_issue_send' );
function pf_issue_send(): void {
	$at  = pf_issue_last( time() );
	$key = pf_issue_key( $at );
	// A site that was down all weekend does not send old news on Monday.
	if ( pf_is_private() || ! pf_newsletter_on() || time() > $at->getTimestamp() + 2 * DAY_IN_SECONDS ) {
		return;
	}
	$tries = static function ( int $id ) use ( $key ): int {
		list( $issue, $n ) = explode( '|', pf_meta( 'tries', $id ) . '|0' );
		return $issue === $key ? (int) $n : 0;
	};
	$due = pf_subscribers( array( array( 'key' => '_pf_issue', 'value' => $key, 'compare' => '<' ) ) );
	if ( ! $due ) {
		return;
	}
	// Planned before sending, so that the rest still goes out if the server stops this request.
	wp_clear_scheduled_hook( 'pf_issue_more' );
	wp_schedule_single_event( time() + 15 * MINUTE_IN_SECONDS, 'pf_issue_more' );
	set_time_limit( 600 );
	// Addresses that failed go last, so that they do not hold up the others.
	usort( $due, static fn( $a, $b ) => array( $tries( $a ), $a ) <=> array( $tries( $b ), $b ) );
	$keep = static function ( $m ) {
		$m->SMTPKeepAlive = true;
	};
	add_action( 'phpmailer_init', $keep );
	$issue = pf_issue_build( $at );
	$count = array( 'sent' => 0, 'empty' => 0, 'failed' => 0 );
	$row   = 0;
	$tried = 0;
	foreach ( $due as $id ) {
		if ( $tried >= pf_issue_batch() || $row >= 3 ) {
			break;
		}
		// Only the request that changes this value sends the email, so nobody gets it twice.
		$was = pf_meta( 'issue', $id );
		if ( $was >= $key || ! update_post_meta( $id, '_pf_issue', $key, $was ) ) {
			continue;
		}
		$leave              = pf_subscriber_url( $id );
		list( $html, $text ) = pf_issue_write( $issue, pf_subscriber_topics( $id ), $at, $leave );
		if ( '' === $html ) {
			$count['empty']++;
			continue;
		}
		$tried++;
		if ( pf_issue_mail( pf_meta( 'email', $id ), $html, $text, $at, $leave ) ) {
			$count['sent']++;
			$row = 0;
			continue;
		}
		$row++;
		$n = $tries( $id ) + 1;
		update_post_meta( $id, '_pf_tries', "$key|$n" );
		if ( $n >= PF_ISSUE_TRIES ) {
			$count['failed']++;
		} else {
			update_post_meta( $id, '_pf_issue', $was );
		}
	}
	remove_action( 'phpmailer_init', $keep );
	if ( isset( $GLOBALS['phpmailer'] ) && method_exists( $GLOBALS['phpmailer'], 'smtpClose' ) ) {
		$GLOBALS['phpmailer']->SMTPKeepAlive = false;
		$GLOBALS['phpmailer']->smtpClose();
	}
	$log = (array) get_option( 'pf_issue_log', array() );
	foreach ( $count as $k => $n ) {
		$log[ $key ][ $k ] = ( $log[ $key ][ $k ] ?? 0 ) + $n;
	}
	krsort( $log );
	update_option( 'pf_issue_log', array_slice( $log, 0, 12, true ), false );
	wp_clear_scheduled_hook( 'pf_issue_more' );
	if ( pf_subscribers( array( array( 'key' => '_pf_issue', 'value' => $key, 'compare' => '<' ) ) ) ) {
		// Three failures in a row mean that the mailbox is down or over its limit, so it rests for an hour.
		wp_schedule_single_event( time() + ( $row >= 3 ? HOUR_IN_SECONDS : 15 * MINUTE_IN_SECONDS ), 'pf_issue_more' );
	}
}

/* ---- Admin: what goes out next, a test, and a switch ---- */

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=pf_subscriber', 'Next newsletter', 'Next newsletter', 'manage_options', 'pf-newsletter', 'pf_newsletter_page' );
} );

function pf_newsletter_page(): void {
	$ids  = pf_subscribers();
	$at   = pf_issue_next( time() );
	$done = sanitize_key( $_GET['done'] ?? '' );
	$says = array( 'saved' => array( 'success', 'Saved.' ), 'test' => array( 'success', 'A test was sent to ' . pf_inbox() . '. Look in spam too.' ), 'notest' => array( 'error', 'The test could not be sent. Check Pakistani.fi, Email settings.' ), 'empty' => array( 'warning', 'There is nothing in the next newsletter yet, so no test was sent.' ) );
	echo '<div class="wrap"><h1>Next newsletter</h1>' . ( isset( $says[ $done ] ) ? sprintf( '<div class="notice notice-%s"><p>%s</p></div>', esc_attr( $says[ $done ][0] ), esc_html( $says[ $done ][1] ) ) : '' );
	if ( pf_newsletter_on() ) {
		printf( '<p>It goes out by itself on <strong>%s at 16:00</strong> Finnish time, or at the first visit to the site after that. It covers %s, and news from the seven days before.</p>', esc_html( $at->format( 'l j F' ) ), esc_html( pf_issue_dates( $at ) ) );
	} else {
		echo '<div class="notice notice-warning inline"><p><strong>The newsletter is paused.</strong> People can still sign up, but nothing is sent.</p></div>';
	}
	pf_mail_ready() || printf( '<p><strong>No mailbox is set up.</strong> Emails may not arrive. <a href="%s">Email settings</a></p>', esc_url( admin_url( 'admin.php?page=pakistani-fi-mail' ) ) );
	printf( '<h2>%s</h2><ul class="ul-disc">', esc_html( sprintf( _n( '%d subscriber', '%d subscribers', count( $ids ) ), count( $ids ) ) ) );
	foreach ( pf_news_topics() as $key => $t ) {
		printf( '<li>%s: %d</li>', esc_html( $t[0] ), count( array_filter( $ids, static fn( $id ) => in_array( $key, pf_subscriber_topics( $id ), true ) ) ) );
	}
	printf( '</ul><p>Someone who has nothing new in any of their topics gets no email that week. Emails go out in groups of %d every 15 minutes, because the mailbox has an hourly limit.</p>', (int) pf_issue_batch() );
	printf( '<form method="post" action="%s"><input type="hidden" name="action" value="pf_newsletter_admin">', esc_url( admin_url( 'admin-post.php' ) ) );
	wp_nonce_field( 'pf_newsletter_admin' );
	printf( '<p><button class="button button-primary" name="do" value="test">Send a test to %s</button> <button class="button" name="do" value="%s">%s</button></p></form>', esc_html( pf_inbox() ), pf_newsletter_on() ? 'off' : 'on', pf_newsletter_on() ? 'Pause the newsletter' : 'Start the newsletter again' );
	$log = (array) get_option( 'pf_issue_log', array() );
	if ( $log ) {
		echo '<h2>Sent so far</h2><table class="widefat striped" style="max-width:600px"><thead><tr><th>Issue</th><th>Sent</th><th>Nothing new</th><th>Failed</th></tr></thead><tbody>';
		foreach ( $log as $day => $n ) {
			printf( '<tr><td>%s</td><td>%d</td><td>%d</td><td>%d</td></tr>', esc_html( mysql2date( 'j F Y', $day ) ), (int) $n['sent'], (int) $n['empty'], (int) $n['failed'] );
		}
		echo '</tbody></table>';
	}
	list( $html ) = pf_issue_write( pf_issue_build( $at ), array_keys( pf_news_topics() ), $at, home_url( '/newsletter/' ) );
	echo '<h2>As it looks now, with every topic</h2>' . ( $html ? sprintf( '<iframe title="Preview" sandbox srcdoc="%s" style="width:100%%;max-width:660px;height:800px;border:1px solid #ccc;background:#fff"></iframe>', esc_attr( $html ) ) : '<p>Nothing yet.</p>' ) . '</div>';
}

add_action( 'admin_post_pf_newsletter_admin', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'pf_newsletter_admin' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$do   = sanitize_key( $_POST['do'] ?? '' );
	$done = 'saved';
	if ( 'test' === $do ) {
		$at                  = pf_issue_next( time() );
		$leave               = home_url( '/newsletter/' );
		list( $html, $text ) = pf_issue_write( pf_issue_build( $at ), array_keys( pf_news_topics() ), $at, $leave );
		$done                = '' === $html ? 'empty' : ( pf_issue_mail( pf_inbox(), $html, $text, $at, $leave, 'TEST: ' ) ? 'test' : 'notest' );
	} elseif ( in_array( $do, array( 'on', 'off' ), true ) ) {
		update_option( 'pf_newsletter', 'on' === $do ? '1' : '0' );
	}
	wp_safe_redirect( admin_url( "edit.php?post_type=pf_subscriber&page=pf-newsletter&done=$done" ) );
	exit;
} );

/* ---- The page, and the privacy notice ---- */

const PF_NEWSLETTER_NOTICE = '<li><strong>Newsletter:</strong> your email, the topics you chose and when you agreed, to send you the weekly newsletter. The topics you choose can hint at your religion. We do not track whether you open it, and we do not sell or share the list. We keep these until you unsubscribe, which you can do with the link in every newsletter. Basis: your consent.</li>' . "\n";

function pf_add_newsletter_page(): void {
	pf_page( 'newsletter', 'Weekly newsletter', '<p>One email every Friday at 16:00, with what is coming up from Monday to Sunday and what happened in the past week. It is free, and you choose what is in it.</p>' . "\n" . '[pf_newsletter]' );
	update_option( 'pf_newsletter_added', 1 );
	$notice = get_post( (int) get_option( 'wp_page_for_privacy_policy' ) );
	if ( $notice && ! str_contains( $notice->post_content, 'Newsletter:' ) && str_contains( $notice->post_content, PF_NOTICE_REPORTS ) ) {
		wp_update_post( wp_slash( array( 'ID' => $notice->ID, 'post_content' => str_replace( PF_NOTICE_REPORTS, PF_NEWSLETTER_NOTICE . PF_NOTICE_REPORTS, $notice->post_content ) ) ) );
	}
}
// A site set up with an earlier version gets the page by itself, once.
add_action( 'init', function () {
	if ( get_option( 'pf_built' ) && pf_once( 'pf_newsletter_added' ) ) {
		pf_add_newsletter_page();
	}
}, 57 );
