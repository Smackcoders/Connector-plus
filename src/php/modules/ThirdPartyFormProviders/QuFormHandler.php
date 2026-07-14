<?php

namespace SmackCoders\CCP;

if (!defined('ABSPATH')) {
    exit;
}

class QUFormsHandler implements SmackThirdPartyPluginHandlerInterface {

    private static $instance = null;

    public static function get_instance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {}

    public function is_plugin_active(): bool {
        return is_plugin_active('quform/quform.php');
    }
    
    public function get_forms(): array {
        global $wpdb;
        $table_name = $wpdb->prefix . 'quform_forms';
        // phpcs:ignore
        $forms = $wpdb->get_results( "SELECT id, name FROM {$wpdb->prefix}quform_forms" );
        $form_list = [];
        foreach ($forms as $form) {
            $form_list[] = [
                'id'    => $form->id,
                'title' => $form->name,
            ];
        }
        return $form_list;
    }    
        
    public function get_form_fields(int $form_id): array {
        if (!class_exists('Quform_Repository')) {
            return [];
        }
        $repository = \Quform_Repository::getInstance();
        $form = $repository->getForm($form_id);
    
        if (!$form) {
            return [];
        }
    
        $elements = $form->getElements();
        $fields_data = [];
        foreach ($elements as $element) {
            if (!method_exists($element, 'getId') || !method_exists($element, 'getLabel')) {
                continue;
            }
            $fields_data[] = [
                'id'    => $element->getId(),
                'label' => $element->getLabel(),
                'type'  => $element->getType()
            ];
        }
        return $fields_data;
    }
    
    public function handle_form_submission(int $form_id, $entry): void {
        global $wpdb;
        if (!class_exists('Quform_Repository')) {
            return;
        }
        $repository = \Quform_Repository::getInstance();
        $form = $repository->getForm($form_id);
        if (!$form) {
            return;
        }
    
        $elements = $form->getElements();
        $field_labels = [];
        foreach ($elements as $element) {
            if (method_exists($element, 'getId') && method_exists($element, 'getLabel')) {
                $field_labels[$element->getId()] = $element->getLabel();
            }
        }
    
        $submitted_data = [];
        foreach ($entry as $key => $value) {
            $label = isset($field_labels[$key]) ? $field_labels[$key] : 'Unknown Field';
            $submitted_data[$label] = is_array($value) ? implode(', ', $value) : $value;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $form_handlers = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id, credentials_id, module, mapping FROM {$wpdb->prefix}smack_ccp_form_handlers
                WHERE third_party_form_id = %d AND status = 'active'",
                $form_id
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

            // error_log(print_r(["QuForm CRM Payload" => $crm_payload], true), 3, SMACK_CCP_PLUGIN_PATH . 'debug.log');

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
