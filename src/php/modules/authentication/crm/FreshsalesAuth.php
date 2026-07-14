<?php

namespace SmackCoders\CCP;

if (!defined('ABSPATH')) {
    exit;
}

use WP_Error;
class FreshsalesAuth implements SmackAuthInterface {

    private static $instance = null;

    private function __construct() {}

    public static function get_instance() {

        if (self::$instance === null) {

            self::$instance = new self();
            
        }

        return self::$instance;

    }
    
    public function authenticate(array $credentials) {

        $domain_raw = $credentials['freshsales_domain_url'];
        if (strpos($domain_raw, 'http') === false) $domain_raw = 'https://' . $domain_raw;
        $domain_parsed = wp_parse_url($domain_raw);
        $domain = (isset($domain_parsed['scheme']) ? $domain_parsed['scheme'] : 'https') . '://' . ($domain_parsed['host'] ?? $domain_raw);
        $domain = rtrim($domain, '/');
        
        $username = $credentials['freshsales_username'];
        $password = $credentials['freshsales_password'];
    
        if (empty($domain) || empty($username) || empty($password)) {
            return new WP_Error('missing_freshsales_credentials', 'Domain, username, or password is missing.');
        }
    
        $is_suite = (strpos($domain, 'myfreshworks.com') !== false);
        
        // Suite domains (myfreshworks.com) MUST use API keys. Skip slow sign_in POST.
        if ($is_suite || strlen($password) > 20) {
            return [
                'auth_token' => $password,
            ];
        }

        $endpoint = rtrim($domain, '/') . '/crm/sales/api/sign_in';
    
        $response = wp_remote_post($endpoint, [
            'headers' => [
                'Authorization' => 'Basic ' . base64_encode("$username:$password"),
                'Content-Type'  => 'application/json',
            ],
            'timeout' => 10,
        ]);

        if (is_wp_error($response)) {
            return new WP_Error('freshsales_http_error', 'Request failed: ' . $response->get_error_message());
        }
    
        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
$data = json_decode($body, true);
// Rate limit check (generic)
        if ($code === 403 && strpos($body, 'temporarily restricted') !== false) {
            return new WP_Error('rate_limit_hit', 'API rate limit reached. Try again later.');
        }

        // Successful authentication
        if ($code === 200 && isset($data['auth_token'])) {
            return [
                'auth_token' => $data['auth_token'],
            ];
        }

        // If sign-in fails, try using the password directly as an API Token (common for API Key usage)
        if (strlen($password) > 15 && $code !== 200) {
            // error_log("Freshsales: Sign-in failed (Code $code), trying password directly as API Token.", 3, WP_CONTENT_DIR . '/antony.log');
            return [
                'auth_token' => $password,
            ];
        }

        // Handle structured error messages from Freshsales
        $error_message = 'Authentication failed. Please check your credentials.';

        if (isset($data['errors']['message'][0])) {
            $error_message = $data['errors']['message'][0];
        } elseif (isset($data['message'])) {
            $error_message = $data['message'];
        }

        return new WP_Error('freshsales_auth_failed', $error_message . " (Status Code: $code)");
   
    }
    
    //////////////////////////////////////////////////////////////////////////

