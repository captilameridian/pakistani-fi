<?php
/** Consent, the submitter's name on every post, and the tools GDPR asks for. */
defined( 'ABSPATH' ) || exit;

function pf_sent_types(): array {
	return array( 'pf_event', 'pf_highlight', 'pf_funeral', 'pf_visit', 'pf_listing', 'pf_profile', 'post' );
}

/** The words a sender agrees to. A copy is saved with each post, so later changes here do not alter old records. */
function pf_declaration(): string {
	return 'I am responsible for this post. Everyone shown or named in it has agreed to appear on a public website, and a parent or guardian has agreed for each child. I have blurred or left out anyone who has not agreed. I can show this consent if I am asked. My name will be shown on the post.';
}

/* ---- The submitter's name on every post ---- */

function pf_sender( ?int $id = null ): string {
	$id = $id ?? get_the_ID();
	return pf_meta( 'sender', $id ) ?: (string) get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $id ) );
}

add_filter( 'the_content', function ( string $content ) {
	if ( ! is_singular( pf_sent_types() ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	// Guides and other articles by the site itself were not sent in by anyone, so they carry no note.
	if ( 'post' === get_post_type() && ! pf_meta( 'declared' ) ) {
		return $content;
	}
	$page = get_page_by_path( 'report' );
	$link = $page ? sprintf( ' <a rel="nofollow" href="%s">Are you or your child in this post? Ask us to remove it</a>.', esc_url( add_query_arg( array( 'about' => get_the_ID(), 'why' => 'remove' ), get_permalink( $page ) ) ) ) : '';
	if ( 'pf_funeral' === get_post_type() ) {
		return $content . sprintf( '<p class="pf-sender">Announced by %s.%s</p>', esc_html( pf_sender() ), str_replace( 'Are you or your child in this post? Ask us to remove it', 'Are you family? Ask us to correct or remove this', $link ) );
	}
	// An event without pictures or videos shows nobody, so the note about consent would only confuse.
	if ( 'pf_event' === get_post_type() && ! pf_pictures() && ! pf_videos() && ! has_post_thumbnail() ) {
		return $content . sprintf( '<p class="pf-sender">Submitted by %s.</p>', esc_html( pf_sender() ) );
	}
	return $content . sprintf( '<p class="pf-sender"><strong>Submitted by %s</strong>, who is responsible for having the consent of the people shown or named here, and of a parent or guardian for each child.%s</p>', esc_html( pf_sender() ), $link );
}, 30 );

/* ---- An admin checks consent before anything a member sent goes live ---- */

function pf_needs_check( int $id ): bool {
	return in_array( get_post_type( $id ), pf_sent_types(), true ) && pf_meta( 'declared', $id ) && ! pf_meta( 'checked', $id );
}

// Sent-in stories use the same editor as events, so that the check is saved together with the post.
add_filter( 'use_block_editor_for_post', static fn( $use, $post ) => pf_meta( 'declared', $post->ID ) ? false : $use, 10, 2 );

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'pf_consent_check', 'Submitted by, and consent', 'pf_consent_box', pf_sent_types(), 'normal', 'high' );
} );

