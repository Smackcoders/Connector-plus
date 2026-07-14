<?php
namespace SmackCoders\CCP;

if (!defined('ABSPATH')) {
    exit;
}

class SmackCustomViewsHandler {
    private static $instance;
    private $table_name;

    private function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'smack_custom_views';

        // Hook actions for custom views
        add_action('wp_ajax_smack_ccp_create_custom_view', [$this, 'smack_ccp_create_custom_view']);
        add_action('wp_ajax_nopriv_smack_ccp_create_custom_view', [$this, 'smack_ccp_create_custom_view']);
        
        add_action('wp_ajax_smack_ccp_get_custom_views', [$this, 'smack_ccp_get_custom_views']);
        add_action('wp_ajax_nopriv_smack_ccp_get_custom_views', [$this, 'smack_ccp_get_custom_views']);
        
        add_action('wp_ajax_smack_ccp_update_custom_view', [$this, 'smack_ccp_update_custom_view']);
        add_action('wp_ajax_nopriv_smack_ccp_update_custom_view', [$this, 'smack_ccp_update_custom_view']);
        
        add_action('wp_ajax_smack_ccp_toggle_custom_view_status', [$this, 'smack_ccp_toggle_custom_view_status']);
        add_action('wp_ajax_nopriv_smack_ccp_toggle_custom_view_status', [$this, 'smack_ccp_toggle_custom_view_status']);
        
        add_action('wp_ajax_smack_ccp_trash_custom_view', [$this, 'smack_ccp_trash_custom_view']);
        add_action('wp_ajax_nopriv_smack_ccp_trash_custom_view', [$this, 'smack_ccp_trash_custom_view']);

