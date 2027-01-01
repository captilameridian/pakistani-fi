<?php
get_header();
while ( have_posts() ) :
	the_post();
	$wide = ( function_exists( 'is_buddypress' ) && is_buddypress() ) || ( function_exists( 'is_bbpress' ) && is_bbpress() );
	?>
	<div class="page-head"><div class="wrap"><h1><?php the_title(); ?></h1></div></div>
	<div class="wrap <?php echo $wide ? 'app' : 'prose'; ?>"><?php the_content(); wp_link_pages(); ?></div>
	<?php
endwhile;
get_footer();
