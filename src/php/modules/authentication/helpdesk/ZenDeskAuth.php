<?php
namespace SmackCoders\CCP;

if (! defined('ABSPATH')) {
    exit;
}

use WP_Error;

class ZenDeskAuth implements SmackAuthInterface
{

    private static $instance = null;

    private function __construct()
    {}

    public static function get_instance()
    {

        if (self::$instance === null) {

            self::$instance = new self();

        }

        return self::$instance;

    }

    private function normalize_domain($domain)
    {
        $domain = rtrim(trim($domain), '/');
        if (!empty($domain) && strpos($domain, '://') === false) {
             $domain = 'https://' . $domain . (strpos($domain, '.') === false ? '.zendesk.com' : '');
        }
        return $domain;
    }

    public function authenticate(array $credentials)
    {
        $domain = $this->normalize_domain($credentials['zendesk_domain_url'] ?? '');

        $email = trim($credentials['zendesk_username']);
        $apiToken = trim($credentials['zendesk_apikey']);

        if (empty($domain) || empty($email) || empty($apiToken)) {
            return new WP_Error('missing_zendesk_credentials', 'Domain, email, or API token is missing.');
        }

        $cleanEmail = str_replace('/token', '', $email);
        $authHeader = base64_encode("{$cleanEmail}/token:{$apiToken}");

        $response = wp_remote_get("{$domain}/api/v2/users/me.json", [
            'headers' => [
                'Authorization' => "Basic {$authHeader}",
                'Content-Type'  => 'application/json',
            ],
            'timeout' => 20,
            'sslverify' => false // Try disabling SSL verify temporarily for local testing
        ]);

        if (is_wp_error($response)) {
            return new WP_Error('zendesk_connection_error', 'Failed to connect to Zendesk: ' . $response->get_error_message() . ' (URL: ' . $domain . ')');
        }

        $status_code = wp_remote_retrieve_response_code($response);

        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ($status_code === 200 && isset($body['user'])) {
             if (strtolower($body['user']['email']) !== strtolower($cleanEmail)) {
                 // error_log("CCP DEBUG: Zendesk email mismatch. Config: $cleanEmail, API returned: " . $body['user']['email']);
             }
             return true;
        }

        return new WP_Error('zendesk_auth_failed', "Invalid Zendesk credentials or user info. Status code: {$status_code}");
    }

    /////////////////////////////////////////////////////////////////////////
    public function get_modules($credential_id)
    {

        global $wpdb;

        // Fetch credentials
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT credentials FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d",
            $credential_id
        ), ARRAY_A);

        if (! $row) {
            return new WP_Error('zendesk_credentials_not_found', 'No credentials found for the given ID.');
        }

        $credentials = json_decode($row['credentials'], true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error('zendesk_credentials_invalid', 'Invalid credentials JSON.');
        }

        $domain    = rtrim($credentials['zendesk_domain_url'] ?? '', '/');
        $email     = $credentials['zendesk_username'] ?? '';
        $api_token = $credentials['zendesk_apikey'] ?? '';

        if (empty($domain) || empty($email) || empty($api_token)) {
            return new WP_Error('missing_zendesk_credentials', 'Missing domain, username, or API token.');
        }

         // Step 2: Re Authenticate 
        $auth_result = $this->authenticate($credentials); // Ensure this works for Zen Desk

        if (is_wp_error($auth_result)) {
            return $auth_result;
        }

        $auth_header = base64_encode("{$email}/token:{$api_token}");

        // Test endpoint – We’ll ping the Ticket Fields API to verify auth works
        $test_endpoint = $domain . '/api/v2/ticket_fields.json';

        $response = wp_remote_get($test_endpoint, [
            'headers' => [
                'Authorization' => "Basic {$auth_header}",
                'Content-Type'  => 'application/json',
            ],
            'timeout' => 15,
        ]);
