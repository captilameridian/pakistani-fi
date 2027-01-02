<?php
get_header();
$type  = is_post_type_archive() ? get_query_var( 'post_type' ) : 'post';
$lists = array(
	'pf_event'   => array( isset( $_GET['past'] ) ? 'Past events' : 'Events', isset( $_GET['past'] ) ? 'What has already happened, latest first.' : 'What is coming up, soonest first.', array( 'in' ), 'share-event', 'Share an event', 'event', 'dates' ),
	'pf_highlight' => array( 'Event highlights', 'How it went, in words, pictures and videos.', array( 'in' ), 'share-highlights', 'Share event highlights', 'highlight', 'reads' ),
	'pf_funeral' => array( 'Funeral announcements', 'For all Muslims in Finland, from every community. Newest first.', array( 'in' ), 'announce-funeral', 'Announce a funeral', 'funeral', 'shops' ),
	'pf_listing' => array( 'Directory', 'Pakistani food, shops and services in Finland, reviewed by members.', array( 'type', 'in' ), 'list-business', 'List your business', 'listing', 'shops' ),
	'pf_profile' => array( 'People', 'Business owners and professionals tell how they got here and what helped.', array( 'work', 'in' ), 'share-profile', 'Share your profile', 'person', 'faces' ),
	'post'       => array( 'Guides and stories', 'Practical help, checked and dated, and stories from members.', array(), 'share-story', 'Share your story', 'post', 'reads' ),
);
$l = $lists[ is_string( $type ) && isset( $lists[ $type ] ) ? $type : 'post' ];
$plain = is_search() || is_category() || is_tag() || is_tax() || is_author() || is_date();
if ( $plain ) {
	$l[0] = is_search() ? 'Results for “' . get_search_query( false ) . '”' : wp_strip_all_tags( get_the_archive_title() );
	$l[1] = '';
}
?>
<div class="page-head"><div class="wrap">
	<h1><?php echo esc_html( $l[0] ); ?></h1>
	<?php if ( $l[1] ) : ?><p><?php echo esc_html( $l[1] ); ?></p><?php endif; ?>
	<?php if ( pf_has_portal() && ! $plain ) : ?><a class="btn" href="<?php echo esc_url( pf_url( $l[3] ) ); ?>"><?php echo esc_html( $l[4] ); ?></a><?php endif; ?>
</div></div>
<div class="wrap">
	<?php
	if ( 'pf_event' === $type && ! $plain ) {
		$past = isset( $_GET['past'] );
		printf( '<nav class="tabs" aria-label="Events"><a href="%s"%s>Upcoming</a><a href="%s"%s>Past events</a></nav>', esc_url( pf_url( 'events' ) ), $past ? '' : ' aria-current="page"', esc_url( add_query_arg( 'past', 1, pf_url( 'events' ) ) ), $past ? ' aria-current="page"' : '' );
	}
	if ( 'pf_funeral' === $type && ! $plain ) {
		printf( '<nav class="tabs" aria-label="Funerals"><a href="%s" aria-current="page">Announcements</a><a href="%s">Funeral guide</a></nav>', esc_url( pf_url( 'funerals' ) ), esc_url( pf_url( 'funeral-guide' ) ) );
		pf_verse();
	}
	if ( ! $plain && $l[2] ) {
		pf_filters( $l[2] );
	}
	if ( have_posts() ) {
		printf( '<ul class="%s">', esc_attr( $plain ? 'reads' : $l[6] ) );
		while ( have_posts() ) {
			the_post();
			pf_card( $plain ? 'post' : $l[5] );
		}
		echo '</ul>';
		the_posts_pagination( array( 'mid_size' => 1 ) );
	} else {
		echo '<p class="empty">' . ( 'pf_funeral' === $type ? 'There are no announcements.' : 'Nothing here yet.' ) . '</p>';
	}
	if ( 'pf_listing' === $type && pf_has_page( 'embassy' ) ) {
		printf( '<p>Need a passport or a document attested? <a href="%s">Embassy and consulate contacts</a></p>', esc_url( pf_url( 'embassy' ) ) );
	}
	if ( 'pf_event' === $type ) {
		printf( '<p>Been to something good? <a href="%s">See event highlights</a> or <a href="%s">share your own</a>.</p>', esc_url( pf_url( 'highlights' ) ), esc_url( pf_url( 'share-highlights' ) ) );
	}
	?>
</div>
<?php
get_footer();
