<?php defined( 'ABSPATH' ) || exit; ?>
<li>
	<time datetime="<?php echo esc_attr( pf_when( 'c' ) ); ?>"><b><?php echo esc_html( pf_when( 'j' ) ); ?></b><?php echo esc_html( pf_when( 'M' ) ); ?></time>
	<div><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a><?php pf_example_tag(); ?>
	<span><?php echo esc_html( implode( ', ', array_filter( array( pf_event_when( true ), pf_meta( 'venue' ), pf_term( 'pf_city' ) ) ) ) ); ?></span></div>
</li>