if (is_wp_error($response)) {
            return new WP_Error('zendesk_connection_error', 'Failed to connect to Zendesk: ' . $response->get_error_message());
        }

        $status_code = wp_remote_retrieve_response_code($response);

        if ($status_code !== 200) {
            $body = wp_remote_retrieve_body($response);
            $json = json_decode($body, true);

            $error_message = 'Zendesk API authentication failed. Status: ' . $status_code;

            if (!empty($json['error']) && !empty($json['description'])) {
                $error_message = sprintf(
                    'Zendesk Error [%s]: %s',
                    sanitize_text_field($json['error']),
                    sanitize_text_field($json['description'])
                );
            }

            return new WP_Error('zendesk_auth_failed', $error_message);
        }

        // Supported Zendesk modules (can be extended later)
        $modules = [
            ['api_name' => 'tickets', 'label' => 'Tickets'],
            ['api_name' => 'users', 'label' => 'Users'],
            ['api_name' => 'organizations', 'label' => 'Organizations'],
            ['api_name' => 'groups', 'label' => 'Groups'],
            ['api_name' => 'custom_fields', 'label' => 'Custom Fields (via Ticket Fields)'],
        ];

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

    public function get_default_fields($credential_id, $module)
    {
        global $wpdb;

        // Step 1: Retrieve credentials
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT credentials FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d",
            $credential_id
        ), ARRAY_A);

        if (! $row) {
            return new WP_Error('invalid_credential_id', 'No credentials found for the given ID.');
        }

        $credentials = json_decode($row['credentials'], true);

        $domain = rtrim($credentials['zendesk_domain_url'] ?? '', '/');
        if (!empty($domain) && strpos($domain, '://') === false) {
             $domain = 'https://' . $domain . (strpos($domain, '.') === false ? '.zendesk.com' : '');
        }
        $email    = $credentials['zendesk_username'] ?? '';
        $apiToken = $credentials['zendesk_apikey'] ?? '';

        if (empty($domain) || empty($email) || empty($apiToken)) {
            return new WP_Error('missing_zendesk_credentials', 'Domain, email, or API token is missing.');
        }

        // Step 2: Re Authenticate 
        $auth_result = $this->authenticate($credentials); 

        if (is_wp_error($auth_result)) {
            return $auth_result;
        }

        // Step 2: Determine endpoint based on module
        $endpoint = '';
        switch (strtolower($module)) {
            case 'tickets':
                $endpoint = $domain . '/api/v2/ticket_fields.json';
                break;
            case 'users':
                $endpoint = $domain . '/api/v2/user_fields.json';
                break;
            default:
                return new WP_Error('unsupported_module', 'Supported modules: tickets, users. Received: ' . $module);
        }

        // Step 3: Auth headers
        $authHeader = base64_encode("{$email}/token:{$apiToken}");

        $response = wp_remote_get($endpoint, [
            'headers' => [
                'Authorization' => "Basic {$authHeader}",
                'Content-Type'  => 'application/json',
            ],
            'timeout' => 20,
            'sslverify' => false
        ]);

        if (is_wp_error($response)) {
            return new WP_Error('zendesk_connection_error', 'Failed to connect to Zendesk: ' . $response->get_error_message() . ' (URL: ' . $endpoint . ')');
        }

        $status_code = wp_remote_retrieve_response_code($response);
        $body        = json_decode(wp_remote_retrieve_body($response), true);

        if ($status_code !== 200) {
            $body = wp_remote_retrieve_body($response);
            $json = json_decode($body, true);

            $error_message = 'Zendesk API authentication failed. Status: ' . $status_code;

            if (!empty($json['error']) && !empty($json['description'])) {
                $error_message = sprintf(
                    'Zendesk Error [%s]: %s',
                    sanitize_text_field($json['error']),
                    sanitize_text_field($json['description'])
                );
            }

            return new WP_Error('zendesk_auth_failed', $error_message);
        }

        // Validate API response
        $field_key = strtolower($module) === 'tickets' ? 'ticket_fields' : 'user_fields';

        if ($status_code !== 200 || ! isset($body[$field_key])) {
            return new WP_Error('zendesk_fetch_error', "Failed to fetch $module fields. Status: $status_code");
        }

        // Step 4: Parse fields
        $fields = [];

        foreach ($body[$field_key] as $field) {
            $fields[] = [
                'name'     => $field['title'] ?? '',
                'label'    => $field['title'] ?? '', 
                'type'     => $field['type'] ?? '',
                'required' => $field['required'] ?? false,
                'options'  => isset($field['custom_field_options']) ? array_column($field['custom_field_options'], 'value') : [],
            ];
        }

        // Manually add Requester field if it's the Tickets module
        if (strtolower($module) === 'tickets') {
            $fields[] = [
                'name'     => 'Requester',
                'label'    => 'Requester',
                'type'     => 'text',
                'required' => true,
                'options'  => [],
            ];
        }

        return $fields;
    }

    public function sync_data($credential_id, $module, array $crm_payload)
    {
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

        if (!$row) {
            return new WP_Error('invalid_credential_id', 'No credentials found for the given ID.');
        }

        $credentials = json_decode($row['credentials'], true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error('invalid_credentials_format', 'Stored credentials are not valid JSON.');
        }

        $domain   = $this->normalize_domain($credentials['zendesk_domain_url'] ?? '');
        $email    = $credentials['zendesk_username'] ?? '';
        $apiToken = $credentials['zendesk_apikey'] ?? '';

        if (empty($domain) || empty($email) || empty($apiToken)) {
            return new WP_Error('missing_zendesk_credentials', 'Domain, email, or API token is missing.');
        }

        // Step 2: Authenticate (if needed)
        $auth_result = $this->authenticate($credentials);

        if (is_wp_error($auth_result)) {
            return $auth_result;
        }

        // Step 3: Handle the module operation
        if (strtolower($module) === 'tickets') {
            // Normalize payload keys for easier matching (handle "Subject" vs "subject")
            $normalized_payload = [];
            foreach ($crm_payload as $key => $value) {
                $normalized_payload[strtolower($key)] = $value;
            }

            $operation = $normalized_payload['operation'] ?? 'create'; // 'create' or 'update'
            unset($normalized_payload['operation']);

            if ($operation === 'create') {
                $response = $this->create_ticket($domain, $email, $apiToken, $normalized_payload);
            } elseif ($operation === 'update') {
                $response = $this->update_ticket($domain, $email, $apiToken, $normalized_payload);
            } else {
                return new WP_Error('invalid_operation', 'Invalid operation. Must be create or update.');
            }
        } else {
            return new WP_Error('unsupported_module', 'Currently, only Tickets module is supported.');
        }

        // Step 4: Format and return response
        if (is_wp_error($response)) {
            return $response;
        }

        // Assuming $response contains the ticket info with an 'id' key
        $ticket_id = $response['id'] ?? '';

        return [
            'status'   => 'success',
            'id'       => $ticket_id,
            'message'  => "Zendesk ticket {$operation}d successfully",
            'response' => $response,
        ];
    }


    // Function to create a new ticket
    private function create_ticket($domain, $email, $apiToken, $crm_payload)
    {
        $endpoint = $domain . '/api/v2/tickets.json';

        // Build the payload for creating a ticket
        // Zendesk requires 'comment' with 'body' instead of 'description' on creation
        $ticket_body = [
            'subject'       => $crm_payload['subject'] ?? 'No Subject',
            'comment'       => [
                'body' => !empty($crm_payload['description']) ? $crm_payload['description'] : (!empty($crm_payload['comment']) ? $crm_payload['comment'] : 'Synced from WordPress User')
            ],
            'priority'      => $crm_payload['priority'] ?? 'normal',
            'status'        => $crm_payload['status'] ?? 'new',
            'tags'          => $crm_payload['tags'] ?? [],
            'custom_fields' => $crm_payload['custom_fields'] ?? [],
        ];

        // Add requester if provided (handle field names like 'requester' or 'email')
        $requester_val = $crm_payload['requester'] ?? ($crm_payload['email'] ?? '');
        if (!empty($requester_val)) {
            $ticket_body['requester'] = is_array($requester_val) ? $requester_val : ['email' => $requester_val];
        }

        // Add assignee if provided (handle 'assignee' alias)
        $assignee_val = $crm_payload['assignee_id'] ?? ($crm_payload['assignee'] ?? '');
        if (!empty($assignee_val)) {
            // If it contains @, it's an email, if numeric it's an ID
            if (is_numeric($assignee_val)) {
                $ticket_body['assignee_id'] = (int)$assignee_val;
            } else {
                // Zendesk creation API doesn't support assignee by email directly, 
                // but we can try setting it as requester if we have nothing else.
                if (empty($ticket_body['requester']) && strpos($assignee_val, '@') !== false) {
                     $ticket_body['requester'] = ['email' => $assignee_val];
                }
            }
        }

        // External ID for tracking
        if (!empty($crm_payload['external_id'])) {
            $ticket_body['external_id'] = $crm_payload['external_id'];
        }

        $ticket_data = ['ticket' => $ticket_body];

        // Auth header
        $authHeader = base64_encode("{$email}/token:{$apiToken}");

        // Send the request to create the ticket
        $response = wp_remote_post($endpoint, [
            'headers' => [
                'Authorization' => "Basic {$authHeader}",
                'Content-Type'  => 'application/json',
            ],
            'body'    => json_encode($ticket_data),
            'timeout' => 15,
        ]);

        if (is_wp_error($response)) {
            return new WP_Error('zendesk_create_ticket_error', 'Failed to create ticket: ' . $response->get_error_message());
        }

        $status_code = wp_remote_retrieve_response_code($response);
        $body        = json_decode(wp_remote_retrieve_body($response), true);

        if ($status_code < 200 || $status_code >= 300) {
            $error_type = $body['error'] ?? 'Unknown Error';
            $error_desc = $body['description'] ?? 'Record validation errors';
            
            $details_msg = "";
            if (isset($body['details']) && is_array($body['details'])) {
                foreach ($body['details'] as $field => $errors) {
                    if (is_array($errors)) {
                        foreach ($errors as $err) {
                            $details_msg .= " | " . ($err['description'] ?? "Field: $field");
                        }
                    }
                }
            }
            
            $final_message = $error_desc . $details_msg;
            return new WP_Error('zendesk_create_failed', "Zendesk Error [$error_type]: $final_message");
        }

        if (! isset($body['ticket'])) {
            return new WP_Error('zendesk_create_ticket_failed', 'Error creating ticket. Status: ' . $status_code);
        }

        return $body['ticket'];
    }

    // Function to update an existing ticket
    private function update_ticket($domain, $email, $apiToken, $crm_payload)
    {
        $ticket_id = $crm_payload['ticket_id'] ?? null;

        if (empty($ticket_id)) {
            return new WP_Error('missing_ticket_id', 'Ticket ID is required for updating.');
        }

        $endpoint = $domain . "/api/v2/tickets/{$ticket_id}.json";

        // Build the payload for updating the ticket
        $ticket_data = [
            'ticket' => [
                'subject'       => $crm_payload['subject'] ?? 'No Subject',
                'description'   => $crm_payload['description'] ?? 'No Description',
                'priority'      => $crm_payload['priority'] ?? 'normal', // Normal, High, Urgent, Low
                'status'        => $crm_payload['status'] ?? 'new',      // New, Open, Pending, Solved
                'tags'          => $crm_payload['tags'] ?? [],
                'custom_fields' => $crm_payload['custom_fields'] ?? [],
            ],
        ];

        // Auth header
        $authHeader = base64_encode("{$email}/token:{$apiToken}");

        // Send the request to update the ticket
        $response = wp_remote_put($endpoint, [
            'headers' => [
                'Authorization' => "Basic {$authHeader}",
                'Content-Type'  => 'application/json',
            ],
            'body'    => json_encode($ticket_data),
            'timeout' => 15,
        ]);

        if (is_wp_error($response)) {
            return new WP_Error('zendesk_update_ticket_error', 'Failed to update ticket: ' . $response->get_error_message());
        }

        $status_code = wp_remote_retrieve_response_code($response);

        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ($status_code !== 200) {
            $body = wp_remote_retrieve_body($response);
            $json = json_decode($body, true);

            $error_message = 'Zendesk API authentication failed. Status: ' . $status_code;

            if (!empty($json['error']) && !empty($json['description'])) {
                $error_message = sprintf(
                    'Zendesk Error [%s]: %s',
                    sanitize_text_field($json['error']),
                    sanitize_text_field($json['description'])
                );
            }

            return new WP_Error('zendesk_auth_failed', $error_message);
        }
if ($status_code !== 200 || ! isset($body['ticket'])) {
            return new WP_Error('zendesk_update_ticket_failed', 'Error updating ticket. Status: ' . $status_code);
        }

        return $body['ticket'];
    }

}
