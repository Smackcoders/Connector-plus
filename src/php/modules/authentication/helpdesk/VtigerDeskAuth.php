<?php

namespace SmackCoders\CCP;

if (!defined('ABSPATH')) {
    exit;
}

use WP_Error;

class VtigerDeskAuth implements SmackAuthInterface {

    private static $instance = null;

    private function __construct() {}

    public static function get_instance() {

        if (self::$instance === null) {

            self::$instance = new self();

        }

        return self::$instance;

    }

    public function authenticate(array $credentials) {

        $domain = rtrim($credentials['vtiger_domain_url'], '/');
      
        $username = $credentials['vtiger_username'];
       
        $accesskey = $credentials['vtiger_accesskey'];
    
        if (empty($domain) || empty($username) || empty($accesskey)) {
       
            return new WP_Error('missing_vtiger_credentials', 'Domain, username, or access key is missing.');
       
        }
$challengeUrl = "{$domain}/webservice.php?operation=getchallenge&username={$username}";
$response = wp_remote_get($challengeUrl);
    
        if (is_wp_error($response)) {
         
            return new WP_Error('vtiger_connection_error', 'Unable to connect to Vtiger.');
      
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
if (!$body || $body['success'] !== true) {
        
            return new WP_Error('vtiger_auth_error', 'Failed to retrieve challenge token from Vtiger.');
       
        }
    
        $token = $body['result']['token'];
$generatedKey = md5($token . $accesskey);
$loginUrl = "{$domain}/webservice.php";
$loginResponse = wp_remote_post($loginUrl, [
           
            'body' => [
                'operation' => 'login',
                'username' => $username,
                'accessKey' => $generatedKey
            ]

        ]);
        
        if (is_wp_error($loginResponse)) {
          
            return new WP_Error('vtiger_login_error', 'Login request failed.');
      
        }
    
        $loginBody = json_decode(wp_remote_retrieve_body($loginResponse), true);
if (!$loginBody || $loginBody['success'] !== true) {
            
            return new WP_Error('vtiger_login_failed', 'Login to Vtiger failed. Please check your credentials.');
      
        }
        
        $sessionName = $loginBody['result']['sessionName'];
     
        $userId = $loginBody['result']['userId'];
        
        return [
            'session_name' => $sessionName,
            'user_id' => $userId
        ];
        
    }

    //////////////////////////////////////////////////////////////////////////////

    public function get_modules($credential_id) {
        global $wpdb;

        // Step 1: Fetch credentials
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT credentials FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d",
            $credential_id
        ), ARRAY_A);

        if (empty($row)) {
            return new WP_Error('vtigerdesk_credentials_not_found', 'Credential not found.');
        }

        $credentials = json_decode($row['credentials'], true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error('vtigerdesk_credentials_invalid', 'Invalid credential format.');
        }

        $domain    = rtrim($credentials['vtiger_domain_url'] ?? '', '/');
        $username  = $credentials['vtiger_username'] ?? '';
        $accesskey = $credentials['vtiger_accesskey'] ?? '';

        if (empty($domain) || empty($username) || empty($accesskey)) {
            return new WP_Error('vtigerdesk_credentials_incomplete', 'Missing domain, username, or access key.');
        }

        // Step 2: Authenticate to get sessionName
        $auth_result = $this->authenticate($credentials); // Ensure this works for Vtiger Desk

        if (is_wp_error($auth_result)) {
            return $auth_result;
        }

        $session_name = $auth_result['session_name'];

        // Step 3: Fetch available modules via listtypes
        $url = "{$domain}/webservice.php?operation=listtypes&sessionName={$session_name}";

        $response = wp_remote_get($url, ['timeout' => 15]);

