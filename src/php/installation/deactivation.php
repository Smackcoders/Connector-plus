<?php

namespace SmackCoders\CCP;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Runs on plugin deactivation.
 * Clears scheduled events and flushes rewrite rules.
 * Does NOT remove database tables or options (uninstall.php handles that).
 */
function smack_ccp_deactivate() {
    // Clear any scheduled cron events added by this plugin.
    $cron_hooks = [
        'smack_ccp_auto_sync',
        'smack_ccp_log_cleanup',
    ];
    foreach ( $cron_hooks as $hook ) {
        $timestamp = wp_next_scheduled( $hook );
        if ( $timestamp ) {
            wp_unschedule_event( $timestamp, $hook );
        }
    }

    flush_rewrite_rules();
}
