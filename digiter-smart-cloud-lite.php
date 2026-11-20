<?php
/**
 * Plugin Name: Digiter Smart Cloud Lite
 * Plugin URI: https://digiter.org/digiter-shop-documentation/digiter-smart-cloud/
 * Description: A personal document workspace with private uploads, editable text notes, authenticated downloads and a recoverable trash.
 * Version: 1.0.0
 * Requires at least: 6.6
 * Requires PHP: 8.2
 * Author: Digiter Team
 * Author URI: https://digiter.org/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: digiter-smart-cloud-lite
 *
 * @package DigiterSmartCloudLite
 */
defined( 'ABSPATH' ) || exit;

define( 'DGCLOUD_LITE_FILE', __FILE__ );
require_once __DIR__ . '/includes/class-dgcloud-lite-store.php';
require_once __DIR__ . '/includes/class-dgcloud-lite-desk.php';

register_activation_hook( __FILE__, array( 'DGCloud_Lite_Store', 'install' ) );
if ( ! is_multisite() ) {
	DGCloud_Lite_Desk::boot();
	add_action( 'deleted_user', array( 'DGCloud_Lite_Store', 'erase_user' ) );
}

