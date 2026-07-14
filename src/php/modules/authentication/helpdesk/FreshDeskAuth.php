<?php

namespace SmackCoders\CCP;

if (!defined('ABSPATH')) {
    exit;
}

use WP_Error;

class FreshDeskAuth implements SmackAuthInterface {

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
        $domain = rtrim($credentials['freshdesk_domain_url'] ?? '', '/');
        $apiKey = $credentials['freshdesk_apikey'] ?? '';
    
        if (empty($domain) || empty($apiKey)) {
            return new WP_Error('missing_freshdesk_credentials', 'Domain or API key is missing.');
        }
    
        $endpoint = $domain . '/api/v2/agents/me';
        $authHeader = 'Basic ' . base64_encode($apiKey . ':X');
    
        $response = wp_remote_get($endpoint, [
            'headers' => [
                'Authorization' => $authHeader,
                'Content-Type'  => 'application/json',
            ],
            'timeout' => 15,
        ]);
    
        if (is_wp_error($response)) {
            return new WP_Error('freshdesk_http_error', 'Request failed: ' . $response->get_error_message());
        }
    
        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
    
        $data = json_decode($body, true);
// Handle invalid JSON
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error('freshdesk_invalid_json', 'Invalid JSON response from Freshdesk.');
        }
    
        // Handle rate limit
        if ($code === 429 || (isset($data['message']) && str_contains(strtolower($data['message']), 'limit'))) {
            return new WP_Error('freshdesk_rate_limit', 'You have exceeded the API rate limit. Please try again later.');
        }
        
        // Successful authentication
        if ($code === 200 && isset($data['id'])) {
            return [
                'agent_id' => $data['id'],
                'name'     => $data['contact']['name'] ?? '',
                'email'    => $data['contact']['email'] ?? '',
            ];
        }
        
        // Generic error
        $errorMessage = $data['message'] ?? "Authentication failed. Status Code: $code";
        return new WP_Error('freshdesk_auth_failed', $errorMessage);
    }
    
    /**
     * Dynamically detect available Freshdesk modules based on credentials.
     *
     * @param int|string $credential_id
     * @return \WP_Error|array
     */
    public function get_modules($credential_id) {
        global $wpdb;

        // Fetch credentials
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT credentials FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d",
                $credential_id
            ),
            ARRAY_A
        );

        if (empty($row)) {
            return new \WP_Error('freshdesk_credentials_not_found', 'Credential not found.');
        }

        $credentials = json_decode($row['credentials'], true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return new \WP_Error('freshdesk_credentials_invalid', 'Invalid credential format.');
        }

        $domain  = rtrim($credentials['freshdesk_domain_url'] ?? '', '/');
        $apiKey  = $credentials['freshdesk_apikey'] ?? '';

        if (empty($domain) || empty($apiKey)) {
            return new \WP_Error('freshdesk_credentials_incomplete', 'Domain or API key missing.');
        }

        $authHeader = 'Basic ' . base64_encode($apiKey . ':X');

        // Known module endpoints
        $moduleEndpoints = [
            'tickets'   => '/api/v2/ticket_fields',
            'contacts'  => '/api/v2/contact_fields',
            'companies' => '/api/v2/company_fields',
        ];

        $availableModules = [];

        // Check availability of each module
        foreach ($moduleEndpoints as $key => $endpoint) {
            $response = wp_remote_get($domain . $endpoint, [
                'headers' => [
                    'Authorization' => $authHeader,
                    'Content-Type'  => 'application/json',
                ],
                'timeout' => 10,
            ]);

            $code = wp_remote_retrieve_response_code($response);

            if ($code === 200) {
                $availableModules[] = [
                    'api_name' => $key,
                    'label'    => ucfirst($key),
                ];
            }
        }

        if (empty($availableModules)) {
            return new \WP_Error('freshdesk_no_modules', 'No available modules found for the given credentials.');
        }

        return $availableModules;
    }

    public function get_default_fields($credential_id, $module) {
      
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

        if (empty($row)) {
            return new WP_Error('freshdesk_credentials_not_found', 'Credential not found.');
        }
    
        $credentials = json_decode($row['credentials'], true);
    
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error('freshdesk_credentials_invalid', 'Invalid credential format.');
        }
    
        $domain  = rtrim($credentials['freshdesk_domain_url'] ?? '', '/');

        $apiKey  = $credentials['freshdesk_apikey'] ?? '';

        if (empty($domain) || empty($apiKey)) {
            return new WP_Error('freshdesk_credentials_incomplete', 'Domain or API key missing.');
        }

        // Step 2: Determine API endpoint based on module
        $supportedModules = [
            'tickets'  => '/api/v2/ticket_fields',
            'contacts' => '/api/v2/contact_fields',
            'companies'=> '/api/v2/company_fields',
        ];
        
        if (!isset($supportedModules[strtolower($module)])) {
            return new WP_Error('freshdesk_module_not_supported', "Module '$module' is not supported.");
        }
    
        $endpoint = $domain . $supportedModules[strtolower($module)];
    
        $authHeader = 'Basic ' . base64_encode($apiKey . ':X');
    
        // Step 3: API request
        $response = wp_remote_get($endpoint, [
            'headers' => [
                'Authorization' => $authHeader,
                'Content-Type'  => 'application/json',
            ],
            'timeout' => 15,
        ]);
    
        if (is_wp_error($response)) {
            return new WP_Error('freshdesk_request_failed', 'Freshdesk request failed: ' . $response->get_error_message());
        }
    
        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
