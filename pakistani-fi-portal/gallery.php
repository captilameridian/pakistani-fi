<?php
/** Several pictures and YouTube videos on events, highlights and articles. */
defined( 'ABSPATH' ) || exit;

function pf_gallery_types(): array {
	return array( 'pf_event', 'pf_highlight', 'post' );
}

/** Pictures allowed in one submission. Set under Pakistani.fi, Submissions. */
function pf_picture_limit(): int {
	$server = (int) ini_get( 'max_file_uploads' ) ?: 20;
	return max( 1, min( (int) get_option( 'pf_picture_limit', 10 ), $server ) );
}
const PF_VIDEO_LIMIT = 5;

/** @return int[] picture ids in display order */
function pf_pictures( ?int $id = null ): array {
	$ids = array_map( 'absint', explode( ',', pf_meta( 'pictures', $id ) ) );
	return array_values( array_filter( $ids, 'wp_attachment_is_image' ) );
}

/** Reads the video id out of any normal YouTube address. Anything else is ignored. */
function pf_youtube_id( string $url ): string {
	$url  = trim( $url );
	$url  = preg_match( '#^https?://#i', $url ) ? $url : 'https://' . $url;
	$host = preg_replace( '/^(www|m|music)\./', '', strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) );
	$path = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
	parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $q );
	$id = '';
	if ( 'youtu.be' === $host ) {
		$id = $path;
	} elseif ( in_array( $host, array( 'youtube.com', 'youtube-nocookie.com' ), true ) ) {
		$id = 'watch' === $path ? ( $q['v'] ?? '' ) : ( preg_match( '#^(?:shorts|live|embed)/([^/]+)#', $path, $m ) ? $m[1] : '' );
	}
	return is_string( $id ) && preg_match( '/^[\w-]{11}$/', $id ) ? $id : '';
}

/** @return array{0:string[],1:bool} ids, and whether every line was a YouTube link */
function pf_read_videos( string $text ): array {
	$lines = array_filter( array_map( 'trim', preg_split( '/[\s,]+/', $text ) ) );
	$ids   = array_filter( array_map( 'pf_youtube_id', $lines ) );
	return array( array_slice( array_values( array_unique( $ids ) ), 0, PF_VIDEO_LIMIT ), count( $ids ) === count( $lines ) && count( $lines ) <= PF_VIDEO_LIMIT );
}

function pf_videos( ?int $id = null ): array {
	return array_values( array_filter( explode( ',', pf_meta( 'videos', $id ) ) ) );
}

/* ---- Saving pictures sent by members ---- */

/** Turns PHP's column-wise file array into one row per chosen picture. */
function pf_sent_files(): array {
	$f    = $_FILES['pf_images'] ?? null;
	$rows = array();
	if ( is_array( $f['name'] ?? null ) ) {
		foreach ( $f['name'] as $i => $name ) {
			if ( UPLOAD_ERR_NO_FILE !== $f['error'][ $i ] ) {
				$rows[] = array( 'name' => (string) $name, 'type' => $f['type'][ $i ], 'tmp_name' => $f['tmp_name'][ $i ], 'error' => $f['error'][ $i ], 'size' => $f['size'][ $i ] );
			}
		}
	}
	return $rows;
}

function pf_picture_ok( array $file ): bool {
	if ( UPLOAD_ERR_OK !== $file['error'] || $file['size'] > 12 * MB_IN_BYTES ) {
		return false;
	}
	$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' ) );
	$size  = $check['type'] ? wp_getimagesize( $file['tmp_name'] ) : false;
	// A tiny file can claim a huge canvas and use up the server's memory.
	return $size && $size[0] * $size[1] <= 40000000;
}

