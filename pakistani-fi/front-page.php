<?php
get_header();
$portal = pf_has_portal();
$list   = static fn( string $type, int $n, array $more = array() ) => new WP_Query( $more + array( 'post_type' => $type, 'posts_per_page' => $n, 'no_found_rows' => true, 'ignore_sticky_posts' => true ) );
?>
<section class="hero">
	<div class="wrap">
		<h1>Pakistanis in Finland, all in one place</h1>
		<p>Find people, events, businesses and honest answers near you.<?php if ( ! is_user_logged_in() ) : ?> <a href="<?php echo esc_url( pf_join_url() ); ?>"><?php echo get_option( 'users_can_register' ) ? 'Join for free' : 'Member login'; ?></a><?php endif; ?></p>
		<?php if ( $portal ) : ?>
		<form class="find" action="<?php echo esc_url( pf_url( 'events' ) ); ?>">
			<label for="find-city">What is on in</label>
			<select id="find-city" name="in"><option value="">all of Finland</option><?php
			foreach ( get_terms( array( 'taxonomy' => 'pf_city', 'hide_empty' => false ) ) as $t ) {
				printf( '<option value="%s">%s</option>', esc_attr( $t->slug ), esc_html( $t->name ) );
			}
			?></select>
			<button>Show events</button>
		</form>
		<?php endif; ?>
	</div>
	<?php pf_card( 'scene' ); ?>
</section>

<?php if ( function_exists( 'pf_current_funerals' ) ) : ?>
<section class="wrap">
	<div class="head"><h2>Funeral announcements</h2><a href="<?php echo esc_url( pf_url( 'funerals' ) ); ?>">See all</a></div>
	<?php
	$funerals = pf_current_funerals( 3 );
	if ( $funerals ) {
		echo '<ul class="shops">';
		foreach ( $funerals as $post ) {
			setup_postdata( $post );
			pf_card( 'funeral' );
		}
		echo '</ul>';
		wp_reset_postdata();
	} else {
		printf( '<p class="empty">There are no announcements right now. <a href="%s">Announce a funeral</a>.</p>', esc_url( pf_url( 'announce-funeral' ) ) );
	}
	?>
</section>
<?php endif; ?>

<?php if ( function_exists( 'pf_current_visits' ) && pf_has_page( 'embassy' ) ) : ?>
<section class="wrap">
	<div class="head"><h2>Embassy visits to Finland</h2><a href="<?php echo esc_url( pf_url( 'embassy' ) ); ?>">Embassy contacts</a></div>
	<?php
	$visits = array_slice( pf_current_visits(), 0, 3 );
	if ( $visits ) {
		echo '<ul class="dates">';
		foreach ( $visits as $post ) {
			setup_postdata( $post );
			pf_card( 'visit' );
		}
		echo '</ul>';
		wp_reset_postdata();
	} else {
		echo '<p class="empty">No visits by embassy officials are announced right now.</p>';
	}
	?>
</section>
<?php endif; ?>

<?php if ( $portal ) : ?>
<section class="wrap split">
	<div>
		<div class="head"><h2>Coming up</h2><a href="<?php echo esc_url( pf_url( 'events' ) ); ?>">All events</a></div>
		<?php
		$q = $list( 'pf_event', 5, array( 'meta_query' => pf_upcoming(), 'orderby' => array( 'pf_start' => 'ASC' ) ) );
		if ( $q->have_posts() ) {
			echo '<ul class="dates">';
			while ( $q->have_posts() ) {
				$q->the_post();
				pf_card( 'event' );
			}
			echo '</ul>';
		} else {
			printf( '<p class="empty">No events yet. <a href="%s">Share the first one</a>.</p>', esc_url( pf_url( 'share-event' ) ) );
		}
		wp_reset_postdata();
		?>
	</div>
	<?php if ( function_exists( 'bbp_get_topic_post_type' ) ) : ?>
	<div class="talk">
		<div class="head"><h2>In the forum</h2><a href="<?php echo esc_url( pf_url( 'forums' ) ); ?>">All topics</a></div>
		<?php
		$q = $list( bbp_get_topic_post_type(), 4, array( 'post_status' => bbp_get_public_status_id(), 'meta_key' => '_bbp_last_active_time', 'orderby' => 'meta_value', 'meta_type' => 'DATETIME' ) );
		if ( $q->have_posts() ) {
			echo '<ul>';
			while ( $q->have_posts() ) {
				$q->the_post();
				$n = (int) bbp_get_topic_reply_count( get_the_ID(), true );
				echo '<li><a href="' . esc_url( bbp_get_topic_permalink( get_the_ID() ) ) . '">' . esc_html( get_the_title() ) . '</a>';
				pf_example_tag();
				printf( '<span>%s, %s</span></li>', esc_html( bbp_get_forum_title( bbp_get_topic_forum_id( get_the_ID() ) ) ), $n ? esc_html( sprintf( _n( '%d reply', '%d replies', $n ), $n ) ) : 'no replies yet' );
			}
			echo '</ul>';
		} else {
			printf( '<p>No topics yet. <a href="%s">Ask the first question</a>.</p>', esc_url( pf_url( 'forums' ) ) );
		}
		wp_reset_postdata();
		?>
	</div>
	<?php endif; ?>
