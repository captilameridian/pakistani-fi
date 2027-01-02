<?php defined( 'ABSPATH' ) || exit; ?>
<li>
	<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
	<p>Janazah: <?php echo esc_html( pf_prayer_when() ?: 'time not announced yet' ); ?></p>
	<p><?php echo esc_html( implode( ', ', array_filter( array( pf_meta( 'venue' ), pf_term( 'pf_city' ) ) ) ) ); ?></p>
</li>
