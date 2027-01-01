<?php
if ( post_password_required() ) {
	return;
}
$review = 'pf_listing' === get_post_type();
?>
<section id="comments">
	<?php if ( have_comments() ) : ?>
		<h2><?php echo $review ? 'Reviews' : 'Comments'; ?></h2>
		<ol class="comment-list"><?php wp_list_comments( array( 'style' => 'ol', 'avatar_size' => 40 ) ); ?></ol>
		<?php the_comments_pagination(); ?>
	<?php endif; ?>
	<?php comment_form(); ?>
</section>
