<?php
/** Funeral announcements, open to every Muslim in Finland, and the page for the funeral guide. */
defined( 'ABSPATH' ) || exit;

/** The words a sender agrees to. The usual ones ask for the consent of everyone named, which cannot fit here. */
function pf_funeral_declaration(): string {
	return 'I belong to the family, or the family has asked me to send this. The details are true, and the family agrees to them being on a public website. Anyone else named here has agreed too. My name will be shown on the announcement.';
}

/** Announcements that still matter: the prayer is today or later, or its time is not known and the news is under a week old. */
function pf_current_funerals( int $n ): array {
	$today = current_time( 'Y-m-d' );
	$posts = get_posts( array( 'post_type' => 'pf_funeral', 'numberposts' => 50 ) );
	$posts = array_filter( $posts, static function ( $p ) use ( $today ) {
		$prayer = pf_meta( 'prayer', $p->ID );
		return $prayer ? substr( $prayer, 0, 10 ) >= $today : get_post_time( 'U', true, $p ) > time() - WEEK_IN_SECONDS;
	} );
	return array_slice( $posts, 0, $n );
}

/** When the prayer is, in words. Midnight means that the hour is not known yet, as it does for events. */
function pf_prayer_when( ?int $id = null ): string {
	if ( ! pf_meta( 'prayer', $id ) ) {
		return '';
	}
	return pf_when( '00:00' === pf_when( 'H:i', 'prayer', $id ) ? 'l j F Y' : 'l j F Y, H:i', 'prayer', $id );
}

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
	$old = 'pf_funeral' === $data['post_type'] && ! empty( $post['ID'] ) ? get_post( $post['ID'] ) : null;
	if ( $old && ! (int) $old->post_author && pf_meta( 'declared', $old->ID ) ) {
		$data['post_author'] = 0;
	}
	return $data;
}, 10, 2 );
