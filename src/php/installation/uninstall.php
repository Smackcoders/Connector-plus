<?php

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

global $wpdb;

// Plugin database tables to drop on uninstall.
$smack_ccp_tables = array(
    $wpdb->prefix . 'smack_ccp_log_list',
    $wpdb->prefix . 'smack_custom_views',
    $wpdb->prefix . 'smack_ccp_form_handlers',
    $wpdb->prefix . 'smack_ccp_credentials',
    $wpdb->prefix . 'smack_ccp_provider_list',
    $wpdb->prefix . 'smack_ccp_woocommerce_handler',
    $wpdb->prefix . 'smack_ccp_form_submissions',
    $wpdb->prefix . 'smack_ccp_default_form_submissions',
    $wpdb->prefix . 'smack_ecom_info',
    $wpdb->prefix . 'smack_lead_data',
    $wpdb->prefix . 'wci_activity',
    $wpdb->prefix . 'wci_events',
    $wpdb->prefix . 'wci_history',
    $wpdb->prefix . 'wci_user_purchased_history',
    $wpdb->prefix . 'wci_user_profile_updated',
    $wpdb->prefix . 'wci_abandon_cart',
    $wpdb->prefix . 'wci_successful_purchases',
    $wpdb->prefix . 'wci_user_session',
    $wpdb->prefix . 'wci_maintain_session',
    $wpdb->prefix . 'ccp_maintain_session',
);

foreach ( $smack_ccp_tables as $smack_ccp_table ) {
    // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQLPlaceholders.UnsupportedIdentifierPlaceholder -- Custom table cleanup on uninstall; %i requires WP 6.2+.
    $wpdb->query( $wpdb->prepare( "DROP TABLE IF EXISTS %i", $smack_ccp_table ) );
    // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
}

// Remove plugin options.
$smack_ccp_options = array(
    'smack_ccp_license_key',
    'smack_ccp_global_settings',
    'smack_ccp_db_version',
);
foreach ( $smack_ccp_options as $smack_ccp_option ) {
    delete_option( $smack_ccp_option );
}
