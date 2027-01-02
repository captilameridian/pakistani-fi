<?php
get_header();
while ( have_posts() ) :
	the_post();
	$type  = get_post_type();
	$facts = array();
	$web   = static fn( $label ) => pf_meta( 'url' ) ? sprintf( '<a href="%s" rel="nofollow ugc noopener">%s</a>', esc_url( pf_meta( 'url' ) ), esc_html( $label ) ) : '';
	if ( 'pf_event' === $type ) {
		$facts = array( 'When' => esc_html( pf_event_when() ), 'Where' => esc_html( pf_meta( 'venue' ) ), 'City' => esc_html( pf_term( 'pf_city' ) ), 'Organiser' => esc_html( pf_meta( 'organiser' ) ), 'Price' => esc_html( pf_meta( 'price' ) ?: 'Free' ), 'Details' => $web( 'Open the event page' ) );
	} elseif ( 'pf_highlight' === $type ) {
		$facts = array( 'Date' => esc_html( mysql2date( 'l j F Y', pf_meta( 'day' ) ) ), 'Where' => esc_html( pf_meta( 'venue' ) ), 'City' => esc_html( pf_term( 'pf_city' ) ), 'Organiser' => esc_html( pf_meta( 'organiser' ) ), 'Visitors' => esc_html( pf_meta( 'visitors' ) ) );
	} elseif ( 'pf_funeral' === $type ) {
		$map = static fn( $address ) => $address ? sprintf( '%s<br><a href="%s" rel="nofollow noopener">Open in Google Maps</a>', esc_html( $address ), esc_url( 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $address ) ) ) : '';
		$facts = array( 'Passed away' => pf_meta( 'died' ) ? esc_html( mysql2date( 'l j F Y', pf_meta( 'died' ) ) ) : '', 'Funeral prayer (Janazah)' => esc_html( pf_prayer_when() ?: 'Time not announced yet' ), 'Where' => esc_html( pf_meta( 'venue' ) ), 'Address' => $map( pf_meta( 'address' ) ), 'City' => esc_html( pf_term( 'pf_city' ) ), 'Burial' => esc_html( pf_prayer_when( null, 'burial_at' ) ), 'Cemetery' => esc_html( pf_meta( 'burial' ) ), 'Address of the cemetery' => $map( pf_meta( 'burial_address' ) ), 'Condolences' => esc_html( pf_meta( 'condolence' ) ), 'Family' => nl2br( esc_html( pf_meta( 'family' ) ) ), 'Organiser' => esc_html( pf_meta( 'contact' ) ), 'Organiser phone' => pf_meta( 'phone' ) ? sprintf( '<a href="tel:%s">%s</a>', esc_attr( preg_replace( '/[^+\d]/', '', pf_meta( 'phone' ) ) ), esc_html( pf_meta( 'phone' ) ) ) : '' );
	} elseif ( 'pf_listing' === $type ) {
		list( $avg, $n ) = pf_rating();
		$mail  = pf_meta( 'email' );
		$phone = pf_meta( 'phone' );
		$facts = array( 'Type' => esc_html( pf_term( 'pf_trade' ) ), 'City' => esc_html( pf_term( 'pf_city' ) ), 'Address' => esc_html( pf_meta( 'address' ) ), 'Hours' => esc_html( pf_meta( 'hours' ) ), 'Phone' => $phone ? sprintf( '<a href="tel:%s">%s</a>', esc_attr( preg_replace( '/[^+\d]/', '', $phone ) ), esc_html( $phone ) ) : '', 'Email' => $mail ? sprintf( '<a href="mailto:%1$s">%1$s</a>', antispambot( $mail ) ) : '', 'Website' => $web( 'Visit website' ), 'Rating' => $n ? pf_stars( $avg ) . ' ' . esc_html( $avg . ' from ' . sprintf( _n( '%d review', '%d reviews', $n ), $n ) ) : '', 'Last confirmed' => esc_html( mysql2date( 'j F Y', pf_meta( 'confirmed' ) ) ) );
	} elseif ( 'pf_profile' === $type ) {
		$shop  = (int) pf_meta( 'listing' );
		$facts = array( 'Role' => esc_html( pf_meta( 'role' ) ), 'Works at' => esc_html( pf_meta( 'company' ) ), 'Field' => esc_html( pf_term( 'pf_field' ) ), 'City' => esc_html( pf_term( 'pf_city' ) ), 'Business' => $shop && 'publish' === get_post_status( $shop ) ? sprintf( '<a href="%s">%s</a>', esc_url( get_permalink( $shop ) ), esc_html( get_the_title( $shop ) ) ) : '', 'Link' => $web( 'Website or LinkedIn' ) );
	}
	?>
	<div class="page-head"><div class="wrap">
		<h1><?php the_title(); ?><?php pf_example_tag(); ?></h1>
		<?php if ( 'post' === $type ) : ?><p><?php echo esc_html( get_the_date() ); ?> by <?php echo esc_html( pf_has_portal() ? pf_sender() : get_the_author() ); ?></p><?php endif; ?>
	</div></div>
	<article class="wrap <?php echo $facts ? 'with-facts' : 'prose'; ?>">
		<?php if ( $facts ) : ?>
		<dl class="facts"><?php foreach ( array_filter( $facts ) as $k => $v ) { echo '<div><dt>' . esc_html( $k ) . '</dt><dd>' . $v . '</dd></div>'; } // phpcs:ignore -- escaped above. ?></dl>
		<?php endif; ?>
		<div class="prose-body">
			<?php
			// The gallery already shows the cover.
			if ( ! pf_has_portal() || ! in_array( (int) get_post_thumbnail_id(), pf_pictures(), true ) ) {
				the_post_thumbnail( 'large' );
			}
			?>
			<?php if ( 'pf_event' === $type && function_exists( 'pf_event_over' ) && pf_event_over() ) : ?><p><strong>This event is over.</strong> <a href="<?php echo esc_url( pf_url( 'events' ) ); ?>">See upcoming events</a></p><?php endif; ?>
			<?php if ( 'pf_profile' === $type && pf_meta( 'advice' ) ) : ?><blockquote><?php echo esc_html( pf_meta( 'advice' ) ); ?></blockquote><?php endif; ?>
			<?php 'pf_funeral' === $type && pf_verse(); ?>
			<?php the_content(); ?>
			<?php
			if ( 'pf_listing' === $type ) {
				$who = get_posts( array( 'post_type' => 'pf_profile', 'meta_key' => '_pf_listing', 'meta_value' => get_the_ID(), 'numberposts' => 1 ) );
				if ( $who ) {
					printf( '<p>Meet the person behind it: <a href="%s">%s</a>.</p>', esc_url( get_permalink( $who[0] ) ), esc_html( get_the_title( $who[0] ) ) );
				}
			}
			if ( pf_has_portal() ) {
				echo '<p class="small">' . pf_report_link() . '</p>'; // phpcs:ignore -- escaped inside.
			}
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
			?>
		</div>
	</article>
	<?php
endwhile;
get_footer();
