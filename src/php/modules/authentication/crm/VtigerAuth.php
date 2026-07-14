<?php

namespace SmackCoders\CCP;

if (!defined('ABSPATH')) {
    exit;
}

use WP_Error;
class VtigerAuth implements SmackAuthInterface {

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

    $domain = rtrim($credentials['vtiger_domain_url'], '/');

    // Clean username by removing whitespaces (spaces, tabs, newlines)
    $username = trim(preg_replace('/\s+/', '', $credentials['vtiger_username']));
    $accesskey = $credentials['vtiger_accesskey'];

    if (empty($domain) || empty($username) || empty($accesskey)) {
        return new WP_Error('missing_vtiger_credentials', 'Domain, username, or access key is missing.');
    }
$challengeUrl = "{$domain}/webservice.php?operation=getchallenge&username=" . urlencode($username);
$response = wp_remote_get($challengeUrl);
if (is_wp_error($response)) {
        return new WP_Error('vtiger_connection_error', 'Unable to connect to Vtiger.');
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);
if (!$body || !isset($body['success']) || $body['success'] !== true) {
        $error_message = $body['error']['message'] ?? 'Failed to retrieve challenge token from Vtiger.';
        return new WP_Error('vtiger_auth_error', $error_message);
    }

    $token = $body['result']['token'];
$generatedKey = md5($token . $accesskey);
$loginUrl = "{$domain}/webservice.php";
$loginResponse = wp_remote_post($loginUrl, [
        'body' => [
            'operation' => 'login',
            'username' => $username,
            'accessKey' => $generatedKey,
        ]
    ]);

    if (is_wp_error($loginResponse)) {
        return new WP_Error('vtiger_login_error', 'Login request failed.');
    }

    $loginBody = json_decode(wp_remote_retrieve_body($loginResponse), true);
if (!$loginBody || $loginBody['success'] !== true) {
        $error_message = $loginBody['error']['message'] ?? 'Login to Vtiger failed. Please check your credentials.';
        return new WP_Error('vtiger_login_failed', $error_message);
    }

    $sessionName = $loginBody['result']['sessionName'];
    $userId = $loginBody['result']['userId'];

