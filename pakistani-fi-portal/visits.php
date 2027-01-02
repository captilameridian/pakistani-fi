<?php
/** Visits of the embassy's consular staff to Finland, listed on the embassy page, and the form where staff announce them. */
defined( 'ABSPATH' ) || exit;

function pf_visit_declaration(): string {
	return 'I work for the embassy or the consulate, or it has asked me to send this. The details are true, and the contact person agrees to being shown on a public website.';
}

/** Visits that are not over yet, soonest first. */
function pf_current_visits(): array {
	$posts = get_posts( array( 'post_type' => 'pf_visit', 'numberposts' => 50, 'meta_query' => pf_upcoming() ) );
	usort( $posts, static fn( $a, $b ) => pf_meta( 'start', $a->ID ) <=> pf_meta( 'start', $b->ID ) );
	return $posts;
}

/** Midnight means that the hour is not known yet, as it does for events. */
function pf_visit_when( int $id ): string {
	$timed = '00:00' !== pf_when( 'H:i', 'start', $id );
	$text  = pf_when( $timed ? 'l j F Y, H:i' : 'l j F Y', 'start', $id );
	$hour  = pf_when( 'H:i', 'end', $id );
	if ( ! $hour ) {
		return $text;
	}
	$open = '00:00' === $hour;
	if ( pf_when( 'Y-m-d', 'start', $id ) === pf_when( 'Y-m-d', 'end', $id ) ) {
		return $open ? $text : "$text to $hour";
	}
	return $text . ' to ' . pf_when( $open ? 'l j F Y' : 'l j F Y, H:i', 'end', $id );
}

function pf_visit_html( WP_Post $p ): string {
	$id    = $p->ID;
	$place = implode( ', ', array_filter( array( pf_meta( 'venue', $id ), pf_meta( 'address', $id ) ) ) );
	$city  = pf_term( 'pf_city', $id );
	$place = $city && false === mb_stripos( $place, $city ) ? ltrim( "$place, $city", ', ' ) : $place;
	$phone = pf_meta( 'phone', $id );
	$mail  = pf_meta( 'contact_email', $id );
	$who   = array_filter( array(
		esc_html( pf_meta( 'contact', $id ) ),
		$phone ? sprintf( '<a href="%s">%s</a>', esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $phone ) ), esc_html( $phone ) ) : '',
		$mail ? sprintf( '<a href="%s">%s</a>', esc_url( 'mailto:' . $mail ), esc_html( $mail ) ) : '',
	) );
	$rows  = array(
		'Date and time'  => esc_html( pf_visit_when( $id ) ),
		'Venue'          => $place ? esc_html( $place ) . sprintf( '<br><a rel="noopener" href="%s">Open in maps</a>', esc_url( 'https://www.google.com/maps/search/?' . http_build_query( array( 'api' => 1, 'query' => $place ) ) ) ) : '',
		'Contact person' => implode( '<br>', $who ),
		'What to bring'  => nl2br( esc_html( pf_meta( 'bring', $id ) ) ),
	);
	$html  = sprintf( '<article class="visit" id="visit-%d"><h3>%s</h3>', $id, esc_html( get_the_title( $p ) ) );
	$html .= $p->post_content ? wpautop( esc_html( wp_strip_all_tags( $p->post_content ) ) ) : '';
	$html .= '<dl class="facts">';
	foreach ( array_filter( $rows ) as $label => $value ) {
		$html .= "<div><dt>$label</dt><dd>$value</dd></div>";
	}
	$html .= '</dl>';
	if ( pf_meta( 'url', $id ) ) {
		$html .= sprintf( '<p><a class="btn" rel="nofollow ugc noopener" href="%s">Book an appointment</a> <span class="small">Opens %s</span></p>', esc_url( pf_meta( 'url', $id ) ), esc_html( (string) wp_parse_url( pf_meta( 'url', $id ), PHP_URL_HOST ) ) );
	}
	return $html . '</article>';
}

// Added around the page's own text, so that the contacts stay editable under Pages.
add_filter( 'the_content', function ( string $content ) {
	if ( ! is_page( 'embassy' ) || ! in_the_loop() || ! is_main_query() || post_password_required() ) {
		return $content;
	}
	$visits = array_map( 'pf_visit_html', pf_current_visits() );
	$code   = pf_code_form();
	$top    = ( $code ?: pf_notice() ) . '<h2 id="visits">Upcoming consular visits to Finland</h2>'
		. ( $visits ? implode( '', $visits ) : '<p>No visits are announced at the moment. When one is, its date, time and venue will be here.</p>' )
		. sprintf( '<p class="small">Do you work at the embassy or the consulate? <a href="%s">Announce a visit</a></p>', esc_url( add_query_arg( 'announce', 1, get_permalink() ) . '#announce-visit' ) );
	// Open when asked for, and after a send that went wrong.
	$open = isset( $_GET['pf'] ) ? ! in_array( $_GET['pf'], array( 'sent', 'stopped' ), true ) : isset( $_GET['announce'] );
	$ends = pf_official_words();
	$only = $ends ? sprintf( '<p class="pf-notice"><strong>Only official email addresses are accepted.</strong> Your email must end in %s. We send a 6-digit code to it before the visit is sent in.</p>', esc_html( $ends ) ) : '<p class="pf-notice"><strong>Only official email addresses are accepted.</strong> We send a 6-digit code to yours before the visit is sent in.</p>';
	$form = sprintf( '<details class="pf-more" id="announce-visit"%s><summary>For embassy and consulate staff: announce a visit</summary><p>Tell Pakistanis in Finland when and where you are coming. You do not need an account. A moderator reads each visit before it appears on this page.</p>%s%s</details>', $open ? ' open' : '', $only, do_shortcode( '[pf_form type="visit"]' ) );
	return $top . $content . ( $code ? '' : $form );
}, 25 );

const PF_VISIT_NOTICE = '<li><strong>Consular visits:</strong> the visit\'s details and its contact person, shown to everyone until the visit is over. The sender\'s name, position and email are seen only by moderators, to check that the visit is true. We delete all of it [pf_months] months after the visit. Basis: our legitimate interest in telling people about consular services and checking announcements.</li>' . "\n";

function pf_add_visit_notice(): void {
	$notice = get_post( (int) get_option( 'wp_page_for_privacy_policy' ) );
	if ( $notice && ! str_contains( $notice->post_content, 'Consular visits:' ) && str_contains( $notice->post_content, PF_NOTICE_REPORTS ) ) {
		wp_update_post( wp_slash( array( 'ID' => $notice->ID, 'post_content' => str_replace( PF_NOTICE_REPORTS, PF_VISIT_NOTICE . PF_NOTICE_REPORTS, $notice->post_content ) ) ) );
	}
}
add_action( 'init', function () {
	if ( get_option( 'pf_built' ) && pf_once( 'pf_visit_notice_added' ) ) {
		pf_add_visit_notice();
	}
}, 55 );

add_action( 'pf_tidy', function () {
	$old = wp_date( 'Y-m-d H:i', strtotime( '-' . (int) pf_privacy_options()['months'] . ' months' ) );
	foreach ( get_posts( array( 'post_type' => 'pf_visit', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'trash' ), 'meta_query' => array( array( 'key' => '_pf_start', 'value' => $old, 'compare' => '<' ) ), 'numberposts' => 500, 'fields' => 'ids' ) ) as $id ) {
		if ( max( pf_meta( 'start', $id ), pf_meta( 'end', $id ) ) < $old ) {
			wp_delete_post( $id, true );
		}
	}
} );
