<?php


namespace SmackCoders\CCP;

if (!defined('ABSPATH')) {
    exit;
}
class ContactForm7Handler implements SmackThirdPartyPluginHandlerInterface {

    private static $instance = null;

    public static function get_instance(): self {

        if (self::$instance === null) {

            self::$instance = new self();

        }

        return self::$instance;
        
    }

    private function __construct() {

        add_action('wpcf7_before_send_mail', [$this, 'smack_ccp_handle_cf7_submission']);

    }

    public function is_plugin_active(): bool {
        return is_plugin_active('contact-form-7/wp-contact-form-7.php');
    }

    public function get_forms(): array {
        
        $forms = get_posts([
            'post_type' => 'wpcf7_contact_form',
            'numberposts' => -1,
        ]);

        $form_list = [];

        foreach ($forms as $form) {
            $form_list[] = [
                'id'    => $form->ID,
                'title' => $form->post_title,
            ];
        }
        return $form_list;
    }

    public function get_form_fields(int $form_id): array {
        if (empty($form_id) || get_post_type($form_id) !== 'wpcf7_contact_form') {
            return [];
        }
    
        $form_post = get_post($form_id);
        if (!$form_post || empty($form_post->post_content)) {
            return [];
        }
    
        $form_content = $form_post->post_content;
        $fields = [];
    
        preg_match_all('/(.*?)(\[(\w+\*?)\s+([^\]]+)\])/', $form_content, $matches, PREG_SET_ORDER);
        
        foreach ($matches as $match) {
            $full_line   = trim($match[0]);
            $label_guess = wp_strip_all_tags(trim($match[1])); 
            $raw_type    = $match[3];
            $field_type  = rtrim($raw_type, '*');
            $required    = str_ends_with($raw_type, '*');
            
            if ($label_guess === '' || preg_match('/^\W+$/', $label_guess)) {
                $label_guess = ucfirst($field_type);
            }
            
            $attributes  = $match[4];
            $attr_parts  = preg_split('/\s+/', trim($attributes));
            $field_name  = $attr_parts[0];
            
            $fields[] = [
                'type'     => $field_type,
                'name'     => $field_name,
                'label'    => $label_guess,
                'required' => $required,
            ];
        }
        
        return $fields;
    }
    
    public function smack_ccp_handle_cf7_submission() {

        global $wpdb;
        $submission = \WPCF7_Submission::get_instance();
        
        if (!$submission) {
            return;
        }
        
        $form_data = $submission->get_posted_data();
        $contact_form = $submission->get_contact_form();
        $contact_form_id = $contact_form->id();

        // error_log(print_r([
        //     "submitted_data" => $form_data,
        //     "form_id" => $contact_form_id
        // ], true), 3, SMACK_CCP_PLUGIN_PATH . 'debug.log');
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $form_handler = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id, credentials_id, module, mapping FROM {$wpdb->prefix}smack_ccp_form_handlers
                 WHERE third_party_form_id = %d AND status = 'active'",
                $contact_form_id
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
                    // error_log('CCP CF7 Error: Unsupported provider specified: ' . $provider);
                    $this->log_to_db($form_id_db, $form_data, 'failed', "Unsupported provider: $provider", null, $credentials_id, $module, [], $provider);
                    continue 2;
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

            if ( is_wp_error( $sync_result ) ) {
                $sync_status      = 'failed';
                $response         = '';
                $response_message = $sync_result->get_error_message();
                $return_id        = '';
            } else {
                $sync_status      = $sync_result['status'] ?? 'failed';
                $response         = (isset($sync_result['response']) && is_array($sync_result['response'])) ? json_encode($sync_result['response']) : ($sync_result['response'] ?? '');
                $response_message = (isset($sync_result['message']) && is_array($sync_result['message'])) ? json_encode($sync_result['message']) : ($sync_result['message'] ?? '');
                $return_id        = $sync_result['id'] ?? '';
            }

            $this->log_to_db($form_id_db, $form_data, $sync_status, $response_message, $return_id, $credentials_id, $module, $crm_payload, $provider, $response);

            if ($sync_status === 'success') {
                $messages[] = "✅ $response_message";
            } else {
                $has_failure = true;
                $messages[] = "❌ Failed to sync to `$provider`: $response_message";
            }
        } 

        if ($has_failure) {
            // error_log('CCP CF7: One or more syncs failed. ' . print_r($messages, true));
        } else if (!empty($messages)) {
            // error_log('CCP CF7: All data synced successfully. ' . print_r($messages, true));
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