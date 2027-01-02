<?php
/**
 * Plugin Name: Pakistani.fi Portal
 * Description: Events, funeral announcements, business directory, people profiles, member submissions, reports and one-click setup for Pakistani.fi. Works with BuddyPress and bbPress.
 * Version: 1.9.1
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Update URI: https://github.com/captilameridian/pakistani-fi
 * License: GPL-2.0-or-later
 * Text Domain: pakistani-fi-portal
 */
defined( 'ABSPATH' ) || exit;

define( 'PF_DIR', plugin_dir_path( __FILE__ ) );
define( 'PF_URL', plugin_dir_url( __FILE__ ) );
const PF_VERSION = '1.9.1';

require PF_DIR . 'content.php';
require PF_DIR . 'gallery.php';
require PF_DIR . 'privacy.php';
require PF_DIR . 'members.php';
require PF_DIR . 'codes.php';
require PF_DIR . 'forms.php';
require PF_DIR . 'funerals.php';
require PF_DIR . 'news.php';
require PF_DIR . 'whatsapp.php';
require PF_DIR . 'contact.php';
require PF_DIR . 'embassy.php';
require PF_DIR . 'visits.php';
require PF_DIR . 'newsletter.php';
require PF_DIR . 'reviews.php';
require PF_DIR . 'setup.php';
require PF_DIR . 'updates.php';

register_activation_hook( __FILE__, function () {
	pf_register_content();
	flush_rewrite_rules();
	add_option( 'pf_private', '1' );
} );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
