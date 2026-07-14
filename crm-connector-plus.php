<?php

/**
 * Plugin Name:       CRM Connector Plus
 * Plugin URI:        https://www.smackcoders.com/crm-connector-plus.html
 * Description:       CRM Connector Plus is a powerful WordPress plugin that seamlessly integrates your website with leading CRM platforms. Capture leads, sync data in real-time, and streamline your customer relationship workflows with ease.
 * Version:           1.1
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Smackcoders
 * Author URI:        https://smackcoders.com/
 * Text Domain:       connector-plus-free
 * License:           GPLv2 or later
 *
 * Copyright (C) Smackcoders. - All Rights Reserved under Smackcoders Proprietary License
 * Unauthorized copying of this file, via any medium is strictly prohibited
 * Proprietary and confidential
 * You can contact Smackcoders at email address info@smackcoders.com.
 */

namespace SmackCoders\CCP;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

///////////////////////////////////////////////////////////////////////////////////
// Plugin constants

define( 'SMACK_CCP_PLUGIN_VERSION', '1.1' );
define( 'SMACK_CCP_PLUGIN_NAME', 'CRM Connector Plus' );
define( 'SMACK_CCP_PLUGIN_SLUG', 'crm-connector-plus' );
define( 'SMACK_CCP_PLUGIN_FILE', __FILE__ );
define( 'SMACK_CCP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SMACK_CCP_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'SMACK_CCP_PLUGIN_ADMIN_URL', admin_url( 'admin.php?page=crm-connector-plus' ) );
define( 'SMACK_CCP_PLUGIN_ASSETS_URL', SMACK_CCP_PLUGIN_URL . 'assets/' );

///////////////////////////////////////////////////////////////////////////////////
// Required files
require_once SMACK_CCP_PLUGIN_PATH . 'includes/bootstrap.php';
require_once SMACK_CCP_PLUGIN_PATH . 'src/php/installation/install.php';

///////////////////////////////////////////////////////////////////////////////////
// Activation hook
register_activation_hook( __FILE__, array( 'SmackCoders\CCP\SmackCCPSchemaInstall', 'activate' ) );

add_action( 'plugins_loaded', function () {
    if ( class_exists( 'Smack_CCP' ) ) {
        Smack_CCP::getInstance();
    }
} );

// DB Migration: ensure all required columns exist.
add_action( 'plugins_loaded', function () {
    global $wpdb;
    $table = $wpdb->prefix . 'smack_ccp_form_handlers';

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Schema check, no WP API alternative.
    $table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    if ( ! $table_exists ) {
        return;
    }

    // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQLPlaceholders.UnsupportedIdentifierPlaceholder -- Schema inspection and update; %i requires WP 6.2+.
    $col = $wpdb->get_results( $wpdb->prepare( "SHOW COLUMNS FROM %i LIKE %s", $table, 'third_party_plugin' ) );
    if ( empty( $col ) ) {
        $wpdb->query( $wpdb->prepare( "ALTER TABLE %i ADD COLUMN third_party_plugin VARCHAR(255) DEFAULT '' AFTER third_party_form_id", $table ) );
    }

    $col_settings = $wpdb->get_results( $wpdb->prepare( "SHOW COLUMNS FROM %i LIKE %s", $table, 'form_settings' ) );
    if ( empty( $col_settings ) ) {
        $wpdb->query( $wpdb->prepare( "ALTER TABLE %i ADD COLUMN form_settings TEXT DEFAULT NULL AFTER mapping", $table ) );
    }
    // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
}, 5 );

// Allow App Passwords for REST API in local dev.
add_filter( 'wp_is_application_passwords_available', '__return_true' );
add_filter( 'application_password_is_api_request', '__return_true' );

// Deactivation hook.
register_deactivation_hook( __FILE__, array( 'SmackCoders\CCP\SmackCCPSchemaInstall', 'deactivate' ) );

// Uninstall hook.
register_uninstall_hook( __FILE__, array( 'SmackCoders\CCP\SmackCCPSchemaInstall', 'uninstall' ) );
