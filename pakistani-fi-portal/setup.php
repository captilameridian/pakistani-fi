<?php
/** One-click setup, example content, and the private/open switch. */
defined( 'ABSPATH' ) || exit;

/* While private, visitors see a short "opening soon" page and only members see the site. */
function pf_is_private(): bool {
	return '1' === get_option( 'pf_private' );
}
add_action( 'template_redirect', function () {
	if ( ! pf_is_private() || is_user_logged_in() ) {
		return;
	}
	if ( function_exists( 'bp_is_activation_page' ) && bp_is_activation_page() ) {
		return;
	}
	nocache_headers();
	status_header( 503 );
	header( 'Retry-After: 86400' );
	if ( ! locate_template( 'soon.php', true ) ) {
		wp_die( 'Pakistani.fi is opening soon. <a href="' . esc_url( wp_login_url() ) . '">Member login</a>', 'Opening soon', 503 );
	}
	exit;
}, 0 );
add_filter( 'rest_authentication_errors', function ( $result ) {
	if ( $result || ! pf_is_private() || is_user_logged_in() ) {
		return $result;
	}
	return new WP_Error( 'pf_private', 'This site is not open yet.', array( 'status' => 401 ) );
} );

add_action( 'admin_menu', function () {
	add_menu_page( 'Pakistani.fi setup', 'Pakistani.fi', 'manage_options', 'pakistani-fi', 'pf_setup_page', 'dashicons-admin-site-alt3', 3 );
} );

function pf_setup_page(): void {
	$has_bp  = function_exists( 'buddypress' );
	$has_bbp = class_exists( 'bbPress' );
	$button  = static function ( string $do, string $label, string $class = '' ) {
		printf( '<form method="post" action="%s" style="display:inline-block;margin-right:8px"><input type="hidden" name="action" value="pf_setup"><input type="hidden" name="do" value="%s">%s<button class="button %s">%s</button></form>', esc_url( admin_url( 'admin-post.php' ) ), esc_attr( $do ), wp_nonce_field( 'pf_setup', '_wpnonce', true, false ), esc_attr( $class ), esc_html( $label ) );
	};
	echo '<div class="wrap"><h1>Pakistani.fi setup</h1>';
	if ( isset( $_GET['done'] ) ) {
		echo '<div class="notice notice-success"><p>Done.</p></div>';
	}
	echo '<h2>1. Plugins</h2><ul class="ul-disc">';
	printf( '<li>BuddyPress: %s</li><li>bbPress: %s</li></ul>', $has_bp ? 'active' : '<strong>not active yet</strong>', $has_bbp ? 'active' : '<strong>not active yet</strong>' );
	if ( ! $has_bp || ! $has_bbp ) {
		printf( '<p>Install and activate both from <a href="%s">Plugins, Add new</a>, then come back here.</p></div>', esc_url( admin_url( 'plugin-install.php?s=buddypress+bbpress&tab=search' ) ) );
		return;
	}
	echo '<h2>2. Build the portal</h2><p>Creates the pages, menu, cities, forums and member groups. It is safe to run again: existing items are kept.</p>';
	$button( 'build', get_option( 'pf_built' ) ? 'Run setup again' : 'Set up the portal', get_option( 'pf_built' ) ? '' : 'button-primary' );
	echo '<h2>3. Examples</h2><p>Fills the pages so you can see the design. Every item is labelled as an example, and one click removes them all.</p>';
	$button( 'samples', 'Add examples' );
	$button( 'unsample', 'Remove all examples' );
	printf( '<h2>4. Email</h2><p>%s <a href="%s">Email settings</a></p>', pf_mail_ready() ? 'A mailbox is set up.' : '<strong>No mailbox is set up yet.</strong> Sign-up confirmations and contact messages may not arrive.', esc_url( admin_url( 'admin.php?page=pakistani-fi-mail' ) ) );
	echo '<h2>5. Open the doors</h2>';
	if ( pf_is_private() ) {
		echo '<p>The portal is <strong>private</strong>. Only people you add under Users can see it. Opening it lets anyone visit and join, and lets search engines in.</p>';
		if ( ! pf_privacy_options()['name'] ) {
			printf( '<p>First fill in who runs the site on the <a href="%s">Privacy page</a>.</p>', esc_url( admin_url( 'admin.php?page=pakistani-fi-privacy' ) ) );
		} elseif ( get_privacy_policy_url() ) {
			$button( 'open', 'Open to everyone', 'button-primary' );
		} else {
			$draft = (int) get_option( 'wp_page_for_privacy_policy' );
			printf( '<p>First fill in and publish the <a href="%s">privacy notice</a>. The button to open the portal then appears here.</p>', esc_url( $draft ? get_edit_post_link( $draft ) : admin_url( 'options-privacy.php' ) ) );
		}
	} else {
		echo '<p>The portal is <strong>open</strong>. Closing it hides it from visitors and stops new sign-ups.</p>';
		$button( 'close', 'Make private again' );
	}
	echo '</div>';
}