function pf_consent_box( WP_Post $post ): void {
	wp_nonce_field( 'pf_check', 'pf_check_nonce' );
	printf( '<p><label for="pf_sender"><strong>%s</strong></label><br><input class="regular-text" id="pf_sender" name="pf_sender" value="%s"></p>', 'pf_visit' === $post->post_type ? 'Sent by, not shown on the page' : 'Name shown on the post', esc_attr( pf_sender( $post->ID ) ) );
	if ( ! pf_meta( 'declared', $post->ID ) ) {
		if ( 'pf_visit' === $post->post_type ) {
			return;
		}
		echo '<p>This was not sent through a form. ' . ( 'post' === $post->post_type ? 'The article shows the name next to the date, without a note about consent.' : 'The person named here is shown as responsible for consent.' ) . '</p>';
		return;
	}
	$u = get_userdata( $post->post_author );
	printf( '<p>Agreed on %s: “%s”</p>', esc_html( pf_meta( 'declared', $post->ID ) ), esc_html( pf_meta( 'declared_text', $post->ID ) ) );
	if ( $u && ! pf_meta( 'own_email', $post->ID ) ) {
		printf( '<p>If anything is unclear, <a href="mailto:%s">email the sender</a> and ask to see the consent.</p>', esc_attr( $u->user_email ) );
	}
	$proven = pf_meta( 'email_ok', $post->ID );
	// On a business listing, 'email' is the public address of the business.
	$email = pf_meta( 'own_email', $post->ID ) ?: ( in_array( $post->post_type, array( 'pf_funeral', 'pf_visit' ), true ) ? pf_meta( 'email', $post->ID ) : '' );
	if ( $email ) {
		printf( '<p>%2$s<a href="mailto:%1$s">Write to %1$s</a> if anything is unclear.%3$s</p>', esc_attr( $email ), $u ? '' : 'Sent without an account. ', $proven ? ' The sender proved with a code that this address is theirs.' : ' <strong>This address was not checked with a code.</strong>' );
	}
	if ( 'pf_visit' === $post->post_type && ! $proven ) {
		echo '<p><strong>Anyone can type any name or email address here.</strong> Before you publish, write to the embassy at consular@pakistanembassy.se or call +46 8 50 353 070, and ask if the visit is true.</p>';
	}
	$labels  = array(
		'pf_funeral' => 'I have checked with the family, the sender or the mosque that this is true and that the family wants it published.',
		'pf_visit'   => $proven ? 'I have read this visit, and it was sent from an official address of the embassy or the consulate.' : 'I have checked with the embassy or the consulate that this visit is true.',
	);
	$checked = pf_meta( 'checked', $post->ID );
	printf(
		'<p><label><input type="checkbox" name="pf_checked" value="1"%s> %s</label></p><p class="description">%s</p>',
		checked( (bool) $checked, true, false ),
		$labels[ $post->post_type ] ?? 'I have looked at the text, pictures and videos. People who can be recognised, above all children, have agreed or are blurred.',
		 $checked ? 'Checked ' . esc_html( $checked ) : 'The post cannot be published without this.'
	);
}

add_action( 'save_post', function ( int $id, WP_Post $post ) {
	if ( ! in_array( $post->post_type, pf_sent_types(), true ) || wp_is_post_autosave( $id ) || wp_is_post_revision( $id ) ) {
		return;
	}
	if ( wp_verify_nonce( sanitize_key( $_POST['pf_check_nonce'] ?? '' ), 'pf_check' ) && current_user_can( 'edit_post', $id ) ) {
		update_post_meta( $id, '_pf_sender', pf_clean( (string) ( $_POST['pf_sender'] ?? '' ), 'text' ) );
		if ( empty( $_POST['pf_checked'] ) ) {
			delete_post_meta( $id, '_pf_checked' );
		} elseif ( ! pf_meta( 'checked', $id ) && current_user_can( 'edit_others_posts' ) ) {
			update_post_meta( $id, '_pf_checked', current_time( 'Y-m-d H:i' ) . ' by ' . wp_get_current_user()->display_name );
		}
		pf_hold_unchecked( $id );
	}
}, 20, 2 );

function pf_hold_unchecked( int $id ): void {
	if ( 'publish' === get_post_status( $id ) && pf_needs_check( $id ) ) {
		wp_update_post( array( 'ID' => $id, 'post_status' => 'pending' ) );
		set_transient( 'pf_unchecked_' . get_current_user_id(), 1, 60 );
	}
}
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	// Quick edit, bulk edit and scheduling do not send the consent box.
	if ( 'publish' === $new && 'publish' !== $old && ! isset( $_POST['pf_check_nonce'] ) && pf_needs_check( $post->ID ) ) {
		add_action( 'shutdown', static fn() => pf_hold_unchecked( $post->ID ) );
	}
}, 10, 3 );
add_action( 'admin_notices', function () {
	if ( delete_transient( 'pf_unchecked_' . get_current_user_id() ) ) {
		echo '<div class="notice notice-warning"><p>The post was kept as pending. Tick the consent check, then publish.</p></div>';
	}
} );

/* ---- Sign-up ---- */

