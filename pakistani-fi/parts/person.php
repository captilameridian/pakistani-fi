<?php defined( 'ABSPATH' ) || exit; ?>
<li>
	<a href="<?php the_permalink(); ?>" class="face"><?php
	if ( has_post_thumbnail() ) {
		the_post_thumbnail( 'pf-card', array( 'alt' => '' ) );
	} else {
		echo '<svg viewBox="0 0 160 120" aria-hidden="true"><rect width="160" height="120" fill="#ffb81c"/><circle cx="80" cy="48" r="23" fill="#0a4a35"/><path d="M34 120q4-42 46-42t46 42z" fill="#0a4a35"/></svg>';
	}
	?></a>
	<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a><?php pf_example_tag(); ?></h3>
	<p><?php echo esc_html( implode( ', ', array_filter( array( pf_meta( 'role' ), pf_term( 'pf_city' ) ) ) ) ); ?></p>
	<?php if ( pf_meta( 'advice' ) ) : ?><blockquote><?php echo esc_html( pf_meta( 'advice' ) ); ?></blockquote><?php endif; ?>
</li>
