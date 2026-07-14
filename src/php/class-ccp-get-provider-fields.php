<?php

namespace SmackCoders\CCP;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SmackGetProviderFields {

    private static $instance = null;

    private function __construct() {
        add_action( 'wp_ajax_smack_ccp_get_provider_fields', array( $this, 'smack_ccp_get_provider_fields' ) );
        add_action( 'wp_ajax_nopriv_smack_ccp_get_provider_fields', array( $this, 'smack_ccp_get_provider_fields' ) );
    }

    public static function get_instance() {
        if ( self::$instance === null ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function smack_ccp_get_provider_fields() {
        global $wpdb;

        $ccp_provider_list_table = $wpdb->prefix . 'smack_ccp_provider_list';

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedIdentifierPlaceholder -- Custom table; no WP API equivalent; %i requires WP 6.2+.
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id, provider_name, type, fields, auth_type, status FROM %i", // phpcs:ignore
                $ccp_provider_list_table
            ),
            ARRAY_A
        );

        if ( ! empty( $results ) ) {
            wp_send_json_success( $results );
        } else {
            wp_send_json_error( array( 'message' => 'No provider Found' ) );
        }
    }
}
