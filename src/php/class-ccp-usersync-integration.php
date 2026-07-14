<?php

namespace SmackCoders\CCP;

if (!defined('ABSPATH')) {
    exit;
}

class SmackUserSyncIntegration {
    private static $instance = null;
    private $current_url = '';
    private $cookie_value = '';
    private $debug_mode = true; // Toggle for logging

    private function __construct() {
        $this->cookie_value = '';
        $this->current_url = \esc_url_raw(isset($_SERVER['HTTP_HOST'], $_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['HTTP_HOST']) . wp_unslash($_SERVER['REQUEST_URI']) : '');

        // User sync hooks
        \add_action('user_register', [$this, 'sync_user_on_register']);
        \add_action('profile_update', [$this, 'sync_user_on_update'], 10, 2);
        \add_action('set_user_role', [$this, 'sync_user_role_change'], 10, 3);

        // AJAX actions for manual sync and tracking history
        \add_action('wp_ajax_ccp_manual_user_sync', [$this, 'manual_sync_users']);
        \add_action('wp_ajax_nopriv_ccp_manual_user_sync', [$this, 'manual_sync_users']);
        \add_action('wp_ajax_ccp_user_tracking_history', [$this, 'user_tracking_history']);
        \add_action('wp_ajax_nopriv_ccp_user_tracking_history', [$this, 'user_tracking_history']);

        // Nonce AJAX actions
        \add_action('wp_ajax_smack_ccp_handle_usersync_mapping_save', [$this, 'smack_ccp_handle_usersync_mapping_save']);
        \add_action('wp_ajax_nopriv_smack_ccp_handle_usersync_mapping_save', [$this, 'smack_ccp_handle_usersync_mapping_save']);

        \add_action('wp_ajax_smack_ccp_get_usersync_mapping', [$this, 'smack_ccp_get_usersync_mapping']);
        \add_action('wp_ajax_nopriv_smack_ccp_get_usersync_mapping', [$this, 'smack_ccp_get_usersync_mapping']);

        \add_action('wp_ajax_smack_ccp_get_wp_user_fields', [$this, 'smack_ccp_get_wp_user_fields']);
        \add_action('wp_ajax_nopriv_smack_ccp_get_wp_user_fields', [$this, 'smack_ccp_get_wp_user_fields']);

        \add_action('wp_ajax_get_nonce', function () {
            \wp_send_json_success(['nonce' => \wp_create_nonce('smack-ccp-nonce')]);
        });
        
        // Sync settings AJAX actions
        \add_action('wp_ajax_smack_ccp_get_sync_settings', [$this, 'get_sync_settings']);
        \add_action('wp_ajax_smack_ccp_save_sync_settings', [$this, 'save_sync_settings']);

        // Register table creation on plugin activation
        \register_activation_hook(\plugin_basename(__FILE__), [$this, 'create_session_table']);
    }

    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function create_session_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ccp_maintain_session';
        $charset_collate = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE $table_name (
            session_id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            session_key VARCHAR(255) NOT NULL,
            user_id VARCHAR(255) NOT NULL,
            session_value TEXT,
            session_expiry BIGINT(20) NOT NULL,
            PRIMARY KEY (session_id)
        ) $charset_collate;";
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
        if ($wpdb->last_error) {
}
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_name)) == $table_name) {
            // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            if ($this->debug_mode) {
}
        } else {
}
    }

    public function enqueue_scripts() {
        if ($this->debug_mode) {
}
        wp_enqueue_script('ajax-script', SMACK_CCP_PLUGIN_ASSETS_URL . 'js/user_tracking.js', ['jquery'], SMACK_CCP_PLUGIN_VERSION, true);
        wp_localize_script('ajax-script', 'my_ajax_object', ['ajax_url' => admin_url('admin-ajax.php')]);
    }

    public function get_session_id($session_key) {
        if ($this->debug_mode) {
}
        global $wpdb;
        $table_name = $wpdb->prefix . 'ccp_maintain_session';
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_name)) != $table_name) {
            $this->create_session_table();
            if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_name)) != $table_name) {
                // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                return null;
            }
        }
        $session_key = sanitize_text_field($session_key);
        if (empty($session_key)) {
return null;
        }
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedIdentifierPlaceholder -- Custom table query; %i requires WP 6.2+.
        $get_session_id = $wpdb->get_results($wpdb->prepare("SELECT * FROM %i WHERE session_key = %s", $table_name, $session_key));
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        if ($wpdb->last_error) {
return null;
        }
        return !empty($get_session_id) ? (string) $get_session_id[0]->session_id : '0';
    }

    public function ip_details($IPAddress) {
        if ($this->debug_mode) {
}
        $json = @file_get_contents("http://ipinfo.io/{$IPAddress}");
        return $json ? json_decode($json) : null;
    }

    public function set_session_key($sess_key) {
        if ($this->debug_mode) {
}
        $sess_key = sanitize_text_field($sess_key);
        setcookie('ccp_customer_cookie_key', $sess_key, time() + (86400 * 2), '/', '', false, true);
    }

    public function get_session_key() {
        if ($this->debug_mode) {
}
        return isset($_COOKIE['ccp_customer_cookie_key']) ? sanitize_text_field(wp_unslash($_COOKIE['ccp_customer_cookie_key'])) : '';
    }

    public function generate_customer_id($generate_unique_key = true) {
        if ($this->debug_mode) {
}
        if ($generate_unique_key && \is_user_logged_in()) {
            return (string) \get_current_user_id();
        }
        try {
            return md5(bin2hex(random_bytes(32)));
        } catch (Exception $e) {
return md5(uniqid(wp_rand(), true));
        }
    }

