<?php
/** Members are not listed for anyone, and visitors who are not logged in see no member pages. */
defined( 'ABSPATH' ) || exit;

/** People who look after members already have the full list in the WordPress admin. */
function pf_sees_members(): bool {
	return current_user_can( 'list_users' );
}

/** In a group, its organisers need the list to do their work. */
function pf_sees_group_members( int $group ): bool {
	$me = get_current_user_id();
	return pf_sees_members() || ( $me && $group && ( groups_is_user_admin( $me, $group ) || groups_is_user_mod( $me, $group ) ) );
}

// BuddyPress then asks visitors to log in, on the pages and in the background requests behind them.
add_filter( 'bp_get_community_visibility', function ( $value, $component ) {
	$closed = array( 'members' => 'members', 'activity' => 'members' );
	return is_array( $value ) ? array_merge( $value, $closed ) : ( $closed[ $component ] ?? $value );
}, 10, 2 );

add_action( 'template_redirect', function () {
	if ( ! function_exists( 'buddypress' ) ) {
		return;
	}
	if ( bp_is_members_directory() ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}
	$person = bp_is_user() || is_author() || ( function_exists( 'bbp_is_single_user' ) && bbp_is_single_user() );
	if ( ! is_user_logged_in() && ( $person || bp_is_group() || bp_is_activity_component() ) ) {
		nocache_headers();
		wp_safe_redirect( wp_login_url( home_url( add_query_arg( array() ) ) ) );
		exit;
	}
	if ( bp_is_group() && ( bp_is_group_members() || bp_is_group_invites() ) && ! pf_sees_group_members( bp_get_current_group_id() ) ) {
		wp_safe_redirect( bp_get_group_url( groups_get_current_group() ) );
		exit;
	}
}, 0 );

// The tabs that lead there. Inviting shows every member of the site, so it goes too.
add_action( 'bp_actions', function () {
	if ( bp_is_active( 'groups' ) && bp_is_group() && ! pf_sees_group_members( bp_get_current_group_id() ) ) {
		foreach ( array( 'members', 'send-invites' ) as $tab ) {
			bp_core_remove_subnav_item( bp_get_current_group_slug(), $tab, 'groups' );
		}
	}
}, 0 );

// The same lists, as the pages load them in the background.
foreach ( array( 'members_filter', 'groups_get_group_potential_invites' ) as $pf_action ) {
	foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $pf_prefix ) {
		add_action( $pf_prefix . $pf_action, function () {
			$group = function_exists( 'bp_get_current_group_id' ) ? (int) bp_get_current_group_id() : 0;
			if ( ! $group && ! empty( $_POST['group_id'] ) ) {
				$group = absint( $_POST['group_id'] );
			}
			if ( ! pf_sees_group_members( $group ) ) {
				wp_send_json_error( array( 'feedback' => 'The members list is not available.' ), 403 );
			}
		}, 0 );
	}
}
unset( $pf_action, $pf_prefix );

add_filter( 'rest_endpoints', function ( array $routes ) {
	foreach ( array_keys( $routes ) as $r ) {
		if ( ! str_starts_with( $r, '/buddypress/' ) ) {
			continue;
		}
		if ( ! is_user_logged_in() || ( ! pf_sees_members() && preg_match( '#/members$#', $r ) ) ) {
			unset( $routes[ $r ] );
		}
	}
	return $routes;
} );

// No "became a member" posts, which would list people by another route.
add_action( 'bp_init', function () {
	remove_action( 'bp_core_activated_user', 'bp_core_new_user_activity' );
}, 20 );

// Embeds of a post on other sites carry the account name.
add_filter( 'oembed_response_data', function ( array $data ) {
	unset( $data['author_name'], $data['author_url'] );
	return $data;
}, 20 );
add_filter( 'wp_sitemaps_add_provider', static fn( $provider, $name ) => 'users' === $name ? false : $provider, 10, 2 );

const PF_OLD_NOTICE = 'Public posts, pictures, reviews, listings and public parts of profiles can be seen by anyone, and search engines may list them.';
const PF_NEW_NOTICE = 'Public posts, pictures, reviews, listings and forum posts can be seen by anyone, and search engines may list them. So can People profiles, which are published only with consent. Member accounts are not listed, and only logged-in members can open a member\'s profile page.';

/* A site set up with an earlier version is changed once, by itself. */
add_action( 'init', function () {
	if ( ! get_option( 'pf_built' ) || get_option( 'pf_members_hidden' ) || ! function_exists( 'bp_core_get_directory_page_ids' ) ) {
		return;
	}
	update_option( 'pf_members_hidden', 1 );
	$pages = bp_core_get_directory_page_ids( 'all' );
	$url   = empty( $pages['members'] ) ? '' : untrailingslashit( (string) wp_parse_url( get_permalink( $pages['members'] ), PHP_URL_PATH ) );
	foreach ( wp_get_nav_menus() as $menu ) {
		foreach ( wp_get_nav_menu_items( $menu ) ?: array() as $item ) {
			if ( $url && untrailingslashit( (string) wp_parse_url( $item->url, PHP_URL_PATH ) ) === $url ) {
				wp_delete_post( $item->ID, true );
			}
		}
	}
	$notice = get_post( (int) get_option( 'wp_page_for_privacy_policy' ) );
	if ( $notice && str_contains( $notice->post_content, PF_OLD_NOTICE ) ) {
		wp_update_post( wp_slash( array( 'ID' => $notice->ID, 'post_content' => str_replace( PF_OLD_NOTICE, PF_NEW_NOTICE, $notice->post_content ) ) ) );
	}
	if ( bp_is_active( 'activity' ) ) {
		bp_activity_delete( array( 'type' => 'new_member' ) );
	}
}, 40 );