/** Shrinks to 1920 pixels, drops hidden data such as location, and files it under the post. */
function pf_store_picture( array $file, int $post ): int {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	// Unguessable names, because the file exists before the post is approved.
	$file['name'] = 'pf-' . strtolower( wp_generate_password( 16, false ) ) . '.' . strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
	$up           = wp_handle_upload( $file, array( 'test_form' => false, 'mimes' => array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' ) ) );
	if ( isset( $up['error'] ) ) {
		return 0;
	}
	// The other image library WordPress can use keeps hidden data such as location, so ask for GD first.
	$gd = static fn() => array( 'WP_Image_Editor_GD', 'WP_Image_Editor_Imagick' );
	add_filter( 'wp_image_editors', $gd );
	$editor = wp_get_image_editor( $up['file'] );
	remove_filter( 'wp_image_editors', $gd );
	if ( is_wp_error( $editor ) ) {
		wp_delete_file( $up['file'] );
		return 0;
	}
	$editor->maybe_exif_rotate();
	$size = $editor->get_size();
	// Resizing is also what strips the hidden data, so it always runs.
	$scale = min( 1, 1920 / max( $size['width'], $size['height'] ) );
	$editor->resize( max( 1, (int) floor( $size['width'] * $scale ) - ( 1 === $scale ? 1 : 0 ) ), null );
	$editor->set_quality( 82 );
	$saved = $editor->save( $up['file'] );
	if ( is_wp_error( $saved ) ) {
		wp_delete_file( $up['file'] );
		return 0;
	}
	if ( $editor instanceof WP_Image_Editor_Imagick ) {
		$raw = new Imagick( $up['file'] );
		$raw->stripImage();
		$raw->writeImage( $up['file'] );
	}
	$id = wp_insert_attachment( array( 'post_mime_type' => $up['type'], 'post_title' => get_the_title( $post ), 'post_status' => 'inherit' ), $up['file'], $post );
	if ( ! $id ) {
		wp_delete_file( $up['file'] );
		return 0;
	}
	$fewer = static fn( $sizes ) => array_intersect_key( $sizes, array_flip( array( 'thumbnail', 'medium_large', 'pf-card' ) ) );
	add_filter( 'intermediate_image_sizes_advanced', $fewer );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
	remove_filter( 'intermediate_image_sizes_advanced', $fewer );
	update_post_meta( $id, '_pf_sent', 1 );
	return $id;
}

/* Deleting a submission for good also deletes the pictures sent with it, to save space. */
add_action( 'before_delete_post', function ( int $id ) {
	if ( in_array( get_post_type( $id ), array( 'pf_event', 'pf_highlight', 'pf_listing', 'pf_profile', 'post' ), true ) ) {
		foreach ( get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'post_parent' => $id, 'meta_key' => '_pf_sent', 'numberposts' => -1, 'fields' => 'ids' ) ) as $pic ) {
			wp_delete_attachment( $pic, true );
		}
	}
} );

/* ---- Showing them ---- */

function pf_gallery(): string {
	$html = '';
	$pics = pf_pictures();
	if ( $pics ) {
		$html .= '<ul class="pf-gallery" data-n="' . count( $pics ) . '">';
		foreach ( $pics as $i => $pic ) {
			$alt   = get_post_meta( $pic, '_wp_attachment_image_alt', true ) ?: sprintf( 'Picture %d of %d, %s', $i + 1, count( $pics ), get_the_title() );
			$note  = wp_get_attachment_caption( $pic );
			$html .= sprintf(
				'<li><a href="%s" data-note="%s">%s</a></li>',
				esc_url( wp_get_attachment_url( $pic ) ), esc_attr( $note ),
				wp_get_attachment_image( $pic, 'pf-card', false, array( 'alt' => $alt, 'loading' => $i < 4 ? 'eager' : 'lazy' ) )
			);
		}
		$html .= '</ul>';
	}
	foreach ( pf_videos() as $i => $v ) {
		// YouTube loads only after a click, so visitors are not tracked before that.
		$html .= sprintf( '<p class="pf-video"><a href="https://www.youtube.com/watch?v=%1$s" data-video="%1$s" rel="noopener"><svg viewBox="0 0 68 48" aria-hidden="true"><rect width="68" height="48" rx="12" fill="#c9184f"/><path d="M27 14v20l18-10z" fill="#fff"/></svg><span>Play video %2$d<small>Loads from YouTube</small></span></a></p>', esc_attr( $v ), $i + 1 );
	}
	if ( $html ) {
		wp_enqueue_script( 'pf-gallery', PF_URL . 'gallery.js', array(), PF_VERSION, array( 'in_footer' => true ) );
	}
	return $html;
}
add_filter( 'the_content', function ( string $content ) {
	return is_singular( pf_gallery_types() ) && in_the_loop() && is_main_query() && ! post_password_required() ? $content . pf_gallery() : $content;
}, 20 );

/* ---- Editing them ---- */

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'pf_gallery', 'Pictures and videos', 'pf_gallery_box', pf_gallery_types(), 'normal', 'high' );
} );
add_action( 'admin_enqueue_scripts', function () {
	$s = get_current_screen();
	if ( $s && 'post' === $s->base && in_array( $s->post_type, pf_gallery_types(), true ) ) {
		wp_enqueue_media();
		wp_enqueue_script( 'pf-admin', PF_URL . 'admin.js', array( 'media-editor' ), PF_VERSION, array( 'in_footer' => true ) );
	}
} );

function pf_gallery_box( WP_Post $post ): void {
	wp_nonce_field( 'pf_gallery', 'pf_gallery_nonce' );
	printf( '<input type="hidden" id="pf_pictures" name="pf_pictures" value="%s"><ul id="pf_pics" style="display:flex;flex-wrap:wrap;gap:12px;margin:0 0 12px">', esc_attr( implode( ',', pf_pictures( $post->ID ) ) ) );
	foreach ( pf_pictures( $post->ID ) as $pic ) {
		printf( '<li data-id="%d"><img src="%s" alt="" width="120" height="120" style="object-fit:cover;display:block"></li>', $pic, esc_url( wp_get_attachment_image_url( $pic, 'thumbnail' ) ) );
	}
	echo '</ul><p><button type="button" class="button" id="pf_add">Add pictures</button> The first picture is the cover. To add a caption, open the picture in the Media library.</p>';
	$links = array_map( static fn( $v ) => 'https://www.youtube.com/watch?v=' . $v, pf_videos( $post->ID ) );
	printf( '<p><label for="pf_videos"><strong>YouTube links</strong>, one on each line</label><textarea id="pf_videos" name="pf_videos" class="large-text" rows="3">%s</textarea></p>', esc_textarea( implode( "\n", $links ) ) );
}

