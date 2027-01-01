<?php defined( 'ABSPATH' ) || exit; ?>
<li>
	<?php if ( has_post_thumbnail() ) : ?><a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail( 'pf-card', array( 'alt' => '' ) ); ?></a><?php endif; ?>
	<p class="cat"><?php the_category( ', ' ); ?></p>
	<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a><?php pf_example_tag(); ?></h3>
	<p><?php echo esc_html( get_the_excerpt() ); ?></p>
</li>
