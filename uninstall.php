<?php
/** Delete personal workspace data when WordPress uninstalls this plugin. @package DigiterSmartCloudLite */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
if ( is_multisite() ) {
	return;
}
global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Only the plugin's own table is removed during explicit uninstall.
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'dgcloud_lite_files' ) );

