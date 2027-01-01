<?php
/** News headlines from Finnish sources, collected by themselves. Each one links to the original. */
defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	register_post_type( 'pf_news', array(
		'labels'          => array( 'name' => 'News', 'singular_name' => 'News item', 'edit_item' => 'Edit news item', 'not_found' => 'No news yet.' ),
		'public'          => false,
		'show_ui'         => true,
		'menu_icon'       => 'dashicons-megaphone',
		'supports'        => array( 'title' ),
		'capability_type' => 'post',
		'capabilities'    => array( 'edit_posts' => 'edit_others_posts', 'create_posts' => 'do_not_allow' ),
		'map_meta_cap'    => true,
	) );
	// 1.7.1 brought three more sources. A saved list gets them once, so one that is removed later stays away.
	if ( (int) get_option( 'pf_news_sources' ) < 2 && update_option( 'pf_news_sources', 2 ) ) {
		$o = get_option( 'pf_news' );
		if ( is_array( $o ) && isset( $o['sources'] ) ) {
			$add = array( 'Finland Today', 'Daily Finland', 'City of Vantaa' );
			foreach ( pf_news_defaults() as $s ) {
				if ( in_array( $s['name'], $add, true ) && ! in_array( $s['url'], array_column( $o['sources'], 'url' ), true ) ) {
					$o['sources'][] = $s;
				}
			}
			update_option( 'pf_news', $o, false );
		}
		wp_clear_scheduled_hook( 'pf_news' );
		wp_schedule_single_event( time(), 'pf_news' );
	}
	// Versions before 1.6.2 collected every three hours.
	$e = wp_get_scheduled_event( 'pf_news' );
	if ( $e && $e->schedule ) {
		wp_clear_scheduled_hook( 'pf_news' );
		$e = false;
	}
	$e || wp_schedule_single_event( pf_news_next( time() ), 'pf_news' );
} );

/** The hours when news is collected, in Finnish time. */
const PF_NEWS_HOURS = array( 8, 12, 15, 18, 21 );

/** Worked out day by day, so the hours stay the same when the clocks change. */
function pf_news_next( int $after ): int {
	$day = ( new DateTimeImmutable( "@$after" ) )->setTimezone( new DateTimeZone( 'Europe/Helsinki' ) );
	foreach ( PF_NEWS_HOURS as $h ) {
		$t = $day->setTime( $h, 0 )->getTimestamp();
		if ( $t > $after ) {
			return $t;
		}
	}
	return $day->modify( '+1 day' )->setTime( PF_NEWS_HOURS[0], 0 )->getTimestamp();
}

/**
 * Only sources whose terms were read on 1 January 2027.
 * "summary" shows a short summary too, "translate" means the source allows its text to be changed.
 */
function pf_news_defaults(): array {
	return array(
		array( 'on' => 1, 'name' => 'Yle News', 'url' => 'https://yle.fi/rss/news', 'lang' => 'en', 'summary' => 0, 'translate' => 0, 'terms' => 'Headlines may be shown if they are unchanged and link to the article. No pictures, no advertising beside them, no paid services.' ),
		array( 'on' => 1, 'name' => 'City of Helsinki', 'url' => 'https://www.hel.fi/en/news/rss', 'lang' => 'en', 'summary' => 1, 'translate' => 1, 'terms' => 'CC BY 4.0' ),
		array( 'on' => 1, 'name' => 'Finnish Immigration Service', 'url' => 'https://migri.fi/en/press-releases/-/asset_publisher/h86npU2Dqv2l/rss', 'lang' => 'en', 'summary' => 0, 'translate' => 0, 'terms' => 'No reuse terms found, so only the headline and link are shown.' ),
		array( 'on' => 1, 'name' => 'Ministry of Social Affairs and Health', 'url' => 'https://stm.fi/en/frontpage/-/asset_publisher/djBwQGJKJaH3/rss', 'lang' => 'en', 'summary' => 0, 'translate' => 0, 'terms' => 'Government texts may be used with the source named. Commercial use needs permission.' ),
		array( 'on' => 1, 'name' => 'Finland Today', 'url' => 'https://finlandtoday.fi/feed/', 'lang' => 'en', 'summary' => 0, 'translate' => 0, 'terms' => 'No reuse terms found, so only the headline and link are shown.' ),
		array( 'on' => 1, 'name' => 'Daily Finland', 'url' => 'https://www.dailyfinland.fi/feed/national-rss.xml', 'lang' => 'en', 'summary' => 0, 'translate' => 0, 'terms' => 'No reuse terms found, so only the headline and link are shown.' ),
		array( 'on' => 1, 'name' => 'City of Vantaa', 'url' => 'https://www.vantaa.fi/en/rss/topical/all', 'lang' => 'en', 'summary' => 0, 'translate' => 0, 'terms' => 'No reuse terms found, so only the headline and link are shown.' ),
		array( 'on' => 0, 'name' => 'City of Helsinki, in Finnish', 'url' => 'https://www.hel.fi/fi/uutiset/rss', 'lang' => 'fi', 'summary' => 1, 'translate' => 1, 'terms' => 'CC BY 4.0' ),
	);
}
function pf_news_options(): array {
	return wp_parse_args( (array) get_option( 'pf_news', array() ), array( 'sources' => pf_news_defaults(), 'days' => 30, 'key' => '' ) );
}

