<?php defined( 'ABSPATH' ) || exit; $n = count( pf_pictures() ); $v = count( pf_videos() ); ?>
<li>
	<a class="shot" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php
	if ( has_post_thumbnail() ) {
		the_post_thumbnail( 'pf-card', array( 'alt' => '' ) );
	} else {
		echo '<svg viewBox="0 0 640 480"><path fill="#0a4a35" d="M0 0h640v480H0z"/><path fill="none" stroke="#ffb81c" stroke-width="5" d="M0 90q320 120 640 0"/><path fill="#ffb81c" d="M70 112l60 12-38 62zM330 150h64l-32 60z"/><path fill="#c9184f" d="M200 138l62 8-36 62zM466 142l60-12-20 68z"/><path fill="#fff" d="M560 118l54-18-10 66z"/></svg>';
	}
	?></a>
	<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a><?php pf_example_tag(); ?></h3>
	<p><?php echo esc_html( implode( ', ', array_filter( array( mysql2date( 'j F Y', pf_meta( 'day' ) ), pf_term( 'pf_city' ) ) ) ) ); ?></p>
	<?php if ( $n || $v ) : ?><p><?php echo esc_html( implode( ', ', array_filter( array( $n ? sprintf( _n( '%d picture', '%d pictures', $n ), $n ) : '', $v ? sprintf( _n( '%d video', '%d videos', $v ), $v ) : '' ) ) ) ); ?></p><?php endif; ?>
</li>
