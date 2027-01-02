<?php defined( 'ABSPATH' ) || exit; ?>
<li>
	<time datetime="<?php echo esc_attr( pf_when( 'c' ) ); ?>"><b><?php echo esc_html( pf_when( 'j' ) ); ?></b><?php echo esc_html( pf_when( 'M' ) ); ?></time>
	<div><a href="<?php echo esc_url( pf_url( 'embassy' ) . '#visit-' . get_the_ID() ); ?>"><?php the_title(); ?></a>
	<span><?php echo esc_html( implode( ', ', array_filter( array( pf_event_when( true ), pf_meta( 'venue' ), pf_term( 'pf_city' ) ) ) ) ); ?></span></div>
</li>