add_action( 'admin_post_pf_setup', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'pf_setup' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	switch ( sanitize_key( $_POST['do'] ?? '' ) ) {
		case 'build':
			pf_build();
			break;
		case 'samples':
			pf_add_samples();
			break;
		case 'unsample':
			pf_remove_samples();
			break;
		case 'open':
			if ( ! get_privacy_policy_url() || ! pf_privacy_options()['name'] ) {
				wp_die( 'Fill in the Privacy page and publish the privacy notice first.', 409 );
			}
			pf_remove_samples();
			update_option( 'pf_private', '0' );
			update_option( 'users_can_register', 1 );
			update_option( 'blog_public', 1 );
			break;
		case 'close':
			update_option( 'pf_private', '1' );
			update_option( 'users_can_register', 0 );
			update_option( 'blog_public', 0 );
			break;
	}
	wp_safe_redirect( admin_url( 'admin.php?page=pakistani-fi&done=1' ) );
	exit;
} );

/** True for one request only, even when several visitors arrive in the same second. update_option() cannot promise that. */
function pf_once( string $option ): bool {
	global $wpdb;
	if ( get_option( $option ) ) {
		return false;
	}
	$won = 1 === (int) $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO $wpdb->options (option_name, option_value, autoload) VALUES (%s, '1', 'on')", $option ) );
	wp_cache_delete( 'alloptions', 'options' );
	wp_cache_delete( 'notoptions', 'options' );
	return $won;
}

function pf_page( string $slug, string $title, string $content = '', string $status = 'publish' ): int {
	$found = get_posts( array( 'post_type' => 'page', 'name' => $slug, 'post_status' => array( 'publish', 'draft', 'pending', 'private' ), 'numberposts' => 1, 'fields' => 'ids' ) );
	return $found ? (int) $found[0] : (int) wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_name' => $slug, 'post_title' => $title, 'post_content' => $content, 'post_status' => $status, 'comment_status' => 'closed' ) ) );
}

