<?php

namespace SmackCoders\CCP;

if (!defined('ABSPATH')) {
    exit;
}

use WP_Error;
class SuiteAuth implements SmackAuthInterface {

    private static $instance = null;

    private function __construct() {

    }

    public static function get_instance() {

        if (self::$instance === null) {

            self::$instance = new self();

        }

        return self::$instance;

    }
    
    public function authenticate(array $credentials) {

        $domain   = rtrim($credentials['suite_url'] ?? '', '/');
       
        $username = $credentials['suite_username'] ?? '';
        
        $password = $credentials['suite_password'] ?? '';
    
        $url = $domain . '/service/v4_1/rest.php';
        
        $login_parameters = [

            'user_auth' => [
                'user_name' => $username,
                'password'  => md5($password),
                'version'   => '1',
            ],

            'application_name' => 'CRM Connector Plus',

            'name_value_list'  => [],

        ];
        
        $post_data = [

            'method'        => 'login',
            'input_type'    => 'JSON',
            'response_type' => 'JSON',
            'rest_data'     => json_encode($login_parameters),

        ];
        
        $response = wp_remote_post($url, [

            'body'    => $post_data,
            'timeout' => 15,

        ]);

        if (is_wp_error($response)) {
      
            return new WP_Error('suitecrm_auth_failed', 'SuiteCRM connection failed: ' . $response->get_error_message());
       
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
if (isset($body['id'])) {

            return [
                'session_id' => $body['id']
            ];

        } 
          
        else {
        
            $message = $body['name'] ?? 'Unknown error';
          
            return new WP_Error('suitecrm_auth_failed', "Authentication failed: $message");
      
        }
        
    }

    public function get_modules($credential_id) {
        global $wpdb;

        // Fetch credentials
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT credentials FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d",
            $credential_id
        ), ARRAY_A);

        if (empty($row)) {
            return new WP_Error('suitecrm_credentials_not_found', 'Credential not found.');
        }

        $credentials = json_decode($row['credentials'], true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error('suitecrm_credentials_invalid', 'Invalid credential format.');
        }

        $domain     = rtrim($credentials['suite_url'] ?? '', '/');
        $session_id = $credentials['session_id'] ?? '';

        if (empty($domain) || empty($session_id)) {
            return new WP_Error('suitecrm_credentials_incomplete', 'Domain or session ID missing.');
        }

        // Prepare request to get available modules
        $url = $domain . '/service/v4_1/rest.php';

        $post_data = [
            'method'        => 'get_available_modules',
            'input_type'    => 'JSON',
            'response_type' => 'JSON',
            'rest_data'     => json_encode([
                'session' => $session_id,
            ]),
        ];

        $response = wp_remote_post($url, [
            'body'    => $post_data,
            'timeout' => 15,
        ]);

        if (is_wp_error($response)) {
            return new WP_Error('suitecrm_request_failed', 'SuiteCRM request failed: ' . $response->get_error_message());
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        if (empty($body['modules'])) {
            $error_message = $body['name'] ?? 'Failed to retrieve module list.';
            return new WP_Error('suitecrm_modules_fetch_failed', $error_message);
        }

        $modules = [];

        foreach ($body['modules'] as $module) {
            if (!empty($module['module_key']) && in_array($module['module_key'], ['Leads', 'Contacts', 'Accounts'])) {
                $modules[] = [
                    'api_name' => $module['module_key'],
                    'label'    => $module['module_key']
                ];
            }
        }

        return $modules;
    }

