<?php
/** Content types, their fields, and how they are listed. */
defined( 'ABSPATH' ) || exit;

/** Field definitions drive the admin boxes, the member forms and saving. */
function pf_fields( string $type ): array {
	$fields = array(
		'pf_event'   => array(
			'start' => array( 'Starts', 'datetime-local', true ),
			'end'   => array( 'Ends', 'datetime-local', false ),
			'venue' => array( 'Place and address', 'text', true ),
			'organiser' => array( 'Organiser', 'text', false ),
			'price' => array( 'Price (leave empty if free)', 'text', false ),
			'url'   => array( 'Link for details or tickets', 'url', false ),
		),
		'pf_highlight' => array(
			'day'       => array( 'Date of the event', 'date', true ),
			'venue'     => array( 'Place', 'text', true ),
			'organiser' => array( 'Organiser', 'text', false ),
			'visitors'  => array( 'About how many people came', 'text', false ),
		),
		'pf_funeral' => array(
			'died'       => array( 'Date of death', 'date', false ),
			'prayer'     => array( 'Funeral prayer (Janazah), date and time', 'datetime-local', false ),
			'venue'      => array( 'Mosque or place of the prayer', 'text', false ),
			'address'    => array( 'Full address of the prayer: street, postcode and city', 'text', false ),
			'burial_at'  => array( 'Burial, date and time', 'datetime-local', false ),
			'burial'     => array( 'Cemetery', 'text', false ),
			'burial_address' => array( 'Full address of the cemetery: street, postcode and city', 'text', false ),
			'condolence' => array( 'Condolences: time and full address', 'text', false ),
			'rsvp'       => array( 'RSVP link, if the organiser wants to know how many are coming', 'url', false ),
			'contact'    => array( 'Organiser name, shown to everyone', 'text', false ),
			'phone'      => array( 'Organiser phone number, shown to everyone', 'tel', false ),
			'family'     => array( 'Names of the grieving family, one on each line', 'textarea', false ),
			'instructions' => array( 'Instructions from the organiser, such as parking or what to bring', 'textarea', false ),
			'relation'   => array( 'Link to the family, such as son or mosque, seen only by moderators', 'text', true ),
		),
		'pf_visit'   => array(
			'start'         => array( 'Visit starts, date and time', 'datetime-local', true ),
			'end'           => array( 'Visit ends, date and time', 'datetime-local', false ),
			'venue'         => array( 'Venue', 'text', true ),
			'address'       => array( 'Full address: street, postcode and city', 'text', true ),
			'contact'       => array( 'Contact person, shown to everyone', 'text', true ),
			'phone'         => array( 'Contact phone number, shown to everyone', 'tel', false ),
			'contact_email' => array( 'Contact email, shown to everyone', 'email', false ),
			'url'           => array( 'Link for booking an appointment', 'url', false ),
			'bring'         => array( 'What to bring, such as documents, photos and fees', 'textarea', false ),
			'position'      => array( 'Your position at the embassy or consulate, seen only by moderators', 'text', true ),
		),
		'pf_listing' => array(
			'address' => array( 'Street address', 'text', false ),
			'phone'   => array( 'Phone', 'tel', false ),
			'email'   => array( 'Public email', 'email', false ),
			'url'     => array( 'Website', 'url', false ),
			'hours'   => array( 'Opening hours', 'text', false ),
		),
		'pf_profile' => array(
			'role'    => array( 'Role or profession', 'text', true ),
			'company' => array( 'Company or workplace', 'text', false ),
			'advice'  => array( 'One piece of advice for newcomers', 'text', false ),
			'url'     => array( 'Website or LinkedIn', 'url', false ),
		),
	);
	return $fields[ $type ] ?? array();
}

const PF_TOP_CITIES = array( 'Helsinki', 'Espoo', 'Vantaa', 'Turku', 'Tampere' );

