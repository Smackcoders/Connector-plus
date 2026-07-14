<?php

namespace SmackCoders\CCP;

if (!defined('ABSPATH')) {
    exit;
}

class SmackLogHandler {
    private static $instance = null;
    private $table_name;

    private function __construct() {

        global $wpdb;
    
        $this->table_name = $wpdb->prefix . 'smack_ccp_log_list';

        add_action('wp_ajax_smack_ccp_get_logs', [$this, 'smack_ccp_get_logs']);
        add_action('wp_ajax_nopriv_smack_ccp_get_logs', [$this, 'smack_ccp_get_logs']);

        add_action('wp_ajax_smack_ccp_resync_log', [$this, 'smack_ccp_resync_log']);
        add_action('wp_ajax_nopriv_smack_ccp_resync_log', [$this, 'smack_ccp_resync_log']);
        
        add_action('wp_ajax_smack_ccp_get_form_submission_summary', [$this, 'smack_ccp_get_form_submission_summary']);
        add_action('wp_ajax_nopriv_smack_ccp_get_form_submission_summary', [$this, 'smack_ccp_get_form_submission_summary']);

        add_action('wp_ajax_smack_ccp_clear_logs', [$this, 'smack_ccp_clear_logs']);
        add_action('wp_ajax_nopriv_smack_ccp_clear_logs', [$this, 'smack_ccp_clear_logs']);
        
    }
    
    public static function get_instance() {

        if (self::$instance === null) {
            
            self::$instance = new self();

        }

        return self::$instance;

    }

    public function smack_ccp_get_logs() {
        check_ajax_referer('smack-ccp-nonce', 'securekey');
        global $wpdb;

        $logs_table = $wpdb->prefix . 'smack_ccp_log_list';
        $form_table = $wpdb->prefix . 'smack_ccp_form_handlers';

        $limit = isset($_POST['limit']) ? intval($_POST['limit']) : 20;
        $offset = isset($_POST['offset']) ? intval($_POST['offset']) : 0;
        $search = isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '';
        $filter = isset($_POST['filter']) ? sanitize_text_field($_POST['filter']) : 'all';

        $where_clauses = ["1=1"];
        $query_args = [];

        if (!empty($search)) {
            $where_clauses[] = "(form.form_name LIKE %s OR form.form_type LIKE %s OR log.status LIKE %s OR log.submitted_at LIKE %s)";
            $like_search = '%' . $wpdb->esc_like($search) . '%';
            array_push($query_args, $like_search, $like_search, $like_search, $like_search);
        }

        $desk_providers = ['zendesk', 'freshdesk', 'zoho_support', 'vtiger_helpdesk', 'freshservice'];
        if ($filter === 'desk') {
            $in_clause = implode("','", esc_sql($desk_providers));
            $where_clauses[] = "log.provider IN ('$in_clause')";
        } elseif ($filter === 'crm') {
            $in_clause = implode("','", esc_sql($desk_providers));
            $where_clauses[] = "log.provider NOT IN ('$in_clause')";
        }

        $where_sql = implode(' AND ', $where_clauses);

        // Get total count
        $count_sql = "SELECT COUNT(*) FROM {$logs_table} AS log LEFT JOIN {$form_table} AS form ON log.form_id = form.id WHERE {$where_sql}";
        // phpcs:disable WordPress.DB.PreparedSQL.NotPrepared
        $total_count = $wpdb->get_var(!empty($query_args) ? $wpdb->prepare($count_sql, $query_args) : $count_sql);
        // phpcs:enable

        $query_args[] = $limit;
        $query_args[] = $offset;

        $data_sql = "
            SELECT
                log.id,
                log.form_id,
                log.submitted_at,
                log.status,
                log.message,
                log.return_id,
                log.response,
                log.crm_payload,
                log.submission_data,
                log.provider,
                form.form_name,
                form.shortcode,
                form.module AS form_module,
                form.form_type,
                log.submission_count,
                form.status AS form_status
            FROM {$logs_table} AS log
            LEFT JOIN {$form_table} AS form ON log.form_id = form.id
            WHERE {$where_sql}
            ORDER BY log.submitted_at DESC
            LIMIT %d OFFSET %d
        ";

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
        $logs = $wpdb->get_results(
            $wpdb->prepare($data_sql, $query_args),
            ARRAY_A
        );
        // phpcs:enable

        if (!empty($logs)) {
            foreach ($logs as &$log) {
                $log['submission_data'] = maybe_unserialize($log['submission_data']);
                $log['crm_payload'] = maybe_unserialize($log['crm_payload']);
                $log['response'] = maybe_unserialize($log['response']);
            }
            wp_send_json_success(['logs' => $logs, 'total' => intval($total_count)]);
        } else {
            wp_send_json_success(['logs' => [], 'total' => 0]);
        }
    }

