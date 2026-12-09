<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * Removes the activation redirect option. This plugin stores no
 * other settings, metadata, or tables.
 *
 * @package Acme_Demo_Setup
 * @since   2.1.3
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( '__acme_demo_setup_do_redirect' );