/** Every municipality in Finland that calls itself a city (kaupunki), checked in December 2026. */
function pf_cities(): array {
	return array_merge( PF_TOP_CITIES, array(
		'Akaa', 'Alajärvi', 'Alavus', 'Forssa', 'Haapajärvi', 'Haapavesi', 'Hamina', 'Hanko', 'Harjavalta', 'Heinola', 'Huittinen', 'Hyvinkää',
		'Hämeenlinna', 'Iisalmi', 'Ikaalinen', 'Imatra', 'Joensuu', 'Jyväskylä', 'Jämsä', 'Järvenpää', 'Kaarina', 'Kajaani', 'Kalajoki', 'Kangasala',
		'Kankaanpää', 'Kannus', 'Karkkila', 'Kaskinen', 'Kauhajoki', 'Kauhava', 'Kauniainen', 'Kemi', 'Kemijärvi', 'Kerava', 'Keuruu', 'Kitee',
		'Kiuruvesi', 'Kokemäki', 'Kokkola', 'Kotka', 'Kouvola', 'Kristiinankaupunki', 'Kuhmo', 'Kuopio', 'Kurikka', 'Kuusamo', 'Lahti', 'Laitila',
		'Lappeenranta', 'Lapua', 'Lieksa', 'Lohja', 'Loimaa', 'Loviisa', 'Maarianhamina', 'Mikkeli', 'Mänttä-Vilppula', 'Naantali', 'Nivala', 'Nokia',
		'Nurmes', 'Närpiö', 'Orimattila', 'Orivesi', 'Oulainen', 'Oulu', 'Outokumpu', 'Paimio', 'Parainen', 'Parkano', 'Pieksämäki', 'Pietarsaari', 'Pori',
		'Porvoo', 'Pudasjärvi', 'Pyhäjärvi', 'Raahe', 'Raasepori', 'Raisio', 'Rauma', 'Riihimäki', 'Rovaniemi', 'Saarijärvi', 'Salo', 'Sastamala',
		'Savonlinna', 'Seinäjoki', 'Somero', 'Suonenjoki', 'Tornio', 'Ulvila', 'Uusikaarlepyy', 'Uusikaupunki', 'Vaasa', 'Valkeakoski', 'Varkaus',
		'Viitasaari', 'Virrat', 'Ylivieska', 'Ylöjärvi', 'Ähtäri', 'Äänekoski',
	), array( 'Online', 'Other places' ) );
}

/* City lists: five well-known cities first, then A to Ö, then the two catch-alls. */
add_filter( 'get_terms', function ( $terms, $taxonomies, $args ) {
	if ( array( 'pf_city' ) !== array_values( (array) $taxonomies ) || ! $terms || ! is_array( $terms ) || ! empty( $args['number'] ) || 'name' !== ( $args['orderby'] ?? '' ) || ! reset( $terms ) instanceof WP_Term ) {
		return $terms;
	}
	$first = array_flip( PF_TOP_CITIES );
	$last  = array( 'Online' => 1, 'Other places' => 2 );
	// Finnish puts Å, Ä and Ö after Z, as these signs do.
	$key = static fn( WP_Term $t ) => array( isset( $first[ $t->name ] ) ? 0 : ( isset( $last[ $t->name ] ) ? 2 : 1 ), $first[ $t->name ] ?? $last[ $t->name ] ?? 0, strtr( mb_strtolower( $t->name ), array( 'å' => '{', 'ä' => '|', 'ö' => '}' ) ) );
	usort( $terms, static fn( $a, $b ) => $key( $a ) <=> $key( $b ) );
	return $terms;
}, 10, 3 );

function pf_add_cities(): void {
	foreach ( pf_cities() as $city ) {
		term_exists( $city, 'pf_city' ) || wp_insert_term( $city, 'pf_city' );
	}
	update_option( 'pf_cities_added', 1 );
}
// A site set up with an earlier version gets the new cities by itself, once.
add_action( 'init', function () {
	if ( get_option( 'pf_built' ) && ! get_option( 'pf_cities_added' ) ) {
		pf_add_cities();
	}
}, 30 );

