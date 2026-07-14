<?php

namespace SmackCoders\CCP;

if (!defined('ABSPATH')) {
    exit;
}

use WP_Error;

class SalesforceAuth implements SmackAuthInterface
{

    private static $instance = null;
    private string $access_token = '';
    private function __construct()
    {
    }

    public static function get_instance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function authenticate($credentials)
    {
        $client_id = trim($credentials['salesforce_consumer_key'] ?? '');
        $client_secret = trim($credentials['salesforce_consumer_secret'] ?? '');
        $auth_code = trim($credentials['code'] ?? '');
        $redirect_uri = trim($credentials['salesforce_callback_url'] ?? '');
        $salesforce_env = $credentials['salesforce_environment'] ?? 'login';
        $code_verifier = $credentials['salesforce_code_verifier'] ?? '';

        // error_log("CCP Salesforce: authenticate called with code: $auth_code and redirect_uri: $redirect_uri", 3, WP_CONTENT_DIR . '/antony.log');

        if (empty($client_id) || empty($client_secret) || empty($auth_code) || empty($redirect_uri)) {
            return new WP_Error('missing_fields', 'Required Salesforce fields are missing.');
        }

        $response = wp_remote_post("https://{$salesforce_env}.salesforce.com/services/oauth2/token", [
            'body' => [
                'grant_type' => 'authorization_code',
                'client_id' => $client_id,
                'client_secret' => $client_secret,
                'code' => $auth_code,
                'redirect_uri' => $redirect_uri,
                'code_verifier' => $code_verifier
            ]
        ]);

        if (is_wp_error($response)) {
            return new WP_Error('salesforce_auth_failed', 'Request error: ' . $response->get_error_message());
        }

        $body_raw = wp_remote_retrieve_body($response);
        // error_log("Salesforce Auth Raw Response: " . $body_raw, 3, WP_CONTENT_DIR . '/antony.log');

        $body = json_decode($body_raw, true);
        if (empty($body['access_token'])) {
            $error_desc = $body['error_description'] ?? 'Salesforce authentication failed.';
            return new WP_Error('salesforce_auth_failed', $error_desc);
        }

        return [
            'access_token' => $body['access_token'],
            'refresh_token' => $body['refresh_token'] ?? '',
            'instance_url' => $body['instance_url'] ?? '',
            'expires_in' => time() + (15 * 60)
        ];
    }

    public function refresh_token_if_needed($credential_id)
    {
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

    private function refresh_access_token($credential_id)
    {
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

        $client_id = trim($credentials['salesforce_consumer_key'] ?? '');
        $client_secret = trim($credentials['salesforce_consumer_secret'] ?? '');
        $refresh_token = trim($credentials['refresh_token'] ?? '');
        $salesforce_env = $credentials['salesforce_environment'] ?? 'login';

        $response = wp_remote_post("https://{$salesforce_env}.salesforce.com/services/oauth2/token", [
            'body' => [
                'grant_type' => 'refresh_token',
                'client_id' => $client_id,
                'client_secret' => $client_secret,
                'refresh_token' => $refresh_token,
            ],
            'timeout' => 20,
        ]);

        if (is_wp_error($response)) {
            return false;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (empty($body['access_token'])) {
            return false;
        }

        $credentials['access_token'] = $body['access_token'];
        $credentials['refresh_token'] = $body['refresh_token'] ?? $credentials['refresh_token'];
        $credentials['instance_url'] = $body['instance_url'] ?? ($credentials['instance_url'] ?? '');
        $credentials['issued_at'] = isset($body['issued_at']) ? floor($body['issued_at'] / 1000) : time();
        $credentials['token_type'] = $body['token_type'] ?? 'Bearer';
        $credentials['scope'] = $body['scope'] ?? '';
        $credentials['expires_in'] = time() + 3600;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $wpdb->update(
            "{$wpdb->prefix}smack_ccp_credentials",
            ['credentials' => wp_json_encode($credentials)],
            ['id' => $row['id']]
        );

        return true;
    }

    public function get_access_token($credential_id)
    {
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

    public function get_modules($credential_id)
    {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT credentials FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d",
            $credential_id
        ), ARRAY_A);

        if (empty($row)) {
            return new \WP_Error('salesforce_credentials_not_found', 'Credentials not found.');
        }

        $credentials = json_decode($row['credentials'], true);
        $instance_url = $credentials['instance_url'] ?? '';
        $access_token = $credentials['access_token'] ?? '';

        if (empty($instance_url) || empty($access_token)) {
            // error_log("CCP Salesforce Error: get_modules called with missing credentials. ID: $credentials_id", 3, WP_CONTENT_DIR . '/antony.log');
            return new \WP_Error('salesforce_credentials_incomplete', 'Missing instance URL or access token.');
        }


        // Return only the 3 core modules — consistent with other CRMs in this plugin
        return [
            ['api_name' => 'Lead', 'label' => 'Leads'],
            ['api_name' => 'Contact', 'label' => 'Contacts'],
            ['api_name' => 'Account', 'label' => 'Accounts'],
        ];


        $response = wp_remote_get($url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $access_token,
                'Content-Type' => 'application/json',
            ],
            'timeout' => 20,
        ]);