</section>

<?php if ( function_exists( 'pf_news_topics' ) && pf_has_page( 'newsletter' ) ) : ?>
<section class="wrap">
	<div class="wa">
		<div>
			<h2>The week ahead, in your inbox</h2>
			<p>Events, funeral congregations, news and community updates, every Friday at 16:00. You choose the topics, and we will not sell your data.</p>
		</div>
		<a class="btn" href="<?php echo esc_url( pf_url( 'newsletter' ) ); ?>">Get the newsletter</a>
	</div>
</section>
<?php endif; ?>

<?php
$join = function_exists( 'pf_whatsapp_button' ) ? pf_whatsapp_button() : '';
if ( $join ) :
	?>
<section class="wrap">
	<div class="wa">
		<div>
			<h2><?php echo esc_html( pf_whatsapp()['name'] ); ?> on WhatsApp</h2>
			<p>Ask to join our group chat. An admin approves each request. Everyone in the group can see your phone number.</p>
		</div>
		<?php echo $join; // phpcs:ignore -- escaped inside. ?>
	</div>
</section>
	<?php
endif;
$q = $list( 'pf_highlight', 3, array( 'meta_key' => '_pf_day', 'orderby' => array( 'meta_value' => 'DESC' ) ) );
if ( $q->have_posts() ) :
	?>
<section class="wrap" style="padding-top:0">
	<div class="head"><h2>Event highlights</h2><a href="<?php echo esc_url( pf_url( 'highlights' ) ); ?>">See all</a></div>
	<ul class="reads"><?php
	while ( $q->have_posts() ) {
		$q->the_post();
		pf_card( 'highlight' );
	}
	?></ul>
</section>
	<?php
endif;
wp_reset_postdata();
?>
<?php
$news = function_exists( 'pf_news_list' ) ? pf_news_list( 5 ) : '';
if ( $news ) :
	?>
<section class="wrap" style="padding-top:0">
	<div class="head"><h2>News from Finland</h2><a href="<?php echo esc_url( pf_url( 'news' ) ); ?>">All news</a></div>
	<?php echo $news; // phpcs:ignore -- escaped inside. ?>
</section>
	<?php
endif;
?>
<section class="people">
	<div class="wrap">
		<div class="head"><h2>People making it work here</h2><a href="<?php echo esc_url( pf_url( 'people' ) ); ?>">All people</a></div>
		<?php
		$q = $list( 'pf_profile', 4 );
		if ( $q->have_posts() ) {
			echo '<ul class="faces">';
			while ( $q->have_posts() ) {
				$q->the_post();
				pf_card( 'person' );
			}
			echo '</ul>';
		} else {
			printf( '<p>Do you run a business or do skilled work in Finland? <a href="%s">Share your profile</a>.</p>', esc_url( pf_url( 'share-profile' ) ) );
		}
		wp_reset_postdata();
		?>
	</div>
</section>

<section class="wrap">
	<div class="head"><h2>Pakistani food, shops and services</h2><a href="<?php echo esc_url( pf_url( 'directory' ) ); ?>">Full directory</a></div>
	<?php
	$q = $list( 'pf_listing', 6 );
	if ( $q->have_posts() ) {
		echo '<ul class="shops">';
		while ( $q->have_posts() ) {
			$q->the_post();
			pf_card( 'listing' );
		}
		echo '</ul>';
	}
	wp_reset_postdata();
	printf( '<p class="empty">Run a business? <a href="%s">List it for free</a>.</p>', esc_url( pf_url( 'list-business' ) ) );
	?>
</section>
<?php endif; ?>

<section class="wrap">
	<div class="head"><h2>Guides and stories</h2><a href="<?php echo esc_url( get_option( 'page_for_posts' ) ? get_permalink( get_option( 'page_for_posts' ) ) : home_url( '/' ) ); ?>">Read all</a></div>
	<?php
	$q = $list( 'post', 3 );
	if ( $q->have_posts() ) {
		echo '<ul class="reads">';
		while ( $q->have_posts() ) {
			$q->the_post();
			pf_card( 'post' );
		}
		echo '</ul>';
	} else {
		printf( '<p class="empty">The first guides are on their way. <a href="%s">Send in your own story</a>.</p>', esc_url( pf_url( 'share-story' ) ) );
	}
	wp_reset_postdata();
	?>
</section>
<?php
get_footer();
