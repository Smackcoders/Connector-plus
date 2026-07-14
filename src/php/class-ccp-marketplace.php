<?php
namespace SmackCoders\CCP;

if (!defined('ABSPATH')) {
	exit;
}

class SmackCcpmarketplace
{
	private static ?self$instance = null;

	public static function get_instance(): self
	{
		return self::$instance ??= new self();
	}

	private function __construct()
	{
		add_action('wp_ajax_smack_ccp_get_marketplace_items', [$this, 'get_marketplace_items']);
		add_action('wp_ajax_nopriv_smack_ccp_get_marketplace_items', [$this, 'get_marketplace_items']);

		add_action('wp_ajax_smack_ccp_handle_marketplace_action', [$this, 'handle_marketplace_action']);
		add_action('wp_ajax_nopriv_smack_ccp_handle_marketplace_action', [$this, 'handle_marketplace_action']);
	}

	public function get_marketplace_items()
	{
		// 🔒 Secure: Verify nonce
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'smack-ccp-nonce' ) ) {
			wp_send_json_error(['message' => 'Invalid nonce'], 403);
		}

		global $wpdb;

		// 🔧 FORM Plugins Definition
		$form_plugins = [
			['name' => 'Contact Form 7', 'file' => 'contact-form-7/wp-contact-form-7.php', 'is_premium' => false],
			['name' => 'Gravity Form', 'file' => 'gravityforms/gravityforms.php', 'is_premium' => true],
			['name' => 'Ninja Form', 'file' => 'ninja-forms/ninja-forms.php', 'is_premium' => false],
			['name' => 'WP Forms', 'file' => 'wpforms-lite/wpforms.php', 'is_premium' => false],
			['name' => 'WP Forms Pro', 'file' => 'wpforms/wpforms.php', 'is_premium' => true],
			['name' => 'Elementor Form', 'file' => 'elementor-pro/elementor-pro.php', 'is_premium' => true],
			['name' => 'QU Forms', 'file' => 'quform/quform.php', 'is_premium' => true],
		];

		$installed_plugins = get_option('active_plugins', []);
		$form_data = [];

		foreach ($form_plugins as $plugin) {
			$form_data[] = [
				'name' => $plugin['name'],
				'type' => 'forms',
				'slug' => $plugin['file'],
				'is_premium' => $plugin['is_premium'],
				'status' => file_exists(WP_PLUGIN_DIR . '/' . $plugin['file'])
				? (in_array($plugin['file'], $installed_plugins) ? 'active' : 'inactive')
				: 'not_installed',
			];
		}

		// 🧩 CRM and Helpdesk from DB
		$provider_table = $wpdb->prefix . 'smack_ccp_provider_list';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedIdentifierPlaceholder -- Custom table query, no WP API equivalent; %i requires WP 6.2+.
		$provider_data = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, provider_name AS name, type, auth_type, status FROM %i WHERE is_trash = 0", // phpcs:ignore
				$provider_table
			),
			ARRAY_A
		);

		// Format each provider entry
		foreach ($provider_data as &$provider) {
			$provider['slug'] = strtolower(str_replace(' ', '-', $provider['name']));
			$provider['type'] = strtolower(trim($provider['type'])); // normalize
		}

		// ✅ Final merged marketplace response
		wp_send_json_success([
			'items' => array_merge($form_data, $provider_data)
		]);
	}

	public function handle_marketplace_action()
	{
		check_ajax_referer('smack-ccp-nonce', 'securekey');

		if (!current_user_can('activate_plugins')) {
			wp_send_json_error(['message' => 'Unauthorized access'], 403);
		}

		$plugin_slug = sanitize_text_field( wp_unslash( $_POST['slug'] ?? '' ) );
		$action_type = sanitize_text_field( wp_unslash( $_POST['action_type'] ?? '' ) );

		if (empty($plugin_slug)) {
			wp_send_json_error(['message' => 'Plugin slug is missing']);
		}

		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		switch ($action_type) {
			case 'activate':
				$result = activate_plugin($plugin_slug);
				if (is_wp_error($result)) {
					wp_send_json_error(['message' => $result->get_error_message()]);
				}
				wp_send_json_success(['message' => 'Plugin activated successfully']);
				break;

			case 'deactivate':
				deactivate_plugins($plugin_slug);
				wp_send_json_success(['message' => 'Plugin deactivated successfully']);
				break;

			default:
				wp_send_json_error(['message' => 'Unsupported action']);
				break;
		}
	}
}

// 🚀 Init
SmackCcpmarketplace::get_instance();