public function convert_guest($user_name, $user_email) {
    if ($this->debug_mode) {
}
    if (!email_exists($user_email)) {
        $password = wp_generate_password(12, true);
        $user_id = wp_create_user($user_email, $password, $user_email);
        if (is_wp_error($user_id)) {
return;
        }
// Sync the new user to CRMs
        $this->sync_user_data($user_id, 'guest_conversion');
        // Update session with new user ID
        global $wpdb;
        $session_key = $this->get_session_key();
        if ($session_key) {
            $table_name = $wpdb->prefix . 'ccp_maintain_session';
            // phpcs:ignore
            $updated = $wpdb->update(
                $table_name,
                ['user_id' => (string) $user_id],
                ['session_key' => $session_key],
                ['%s'],
                ['%s']
            );
            if ($updated === false) {
}
        }
    }
}

    public function user_tracking_history() {
        \check_ajax_referer('smack-ccp-nonce', 'securekey');

        if ($this->debug_mode) {
}

        global $wpdb;
        $ccp_global = [];
        $table_name = $wpdb->prefix . 'ccp_maintain_session';
        // Ensure table exists before proceeding
        // phpcs:ignore
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
            $this->create_session_table();
            // phpcs:ignore
            if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
wp_send_json_error(['message' => 'Database table missing']);
                return;
            }
        }

        // Get email from POST for guest
        $email_set = [];
        if (!empty($_POST)) {
            foreach ($_POST as $post_key => $post_val) {
                $email_pattern = '/[a-z\d._%+-]+@[a-z\d.-]+\.[a-z]{2,4}\b/i';
                if (is_string($post_val) && preg_match($email_pattern, sanitize_text_field($post_val), $match)) {
                    $email_set[] = sanitize_email($post_val);
                }
            }
        }
        $guest_email = !empty($email_set) ? $email_set[0] : '';
        if (!isset($_COOKIE['ccp_guest_email']) && $guest_email) {
            setcookie('ccp_guest_email', $guest_email, time() + (86400 * 2), '/', '', false, true);
            $_COOKIE['ccp_guest_email'] = $guest_email;
        } elseif (isset($_COOKIE['ccp_guest_email'])) {
            $guest_email = sanitize_email(wp_unslash($_COOKIE['ccp_guest_email']));
        }

        // Generate or get unique key
        $unique_key = '';
        if (isset($_COOKIE['ccp_unique_key']) && is_string($_COOKIE['ccp_unique_key']) && !empty($_COOKIE['ccp_unique_key'])) {
            $unique_key = preg_replace('/[^A-Za-z0-9\-]/', '', sanitize_text_field(wp_unslash($_COOKIE['ccp_unique_key'])));
        }
        if (empty($unique_key)) {
            $unique_key = $this->generate_customer_id(false);
            setcookie('ccp_unique_key', $unique_key, time() + (3600 * 48), '/', '', false, true);
            $_COOKIE['ccp_unique_key'] = $unique_key;
        }

        // Generate or get customer cookie key
        if (!isset($_COOKIE['ccp_customer_cookie_key']) || empty($_COOKIE['ccp_customer_cookie_key'])) {
            $cust_id = $this->generate_customer_id();
            setcookie('ccp_customer_cookie_key', $cust_id, time() + (3600 * 48), '/', '', false, true);
            $_COOKIE['ccp_customer_cookie_key'] = $cust_id;
            $temp_session_key = $cust_id;
        } else {
            $temp_session_key = $this->get_session_key();
            if (is_user_logged_in()) {
                $temp_session_key = (string) get_current_user_id();
                setcookie('ccp_customer_cookie_key', $temp_session_key, time() + (3600 * 48), '/', '', false, true);
                $_COOKIE['ccp_customer_cookie_key'] = $temp_session_key;
            } elseif (strlen($temp_session_key) < 30) {
                $cust_id = $this->generate_customer_id();
                setcookie('ccp_customer_cookie_key', $cust_id, time() + (3600 * 48), '/', '', false, true);
                $_COOKIE['ccp_customer_cookie_key'] = $cust_id;
                $temp_session_key = $cust_id;
            }
        }

        // Get user ID
        $user_id = is_user_logged_in() ? (string) get_current_user_id() : 'guest';

        // Update or insert session
        if (!empty($temp_session_key) && is_string($temp_session_key)) {
            $session_id = $this->get_session_id($temp_session_key);
            try {
                if ($session_id !== '0' && $session_id !== null) {
                    // phpcs:ignore
                    $result = $wpdb->update(
                        $table_name,
                        [
                            'session_key' => $temp_session_key,
                            'user_id' => $user_id,
                            'session_value' => $this->cookie_value ?: '',
                            'session_expiry' => time() + 3600 * 48
                        ],
                        ['session_id' => $session_id],
                        ['%s', '%s', '%s', '%d'],
                        ['%d']
                    );
                    if ($wpdb->last_error) {
}
                } else {
                    // phpcs:ignore
                    $result = $wpdb->insert(
                        $table_name,
                        [
                            'session_key' => $temp_session_key,
                            'user_id' => $user_id,
                            'session_value' => $this->cookie_value ?: '',
                            'session_expiry' => time() + 3600 * 48
                        ],
                        ['%s', '%s', '%s', '%d']
                    );
                    if ($wpdb->last_error) {
}
                }
            } catch (Exception $e) {
}
        } else {
            if ($this->debug_mode) {
}
        }

        // Get visitor location
        $myPublicIP = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : 'unknown';
        $details = $this->ip_details($myPublicIP);
        $city = isset($details->city) ? sanitize_text_field($details->city) : '';
        $country = isset($details->country) ? sanitize_text_field($details->country) : '';
        $country_name = !empty($city) && !empty($country) ? "$city, $country" : '--';

        // URL and page details
        $site_url = str_replace(wp_parse_url(site_url(), PHP_URL_SCHEME) . '://', '', site_url());
        $request_uri = isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : '';
        $post_id = url_to_postid($site_url . $request_uri);
        $page_title = get_the_title($post_id) ?: 'Unknown';
        if (preg_match("/my-account/", $this->current_url)) {
            $page_title = "My-account";
        }

        // User details
        $current_user = wp_get_current_user();
        $user_roles = is_user_logged_in() ? (array) $current_user->roles : [];
        if (is_user_logged_in()) {
            $user_id = (string) $current_user->ID;
            $user_email = sanitize_email($current_user->user_email ?: '');
            $user_name = sanitize_text_field($current_user->display_name ?: 'Unknown');
            $is_user = "1";
            $session_id = $this->get_session_id($user_id);
            $session_key = $user_id;
            $session_val = $this->cookie_value ?: '';
        } else {
            $session_key = $temp_session_key;
            $session_val = $this->cookie_value ?: '';
            $session_id = $this->get_session_id($session_key);
            $guest_unique_id = substr($session_key, -4);
            $user_name = "Guest_" . sanitize_text_field($guest_unique_id);
            $user_email = !empty($guest_email) ? sanitize_email($guest_email) : '';
            $is_user = "0";
            $user_roles = [];
        }

        // Initialize and populate array values as numerically indexed array
        $array_values = [];
        $array_values_valid = true;

        // Pre-initialize all variables with defaults
        $req = is_string($request_uri) ? $request_uri : '';
        $ip = is_string($myPublicIP) ? $myPublicIP : 'unknown';
        $country_val = is_string($country_name) ? $country_name : '--';
        $ajaxurl = esc_url(admin_url('admin-ajax.php'));
        $page_url = is_string($this->current_url) ? esc_url($this->current_url) : '';
        $page_title_val = is_string($page_title) ? $page_title : 'Unknown';
        $user_email_val = is_string($user_email) ? $user_email : '';
        $user_name_val = is_string($user_name) ? $user_name : 'Unknown';
        $is_user_val = is_string($is_user) ? $is_user : '0';
        $session_id_val = is_string($session_id) ? $session_id : '0';
        $session_key_val = is_string($session_key) ? $session_key : '';
        $session_val_val = is_string($session_val) ? $session_val : '';
        $roles_val = is_array($user_roles) ? json_encode($user_roles, JSON_UNESCAPED_SLASHES) : '[]';

        // Log variable states for debugging
        if ($this->debug_mode) {
            // error_log(print_r([
            //     'pre_array_values' => [
            //         'req' => $req,
            //         'ip' => $ip,
            //         'country' => $country_val,
            //         'ajaxurl' => $ajaxurl,
            //         'page_url' => $page_url,
            //         'page_title' => $page_title_val,
            //         'user_email' => $user_email_val,
            //         'user_name' => $user_name_val,
            //         'is_user' => $is_user_val,
            //         'session_id' => $session_id_val,
            //         'session_key' => $session_key_val,
            //         'session_val' => $session_val_val,
            //         'roles' => $roles_val
            //     ]
            // ], true), 3, SMACK_CCP_PLUGIN_PATH . 'debug.log');
        }

        // Populate array_values as numerically indexed array of key-value pairs
        $array_values[] = ['key' => 'req', 'value' => $req];
        if (!is_string($req)) {
            $array_values_valid = false;
}

        $array_values[] = ['key' => 'ip', 'value' => $ip];
        if (!is_string($ip)) {
            $array_values_valid = false;
}

        $array_values[] = ['key' => 'country', 'value' => $country_val];
        if (!is_string($country_val)) {
            $array_values_valid = false;
}

        $array_values[] = ['key' => 'ajaxurl', 'value' => $ajaxurl];
        if (!is_string($ajaxurl)) {
            $array_values_valid = false;
}

        $array_values[] = ['key' => 'page_url', 'value' => $page_url];
        if (!is_string($page_url)) {
            $array_values_valid = false;
}

        $array_values[] = ['key' => 'page_title', 'value' => $page_title_val];
        if (!is_string($page_title_val)) {
            $array_values_valid = false;
}

        $array_values[] = ['key' => 'user_email', 'value' => $user_email_val];
        if (!is_string($user_email_val)) {
            $array_values_valid = false;
}

        $array_values[] = ['key' => 'user_name', 'value' => $user_name_val];
        if (!is_string($user_name_val)) {
            $array_values_valid = false;
}

        $array_values[] = ['key' => 'is_user', 'value' => $is_user_val];
        if (!is_string($is_user_val)) {
            $array_values_valid = false;
}

        $array_values[] = ['key' => 'session_id', 'value' => $session_id_val];
        if (!is_string($session_id_val)) {
            $array_values_valid = false;
}

        $array_values[] = ['key' => 'session_key', 'value' => $session_key_val];
        if (!is_string($session_key_val)) {
            $array_values_valid = false;
}

        $array_values[] = ['key' => 'session_val', 'value' => $session_val_val];
        if (!is_string($session_val_val)) {
            $array_values_valid = false;
}

        $array_values[] = ['key' => 'roles', 'value' => $roles_val];
        if (!is_string($roles_val)) {
            $array_values_valid = false;
}

        // Convert array_values to associative for ccp_global
        $ccp_global_assoc = [];
        foreach ($array_values as $item) {
            if (isset($item['key'], $item['value']) && is_string($item['key']) && is_string($item['value'])) {
                $ccp_global_assoc[$item['key']] = $item['value'];
            }
        }

        // Populate global data
        if (!empty($unique_key) && is_string($unique_key) && $array_values_valid) {
            $ccp_global[$unique_key] = $ccp_global_assoc;
        } else {
            if ($this->debug_mode) {
}
        }

        // Debug global data
        if ($this->debug_mode) {
            // error_log(print_r([
            //     'unique_key' => $unique_key,
            //     'ccp_global' => $ccp_global,
            //     'temp_session_key' => $temp_session_key,
            //     'array_values' => $array_values,
            //     'array_values_valid' => $array_values_valid,
            //     'request_uri' => isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : 'unset',
            //     'remote_addr' => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unset'
            // ], true), 3, SMACK_CCP_PLUGIN_PATH . 'debug.log');
        }

        $js_glob_vars = $ccp_global;
        if (!empty($unique_key) && isset($js_glob_vars[$unique_key]) && is_array($js_glob_vars[$unique_key])) {
            unset($js_glob_vars[$unique_key]['session_val']);
        } else {
            if ($this->debug_mode) {
}
        }

        if ($user_email && !email_exists($user_email)) {
            $this->convert_guest($user_name, $user_email);
        }

        if (preg_match("/my-account/", $this->current_url) || $post_id != 0) {
            wp_enqueue_script('jquery');
            wp_enqueue_script('d3.min.js', 'https://d3js.org/d3.v7.min.js', [], SMACK_CCP_PLUGIN_VERSION, true); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- External CDN resource; version pinned in URL.
            wp_enqueue_script('timeSpent', plugins_url('wp-leads-builder-any-crm-pro/assets/js/user_tracking.js', __FILE__), ['jquery'], SMACK_CCP_PLUGIN_VERSION, true); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Plugin version used.
            wp_localize_script('timeSpent', 'time_spent_global_vars', [
                'ajaxurl' => admin_url('admin-ajax.php'),
                'ccp_global_vals' => json_encode($js_glob_vars, JSON_UNESCAPED_SLASHES),
            ]);
        }

        wp_send_json_success(['message' => 'User tracking history processed']);
    }

    public function sync_user_on_register($user_id) {
        if ($this->debug_mode) {
}
        $this->sync_user_data($user_id, 'user_register');
    }

    public function sync_user_on_update($user_id, $old_user_data) {
        if ($this->debug_mode) {
}
        $this->sync_user_data($user_id, 'user_update');
    }

    public function sync_user_role_change($user_id, $role, $old_roles) {
        if ($this->debug_mode) {
}
        $this->sync_user_data($user_id, 'role_change');
    }

    private function sync_user_data($user_id, $event_type = 'user_update') {
        global $wpdb;
        
        $user_info = \get_userdata($user_id);
        if (!$user_info) {
            if ($this->debug_mode) {
            }
            return;
        }

        // Check if Auto Sync is enabled before proceeding for automated events
        if (in_array($event_type, ['user_register', 'user_update', 'role_change'])) {
            $auto_sync_enabled = \get_option('smack_ccp_auto_sync_enabled', '0');
            if ($auto_sync_enabled !== '1') {
                if ($this->debug_mode) {
                    // error_log("Auto sync skipped: Disabled in settings.", 3, SMACK_CCP_PLUGIN_PATH . 'debug.log');
                }
                return;
            }
        }

        $user_roles = $user_info->roles;

        // phpcs:ignore
        $credentials = $wpdb->get_results("SELECT id, provider_id FROM {$wpdb->prefix}smack_ccp_credentials WHERE is_delete = 0", ARRAY_A);

        if (empty($credentials)) {
            return;
        }

        foreach ($credentials as $cred) {
            $credentials_id = $cred['id'];
            $provider_id = $cred['provider_id'];

            // Retrieve the mapping for this specific credential
            $option_name = 'ccp_usersync_mapping_' . $credentials_id;
            $saved_mapping_raw = \get_option($option_name);

            if (!$saved_mapping_raw) {
                continue; // No mapping found for this CRM
            }

            $saved_data = is_string($saved_mapping_raw) ? json_decode($saved_mapping_raw, true) : $saved_mapping_raw;
            $mapping = isset($saved_data['mapping']) ? $saved_data['mapping'] : [];
            $sync_user_as = isset($saved_data['sync_user_as']) ? $saved_data['sync_user_as'] : 'Leads';

            if (empty($mapping)) {
                continue;
            }

            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $provider_name = $wpdb->get_var($wpdb->prepare("SELECT provider_name FROM %i WHERE id = %d", $wpdb->prefix . 'smack_ccp_provider_list', $provider_id));
            // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            
            if (!$provider_name) {
                continue;
            }

            $crm = $this->map_provider_name_to_crm_string($provider_name);
            if (!$crm) {
                continue;
            }

            $data_array = [];
            $ArraytoApi = [];

            // Build payload based on new JSON drag & drop mapping
            foreach ($mapping as $field_map) {
                if (empty($field_map['wpField']) || empty($field_map['crmFieldName'])) {
                    continue;
                }

                $wp_field_label = $field_map['wpField'];
                $crm_field_name = $field_map['crmFieldName'];

                // Get value from corresponding WP field
                $val = '';
                switch ($wp_field_label) {
                    case 'First Name':
                    case 'first_name':
                        $val = $user_info->get('first_name');
                        break;
                    case 'Last Name':
                    case 'last_name':
                        $val = $user_info->get('last_name');
                        break;
                    case 'Email Address':
                    case 'user_email':
                        $val = $user_info->user_email;
                        break;
                    case 'Username':
                    case 'user_login':
                        $val = $user_info->user_login;
                        break;
                    case 'Website':
                    case 'user_url':
                        $val = $user_info->user_url;
                        break;
                    case 'Biography':
                    case 'description':
                        $val = $user_info->get('description');
                        break;
                    case 'Nickname':
                    case 'nickname':
                        $val = $user_info->get('nickname');
                        break;
                    default:
                        $val = get_user_meta($user_id, $wp_field_label, true);
                        if (empty($val)) {
                            $val = get_user_meta($user_id, sanitize_key($wp_field_label), true);
                        }
                        break;
                }

                $data_array[$crm_field_name] = $val;
            }

            // --- FAIL-SAFE FOR VTIGER HELPDESK ---
            // Ensure wp_user_email is ALWAYS present and filled if this is Vtiger Helpdesk
            if ($crm === 'vtiger_helpdesk' || $provider_name === 'vtiger_helpdesk') {
                if (empty($data_array['wp_user_email'])) {
                    $data_array['wp_user_email'] = $user_info->user_email;
                }
            }

            // In some cases, CRM requires specific explicit fields even if not mapped directly
            // Adjust based on strict CRM needs, otherwise use mapped data
            
            // Instantiate Auth Class 
            $instance = null;
            switch ($provider_name) {
                case 'zoho':
                    require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/ZohoAuth.php';
                    $instance = \SmackCoders\CCP\ZohoAuth::get_instance();
                    break;
                case 'zoho-plus':
                    require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/ZohoPlusAuth.php';
                    $instance = \SmackCoders\CCP\ZohoPlusAuth::get_instance();
                    break;
                case 'zoho_support':
                    require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/ZohoDeskAuth.php';
                    $instance = \SmackCoders\CCP\ZohoDeskAuth::get_instance();
                    break;
                case 'salesforce':
                    require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/SalesforceAuth.php';
                    $instance = \SmackCoders\CCP\SalesforceAuth::get_instance();
                    break;
                case 'freshsales':
                    require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/FreshsalesAuth.php';
                    $instance = \SmackCoders\CCP\FreshsalesAuth::get_instance();
                    break;
                case 'vtiger':
                    require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/VtigerAuth.php';
                    $instance = \SmackCoders\CCP\VtigerAuth::get_instance();
                    break;
                case 'suite':
                    require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/SuiteAuth.php';
                    $instance = \SmackCoders\CCP\SuiteAuth::get_instance();
                    break;
                case 'freshdesk':
                    require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/FreshDeskAuth.php';
                    $instance = \SmackCoders\CCP\FreshDeskAuth::get_instance();
                    break;
                case 'vtiger_helpdesk':
                    require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/VtigerDeskAuth.php';
                    $instance = \SmackCoders\CCP\VtigerDeskAuth::get_instance();
                    break;
                case 'zendesk':
                    require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/ZenDeskAuth.php';
                    $instance = \SmackCoders\CCP\ZenDeskAuth::get_instance();
                    break;
            }

            if ($instance && method_exists($instance, 'sync_data')) {
                // Fire request to CRM natively
                try {
                    $result = $instance->sync_data($credentials_id, $sync_user_as, $data_array);

                    // --- LOGGING FOR AUTO SYNC ---
                    $status = 'failed';
                    $message = 'Automated User Sync Failed - No result from provider';
                    $return_id = '';
                    $response_data = $result;

                    if (!is_wp_error($result) && !empty($result)) {
                        $status = (isset($result['status']) && $result['status'] === 'success') ? 'success' : 'failed';
                        $message = $result['message'] ?? 'User Synced Automatically';
                        $return_id = $result['id'] ?? ($result['return_id'] ?? '');
                    } elseif (is_wp_error($result)) {
                        $message = $result->get_error_message();
                        $response_data = ['error' => $message, 'code' => $result->get_error_code()];
                    }

                    $form_id = $this->get_or_create_usersync_log_form_id($credentials_id);
                    \SmackCoders\CCP\SmackLogHandler::get_instance()->ccp_track_history([
                        'form_id'         => $form_id,
                        'provider'        => $provider_name, // Use normalized provider_name
                        'credential_id'   => $credentials_id,
                        'module'          => $sync_user_as,
                        'crm_payload'     => $data_array,
                        'submission_data' => [
                            'user_id'    => $user_id,
                            'user_email' => $user_info->user_email,
                            'roles'      => $user_roles,
                            'event'      => $event_type
                        ],
                        'status'          => $status,
                        'return_id'       => $return_id,
                        'message'         => $message,
                        'response'        => $response_data,
                    ]);

                } catch (\Exception $e) {
                    if ($this->debug_mode) {
                        // error_log("User Sync Error: " . $e->getMessage(), 3, SMACK_CCP_PLUGIN_PATH . 'debug.log');
                    }
                }
            }
        }

        // Create helpdesk ticket for user events
        $this->create_helpdesk_ticket_for_user($user_id, $event_type);
    }

    public function create_helpdesk_ticket_for_user($user_id, $event_type) {
        if ($this->debug_mode) {
}
        $helpdesks = ['zendesk', 'freshdesk', 'wpzohodesk', 'wptigerhelpdesk'];
        global $wpdb;

        $user_info = get_userdata($user_id);
        if (!$user_info) {
            if ($this->debug_mode) {
}
            return;
        }
        $user_roles = $user_info->roles;

        foreach ($helpdesks as $helpdesk) {
            $helpdesk_option_name = get_option("ccp_{$helpdesk}_ticket_config");
            if (!$helpdesk_option_name) {
                if ($this->debug_mode) {
}
                continue;
            }

            $ticket_data = [
                'subject' => "User {$event_type} for {$user_info->display_name} (ID: {$user_id})",
                'description' => "User ID: {$user_id}\nEmail: {$user_info->user_email}\nEvent: {$event_type}\nRoles: " . implode(', ', $user_roles),
                'email' => $user_info->user_email,
                'priority' => 'medium',
                'status' => 'open',
                'assigned_to' => $helpdesk_option_name['assigned_to'] ?? '',
            ];

            switch ($helpdesk) {
                case 'zendesk':
                    $ticket_data['ticket'] = [
                        'subject' => $ticket_data['subject'],
                        'comment' => ['body' => $ticket_data['description']],
                        'requester' => ['email' => $ticket_data['email'], 'name' => $user_info->display_name],
                        'priority' => $ticket_data['priority'],
                        'status' => $ticket_data['status'],
                    ];
                    break;
                case 'freshdesk':
                    $ticket_data['description'] = $ticket_data['description'];
                    $ticket_data['subject'] = $ticket_data['subject'];
                    $ticket_data['email'] = $ticket_data['email'];
                    $ticket_data['priority'] = 2; // Medium
                    $ticket_data['status'] = 2; // Open
                    break;
                case 'wpzohodesk':
                    $ticket_data['subject'] = $ticket_data['subject'];
                    $ticket_data['description'] = $ticket_data['description'];
                    $ticket_data['email'] = $ticket_data['email'];
                    $ticket_data['priority'] = 'Medium';
                    $ticket_data['status'] = 'Open';
                    break;
                case 'wptigerhelpdesk':
                    $ticket_data['ticket_title'] = $ticket_data['subject'];
                    $ticket_data['description'] = $ticket_data['description'];
                    $ticket_data['contact_email'] = $ticket_data['email'];
                    $ticket_data['priority'] = 'medium';
                    $ticket_data['ticket_status'] = 'Open';
                    break;
            }

            if (!defined('SM_LB_PRO_DIR')) {
                return;
            }
            require_once(SM_LB_PRO_DIR . "includes/Functions.php");
            $capture_obj = new CapturingProcessClassPRO();
            try {
                $result = $capture_obj->ecom_create_ticket($ticket_data, $helpdesk, $user_id);
                if ($this->debug_mode) {
}
                if ($result && isset($result['ticket_id'])) {
                    // phpcs:ignore
                    $wpdb->insert('wp_smack_ecom_info', [
                        'user_id' => $user_id,
                        'helpdesk' => $helpdesk,
                        'ticket_id' => $result['ticket_id'],
                    ], ['%d', '%s', '%s']);
                    if ($wpdb->last_error) {
}
                }
            } catch (Exception $e) {
}
        }
    }

    private function map_provider_name_to_crm_string($provider_name) {
        $map = [
            'zoho'         => 'wpzohopro',
            'zoho_plus'    => 'wpzohopluspro',
            'zoho-plus'    => 'wpzohopluspro',  // DB stores with hyphen
            'zoho_support' => 'wpzohodesk',
            'vtiger'       => 'wptigerpro',
            'salesforce'   => 'wpsalesforcepro',
            'suite'        => 'wpsugarpro',
            'freshsales'   => 'freshsales',
            'zendesk'      => 'zendesk',
            'freshdesk'    => 'freshdesk'
        ];
        return isset($map[$provider_name]) ? $map[$provider_name] : $provider_name;
    }


    public function manual_sync_users() {
        // error_log("CCP DEBUG: manual_sync_users triggered");
        \check_ajax_referer('smack-ccp-nonce', 'securekey');
        // error_log("CCP DEBUG: Nonce check passed");

        if (function_exists('set_time_limit')) {
            // phpcs:ignore
            @set_time_limit(0);
        }
        if (function_exists('ignore_user_abort')) {
            @ignore_user_abort(true);
        }

        global $wpdb;
        $helpdesks = ['zendesk', 'freshdesk', 'wpzohodesk', 'wptigerhelpdesk'];
        $limit = isset($_POST['limit']) ? intval($_POST['limit']) : 10;
        $offset = isset($_POST['offset']) ? intval($_POST['offset']) : 0;

        if ($offset < 0) {
            wp_send_json_error(['message' => 'Invalid offset']);
            return;
        }

        // phpcs:ignore
        $users = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT ID FROM {$wpdb->users} LIMIT %d OFFSET %d",
                $limit,
                $offset
            )
        );

        if (empty($users)) {
            \wp_send_json_success(['message' => 'No more users to sync', 'offset' => $offset]);
            return;
        }

        // Fetch all active credentials for User Sync mappings
        $target_credentials_id = isset($_POST['credentials_id']) ? intval($_POST['credentials_id']) : 0;
        
        $table_cred = $wpdb->prefix . 'smack_ccp_credentials';
        if ($target_credentials_id > 0) {
            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedIdentifierPlaceholder -- Custom table query; %i requires WP 6.2+.
            $credentialsList = $wpdb->get_results($wpdb->prepare("SELECT id, provider_id FROM %i WHERE is_delete = 0 AND id = %d", $table_cred, $target_credentials_id), ARRAY_A);
            // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        } else {
            $credentialsList = [];
        }

        $processed_count = 0;
        foreach ($users as $user) {
            $user_id = $user->ID;
            $user_info = \get_userdata($user_id);
            if (!$user_info) {
                if ($this->debug_mode) {
                }
                continue;
            }
            $user_roles = $user_info->roles;

            if (!empty($credentialsList)) {
                foreach ($credentialsList as $cred) {
                    $credentials_id = $cred['id'];
                    $provider_id = $cred['provider_id'];

                    $option_name = 'ccp_usersync_mapping_' . $credentials_id;
                    $saved_mapping_raw = \get_option($option_name);

                    if (!$saved_mapping_raw) {
                        continue; 
                    }

                    $saved_data = is_string($saved_mapping_raw) ? json_decode($saved_mapping_raw, true) : $saved_mapping_raw;
                    $mapping = isset($saved_data['mapping']) ? $saved_data['mapping'] : [];
                    $sync_user_as = isset($_POST['sync_user_as']) && !empty($_POST['sync_user_as']) ? \sanitize_text_field( wp_unslash( $_POST['sync_user_as'] ) ) : (isset($saved_data['sync_user_as']) ? $saved_data['sync_user_as'] : 'Leads'); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- wp_unslash applied.

                    if (empty($mapping)) {
                        continue;
                    }

                    // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedIdentifierPlaceholder -- Custom table query; %i requires WP 6.2+.
                    $provider_name = $wpdb->get_var($wpdb->prepare("SELECT provider_name FROM %i WHERE id = %d", $wpdb->prefix . 'smack_ccp_provider_list', $provider_id));
                    // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                    
                    if (!$provider_name) {
                        continue;
                    }

                    $crm = $this->map_provider_name_to_crm_string($provider_name);
                    if (!$crm) {
                        continue;
                    }

                    $data_array = [];
                    $ArraytoApi = [];

                    foreach ($mapping as $field_map) {
                        if (empty($field_map['wpField']) || empty($field_map['crmFieldName'])) {
                            continue;
                        }

                        $wp_field_label = $field_map['wpField'];
                        $crm_field_name = $field_map['crmFieldName'];

                        $val = '';
                        switch ($wp_field_label) {
                            case 'First Name':
                            case 'first_name':
                                $val = $user_info->first_name ?: '';
                                break;
                            case 'Last Name':
                            case 'last_name':
                                $val = $user_info->last_name ?: '';
                                break;
                            case 'Email Address':
                            case 'user_email':
                                $val = $user_info->user_email ?: '';
                                break;
                            case 'Username':
                            case 'user_login':
                                $val = $user_info->user_login ?: '';
                                break;
                            case 'Website':
                            case 'user_url':
                                $val = $user_info->user_url ?: '';
                                break;
                            case 'Biography':
                            case 'description':
                                $val = $user_info->description ?: '';
                                break;
                            case 'Nickname':
                            case 'nickname':
                                $val = $user_info->nickname ?: '';
                                break;
                            default:
                                $meta_val = get_user_meta($user_id, $wp_field_label, true);
                                if (empty($meta_val)) {
                                    $meta_val = get_user_meta($user_id, sanitize_key($wp_field_label), true);
                                }
                                $val = $meta_val ?: '';
                                break;
                        }

                        $data_array[$crm_field_name] = $val;
                    }

                    $ArraytoApi['posted'] = $data_array;
                    $ArraytoApi['module'] = $sync_user_as;
                    $ArraytoApi['crm'] = $crm;
                    $ArraytoApi['assigned_to'] = 'Admin';
                    $ArraytoApi['duplicate_option'] = 'update';
                    $ArraytoApi['shortcode'] = "ccp_{$crm}_{$sync_user_as}_config";
                    $ArraytoApi['user_id'] = $user_id;
                    $ArraytoApi['credentials_id'] = $credentials_id;

                    $result = null;
                    if (defined('SM_LB_PRO_DIR')) {
                        require_once(SM_LB_PRO_DIR . "includes/Functions.php");
                        if (\class_exists('CapturingProcessClassPRO')) {
                            $capture_obj = new \CapturingProcessClassPRO();
                            try {
                                $result = $capture_obj->ecom_mapped_submission($ArraytoApi);
                            } catch (\Exception $e) {
                                // Log or handle exception
                            }
                        }
                    }

                    // --- DIRECT SYNC FALLBACK (if PRO is missing or returned no result) ---
                    if (empty($result)) {
                        $auth_instance = null;
                        switch ($crm) {
                            case 'wpzohodesk':
                            case 'zoho_support':
                                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/ZohoDeskAuth.php';
                                $auth_instance = \SmackCoders\CCP\ZohoDeskAuth::get_instance();
                                break;
                            case 'freshdesk':
                                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/FreshDeskAuth.php';
                                $auth_instance = \SmackCoders\CCP\FreshDeskAuth::get_instance();
                                break;
                            case 'zendesk':
                                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/ZenDeskAuth.php';
                                $auth_instance = \SmackCoders\CCP\ZenDeskAuth::get_instance();
                                break;
                            case 'vtiger_helpdesk':
                            case 'wptigerhelpdesk':
                                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/VtigerDeskAuth.php';
                                $auth_instance = \SmackCoders\CCP\VtigerDeskAuth::get_instance();
                                break;
                            case 'wpzohopro':
                            case 'zoho':
                                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/ZohoAuth.php';
                                $auth_instance = \SmackCoders\CCP\ZohoAuth::get_instance();
                                break;
                            case 'wpzohopluspro':
                            case 'zoho-plus':
                                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/ZohoPlusAuth.php';
                                $auth_instance = \SmackCoders\CCP\ZohoPlusAuth::get_instance();
                                break;
                            case 'wpsalesforcepro':
                            case 'salesforce':
                                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/SalesforceAuth.php';
                                $auth_instance = \SmackCoders\CCP\SalesforceAuth::get_instance();
                                break;
                            case 'freshsales':
                                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/FreshsalesAuth.php';
                                $auth_instance = \SmackCoders\CCP\FreshsalesAuth::get_instance();
                                break;
                            case 'wptigerpro':
                            case 'vtiger':
                                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/VtigerAuth.php';
                                $auth_instance = \SmackCoders\CCP\VtigerAuth::get_instance();
                                break;
                            case 'wpsugarpro':
                            case 'suite':
                                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/SuiteAuth.php';
                                $auth_instance = \SmackCoders\CCP\SuiteAuth::get_instance();
                                break;
                        }

                        if ($auth_instance && method_exists($auth_instance, 'sync_data')) {
                            // Important: the mapped CRM string from the switch doesn't match the variable name in sync_data sometimes.
                            $result = $auth_instance->sync_data($credentials_id, $sync_user_as, $data_array);
                        }
                    }

                    // --- LOGGING ---
                    $status = 'failed';
                    $message = 'User Sync Failed - No result from provider';
                    $return_id = '';
                    $response_data = $result;

                    if (!is_wp_error($result) && !empty($result)) {
                        $status = (isset($result['status']) && $result['status'] === 'success') ? 'success' : 'failed';
                        $message = $result['message'] ?? 'User Synced';
                        $return_id = $result['id'] ?? ($result['return_id'] ?? '');
                    } elseif (is_wp_error($result)) {
                        $message = $result->get_error_message();
                        $response_data = ['error' => $message, 'code' => $result->get_error_code()];
                    }

                    $form_id = $this->get_or_create_usersync_log_form_id($credentials_id);
                    \SmackCoders\CCP\SmackLogHandler::get_instance()->ccp_track_history([
                        'form_id'         => $form_id,
                        'provider'        => $provider_name, // Normalized name (e.g. vtiger)
                        'credential_id'   => $credentials_id,
                        'module'          => $sync_user_as,
                        'crm_payload'     => $data_array,
                        'submission_data' => [
                            'user_id'    => $user_id,
                            'user_email' => $user_info->user_email,
                            'roles'      => $user_roles
                        ],
                        'status'          => $status,
                        'return_id'       => $return_id,
                        'message'         => $message,
                        'response'        => $response_data,
                    ]);
                }
            }

            foreach ($helpdesks as $helpdesk) {
                $helpdesk_option_name = \get_option("ccp_{$helpdesk}_ticket_config");
                if (!$helpdesk_option_name) {
                    if ($this->debug_mode) {
}
                    continue;
                }

                // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedIdentifierPlaceholder -- Custom table query; %i requires WP 6.2+.
                $existing_ticket = $wpdb->get_var($wpdb->prepare("SELECT ticket_id FROM %i WHERE user_id = %d AND helpdesk = %s", $wpdb->prefix . 'smack_ecom_info', $user_id, $helpdesk));
                // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                if ($existing_ticket) {
                    continue;
                }

                $ticket_data = [
                    'subject' => "Manual Sync for {$user_info->display_name} (ID: {$user_id})",
                    'description' => "User ID: {$user_id}\nEmail: {$user_info->user_email}\nEvent: manual_sync\nRoles: " . implode(', ', $user_roles),
                    'email' => $user_info->user_email,
                    'priority' => 'medium',
                    'status' => 'open',
                    'assigned_to' => $helpdesk_option_name['assigned_to'] ?? '',
                ];

                switch ($helpdesk) {
                    case 'zendesk':
                        $ticket_data['ticket'] = [
                            'subject' => $ticket_data['subject'],
                            'comment' => ['body' => $ticket_data['description']],
                            'requester' => ['email' => $ticket_data['email'], 'name' => $user_info->display_name],
                            'priority' => $ticket_data['priority'],
                            'status' => $ticket_data['status'],
                        ];
                        break;
                    case 'freshdesk':
                        $ticket_data['description'] = $ticket_data['description'];
                        $ticket_data['subject'] = $ticket_data['subject'];
                        $ticket_data['email'] = $ticket_data['email'];
                        $ticket_data['priority'] = 2; // Medium
                        $ticket_data['status'] = 2; // Open
                        break;
                    case 'wpzohodesk':
                        $ticket_data['subject'] = $ticket_data['subject'];
                        $ticket_data['description'] = $ticket_data['description'];
                        $ticket_data['email'] = $ticket_data['email'];
                        $ticket_data['priority'] = 'Medium';
                        $ticket_data['status'] = 'Open';
                        break;
                    case 'wptigerhelpdesk':
                        $ticket_data['ticket_title'] = $ticket_data['subject'];
                        $ticket_data['description'] = $ticket_data['description'];
                        $ticket_data['contact_email'] = $ticket_data['email'];
                        $ticket_data['priority'] = 'medium';
                        $ticket_data['ticket_status'] = 'Open';
                        break;
                }

                if (defined('SM_LB_PRO_DIR')) {
                    require_once(SM_LB_PRO_DIR . "includes/Functions.php");
                    $capture_obj = new \CapturingProcessClassPRO();
                    try {
                        $result = $capture_obj->ecom_create_ticket($ticket_data, $helpdesk, $user_id);
                        if ($this->debug_mode) {
                        }
                        if ($result && isset($result['ticket_id'])) {
                            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                            $wpdb->insert("{$wpdb->prefix}smack_ecom_info", [
                                'user_id' => $user_id,
                                'helpdesk' => $helpdesk,
                                'ticket_id' => $result['ticket_id'],
                            ], ['%d', '%s', '%s']);
                            // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                        }
                    } catch (\Exception $e) {
                    }
                }
            }

            $processed_count++;
        }

        \wp_send_json_success(['message' => "Processed {$processed_count} users", 'offset' => $offset + $limit]);
    }

    public function smack_ccp_handle_usersync_mapping_save() {
        \check_ajax_referer('smack-ccp-nonce', 'securekey');
        global $wpdb;

        $credentials_id = isset($_POST['credentials_id']) ? \intval($_POST['credentials_id']) : 0;
        $sync_user_as = isset($_POST['sync_user_as']) ? \sanitize_text_field(wp_unslash($_POST['sync_user_as'])) : '';
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON blob; each field sanitized individually after json_decode.
        $mapping_raw = isset($_POST['mapping']) ? wp_unslash($_POST['mapping']) : '';

        if (!$credentials_id || empty($sync_user_as) || empty($mapping_raw)) {
            \wp_send_json_error(['message' => 'Missing required fields']);
        }

        $mapping = is_string($mapping_raw) ? \json_decode($mapping_raw, true) : $mapping_raw;

        if (json_last_error() !== JSON_ERROR_NONE) {
            wp_send_json_error(['message' => 'Invalid JSON in mapping data']);
        }

        // Sanitize mapping array structure
        $sanitized_mapping = [];
        if (is_array($mapping)) {
            foreach ($mapping as $item) {
                if (is_array($item)) {
                    $sanitized_item = [];
                    if (isset($item['crmField'])) {
                        $sanitized_item['crmField'] = sanitize_text_field($item['crmField']);
                    }
                    if (isset($item['crmFieldName'])) {
                        $sanitized_item['crmFieldName'] = sanitize_text_field($item['crmFieldName']);
                    }
                    if (isset($item['wpField'])) {
                        $sanitized_item['wpField'] = sanitize_text_field($item['wpField']);
                    }
                    $sanitized_mapping[] = $sanitized_item;
                }
            }
        }
        $mapping = $sanitized_mapping;

        // We can save this in wp_options as ccp_usersync_mapping_{credentials_id}
        $option_name = 'ccp_usersync_mapping_' . $credentials_id;
        $data_to_save = [
            'sync_user_as' => $sync_user_as,
            'mapping' => $mapping,
            'updated_at' => current_time('mysql')
        ];

        $updated = \update_option($option_name, \wp_json_encode($data_to_save));

        // Note: update_option returns false if the data is the same as what's already there.
        // We should send success as long as the option exists.
        \wp_send_json_success(['message' => 'User Sync mapping saved successfully.']);
    }

    public function smack_ccp_get_usersync_mapping() {
        check_ajax_referer('smack-ccp-nonce', 'securekey');
        $credentials_id = isset($_POST['credentials_id']) ? intval($_POST['credentials_id']) : 0;

        if (!$credentials_id) {
            wp_send_json_error(['message' => 'Credentials ID is required.']);
        }

        $option_name = 'ccp_usersync_mapping_' . $credentials_id;
        $saved_data = get_option($option_name);

        if ($saved_data) {
            $data = is_string($saved_data) ? json_decode($saved_data, true) : $saved_data;
            wp_send_json_success(['data' => $data]);
        } else {
            wp_send_json_success(['data' => []]); // No mapping yet
        }
    }

    public function smack_ccp_get_wp_user_fields() {
        \check_ajax_referer('smack-ccp-nonce', 'securekey');
        global $wpdb;

        $standard_fields = [
            ['label' => 'Username', 'name' => 'user_login'],
            ['label' => 'Email Address', 'name' => 'user_email'],
            ['label' => 'First Name', 'name' => 'first_name'],
            ['label' => 'Last Name', 'name' => 'last_name'],
            ['label' => 'Website', 'name' => 'user_url'],
            ['label' => 'Biography', 'name' => 'description'],
            ['label' => 'Display Name', 'name' => 'display_name'],
            ['label' => 'Nickname', 'name' => 'nickname'],
        ];

        // Add common WooCommerce/Meta fields by default
        $common_meta_fields = [
            ['label' => 'Phone', 'name' => 'billing_phone'],
            ['label' => 'Billing Phone', 'name' => 'billing_phone'],
            ['label' => 'Billing Address 1', 'name' => 'billing_address_1'],
            ['label' => 'Billing City', 'name' => 'billing_city'],
            ['label' => 'Billing State', 'name' => 'billing_state'],
            ['label' => 'Billing Postcode', 'name' => 'billing_postcode'],
            ['label' => 'Billing Country', 'name' => 'billing_country'],
        ];

        // Fetch unique meta keys from usermeta table
        // phpcs:ignore
        $meta_keys = $wpdb->get_col("SELECT DISTINCT meta_key FROM {$wpdb->usermeta} WHERE meta_key NOT LIKE '\_%' LIMIT 200");

        $formatted_meta = [];
        $existing_names = array_column(array_merge($standard_fields, $common_meta_fields), 'name');

        if (!empty($meta_keys)) {
            foreach ($meta_keys as $key) {
                // Skip keys already in standard or common fields
                if (in_array($key, $existing_names)) continue;
                if (in_array($key, ['description', 'nickname', 'first_name', 'last_name'])) continue;

                $label = str_replace(['_', '-'], ' ', $key);
                $label = ucwords($label);
                $formatted_meta[] = ['label' => $label, 'name' => $key];
            }
        }

        $all_fields = array_merge($standard_fields, $common_meta_fields, $formatted_meta);

        wp_send_json_success(['fields' => $all_fields]);
    }

    public function get_sync_settings() {
        \check_ajax_referer('smack-ccp-nonce', 'securekey');
        $auto_sync = \get_option('smack_ccp_auto_sync_enabled', '0');
        \wp_send_json_success(['auto_sync' => $auto_sync]);
    }

    public function save_sync_settings() {
        \check_ajax_referer('smack-ccp-nonce', 'securekey');
        if (!\current_user_can('manage_options')) {
            \wp_send_json_error(['message' => 'Unauthorized']);
        }

        $auto_sync = isset($_POST['auto_sync']) ? \sanitize_text_field( wp_unslash( $_POST['auto_sync'] ) ) : '0'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- wp_unslash applied.
        \update_option('smack_ccp_auto_sync_enabled', $auto_sync);
        \wp_send_json_success(['message' => 'Settings saved successfully']);
    }

    private function get_or_create_usersync_log_form_id($credentials_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'smack_ccp_form_handlers';
        $cred_table = $wpdb->prefix . 'smack_ccp_credentials';
        
        // Get provider name
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedIdentifierPlaceholder -- Custom table query; %i requires WP 6.2+.
        $provider = $wpdb->get_var($wpdb->prepare(
            "SELECT p.provider_name FROM %i p 
             JOIN %i c ON p.id = c.provider_id 
             WHERE c.id = %d", 
            $wpdb->prefix . 'smack_ccp_provider_list',
            $wpdb->prefix . 'smack_ccp_credentials',
            $credentials_id
        ));
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $display_provider = !empty($provider) ? ' - ' . ucfirst(str_replace(['_', 'helpdesk'], ['', ' Desk'], $provider)) : '';
        $form_name = 'WP User Sync' . $display_provider;

        // Try to find an existing one for this credential
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedIdentifierPlaceholder -- Custom table query; %i requires WP 6.2+.
        $id = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM %i WHERE credentials_id = %d AND form_type = 'user_sync' LIMIT 1",
            $table,
            $credentials_id
        ));
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

        if ($id) {
            // phpcs:ignore
            $wpdb->update($table, ['form_name' => $form_name], ['id' => $id]);
            return $id;
        }

        // phpcs:ignore
        $wpdb->insert($table, [
            'credentials_id' => $credentials_id,
            'form_name'      => $form_name,
            'shortcode'      => '[user_sync]',
            'module'         => 'WP Users',
            'mapping'        => \json_encode([]),
            'form_type'      => 'user_sync',
            'status'         => 'active',
            'is_delete'      => 0
        ]);

        return $wpdb->insert_id;
    }
}