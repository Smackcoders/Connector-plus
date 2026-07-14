<?php

namespace SmackCoders\CCP;

if (!defined('ABSPATH')) {
    exit;
}

use WP_Error;

class ZohoPlusAuth implements SmackAuthInterface {
    private static $instance = null;
    private $credential_id;
    private $access_token;
    private $refresh_token;
    private $expires_in;
    private $client_id;
    private $client_secret;
    private $redirect_uri;
    private $region;

    private function __construct() {}

    public static function get_instance() {

        if (self::$instance === null) {

            self::$instance = new self();

        }

        return self::$instance;

    }

    /**
     * Authenticate Zoho credentials using OAuth2
     *
     * @param array $credentials
     * @return bool|WP_Error
     */
    public function authenticate(array $credentials) {
       
        global $wpdb;
$client_id = $credentials['zoho_client_id'] ?? $this->client_id;
      
        $client_secret = $credentials['zoho_client_secret'] ?? $this->client_secret;
       
        $code = $credentials['code'] ?? '';
        
        $redirect_uri = $credentials['zoho_redirect_uri'] ?? $this->redirect_uri;
        
        $region = $credentials['zoho_region'] ?? 'com';
        
        if (!$client_id || !$client_secret || !$code || !$redirect_uri || !$region) {
           
            return new WP_Error('missing_credentials', 'Missing one or more required fields.');
       
        }
        
        $api_url = 'https://accounts.zoho.' . $region . '/oauth/v2/token';
        
        $response = wp_remote_post($api_url, [
         
            'body' => [
                'code'          => $code,
                'client_id'     => $client_id,
                'client_secret' => $client_secret,
                'redirect_uri'  => $redirect_uri,
                'grant_type'    => 'authorization_code',
            ],
            
            'timeout' => 60,

        ]);
        
        if (is_wp_error($response)) {
         
            return new WP_Error('zoho_auth_error', 'Failed to connect to Zoho API: ' . $response->get_error_message());
      
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        if (!isset($body['access_token'])) {
        
            return new WP_Error('invalid_response', 'Zoho API did not return access token: ' . ($body['error'] ?? 'Unknown error'));
       
        }
        
        $this->access_token = $body['access_token'];
        
        $this->refresh_token = $body['refresh_token'] ?? '';
        
        $this->expires_in = $body['expires_in'];

        return [
            'access_token'  => $this->access_token,
            'refresh_token' => $this->refresh_token,
            'expires_in'    => $this->expires_in,
        ];
        
    }

    /**
     * Retrieve available modules for the given credential.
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
            return new \WP_Error('no_credentials', 'Credentials not found.');
        }

        $credentials = json_decode($row['credentials'], true);
        $region = $credentials['zoho_region'] ?? 'com';

        $url = "https://www.zohoapis.$region/crm/v2/settings/modules";
$args = [
            'headers' => [
                'Authorization' => 'Zoho-oauthtoken ' . $credentials['access_token'],
            ],
            'timeout' => 60,
        ];

        $response = wp_remote_get($url, $args);
        if (is_wp_error($response)) {
            return new \WP_Error('api_connection_error', 'Failed to connect to Zoho API: ' . $response->get_error_message());
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        // Handle expired token
        if (isset($body['code']) && $body['code'] === 'INVALID_TOKEN') {
            if ($this->refresh_access_token($credential_id)) {
                // Fetch fresh credentials from DB after refresh
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                $row = $wpdb->get_row($wpdb->prepare("SELECT credentials FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d", $credential_id), ARRAY_A);
                $credentials = json_decode($row['credentials'], true);

                $args['headers']['Authorization'] = 'Zoho-oauthtoken ' . $credentials['access_token'];
                $response = wp_remote_get($url, $args);

                if (is_wp_error($response)) {
                    return new \WP_Error('api_connection_error', 'Failed to connect after token refresh.');
                }
                $body = json_decode(wp_remote_retrieve_body($response), true);
            } else {
                return new \WP_Error('token_refresh_failed', 'Failed to refresh access token.');
            }
        }
        if (!isset($body['modules']) || !is_array($body['modules'])) {
            $error_message = $body['message'] ?? 'No modules found or unexpected response format.';
            return new \WP_Error('zoho_api_error', $error_message);
        }

        $modules = [];

        foreach ($body['modules'] as $module) {
            if (
                !empty($module['api_name']) &&
                !empty($module['module_name']) &&
                isset($module['generated_type']) &&
                $module['generated_type'] === 'default'
            ) {
                $modules[] = [
                    'api_name' => $module['api_name'],
                    'label'    => $module['module_name'],
                ];
            }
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

    /**
     * Check if the token has expired and refresh it
     *
     * @return bool
     */
    public function refresh_token_if_needed($credential_id) {
        
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT id, credentials FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d",
            $credential_id
        ), ARRAY_A);
        if (empty($row)) {

            return false;

        }