    public function smack_ccp_get_form_submission_summary() {
        check_ajax_referer('smack-ccp-nonce', 'securekey');
        global $wpdb;

        try {
            $form_table = $wpdb->prefix . 'smack_ccp_form_handlers';
            $log_table  = $wpdb->prefix . 'smack_ccp_log_list';

            // Basic check to ensure tables exist
            // phpcs:ignore
            if ( ! $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $form_table ) ) || ! $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $log_table ) ) ) {
                wp_send_json_error(['message' => 'Required database tables are missing.']);
            }

            // phpcs:diable
            $query = $wpdb->prepare("
                SELECT 
                    f.id AS form_id,
                    f.form_name,
                    f.form_type,
                    SUM(l.submission_count) AS total_submissions
                FROM %i f
                LEFT JOIN %i l ON f.id = l.form_id
                WHERE f.is_delete = %d
                GROUP BY f.id
                ORDER BY f.created_at DESC
            ", $form_table, $log_table, 0);
            // phpcs:enable

            // phpcs:ignore
            $results = $wpdb->get_results($query, ARRAY_A);

            if ($results === null) {
                wp_send_json_error(['message' => 'Database query failed.']);
            }

            wp_send_json_success(['data' => $results]);

        } catch (Exception $e) {
            // error_log('Form Submission Summary Error: ' . $e->getMessage());
            wp_send_json_error(['message' => 'An unexpected error occurred while fetching form summaries.']);
        }
    }

    public function smack_ccp_resync_log() {
        check_ajax_referer('smack-ccp-nonce', 'securekey');
        $log_id = isset($_POST['log_id']) ? (int) $_POST['log_id'] : 0;
    
        if (!$log_id) {
            wp_send_json_error(['message' => 'Invalid log ID.']);
        }
global $wpdb;
        
        // phpcs:ignore
        $log = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM %i WHERE id = %d", // phpcs:ignore
            $this->table_name,
            $log_id
        ), ARRAY_A);
    
        if (!$log) {
            wp_send_json_error(['message' => 'Log entry not found.']);
        }
        
        // Extract log details
        $credentials_id = (int) $log['credential_id'];
        $module         = $log['module'];

        $crm_payload = maybe_unserialize($log['crm_payload']);

        if (!is_array($crm_payload)) {
            $json_decoded = json_decode($log['crm_payload'], true);
            if (is_array($json_decoded)) {
                $crm_payload = $json_decoded;
            } else {
                wp_send_json_error(['message' => 'Invalid CRM payload format.']);
            }
        }
        
        $provider_name  = $log['provider'];
        
        // --- FAIL-SAFE FOR SALESFORCE COUNTRY PICKLISTS ---
        if ($provider_name === 'salesforce') {
            $country_iso = '';
            // Find country code first to resolve states
            foreach(['CountryCode', 'BillingCountryCode', 'MailingCountryCode', 'ShippingCountryCode', 'Country', 'BillingCountry', 'MailingCountry', 'ShippingCountry'] as $ckey) {
                if (!empty($crm_payload[$ckey]) && strlen($crm_payload[$ckey]) === 2) {
                    $country_iso = $crm_payload[$ckey];
                    break;
                }
            }
            foreach ($crm_payload as $key => $val) {
                // If field contains 'Country' but NOT 'Code', it likely expects the full name
                if (stripos($key, 'Country') !== false && stripos($key, 'Code') === false) {
                    $crm_payload[$key] = \WC()->countries->countries[$val] ?? $val;
                } 
                // If field contains 'State' but NOT 'Code', it likely expects the full name
                elseif (stripos($key, 'State') !== false && stripos($key, 'Code') === false) {
                    if (!empty($country_iso) && isset(\WC()->countries->states[$country_iso][$val])) {
                        $crm_payload[$key] = \WC()->countries->states[$country_iso][$val];
                    }
                }
            }
        }

        // --- FAIL-SAFE FOR VTIGER HELPDESK RESYNC ---
        // Retrying a log from the Log tab reuses the old payload. 
        // We must re-inject the email from submission_data if it's missing.
        if ($provider_name === 'vtiger_helpdesk' && empty($crm_payload['wp_user_email'])) {
            $submission_data = maybe_unserialize($log['submission_data']);
            if (is_array($submission_data)) {
                $crm_payload['wp_user_email'] = $submission_data['user_email'] ?? '';
            }
        }

        // Get provider instance
        $provider = $this->get_provider_instance($provider_name);
        if (!is_object($provider) || !method_exists($provider, 'sync_data')) {
            wp_send_json_error(['message' => 'Invalid provider or sync method not available.']);
        }
        
        // Attempt to sync
        $sync_result = $provider->sync_data($credentials_id, $module, $crm_payload);
        
        if (!$sync_result || !is_array($sync_result)) {
            // phpcs:ignore
            $wpdb->update(
                $this->table_name,
                [
                    'resync_attempted' => 1,
                    'resync_date'      => current_time('mysql'),
                    'message'          => 'Unknown error during resync.',
                    'response'         => maybe_serialize($sync_result),
                ],
                ['id' => $log_id]
            );

            wp_send_json_error(['message' => 'Resync failed.']);
        }

        // Update log record with result
        // phpcs:ignore
        $wpdb->update(
            $this->table_name,
            [
                'status'            => $sync_result['status'] === 'success' ? 'success' : 'failed',
                'resync_attempted'  => 1,
                'resync_date'       => current_time('mysql'),
                'return_id'         => isset($sync_result['id']) ? sanitize_text_field($sync_result['id']) : (isset($sync_result['return_id']) ? sanitize_text_field($sync_result['return_id']) : ''),
                'message'           => isset($sync_result['message']) ? sanitize_text_field($sync_result['message']) : '',
                'response'          => maybe_serialize($sync_result['response'] ?? []),
            ],
            ['id' => $log_id]
        );
        
        if ($sync_result['status'] === 'success') {
            wp_send_json_success(['message' => 'Resync successful.']);
        } else {
            $error_msg = $sync_result['message'] ?? 'Resync attempted but failed again.';
            wp_send_json_error(['message' => $error_msg]);
        }
    }    

    public function smack_ccp_clear_logs() {
        check_ajax_referer('smack-ccp-nonce', 'securekey');
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table truncation; no user input; table name is safe.
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is safe (prefixed by $wpdb->prefix); TRUNCATE does not accept parameters.
        $result = $wpdb->query("TRUNCATE TABLE {$this->table_name}");

        if ($result !== false) {
            wp_send_json_success(['message' => 'All logs have been successfully cleared.']);
        } else {
            wp_send_json_error(['message' => 'Failed to clear logs.']);
        }
    }

    private function get_provider_instance($provider_name) {
        switch ($provider_name) {
            case 'zoho':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/ZohoAuth.php';
                return ZohoAuth::get_instance();
    
            case 'zoho-plus':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/ZohoPlusAuth.php';
                return ZohoPlusAuth::get_instance();
    
            case 'zoho_support':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/ZohoDeskAuth.php';
                return ZohoDeskAuth::get_instance();
    
            case 'salesforce':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/SalesforceAuth.php';
                return SalesforceAuth::get_instance();
    
            case 'freshsales':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/FreshsalesAuth.php';
                return FreshsalesAuth::get_instance();
    
            case 'vtiger':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/VtigerAuth.php';
                return VtigerAuth::get_instance();
    
            case 'suite':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/SuiteAuth.php';
                return SuiteAuth::get_instance();
    
            case 'freshdesk':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/FreshDeskAuth.php';
                return FreshDeskAuth::get_instance();
    
            case 'vtiger_helpdesk':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/VtigerDeskAuth.php';
                return VtigerDeskAuth::get_instance();
    
            case 'zendesk':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/ZenDeskAuth.php';
                return ZenDeskAuth::get_instance();
    
            default:
                return null;
        }
    }
        
    public function ccp_track_history($data) {
        global $wpdb;
        $table = $wpdb->prefix . 'smack_ccp_log_list';

        $form_id = isset($data['form_id']) ? intval($data['form_id']) : 0;
        
        if ($form_id) {
            // phpcs:ignore
            $form_type = $wpdb->get_var($wpdb->prepare("SELECT form_type FROM {$wpdb->prefix}smack_ccp_form_handlers WHERE id = %d", $form_id));
        }
        
        $insert_data = [
            'form_id'         => $form_id,
            'provider'        => $data['provider'] ?? '',
            'credential_id'   => isset($data['credential_id']) ? intval($data['credential_id']) : 0,
            'module'          => $data['module'] ?? '',
            'crm_payload'     => maybe_serialize($data['crm_payload'] ?? []),
            'submission_data' => maybe_serialize($data['submission_data'] ?? []),
            'submitted_at'    => current_time('mysql'),
            'status'          => $data['status'] ?? 'pending',
            'return_id'       => $data['return_id'] ?? '',
            'message'         => $data['message'] ?? '',
            'response'        => maybe_serialize($data['response'] ?? []),
        ];

        // phpcs:ignore
        return $wpdb->insert($table, $insert_data);
    }
}
