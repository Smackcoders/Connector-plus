<?php

namespace SmackCoders\CCP;

if (!defined('ABSPATH')) {
    exit;
}

class ElementorFormsHandler implements SmackThirdPartyPluginHandlerInterface {

    private static $instance = null;

    public static function get_instance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'elementor_pro/forms/new_record', [$this, 'smack_ccp_handle_elementor_form_submission'], 10, 2 );
    }

    public function is_plugin_active(): bool {
        return is_plugin_active('elementor-pro/elementor-pro.php');
    }

    public function get_forms(): array {
        global $wpdb;
        $forms = [];
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $listOfForms = $wpdb->get_results(
            $wpdb->prepare( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s", '__elementor_forms_snapshot' ),
            ARRAY_A
        );
        if (!empty($listOfForms)) {
            foreach ($listOfForms as $formMeta) {
                $formData = $formMeta['meta_value'];
                $decodedData = json_decode($formData);
                if (is_array($decodedData) && isset($decodedData[0]->name)) {
                    $forms[] = [
                        'id'    => $formMeta['post_id'],
                        'title' => $decodedData[0]->name
                    ];
                }
            }
        }
        return $forms;
    }

    public function get_form_fields(int $form_id): array {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '__elementor_forms_snapshot' AND post_id = %d",
                $form_id
            ),
            ARRAY_A
        );
        if (empty($results) || empty($results[0]['meta_value'])) {
            return [];
        }
        $formData = $results[0]['meta_value'];
        $decodedData = json_decode($formData);
        if (empty($decodedData) || empty($decodedData[0]->fields)) {
            return [];
        }
        $fields = [];
        foreach ($decodedData[0]->fields as $field) {
            if (isset($field->id) && isset($field->label)) {
                $fields[] = [
                    'id'    => $field->id,
                    'label' => $field->label,
                ];
            }
        }
        return $fields;
    }
    
    public function smack_ccp_handle_elementor_form_submission( $record, $handler ) {
        global $wpdb;
        $form_name = $record->get_form_settings( 'form_name' );
        $e_table = $wpdb->prefix . 'e_submissions';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedIdentifierPlaceholder -- Custom table query; %i requires WP 6.2+.
        $post_id = $wpdb->get_var($wpdb->prepare("SELECT post_id FROM %i WHERE form_name = %s LIMIT 1", $e_table, $form_name));

        $raw_fields = $record->get( 'fields' );
        $submitted_data = [];
        foreach ( $raw_fields as $id => $field ) {
            $submitted_data[ $id ] = $field['value'];
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $form_handlers = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id, credentials_id, module, mapping FROM {$wpdb->prefix}smack_ccp_form_handlers
                WHERE third_party_form_id = %d AND status = 'active'",
                $post_id
            ),
            ARRAY_A
        );

        if (empty($form_handlers)) {
            return;
        }

        $messages = [];
        $has_failure = false;

        foreach ($form_handlers as $handler_entry) {
            $handler_id = intval($handler_entry['id']);
            $credentials_id = intval($handler_entry['credentials_id']);
            $module = sanitize_text_field($handler_entry['module']);
            $mapping = json_decode($handler_entry['mapping'], true);

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $provider_id = $wpdb->get_var($wpdb->prepare(
                "SELECT provider_id FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d AND status = 'active' AND is_delete = 0",
                $credentials_id
            ));

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $provider = $wpdb->get_var($wpdb->prepare(
                "SELECT provider_name FROM {$wpdb->prefix}smack_ccp_provider_list WHERE id = %d AND status = 'active' AND is_trash = 0",
                $provider_id
            ));

            if (!$provider) continue;

            $instance = null;
            switch ($provider) {
                case 'zoho':
                    require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/ZohoAuth.php';
                    $instance = ZohoAuth::get_instance();
                    break;
                case 'zoho-plus':
                    require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/ZohoPlusAuth.php';
                    $instance = ZohoPlusAuth::get_instance();
                    break;
                case 'zoho_support':
                    require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/ZohoDeskAuth.php';
                    $instance = ZohoDeskAuth::get_instance();
                    break;
                case 'salesforce':
                    require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/SalesforceAuth.php';
                    $instance = SalesforceAuth::get_instance();
                    break;
                case 'freshsales':
                    require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/FreshsalesAuth.php';
                    $instance = FreshsalesAuth::get_instance();
                    break;
                case 'vtiger':
                    require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/VtigerAuth.php';
                    $instance = VtigerAuth::get_instance();
                    break;
                case 'suite':
                    require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/SuiteAuth.php';
                    $instance = SuiteAuth::get_instance();
                    break;
                case 'freshdesk':
                    require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/FreshDeskAuth.php';
                    $instance = FreshDeskAuth::get_instance();
                    break;
                case 'vtiger_helpdesk':
                    require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/VtigerDeskAuth.php';
                    $instance = VtigerDeskAuth::get_instance();
                    break;
                case 'zendesk':
                    require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/ZenDeskAuth.php';
                    $instance = ZenDeskAuth::get_instance();
                    break;
            }

            if (!$instance) continue;

            $crm_payload = [];
            $mapping_flat = $this->flatten_mapping(is_array($mapping) ? ($mapping[0] ?? []) : []);

            foreach ($mapping_flat as $crm_field => $form_field_name) {
                if (isset($submitted_data[$form_field_name])) {
                    $raw_value = $submitted_data[$form_field_name];
                    $crm_payload[$crm_field] = is_array($raw_value) ? sanitize_text_field(reset($raw_value)) : sanitize_text_field($raw_value);
                }
            }

            // error_log(print_r(["Elementor CRM Payload" => $crm_payload], true), 3, SMACK_CCP_PLUGIN_PATH . 'debug.log');

            $sync_result = $instance->sync_data($credentials_id, $module, $crm_payload);

            $sync_status = $sync_result['status'] ?? 'failed';
            $response = is_array($sync_result['response'] ?? '') ? json_encode($sync_result['response']) : ($sync_result['response'] ?? '');
            $response_message = is_array($sync_result['message'] ?? '') ? json_encode($sync_result['message']) : ($sync_result['message'] ?? '');
            $return_id = $sync_result['id'] ?? '';

            $logs_table = $wpdb->prefix . 'smack_ccp_log_list';
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $wpdb->insert(
                $logs_table,
                [
                    'form_id'         => $handler_id,
                    'submission_data' => maybe_serialize($submitted_data),
                    'submitted_at'    => current_time('mysql'),
                    'status'          => $sync_status,
                    'response'        => $response,
                    'return_id'       => $return_id,
                    'message'         => $response_message,
                    'resync_attempted'=> 0,
                    'provider'        => $provider,
                    'credential_id'   => $credentials_id,
                    'module'          => $module,
                    'crm_payload'     => maybe_serialize($crm_payload)
                ]
            );

            if ($sync_status === 'success') {
                $messages[] = "✅ $response_message";
            } else {
                $has_failure = true;
                $messages[] = "❌ Failed to sync to `$provider`: $response_message";
            }
        }

        if ($has_failure) {
            wp_send_json_error(['message' => 'One or more syncs failed.', 'details' => $messages]);
        } else {
            wp_send_json_success(['message' => 'All data synced successfully.', 'details' => $messages]);
        }
    }

    public function flatten_mapping(array $array, string $prefix = ''): array {
        $result = [];
        foreach ($array as $key => $value) {
            if ($key === 'crm_field' && isset($array['form_field'])) {
                $result[$array['crm_field']] = $array['form_field'];
                return $result;
            }
            if (is_array($value)) {
                $result += $this->flatten_mapping($value, $prefix);
            }
        }
        return $result;
    }
}