<?php

namespace SmackCoders\CCP;

if (!defined('ABSPATH')) {
    exit;
}

use WP_Error;

class ZohoDeskAuth implements SmackAuthInterface {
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

        // --- Token exchange via wp_remote_post ---
        $token_response = wp_remote_post($api_url, [
            'body' => [
                'code'          => $code,
                'client_id'     => $client_id,
                'client_secret' => $client_secret,
                'redirect_uri'  => $redirect_uri,
                'grant_type'    => 'authorization_code',
            ],
            'timeout'   => 90,
            'sslverify' => false,
        ]);

        if (is_wp_error($token_response)) {
            return new WP_Error('zoho_auth_error', 'Failed to connect to Zoho API: ' . $token_response->get_error_message());
        }

        $body = json_decode(wp_remote_retrieve_body($token_response), true);

        if (!isset($body['access_token'])) {
            return new WP_Error('invalid_response', 'Zoho API did not return access token: ' . ($body['error'] ?? 'Unknown error'));
        }

        $this->access_token  = $body['access_token'];
        $this->refresh_token = $body['refresh_token'] ?? '';
        $this->expires_in    = $body['expires_in'];

        // --- Fetch organization info via wp_remote_get ---
        $org_url      = "https://desk.zoho.$region/api/v1/organizations";
        $org_response = wp_remote_get($org_url, [
            'headers'   => [
                'Authorization' => 'Zoho-oauthtoken ' . $this->access_token,
            ],
            'timeout'   => 90,
            'sslverify' => false,
        ]);

        if (is_wp_error($org_response)) {
            return new WP_Error('http_error', 'Error connecting to Zoho Org: ' . $org_response->get_error_message());
        }

        $response_code = wp_remote_retrieve_response_code($org_response);
        $org_body      = json_decode(wp_remote_retrieve_body($org_response), true);

        if ($response_code !== 200) {
            $message = $org_body['message'] ?? 'Unknown API error';
            return new WP_Error('api_error', "Zoho API responded with $response_code: $message");
        }

        // Check for expected structure
        if (!isset($org_body['data'][0]['id'])) {
            return new WP_Error('org_fetch_failed', 'Could not retrieve organization ID from Zoho response');
        }

        $org_id = $org_body['data'][0]['id'];