function pf_register_content(): void {
	$types = array(
		'pf_event'   => array( 'Events', 'Event', 'events', 'dashicons-calendar-alt' ),
		'pf_highlight' => array( 'Event highlights', 'Highlight', 'highlights', 'dashicons-images-alt2' ),
		'pf_funeral' => array( 'Funerals', 'Funeral announcement', 'funerals', 'dashicons-megaphone' ),
		'pf_listing' => array( 'Directory', 'Listing', 'directory', 'dashicons-store' ),
		'pf_profile' => array( 'People', 'Profile', 'people', 'dashicons-id' ),
	);
	foreach ( $types as $type => $t ) {
		register_post_type( $type, array(
			'labels'       => array(
				'name'          => $t[0],
				'singular_name' => $t[1],
				'add_new_item'  => 'Add ' . strtolower( $t[1] ),
				'edit_item'     => 'Edit ' . strtolower( $t[1] ),
				'not_found'     => 'Nothing here yet.',
			),
			'public'       => true,
			'has_archive'  => $t[2],
			'rewrite'      => array( 'slug' => $t[2], 'with_front' => false ),
			'menu_icon'    => $t[3],
			'supports'     => 'pf_listing' === $type
				? array( 'title', 'editor', 'thumbnail', 'excerpt', 'author', 'comments' )
				: array( 'title', 'editor', 'thumbnail', 'excerpt', 'author' ),
			'show_in_rest' => false,
		) );
	}
	// Visits have no pages of their own. The embassy page lists them.
	register_post_type( 'pf_visit', array(
		'labels'       => array( 'name' => 'Consular visits', 'singular_name' => 'Consular visit', 'add_new_item' => 'Add consular visit', 'edit_item' => 'Edit consular visit', 'not_found' => 'Nothing here yet.' ),
		'public'       => false,
		'show_ui'      => true,
		'menu_icon'    => 'dashicons-building',
		'supports'     => array( 'title', 'editor', 'author' ),
		'show_in_rest' => false,
	) );
	$tax = static fn( $name, $slug, $types ) => array( $types, array(
		'label'             => $name,
		'hierarchical'      => true,
		'show_admin_column' => true,
		'show_in_rest'      => true,
		'rewrite'           => array( 'slug' => $slug, 'with_front' => false ),
	) );
	foreach ( array(
		'pf_city'  => $tax( 'Cities', 'city', array( 'pf_event', 'pf_highlight', 'pf_funeral', 'pf_visit', 'pf_listing', 'pf_profile', 'post' ) ),
		'pf_trade' => $tax( 'Business types', 'business-type', array( 'pf_listing' ) ),
		'pf_field' => $tax( 'Fields of work', 'field', array( 'pf_profile' ) ),
	) as $key => $def ) {
		register_taxonomy( $key, $def[0], $def[1] );
	}
}
add_action( 'init', 'pf_register_content' );

function pf_meta( string $key, ?int $id = null ): string {
	return (string) get_post_meta( $id ?? get_the_ID(), '_pf_' . $key, true );
}

function pf_clean( string $value, string $input ): string {
	$value = trim( wp_unslash( $value ) );
	switch ( $input ) {
		case 'url':
			return esc_url_raw( $value, array( 'http', 'https' ) );
		case 'textarea':
			return mb_substr( sanitize_textarea_field( $value ), 0, 2000 );
		case 'email':
			return sanitize_email( $value );
		case 'date':
			$d = DateTime::createFromFormat( '!Y-m-d', $value );
			return $d && $d->format( 'Y-m-d' ) === $value ? $value : '';
		case 'datetime-local':
			$d = DateTime::createFromFormat( 'Y-m-d\TH:i', substr( $value, 0, 16 ) );
			return $d ? $d->format( 'Y-m-d H:i' ) : '';
		default:
			return mb_substr( sanitize_text_field( $value ), 0, 300 );
	}
}

/** Formats an event time, which is stored as local Finnish time. */
function pf_when( string $format, string $key = 'start', ?int $id = null ): string {
	$raw = pf_meta( $key, $id );
	if ( ! $raw ) {
		return '';
	}
	$d = date_create( $raw, wp_timezone() );
	return $d ? wp_date( $format, $d->getTimestamp() ) : '';
}

function pf_term( string $tax, ?int $id = null ): string {
	$terms = get_the_terms( $id ?? get_the_ID(), $tax );
	return $terms && ! is_wp_error( $terms ) ? implode( ', ', wp_list_pluck( $terms, 'name' ) ) : '';
}

/* Lists: ?in=<city> filters any list, events show what is still ahead, soonest first. */
function pf_upcoming(): array {
	// An event stays listed until it ends. Without an end time, that is the end of its first day.
	$now   = current_time( 'Y-m-d H:i' );
	$today = current_time( 'Y-m-d' ) . ' 00:00';
	return array(
		'relation'  => 'AND',
		'pf_start'  => array( 'key' => '_pf_start', 'compare' => 'EXISTS' ),
		array(
			'relation' => 'OR',
			array( 'key' => '_pf_start', 'value' => $now, 'compare' => '>=' ),
			array( 'key' => '_pf_end', 'value' => $now, 'compare' => '>=' ),
			// Midnight means "time not announced", so the event stays for the whole day.
			array( 'key' => '_pf_end', 'value' => $today ),
			array(
				'relation' => 'AND',
				array( 'key' => '_pf_start', 'value' => $today, 'compare' => '>=' ),
				array(
					'relation' => 'OR',
					array( 'key' => '_pf_end', 'compare' => 'NOT EXISTS' ),
					array( 'key' => '_pf_end', 'value' => '' ),
				),
			),
		),
	);
}