        if (is_wp_error($response)) {
            return new WP_Error('salesforce_api_error', 'Failed to fetch modules: ' . $response->get_error_message());
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ($code === 401 || (isset($body['errorCode']) && $body['errorCode'] === 'INVALID_SESSION_ID')) {
            $new_token = $this->get_access_token($credential_id);
            if (!$new_token) {
                return new WP_Error('salesforce_token_refresh_failed', 'Access token expired and refresh failed.');
            }

            $response = wp_remote_get($url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $new_token,
                    'Content-Type' => 'application/json',
                ],
                'timeout' => 20,
            ]);

            if (is_wp_error($response)) {
                return new WP_Error('salesforce_reauth_failed', 'Re-authentication failed: ' . $response->get_error_message());
            }

            $body = json_decode(wp_remote_retrieve_body($response), true);
        }

        if (empty($body['sobjects']) || !is_array($body['sobjects'])) {
            return new WP_Error('salesforce_no_modules', 'No modules found in Salesforce.');
        }

        $modules = [];
        foreach ($body['sobjects'] as $object) {
            if (!empty($object['createable'])) {
                $modules[] = [
                    'api_name' => $object['name'],
                    'label' => $object['label'],
                ];
            }
        }

        // return array_values($filtered_modules); // Removing strict filtering
        return array_values($modules);
    }

    public function get_default_fields($credential_id, $module)
    {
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
        $instance_url = $credentials['instance_url'] ?? '';
        $access_token = $credentials['access_token'] ?? '';

        if (empty($instance_url) || empty($access_token) || empty($module)) {
            return new WP_Error('missing_data', 'Missing Salesforce credentials or module.');
        }

        // Handle common plural to singular conversion for Salesforce
        $module_map = [
            'Leads' => 'Lead',
            'Contacts' => 'Contact',
            'Accounts' => 'Account'
        ];
        if (isset($module_map[$module])) {
            $module = $module_map[$module];
        }

        $url = rtrim($instance_url, '/') . "/services/data/v60.0/sobjects/{$module}/describe/";

        $response = wp_remote_get($url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $access_token,
                'Content-Type' => 'application/json',
            ],
            'timeout' => 20,
        ]);


        if (is_wp_error($response)) {
            return new WP_Error('api_request_failed', 'Salesforce Describe error: ' . $response->get_error_message());
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ($code === 401 || (isset($body[0]['errorCode']) && $body[0]['errorCode'] === 'INVALID_SESSION_ID')) {
            $new_access_token = $this->get_access_token($credential_id);
            if ($new_access_token) {
                $response = wp_remote_get($url, [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $new_access_token,
                        'Content-Type' => 'application/json',
                    ],
                    'timeout' => 20,
                ]);
                $code = wp_remote_retrieve_response_code($response);
                $body = json_decode(wp_remote_retrieve_body($response), true);
            }
        }

        if ($code !== 200) {
            $msg = is_array($body) ? ($body[0]['message'] ?? 'Describe failed') : 'Describe failed';
            return new WP_Error('salesforce_api_error', "$msg (Status: $code)");
        }

        if (empty($body['fields']) || !is_array($body['fields'])) {
            return new WP_Error('no_fields', "No fields returned for module: $module");
        }

        $fields = [];
        foreach ($body['fields'] as $field) {
            if (!empty($field['createable'])) {
                $fields[] = [
                    'name' => $field['name'] ?? '',
                    'type' => $field['type'] ?? '',
                    'label' => $field['label'] ?? '',
                    'required' => empty($field['nillable']),
                ];
            }
        }

        return $fields;
    }

    public function sync_data($credential_id, $module, array $crm_payload)
    {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT credentials FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d",
            $credential_id
        ), ARRAY_A);

        if (empty($row)) {
            return ['status' => 'failed', 'message' => 'Credentials not found.'];
        }

        $credentials = json_decode($row['credentials'], true);
        $instance_url = rtrim($credentials['instance_url'] ?? '', '/');
        $access_token = $credentials['access_token'] ?? '';

        if (empty($instance_url) || empty($access_token) || empty($module)) {
            return ['status' => 'failed', 'message' => 'Missing Salesforce data.'];
        }

        // Handle plural to singular for sync as well
        $module_map = ['Leads' => 'Lead', 'Contacts' => 'Contact', 'Accounts' => 'Account'];
        if (isset($module_map[$module])) {
            $module = $module_map[$module];
        }

        $url = "{$instance_url}/services/data/v60.0/sobjects/{$module}/";


        // Salesforce Mandatory Field Fail-safe
        $module_clean = strtolower($module);
        if ($module_clean === 'lead' || $module_clean === 'contact') {
            // Ensure LastName is NEVER empty (Salesforce REQUIREMENT)
            if (empty($crm_payload['LastName'])) {
                // If LastName is empty, try FirstName, then Email, then Username, then a generic tag
                $crm_payload['LastName'] = !empty($crm_payload['FirstName']) ? $crm_payload['FirstName'] :
                    (!empty($crm_payload['Email']) ? $crm_payload['Email'] :
                        (isset($crm_payload['Username']) ? $crm_payload['Username'] : 'WP_User_' . time()));
            }

            // Ensure Company is NEVER empty for Leads
            if ($module_clean === 'lead' && empty($crm_payload['Company'])) {
                $crm_payload['Company'] = get_bloginfo('name') ?: 'WordPress User Sync';
            }
        }

        // Salesforce DUNS Number length fail-safe (Max 9 characters)
        $duns_fields = ['DunsNumber', 'CompanyDunsNumber', 'DUNSNumber'];
        foreach ($duns_fields as $df) {
            if (!empty($crm_payload[$df]) && strlen($crm_payload[$df]) > 9) {
                $crm_payload[$df] = substr($crm_payload[$df], 0, 9);
            }
        }

        // Salesforce ID fields fail-safe (e.g. D&B Company ID)
        // If the value doesn't look like a Salesforce ID (15/18 chars alphanumeric), omit it.
        $id_fields = ['DandbCompanyId', 'IndividualId', 'OperatingHoursId'];
        foreach ($id_fields as $if) {
            if (!empty($crm_payload[$if])) {
                $val = $crm_payload[$if];
                if (!preg_match('/^[a-zA-Z0-9]{15}(?:[a-zA-Z0-9]{3})?$/', $val)) {
                    unset($crm_payload[$if]);
                }
            }
        }

        $response = wp_remote_post($url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $access_token,
                'Content-Type' => 'application/json',
                'Sforce-Duplicate-Rule-Header' => 'allowSave=true',
            ],
            'body' => wp_json_encode($crm_payload),
            'timeout' => 20,
        ]);

        if (is_wp_error($response)) {
            return ['status' => 'failed', 'message' => $response->get_error_message()];
        }

        $status_code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ($status_code === 401 || (isset($body[0]['errorCode']) && $body[0]['errorCode'] === 'INVALID_SESSION_ID')) {
            $new_token = $this->get_access_token($credential_id);
            if ($new_token) {
                $response = wp_remote_post($url, [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $new_token,
                        'Content-Type' => 'application/json',
                        'Sforce-Duplicate-Rule-Header' => 'allowSave=true',
                    ],
                    'body' => wp_json_encode($crm_payload),
                    'timeout' => 20,
                ]);
                $status_code = wp_remote_retrieve_response_code($response);
                $body = json_decode(wp_remote_retrieve_body($response), true);
            }
        }

        if ($status_code !== 201 || !empty($body[0]['errorCode'])) {
            $msg = is_array($body) ? ($body[0]['message'] ?? 'Sync failed') : 'Sync failed';
            return ['status' => 'failed', 'message' => "$msg (Status: $status_code)"];
        }

        return [
            'status' => 'success',
            'id' => $body['id'] ?? '',
            'message' => "$module successfully synced to Salesforce",
            'response' => $body,
        ];
    }
}