        // Add AJAX handler for logged-in users
        add_action('wp_ajax_get_form_submission_details', [$this, 'smack_ccp_get_form_submission_details']);
        // Add AJAX handler for non-logged-in users
        add_action('wp_ajax_nopriv_get_form_submission_details', [$this, 'smack_ccp_get_form_submission_details']);
    }

    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    // Function to create a custom view
    public function smack_ccp_create_custom_view() {
        // Log incoming request
        // error_log('smack_ccp_create_custom_view Request: ' . print_r($_POST, true));

        // Verify nonce for security
        if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'smack-ccp-nonce')) {
            // error_log('Nonce validation failed');
            wp_send_json_error(['message' => 'Security check failed.']);
        }

        global $wpdb;

        // Sanitize inputs
        $form_id = isset($_POST['form_id']) ? intval($_POST['form_id']) : 0;
        $cus_view_name = isset($_POST['cus_view_name']) ? sanitize_text_field(wp_unslash($_POST['cus_view_name'])) : '';
        $filter = isset($_POST['filter']) ? sanitize_textarea_field(wp_unslash($_POST['filter'])) : '';
        $fields = isset($_POST['fields']) ? sanitize_textarea_field(wp_unslash($_POST['fields'])) : '';
        $status = isset($_POST['status']) && in_array(sanitize_text_field(wp_unslash($_POST['status'])), ['active', 'inactive']) ? sanitize_text_field(wp_unslash($_POST['status'])) : 'active';

        // Log sanitized values
        // error_log('Form ID: ' . $form_id);
        // error_log('Custom View Name: ' . $cus_view_name);
        // error_log('Filter: ' . $filter);
        // error_log('Fields: ' . $fields);
        // error_log('Status: ' . $status);

        // Validate form_id
        if ($form_id === 0 || empty($cus_view_name)) {
            // error_log('Form ID or Custom View Name is missing');
            wp_send_json_error(['message' => 'Form ID or Custom View Name is missing.']);
        }

        // Insert custom view data into the database
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $inserted = $wpdb->insert(
            $this->table_name,
            [
                'form_id' => $form_id,
                'cus_view_name' => $cus_view_name,
                'filter' => wp_json_encode($filter),  // Save filter (conditions) as JSON
                'fields' => wp_json_encode($fields),  // Save fields (columns) as JSON
                'status' => $status,
                'is_delete' => 0,
            ],
            ['%d', '%s', '%s', '%s', '%s', '%d']
        );

        // Log the result of the insert
        if ($inserted) {
            // error_log('Custom view created successfully');
            wp_send_json_success(['message' => 'View created successfully']);
        } else {
            // error_log('Failed to create view');
            wp_send_json_error(['message' => 'Failed to create view']);
        }
    }

    // Function to get form submission details
    public function smack_ccp_get_form_submission_details() {
        // Log incoming request
        // error_log('smack_ccp_get_form_submission_details Request: ' . print_r($_POST, true));

        // Verify nonce for security
        if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'smack-ccp-nonce')) {
            // error_log('Nonce validation failed');
            wp_send_json_error(['message' => 'Security check failed.']);
        }

        global $wpdb;

        // Get the form ID from the request
        $form_id = isset($_POST['form_id']) ? intval($_POST['form_id']) : 0;
        // error_log('Form ID: ' . $form_id);

        if ($form_id === 0) {
            // error_log('Invalid form ID');
            wp_send_json_error(['message' => 'Invalid form ID.']);
        }

        // Fetch the form details from the database
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $form = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}smack_ccp_form_handlers WHERE id = %d", $form_id
        ), ARRAY_A);

        if (!$form) {
            // error_log('Form not found for ID ' . $form_id);
            wp_send_json_error(['message' => 'Form not found.']);
        }

        // Log form data
        // error_log('Form data: ' . print_r($form, true));

        // Fetch the form submissions (logs) for this form
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $logs = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}smack_ccp_log_list WHERE form_id = %d", $form_id
        ), ARRAY_A);

        if (empty($logs)) {
            // error_log('No logs found for form ID ' . $form_id);
            wp_send_json_error(['message' => 'No submissions found for this form.']);
        }

        // Deserialize the submission data and CRM payloads
        $submission_data = unserialize($logs[0]['submission_data']);
        $crm_payload = unserialize($logs[0]['crm_payload']);
        // error_log('Submission Data: ' . print_r($submission_data, true));
        // error_log('CRM Payload: ' . print_r($crm_payload, true));

        // Return form and submission details
        wp_send_json_success([
            'form_name' => $form['form_name'],
            'submission_data' => $submission_data,
            'crm_payload' => $crm_payload
        ]);
    }

    // Function to update a custom view
    public function smack_ccp_update_custom_view() {
        check_ajax_referer('smack-ccp-nonce', 'securekey');
        global $wpdb;

        $view_id = isset($_POST['view_id']) ? intval($_POST['view_id']) : 0;
        // error_log('View ID: ' . $view_id);

        $cus_view_name = isset($_POST['cus_view_name']) ? sanitize_text_field(wp_unslash($_POST['cus_view_name'])) : '';
        // error_log('Custom View Name: ' . $cus_view_name);

        $filter = isset($_POST['filter']) ? sanitize_textarea_field(wp_unslash($_POST['filter'])) : '';
        // error_log('Filter: ' . $filter);

        $fields = isset($_POST['fields']) ? sanitize_textarea_field(wp_unslash($_POST['fields'])) : '';
        // error_log('Fields: ' . $fields);

        $status = isset($_POST['status']) && in_array(sanitize_text_field(wp_unslash($_POST['status'])), ['active', 'inactive']) ? sanitize_text_field(wp_unslash($_POST['status'])) : 'active';
        // error_log('Status: ' . $status);

        if ($view_id === 0 || empty($cus_view_name)) {
            // error_log('View ID or Custom View Name is missing');
            wp_send_json_error(['message' => 'View ID or Custom View Name is missing.']);
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $updated = $wpdb->update(
            $this->table_name,
            [
                'cus_view_name' => $cus_view_name,
                'filter' => wp_json_encode(json_decode($filter, true)),
                'fields' => wp_json_encode(json_decode($fields, true)),
                'status' => $status,
            ],
            ['id' => $view_id],
            ['%s', '%s', '%s', '%s'],
            ['%d']
        );

        // Log the update result
        if ($updated !== false) {
            // error_log('Custom view updated successfully');
            wp_send_json_success(['message' => 'View updated successfully']);
        } else {
            // error_log('Failed to update view');
            wp_send_json_error(['message' => 'Failed to update view']);
        }
    }

    // Function to toggle custom view status
    public function smack_ccp_toggle_custom_view_status() {
        check_ajax_referer('smack-ccp-nonce', 'securekey');
        global $wpdb;

        $view_id = isset($_POST['view_id']) ? intval($_POST['view_id']) : 0;
        $new_status = isset($_POST['status']) && sanitize_text_field(wp_unslash($_POST['status'])) === 'active' ? 'inactive' : 'active';
        // error_log('View ID: ' . $view_id . ', New Status: ' . $new_status);

        if ($view_id === 0) {
            // error_log('View ID is required');
            wp_send_json_error(['message' => 'View ID is required.']);
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $updated = $wpdb->update(
            $this->table_name,
            ['status' => $new_status],
            ['id' => $view_id],
            ['%s'],
            ['%d']
        );

        // Log the status toggle result
        if ($updated !== false) {
            // error_log('Custom view status updated');
            wp_send_json_success(['new_status' => $new_status]);
        } else {
            // error_log('Failed to update status');
            wp_send_json_error(['message' => 'Failed to update status']);
        }
    }

    // Function to trash a custom view
    public function smack_ccp_trash_custom_view() {
        check_ajax_referer('smack-ccp-nonce', 'securekey');
        global $wpdb;

        $view_id = isset($_POST['view_id']) ? intval($_POST['view_id']) : 0;
        // error_log('View ID: ' . $view_id);

        if ($view_id === 0) {
            // error_log('View ID is required');
            wp_send_json_error(['message' => 'View ID is required.']);
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $updated = $wpdb->update(
            $this->table_name,
            ['is_delete' => 1],
            ['id' => $view_id],
            ['%d'],
            ['%d']
        );

        // Log the trash result
        if ($updated !== false) {
            // error_log('Custom view moved to trash');
            wp_send_json_success(['message' => 'View moved to trash']);
        } else {
            // error_log('Failed to delete view');
            wp_send_json_error(['message' => 'Failed to delete view']);
        }
    }
}
