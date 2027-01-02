<?php
/** Funeral announcements, open to every Muslim in Finland, and the page for the funeral guide. */
defined( 'ABSPATH' ) || exit;

/** The words a sender agrees to. The usual ones ask for the consent of everyone named, which cannot fit here. */
function pf_funeral_declaration(): string {
	return 'I belong to the family, or the family has asked me to send this. The details are true, and the family agrees to them being on a public website. Anyone else named here has agreed too. My name will be shown on the announcement.';
}

/** Announcements that still matter: the prayer or burial is today or later, or the time is not known and the news is under a week old. */
function pf_current_funerals( int $n ): array {
	$today = current_time( 'Y-m-d' );
	$posts = get_posts( array( 'post_type' => 'pf_funeral', 'numberposts' => 50 ) );
	$posts = array_filter( $posts, static function ( $p ) use ( $today ) {
		$last = max( pf_meta( 'prayer', $p->ID ), pf_meta( 'burial_at', $p->ID ) );
		return $last ? substr( $last, 0, 10 ) >= $today : get_post_time( 'U', true, $p ) > time() - WEEK_IN_SECONDS;
	} );
	return array_slice( $posts, 0, $n );
}

/** When the prayer is, in words. Midnight means that the hour is not known yet, as it does for events. */
function pf_prayer_when( ?int $id = null, string $key = 'prayer' ): string {
	return pf_when( '00:00' === pf_when( 'H:i', $key, $id ) ? 'l j F Y' : 'l j F Y, H:i', $key, $id );
}

/** A place and its address on one line, with the city if the address leaves it out. */
function pf_funeral_place( string $part, ?int $id = null ): string {
	$burial = 'burial' === $part;
	$place  = implode( ', ', array_filter( array( pf_meta( $burial ? 'burial' : 'venue', $id ), pf_meta( $burial ? 'burial_address' : 'address', $id ) ) ) );
	$city   = $burial ? '' : pf_term( 'pf_city', $id ); // The cemetery can be in another city.
	return $city && false === mb_stripos( $place, $city ) ? ltrim( "$place, $city", ', ' ) : $place;
}

/* ---- Add to calendar: a file that phones and computers open, and a link for Google Calendar ---- */

/** @return array{title:string,start:string,end:string,day:bool,place:string}|array{} */
function pf_funeral_entry( string $part, int $id ): array {
	$raw = pf_meta( 'burial' === $part ? 'burial_at' : 'prayer', $id );
	$d   = $raw ? date_create_immutable( $raw, wp_timezone() ) : false;
	if ( ! $d ) {
		return array();
	}
	$day = '00:00' === $d->format( 'H:i' );
	$utc = new DateTimeZone( 'UTC' );
	return array(
		'title' => ( 'burial' === $part ? 'Burial: ' : 'Janazah: ' ) . html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
		// Nobody gives an end time, so an hour is set aside.
		'start' => $day ? $d->format( 'Ymd' ) : $d->setTimezone( $utc )->format( 'Ymd\THis\Z' ),
		'end'   => $day ? $d->modify( '+1 day' )->format( 'Ymd' ) : $d->setTimezone( $utc )->modify( '+1 hour' )->format( 'Ymd\THis\Z' ),
		'day'   => $day,
		'place' => pf_funeral_place( $part, $id ),
	);
}

function pf_funeral_ics( string $part, int $id ): string {
	$e = pf_funeral_entry( $part, $id );
	if ( ! $e ) {
		return '';
	}
	$text  = static fn( string $s ) => str_replace( array( '\\', ';', ',', "\n" ), array( '\\\\', '\;', '\,', '\n' ), $s );
	$value = $e['day'] ? ';VALUE=DATE:' : ':';
	$lines = array(
		'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Pakistani.fi//Funerals//EN', 'METHOD:PUBLISH', 'BEGIN:VEVENT',
		"UID:funeral-$id-$part@" . wp_parse_url( home_url(), PHP_URL_HOST ),
		'DTSTAMP:' . get_post_modified_time( 'Ymd\THis\Z', true, $id ),
		'DTSTART' . $value . $e['start'], 'DTEND' . $value . $e['end'],
		'SUMMARY:' . $text( $e['title'] ), 'LOCATION:' . $text( $e['place'] ), 'DESCRIPTION:' . $text( get_permalink( $id ) ), 'URL:' . get_permalink( $id ),
		'END:VEVENT', 'END:VCALENDAR',
	);
	// The format allows 75 bytes a line. mb_strcut never cuts through a letter.
	$out = '';
	foreach ( $lines as $line ) {
		while ( strlen( $line ) > 74 ) {
			$head = mb_strcut( $line, 0, 74, 'UTF-8' );
			$out .= $head . "\r\n";
			$line = ' ' . substr( $line, strlen( $head ) );
		}
		$out .= $line . "\r\n";
	}
	return $out;
}