/* ---- Collecting ---- */

add_action( 'pf_news', 'pf_news_collect' );
function pf_news_collect(): void {
	if ( get_transient( 'pf_news_busy' ) ) {
		return;
	}
	set_transient( 'pf_news_busy', 1, 5 * MINUTE_IN_SECONDS );
	$o      = pf_news_options();
	$since  = time() - $o['days'] * DAY_IN_SECONDS;
	$report = array();
	foreach ( $o['sources'] as $s ) {
		if ( $s['on'] ) {
			$report[ $s['url'] ] = array( time(), pf_news_read( $s, $since ) );
		}
	}
	update_option( 'pf_news_report', $report, false );
	// Old items go, so that people in old news are not kept here for ever.
	foreach ( get_posts( array( 'post_type' => 'pf_news', 'post_status' => array( 'publish', 'draft', 'pending', 'trash' ), 'date_query' => array( array( 'before' => gmdate( 'Y-m-d H:i:s', $since ), 'column' => 'post_date_gmt' ) ), 'numberposts' => 500, 'fields' => 'ids' ) ) as $id ) {
		wp_delete_post( $id, true );
	}
	delete_transient( 'pf_news_busy' );
}

/** Reads one source and says how it went. */
function pf_news_read( array $s, int $since ): string {
	if ( 'en' !== $s['lang'] && ! $s['translate'] ) {
		return 'Skipped: translating needs the publisher\'s permission.';
	}
	if ( 'en' !== $s['lang'] && '' === pf_news_key() ) {
		return 'Skipped: no translation key yet.';
	}
	require_once ABSPATH . WPINC . '/feed.php';
	$short = static fn() => 10 * MINUTE_IN_SECONDS;
	add_filter( 'wp_feed_cache_transient_lifetime', $short );
	$feed = fetch_feed( $s['url'] );
	remove_filter( 'wp_feed_cache_transient_lifetime', $short );
	if ( is_wp_error( $feed ) ) {
		return 'Could not be read: ' . $feed->get_error_message();
	}
	$new = array();
	foreach ( $feed->get_items( 0, 30 ) as $item ) {
		$url   = esc_url_raw( html_entity_decode( (string) $item->get_permalink(), ENT_QUOTES ), array( 'http', 'https' ) );
		$title = trim( wp_strip_all_tags( html_entity_decode( (string) $item->get_title(), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
		$time  = (int) $item->get_date( 'U' );
		if ( ! $url || '' === $title || $time < $since || $time > time() + DAY_IN_SECONDS || in_array( $url, array_column( $new, 'url' ), true ) || pf_news_known( $url ) ) {
			continue;
		}
		$text  = $s['summary'] ? wp_trim_words( wp_strip_all_tags( html_entity_decode( (string) $item->get_description(), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ), 30, '…' ) : '';
		$new[] = array( 'url' => $url, 'title' => $title, 'text' => $text, 'time' => min( $time, time() ), 'was' => '' );
	}
	if ( $new && 'en' !== $s['lang'] ) {
		$en = pf_translate( array_merge( array_column( $new, 'title' ), array_column( $new, 'text' ) ), $s['lang'] );
		if ( is_wp_error( $en ) ) {
			return 'Not translated, will try again: ' . $en->get_error_message();
		}
		foreach ( $new as $i => $n ) {
			$new[ $i ] = array( 'title' => $en[ $i ], 'text' => $en[ $i + count( $new ) ], 'was' => $n['title'] ) + $n;
		}
	}
	foreach ( $new as $n ) {
		wp_insert_post( wp_slash( array(
			'post_type'     => 'pf_news',
			'post_status'   => 'publish',
			'post_title'    => $n['title'],
			'post_name'     => md5( $n['url'] ),
			'post_date_gmt' => gmdate( 'Y-m-d H:i:s', $n['time'] ),
			'post_date'     => wp_date( 'Y-m-d H:i:s', $n['time'] ),
			'meta_input'    => array( '_pf_url' => $n['url'], '_pf_source' => $s['name'], '_pf_feed' => $s['url'], '_pf_summary' => $n['text'], '_pf_was' => $n['was'], '_pf_lang' => $s['lang'], '_pf_cc' => str_starts_with( $s['terms'], 'CC BY 4.0' ) ? 1 : '' ),
		) ) );
	}
	return sprintf( '%d new.', count( $new ) );
}

/** Also true for an item that was binned, so a hidden headline does not come back. */
function pf_news_known( string $url ): bool {
	global $wpdb;
	return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta m JOIN $wpdb->posts p ON p.ID = m.post_id WHERE m.meta_key = '_pf_url' AND m.meta_value = %s AND p.post_type = 'pf_news' LIMIT 1", $url ) );
}

/* ---- Translating, with a DeepL key ---- */

function pf_news_key(): string {
	$raw = base64_decode( pf_news_options()['key'], true );
	$n   = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
	if ( ! $raw || strlen( $raw ) <= $n ) {
		return '';
	}
	$plain = sodium_crypto_secretbox_open( substr( $raw, $n ), substr( $raw, 0, $n ), pf_mail_key() );
	return false === $plain ? '' : $plain;
}

/** @return string[]|WP_Error in the same order */
function pf_translate( array $texts, string $from ) {
	$key  = pf_news_key();
	$host = str_ends_with( $key, ':fx' ) ? 'https://api-free.deepl.com' : 'https://api.deepl.com';
	$out  = array();
	foreach ( array_chunk( $texts, 50, true ) as $part ) {
		$send = array_filter( $part, 'strlen' );
		$got  = array();
		if ( $send ) {
			$r = wp_remote_post( $host . '/v2/translate', array(
				'timeout' => 20,
				'headers' => array( 'Authorization' => 'DeepL-Auth-Key ' . $key, 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( array( 'text' => array_values( $send ), 'source_lang' => strtoupper( $from ), 'target_lang' => 'EN-GB' ) ),
			) );
			if ( is_wp_error( $r ) ) {
				return $r;
			}
			$code = wp_remote_retrieve_response_code( $r );
			$got  = json_decode( wp_remote_retrieve_body( $r ), true )['translations'] ?? null;
			if ( 200 !== $code || ! is_array( $got ) || count( $got ) !== count( $send ) ) {
				return new WP_Error( 'pf_translate', array( 403 => 'DeepL did not accept the key.', 456 => 'The DeepL character limit is used up.' )[ $code ] ?? "DeepL answered $code." );
			}
			$got = array_combine( array_keys( $send ), array_map( static fn( $t ) => sanitize_text_field( $t['text'] ?? '' ), $got ) );
		}
		foreach ( array_keys( $part ) as $i ) {
			$out[ $i ] = $got[ $i ] ?? '';
		}
	}
	return $out;
}

/* ---- Showing ---- */

function pf_news_list( int $count, int $page = 1, string $source = '', bool $pager = false ): string {
	$q = new WP_Query( array( 'post_type' => 'pf_news', 'post_status' => 'publish', 'posts_per_page' => $count, 'paged' => $page ) + ( $source ? array( 'meta_key' => '_pf_source', 'meta_value' => $source ) : array() ) );
	if ( ! $q->posts ) {
		return '';
	}
	$html = '<ul class="pf-news">';
	foreach ( $q->posts as $p ) {
		$note = pf_meta( 'was', $p->ID ) ? ', translated automatically from Finnish' : '';
		if ( 'sv' === pf_meta( 'lang', $p->ID ) && $note ) {
			$note = ', translated automatically from Swedish';
		}
		$cc    = pf_meta( 'cc', $p->ID ) ? ', <a href="https://creativecommons.org/licenses/by/4.0/" rel="license noopener">CC BY 4.0</a>' . ( pf_meta( 'summary', $p->ID ) ? ', shortened' : '' ) : '';
		$html .= sprintf(
			'<li><h3><a href="%s" rel="noopener">%s</a></h3>%s<p class="from">%s, <time datetime="%s">%s</time>%s%s</p></li>',
			esc_url( pf_meta( 'url', $p->ID ) ), esc_html( $p->post_title ),
			pf_meta( 'summary', $p->ID ) ? '<p>' . esc_html( pf_meta( 'summary', $p->ID ) ) . '</p>' : '',
			esc_html( pf_meta( 'source', $p->ID ) ), esc_attr( get_the_date( 'c', $p ) ), esc_html( get_the_date( 'j F', $p ) ), esc_html( $note ), $cc
		);
	}
	$html .= '</ul>';
	if ( $pager && ( $page > 1 || $page < $q->max_num_pages ) ) {
		$html .= '<p class="pf-more-news">' . ( $page > 1 ? sprintf( '<a href="%s">Newer</a> ', esc_url( add_query_arg( 'pg', $page - 1 ) ) ) : '' ) . ( $page < $q->max_num_pages ? sprintf( '<a href="%s">Older</a>', esc_url( add_query_arg( 'pg', $page + 1 ) ) ) : '' ) . '</p>';
	}
	return $html;
}

add_shortcode( 'pf_news', function () {
	$names = array_unique( array_column( array_filter( pf_news_options()['sources'], static fn( $s ) => $s['on'] ), 'name' ) );
	$from  = isset( $_GET['from'] ) && is_string( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '';
	$from  = in_array( $from, $names, true ) ? $from : '';
	$html  = '<form class="filters" method="get"><label>Source<select name="from"><option value="">All sources</option>';
	foreach ( $names as $n ) {
		$html .= sprintf( '<option%s>%s</option>', selected( $from, $n, false ), esc_html( $n ) );
	}
	$html .= '</select></label><button>Show</button></form>';
	return $html . ( pf_news_list( 20, max( 1, absint( $_GET['pg'] ?? 1 ) ), $from, true ) ?: '<p class="empty">No news here yet.</p>' ) . '<p class="small">Each headline opens the original article on the publisher\'s own site.</p>';
} );

/* ---- Admin ---- */

add_filter( 'manage_pf_news_posts_columns', static fn() => array( 'cb' => '<input type="checkbox">', 'title' => 'Headline', 'pf_source' => 'Source', 'pf_was' => 'Original headline', 'date' => 'Date' ) );
add_action( 'manage_pf_news_posts_custom_column', function ( string $col, int $id ) {
	if ( 'pf_source' === $col ) {
		printf( '<a href="%s">%s</a>', esc_url( pf_meta( 'url', $id ) ), esc_html( pf_meta( 'source', $id ) ) );
	} elseif ( 'pf_was' === $col ) {
		echo esc_html( pf_meta( 'was', $id ) );
	}
}, 10, 2 );
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=pf_news', 'News sources', 'Sources', 'manage_options', 'pakistani-fi-news', 'pf_news_page' );
} );

function pf_news_page(): void {
	$o      = pf_news_options();
	$report = (array) get_option( 'pf_news_report', array() );
	echo '<div class="wrap"><h1>News sources</h1>' . ( isset( $_GET['done'] ) ? '<div class="notice notice-success"><p>Saved.</p></div>' : '' );
	echo '<p>News is collected and published by itself every day at 8:00, 12:00, 15:00, 18:00 and 21:00 Finnish time, or at the first visit to the site after that. To hide one headline, move it to the bin under News.</p><p><strong>Before you add a source,</strong> read its terms. Linking to an article is allowed, but copying or translating its text needs the publisher\'s permission or an open licence.</p>';
	printf( '<form method="post" action="%s"><input type="hidden" name="action" value="pf_news">', esc_url( admin_url( 'admin-post.php' ) ) );
	wp_nonce_field( 'pf_news' );
	echo '<table class="widefat striped"><thead><tr><th>On</th><th>Name and feed address</th><th>Language</th><th>Allowed</th><th>Terms</th><th>Last time</th></tr></thead><tbody>';
	foreach ( array_merge( $o['sources'], array( array( 'on' => 0, 'name' => '', 'url' => '', 'lang' => 'en', 'summary' => 0, 'translate' => 0, 'terms' => '' ) ) ) as $i => $s ) {
		$langs = '';
		foreach ( array( 'en' => 'English', 'fi' => 'Finnish', 'sv' => 'Swedish' ) as $k => $l ) {
			$langs .= sprintf( '<option value="%s"%s>%s</option>', $k, selected( $s['lang'], $k, false ), $l );
		}
		$last = $report[ $s['url'] ] ?? null;
		printf(
			'<tr><td><input type="checkbox" name="s[%1$d][on]" value="1" aria-label="On"%2$s></td><td><input type="text" name="s[%1$d][name]" value="%3$s" placeholder="New source" aria-label="Name" class="regular-text"><br><input name="s[%1$d][url]" type="url" value="%4$s" placeholder="https://" aria-label="Feed address" class="regular-text"></td><td><select name="s[%1$d][lang]" aria-label="Language">%5$s</select></td><td><label><input type="checkbox" name="s[%1$d][summary]" value="1"%6$s> Short summary</label><br><label><input type="checkbox" name="s[%1$d][translate]" value="1"%7$s> Translation</label></td><td><textarea name="s[%1$d][terms]" rows="2" aria-label="Terms">%8$s</textarea></td><td>%9$s</td></tr>',
			$i, checked( (bool) $s['on'], true, false ), esc_attr( $s['name'] ), esc_attr( $s['url'] ), $langs, checked( (bool) $s['summary'], true, false ), checked( (bool) $s['translate'], true, false ), esc_textarea( $s['terms'] ),
			$last ? esc_html( wp_date( 'j F, H:i', $last[0] ) . ': ' . $last[1] ) : ''
		);
	}
	echo '</tbody></table><p>To remove a source, clear its address.</p><table class="form-table">';
	printf( '<tr><th><label for="days">Keep news for</label></th><td><input id="days" name="days" type="number" min="3" max="90" value="%d"> days</td></tr>', (int) $o['days'] );
	printf( '<tr><th><label for="key">DeepL translation key</label></th><td><input id="key" name="key" type="password" class="regular-text" autocomplete="new-password" placeholder="%s"> <p class="description">Only needed for sources in Finnish or Swedish. It is stored encrypted.</p></td></tr>', '' !== pf_news_key() ? 'Saved. Leave empty to keep it.' : '' );
	echo '</table><p><button class="button button-primary">Save and collect news now</button></p></form></div>';
}

add_action( 'admin_post_pf_news', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'pf_news' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$new = array( 'sources' => array(), 'days' => max( 3, min( 90, absint( $_POST['days'] ?? 30 ) ) ), 'key' => pf_news_options()['key'] );
	foreach ( (array) wp_unslash( $_POST['s'] ?? array() ) as $s ) {
		$url = esc_url_raw( trim( (string) ( $s['url'] ?? '' ) ), array( 'http', 'https' ) );
		if ( $url ) {
			$new['sources'][] = array( 'on' => empty( $s['on'] ) ? 0 : 1, 'name' => sanitize_text_field( $s['name'] ?? '' ) ?: wp_parse_url( $url, PHP_URL_HOST ), 'url' => $url, 'lang' => in_array( $s['lang'] ?? '', array( 'fi', 'sv' ), true ) ? $s['lang'] : 'en', 'summary' => empty( $s['summary'] ) ? 0 : 1, 'translate' => empty( $s['translate'] ) ? 0 : 1, 'terms' => sanitize_text_field( $s['terms'] ?? '' ) );
		}
	}
	$key = trim( sanitize_text_field( wp_unslash( (string) ( $_POST['key'] ?? '' ) ) ) );
	if ( '' !== $key ) {
		$nonce      = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$new['key'] = base64_encode( $nonce . sodium_crypto_secretbox( $key, $nonce, pf_mail_key() ) );
	}
	update_option( 'pf_news', $new, false );
	pf_news_collect();
	wp_safe_redirect( admin_url( 'edit.php?post_type=pf_news&page=pakistani-fi-news&done=1' ) );
	exit;
} );

/* ---- The page and its menu link ---- */

function pf_add_news_page(): void {
	$page = pf_page( 'news', 'News from Finland', '[pf_news]' );
	update_option( 'pf_news_added', 1 );
	$menu = wp_get_nav_menu_object( 'Main' );
	if ( $menu && $page && ! array_filter( wp_get_nav_menu_items( $menu ) ?: array(), static fn( $i ) => str_contains( $i->url, '/news/' ) ) ) {
		wp_update_nav_menu_item( $menu->term_id, 0, array( 'menu-item-title' => 'News', 'menu-item-url' => get_permalink( $page ), 'menu-item-status' => 'publish' ) );
	}
}
// A site set up with an earlier version gets the page by itself, once.
add_action( 'init', function () {
	if ( get_option( 'pf_built' ) && ! get_option( 'pf_news_added' ) ) {
		pf_add_news_page();
	}
}, 50 );