        $credentials = json_decode($row['credentials'], true);
        if (json_last_error() !== JSON_ERROR_NONE) {

            return false;

        }
        
        $token_expiry = $credentials['expires_in'] ?? 0;
// error_log(print_r(['Token Expiry Type' => gettype($token_expiry)], true), 3, WP_CONTENT_DIR . '/antony.log');
if (!is_numeric($token_expiry) || $token_expiry <= 0) {
return false;

        }
        
        // Refresh token if it's going to expire in the next 5 minutes or if forced
        if (time() >= ($token_expiry - 300)) {
return $this->refresh_access_token($credential_id);

        }
        
        return true;

    }
    
    /**
     * Refresh the Zoho access token using the refresh token
     *
     * @return bool
     */
    private function refresh_access_token($credential_id) {

        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT id, credentials, provider_id FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d",
            $credential_id
        ), ARRAY_A);
        if (empty($row)) {
            return false;
        }

        $provider_id = $row['provider_id'] ?? '';

        if (empty($provider_id)) {

            return false;

        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $provider_exists = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}smack_ccp_provider_list WHERE id = %d",
            $provider_id
        ));
        
        if ($provider_exists == 0) {

            return false;

        }
        
        $credentials = json_decode($row['credentials'], true);
    
        if (json_last_error() !== JSON_ERROR_NONE) {

            return false;

        }

        $client_id = $credentials['zoho_client_id'] ?? '';
        $client_secret = $credentials['zoho_client_secret'] ?? '';
        $refresh_token = $credentials['refresh_token'] ?? '';
        $region = $credentials['zoho_region'] ?? '';
if (!$refresh_token) {

            return false;

        }
        
        $region = $region ?? 'com'; 