/** The same rule for one event. */
function pf_event_over( ?int $id = null ): bool {
	$start = pf_meta( 'start', $id );
	$end   = pf_meta( 'end', $id ) ?: substr( $start, 0, 10 ) . ' 00:00';
	$end   = str_ends_with( $end, ' 00:00' ) ? substr( $end, 0, 10 ) . ' 23:59' : $end;
	return $start && max( $start, $end ) < current_time( 'Y-m-d H:i' );
}

add_action( 'pre_get_posts', function ( WP_Query $q ) {
	if ( is_admin() || ! $q->is_main_query() ) {
		return;
	}
	if ( ! $q->is_post_type_archive( array( 'pf_event', 'pf_highlight', 'pf_funeral', 'pf_listing', 'pf_profile' ) ) && ! $q->is_home() ) {
		return;
	}
	$tax = array();
	foreach ( array( 'in' => 'pf_city', 'type' => 'pf_trade', 'work' => 'pf_field' ) as $param => $taxonomy ) {
		$slug = isset( $_GET[ $param ] ) && is_string( $_GET[ $param ] ) ? sanitize_title( wp_unslash( $_GET[ $param ] ) ) : '';
		if ( $slug ) {
			$tax[] = array( 'taxonomy' => $taxonomy, 'field' => 'slug', 'terms' => $slug );
		}
	}
	if ( $tax ) {
		$q->set( 'tax_query', $tax );
	}
	if ( $q->is_post_type_archive( 'pf_event' ) ) {
		if ( isset( $_GET['past'] ) ) {
			// Everything that is not upcoming, so that no event is in both lists or in neither.
			$q->set( 'post__not_in', get_posts( array( 'post_type' => 'pf_event', 'numberposts' => -1, 'fields' => 'ids', 'meta_query' => pf_upcoming() ) ) );
			$q->set( 'meta_query', array( 'pf_start' => array( 'key' => '_pf_start', 'compare' => 'EXISTS' ) ) );
			$q->set( 'orderby', array( 'pf_start' => 'DESC' ) );
		} else {
			$q->set( 'meta_query', pf_upcoming() );
			$q->set( 'orderby', array( 'pf_start' => 'ASC' ) );
		}
		$q->set( 'posts_per_page', 20 );
	}
	if ( $q->is_post_type_archive( 'pf_highlight' ) ) {
		$q->set( 'meta_key', '_pf_day' );
		$q->set( 'orderby', array( 'meta_value' => 'DESC' ) );
		$q->set( 'posts_per_page', 18 );
	}
	if ( $q->is_post_type_archive( 'pf_listing' ) ) {
		$q->set( 'orderby', 'title' );
		$q->set( 'order', 'ASC' );
		$q->set( 'posts_per_page', 24 );
	}
} );

/* Admin boxes. */
add_action( 'add_meta_boxes', function () {
	foreach ( array( 'pf_event', 'pf_highlight', 'pf_funeral', 'pf_visit', 'pf_listing', 'pf_profile' ) as $type ) {
		add_meta_box( 'pf_details', 'Details', 'pf_details_box', $type, 'normal', 'high' );
	}
} );

