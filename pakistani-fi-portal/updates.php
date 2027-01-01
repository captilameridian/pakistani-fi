<?php
/** New versions of this plugin and the theme come from the releases on GitHub, through WordPress's own update screens. */
defined( 'ABSPATH' ) || exit;

const PF_RELEASES = 'https://github.com/captilameridian/pakistani-fi/releases/';

/** The newest release: version, zip address and change list for the plugin and the theme. Empty if GitHub does not answer. */
function pf_latest(): array {
	static $latest = null;
	if ( null === $latest ) {
		$r      = wp_remote_get( PF_RELEASES . 'latest/download/update.json', array( 'timeout' => 10 ) );
		$latest = 200 === wp_remote_retrieve_response_code( $r ) ? (array) json_decode( wp_remote_retrieve_body( $r ), true ) : array();
	}
	return $latest;
}

function pf_update( string $which ) {
	$u = pf_latest()[ $which ] ?? array();
	if ( ! is_array( $u ) || empty( $u['version'] ) || ! str_starts_with( (string) ( $u['package'] ?? '' ), PF_RELEASES . 'download/' ) ) {
		return false;
	}
	// The theme's "details" link opens in a frame, which GitHub does not allow, so both use the plugin's own window.
	return array_intersect_key( $u, array_flip( array( 'version', 'package', 'requires', 'requires_php' ) ) ) + array( 'slug' => 'pakistani-fi-portal', 'url' => self_admin_url( 'plugin-install.php?tab=plugin-information&plugin=pakistani-fi-portal&section=changelog' ) );
}

add_filter( 'update_plugins_github.com', static fn( $update, $data, $file ) => plugin_basename( PF_DIR . 'pakistani-fi-portal.php' ) === $file ? pf_update( 'plugin' ) : $update, 10, 3 );

/** Theme versions before 1.7.0 do not name GitHub as their source, so the theme is added to WordPress's list here. */
add_filter( 'pre_set_site_transient_update_themes', function ( $list ) {
	$theme = wp_get_theme( 'pakistani-fi' );
	$u     = is_object( $list ) && $theme->exists() ? pf_update( 'theme' ) : false;
	if ( $u ) {
		$new = version_compare( $u['version'], $theme->get( 'Version' ), '>' );
		unset( $list->response['pakistani-fi'], $list->no_update['pakistani-fi'] );
		$list->{ $new ? 'response' : 'no_update' }['pakistani-fi'] = array( 'theme' => 'pakistani-fi', 'new_version' => $u['version'] ) + $u;
	}
	return $list;
} );

/** The "View details" window. WordPress would otherwise look for the plugin on wordpress.org. */
add_filter( 'plugins_api', function ( $result, $action, $args ) {
	if ( 'plugin_information' !== $action || 'pakistani-fi-portal' !== ( $args->slug ?? '' ) ) {
		return $result;
	}
	$u = pf_update( 'plugin' );
	if ( ! $u ) {
		return new WP_Error( 'pf_update', 'GitHub did not answer. Try again in a few minutes.' );
	}
	return (object) array(
		'name'          => 'Pakistani.fi',
		'slug'          => 'pakistani-fi-portal',
		'version'       => $u['version'],
		'requires'      => $u['requires'] ?? '',
		'requires_php'  => $u['requires_php'] ?? '',
		'download_link' => $u['package'],
		'external'      => true,
		'sections'      => array( 'changelog' => wp_kses_post( (string) ( pf_latest()['notes'] ?? '' ) ) ),
	);
}, 10, 3 );

/* A host can switch on automatic updates for everything. For these two, only the choice made in WordPress counts. */
function pf_own_choice( $update, $item ) {
	static $chosen = null;
	if ( PHP_INT_MIN === $GLOBALS['wp_filter'][ current_filter() ]->current_priority() ) {
		$chosen = $update;
		return $update;
	}
	$ours = plugin_basename( PF_DIR . 'pakistani-fi-portal.php' ) === ( $item->plugin ?? '' ) || 'pakistani-fi' === ( $item->theme ?? '' );
	return $ours ? $chosen : $update;
}
foreach ( array( 'auto_update_plugin', 'auto_update_theme' ) as $pf_hook ) {
	add_filter( $pf_hook, 'pf_own_choice', PHP_INT_MIN, 2 );
	add_filter( $pf_hook, 'pf_own_choice', PHP_INT_MAX, 2 );
}