add_action( 'bp_before_registration_submit_buttons', function () {
	$rules = get_page_by_path( 'house-rules' );
	do_action( 'bp_pf_agree_errors' ); // BuddyPress prints a missing tick here.
	printf( '<p class="pf-agree"><label class="pf-check"><input type="checkbox" name="pf_agree" value="1" required> I am at least 13 years old and accept the <a href="%s">house rules</a>. I understand that what I post in public can show things such as my origin or religion, and I agree to that when I choose to write about them.</label></p>', esc_url( $rules ? get_permalink( $rules ) : home_url( '/' ) ) );
}, 5 );
add_action( 'bp_signup_validate', function () {
	if ( empty( $_POST['pf_agree'] ) ) {
		buddypress()->signup->errors['pf_agree'] = 'Please confirm your age and accept the house rules.';
	}
} );
add_filter( 'bp_signup_usermeta', static fn( $meta ) => $meta + array( 'pf_agreed' => current_time( 'Y-m-d H:i' ) ) );
add_action( 'bp_core_activated_user', function ( $user, $key, $data ) {
	if ( $user && ! empty( $data['meta']['pf_agreed'] ) ) {
		update_user_meta( (int) $user, 'pf_agreed', $data['meta']['pf_agreed'] );
	}
}, 10, 3 );

// Visitors do not need a list of account names.
add_filter( 'rest_endpoints', function ( array $routes ) {
	if ( ! is_user_logged_in() ) {
		foreach ( array_keys( $routes ) as $r ) {
			if ( str_starts_with( $r, '/wp/v2/users' ) ) {
				unset( $routes[ $r ] );
			}
		}
	}
	return $routes;
} );

/* ---- Download and erase a person's data ---- */

/** Everything a person sent in: submissions, forum posts, and contact messages and reports under their email. */
function pf_person_posts( string $email, int $page, int $per = 50 ): array {
	global $wpdb;
	$user  = get_user_by( 'email', $email );
	$types = "'pf_event','pf_highlight','pf_funeral','pf_visit','pf_listing','pf_profile','post','topic','reply'";
	return array_map( 'intval', $wpdb->get_col( $wpdb->prepare(
		"SELECT ID FROM $wpdb->posts p WHERE ( p.post_author = %d AND p.post_author > 0 AND p.post_type IN ($types) ) OR ( p.post_type IN ('pf_message','pf_report','pf_funeral','pf_visit','pf_subscriber') AND EXISTS ( SELECT 1 FROM $wpdb->postmeta m WHERE m.post_id = p.ID AND m.meta_key = '_pf_email' AND m.meta_value = %s ) ) ORDER BY ID LIMIT %d OFFSET %d", // phpcs:ignore -- fixed list.
		$user ? $user->ID : 0, $email, $per, ( $page - 1 ) * $per
	) ) );
}

add_filter( 'wp_privacy_personal_data_exporters', function ( array $all ) {
	$all['pakistani-fi'] = array( 'exporter_friendly_name' => 'Pakistani.fi', 'callback' => function ( string $email, int $page = 1 ) {
		$out = array();
		$ids = pf_person_posts( $email, $page );
		foreach ( $ids as $id ) {
			$p    = get_post( $id );
			$data = array( array( 'name' => 'Title', 'value' => $p->post_title ), array( 'name' => 'Date', 'value' => $p->post_date ), array( 'name' => 'Status', 'value' => $p->post_status ), array( 'name' => 'Text', 'value' => $p->post_content ) );
			foreach ( get_post_meta( $id ) as $k => $v ) {
				if ( ( str_starts_with( $k, '_pf_' ) || '_bbp_author_ip' === $k ) && '' !== $v[0] && ! in_array( $k, array( '_pf_pictures', '_pf_token' ), true ) ) {
					$data[] = array( 'name' => ucfirst( str_replace( array( '_pf_', '_bbp_', '_' ), array( '', '', ' ' ), $k ) ), 'value' => $v[0] );
				}
			}
			foreach ( array_unique( array_merge( pf_pictures( $id ), array_filter( array( (int) get_post_thumbnail_id( $id ) ) ) ) ) as $pic ) {
				$data[] = array( 'name' => 'Picture', 'value' => wp_get_attachment_url( $pic ) );
			}
			$out[] = array( 'group_id' => 'pf-' . $p->post_type, 'group_label' => get_post_type_object( $p->post_type )->labels->name, 'item_id' => "pf-$id", 'data' => $data );
		}
		return array( 'data' => $out, 'done' => count( $ids ) < 50 );
	} );
	return $all;
} );