        if (is_wp_error($response)) {
            return new WP_Error('vtigerdesk_listtypes_failed', 'Vtiger Desk request failed: ' . $response->get_error_message());
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if ($code !== 200 || empty($data['success']) || empty($data['result']['types'])) {
            $error_message = $data['error']['message'] ?? 'Failed to retrieve module list.';
            return new WP_Error('vtigerdesk_fetch_modules_failed', $error_message);
        }

        $modules = [];

        foreach ($data['result']['types'] as $module) {
            $modules[] = [
                'api_name' => $module,
                'label'    => $module, // Vtiger Desk may not return separate labels
            ];
        }

        if (empty($modules)) {
            return new \WP_Error('no_modules', 'No valid modules found.');
        }

        $filtered_modules = array_filter($modules, function($module) {
            return in_array(strtolower($module['api_name']), ['helpdesk', 'cases']);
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
    
        $domain = rtrim($credentials['vtiger_domain_url'] ?? '', '/');
        $username = $credentials['vtiger_username'] ?? '';
        $accesskey = $credentials['vtiger_accesskey'] ?? '';
    
        if (empty($domain) || empty($username) || empty($accesskey)) {
            return new WP_Error('vtiger_credentials_incomplete', 'Missing credentials.');
        }
    
        // 🔐 Re-authenticate to get a valid session
        $auth_result = $this->authenticate($credentials);
    
        if (is_wp_error($auth_result)) {
            return $auth_result;
        }
    
        $session_name = $auth_result['session_name'];
$url = "{$domain}/webservice.php";

        // 🔹 Step 1: Validate if module exists using listtypes
        $listtypes_response = wp_remote_get($url, [
            'body' => [
                'operation' => 'listtypes',
                'sessionName' => $session_name
            ],
            'timeout' => 10
        ]);

        if (is_wp_error($listtypes_response)) {
            return new WP_Error('vtiger_listtypes_failed', 'Failed to get module list.');
        }
    
        $listtypes_body = json_decode(wp_remote_retrieve_body($listtypes_response), true);
if (!$listtypes_body || $listtypes_body['success'] !== true) {
            return new WP_Error('vtiger_listtypes_error', 'Error in module list response.');
        }

        $valid_modules = array_map('strtolower', $listtypes_body['result']['types'] ?? []);
        
        // Map frontend module names to available Vtiger API names
        if (strtolower($module) === 'tickets' || strtolower($module) === 'cases') {
            if (in_array('helpdesk', $valid_modules, true)) {
                $module = 'HelpDesk';
            } elseif (in_array('cases', $valid_modules, true)) {
                $module = 'Cases';
            }
        }

        if (!in_array(strtolower($module), $valid_modules, true)) {
            return new WP_Error('vtiger_module_invalid', "Module '$module' is not accessible or does not exist.");
        }
    
        $describe_response = wp_remote_get($url, [
            'body' => [
                'operation' => 'describe',
                'sessionName' => $session_name,
                'elementType' => $module // Keep original for API call but check existence case-insensitively
            ],
            'timeout' => 20
        ]);
    
        if (is_wp_error($describe_response)) {
            return new WP_Error('vtiger_describe_failed', 'Failed to fetch module metadata.');
        }
        
        $describe_body = json_decode(wp_remote_retrieve_body($describe_response), true);
if (!$describe_body || $describe_body['success'] !== true) {
            return new WP_Error('vtiger_describe_error', 'Error in describe response.');
        }

        $fields = [];

        if (!empty($describe_body['result']['fields'])) {
            foreach ($describe_body['result']['fields'] as $field) {
                $fields[] = [
                    'name'     => $field['name'] ?? '',
                    'type'     => $field['type']['name'] ?? '',
                    'label'    => $field['label'] ?? '',
                    'mandatory'=> !empty($field['mandatory']) ? true : false,
                ];
            }
        }
        
        // --- Add Virtual Field for Email (Contact Lookup) ---
        $fields[] = [
            'name'      => 'wp_user_email',
            'type'      => 'string',
            'label'     => 'Email Address (for Contact lookup)',
            'mandatory' => true, // Make it mandatory in UI to encourage mapping
        ];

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

            $domain    = rtrim($credentials['vtiger_domain_url'] ?? '', '/');
            $username  = $credentials['vtiger_username'] ?? '';
            $accesskey = $credentials['vtiger_accesskey'] ?? '';

            if (empty($domain) || empty($username) || empty($accesskey)) {
                return [
                    'status'  => 'failed',
                    'id'      => '',
                    'message' => 'Missing credentials.',
                ];
            }

            // 🔐 Re-authenticate to get a valid session
            $auth_result = $this->authenticate($credentials);

            if (is_wp_error($auth_result)) {
                return [
                    'status'  => 'failed',
                    'id'      => '',
                    'message' => $auth_result->get_error_message(),
                ];
            }

            $session_name = $auth_result['session_name'];
            $url          = "{$domain}/webservice.php";

            // Step 2: Validate module
            // Map frontend module names to Vtiger API names based on valid listtypes or assume Cases for newer
            // Since we don't fetch listtypes in sync_data to save API calls, we evaluate them against allowed list.
            if (strtolower($module) === 'tickets' || strtolower($module) === 'cases' || strtolower($module) === 'helpdesk') {
                $valid_modules = ['HelpDesk', 'Users', 'Cases']; 
                // Default to Cases if explicitly passed, else leave it for HelpDesk
                $module = (strtolower($module) === 'cases') ? 'Cases' : 'HelpDesk';
                
                // Note: The UI mapping creates payload, so we assume if Cases was loaded, CRM uses Cases.
                // Re-fetch listtypes to be safe about which one to create
                $listtypes_response = wp_remote_get($url, [
                    'body' => [
                        'operation' => 'listtypes',
                        'sessionName' => $session_name
                    ],
                    'timeout' => 10
                ]);
                $listtypes_body = json_decode(wp_remote_retrieve_body($listtypes_response), true);
                $available_modules = array_map('strtolower', $listtypes_body['result']['types'] ?? []);
                
                if (in_array('cases', $available_modules, true)) {
                    $module = 'Cases';
                } elseif (in_array('helpdesk', $available_modules, true)) {
                    $module = 'HelpDesk';
                }
            }

            $valid_modules = ['HelpDesk', 'Users', 'Cases']; 
            if (!in_array($module, $valid_modules, true)) {
                return [
                    'status'  => 'failed',
                    'id'      => '',
                    'message' => "Module '$module' is not supported or does not exist in Desk.",
                ];
            }

            // Step 3: Handle operations based on module
            if ($module === 'HelpDesk' || $module === 'Cases') {
                $operation = $crm_payload['operation'] ?? 'create';
                unset($crm_payload['operation']);

                if ($operation === 'create') {
                    // --- Mandatory Field Handling for Cases ---
                    if ($module === 'Cases') {
                        // 1. Fallback for title/description (labeled Summary)
                        if (empty($crm_payload['title']) && !empty($crm_payload['description'])) {
                            $crm_payload['title'] = wp_trim_words($crm_payload['description'], 10);
                        } elseif (empty($crm_payload['description']) && !empty($crm_payload['title'])) {
                            $crm_payload['description'] = $crm_payload['title'];
                        }

                        // 2. Default Picklist Values
                        if (empty($crm_payload['casestatus'])) {
                            $crm_payload['casestatus'] = 'New';
                        }
                        if (empty($crm_payload['casepriority'])) {
                            $crm_payload['casepriority'] = 'Medium';
                        }

                        // 3. Contact Lookup if contact_id is missing
                        if (empty($crm_payload['contact_id'])) {
                            // Try to find email in crm_payload first (from our virtual field or other mapped field)
                            $email = $crm_payload['wp_user_email'] ?? ($crm_payload['customer_email'] ?? '');
                            if (!$email) {
                                foreach ($crm_payload as $key => $value) {
                                    if (is_string($value) && is_email($value)) {
                                        $email = $value;
                                        break;
                                    }
                                }
                            }

                            if ($email) {
                                $contact_id = $this->get_contact_id_by_email($session_name, $url, $email);
                                if (!$contact_id) {
                                    // Contact doesn't exist, CREATE IT!
                                    $contact_name = $crm_payload['title'] ?? 'WP User';
                                    $contact_id = $this->create_contact($session_name, $url, $email, $contact_name);
                                }

                                if ($contact_id) {
                                    $crm_payload['contact_id'] = $contact_id;
                                }
                            }

                            // ULTIMATE FALLBACK: If still no contact_id, use a default contact
                            if (empty($crm_payload['contact_id'])) {
                                $default_contact_id = $this->get_contact_id_by_email($session_name, $url, 'default_sync_contact@wordpress.com');
                                if (!$default_contact_id) {
                                    $default_contact_id = $this->create_contact($session_name, $url, 'default_sync_contact@wordpress.com', 'WP Default Contact');
                                }
                                if ($default_contact_id) {
                                    $crm_payload['contact_id'] = $default_contact_id;
                                }
                            }
                        }

                        // Cleanup virtual field before sending to Vtiger
                        unset($crm_payload['wp_user_email']);

                        // Final check: Vtiger strict requirement for title/description
                        if (empty($crm_payload['title'])) {
                            $crm_payload['title'] = 'WP User Sync Ticket';
                        }
                        if (empty($crm_payload['description'])) {
                            $crm_payload['description'] = 'Automatic ticket created from WP User Sync.';
                        }
                    }

                    $response = $this->create_ticket($session_name, $crm_payload, $url, $module);
                } else {
                    $response = $this->update_ticket($session_name, $crm_payload, $url, $module);
                }
            } elseif ($module === 'Users') {
                $response = $this->sync_user($session_name, $crm_payload, $url);
            } else {
                return [
                    'status'  => 'failed',
                    'id'      => '',
                    'message' => 'Invalid Desk module.',
                ];
            }

            // Step 4: Format the response
            if (is_wp_error($response)) {
                return [
                    'status'  => 'failed',
                    'id'      => '',
                    'message' => $response->get_error_message(),
                ];
            }

            // Assuming your response from create_ticket/update_ticket/sync_user returns the created/updated record with 'id'
            $record_id = $response['id'] ?? '';

            return [
                'status'   => 'success',
                'id'       => $record_id,
                'message'  => "$module successfully synced with Vtiger Desk",
                'response' => $response,
            ];
        }

    // Helper function to create a new Ticket in HelpDesk/Cases
    private function create_ticket($session_name, $crm_payload, $url, $module_name = 'HelpDesk') {
        $create_response = wp_remote_post($url, [
            'body' => [
                'operation'   => 'create',
                'sessionName' => $session_name,
                'elementType' => $module_name,
                'element'     => json_encode($crm_payload),
            ],
            'timeout' => 20
        ]);
        
        if (is_wp_error($create_response)) {
            return new WP_Error('vtiger_create_failed', 'Failed to create ticket in Vtiger Desk.');
        }
        
        $create_body = json_decode(wp_remote_retrieve_body($create_response), true);
        if (!$create_body || $create_body['success'] !== true) {
            $api_error = $create_body['error']['message'] ?? 'Unknown Error';
            return new WP_Error('vtiger_create_error', 'Error in creating ticket: ' . $api_error);
        }
    
        return $create_body['result'] ?? [];
    }

    // Helper function to update an existing Ticket in HelpDesk/Cases
    private function update_ticket($session_name, $crm_payload, $url, $module_name = 'HelpDesk') {
        $update_response = wp_remote_post($url, [
            'body' => [
                'operation'   => 'update',
                'sessionName' => $session_name,
                'elementType' => $module_name,
                'element'     => json_encode($crm_payload),
            ],
            'timeout' => 20
        ]);
        
        if (is_wp_error($update_response)) {
            return new WP_Error('vtiger_update_failed', 'Failed to update ticket in Vtiger Desk.');
        }

        $update_body = json_decode(wp_remote_retrieve_body($update_response), true);
    
        if (!$update_body || $update_body['success'] !== true) {
            $api_error = $update_body['error']['message'] ?? 'Unknown Error';
            return new WP_Error('vtiger_update_error', 'Error in updating ticket: ' . $api_error);
        }
    
        return $update_body['result'] ?? [];
    }

    // Helper function to sync a user (e.g., Customer) in Desk
    private function sync_user($session_name, $crm_payload, $url) {
        $user_response = wp_remote_post($url, [
            'body' => [
                'operation'   => 'create',
                'sessionName' => $session_name,
                'elementType' => 'Users', // Users module for customer/user sync
                'element'     => json_encode($crm_payload),
            ],
            'timeout' => 20
        ]);
    
        if (is_wp_error($user_response)) {
            return new WP_Error('vtiger_user_sync_failed', 'Failed to sync user in Vtiger Desk.');
        }
    
        $user_body = json_decode(wp_remote_retrieve_body($user_response), true);
    
        if (!$user_body || $user_body['success'] !== true) {
            $api_error = $user_body['error']['message'] ?? 'Unknown Error';
            return new WP_Error('vtiger_user_sync_error', 'Error in syncing user: ' . $api_error);
        }
    
        return $user_body['result'] ?? [];
    }

    // Helper to find a Vtiger Contact ID by email address
    private function get_contact_id_by_email($session_name, $url, $email) {
        $query = "SELECT id FROM Contacts WHERE email = '$email' LIMIT 1;";
        $response = wp_remote_get($url . '?operation=query&sessionName=' . $session_name . '&query=' . urlencode($query));
        
        if (is_wp_error($response)) {
            return false;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        if ($body['success'] && !empty($body['result'])) {
            return $body['result'][0]['id'] ?? false;
        }

        return false;
    }

    // Helper to create a new Contact in Vtiger
    private function create_contact($session_name, $url, $email, $name) {
        $contact_element = [
            'lastname' => $name,
            'email' => $email
        ];
        
        $response = wp_remote_post($url, [
            'body' => [
                'operation'   => 'create',
                'sessionName' => $session_name,
                'elementType' => 'Contacts',
                'element'     => json_encode($contact_element),
            ],
            'timeout' => 20
        ]);

        if (is_wp_error($response)) {
            return false;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        if ($body['success'] && !empty($body['result'])) {
            return $body['result']['id'] ?? false;
        }

        return false;
    }
}