$api_url = 'https://accounts.zoho.' . $region . '/oauth/v2/token';
$response = wp_remote_post($api_url, [
           
            'body' => [
                'client_id' => $client_id,
                'client_secret' => $client_secret,
                'refresh_token' => $refresh_token,
                'grant_type' => 'refresh_token',
            ],

            'timeout' => 60,
            'sslverify' => false,

        ]);
        
        if (is_wp_error($response)) {
         
            return false;

        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
if (!isset($body['access_token'])) {
           
            return false;

        }
        
        $credentials['access_token'] = $body['access_token'];
        $credentials['expires_in'] = time() + $body['expires_in'];
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $wpdb->update(
            "{$wpdb->prefix}smack_ccp_credentials",
            ['credentials' => wp_json_encode($credentials)],
            ['id' => $row['id']]
        );

        return true;

    }

    /**
     * Get the current access token
     *
     * @return string
     */
    public function get_access_token($credential_id) {

        global $wpdb;

        if ($this->refresh_token_if_needed($credential_id)) {

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT credentials FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d",
            $credential_id
        ), ARRAY_A);

        $credentials = json_decode($row['credentials'], true);

        return $credentials['access_token'] ?? '';

        }
        
        return '';  

    }

    ////////////////////////////////////////////////////////////////////////////////

    public function get_default_fields($credential_id, $module) {
     
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT credentials FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d",
            $credential_id
        ), ARRAY_A);

        if (empty($row)) {
            return new \WP_Error('no_credentials', 'Credentials not found.');
        }

        $credentials = json_decode($row['credentials'], true);

        $region = $credentials['zoho_region'] ?? 'com';

        // Map module names to Zoho CRM standard API names
        $zoho_module = $module;
        if ($module === 'Opportunities') {
            $zoho_module = 'Potentials';
        }

        $url = "https://www.zohoapis.$region/crm/v2/settings/fields?module=$zoho_module";

        $args = array(
            'headers' => array(
                'Authorization' => 'Zoho-oauthtoken ' . $credentials['access_token'],
            ),
            'timeout'   => 60,
            'sslverify' => false,
        );

        $response = wp_remote_get($url, $args);

        if (is_wp_error($response)) {
            return new \WP_Error('api_connection_error', 'Failed to connect to Zoho API: ' . $response->get_error_message());
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (isset($body['code']) && $body['code'] === 'INVALID_TOKEN') {
            if ($this->refresh_access_token($credential_id)) {
                // Fetch fresh credentials from DB after refresh
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                $row = $wpdb->get_row($wpdb->prepare("SELECT credentials FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d", $credential_id), ARRAY_A);
                $credentials = json_decode($row['credentials'], true);

                $args['headers']['Authorization'] = 'Zoho-oauthtoken ' . $credentials['access_token'];
                $response = wp_remote_get($url, $args);

                if (is_wp_error($response)) {
                    return new \WP_Error('api_connection_error', 'Failed to connect to Zoho API after token refresh.');
                }
                $body = json_decode(wp_remote_retrieve_body($response), true);
            } else {
                return new \WP_Error('token_refresh_failed', 'Access token refresh failed.');
            }

        }
   
        
        if (isset($body['status']) && strtolower($body['status']) === 'error') {
            $error_message = $body['message'] ?? 'Unknown Zoho API error.';
            return new \WP_Error('zoho_api_error', $error_message);
        }

        if (!isset($body['fields']) || !is_array($body['fields']) || empty($body['fields'])) {
            return new \WP_Error('no_fields', 'No fields found in Zoho API response.');
        }
    
        $fields = [];

        if (!empty($body['fields'])) {
            foreach ($body['fields'] as $field) {
                if (!empty($field['api_name'])) {
                    $label = !empty($field['field_label']) ? $field['field_label'] : (!empty($field['display_label']) ? $field['display_label'] : $field['api_name']);
                    $type_map = [
                        'email'    => 'email',
                        'phone'    => 'tel',
                        'integer'  => 'number',
                        'double'   => 'number',
                        'boolean'  => 'checkbox',
                        'datetime' => 'datetime-local',
                        'date'     => 'date',
                        'string'   => 'text',
                        'website'  => 'website',
                    ];

                    $type_name = strtolower($field['data_type'] ?? '');
                    $mapped_type = $type_map[$type_name] ?? 'text';

                    $fields[] = [
                        'name'      => $field['api_name'] ?? '',
                        'type'      => $mapped_type,
                        'label'     => $label,
                        'mandatory' => !empty($field['system_mandatory']) ? true : false,
                    ];
                }
            }
        }

        if (empty($fields)) {
            return new \WP_Error('parsed_fields_empty', 'No valid fields could be parsed from Zoho API.');
        }

        return $fields;

    }
    
    /**
     * Search for a record in Zoho CRM Plus by email.
     *
     * @param string $credential_id
     * @param string $module
     * @param string $email
     * @return string|null Record ID if found, null otherwise.
     */
    public function search_record_by_email($credential_id, $module, $email) {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT credentials FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d",
            $credential_id
        ), ARRAY_A);

        if (empty($row)) return null;

        $credentials = json_decode($row['credentials'], true);
        $access_token = $credentials['access_token'] ?? '';
        $region = $credentials['zoho_region'] ?? 'com';

        if (empty($access_token)) return null;

        // Map module names
        $zoho_module = $module;
        if ($module === 'Opportunities') $zoho_module = 'Potentials';

        // Use more robust criteria search for Zoho v2
        $url = "https://www.zohoapis.$region/crm/v2/$zoho_module/search?criteria=(Email:equals:" . urlencode($email) . ")";
        $args = [
            'headers' => [
                'Authorization' => 'Zoho-oauthtoken ' . $access_token,
            ],
            'timeout' => 30,
            'sslverify' => false,
        ];

        $response = wp_remote_get($url, $args);
        
        if (is_wp_error($response)) {
            // error_log("CCP Zoho Plus Search Error: " . $response->get_error_message());
            return null;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        // Handle case where search returns nothing (404-like)
        if (empty($body['data'])) {
            // Try fallback search if 'Email' field name failed (unlikely but possible if custom field)
            $url = "https://www.zohoapis.$region/crm/v2/$zoho_module/search?email=" . urlencode($email);
            $response = wp_remote_get($url, $args);
            if (!is_wp_error($response)) {
                $body = json_decode(wp_remote_retrieve_body($response), true);
            }
        }

        // Handle expired token
        if (isset($body['code']) && $body['code'] === 'INVALID_TOKEN') {
            if ($this->refresh_access_token($credential_id)) {
                return $this->search_record_by_email($credential_id, $module, $email);
            }
        }

        if (!empty($body['data']) && is_array($body['data'])) {
            return $body['data'][0]['id'] ?? null;
        }

        return null;
    }

    public function sync_data($credential_id, $module, array $crm_payload) {
          
        global $wpdb;

            // Get credentials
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
            $access_token = $credentials['access_token'] ?? '';
            $region = $credentials['zoho_region'] ?? 'com';

            if (empty($access_token)) {
                return [
                    'status' => 'failed',
                    'id'     => '',
                    'message'=> 'Access token is missing.'
                ];
            }

            // --- Strict API-Level Deduplication ---
            $payload_hash = md5(json_encode($crm_payload) . $module);
            $api_lock_key = 'smack_ccp_api_lock_' . $payload_hash;
            $cached_id = \get_transient($api_lock_key);
            if ($cached_id) {
                return [
                    'status' => 'success', // Silently succeed to stop the loop
                    'id'     => $cached_id,
                    'message'=> 'Duplicate request blocked at API level. Cached from previous sync.'
                ];
            }
            // --------------------------------------

            // Map module names for Zoho CRM Plus v2 Standard names
            $zoho_module = $module;
            if ($module === 'Opportunities') {
                $zoho_module = 'Potentials';
            }

            // --- Mandatory Field Fallbacks for Zoho CRM Plus ---
            if ($zoho_module === 'Leads' || $zoho_module === 'Contacts') {
                if (empty($crm_payload['Last_Name'])) {
                    $crm_payload['Last_Name'] = !empty($crm_payload['First_Name']) ? $crm_payload['First_Name'] : (!empty($crm_payload['Email']) ? $crm_payload['Email'] : 'User-' . time());
                }
                if ($zoho_module === 'Leads' && empty($crm_payload['Company'])) {
                    $site_name = \get_bloginfo('name');
                    $crm_payload['Company'] = !empty($site_name) ? $site_name : 'WordPress Site';
                }
            }

            if ($zoho_module === 'Potentials') {
                // Normalize field name if sent with space
                if (isset($crm_payload['Deal Name']) && !isset($crm_payload['Deal_Name'])) {
                    $crm_payload['Deal_Name'] = $crm_payload['Deal Name'];
                }
                // Deal_Name is mandatory
                if (empty($crm_payload['Deal_Name'])) {
                    $last_name = !empty($crm_payload['Last_Name']) ? $crm_payload['Last_Name'] : (!empty($crm_payload['Email']) ? $crm_payload['Email'] : 'User');
                    $crm_payload['Deal_Name'] = 'Deal - ' . $last_name;
                }
                // Stage is mandatory
                if (empty($crm_payload['Stage'])) {
                    $crm_payload['Stage'] = 'Qualification';
                }
                // Closing_Date is mandatory
                if (empty($crm_payload['Closing_Date'])) {
                    $crm_payload['Closing_Date'] = gmdate('Y-m-d', strtotime('+30 days'));
                }
            }

            // Numeric Field Fail-safe (Owner/ID fields must be numeric)
            $bigint_fields = ['Owner', 'id', 'Id'];
            foreach ($bigint_fields as $field) {
                if (isset($crm_payload[$field])) {
                    $val = $crm_payload[$field];
                    if (!empty($val) && !is_numeric($val)) {
                        unset($crm_payload[$field]);
                    }
                }
            }

            // Website and URL field validation fail-safe (Zoho requires valid URL format with a valid domain name)
            $website_fields = [];
            if (is_array($fields_schema)) {
                foreach ($fields_schema as $f) {
                    if (isset($f['name']) && isset($f['type']) && $f['type'] === 'website') {
                        $website_fields[] = $f['name'];
                    }
                }
            }

            foreach ($crm_payload as $key => $value) {
                $is_website_field = in_array($key, $website_fields);
                if (!$is_website_field) {
                    $lower_key = strtolower($key);
                    if (strpos($lower_key, 'website') !== false || strpos($lower_key, 'url') !== false) {
                        $is_website_field = true;
                    } elseif (is_string($value) && (strpos(strtolower($value), 'http://') === 0 || strpos(strtolower($value), 'https://') === 0)) {
                        $is_website_field = true;
                    }
                }

                if ($is_website_field && !empty($value) && is_string($value)) {
                    $website = trim($value);
                    $is_invalid = false;

                    if (strpos($website, '.') === false || strpos($website, '@') !== false || strlen($website) < 4) {
                        $is_invalid = true;
                    }
                    if (in_array(strtolower($website), ['n/a', 'none', 'nil', 'http://', 'https://', 'http://--', 'https://--'])) {
                        $is_invalid = true;
                    }

                    if (!$is_invalid) {
                        $parsed_url = wp_parse_url($website);
                        $host = isset($parsed_url['host']) ? strtolower($parsed_url['host']) : '';
                        if (empty($host)) {
                            $host = strtolower($website);
                        }
                        if ($host === 'localhost' || $host === '127.0.0.1' || $host === '::1' || strpos($host, '192.168.') === 0 || strpos($host, '10.') === 0) {
                            $is_invalid = true;
                        }
                    }

                    if ($is_invalid) {
                        unset($crm_payload[$key]);
                    }
                }
            }

            // --- Boolean Field Casting Fail-safe ---
            // Zoho strictly requires boolean values (not strings like "1" or "true") for boolean fields.
            $fields_transient_key = 'ccp_zoho_plus_fields_' . $credential_id . '_' . $zoho_module;
            $fields_schema = \get_transient($fields_transient_key);
            if (false === $fields_schema) {
                $fields_schema = $this->get_default_fields($credential_id, $module);
                if (!is_wp_error($fields_schema) && is_array($fields_schema)) {
                    \set_transient($fields_transient_key, $fields_schema, HOUR_IN_SECONDS);
                }
            }

            if (is_array($fields_schema)) {
                $field_types = [];
                foreach ($fields_schema as $f) {
                    if (isset($f['name']) && isset($f['type'])) {
                        $field_types[$f['name']] = $f['type'];
                    }
                }

                foreach ($crm_payload as $key => $value) {
                    if (isset($field_types[$key]) && $field_types[$key] === 'checkbox') {
                        if (is_string($value)) {
                            $lower = strtolower(trim($value));
                            $crm_payload[$key] = in_array($lower, ['true', '1', 'yes', 'on']);
                        } else {
                            $crm_payload[$key] = (bool) $value;
                        }
                    }
                }
            }

            // --- Pre-sync Duplicate Check via Search ---
            $email_to_search = $crm_payload['Email'] ?? ($crm_payload['email'] ?? '');
            if (!empty($email_to_search) && empty($crm_payload['id']) && empty($crm_payload['Id'])) {
                $existing_id = $this->search_record_by_email($credential_id, $module, $email_to_search);
                if ($existing_id) {
                    $crm_payload['id'] = $existing_id;
                }
            }
            // --------------------------------------------

            $method = 'POST';
            $api_url = "https://www.zohoapis.$region/crm/v2/" . $zoho_module;
            
            $payload_data = [
                'data' => [$crm_payload]
            ];

            if (!empty($crm_payload['id']) || !empty($crm_payload['Id'])) {
                $method = 'PUT';
            } else {
                $api_url .= "?action=upsert";
                // Only include duplicate check if Email is present (prevents 400 error on missing field)
                $email_key = isset($crm_payload['Email']) ? 'Email' : (isset($crm_payload['email']) ? 'email' : '');
                if ($email_key && !empty($crm_payload[$email_key])) {
                    $payload_data['duplicate_check_fields'] = [$email_key];
                }
            }
            
            $body    = json_encode($payload_data);
            $headers = [
                'Authorization' => "Zoho-oauthtoken $access_token",
                'Content-Type'  => 'application/json',
            ];

            // --- Send request via wp_remote_request (supports both POST and PUT) ---
            $response = wp_remote_request($api_url, [
                'method'    => $method,
                'headers'   => $headers,
                'body'      => $body,
                'timeout'   => 90,
                'sslverify' => false,
            ]);

            if (is_wp_error($response)) {
                return [
                    'status'  => 'failed',
                    'id'      => '',
                    'message' => 'Zoho API request failed: ' . $response->get_error_message(),
                ];
            }

            $code          = wp_remote_retrieve_response_code($response);
            $response_body = json_decode(wp_remote_retrieve_body($response), true);

            // --- Retry once on 401 (expired token) ---
            if ($code === 401) {
                $new_token = $this->get_access_token($credential_id);
                if (!empty($new_token)) {
                    $headers['Authorization'] = "Zoho-oauthtoken $new_token";
                    $response = wp_remote_request($api_url, [
                        'method'    => $method,
                        'headers'   => $headers,
                        'body'      => $body,
                        'timeout'   => 90,
                        'sslverify' => false,
                    ]);

                    if (is_wp_error($response)) {
                        return [
                            'status'  => 'failed',
                            'id'      => '',
                            'message' => 'Zoho API request failed after token refresh: ' . $response->get_error_message(),
                        ];
                    }

                    $code          = wp_remote_retrieve_response_code($response);
                    $response_body = json_decode(wp_remote_retrieve_body($response), true);
                }
            }

            // Handle 2xx success or soft error
            if ($code >= 200 && $code < 300) {
                $data = $response_body['data'][0] ?? [];

                if (isset($data['status']) && $data['status'] === 'error') {
                    $error_message = $data['message'] ?? 'Zoho API returned an error';
                    $error_code = $data['code'] ?? '';

                    if (isset($data['details'])) {
                        if (isset($data['details']['api_name'])) {
                            $field = $data['details']['api_name'];
                            $readable = ucwords(str_replace('_', ' ', $field));
                            if ($error_code === 'MANDATORY_NOT_FOUND') {
                                $error_message .= " - Missing field: $readable";
                            } elseif ($error_code === 'INVALID_DATA') {
                                $error_message .= " - Invalid field format: $readable";
                            } else {
                                $error_message .= " ($readable)";
                            }
                        }
                        
                        if (isset($data['details']['expected_data_type'])) {
                            $error_message .= " (Expected: " . $data['details']['expected_data_type'] . ")";
                        }
                    }

                    return [
                        'status'   => 'failed',
                        'id'       => '',
                        'message'  => $error_message . " (Status Code: $code)",
                        'response' => $response_body,
                    ];
                }

                $return_id = $data['details']['id'] ?? ($response_body['id'] ?? '');
                if ($return_id) {
                    \set_transient($api_lock_key, $return_id, 60);
                }
                return [
                    'status'   => 'success',
                    'id'       => $return_id,
                    'message'  => "$module successfully synced to the Zoho CRM",
                    'response' => $response_body,
                ];
            }

            // Handle non-2xx error
            $error_message = $response_body['message'] ?? 'Zoho API returned an error';

            if (isset($response_body['details']['message'])) {
                $error_message = $response_body['details']['message'];
            } elseif (isset($response_body['data'][0]['message'])) {
                $error_message = $response_body['data'][0]['message'];

                if (
                    isset($response_body['data'][0]['code']) &&
                    $response_body['data'][0]['code'] === 'MANDATORY_NOT_FOUND' &&
                    isset($response_body['data'][0]['details']['api_name'])
                ) {
                    $field = $response_body['data'][0]['details']['api_name'];
                    $readable = ucwords(str_replace('_', ' ', $field));
                    $error_message .= " - Missing field: $readable";
                }
            }
            
            return [
                'status'   => 'failed',
                'id'       => '',
                'message'  => $error_message . " (Status Code: $code)",
                'response' => $response_body,
            ];
        }    

}