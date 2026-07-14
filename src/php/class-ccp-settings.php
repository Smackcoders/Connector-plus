<?php
/**
 * CRM Connector Plus – Licence Manager
 *
 * Handles licence activation via AJAX from the React “Settings → Licence” tab.
 */
namespace SmackCoders\CCP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SmackCcpLicenseManager {

	private static ?self $instance = null;

	public static function get_instance(): self {
		return self::$instance ??= new self();
	}

	private function __construct() {
		// hooks
		add_action( 'wp_ajax_smack_ccp_activate_license', [ $this, 'activate_license' ] );
		add_action( 'wp_ajax_smack_ccp_save_global_settings', [ $this, 'save_global_settings' ] );
		add_action( 'wp_ajax_smack_ccp_get_global_settings', [ $this, 'get_global_settings' ] );
	}

	/** AJAX callback: save / activate licence key */
	public function activate_license(): void {
	check_ajax_referer( 'smack-ccp-nonce', 'nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( __( 'Unauthorized', 'connector-plus-free' ), 403 );
	}

	$license_key = isset( $_POST['license_key'] )
		? sanitize_text_field( wp_unslash( $_POST['license_key'] ) )
		: '';

	if ( empty( $license_key ) ) {
		wp_send_json_error( __( 'License key is empty.', 'connector-plus-free' ) );
	}

	// === ✅ BEGIN: Fake Validation Logic (Replace with real one) ===
	// Check for specific valid format or hardcoded valid key
	if ( ! preg_match( '/^CCP-[A-Z0-9]{8}$/', $license_key ) ) {
		wp_send_json_error( __( 'Invalid license key format.', 'connector-plus-free' ) );
	}

	// Example: Reject a known bad/expired key
	if ( $license_key === 'CCP-EXPIRED1' ) {
		wp_send_json_error( __( 'This license key has expired.', 'connector-plus-free' ) );
	}

	// === ✅ END: Validation Logic ===

	// If valid, save it
	update_option( 'smack_ccp_license_key', $license_key );

	wp_send_json_success( [ 'message' => __( 'License activated and saved.', 'connector-plus-free' ) ] );
}

	public function save_global_settings(): void {
		check_ajax_referer( 'smack-ccp-nonce', 'smack_ccp_nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Unauthorized', 'connector-plus-free' ) ], 403 );
		}

		$log_retention = isset( $_POST['log_retention'] ) ? intval( $_POST['log_retention'] ) : 30;
		$error_email = isset( $_POST['error_email'] ) ? rest_sanitize_boolean( $_POST['error_email'] ) : false;
		$sync_mode = isset( $_POST['sync_mode'] ) ? sanitize_text_field( wp_unslash( $_POST['sync_mode'] ) ) : 'instant';

		$settings = [
			'log_retention' => $log_retention,
			'error_email' => $error_email,
			'sync_mode' => $sync_mode,
		];

		update_option( 'smack_ccp_global_settings', $settings );

		wp_send_json_success( [ 'message' => __( 'Global settings saved successfully.', 'connector-plus-free' ) ] );
	}

	public function get_global_settings(): void {
		check_ajax_referer( 'smack-ccp-nonce', 'smack_ccp_nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Unauthorized', 'connector-plus-free' ) ], 403 );
		}

		$settings = get_option( 'smack_ccp_global_settings', [
			'log_retention' => 30,
			'error_email'   => false,
			'sync_mode'     => 'instant'
		] );
		$license = get_option( 'smack_ccp_license_key', '' );

		wp_send_json_success( [
			'settings' => $settings,
			'license'  => $license
		] );
	}

}

// bootstrap immediately
SmackCcpLicenseManager::get_instance();