if ($code !== 200 || empty($data)) {
            $errorMessage = $data['message'] ?? 'Unknown error while fetching fields.';
            return new WP_Error('freshdesk_fetch_fields_failed', $errorMessage);
        }
    
        // // Step 4: Parse field info
        // $fields = [];

        // foreach ($data as $field) {
        //     $fields[] = [
        //         'name'  => $field['name'] ?? '',
        //         'label' => $field['label'] ?? '',
        //     ];
        // }
    
        // return $fields;

        function map_freshdesk_field_type_to_cf7($freshdeskType) {

            $map = [
                'default_requester'     => 'email',
                'default_subject'       => 'text',
                'default_ticket_type'   => 'select',
                'default_source'        => 'select',
                'custom_text'           => 'text',
                'custom_textarea'       => 'textarea',
                'custom_dropdown'       => 'select',
                'custom_checkbox'       => 'checkbox',
                'custom_date'           => 'date',
                'custom_number'         => 'number',
            ];
            
            return $map[$freshdeskType] ?? 'text';
        }
        
        $fields = [];
        
        foreach ($data as $field) {
            $type = $field['type'] ?? '';
            $fields[] = [
                'name'      => $field['name'] ?? '',
                'label'     => $field['label'] ?? '',
                'type'      => $type,
                'data_type' => map_freshdesk_field_type_to_cf7($type),
                'required'  => !empty($field['required_for_closure']) ||
                               !empty($field['required_for_agents']) ||
                               !empty($field['required_for_customers']),
                'choices'   => $field['choices'] ?? [],
            ];
        }
        
        return $fields;
        
    }
        
    public function sync_data($credential_id, $module, array $crm_payload): array {
        global $wpdb;
        $module = strtolower($module);

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT credentials FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d",
                $credential_id
            ),
            ARRAY_A
        );

        if (empty($row)) {
            return [
                'status'  => 'failed',
                'id'      => '',
                'message' => 'Credential not found.',
            ];
        }

        $credentials = json_decode($row['credentials'], true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return [
                'status'  => 'failed',
                'id'      => '',
                'message' => 'Invalid credential format.',
            ];
        }

        $domain = rtrim($credentials['freshdesk_domain_url'] ?? '', '/');
        $apiKey = $credentials['freshdesk_apikey'] ?? '';

        if (empty($domain) || empty($apiKey)) {
            return [
                'status'  => 'failed',
                'id'      => '',
                'message' => 'Domain or API key missing.',
            ];
        }

        $supportedModules = [
            'tickets'   => '/api/v2/tickets',
            'contacts'  => '/api/v2/contacts',
            'companies' => '/api/v2/companies',
        ];

        if (!isset($supportedModules[$module])) {
            return [
                'status'  => 'failed',
                'id'      => '',
                'message' => "Module '$module' is not supported.",
            ];
        }

        $endpoint   = $domain . $supportedModules[$module];
        $authHeader = 'Basic ' . base64_encode($apiKey . ':X');
        
        $formatted_payload = [];
        $custom_fields = [];

        // Known standard fields per module for Freshdesk
        $standard_fields = [
            'tickets'   => ['name', 'requester_id', 'email', 'facebook_id', 'phone', 'twitter_id', 'unique_external_id', 'subject', 'type', 'status', 'priority', 'description', 'responder_id', 'attachments', 'cc_emails', 'due_by', 'email_config_id', 'frDueBy', 'group_id', 'product_id', 'source', 'tags', 'company_id', 'related_ticket_ids'],
            'contacts'  => ['name', 'email', 'phone', 'mobile', 'twitter_id', 'unique_external_id', 'other_emails', 'company_id', 'view_all_tickets', 'other_companies', 'address', 'avatar', 'job_title', 'description', 'language', 'time_zone', 'tags', 'about'],
            'companies' => ['name', 'description', 'domains', 'note', 'health_score', 'account_tier', 'renewal_date', 'industry']
        ];

        $allowed_standard = $standard_fields[$module] ?? [];
        $allowed_standard_lower = array_map('strtolower', $allowed_standard);

        foreach ($crm_payload as $key => $value) {
            $lower_key = strtolower($key);

            // Flatten arrays for text fields (WP sometimes returns array for meta)
            if (is_array($value) && !in_array($lower_key, ['tags', 'other_emails', 'other_companies'])) {
                $value = implode(', ', array_filter($value, function($v) { return !is_array($v) && $v !== ''; }));
            } elseif (is_object($value)) {
                $value = json_encode($value);
            }

            // Ignore empty strings, nulls, false, and empty arrays, but keep 0
            if (empty($value) && $value !== 0 && $value !== '0') {
                continue;
            }

            // Ensure scalars are strings for text fields, unless it's a known integer/boolean/array field
            if (is_bool($value)) {
                 $value = "true"; // Booleans generally not accepted except specific fields, convert to string
            } elseif (is_scalar($value) && !in_array($lower_key, ['requester_id', 'company_id', 'responder_id', 'priority', 'status', 'group_id', 'product_id', 'email_config_id'])) {
                $value = (string) $value;
            }

            // Map UI 'requester' to API 'email'
            if ($lower_key === 'requester' && !in_array('requester', $allowed_standard_lower)) {
                $formatted_payload['email'] = $value;
                continue;
            }

            // Freshdesk UI metadata refers to company as 'company', but API requires 'company_id'. 
            // We'll safely discard 'company' (string name) if it doesn't match standard, to prevent 400 errors.
            if ($lower_key === 'company' && !in_array('company', $allowed_standard_lower)) {
                continue;
            }
            
            // Map common metadata names
            if ($lower_key === 'ticket_type') $lower_key = 'type';

            if (in_array($lower_key, $allowed_standard_lower)) {
                $formatted_payload[$lower_key] = $value;
            } else {
                // If it's not a standard field, it must be a custom field
                $custom_fields[$key] = $value;
            }
        }

        if (!empty($custom_fields)) {
            $formatted_payload['custom_fields'] = $custom_fields;
        }

        // Set mandatory defaults if not provided to prevent 400
        if ($module === 'tickets') {
            if (empty($formatted_payload['subject'])) $formatted_payload['subject'] = 'New User Sync Ticket';
            if (empty($formatted_payload['description'])) $formatted_payload['description'] = 'Ticket generated automatically via User Sync.';
            if (empty($formatted_payload['priority'])) $formatted_payload['priority'] = 1; // 1 = Low
            if (empty($formatted_payload['status'])) $formatted_payload['status'] = 2; // 2 = Open
            if (empty($formatted_payload['email']) && empty($formatted_payload['requester_id'])) {
                $formatted_payload['email'] = 'guest@example.com'; 
            }
        } elseif ($module === 'contacts') {
            if (empty($formatted_payload['name']) && !empty($formatted_payload['email'])) {
                $formatted_payload['name'] = explode('@', $formatted_payload['email'])[0];
            } elseif (empty($formatted_payload['name'])) {
                $formatted_payload['name'] = 'Unknown Contact';
            }
        }

        $post_data  = json_encode($formatted_payload);
        // error_log("Freshdesk Sync Payload: " . $post_data, 3, SMACK_CCP_PLUGIN_PATH . 'debug_sync.log');

        $response = wp_remote_post($endpoint, [
            'headers' => [
                'Authorization' => $authHeader,
                'Content-Type'  => 'application/json',
            ],
            'body'    => $post_data,
            'timeout' => 20,
        ]);

        if (is_wp_error($response)) {
            return [
                'status'  => 'failed',
                'id'      => '',
                'message' => 'Freshdesk request failed: ' . $response->get_error_message(),
            ];
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return [
                'status'  => 'failed',
                'id'      => '',
                'message' => 'Freshdesk returned invalid JSON.',
                'response'=> $body,
            ];
        }

        if (($code !== 200 && $code !== 201) || empty($data)) {
            $errorMessage = $data['message'] ?? 'Unknown error while syncing data.';
            if (!empty($data['errors'])) {
                // Format the errors nicely
                $errorDetails = [];
                foreach ($data['errors'] as $error) {
                    $errorDetails[] = ($error['field'] ?? 'Field') . ': ' . ($error['message'] ?? 'Invalid');
                }
                $errorMessage .= ' [' . implode(', ', $errorDetails) . ']';
            }

            return [
                'status'  => 'failed',
                'id'      => '',
                'message' => $errorMessage . " (Status Code: $code)",
                'response'=> $data,
            ];
        }

        $record_id = $data['id'] ?? ($data['ticket_id'] ?? '');
return [
            'status'   => 'success',
            'id'       => $record_id,
            'message'  => "$module successfully synced to Freshdesk",
            'response' => $data,
        ];
    }

    
}