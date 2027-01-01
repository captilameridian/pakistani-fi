<?php
/** Star reviews on directory listings, stored as ordinary comments. */
defined( 'ABSPATH' ) || exit;

add_filter( 'comment_form_defaults', function ( array $d ) {
	if ( 'pf_listing' !== get_post_type() ) {
		return $d;
	}
	$options = '';
	foreach ( array( 5 => 'Excellent', 4 => 'Good', 3 => 'Okay', 2 => 'Poor', 1 => 'Bad' ) as $n => $word ) {
		$options .= sprintf( '<option value="%d">%d, %s</option>', $n, $n, strtolower( $word ) );
	}
	$d['title_reply']   = 'Write a review';
	$d['label_submit']  = 'Post review';
	$d['comment_field'] = '<p><label for="pf_stars">Rating out of 5</label><select id="pf_stars" name="pf_stars" required><option value="">Choose</option>' . $options . '</select></p>' . $d['comment_field'];
	return $d;
} );

add_filter( 'preprocess_comment', function ( array $c ) {
	if ( 'pf_listing' !== get_post_type( $c['comment_post_ID'] ) ) {
		return $c;
	}
	if ( ! is_user_logged_in() ) {
		wp_die( 'Please log in to write a review.', 403 );
	}
	if ( empty( $c['comment_parent'] ) ) {
		if ( (int) get_post_field( 'post_author', $c['comment_post_ID'] ) === get_current_user_id() && ! current_user_can( 'moderate_comments' ) ) {
			wp_die( 'You cannot review your own listing.', 403 );
		}
		$mine = get_comments( array( 'post_id' => $c['comment_post_ID'], 'user_id' => get_current_user_id(), 'parent' => 0, 'count' => true, 'status' => 'all' ) );
		if ( $mine ) {
			wp_die( 'You have already reviewed this business.', 409 );
		}
	}
	return $c;
} );

add_action( 'comment_post', function ( int $id ) {
	$c     = get_comment( $id );
	$stars = absint( $_POST['pf_stars'] ?? 0 );
	if ( $stars >= 1 && $stars <= 5 && ! $c->comment_parent && 'pf_listing' === get_post_type( $c->comment_post_ID ) ) {
		update_comment_meta( $id, 'pf_stars', $stars );
	}
} );

/** @return array{0:float,1:int} average and count */
function pf_rating( ?int $post = null ): array {
	global $wpdb;
	$row = $wpdb->get_row( $wpdb->prepare(
		"SELECT AVG(m.meta_value) a, COUNT(*) n FROM $wpdb->commentmeta m JOIN $wpdb->comments c ON c.comment_ID = m.comment_id WHERE m.meta_key = 'pf_stars' AND c.comment_approved = '1' AND c.comment_post_ID = %d",
		$post ?? get_the_ID()
	) );
	return array( round( (float) $row->a, 1 ), (int) $row->n );
}

function pf_stars( float $n ): string {
	return sprintf( '<span class="pf-stars" role="img" aria-label="%s out of 5"><i style="width:%d%%"></i></span>', esc_attr( $n ), $n * 20 );
}

add_filter( 'comment_text', function ( string $text, $c = null ) {
	$stars = $c ? (int) get_comment_meta( $c->comment_ID, 'pf_stars', true ) : 0;
	return $stars ? pf_stars( $stars ) . $text : $text;
}, 20, 2 );
