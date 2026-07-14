<?php


namespace SmackCoders\CCP;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Gravity Forms Handler
 */
class GravityFormsHandler implements SmackThirdPartyPluginHandlerInterface {
    private static $instance = null;

    public static function get_instance(): self {

        if (self::$instance === null) {
    
            self::$instance = new self();
    
        }
    
        return self::$instance;
    
    }

    private function __construct() {

        add_action( 'gform_after_submission', [ $this, 'smack_ccp_handle_gravity_form_submission' ], 10, 2 );
 
    }

    public function is_plugin_active(): bool {
        return is_plugin_active('gravityforms/gravityforms.php');
    }

    public function get_forms(): array {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $forms = $wpdb->get_results("SELECT id, title FROM {$wpdb->prefix}gf_form WHERE is_active = 1");
        
        $form_list = [];
        foreach ($forms as $form) {
            $form_list[] = [
                'id'    => $form->id,
                'title' => $form->title,
            ];
        }
    
        return $form_list;
    }    

    public function get_form_fields(int $form_id): array {
        global $wpdb;
    
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT display_meta FROM {$wpdb->prefix}gf_form_meta WHERE form_id = %d",
                $form_id
            )
        );
    
        if (empty($results) || !isset($results[0]->display_meta)) {
            return [];
        }
    
        $display_meta = json_decode($results[0]->display_meta);
    
        if (empty($display_meta) || empty($display_meta->fields)) {
            return [];
        }
        
        $fields = [];
        foreach ($display_meta->fields as $field) {
            if (isset($field->id) && isset($field->label)) {
                $fields[] = [
                    'id'    => $field->id,
                    'name'  => $field->id, // Add name for consistency
                    'label' => $field->label,
                ];
            }
        }
        
        return $fields;
    }

    public function smack_ccp_handle_gravity_form_submission( $entry, $form ) {

        $form_data = [];
    
        $form_id = $form['id'] ?? 'unknown';
        // error_log( print_r( [ 'Gravity form_id' => $form_id ], true ), 3, SMACK_CCP_PLUGIN_PATH . 'debug.log' );
    
        foreach ( $form['fields'] as $field ) {
            if ( is_array( $field->inputs ) && ! empty( $field->inputs ) ) {
                // Multi-input field (e.g., Name or Address)
                foreach ( $field->inputs as $input ) {
                    $input_id = (string) $input['id']; // e.g., "2.2"
                    $value = rgar( $entry, $input_id );
    
                    $form_data[ "input_" . str_replace('.', '_', $input_id) ] = isset($value) ? $value : '';
                }
            } else {
                // Single field
                $field_id = (string) $field->id;
                $value = rgar( $entry, $field_id );
    
                $form_data[ "input_" . $field_id ] = isset($value) ? $value : '';
            }
        }
        // error_log( print_r( [ 'Gravity Submitted Data' => $form_data ], true ), 3, SMACK_CCP_PLUGIN_PATH . 'debug.log' );
        
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $form_handler = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id, credentials_id, module, mapping FROM {$wpdb->prefix}smack_ccp_form_handlers
                WHERE third_party_form_id = %d AND status = 'active'",
                $form_id
            ),
            ARRAY_A
        );

        if (empty($form_handler)) {
            return;
        }

        $messages = [];
        $has_failure = false;

        foreach($form_handler as $credentials){
            $form_id_db = intval($credentials['id']);
            $credentials_id = intval($credentials['credentials_id']);
            $module = sanitize_text_field($credentials['module']);
            $mapping = json_decode($credentials['mapping'], true);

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
            
                default:
                    // error_log("CCP Gravity Error: Unsupported provider specified: $provider");
                    $this->log_to_db($form_id_db, $form_data, 'failed', "Unsupported provider specified: $provider", null, $credentials_id, $module, [], $provider);
                    continue 2; // Fixed: continue in switch inside foreach needs continue 2
            }
        
            if (empty($mapping)) {
                $this->log_to_db($form_id_db, $form_data, 'failed', 'Missing mapping configuration.', null, $credentials_id, $module, [], $provider);
                continue;
            }

            $mapping_flat = $this->flatten_mapping($mapping[0]); 
            $crm_payload = [];

            foreach ($mapping_flat as $crm_field => $form_field_name) {
                if (isset($form_data[$form_field_name])) {
                    $raw_value = $form_data[$form_field_name];
                    $value = is_array($raw_value) ? sanitize_text_field(reset($raw_value)) : sanitize_text_field($raw_value);
                    $crm_payload[$crm_field] = $value;
                }
            }

            // error_log(print_r(["CRM Payload" => $crm_payload], true), 3, SMACK_CCP_PLUGIN_PATH . 'debug.log');

            $sync_result = $instance->sync_data($credentials_id, $module, $crm_payload);

            $sync_status      = $sync_result['status'];
            $response         = is_array($sync_result['response']) ? json_encode($sync_result['response']) : $sync_result['response'];
            $response_message = is_array($sync_result['message']) ? json_encode($sync_result['message']) : $sync_result['message'];
            $return_id        = $sync_result['id'];

            $this->log_to_db($form_id_db, $form_data, $sync_status, $response_message, $return_id, $credentials_id, $module, $crm_payload, $provider, $response);

            if ($sync_status === 'success') {
                $messages[] = "✅ $response_message";
            } else {
                $has_failure = true;
                $messages[] = "❌ Failed to sync to `$provider`: $response_message";
            }
        } // end foreach

        if ($has_failure) {
            wp_send_json_error([
                'message'  => 'One or more syncs failed.',
                'details'  => $messages,
            ]);
        } else if (!empty($messages)) {
            wp_send_json_success([
                'message' => 'All data synced successfully.',
                'details' => $messages,
            ]);
        }
    }

    /**
     * Helper method to log sync results to the database.
     */
    private function log_to_db($form_id, $form_data, $status, $message, $return_id, $credentials_id, $module, $crm_payload, $provider, $response = '') {
        global $wpdb;
        $logs_table = $wpdb->prefix . 'smack_ccp_log_list';
        $current_time = current_time('mysql');
        $form_data_serialized = maybe_serialize($form_data);

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $wpdb->insert(
            $logs_table,
            [
                'form_id'           => $form_id,
                'submission_data'   => $form_data_serialized,
                'submitted_at'      => $current_time,
                'status'            => $status,
                'response'          => is_array($response) ? json_encode($response) : $response,
                'return_id'         => $return_id,
                'message'           => $message,
                'resync_attempted'  => 0,
                'resync_date'       => null,
                'provider'          => $provider,
                'credential_id'     => $credentials_id,
                'module'            => $module,
                'crm_payload'       => maybe_serialize($crm_payload)
            ],
            [ '%d', '%s', '%s', '%s','%s', '%s', '%s', '%d', '%s' , '%s' , '%d', '%s', '%s' ]
        );
    }

    public function flatten_mapping(array $mapping_rows): array {
        $result = [];
        foreach ($mapping_rows as $row) {
            if (is_array($row) && isset($row['name']) && !empty($row['mapped_to'])) {
                $result[$row['mapped_to']] = $row['name'];
            }
        }
        return $result;
    }
}