    return [
        'session_name' => $sessionName,
        'user_id' => $userId
    ];
}


    public function get_modules($credential_id) {

        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT credentials FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d",
            $credential_id
        ), ARRAY_A);

        if (empty($row)) {
            return new WP_Error('vtiger_credentials_not_found', 'Credential not found.');
        }

        $credentials = json_decode($row['credentials'], true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error('vtiger_credentials_invalid', 'Invalid credential format.');
        }

        $auth_result = $this->authenticate($credentials);

        if (is_wp_error($auth_result)) {
            return $auth_result;
        }

        $domain      = rtrim($credentials['vtiger_domain_url'], '/');
        $sessionName = $auth_result['session_name'];

        $endpoint = "{$domain}/webservice.php?operation=listtypes&sessionName={$sessionName}";
        $response = wp_remote_get($endpoint, ['timeout' => 15]);

        if (is_wp_error($response)) {
            return new WP_Error('vtiger_listtypes_failed', 'Vtiger request failed: ' . $response->get_error_message());
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if ($code !== 200 || empty($data['success']) || empty($data['result']['types'])) {
            $error_message = $data['error']['message'] ?? 'Failed to retrieve modules.';
            return new WP_Error('vtiger_fetch_modules_failed', $error_message);
        }

        $types = $data['result']['types'];
        $info  = $data['result']['information'] ?? [];

        $modules = [];

        foreach ($types as $module_name) {
            $label = $info[$module_name]['label'] ?? $module_name;
            $modules[] = [
                'api_name' => $module_name,
                'label'    => $label,
            ];
        }

        if (empty($modules)) {
            return new \WP_Error('no_modules', 'No valid modules found.');
        }

        $filtered_modules = array_filter($modules, function($module) {
            
            return in_array($module['api_name'], ['Leads', 'Contacts']);
        });

        // Reset array keys
        $filtered_modules = array_values($filtered_modules);

        return $filtered_modules;
    }
        
    public function get_default_fields($credential_id, $module) {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT credentials FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d",
            $credential_id
        ), ARRAY_A);

        if (empty($row)) {
            return new WP_Error('vtiger_credentials_not_found', 'Credential not found.');
        }
    
        $credentials = json_decode($row['credentials'], true);
    
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error('vtiger_credentials_invalid', 'Invalid credential format.');
        }
    
        // Authenticate and get sessionName
        $auth_result = $this->authenticate($credentials);
    
        if (is_wp_error($auth_result)) {
            return $auth_result;
        }
    
        $domain = rtrim($credentials['vtiger_domain_url'], '/');
        
        $sessionName = $auth_result['session_name'];
    
        // Use sessionName in URL
        $endpoint = "{$domain}/webservice.php?operation=describe&sessionName={$sessionName}&elementType=" . urlencode($module);
    
        $response = wp_remote_get($endpoint, [
            'timeout' => 15,
        ]);
    
        if (is_wp_error($response)) {
            return new WP_Error('vtiger_request_failed', 'Vtiger request failed: ' . $response->get_error_message());
        }
    
        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
    
        if ($code !== 200 || empty($data['success']) || empty($data['result'])) {
            $error_message = $data['error']['message'] ?? 'Unknown error while fetching fields.';
            return new WP_Error('vtiger_fetch_fields_failed', $error_message);
        }
        
        $fields = [];

        if (!empty($data['result']['fields'])) {
            foreach ($data['result']['fields'] as $field) {
                $fields[] = [
                    'name'     => $field['name'] ?? '',
                    'type'     => $field['type']['name'] ?? '',
                    'label'    => $field['label'] ?? '',
                    'mandatory'=> !empty($field['mandatory']) ? true : false,
                ];
            }
        }

        return $fields;
    }    

  public function sync_data($credential_id, $module, array $crm_payload) {
    global $wpdb;
    // Step 1: Fetch stored credentials
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
    $row = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT credentials FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d",
            $credential_id
        ),
        ARRAY_A
    );

    // Check if credentials exist
    if (empty($row)) {
        return new WP_Error('vtiger_credentials_not_found', 'Credential not found.');
    }

    // Decode credentials and check for errors
    $credentials = json_decode($row['credentials'], true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return new WP_Error('vtiger_credentials_invalid', 'Invalid credential format.');
    }

    // Get domain, username, and accesskey
    $domain    = rtrim($credentials['vtiger_domain_url'] ?? '', '/');
    $username  = $credentials['vtiger_username'] ?? '';
    $accesskey = $credentials['vtiger_accesskey'] ?? '';

    // Check if any credential is missing
    if (empty($domain) || empty($username) || empty($accesskey)) {
        return new WP_Error('vtiger_credentials_incomplete', 'Missing credentials.');
    }

    // Step 2: Authenticate to get a valid session
    $auth_result = $this->authenticate($credentials);
    if (is_wp_error($auth_result)) {
        return $auth_result;
    }

    $session_name = $auth_result['session_name'];

    // Step 2.5: Ensure mandatory assigned_user_id is present
    if (empty($crm_payload['assigned_user_id'])) {
        $crm_payload['assigned_user_id'] = $auth_result['user_id'];
    }

    // Prepare URL for API requests
    $url = "{$domain}/webservice.php";

    // Step 3: Sanitize payload based on field types to avoid fatal Vtiger errors
    $describe_endpoint = "{$domain}/webservice.php?operation=describe&sessionName={$session_name}&elementType=" . urlencode($module);
    $describe_response = wp_remote_get($describe_endpoint, ['timeout' => 15]);

    if (!is_wp_error($describe_response) && wp_remote_retrieve_response_code($describe_response) === 200) {
        $describe_body = json_decode(wp_remote_retrieve_body($describe_response), true);
        if (!empty($describe_body['success']) && !empty($describe_body['result']['fields'])) {
            foreach ($describe_body['result']['fields'] as $field) {
                $f_name = $field['name'];
                $f_type = $field['type']['name'] ?? '';

                if (isset($crm_payload[$f_name]) && $crm_payload[$f_name] !== '') {
                    if (in_array($f_type, ['date', 'datetime', 'time'])) {
                        $timestamp = strtotime($crm_payload[$f_name]);
                        if ($timestamp === false) {
                            // Invalid date string (e.g. an email address), unset to prevent Vtiger API crash
                            unset($crm_payload[$f_name]);
                        } else {
                            // Format correctly for Vtiger
                            if ($f_type === 'date') {
                                $crm_payload[$f_name] = gmdate('Y-m-d', $timestamp);
                            } elseif ($f_type === 'datetime') {
                                $crm_payload[$f_name] = gmdate('Y-m-d H:i:s', $timestamp);
                            }
                        }
                    }
                }
            }
        }
    }

    // Step 4: Check for existing record to avoid Duplicate Alert
    $existing_id = '';
    $check_email = $crm_payload['email'] ?? ($crm_payload['user_email'] ?? ($crm_payload['wp_user_email'] ?? ''));
    if (!empty($check_email) && is_email($check_email)) {
        $query = "SELECT id FROM $module WHERE email = '$check_email' LIMIT 1;";
        $query_url = "{$domain}/webservice.php?operation=query&sessionName={$session_name}&query=" . urlencode($query);
        $query_response = wp_remote_get($query_url, ['timeout' => 15]);

        if (!is_wp_error($query_response) && wp_remote_retrieve_response_code($query_response) === 200) {
            $query_body = json_decode(wp_remote_retrieve_body($query_response), true);
            if (!empty($query_body['success']) && !empty($query_body['result']) && isset($query_body['result'][0]['id'])) {
                $existing_id = $query_body['result'][0]['id'];
            }
        }
    }

    // Step 5: Handle different operations (Create or Update)
    if ($module) {
        $operation = $crm_payload['operation'] ?? ($existing_id ? 'update' : 'create'); 
        unset($crm_payload['operation']); // Remove operation key from payload

        if ($operation === 'update' && $existing_id) {
            $crm_payload['id'] = $existing_id;
        }

        if ($operation === 'create') {
            $response = $this->create_ticket($session_name, $crm_payload, $url, $module);
        } elseif ($operation === 'update') {
            $response = $this->update_ticket($session_name, $crm_payload, $url, $module);
        } else {
            return new WP_Error('vtiger_invalid_operation', 'Invalid operation provided.');
        }
    } else {
        return new WP_Error('vtiger_invalid_module', 'Invalid module.');
    }

    // Step 4: Return the response (Success or Error)
    if (is_wp_error($response)) {
        return [
            'status'   => 'failed',
            'id'       => '',
            'message'  => $response->get_error_message(),
            'response' => $response,
        ];
    }

    $return_id = $response['id'] ?? ''; // Return the record ID if available

    return [
        'status'   => 'success',
        'id'       => $return_id,
        'message'  => "$module successfully synced to the Vtiger CRM",
        'response' => $response,
    ];
}

    
 // Helper function to create a new record