function pf_build(): void {
	if ( ! function_exists( 'buddypress' ) || ! class_exists( 'bbPress' ) ) {
		return;
	}
	update_option( 'blogname', 'Pakistani.fi' );
	update_option( 'blogdescription', 'The community portal for Pakistanis in Finland' );
	update_option( 'timezone_string', 'Europe/Helsinki' );
	update_option( 'date_format', 'j F Y' );
	update_option( 'time_format', 'H:i' );
	update_option( 'permalink_structure', '/%postname%/' );
	$GLOBALS['wp_rewrite']->init();
	// Comments need an account and a moderator's approval the first time.
	update_option( 'comment_registration', 1 );
	update_option( 'comment_previously_approved', 1 );
	update_option( '_bbp_allow_anonymous', 0 );
	if ( pf_is_private() ) {
		update_option( 'blog_public', 0 );
		update_option( 'users_can_register', 0 );
	}

	bp_update_option( 'hide-loggedout-adminbar', 1 );
	bp_update_option( 'bp_restrict_group_creation', 1 );

	// BuddyPress: groups and private messages are off by default.
	$on = array_merge( (array) bp_get_option( 'bp-active-components', array() ), array_fill_keys( array( 'xprofile', 'settings', 'members', 'activity', 'notifications', 'groups', 'messages' ), 1 ) );
	bp_update_option( 'bp-active-components', $on );
	buddypress()->active_components = $on;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	require_once buddypress()->plugin_dir . 'bp-core/admin/bp-core-admin-schema.php';
	bp_core_install( $on );
	bp_core_add_page_mappings( $on );
	foreach ( array( 'register' => 'Join', 'activate' => 'Activate your account' ) as $slug => $title ) {
		$pages = (array) bp_core_get_directory_page_ids( 'all' );
		if ( empty( $pages[ $slug ] ) ) {
			$pages[ $slug ] = pf_page( $slug, $title );
			bp_core_update_directory_page_ids( $pages );
		}
	}

	$home  = pf_page( 'home', 'Home' );
	$posts = pf_page( 'guides', 'Guides and stories' );
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $home );
	update_option( 'page_for_posts', $posts );
	pf_page( 'share-event', 'Share an event', '[pf_form type="event"]' );
	pf_page( 'share-highlights', 'Share event highlights', '<p>Tell everyone how it went. A moderator checks each one before it appears.</p>' . "\n" . '[pf_form type="highlight"]' );
	pf_page( 'list-business', 'List your business', '[pf_form type="listing"]' );
	pf_page( 'share-profile', 'Share your profile', '<p>These profiles introduce Pakistanis who run businesses, lead teams or do skilled work in Finland, so that others can learn from them.</p>' . "\n" . '[pf_form type="profile"]' );
	pf_page( 'share-story', 'Share your story', '[pf_form type="story"]' );
	pf_page( 'report', 'Report something', '<p>Tell us about illegal, harmful or wrong content. You do not need an account. If someone is in danger, call 112 first.</p>' . "\n" . '[pf_report]' );
	pf_page( 'contact', 'Contact us', '<p>Questions, ideas or something to fix? Write to us and we will answer by email.</p>' . "\n" . '[pf_contact]' );
	pf_page( 'house-rules', 'House rules', pf_rules() );
	$privacy = pf_page( 'privacy', 'Privacy notice', pf_privacy(), 'draft' );
	$old     = get_post( $privacy );
	if ( 'draft' === $old->post_status && $old->post_date === $old->post_modified ) {
		// Nobody has edited the draft, so it can follow this version.
		wp_update_post( wp_slash( array( 'ID' => $privacy, 'post_content' => pf_privacy() ) ) );
	}
	update_option( 'wp_page_for_privacy_policy', $privacy );

	pf_add_cities();
	foreach ( array( 'Restaurants and catering', 'Food shops', 'Transport and cars', 'Home and repairs', 'Beauty and clothing', 'IT and marketing', 'Legal and accounting', 'Teaching and childcare', 'Health', 'Other services' ) as $t ) {
		term_exists( $t, 'pf_trade' ) || wp_insert_term( $t, 'pf_trade' );
	}
	foreach ( array( 'Business owners', 'Technology', 'Health care', 'Research and education', 'Public service', 'Arts and sport', 'Other work' ) as $t ) {
		term_exists( $t, 'pf_field' ) || wp_insert_term( $t, 'pf_field' );
	}
	foreach ( array( 'Guides', 'Stories', 'Food', 'News' ) as $t ) {
		term_exists( $t, 'category' ) || wp_insert_term( $t, 'category' );
	}

	$forums = array(
		'Permits and citizenship' => 'Residence permits, citizenship and dealing with Migri. Members share experience, not legal advice.',
		'Work and business'       => 'Finding a job, starting a company, taxes and careers.',
		'Studying'                => 'Applying, student life, and your first weeks.',
		'Home and family'         => 'Housing, daycare, school and raising children in two cultures.',
		'City talk'               => 'Local tips and questions, from Helsinki to Oulu.',
		'Ask Pakistani.fi'        => 'Ask anything. The best questions become guides.',
	);
	$i = 0;
	foreach ( $forums as $title => $text ) {
		$i++;
		if ( ! get_posts( array( 'post_type' => bbp_get_forum_post_type(), 'title' => $title, 'post_status' => 'any', 'numberposts' => 1 ) ) ) {
			bbp_insert_forum( array( 'post_title' => $title, 'post_content' => $text, 'menu_order' => $i ) );
		}
	}

	if ( ! function_exists( 'groups_create_group' ) ) {
		// The component was switched on during this very request.
		wp_schedule_single_event( time(), 'pf_make_groups' );
		update_option( 'pf_groups_due', 1 );
	} else {
		pf_make_groups();
	}

	$menu = wp_get_nav_menu_object( 'Main' );
	if ( ! $menu ) {
		$menu_id = wp_create_nav_menu( 'Main' );
		$pages   = bp_core_get_directory_page_ids( 'all' );
		$links   = array(
			'Groups'    => get_permalink( $pages['groups'] ),
			'Forum'     => home_url( '/forums/' ),
			'Events'    => home_url( '/events/' ),
			'Directory' => home_url( '/directory/' ),
			'People'    => home_url( '/people/' ),
			'Guides'    => get_permalink( $posts ),
		);
		foreach ( $links as $label => $url ) {
			wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-title' => $label, 'menu-item-url' => $url, 'menu-item-status' => 'publish' ) );
		}
		set_theme_mod( 'nav_menu_locations', array( 'primary' => $menu_id ) );
	}

	// WordPress's own placeholders, only if nobody has edited them.
	foreach ( array( 1 => 'hello-world', 2 => 'sample-page' ) as $id => $slug ) {
		$p = get_post( $id );
		if ( $p && $slug === $p->post_name && $p->post_date === $p->post_modified ) {
			wp_trash_post( $id );
		}
	}

	pf_add_news_page();
	pf_add_embassy_page();
	pf_add_funeral_pages();
	pf_add_newsletter_page();
	pf_draft_guides();
	update_option( 'pf_built', 1 );
	delete_option( 'rewrite_rules' );
}