        return [
            'access_token'  => $this->access_token,
            'refresh_token' => $this->refresh_token,
            'expires_in'    => $this->expires_in,
            'org_id'        => $org_id,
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

        $url = "https://desk.zoho.$region/api/v1/modules";

        $args = [
            'headers' => [
                'Authorization' => 'Zoho-oauthtoken ' . $credentials['access_token'],
            ],
            'timeout' => 60,
        ];

        $response = wp_remote_get($url, $args);

        if (is_wp_error($response)) {
            return new \WP_Error('api_connection_error', 'Failed to connect to Zoho Desk API: ' . $response->get_error_message());
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        // Handle expired token
        if (isset($body['code']) && $body['code'] === 'INVALID_TOKEN') {
            $new_access_token = $this->get_access_token($credential_id);

            if (empty($new_access_token)) {
                return new \WP_Error('token_refresh_failed', 'Failed to refresh access token.');
            }

            $args['headers']['Authorization'] = 'Zoho-oauthtoken ' . $new_access_token;
            $response = wp_remote_get($url, $args);

            if (is_wp_error($response)) {
                return new \WP_Error('api_connection_error', 'Failed to connect after token refresh.');
            }

            $body = json_decode(wp_remote_retrieve_body($response), true);
        }
$modules_raw = [];

        if (!empty($body['body']['modules']) && is_array($body['body']['modules'])) {
            $modules_raw = $body['body']['modules'];
        } elseif (!empty($body['modules']) && is_array($body['modules'])) {
            $modules_raw = $body['modules'];
        } else {
            return new \WP_Error('no_modules', 'No modules found in Zoho Desk API response.');
        }

        $modules = [];

        foreach ($modules_raw as $module) {
            if (!empty($module['apiKey']) && !empty($module['displayLabel'])) {
                $modules[] = [
                    'api_name' => $module['apiKey'],
                    'label'    => $module['displayLabel'],
                ];
            }
        }

        if (empty($modules)) {
            return new \WP_Error('empty_modules_list', 'Modules list is empty or not parsed correctly.');
        }

        $filtered_modules = array_filter($modules, function($module) {
            
            return in_array($module['api_name'], ['tickets']);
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
if (!is_numeric($token_expiry) || $token_expiry <= 0) {
return false;

        }
        
        if (time() > $token_expiry) {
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

    //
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
    /**
     * Fetch module fields dynamically from the Zoho Desk API.
     *
     * Calls GET /api/v1/{module}/fields and normalises each field to:
     *   [ 'label' => string, 'name' => string, 'required' => bool ]
     *
     * Returns WP_Error on any failure (no credentials, token error, HTTP error,
     * empty or unparseable response). No static fallback is used.
     * Results are cached per credential+module for 1 hour (transient).
     *
     * @param int|string $credential_id
     * @param string     $module  e.g. 'tickets', 'contacts', 'accounts'
     * @return array|\WP_Error
     */
    public function get_default_fields($credential_id, $module) {
        $module = strtolower(trim($module));
        $valid_modules = ['tickets', 'contacts', 'accounts', 'departments', 'agents', 'products'];
        if (!in_array($module, $valid_modules, true)) {
            $module = 'tickets';
        }

        // --- Try transient cache first ---
        $cache_key = 'smack_ccp_zoho_desk_fields_' . (int) $credential_id . '_' . $module;
        $cached    = get_transient($cache_key);
        if (is_array($cached) && !empty($cached)) {
            return $cached;
        }

        // --- Load credentials ---
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT credentials FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d",
                $credential_id
            ),
            ARRAY_A
        );

        if (empty($row)) {
            return new \WP_Error('no_credentials', "No credentials found for ID: {$credential_id}");
        }

        $credentials = json_decode($row['credentials'], true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new \WP_Error('invalid_credentials_json', 'Stored credentials are not valid JSON.');
        }

        $region       = $credentials['zoho_region'] ?? 'com';
        $org_id       = $credentials['org_id']      ?? '';
        $access_token = $this->get_access_token($credential_id);

        if (empty($access_token)) {
            return new \WP_Error('no_access_token', 'Could not retrieve a valid Zoho access token.');
        }

        // --- Call Zoho Desk fields API ---
        // Correct endpoint: GET /api/v1/fields?module={module}
        $url = "https://desk.zoho.{$region}/api/v1/fields?module={$module}";

        $response = wp_remote_get($url, [
            'headers' => [
                'Authorization' => 'Zoho-oauthtoken ' . $access_token,
                'orgId'         => $org_id,
            ],
            'timeout'   => 30,
            'sslverify' => false,
        ]);

        if (is_wp_error($response)) {
            return new \WP_Error(
                'api_connection_error',
                'Failed to connect to Zoho Desk fields API: ' . $response->get_error_message()
            );
        }

        $http_code = wp_remote_retrieve_response_code($response);
        $body      = json_decode(wp_remote_retrieve_body($response), true);

        if ($http_code !== 200) {
            $api_message = $body['message'] ?? ($body['errorMessage'] ?? 'Unknown API error');
            return new \WP_Error(
                'api_error',
                "Zoho Desk fields API returned HTTP {$http_code}: {$api_message}"
            );
        }

        if (empty($body)) {
            return new \WP_Error('empty_response', 'Zoho Desk fields API returned an empty response.');
        }

        // Zoho Desk wraps fields under a 'fields' or 'data' key
        $raw_fields = [];
        if (!empty($body['fields']) && is_array($body['fields'])) {
            $raw_fields = $body['fields'];
        } elseif (!empty($body['data']) && is_array($body['data'])) {
            $raw_fields = $body['data'];
        }

        if (empty($raw_fields)) {
            return new \WP_Error(
                'no_fields_in_response',
                "No fields found in Zoho Desk API response for module '{$module}'."
            );
        }

        // Fields that require a numeric Zoho record ID — exclude them from the
        // frontend mapping UI so users cannot accidentally map a text form field
        // to an ID-only slot (which would cause a 422 from Zoho Desk).
        $id_only_fields = [
            'contacts'    => ['accountId', 'ownerId', 'contactId'],
            'tickets'     => ['contactId', 'departmentId', 'productId', 'assigneeId', 'teamId', 'layoutId'],
            'accounts'    => ['ownerId'],
            'departments' => [],
            'agents'      => [],
            'products'    => [],
        ];
        $blocked = $id_only_fields[$module] ?? [];

        // --- Map to { label, name, required } format ---
        $fields = [];
        foreach ($raw_fields as $field) {
            $api_name = $field['apiName'] ?? ($field['columnName'] ?? '');
            $label    = $field['displayLabel'] ?? ($field['fieldLabel'] ?? $api_name);
            $required = !empty($field['required']);

            if (empty($api_name)) {
                continue;
            }

            // Skip ID-only fields — they cannot be populated from plain form text values
            if (in_array($api_name, $blocked, true)) {
                continue;
            }

            $fields[] = [
                'label'    => $label,
                'name'     => $api_name,
                'required' => $required,
            ];
        }

        if (empty($fields)) {
            return new \WP_Error(
                'fields_parse_failed',
                "Could not parse any fields from the Zoho Desk API response for module '{$module}'."
            );
        }

        // Cache for 1 hour
        set_transient($cache_key, $fields, HOUR_IN_SECONDS);

        return $fields;
    }

public function sync_data($credential_id, $module, array $crm_payload)
{
    global $wpdb;

    // Normalize and validate module
    $module = strtolower(trim($module));
    $valid_modules = ['tickets', 'contacts', 'accounts', 'departments', 'agents', 'products'];

    if (!in_array($module, $valid_modules, true)) {
        $module = 'tickets';
    }

    // --- Strict API-Level Deduplication ---
    $payload_hash = md5(json_encode($crm_payload) . $module);
    $api_lock_key = 'smack_ccp_api_lock_' . $payload_hash;
    $cached_id = \get_transient($api_lock_key);
    if ($cached_id) {
        return [
            'status' => 'success',
            'id'     => $cached_id,
            'message'=> 'Duplicate Desk request blocked at API level. Cached from previous sync.'
        ];
    }
    // --------------------------------------

    // Fetch credentials from DB
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
    $row = $wpdb->get_row(
        $wpdb->prepare("SELECT credentials FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d", $credential_id),
        ARRAY_A
    );

    if (empty($row)) {
        return [
            'status' => 'failed',
            'id' => '',
            'message' => 'Credentials not found for ID: ' . $credential_id
        ];
    }

    $credentials = json_decode($row['credentials'], true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return [
            'status' => 'failed',
            'id' => '',
            'message' => 'Stored credentials are not valid JSON.'
        ];
    }

    $region       = $credentials['zoho_region'] ?? 'com';
    $org_id       = $credentials['org_id'] ?? '';
    $access_token = $credentials['access_token'] ?? '';

    if (empty($org_id) || empty($access_token)) {
        return [
            'status' => 'failed',
            'id' => '',
            'message' => 'Org ID or access token is missing.'
        ];
    }

    // --- Force Defaults for Mandatory Ticket Fields ---
    if ($module === 'tickets') {
        // Enforce a subject
        if (empty($crm_payload['subject'])) {
            $crm_payload['subject'] = 'WordPress Sync Ticket';
        }

        // 1. Resolve Department ID (MANDATORY)
        if (empty($crm_payload['departmentId']) || !is_numeric($crm_payload['departmentId'])) {
            $def_dept = $this->get_default_department($credentials, $region);
            if ($def_dept) {
                $crm_payload['departmentId'] = $def_dept;
            }
        }

        // 2. Resolve Contact ID (MANDATORY)
        if (empty($crm_payload['contactId']) || !is_numeric($crm_payload['contactId'])) {
            $email = $crm_payload['email'] ?? '';
            if (!empty($email)) {
                // Search for existing contact
                $search_url = "https://desk.zoho.$region/api/v1/contacts/search?email=" . urlencode($email);
                $search_response = wp_remote_get($search_url, [
                    'headers' => [
                        'Authorization' => 'Zoho-oauthtoken ' . $access_token,
                        'orgId'         => $org_id
                    ],
                    'sslverify' => false
                ]);
                
                $search_data = !is_wp_error($search_response) ? json_decode(wp_remote_retrieve_body($search_response), true) : [];
                if (!empty($search_data['data'][0]['id'])) {
                    $crm_payload['contactId'] = $search_data['data'][0]['id'];
                } else {
                    // Create new contact if not found
                    $contact_payload = [
                        'lastName'  => $crm_payload['lastName'] ?? $crm_payload['billing_last_name'] ?? 'Customer',
                        'firstName' => $crm_payload['firstName'] ?? $crm_payload['billing_first_name'] ?? '',
                        'email'     => $email,
                    ];
                    
                    $create_response = wp_remote_post("https://desk.zoho.$region/api/v1/contacts", [
                        'headers' => [
                            'Authorization' => 'Zoho-oauthtoken ' . $access_token,
                            'orgId'         => $org_id,
                            'Content-Type'  => 'application/json'
                        ],
                        'body'      => json_encode($contact_payload),
                        'sslverify' => false
                    ]);
                    
                    $new_contact = !is_wp_error($create_response) ? json_decode(wp_remote_retrieve_body($create_response), true) : [];
                    if (!empty($new_contact['id'])) {
                        $crm_payload['contactId'] = $new_contact['id'];
                    }
                }
            }
        }

        if (empty($crm_payload['departmentId'])) {
            $dept_response = wp_remote_get("https://desk.zoho.$region/api/v1/departments", [
                'headers' => [
                    'Authorization' => 'Zoho-oauthtoken ' . $access_token,
                    'orgId'         => $org_id
                ],
                'timeout' => 30,
                'sslverify' => false
            ]);
            
            if (!is_wp_error($dept_response)) {
                $dept_data = json_decode(wp_remote_retrieve_body($dept_response), true);
                if (!empty($dept_data['data'][0]['id'])) {
                    $crm_payload['departmentId'] = $dept_data['data'][0]['id'];
                }
            }
        }
        
        // Force valid status for Desk
        if (empty($crm_payload['status']) || !in_array($crm_payload['status'], ['Open', 'On Hold', 'Escalated', 'Closed'])) {
            $crm_payload['status'] = 'Open';
        }

        // Ensure subject is string and not empty
        if (empty($crm_payload['subject'])) {
             $crm_payload['subject'] = 'Support Ticket';
        } else {
             $crm_payload['subject'] = (string)$crm_payload['subject'];
        }
    }
    // -------------------------------------------------

    $url = "https://desk.zoho.$region/api/v1/{$module}";
    
    $args = [
        'headers' => [
            'Authorization' => 'Zoho-oauthtoken ' . $access_token,
            'orgId'         => $org_id,
            'Content-Type'  => 'application/json'
        ],
        'body'    => json_encode($crm_payload),
        'timeout' => 90,
        'sslverify' => false
    ];

    $response = wp_remote_post($url, $args);

    if (is_wp_error($response)) {
        return [
            'status' => 'failed',
            'id'     => '',
            'message'=> 'Zoho Desk connection failed: ' . $response->get_error_message()
        ];
    }

    $code = wp_remote_retrieve_response_code($response);
    $body = json_decode(wp_remote_retrieve_body($response), true);

    // Retry if token is invalid or expired
    if (
        is_array($body) && (
            (isset($body['code']) && $body['code'] === 'INVALID_TOKEN') ||
            (isset($body['errorCode']) && $body['errorCode'] === 'INVALID_OAUTH')
        )
    ) {
        $new_access_token = $this->get_access_token($credential_id);
        if (empty($new_access_token)) {
            return [
                'status' => 'failed',
                'id' => '',
                'message' => 'Failed to refresh Zoho access token.'
            ];
        }

        $args = [
            'headers' => [
                'Authorization' => 'Zoho-oauthtoken ' . $new_access_token,
                'orgId'         => $org_id,
                'Content-Type'  => 'application/json'
            ],
            'body'    => json_encode($crm_payload),
            'timeout' => 90,
            'sslverify' => false
        ];
        $response = wp_remote_post($url, $args);
        $code     = wp_remote_retrieve_response_code($response);
        $body     = json_decode(wp_remote_retrieve_body($response), true);
    }

    // Handle API errors — only treat as error if no 'id' is returned and an error key is present
    if (
        is_array($body) &&
        empty($body['id']) &&
        (
            isset($body['message']) ||
            isset($body['errorMessage']) ||
            isset($body['errors']) ||
            isset($body['errorCode'])
        )
    ) {
        $error_message = $body['message']
            ?? $body['errorMessage']
            ?? (is_array($body['errors']) ? implode('; ', $body['errors']) : 'Unknown API error');

        return [
            'status'   => 'failed',
            'id'       => '',
            'message'  => $error_message . " (Status: $code)",
            'response' => $body,
        ];
    }

    // On success
    $record_id = $body['id'] ?? '';
    if ($record_id) {
        \set_transient($api_lock_key, $record_id, 60);
    }
    return [
        'status'   => 'success',
        'id'       => $record_id,
        'message'  => ucfirst($module) . " successfully synced to Zoho Desk.",
        'response' => $body,
    ];
}

private function get_default_department($credentials, $region) {
    if (empty($credentials['access_token']) || empty($credentials['org_id'])) return '';

    $url = "https://desk.zoho.$region/api/v1/departments?isEnabled=true";
    $response = wp_remote_get($url, [
        'headers' => [
            'Authorization' => 'Zoho-oauthtoken ' . $credentials['access_token'],
            'orgId'         => $credentials['org_id']
        ],
        'sslverify' => false
    ]);
    
    if (!is_wp_error($response)) {
        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (is_array($body) && isset($body['data'][0]['id'])) {
            return $body['data'][0]['id'];
        }
    }
    return '';
}



}