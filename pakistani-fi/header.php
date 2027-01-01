<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main">Skip to content</a>
<header class="top">
	<div class="wrap">
		<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php
			if ( has_custom_logo() ) {
				echo wp_get_attachment_image( get_theme_mod( 'custom_logo' ), 'medium', false, array( 'alt' => get_bloginfo( 'name' ) ) );
			} else {
				// The flag of Pakistan, 3:2, white band a quarter of the width.
				echo '<svg class="flag" viewBox="0 0 720 480" aria-hidden="true"><path fill="#fff" d="M0 0h180v480H0z"/><path fill="#01411c" d="M180 0h540v480H180z"/><path fill="#fff" transform="translate(50)" d="M531 299.7A144 144 0 1 1 356 103a132 132 0 1 0 175 196.8m-78.5-167.5 23.2 26.1 32-14-17.7 30.1 23.2 26L479 193l-17.6 30.1-3.5-34.7-34-7.5 32-14z"/></svg>';
				bloginfo( 'name' );
			}
		?></a>
		<button class="menu-btn" aria-expanded="false" aria-controls="nav">Menu</button>
		<nav id="nav" aria-label="Main">
			<?php wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'depth' => 1, 'fallback_cb' => false ) ); ?>
			<div class="account">
			<?php if ( is_user_logged_in() ) : ?>
				<a class="btn" href="<?php echo esc_url( function_exists( 'bp_loggedin_user_url' ) ? bp_loggedin_user_url() : admin_url( 'profile.php' ) ); ?>">My profile</a>
			<?php else : ?>
				<a href="<?php echo esc_url( wp_login_url() ); ?>">Log in</a>
				<?php if ( get_option( 'users_can_register' ) ) : ?><a class="btn" href="<?php echo esc_url( wp_registration_url() ); ?>">Join</a><?php endif; ?>
			<?php endif; ?>
			</div>
		</nav>
	</div>
</header>
<main id="main">