add_action( 'save_post', function ( int $id, WP_Post $post ) {
	if ( ! in_array( $post->post_type, pf_gallery_types(), true ) || wp_is_post_autosave( $id ) || wp_is_post_revision( $id ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_key( $_POST['pf_gallery_nonce'] ?? '' ), 'pf_gallery' ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$pics = array_filter( array_map( 'absint', explode( ',', (string) ( $_POST['pf_pictures'] ?? '' ) ) ), 'wp_attachment_is_image' );
	$old  = pf_pictures( $id );
	update_post_meta( $id, '_pf_pictures', implode( ',', array_unique( $pics ) ) );
	update_post_meta( $id, '_pf_videos', implode( ',', pf_read_videos( sanitize_textarea_field( wp_unslash( (string) ( $_POST['pf_videos'] ?? '' ) ) ) )[0] ) );
	// The cover follows the first picture unless someone chose another cover by hand.
	$cover = (int) get_post_thumbnail_id( $id );
	if ( ! $cover || in_array( $cover, $old, true ) ) {
		$pics ? set_post_thumbnail( $id, reset( $pics ) ) : delete_post_thumbnail( $id );
	}
}, 10, 2 );

/* ---- Submissions page: what is waiting, and the picture limit ---- */

function pf_waiting(): array {
	return get_posts( array( 'post_type' => array( 'pf_event', 'pf_highlight', 'pf_listing', 'pf_profile', 'post' ), 'post_status' => 'pending', 'numberposts' => 100, 'orderby' => 'date', 'order' => 'ASC' ) );
}
add_action( 'admin_menu', function () {
	$n = current_user_can( 'edit_others_posts' ) ? count( pf_waiting() ) : 0;
	add_menu_page( 'Submissions', 'Submissions' . ( $n ? " <span class='awaiting-mod'>$n</span>" : '' ), 'edit_others_posts', 'pakistani-fi-queue', 'pf_queue_page', 'dashicons-yes-alt', 4 );
} );

function pf_queue_page(): void {
	echo '<div class="wrap"><h1>Submissions waiting for approval</h1><p>Open one to read it, change anything, and press <strong>Publish</strong> to approve it. To reject it, move it to the bin.</p>';
	if ( isset( $_GET['done'] ) ) {
		echo '<div class="notice notice-success"><p>Saved.</p></div>';
	}
	$rows = pf_waiting();
	if ( $rows ) {
		echo '<table class="widefat striped"><thead><tr><th>Title</th><th>Kind</th><th>Pictures</th><th>Videos</th><th>Sent by</th><th>Sent</th></tr></thead><tbody>';
		foreach ( $rows as $p ) {
			$u = get_userdata( $p->post_author );
			printf(
				'<tr><td><a href="%s"><strong>%s</strong></a></td><td>%s</td><td>%d</td><td>%d</td><td>%s</td><td>%s</td></tr>',
				esc_url( (string) get_edit_post_link( $p->ID ) ), esc_html( $p->post_title ?: '(no title)' ), esc_html( get_post_type_object( $p->post_type )->labels->singular_name ),
				count( pf_pictures( $p->ID ) ) ?: (int) has_post_thumbnail( $p ), count( pf_videos( $p->ID ) ), esc_html( $u ? $u->display_name : '' ), esc_html( get_the_date( 'j F Y, H:i', $p ) )
			);
		}
		echo '</tbody></table>';
	} else {
		echo '<p>Nothing is waiting.</p>';
	}
	if ( current_user_can( 'manage_options' ) ) {
		printf( '<h2>Picture limit</h2><form method="post" action="%s"><input type="hidden" name="action" value="pf_limit">', esc_url( admin_url( 'admin-post.php' ) ) );
		wp_nonce_field( 'pf_limit' );
		printf( '<p><label for="pf_limit">Pictures allowed in one submission</label> <input id="pf_limit" name="limit" type="number" min="1" max="%d" value="%d"> <button class="button">Save</button></p><p class="description">Pictures are shrunk to 1920 pixels. This server accepts at most %1$d at a time. Admins can add more when editing.</p></form>', (int) ini_get( 'max_file_uploads' ) ?: 20, pf_picture_limit() );
	}
	echo '</div>';
}
add_action( 'admin_post_pf_limit', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'pf_limit' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	update_option( 'pf_picture_limit', max( 1, min( 50, absint( $_POST['limit'] ?? 10 ) ) ) );
	wp_safe_redirect( admin_url( 'admin.php?page=pakistani-fi-queue&done=1' ) );
	exit;
} );