function pf_make_groups(): void {
	if ( ! function_exists( 'groups_create_group' ) ) {
		return;
	}
	$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
	foreach ( array(
		'Helsinki, Espoo and Vantaa' => 'For everyone in the capital region.',
		'Tampere'                    => 'Meet people and share what is going on in Tampere.',
		'Turku'                      => 'Meet people and share what is going on in Turku.',
		'Oulu and the north'         => 'For members in Oulu and northern Finland.',
		'Students'                   => 'For current and future students in Finland.',
		'Business owners'            => 'For people who run a business, or plan to.',
	) as $name => $text ) {
		if ( ! groups_get_id( sanitize_title( $name ) ) ) {
			groups_create_group( array( 'creator_id' => (int) $admins[0], 'name' => $name, 'slug' => sanitize_title( $name ), 'description' => $text, 'status' => 'public' ) );
		}
	}
	delete_option( 'pf_groups_due' );
}
add_action( 'pf_make_groups', 'pf_make_groups' );
add_action( 'admin_init', function () {
	if ( get_option( 'pf_groups_due' ) && current_user_can( 'manage_options' ) ) {
		pf_make_groups();
	}
}, 20 );

function pf_rules(): string {
	return '<p>Pakistani.fi is for everyone with a link to Pakistan and Finland. These rules keep it useful and safe.</p>
<ul><li><strong>Be respectful.</strong> No insults, threats, or attacks on religion, sect, ethnicity, gender or background.</li>
<li><strong>No party politics or sectarian arguments.</strong> Take them elsewhere.</li>
<li><strong>Protect privacy.</strong> Do not post other people\'s photos, phone numbers or permit cases without their permission.</li>
<li><strong>Get consent before you submit.</strong> Your name appears on what you send in, and you are responsible for the consent of everyone in it. For children, a parent or guardian must agree. Blur anyone who has not agreed.</li>
<li><strong>No scams or paid job and visa offers.</strong> We remove them and may tell the police.</li>
<li><strong>Share experience, not legal advice.</strong> Check permit questions with Migri or a lawyer.</li></ul>
<h2>How moderation works</h2>
<p>People check events, listings, profiles and stories before they are published. Anyone can report content, and a person decides what happens to it. If we remove something of yours or limit your account, we tell you why, and you can ask us to look again.</p>';
}