function pf_details_box( WP_Post $post ): void {
	wp_nonce_field( 'pf_details', 'pf_details_nonce' );
	echo '<table class="form-table">';
	foreach ( pf_fields( $post->post_type ) as $key => $f ) {
		$value = pf_meta( $key, $post->ID );
		if ( 'datetime-local' === $f[1] ) {
			$value = str_replace( ' ', 'T', $value );
		}
		if ( 'textarea' === $f[1] ) {
			printf( '<tr><th><label for="pf_%1$s">%2$s</label></th><td><textarea class="large-text" rows="4" maxlength="2000" id="pf_%1$s" name="pf_%1$s">%3$s</textarea></td></tr>', esc_attr( $key ), esc_html( $f[0] ), esc_textarea( $value ) );
			continue;
		}
		printf(
			'<tr><th><label for="pf_%1$s">%2$s</label></th><td><input class="large-text" id="pf_%1$s" name="pf_%1$s" type="%3$s" value="%4$s"></td></tr>',
			esc_attr( $key ), esc_html( $f[0] ), esc_attr( $f[1] ), esc_attr( $value )
		);
	}
	if ( 'pf_listing' === $post->post_type ) {
		$date = pf_meta( 'confirmed', $post->ID );
		printf( '<tr><th>Last confirmed</th><td>%s <label><input type="checkbox" name="pf_confirm" value="1"> I have checked these details today</label></td></tr>', $date ? esc_html( mysql2date( 'j F Y', $date ) ) . '.' : 'Not yet.' );
	}
	if ( 'pf_profile' === $post->post_type ) {
		$listings = get_posts( array( 'post_type' => 'pf_listing', 'numberposts' => 300, 'orderby' => 'title', 'order' => 'ASC' ) );
		echo '<tr><th><label for="pf_listing">Their directory listing</label></th><td><select id="pf_listing" name="pf_listing"><option value="">None</option>';
		foreach ( $listings as $l ) {
			printf( '<option value="%d"%s>%s</option>', $l->ID, selected( (int) pf_meta( 'listing', $post->ID ), $l->ID, false ), esc_html( $l->post_title ) );
		}
		echo '</select></td></tr>';
		$consent = pf_meta( 'consent', $post->ID );
		printf(
			'<tr><th>Consent</th><td><label><input type="checkbox" name="pf_consent" value="1"%s> This person has agreed to this profile being published.</label><p class="description">%s</p></td></tr>',
			checked( (bool) $consent, true, false ),
			$consent ? 'Recorded ' . esc_html( $consent ) : 'A profile cannot be published without it.'
		);
	}
	echo '</table>';
}

add_action( 'save_post', function ( int $id, WP_Post $post ) {
	$fields = pf_fields( $post->post_type );
	if ( ! $fields || wp_is_post_autosave( $id ) || wp_is_post_revision( $id ) ) {
		return;
	}
	if ( isset( $_POST['pf_details_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['pf_details_nonce'] ), 'pf_details' ) && current_user_can( 'edit_post', $id ) ) {
		foreach ( $fields as $key => $f ) {
			if ( isset( $_POST[ 'pf_' . $key ] ) && is_string( $_POST[ 'pf_' . $key ] ) ) {
				update_post_meta( $id, '_pf_' . $key, pf_clean( $_POST[ 'pf_' . $key ], $f[1] ) );
			}
		}
		if ( 'pf_listing' === $post->post_type && ! empty( $_POST['pf_confirm'] ) ) {
			update_post_meta( $id, '_pf_confirmed', current_time( 'Y-m-d' ) );
		}
		if ( 'pf_profile' === $post->post_type ) {
			update_post_meta( $id, '_pf_listing', absint( $_POST['pf_listing'] ?? 0 ) );
			if ( empty( $_POST['pf_consent'] ) ) {
				delete_post_meta( $id, '_pf_consent' );
			} elseif ( ! pf_meta( 'consent', $id ) ) {
				update_post_meta( $id, '_pf_consent', current_time( 'Y-m-d H:i' ) );
			}
			pf_require_consent( $id );
		}
	}
}, 10, 2 );

/** A profile of a real person goes live only with recorded consent, however it is published. */
function pf_require_consent( int $id ): void {
	if ( 'pf_profile' === get_post_type( $id ) && 'publish' === get_post_status( $id ) && ! pf_meta( 'consent', $id ) ) {
		wp_update_post( array( 'ID' => $id, 'post_status' => 'pending' ) );
		set_transient( 'pf_no_consent_' . get_current_user_id(), 1, 60 );
	}
}
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	// Quick edit, bulk edit and scheduling do not send the details box.
	if ( 'publish' === $new && 'publish' !== $old && 'pf_profile' === $post->post_type && ! isset( $_POST['pf_details_nonce'] ) ) {
		add_action( 'shutdown', static fn() => pf_require_consent( $post->ID ) );
	}
}, 10, 3 );
add_action( 'admin_notices', function () {
	if ( delete_transient( 'pf_no_consent_' . get_current_user_id() ) ) {
		echo '<div class="notice notice-warning"><p>The profile was kept as pending. Tick the consent box once the person has agreed, then publish.</p></div>';
	}
} );

/* Profile pictures come from this site only, so members' email hashes are not sent to Gravatar. */
add_filter( 'bp_core_fetch_avatar_no_grav', '__return_true' );
add_filter( 'pre_get_avatar_data', function ( array $args ) {
	if ( empty( $args['url'] ) && function_exists( 'bp_core_avatar_default' ) ) {
		$args['url'] = bp_core_avatar_default( 'local' );
	}
	return $args;
}, 99 );