add_filter( 'wp_privacy_personal_data_erasers', function ( array $all ) {
	$all['pakistani-fi'] = array( 'eraser_friendly_name' => 'Pakistani.fi', 'callback' => function ( string $email ) {
		// Always the first page, because each round removes what it finds.
		$ids = pf_person_posts( $email, 1 );
		foreach ( $ids as $id ) {
			pf_erase( $id );
		}
		return array( 'items_removed' => (bool) $ids, 'items_retained' => false, 'messages' => array(), 'done' => count( $ids ) < 50 );
	} );
	return $all;
} );

/** Submissions go completely. Forum posts lose their text and author, so that other people's answers still make sense. */
function pf_erase( int $id ): void {
	if ( ! in_array( get_post_type( $id ), array( 'topic', 'reply' ), true ) ) {
		wp_delete_post( $id, true );
		return;
	}
	foreach ( wp_get_post_revisions( $id ) as $r ) {
		wp_delete_post_revision( $r );
	}
	$new = array( 'post_author' => 0, 'post_content' => 'Removed at the author\'s request.' );
	if ( 'topic' === get_post_type( $id ) ) {
		$new += array( 'post_title' => 'Removed topic', 'post_name' => "removed-$id" );
	}
	$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->posts, $new, array( 'ID' => $id ) );
	clean_post_cache( $id );
	delete_post_meta( $id, '_bbp_author_ip' );
	delete_post_meta( $id, '_wp_old_slug' );
	update_post_meta( $id, '_bbp_anonymous_name', 'Former member' );
}

/* Closing an account removes the same things, however it is closed. */
add_action( 'delete_user', function ( int $user, $reassign ) {
	$u = get_userdata( $user );
	while ( $u && ! $reassign && ( $ids = pf_person_posts( $u->user_email, 1 ) ) ) {
		array_map( 'pf_erase', $ids );
	}
}, 5, 2 );

/* ---- Nothing is kept longer than the notice says ---- */

function pf_privacy_options(): array {
	return wp_parse_args( (array) get_option( 'pf_privacy', array() ), array( 'name' => 'Sajjad Ahmad, editor of Pakistani.fi', 'address' => '', 'email' => 'editor@pakistani.fi', 'months' => 12 ) );
}

add_action( 'init', function () {
	wp_next_scheduled( 'pf_tidy' ) || wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'pf_tidy' );
} );
add_action( 'pf_tidy', function () {
	global $wpdb;
	$old = array( array( 'before' => pf_privacy_options()['months'] . ' months ago' ) );
	foreach ( get_posts( array( 'post_type' => array( 'pf_message', 'pf_report' ), 'post_status' => array( 'private', 'publish', 'draft', 'pending', 'trash' ), 'date_query' => $old, 'numberposts' => 500, 'fields' => 'ids' ) ) as $id ) {
		wp_delete_post( $id, true );
	}
	$then = gmdate( 'Y-m-d H:i:s', strtotime( '-3 months' ) );
	$wpdb->query( $wpdb->prepare( "UPDATE $wpdb->comments SET comment_author_IP = '', comment_agent = '' WHERE comment_date_gmt < %s AND comment_author_IP <> ''", $then ) );
	$wpdb->query( $wpdb->prepare( "DELETE m FROM $wpdb->postmeta m JOIN $wpdb->posts p ON p.ID = m.post_id WHERE m.meta_key = '_bbp_author_ip' AND p.post_date_gmt < %s", $then ) );
} );

/* ---- Privacy page in the admin: who runs the site, and what is left to do ---- */

