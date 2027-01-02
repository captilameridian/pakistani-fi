<?php
defined( 'ABSPATH' ) || exit;

const PF_LINKEDIN = 'https://www.linkedin.com/company/pakistani-in-finland/';

/** The address can be changed or cleared under Appearance, Customize, Social links. */
add_action( 'customize_register', function ( WP_Customize_Manager $c ) {
	$c->add_section( 'pf_social', array( 'title' => 'Social links' ) );
	$c->add_setting( 'pf_linkedin', array( 'default' => PF_LINKEDIN, 'sanitize_callback' => 'esc_url_raw' ) );
	$c->add_control( 'pf_linkedin', array( 'label' => 'LinkedIn page', 'section' => 'pf_social', 'type' => 'url' ) );
} );

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'custom-logo' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	register_nav_menus( array( 'primary' => 'Main menu' ) );
	add_image_size( 'pf-card', 640, 480, true );
} );
$GLOBALS['content_width'] = 760;

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'pakistani-fi', get_stylesheet_uri(), array(), filemtime( get_stylesheet_directory() . '/style.css' ) );
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}, 20 );

/** The portal plugin supplies the data. Without it the theme still works as a plain blog. */
function pf_has_portal(): bool {
	return function_exists( 'pf_meta' );
}

function pf_url( string $slug ): string {
	return home_url( '/' . $slug . '/' );
}

/** Whether a page is published, so that nothing links to one that was removed. */
function pf_has_page( string $slug ): bool {
	$page = get_page_by_path( $slug );
	return $page && 'publish' === $page->post_status;
}

function pf_example_tag(): void {
	if ( get_post_meta( get_the_ID(), '_pf_sample', true ) ) {
		echo ' <span class="example">Example</span>';
	}
}

/** An event's time in words. Midnight means that the hours are not announced, so only the date shows. */
function pf_event_when( bool $short = false ): string {
	$day   = $short ? 'l' : 'l j F Y';
	$timed = '00:00' !== pf_when( 'H:i' );
	$text  = pf_when( $timed ? $day . ( $short ? ' H:i' : ', H:i' ) : $day );
	$hour  = pf_when( 'H:i', 'end' );
	if ( $short ) {
		// A card shows only the first day, so an event of several days also says when it ends.
		return $hour && pf_when( 'Y-m-d' ) < pf_when( 'Y-m-d', 'end' ) ? $text . ' until ' . pf_when( 'j F', 'end' ) : $text;
	}
	if ( ! $hour ) {
		return $text;
	}
	$open = in_array( $hour, array( '00:00', '23:59' ), true );
	if ( pf_when( 'Y-m-d' ) === pf_when( 'Y-m-d', 'end' ) ) {
		return $open ? $text : "$text to $hour";
	}
	return $text . ' to ' . pf_when( $open ? 'l j F' : 'l j F, H:i', 'end' );
}

/** What Muslims say on hearing of a death: "We belong to Allah, and to Him we return." */
function pf_verse(): void {
	echo '<p class="verse" lang="ar" dir="rtl">إِنَّا لِلّٰهِ وَإِنَّا إِلَيْهِ رَاجِعُونَ</p>';
}

function pf_join_url(): string {
	return get_option( 'users_can_register' ) ? wp_registration_url() : wp_login_url();
}

function pf_card( string $part, array $args = array() ): void {
	get_template_part( 'parts/' . $part, null, $args );
}

/** City, type and profession filters above a list. */
function pf_filters( array $which ): void {
	$defs = array( 'in' => array( 'pf_city', 'All cities', 'City' ), 'type' => array( 'pf_trade', 'All types', 'Type of business' ), 'work' => array( 'pf_field', 'All fields', 'Field of work' ) );
	echo '<form class="filters" method="get">' . ( isset( $_GET['past'] ) ? '<input type="hidden" name="past" value="1">' : '' );
	foreach ( $which as $param ) {
		list( $tax, $all, $label ) = $defs[ $param ];
		$now = isset( $_GET[ $param ] ) && is_string( $_GET[ $param ] ) ? sanitize_title( wp_unslash( $_GET[ $param ] ) ) : '';
		printf( '<label>%s<select name="%s"><option value="">%s</option>', esc_html( $label ), esc_attr( $param ), esc_html( $all ) );
		foreach ( get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) ) as $t ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $t->slug ), selected( $now, $t->slug, false ), esc_html( $t->name ) );
		}
		echo '</select></label>';
	}
	echo '<button>Show</button></form>';
}

add_filter( 'excerpt_length', static fn() => 24 );
add_filter( 'excerpt_more', static fn() => '…' );