private function create_ticket($session_name, $crm_payload, $url, $module) {
    // error_log(print_r(["Vtiger Create payload" => ["session_name" => $session_name, "crm_payload" => $crm_payload]], true), 3, SMACK_CCP_PLUGIN_PATH . 'debug.log');
    
    $create_response = wp_remote_post($url, [
        'body'    => [
            'operation'   => 'create',
            'sessionName' => $session_name,
            'elementType' => $module,
            'element'     => json_encode($crm_payload),
        ],
        'timeout' => 20,
    ]);
    
    // Log the raw response for debugging
if (is_wp_error($create_response)) {
return new WP_Error('vtiger_create_failed', 'Failed to create record in Vtiger: ' . $create_response->get_error_message());
    }
    
    $response_code = wp_remote_retrieve_response_code($create_response);
    if ($response_code !== 200) {
return new WP_Error('vtiger_http_error', 'Unexpected HTTP response code: ' . $response_code);
    }
    
    $create_body = json_decode(wp_remote_retrieve_body($create_response), true);
    
    // Log the response body for debugging
if (!$create_body || !isset($create_body['success']) || $create_body['success'] !== true) {
        $error_message = $create_body['error']['message'] ?? 'Unknown error occurred while creating record.';
return new WP_Error('vtiger_create_error', $error_message);
    }
    
    return $create_body['result'] ?? [];
}

// Helper function to update an existing record
private function update_ticket($session_name, $crm_payload, $url, $module) {
    // error_log(print_r(["Vtiger Update payload" => ["session_name" => $session_name, "crm_payload" => $crm_payload]], true), 3, SMACK_CCP_PLUGIN_PATH . 'debug.log');
    
    $update_response = wp_remote_post($url, [
        'body'    => [
            'operation'   => 'update',
            'sessionName' => $session_name,
            'elementType' => $module,
            'element'     => json_encode($crm_payload),
        ],
        'timeout' => 20,
    ]);
    
    // Log the raw response for debugging
if (is_wp_error($update_response)) {
return new WP_Error('vtiger_update_failed', 'Failed to update record in Vtiger: ' . $update_response->get_error_message());
    }
    
    $response_code = wp_remote_retrieve_response_code($update_response);
    if ($response_code !== 200) {
return new WP_Error('vtiger_http_error', 'Unexpected HTTP response code: ' . $response_code);
    }
    
    $update_body = json_decode(wp_remote_retrieve_body($update_response), true);
    
    // Log the response body for debugging
if (!$update_body || !isset($update_body['success']) || $update_body['success'] !== true) {
        $error_message = $update_body['error']['message'] ?? 'Unknown error occurred while updating record.';
return new WP_Error('vtiger_update_error', $error_message);
    }
    
    return $update_body['result'] ?? [];
}
   

}