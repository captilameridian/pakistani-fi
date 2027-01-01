<?php
/** Join button for the community's WhatsApp group. */
defined( 'ABSPATH' ) || exit;

function pf_whatsapp(): array {
	return wp_parse_args( (array) get_option( 'pf_whatsapp', array() ), array( 'on' => 1, 'name' => 'Pakistani in Finland', 'url' => '' ) );
}

/** The code is public, so the group's link is not in it. A zip made for uploading by hand can carry the link in
 *  invite.php. It is saved on the site at once, because the next update replaces the plugin's files. */
add_action( 'init', function () {
	$file = PF_DIR . 'invite.php';
	if ( ! is_file( $file ) ) {
		return;
	}
	$url = pf_whatsapp_clean( (string) include $file );
	if ( $url && false === get_option( 'pf_whatsapp' ) ) {
		update_option( 'pf_whatsapp', array( 'url' => $url ) + pf_whatsapp() );
	}
	wp_delete_file( $file );
}, 1 );

/** Group links only, without the tracking that WhatsApp adds when a link is shared. */
function pf_whatsapp_clean( string $url ): string {
	return preg_match( '~^(?:https?://)?chat\.whatsapp\.com/(?:invite/)?([A-Za-z0-9]{10,40})/?(?:[?#].*)?$~', trim( $url ), $m ) ? 'https://chat.whatsapp.com/' . $m[1] : '';
}

/** The link itself is not in the page, so programs that collect group links do not find it there. */
function pf_whatsapp_button( string $class = '' ): string {
	$o = pf_whatsapp();
	return $o['on'] && $o['url'] ? sprintf( '<form method="post" action="%s"><button name="pf_whatsapp" value="1" class="%s">Join on WhatsApp</button></form>', esc_url( home_url( '/' ) ), esc_attr( $class ) ) : '';
}

add_action( 'template_redirect', function () {
	$o = pf_whatsapp();
	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['pf_whatsapp'] ) && $o['on'] && $o['url'] ) {
		nocache_headers();
		wp_redirect( $o['url'], 303 ); // phpcs:ignore -- checked on saving to be a WhatsApp group link.
		exit;
	}
}, 20 );

add_action( 'admin_menu', function () {
	add_submenu_page( 'pakistani-fi', 'WhatsApp group', 'WhatsApp group', 'manage_options', 'pakistani-fi-whatsapp', 'pf_whatsapp_page' );
}, 20 );

function pf_whatsapp_page(): void {
	$o    = pf_whatsapp();
	$done = $_GET['done'] ?? '';
	echo '<div class="wrap"><h1>WhatsApp group</h1>';
	if ( '1' === $done ) {
		echo '<div class="notice notice-success"><p>Saved.</p></div>';
	} elseif ( '0' === $done ) {
		echo '<div class="notice notice-error"><p>Nothing was saved. The link must be a group invite that starts with https://chat.whatsapp.com/</p></div>';
	}
	echo '<p>The join button is on the homepage and at the bottom of every page. Keep "Approve new members" on in the group\'s settings in WhatsApp. If spammers get the link, reset it in WhatsApp and paste the new one here.</p>';
	printf( '<form method="post" action="%s"><input type="hidden" name="action" value="pf_whatsapp">', esc_url( admin_url( 'admin-post.php' ) ) );
	wp_nonce_field( 'pf_whatsapp' );
	printf( '<table class="form-table"><tr><th>Join button</th><td><label><input type="checkbox" name="on" value="1"%s> Show it on the website</label></td></tr>', checked( (bool) $o['on'], true, false ) );
	printf( '<tr><th><label for="name">Group name</label></th><td><input type="text" id="name" name="name" class="regular-text" value="%s" required></td></tr>', esc_attr( $o['name'] ) );
	printf( '<tr><th><label for="url">Invite link</label></th><td><input type="text" id="url" name="url" class="large-text" value="%s" required></td></tr></table>', esc_attr( $o['url'] ) );
	echo '<p><button class="button button-primary">Save</button></p></form></div>';
}

add_action( 'admin_post_pf_whatsapp', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'pf_whatsapp' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$url  = pf_whatsapp_clean( sanitize_text_field( wp_unslash( (string) ( $_POST['url'] ?? '' ) ) ) );
	$name = sanitize_text_field( wp_unslash( (string) ( $_POST['name'] ?? '' ) ) );
	if ( $url ) {
		update_option( 'pf_whatsapp', array( 'on' => empty( $_POST['on'] ) ? 0 : 1, 'name' => $name ?: 'Pakistani in Finland', 'url' => $url ) );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=pakistani-fi-whatsapp&done=' . ( $url ? 1 : 0 ) ) );
	exit;
} );