function pf_privacy(): string {
	return '<h2>Who is responsible</h2><p>[pf_controller]</p>
<h2>What we use, why, and on what basis</h2><ul>
<li><strong>Account:</strong> your username, email and what you add to your profile, to run your membership. Basis: our agreement with you.</li>
<li><strong>Posts, messages, reviews and submissions:</strong> to show them to the people they are meant for. Basis: our agreement with you.</li>
<li><strong>Your name on what you submit:</strong> shown so that readers know who sent it and who is responsible for the consent of the people in it. Basis: our agreement with you, and our legitimate interest in knowing where content comes from.</li>
<li><strong>People in pictures, videos and texts:</strong> published with their consent, or a parent\'s or guardian\'s for a child. The sender confirms this and we check before publishing. Hidden data in pictures, such as location, is removed.</li>
<li><strong>People profiles:</strong> published with the person\'s consent.</li>
<li><strong>Origin, religion and similar details:</strong> some posts, pictures and profiles can reveal these. We publish them only with the person\'s explicit consent, or when the person has clearly made them public.</li>
' . PF_FUNERAL_NOTICE . PF_VISIT_NOTICE . PF_CODE_NOTICE . PF_NEWSLETTER_NOTICE . '<li><strong>Reports:</strong> the reported link, the reason, and your email if you give it, to handle the report. Basis: our legal duties for user content.</li>
<li><strong>Contact messages:</strong> your name, email and message, to answer you. Basis: our legitimate interest in answering.</li>
<li><strong>IP addresses and technical logs:</strong> to stop spam and keep the site secure. Basis: our legitimate interest in security.</li></ul>
<h2>Withdrawing consent</h2><p>You can withdraw your consent, or your child\'s, at any time. Use the link under the post, the report page or our contact email, and we take the picture, text or profile down. You do not need an account.</p>
<h2>Who receives it</h2><p>' . PF_NEW_NOTICE . ' Private messages are visible to the people in the conversation. IONOS provides our hosting and email and handles data for us. Videos load from YouTube (Google) only when you press play. YouTube then receives your IP address and may use cookies, also outside the EU. We do not sell data or use it for automated decisions.</p>
<h2>How long we keep it</h2><ul><li><strong>Account and submissions:</strong> until you delete them or your account. Forum posts then lose their text and your name.</li><li><strong>Rejected submissions:</strong> up to 30 days after we reject them.</li><li><strong>Contact messages and reports:</strong> [pf_months] months on the site.</li><li><strong>IP addresses with comments and forum posts:</strong> 3 months.</li></ul>
<h2>Cookies</h2><p>We use only the cookies needed for login. We have no advertising or visitor tracking.</p>
<h2>Your rights</h2><p>You can ask to see, correct, move or delete your data, and to limit or object to its use. Members can ask for a copy and delete their account under Settings in their profile. We answer within one month. You can also complain to the Finnish Data Protection Ombudsman at <a href="https://tietosuoja.fi/en/home">tietosuoja.fi</a>.</p>
<h2>Age</h2><p>You must be at least 13 to have an account.</p>';
}