    /**
     * Retrieve available modules for the given Freshsales credential.
     *
     * @param int|string $credential_id
     * @return \WP_Error|array
     */
    public function get_modules($credential_id) {
        
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT credentials FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d",
            $credential_id
        ), ARRAY_A);

        if (empty($row)) {
            return new \WP_Error('freshsales_credentials_not_found', 'Credential not found.');
        }
        
        $credentials = json_decode($row['credentials'], true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return new \WP_Error('freshsales_credentials_invalid', 'Invalid credential format.');
        }

        $domain_raw = $credentials['freshsales_domain_url'] ?? '';
        if (strpos($domain_raw, 'http') === false) $domain_raw = 'https://' . $domain_raw;
        $domain_parsed = wp_parse_url($domain_raw);
        $domain = (isset($domain_parsed['scheme']) ? $domain_parsed['scheme'] : 'https') . '://' . ($domain_parsed['host'] ?? $domain_raw);
        $credentials['freshsales_domain_url'] = rtrim($domain, '/');

        if (empty($domain) || strlen($domain) < 10) {
            return new \WP_Error('freshsales_credentials_incomplete', 'Domain URL is invalid.');
        }

        // Authenticate if needed
        $auth_result = $this->authenticate($credentials);

        if (is_wp_error($auth_result)) {
            return $auth_result;
        }

        $auth_token = $auth_result['auth_token'];

        // Freshsales doesn't have a generic modules endpoint. Return standard modules.
        $modules = [
            ['api_name' => 'leads', 'label' => 'Leads'],
            ['api_name' => 'contacts', 'label' => 'Contacts'],
            ['api_name' => 'sales_accounts', 'label' => 'Accounts'],
        ];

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
            return new WP_Error('freshsales_credentials_not_found', 'Credential not found.');
        }
    
        $credentials = json_decode($row['credentials'], true);
    
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error('freshsales_credentials_invalid', 'Invalid credential format.');
        }

        $domain_raw = $credentials['freshsales_domain_url'] ?? '';
        $domain_parsed = wp_parse_url($domain_raw);
        $domain = (isset($domain_parsed['scheme']) ? $domain_parsed['scheme'] . '://' : 'https://') . ($domain_parsed['host'] ?? $domain_raw);
        $credentials['freshsales_domain_url'] = $domain;

        if (empty($domain)) {
            return new WP_Error('freshsales_credentials_incomplete', 'Domain URL is missing.');
        }
    
        // Authenticate and get Authtoken
        $auth_result = $this->authenticate($credentials);

        if (is_wp_error($auth_result)) {
            return $auth_result;
        }
            
        $auth_token = $auth_result['auth_token'];

        // Try multiple likely Freshsales API paths
        $paths = [
            "/crm/sales/api/settings/{module_lower}/fields",
            "/api/settings/{module_lower}/fields",
        ];

        $headers_to_try = [
            ['Authorization' => 'Basic ' . base64_encode($auth_token . ':X')],
            ['Authorization' => 'Token token=' . $auth_token],
        ];

        $fields = [];
        $last_error_msg = 'Unable to fetch fields';

        $module_lower = strtolower($module);
        
        // Fallback fields based on module
        $fallback_fields = [];
        if ($module_lower === 'leads' || $module_lower === 'contacts') {
            $fallback_fields = [
                ['name' => 'first_name', 'type' => 'text', 'label' => 'First Name', 'required' => false],
                ['name' => 'last_name', 'type' => 'text', 'label' => 'Last Name', 'required' => true],
                ['name' => 'email', 'type' => 'email', 'label' => 'Email', 'required' => true],
                ['name' => 'mobile_number', 'type' => 'text', 'label' => 'Mobile Number', 'required' => false],
                ['name' => 'job_title', 'type' => 'text', 'label' => 'Job Title', 'required' => false],
            ];
        } elseif ($module_lower === 'sales_accounts' || $module_lower === 'accounts') {
            $fallback_fields = [
                ['name' => 'name', 'type' => 'text', 'label' => 'Account Name', 'required' => true],
                ['name' => 'website', 'type' => 'url', 'label' => 'Website', 'required' => false],
                ['name' => 'phone', 'type' => 'text', 'label' => 'Phone', 'required' => false],
            ];
        }

        foreach ($paths as $path_raw) {
            $path = str_replace(['{module}', '{module_lower}'], [$module, $module_lower], $path_raw);
            foreach ($headers_to_try as $headers) {
                $endpoint = rtrim($domain, '/') . $path;
                $headers['Content-Type'] = 'application/json';
                $headers['Accept'] = 'application/json';

                $response = wp_remote_get($endpoint, [
                    'headers' => $headers,
                    'timeout' => 5,
                ]);

                if (is_wp_error($response)) continue;

                $code = wp_remote_retrieve_response_code($response);
                $body = wp_remote_retrieve_body($response);
                
                if ($code === 200) {
                    $errors_found = false;
                    $data = json_decode($body, true);
                    if (isset($data['fields'])) {
                        return array_map(function ($field) {
                            return [
                                'name'  => $field['name'] ?? '',
                                'type'  => $field['type'] ?? '',
                                'label' => $field['label'] ?? '',
                                'required' => $field['required'] ?? '',
                            ];
                        }, $data['fields']);
                    }
                } else {
                    // echo "[Freshsales Debug] GET Fields failed. URL: $endpoint, Code: $code, Body: " . substr($body, 0, 200) . "\n";
                }
            }
        }

        // Final fallback to ensure the UI is never empty
        return $fallback_fields;
    }

    public function sync_data($credential_id, $module, array $crm_payload) {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT credentials FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d",
            $credential_id
        ), ARRAY_A);

        if (empty($row)) {
            return ['status' => 'failed', 'id' => '', 'message' => 'Credentials not found.'];
        }

        $credentials = json_decode($row['credentials'], true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return ['status' => 'failed', 'id' => '', 'message' => 'Invalid credential format.'];
        }

        // Sanitize domain to base URL only
        $domain_raw = $credentials['freshsales_domain_url'] ?? '';
        if (strpos($domain_raw, 'http') === false) $domain_raw = 'https://' . $domain_raw;
        $domain_parsed = wp_parse_url($domain_raw);
        $domain = (isset($domain_parsed['scheme']) ? $domain_parsed['scheme'] : 'https') . '://' . ($domain_parsed['host'] ?? $domain_raw);
        $domain = rtrim($domain, '/');

        if (empty($domain) || strlen($domain) < 10) {
            return ['status' => 'failed', 'id' => '', 'message' => 'Domain URL is missing or invalid.'];
        }

        // Authenticate to get the correct auth_token (handles both API Key and Username/Password)
        $auth_result = $this->authenticate($credentials);
        if (is_wp_error($auth_result)) {
            return ['status' => 'failed', 'id' => '', 'message' => 'Auth failed: ' . $auth_result->get_error_message()];
        }
        $auth_token = $auth_result['auth_token'];

        $module_lower = strtolower($module);
        $is_suite = (strpos($domain, 'myfreshworks.com') !== false);
        $email_value = $crm_payload['email'] ?? $crm_payload['emails'] ?? $crm_payload['Email'] ?? '';

        $all_errors = [];

        // ====================================================================
        // FRESHWORKS CRM (SUITE) PATH - Uses native Upsert endpoint
        // This creates OR updates the record and always returns the real ID.
        // ====================================================================
        if ($is_suite) {
            // Modules to try (fallback leads->contacts for Suite accounts that don't use Leads)
            $modules_to_try = [($module_lower === 'leads' ? 'leads' : 'contacts')];
            if ($module_lower === 'leads') {
                $modules_to_try[] = 'contacts'; 
            }

            foreach ($modules_to_try as $current_module) {
                $singular = rtrim($current_module, 's');

                // Build the payload in Suite format (emails as array of objects)
                $api_payload = $crm_payload;
                if (!empty($email_value) && is_string($email_value)) {
                    $api_payload['emails'] = [
                        ['id' => null, 'value' => $email_value, 'label' => 'work', 'is_primary' => true]
                    ];
                    unset($api_payload['email'], $api_payload['Email']);
                }
                if (empty($api_payload['last_name'])) {
                    $api_payload['last_name'] = $api_payload['first_name'] ?? 'WP_User';
                }

                // Use the native UPSERT endpoint (create-or-update based on email)
                $upsert_body = wp_json_encode([
                    $singular          => $api_payload,
                    'unique_identifier' => ['emails' => $email_value]
                ]);
                $upsert_url  = "$domain/crm/sales/api/{$current_module}/upsert";

                $response = wp_remote_post($upsert_url, [
                    'headers' => [
                        'Authorization' => 'Token token=' . $auth_token,
                        'Content-Type'  => 'application/json',
                        'Accept'        => 'application/json',
                    ],
                    'body'    => $upsert_body,
                    'timeout' => 15,
                ]);

                if (is_wp_error($response)) {
                    $all_errors[] = "$upsert_url: " . $response->get_error_message();
                    // error_log("[Freshsales Debug] Upsert WP_Error: " . $response->get_error_message());
                    continue;
                }

                $code     = wp_remote_retrieve_response_code($response);
                $body_raw = wp_remote_retrieve_body($response);
                $data     = json_decode($body_raw, true);

                // error_log("[Freshsales Debug] Upsert Response. URL: $upsert_url, Code: $code, Body: " . substr($body_raw, 0, 200));

                // 200 = Updated, 201 = Created
                if ($code === 200 || $code === 201) {
                    $record_id    = $data[$singular]['id'] ?? ($data['id'] ?? '');
                    $action_label = ($code === 201) ? 'created' : 'synced (upsert)';
                    return [
                        'status'   => 'success',
                        'id'       => $record_id,
                        'message'  => "$current_module $action_label successfully in Freshsales",
                        'response' => $data,
                    ];
                }

                $error_msg = $data['errors']['message'][0] ?? ($data['message'] ?? 'Unknown error');

                // 403 on Leads means Leads module is disabled - silently try Contacts instead
                if ($code === 403 && $current_module === 'leads') {
                    continue;
                }

                $all_errors[] = "$current_module upsert: $error_msg ($code)";
            }

            return [
                'status'   => 'failed',
                'id'       => '',
                'message'  => 'Sync failed: ' . implode(' | ', array_unique($all_errors)),
                'response' => $all_errors,
            ];
        }

        // ====================================================================
        // CLASSIC FRESHSALES PATH (non-Suite .freshsales.io accounts)
        // Uses search-before-sync (lookup then create/update).
        // ====================================================================
        $modules_to_try = [$module_lower];

        foreach ($modules_to_try as $current_module) {
            $singular = rtrim($current_module, 's');

            // Search for existing record by email
            $existing_id = null;
            if (!empty($email_value)) {
                $search_url = "$domain/api/$current_module/filter?q=" . urlencode("email:$email_value");
                $search_res = wp_remote_get($search_url, [
                    'headers' => ['Authorization' => 'Token token=' . $auth_token, 'Content-Type' => 'application/json'],
                    'timeout' => 10,
                ]);
                if (!is_wp_error($search_res) && wp_remote_retrieve_response_code($search_res) === 200) {
                    $search_data = json_decode(wp_remote_retrieve_body($search_res), true);
                    $existing_id = $search_data[$current_module][0]['id'] ?? null;
                }
            }

            $method = $existing_id ? 'PUT' : 'POST';
            $path   = $existing_id ? "/api/{$current_module}/{$existing_id}" : "/api/{$current_module}";
            $body   = wp_json_encode([$singular => $crm_payload]);

            $response = wp_remote_request($domain . $path, [
                'method'  => $method,
                'headers' => ['Authorization' => 'Token token=' . $auth_token, 'Content-Type' => 'application/json', 'Accept' => 'application/json'],
                'body'    => $body,
                'timeout' => 15,
            ]);

            if (is_wp_error($response)) {
                $all_errors[] = "$path: " . $response->get_error_message();
                continue;
            }

            $code     = wp_remote_retrieve_response_code($response);
            $body_raw = wp_remote_retrieve_body($response);
            $data     = json_decode($body_raw, true);

            if ($code >= 200 && $code < 300) {
                $action_label = $existing_id ? 'updated' : 'created';
                return [
                    'status'   => 'success',
                    'id'       => $data[$singular]['id'] ?? ($data['id'] ?? $existing_id),
                    'message'  => "$current_module $action_label successfully in Freshsales",
                    'response' => $data,
                ];
            }

            $error_msg = $data['errors']['message'][0] ?? ($data['message'] ?? 'Error');
            $all_errors[] = "$path: $error_msg ($code)";
        }

        return [
            'status'   => 'failed',
            'id'       => '',
            'message'  => 'Sync failed: ' . implode(' | ', array_unique($all_errors)),
            'response' => $all_errors,
        ];
    }

}