add_action( 'template_redirect', function () {
	$part = isset( $_GET['calendar'] ) && is_string( $_GET['calendar'] ) ? sanitize_key( $_GET['calendar'] ) : '';
	$id   = (int) get_queried_object_id();
	if ( ! is_singular( 'pf_funeral' ) || ! in_array( $part, array( 'prayer', 'burial' ), true ) || 'publish' !== get_post_status( $id ) || post_password_required( $id ) ) {
		return;
	}
	$ics = pf_funeral_ics( $part, $id );
	if ( $ics ) {
		nocache_headers();
		header( 'Content-Type: text/calendar; charset=utf-8' );
		header( "Content-Disposition: attachment; filename=\"$part-$id.ics\"" );
		echo $ics; // phpcs:ignore -- a calendar file, not a page.
		exit;
	}
} );

add_filter( 'the_content', function ( string $content ) {
	if ( ! is_singular( 'pf_funeral' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$html = '';
	if ( pf_meta( 'instructions' ) ) {
		$html .= '<h2>Instructions from the organiser</h2><p>' . nl2br( esc_html( pf_meta( 'instructions' ) ) ) . '</p>';
	}
	$last = max( pf_meta( 'prayer' ), pf_meta( 'burial_at' ) );
	if ( pf_meta( 'rsvp' ) && ( ! $last || substr( $last, 0, 10 ) >= current_time( 'Y-m-d' ) ) ) {
		$html .= sprintf( '<p class="pf-cal"><strong>Are you coming? The organiser would like to know.</strong> <a class="btn" rel="nofollow ugc noopener" href="%s">RSVP</a> <span class="small">Opens %s</span></p>', esc_url( pf_meta( 'rsvp' ) ), esc_html( (string) wp_parse_url( pf_meta( 'rsvp' ), PHP_URL_HOST ) ) );
	}
	foreach ( array( 'prayer' => array( 'prayer', 'the funeral prayer' ), 'burial' => array( 'burial_at', 'the burial' ) ) as $part => list( $key, $name ) ) {
		$e = pf_funeral_entry( $part, get_the_ID() );
		if ( ! $e || substr( pf_meta( $key ), 0, 10 ) < current_time( 'Y-m-d' ) ) {
			continue;
		}
		$google = 'https://calendar.google.com/calendar/render?' . http_build_query( array( 'action' => 'TEMPLATE', 'text' => $e['title'], 'dates' => $e['start'] . '/' . $e['end'], 'location' => $e['place'], 'details' => get_permalink() ) );
		$html  .= sprintf( '<p class="pf-cal"><strong>Add %s to your calendar</strong> <a class="btn" rel="nofollow" href="%s">Phone or computer</a> <a class="btn" rel="nofollow noopener" href="%s">Google Calendar</a></p>', esc_html( $name ), esc_url( add_query_arg( 'calendar', $part, get_permalink() ) ), esc_url( $google ) );
	}
	return $content . $html;
}, 25 );

const PF_FUNERAL_GUIDE = '<p><strong>Coming soon.</strong> This guide will explain, step by step, what needs to be done when a Muslim passes away in Finland.</p>
<p>If you need help now, contact your nearest mosque or Islamic community.</p>
<p><a href="/funerals/">See funeral announcements</a></p>';

const PF_FUNERAL_NOTICE = '<li><strong>Funeral announcements:</strong> what the family wants to tell, and the sender\'s name, shown to everyone. The sender\'s link to the family, and the email of a sender without an account, are seen only by moderators, to check that the announcement is true. We delete that email after [pf_months] months. Basis: our legitimate interest in checking announcements, and consent for relatives who are named.</li>' . "\n";
const PF_NOTICE_REPORTS = '<li><strong>Reports:</strong>';

function pf_add_funeral_pages(): void {
	pf_page( 'announce-funeral', 'Announce a funeral', '<p>For all Muslims in Finland, from every community. It is free and you do not need an account. A moderator checks each announcement with the sender before it appears.</p>' . "\n" . '[pf_form type="funeral"]' );
	pf_page( 'funeral-guide', 'Funeral guide', PF_FUNERAL_GUIDE );
	update_option( 'pf_funerals_added', 1 );
	$menu = wp_get_nav_menu_object( 'Main' );
	if ( $menu && ! array_filter( wp_get_nav_menu_items( $menu ) ?: array(), static fn( $i ) => str_contains( $i->url, '/funerals/' ) ) ) {
		wp_update_nav_menu_item( $menu->term_id, 0, array( 'menu-item-title' => 'Funerals', 'menu-item-url' => home_url( '/funerals/' ), 'menu-item-status' => 'publish' ) );
	}
	$notice = get_post( (int) get_option( 'wp_page_for_privacy_policy' ) );
	if ( $notice && ! str_contains( $notice->post_content, 'Funeral announcements:' ) && str_contains( $notice->post_content, PF_NOTICE_REPORTS ) ) {
		wp_update_post( wp_slash( array( 'ID' => $notice->ID, 'post_content' => str_replace( PF_NOTICE_REPORTS, PF_FUNERAL_NOTICE . PF_NOTICE_REPORTS, $notice->post_content ) ) ) );
	}
	delete_option( 'rewrite_rules' );
}
// A site set up with an earlier version gets the pages by itself, once.
add_action( 'init', function () {
	if ( get_option( 'pf_built' ) && pf_once( 'pf_funerals_added' ) ) {
		pf_add_funeral_pages();
	}
}, 50 );

/** Version 1.8.0 could add the menu link and the pages twice. The first of each stays, and so does any page someone has edited. */
function pf_remove_funeral_doubles(): void {
	$menu  = wp_get_nav_menu_object( 'Main' );
	$links = $menu ? array_filter( wp_get_nav_menu_items( $menu ) ?: array(), static fn( $i ) => str_contains( $i->url, '/funerals/' ) ) : array();
	foreach ( array_slice( $links, 1 ) as $item ) {
		wp_delete_post( $item->ID, true );
	}
	foreach ( array( 'Announce a funeral', 'Funeral guide' ) as $title ) {
		$pages = get_posts( array( 'post_type' => 'page', 'title' => $title, 'post_status' => 'publish', 'numberposts' => 10, 'orderby' => 'ID', 'order' => 'ASC' ) );
		foreach ( array_slice( $pages, 1 ) as $p ) {
			$p->post_date === $p->post_modified && wp_trash_post( $p->ID );
		}
	}
}
add_action( 'init', function () {
	if ( get_option( 'pf_funerals_added' ) && pf_once( 'pf_funeral_doubles_removed' ) ) {
		pf_remove_funeral_doubles();
	}
}, 60 );

// The sender's email is only needed for checking, so it goes when contact messages go.
add_action( 'pf_tidy', function () {
	foreach ( get_posts( array( 'post_type' => 'pf_funeral', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'trash' ), 'meta_key' => '_pf_email', 'date_query' => array( array( 'before' => pf_privacy_options()['months'] . ' months ago' ) ), 'numberposts' => 500, 'fields' => 'ids' ) ) as $id ) {
		delete_post_meta( $id, '_pf_email' );
	}
} );

// WordPress would make the moderator who saves it the author, and then the sender could no longer be told apart.
add_filter( 'wp_insert_post_data', function ( array $data, array $post ) {
	$old = in_array( $data['post_type'], array( 'pf_funeral', 'pf_visit' ), true ) && ! empty( $post['ID'] ) ? get_post( $post['ID'] ) : null;
	if ( $old && ! (int) $old->post_author && pf_meta( 'declared', $old->ID ) ) {
		$data['post_author'] = 0;
	}
	return $data;
}, 10, 2 );