/** Two guides to edit, saved as drafts. Facts checked against migri.fi on 31 December 2026. */
function pf_draft_guides(): void {
	$guides = array(
		'permanent-residence-routes' => array( 'Permanent residence in Finland: which route fits you?',
			'<p>The rules for a permanent residence permit changed on 8 January 2026. Each route below has its own residence, language and work requirements.</p>
<ul><li><strong>Six years:</strong> two years of work in Finland and satisfactory Finnish or Swedish. The language rule does not apply from age 65.</li>
<li><strong>Four years with income:</strong> yearly income over 40,000 euros. No language or work history rule.</li>
<li><strong>Four years with a higher degree:</strong> a master\'s, licentiate or doctoral degree recognised in Finland, and two years of work here.</li>
<li><strong>Four years with strong language skills:</strong> three years of work and particularly good Finnish or Swedish.</li>
<li><strong>Five years with good language skills:</strong> good Finnish or Swedish, and enough money to live on.</li>
<li><strong>A degree completed in Finland:</strong> a bachelor\'s, master\'s, licentiate or doctoral degree, and developing language skills.</li></ul>
<p>Periods of unemployment or social assistance do not count as work history. Check your own case on <a href="https://migri.fi/en/amendments-to-aliens-act-regarding-permanent-residence-permits-2026">Migri\'s page</a> before you apply.</p>
<p><em>Checked on 31 December 2026.</em></p>' ),
		'citizenship-test-2027'      => array( 'The new citizenship test: who needs it from March 2027',
			'<p>Citizenship applications sent on or after 1 March 2027 must show knowledge of Finnish society. Applications sent before that date follow the current rules.</p>
<h2>Who it applies to</h2><p>Applicants aged 18 to 64. Exemptions are possible for health, disability or other very serious reasons.</p>
<h2>How to show it</h2><ul><li>Pass the citizenship test, in Finnish or Swedish.</li><li>Or complete the Finnish matriculation examination in Finnish or Swedish.</li><li>Or have a degree from Finland taught in Finnish or Swedish.</li></ul>
<h2>Where the test is held</h2><p>Test days start in spring 2027 in Helsinki, Tampere, Turku, Oulu, Vaasa, Kuopio and Rovaniemi. See <a href="https://migri.fi/en/-/finland-to-introduce-citizenship-test-as-changes-to-citizenship-act-take-effect-on-1-january-2027">Migri\'s page</a> for study material and dates.</p>
<p><em>Checked on 31 December 2026.</em></p>' ),
	);
	foreach ( $guides as $slug => $g ) {
		if ( ! get_posts( array( 'name' => $slug, 'post_status' => 'any', 'numberposts' => 1 ) ) && ! get_posts( array( 'title' => $g[0], 'post_status' => 'any', 'numberposts' => 1 ) ) ) {
			$id = wp_insert_post( wp_slash( array( 'post_title' => $g[0], 'post_name' => $slug, 'post_content' => $g[1], 'post_status' => 'draft' ) ) );
			wp_set_object_terms( $id, 'Guides', 'category' );
		}
	}
}

/* Examples describe kinds of people and places, never real ones. */
function pf_add_samples(): void {
	if ( get_posts( array( 'post_type' => 'any', 'meta_key' => '_pf_sample', 'post_status' => 'any', 'numberposts' => 1 ) ) ) {
		return;
	}
	$add = static function ( string $type, string $title, string $text, array $meta, array $terms ) {
		$id = wp_insert_post( wp_slash( array( 'post_type' => $type, 'post_status' => 'draft', 'post_title' => $title, 'post_content' => $text ) ) );
		update_post_meta( $id, '_pf_sample', 1 );
		update_post_meta( $id, '_pf_sender', 'Example member' );
		foreach ( $meta as $k => $v ) {
			update_post_meta( $id, '_pf_' . $k, $v );
		}
		foreach ( $terms as $tax => $term ) {
			wp_set_object_terms( $id, $term, $tax );
		}
		// Updating rather than publishing directly, so that WordPress makes the address.
		wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
		return $id;
	};
	$day = static fn( int $n, string $time ) => wp_date( 'Y-m-d', time() + $n * DAY_IN_SECONDS ) . ' ' . $time;
	foreach ( array(
		array( 'Chai and chat for newcomers', 5, '17:00', 'Library meeting room', 'Espoo' ),
		array( 'Indoor cricket, open session', 9, '18:30', 'Sports hall', 'Vantaa' ),
		array( 'Student welcome dinner', 16, '18:00', 'Student union', 'Tampere' ),
		array( 'Mushaira evening', 24, '19:00', 'Cultural centre', 'Helsinki' ),
		array( 'Family iftar', 46, '17:15', 'Community hall', 'Turku' ),
	) as $e ) {
		$add( 'pf_event', $e[0], 'An example event, to show how this page looks.', array( 'start' => $day( $e[1], $e[2] ), 'venue' => $e[3] ), array( 'pf_city' => $e[4] ) );
	}
	$listing = 0;
	foreach ( array(
		array( 'Karahi restaurant', 'Restaurants and catering', 'Helsinki' ),
		array( 'Airport taxi service', 'Transport and cars', 'Vantaa' ),
		array( 'Halal butcher and spices', 'Food shops', 'Espoo' ),
		array( 'Urdu lessons for children', 'Teaching and childcare', 'Online' ),
		array( 'Bookkeeping for small firms', 'Legal and accounting', 'Tampere' ),
		array( 'Bridal mehndi artist', 'Beauty and clothing', 'Turku' ),
	) as $l ) {
		$id      = $add( 'pf_listing', $l[0], 'An example listing, to show how this page looks.', array( 'hours' => 'Mon to Fri 10 to 18' ), array( 'pf_trade' => $l[1], 'pf_city' => $l[2] ) );
		$listing = $listing ?: $id;
	}
	foreach ( array(
		array( 'The restaurant founder', 'Founder', 'Karahi restaurant', 'Business owners', 'Helsinki', 'Learn the food safety rules before you sign a lease.' ),
		array( 'The ward nurse', 'Registered nurse', 'City hospital', 'Health care', 'Turku', 'Speak Finnish at work from the first day, mistakes and all.' ),
		array( 'The software lead', 'Engineering lead', 'Software company', 'Technology', 'Espoo', 'Ask people for a coffee, not for a job.' ),
		array( 'The researcher', 'Postdoctoral researcher', 'University', 'Research and education', 'Oulu', 'Start your permit paperwork months early.' ),
	) as $n => $p ) {
		$add( 'pf_profile', $p[0], 'An example profile, to show how this page looks. A real one tells how the person started, what they do now, and what helped them in Finland.', array( 'role' => $p[1], 'company' => $p[2], 'advice' => $p[5], 'consent' => 'example', 'listing' => $n ? 0 : $listing ), array( 'pf_field' => $p[3], 'pf_city' => $p[4] ) );
	}
	foreach ( array( array( 'Independence Day picnic', 139, 'Seaside park', 'Helsinki' ), array( 'Community cricket final', 96, 'Sports field', 'Espoo' ), array( 'Eid dinner for students', 61, 'Student union', 'Tampere' ) ) as $h ) {
		$add( 'pf_highlight', $h[0], 'An example of event highlights, to show how this page looks. Real ones carry pictures and YouTube videos.', array( 'day' => wp_date( 'Y-m-d', time() - $h[1] * DAY_IN_SECONDS ), 'venue' => $h[2] ), array( 'pf_city' => $h[3] ) );
	}
	foreach ( array(
		array( 'Your first thirty days in Finland', 'Guides' ),
		array( 'Biryani with what the corner shop has', 'Food' ),
		array( 'My first winter in Oulu', 'Stories' ),
	) as $s ) {
		$add( 'post', $s[0], 'An example article, to show how this page looks.', array(), array( 'category' => $s[1] ) );
	}
	if ( function_exists( 'bbp_insert_topic' ) ) {
		$forums = get_posts( array( 'post_type' => bbp_get_forum_post_type(), 'numberposts' => 6, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
		foreach ( array( 'How long did your permit renewal take?', 'Which bank opened your account fastest?', 'Exchange semester: what should I pack?', 'Daycare queue in Espoo, any tips?' ) as $i => $t ) {
			if ( isset( $forums[ $i ] ) ) {
				$id = bbp_insert_topic( array( 'post_parent' => $forums[ $i ]->ID, 'post_title' => $t, 'post_content' => 'An example topic, to show how the forum looks.' ), array( 'forum_id' => $forums[ $i ]->ID ) );
				update_post_meta( $id, '_pf_sample', 1 );
			}
		}
	}
}

function pf_remove_samples(): void {
	global $wpdb;
	// Read directly, because bbPress filters forum topics out of mixed queries.
	foreach ( $wpdb->get_col( "SELECT post_id FROM $wpdb->postmeta WHERE meta_key = '_pf_sample'" ) as $id ) {
		wp_delete_post( (int) $id, true );
	}
}