    public function get_default_fields($credential_id, $module) {

        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT credentials FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d",
            $credential_id
        ), ARRAY_A);

        if (empty($row)) {
            return new WP_Error('suitecrm_credentials_not_found', 'Credential not found.');
        }
    
        $credentials = json_decode($row['credentials'], true);
    
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error('suitecrm_credentials_invalid', 'Invalid credential format.');
        }
    
        $domain = rtrim($credentials['suite_url'] ?? '', '/');
        $session_id = $credentials['session_id'] ?? '';
    
        if (empty($domain) || empty($session_id)) {
            return new WP_Error('suitecrm_credentials_incomplete', 'Domain or session ID missing.');
        }
    
        $url = $domain . '/service/v4_1/rest.php';
    
        $post_data = [
            'method'        => 'get_module_fields',
            'input_type'    => 'JSON',
            'response_type' => 'JSON',
            'rest_data'     => json_encode([
                'session' => $session_id,
                'module_name' => $module,
            ]),
        ];
    
        $response = wp_remote_post($url, [
            'body'    => $post_data,
            'timeout' => 15,
        ]);
    
        if (is_wp_error($response)) {
            return new WP_Error('suitecrm_request_failed', 'SuiteCRM request failed: ' . $response->get_error_message());
        }
    
        $body = json_decode(wp_remote_retrieve_body($response), true);
    
        if (empty($body['module_fields'])) {
            $error_message = $body['name'] ?? 'Unknown error while fetching fields.';
            return new WP_Error('suitecrm_fetch_fields_failed', $error_message);
        }
    
        // Now, only extract name, type, and label
        $fields = [];
    
        foreach ($body['module_fields'] as $field_name => $field_details) {
            $fields[] = [
                'name'  => $field_name,
                'type'  => $field_details['type'] ?? '',
                'label' => $field_details['label'] ?? '',
            ];
        }
        
        return $fields;
    }
   
    public function sync_data($credential_id, $module, array $crm_payload) {
        
        global $wpdb;

        // Fetch the credentials from the database
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT credentials FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d",
            $credential_id
        ), ARRAY_A);

        if (empty($row)) {
            return [
                'status' => 'failed',
                'id'     => '',
                'message'=> 'Credentials not found.'
            ];
        }

        $credentials = json_decode($row['credentials'], true);
        
        // Extract necessary fields
        $domain     = rtrim($credentials['suite_url'] ?? '', '/');
        $session_id = $credentials['session_id'] ?? '';
    
        if (empty($domain) || empty($session_id)) {
            // Try to re-authenticate if session is missing
            $auth_result = $this->authenticate($credentials);
            if (is_wp_error($auth_result)) {
                return $auth_result;
            }
            $session_id = $auth_result['session_id'];
            
            // Save fresh session
            $credentials['session_id'] = $session_id;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $wpdb->update(
                "{$wpdb->prefix}smack_ccp_credentials",
                ['credentials' => wp_json_encode($credentials)],
                ['id' => $credential_id]
            );
        }
    
        // SuiteCRM API endpoint for creating records
        $url = $domain . '/service/v4_1/rest.php';
    
        // Prepare name_value_list (SuiteCRM expects array of ['name' => ..., 'value' => ...])
        $name_value_list = [];
        foreach ($crm_payload as $name => $value) {
            $name_value_list[] = [
                'name'  => $name,
                'value' => $value
            ];
        }

        $post_data = [
            'method'        => 'set_entry',
            'input_type'    => 'JSON',
            'response_type' => 'JSON',
            'rest_data'     => json_encode([
                'session'   => $session_id,
                'module_name' => $module,
                'name_value_list' => $name_value_list
            ])
        ];
    
        // Send the request
        $response = wp_remote_post($url, [
            'body'    => $post_data,
            'timeout' => 30,
        ]);
    
        if (is_wp_error($response)) {
            return [
                'status' => 'failed',
                'id'     => '',
                'message'=> 'SuiteCRM request failed: ' . $response->get_error_message()
            ];
        }
    
        $body = json_decode(wp_remote_retrieve_body($response), true);
    
        // Handle invalid session (error 11)
        if (isset($body['error']) && isset($body['error']['number']) && $body['error']['number'] == 11) {
             // Session expired, refresh and retry
             $auth_result = $this->authenticate($credentials);
             if (!is_wp_error($auth_result)) {
                $session_id = $auth_result['session_id'];
                $credentials['session_id'] = $session_id;
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                $wpdb->update("{$wpdb->prefix}smack_ccp_credentials", ['credentials' => wp_json_encode($credentials)], ['id' => $credential_id]);
                
                // Retry request
                $post_data['rest_data'] = json_encode([
                    'session'   => $session_id,
                    'module_name' => $module,
                    'name_value_list' => $name_value_list
                ]);
                $response = wp_remote_post($url, ['body' => $post_data, 'timeout' => 30]);
                if (!is_wp_error($response)) {
                    $body = json_decode(wp_remote_retrieve_body($response), true);
                }
             }
        }

        if (isset($body['error']) && !empty($body['error'])) {
            $error_msg = is_array($body['error']) ? ($body['error']['message'] ?? json_encode($body['error'])) : $body['error'];
            return [
                'status' => 'failed',
                'id'     => '',
                'message'=> 'SuiteCRM API error: ' . $error_msg,
                'response' => $body
            ];
        }
    
        if (isset($body['id'])) {
            return [
                'status'   => 'success',
                'id'       => $body['id'],
                'message'  => 'Record successfully created in SuiteCRM.',
                'response' => $body
            ];
        }
        
        return [
            'status' => 'failed',
            'id'     => '',
            'message'=> 'Unable to create record in SuiteCRM.',
            'response' => $body
        ];
    }
    
}