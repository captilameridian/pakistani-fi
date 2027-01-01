<?php defined( 'ABSPATH' ) || exit; list( $avg, $n ) = pf_rating(); ?>
<li>
	<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a><?php pf_example_tag(); ?></h3>
	<p><?php echo esc_html( implode( ', ', array_filter( array( pf_term( 'pf_trade' ), pf_term( 'pf_city' ) ) ) ) ); ?></p>
	<p><?php echo $n ? pf_stars( $avg ) . ' ' . esc_html( sprintf( _n( '%d review', '%d reviews', $n ), $n ) ) : 'No reviews yet'; ?></p>
</li>