add_shortcode( 'pf_controller', function () {
	$o = pf_privacy_options();
	return $o['name'] ? esc_html( $o['name'] ) . ( $o['address'] ? '<br>' . esc_html( $o['address'] ) : '' ) . sprintf( '<br><a href="mailto:%1$s">%1$s</a>', antispambot( $o['email'] ) ) : '<strong>Not filled in yet</strong>';
} );
add_shortcode( 'pf_months', static fn() => (string) (int) pf_privacy_options()['months'] );

add_action( 'admin_menu', function () {
	add_submenu_page( 'pakistani-fi', 'Privacy', 'Privacy', 'manage_options', 'pakistani-fi-privacy', 'pf_privacy_page' );
}, 21 );
function pf_privacy_page(): void {
	$o     = pf_privacy_options();
	$draft = (int) get_option( 'wp_page_for_privacy_policy' );
	echo '<div class="wrap"><h1>Privacy</h1>' . ( isset( $_GET['done'] ) ? '<div class="notice notice-success"><p>Saved.</p></div>' : '' );
	printf( '<form method="post" action="%s"><input type="hidden" name="action" value="pf_privacy">', esc_url( admin_url( 'admin-post.php' ) ) );
	wp_nonce_field( 'pf_privacy' );
	echo '<p>These details fill in the privacy notice.</p><table class="form-table">';
	printf( '<tr><th><label for="name">Who runs the site</label></th><td><input id="name" name="name" class="regular-text" required value="%s"></td></tr>', esc_attr( $o['name'] ) );
	printf( '<tr><th><label for="address">Address</label></th><td><input id="address" name="address" class="large-text" value="%s"></td></tr>', esc_attr( $o['address'] ) );
	printf( '<tr><th><label for="email">Contact email</label></th><td><input id="email" name="email" type="email" class="regular-text" required value="%s"></td></tr>', esc_attr( $o['email'] ) );
	printf( '<tr><th><label for="months">Delete contact messages and reports after</label></th><td><input id="months" name="months" type="number" min="1" max="60" value="%d"> months</td></tr>', (int) $o['months'] );
	echo '</table><p><button class="button button-primary">Save</button></p></form><h2>Before you open the site</h2><ol>';
	printf( '<li><a href="%s">Read and publish the privacy notice</a>.</li>', esc_url( (string) get_edit_post_link( $draft ) ) );
	echo '<li>Check the data processing agreement in your IONOS account: Menu, My account, Data protection. IONOS says contracts made since 19 July 2022 already include it.</li><li>Give admin access only to people who need it, each with their own account and two-step login.</li></ol><h2>When someone asks</h2><ul style="list-style:disc;padding-left:20px">';
	printf( '<li><strong>To see their data:</strong> <a href="%s">export personal data</a>. Members can also ask under Settings, Export Data in their own profile.</li>', esc_url( admin_url( 'export-personal-data.php' ) ) );
	printf( '<li><strong>To be erased:</strong> <a href="%s">erase personal data</a>. It covers submissions, pictures, forum posts, messages and reports. Members can also delete their own account.</li>', esc_url( admin_url( 'erase-personal-data.php' ) ) );
	printf( '<li><strong>To be removed from a post:</strong> these arrive under <a href="%s">Reports</a>, marked REMOVAL. Take the picture down first, then sort out the details.</li>', esc_url( admin_url( 'edit.php?post_type=pf_report' ) ) );
	echo '<li>Answer within one month.</li><li><strong>If data leaks:</strong> tell the Data Protection Ombudsman within 72 hours unless it is unlikely to put anyone at risk (tietosuoja.fi).</li></ul></div>';
}
add_action( 'admin_post_pf_privacy', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'pf_privacy' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$get = static fn( string $k ) => sanitize_text_field( wp_unslash( (string) ( $_POST[ $k ] ?? '' ) ) );
	update_option( 'pf_privacy', array( 'name' => $get( 'name' ), 'address' => $get( 'address' ), 'email' => sanitize_email( $get( 'email' ) ), 'months' => max( 1, min( 60, absint( $get( 'months' ) ) ) ) ) );
	wp_safe_redirect( admin_url( 'admin.php?page=pakistani-fi-privacy&done=1' ) );
	exit;
} );
