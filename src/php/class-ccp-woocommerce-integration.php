<?php

namespace SmackCoders\CCP;

if (!defined('ABSPATH')) {
    exit;
}

// Fallback for CapturingProcessClassPRO if missing
if (!class_exists('SmackCoders\CCP\CapturingProcessClassPRO')) {
    class CapturingProcessClassPRO {
        public function ecom_mapped_submission($data) {
            return ['status' => 'mocked', 'message' => 'Mocked CRM sync for ' . $data['ecom_crm']];
        }
        public function ecom_convert_lead($lead_id, $order_id, $lead_no, $data) {
            return ['status' => 'mocked', 'message' => 'Mocked lead conversion for order #' . $order_id];
        }
        public function ecom_create_sales_order($order_id, $contact_no, $data) {
            return ['status' => 'mocked', 'message' => 'Mocked sales order creation for order #' . $order_id];
        }
        public function ecom_create_ticket($data, $helpdesk, $order_id) {
            return ['status' => 'mocked', 'ticket_id' => 'mock_' . $order_id];
        }
        public function ecom_update_ticket($data, $helpdesk, $order_id) {
            return ['status' => 'mocked', 'message' => 'Mocked ticket update for order #' . $order_id];
        }
        public function check_duplicate_lead($email, $crm) {
            return ['exists' => false, 'lead_id' => null];
        }
        public function assign_lead($lead_data, $crm) {
            return array_merge($lead_data, ['assigned_user_id' => 'default_user']);
        }
    }
}

class SmackWoocommerceIntegration {
    private static $instance = null;
    private $current_url = '';
    private $wci_cookie_value = '';
    private $debug_mode = true; // Toggle for logging
    private static $sync_lock_cache = []; // Local process lock


    private function __construct() {
        $this->wci_cookie_value = '';
        $this->current_url = \esc_url_raw(
            ( isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '' ) .
            ( isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '' )
        );

        // Create lead data table on plugin activation
        $this->create_lead_data_table();

        \add_action('woocommerce_checkout_order_processed', [$this, 'wci_track_payment_info']);
        \add_action('woocommerce_checkout_order_processed', [$this, 'create_helpdesk_ticket']);

        // Add auto sync hooks - Consolidated to avoid triple triggers
        // \add_action('woocommerce_store_api_checkout_order_processed', [$this, 'send_order_info_new']);
        \add_action('woocommerce_checkout_order_processed', [$this, 'send_order_info'], 10, 3);
        // \add_action('woocommerce_order_status_completed', [$this, 'convert_lead_into_contact'], 10, 1);
        // \add_action('woocommerce_order_status_completed', [$this, 'WCI_order_status_completed']);
        \add_action('woocommerce_order_status_completed', [$this, 'update_helpdesk_ticket'], 10, 1);

        // AJAX actions
        \add_action('wp_ajax_get_nonce', function () {
            \wp_send_json_success(['nonce' => \wp_create_nonce('ccp_ajax_nonce')]);
        });
        \add_action('wp_ajax_nopriv_get_nonce', function () {
            \wp_send_json_success(['nonce' => \wp_create_nonce('ccp_ajax_nonce')]);
        });

        // Manual sync and tracking history


        \add_action('wp_ajax_ccp_manual_woocommerce_sync', [$this, 'manual_sync_orders']);
        \add_action('wp_ajax_nopriv_ccp_manual_woocommerce_sync', [$this, 'manual_sync_orders']);

        \add_action('wp_ajax_ccp_tracking_history', [$this, 'trackingHistory']);
        \add_action('wp_ajax_nopriv_ccp_tracking_history', [$this, 'trackingHistory']);

        // New shortcode for lead capture form
        \add_shortcode('ccp_lead_form', [$this, 'render_lead_form']);
        \add_action('wp_ajax_ccp_submit_lead_form', [$this, 'submit_lead_form']);
        \add_action('wp_ajax_nopriv_ccp_submit_lead_form', [$this, 'submit_lead_form']);

        \add_action('wp_ajax_smack_ccp_get_woocommerce_settings', [$this, 'smack_ccp_get_woocommerce_settings']);
        \add_action('wp_ajax_smack_ccp_save_woocommerce_settings', [$this, 'smack_ccp_save_woocommerce_settings']);

        if (!\is_admin()) {
            $active_plugins_list = get_option('active_plugins');
            if (in_array('woocommerce/woocommerce.php', $active_plugins_list)) {
                add_action('wp_enqueue_scripts', [$this, 'wci_enqueue']);
            }
        }

        // Global timeout increase for API calls - Absolute Maximum Priority
        \add_filter('http_request_timeout', function($timeout) {
            return 300; // Increase to 5 mins globally for background tasks
        }, PHP_INT_MAX);
    }

    // Create lead data table
    private function create_lead_data_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'smack_lead_data';
        $charset_collate = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            order_id bigint(20) DEFAULT NULL,
            user_id bigint(20) DEFAULT NULL,
            email varchar(255) NOT NULL,
            lead_data longtext NOT NULL,
            crm_type varchar(50) DEFAULT NULL,
            status varchar(20) DEFAULT 'pending',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY email (email)
        ) $charset_collate;";
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function wci_enqueue() {
        if ($this->debug_mode) {
}
        wp_enqueue_script('ajax-script', SMACK_CCP_PLUGIN_ASSETS_URL . 'js/wci_timespent.js', ['jquery'], SMACK_CCP_PLUGIN_VERSION, true);
        wp_localize_script('ajax-script', 'my_ajax_object', ['ajax_url' => admin_url('admin-ajax.php')]);

        // Enqueue scripts and styles for lead form
        wp_enqueue_style('ccp-lead-form', SMACK_CCP_PLUGIN_ASSETS_URL . 'css/lead-form.css', [], SMACK_CCP_PLUGIN_VERSION);
        wp_enqueue_script('ccp-lead-form', SMACK_CCP_PLUGIN_ASSETS_URL . 'js/lead-form.js', ['jquery'], SMACK_CCP_PLUGIN_VERSION, true);
        wp_localize_script('ccp-lead-form', 'ccp_lead_form', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ccp_lead_form_nonce')
        ]);
    }

    public function wci_get_session_id($wci_session_key) {
        if ($this->debug_mode) {
}
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $get_session_id = $wpdb->get_results($wpdb->prepare("SELECT * FROM wci_maintain_session WHERE session_key = %s", sanitize_text_field($wci_session_key)));
        return !empty($get_session_id) ? $get_session_id[0]->session_id : null;
    }

    public function ip_details($IPAddress) {
        if ($this->debug_mode) {
}
        $json = @file_get_contents("http://ipinfo.io/{$IPAddress}");
        return $json ? json_decode($json) : null;
    }

    public function set_wci_session_key($sess_key) {
        if ($this->debug_mode) {
}
        setcookie('wci_customer_cookie_key', sanitize_text_field($sess_key), time() + (86400 * 2), '/');
    }

    public function get_wci_session_key() {
        if ($this->debug_mode) {
}
        return isset($_COOKIE['wci_customer_cookie_key']) ? sanitize_text_field(wp_unslash($_COOKIE['wci_customer_cookie_key'])) : '';
    }

    public function trackingHistory() {
        if ($this->debug_mode) {
}
        check_ajax_referer('smack-ccp-nonce', 'securekey');

        global $wci_global, $countries, $wpdb, $woocommerce, $current_user;

        $wci_email_set = [];
        if (!empty($_POST)) {
            foreach ($_POST as $post_key => $post_val) {
                $email_pattern = '/[a-z\d._%+-]+@[a-z\d.-]+\.[a-z]{2,4}\b/i';
                if (preg_match($email_pattern, sanitize_text_field($post_val), $match)) {
                    $wci_email_set[] = sanitize_email($post_val);
                }
            }
        }
        $wci_guest_email = !empty($wci_email_set) ? $wci_email_set[0] : '';
        if (!isset($_COOKIE['wci_guest_email'])) {
            setcookie('wci_guest_email', $wci_guest_email, time() + (86400 * 2), '/');
        } elseif (isset($_COOKIE['wci_guest_email'])) {
            $wci_guest_email = sanitize_email(wp_unslash($_COOKIE['wci_guest_email']));
        }

        if (!isset($_COOKIE['wci_unique_key'])) {
            $unique_key = md5(uniqid(wp_rand(), true));
            setcookie('wci_unique_key', $unique_key, time() + (3600 * 48), '/');
        }
        if (!isset($_COOKIE['wci_customer_cookie_key'])) {
            $wci_cust_id = is_user_logged_in() ? get_current_user_id() : md5(uniqid(wp_rand(), true));
            setcookie('wci_customer_cookie_key', $wci_cust_id, time() + (3600 * 48), '/');
            $temp_session_key = $wci_cust_id;
        } else {
            $temp_session_key = $this->get_wci_session_key();
            if (is_user_logged_in()) {
                $temp_session_key = get_current_user_id();
                setcookie('wci_customer_cookie_key', $temp_session_key, time() + (3600 * 48), '/');
            } elseif (strlen($temp_session_key) < 30) {
                $wci_cust_id = md5(uniqid(wp_rand(), true));
                setcookie('wci_customer_cookie_key', $wci_cust_id, time() + (3600 * 48), '/');
                $temp_session_key = $wci_cust_id;
            }
        }

        $wci_user_id = is_user_logged_in() ? get_current_user_id() : 'guest';

        if (isset($temp_session_key)) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $wci_session_id = $wpdb->get_var($wpdb->prepare("SELECT session_id FROM wci_maintain_session WHERE session_key = %s", $temp_session_key));
            try {
                if (!empty($wci_session_id)) {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                    $wpdb->update(
                        'wci_maintain_session',
                        [
                            'session_key' => $temp_session_key,
                            'user_id' => $wci_user_id,
                            'session_value' => $this->wci_cookie_value,
                            'session_expiry' => time() + 3600 * 48
                        ],
                        ['session_id' => $wci_session_id],
                        ['%s', '%s', '%s', '%d'],
                        ['%d']
                    );
                } else {
                    if (isset($_COOKIE['wci_customer_cookie_key'])) {
                        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                        $wpdb->insert(
                            'wci_maintain_session',
                            [
                                'session_key' => $temp_session_key,
                                'user_id' => $wci_user_id,
                                'session_value' => $this->wci_cookie_value,
                                'session_expiry' => time() + 3600 * 48
                            ],
                            ['%s', '%s', '%s', '%d']
                        );
                    }
                }
            } catch (Exception $e) {
}
        }

        $myPublicIP = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
        $details = $this->ip_details($myPublicIP);
        $get_country = '';
        $city = isset($details->city) ? $details->city : '';
        $country_code = isset($details->country) ? $details->country : '';
        $country_keys = array_keys($countries);
        if (in_array($country_code, $country_keys)) {
            $get_country .= $countries[$country_code];
        }
        $country_name = !empty($city) && !empty($get_country) ? $city . ',' . $get_country : '--';

        $cart_url = str_replace(wp_parse_url($woocommerce->cart->get_checkout_url(), PHP_URL_SCHEME) . '://', '', $woocommerce->cart->get_checkout_url());
        $shop_page_url = get_permalink(get_option('woocommerce_shop_page_id'));
        $shop_page_url = str_replace(wp_parse_url($shop_page_url, PHP_URL_SCHEME) . '://', '', $shop_page_url);
        $myaccount_page_url = get_permalink(get_option('woocommerce_myaccount_page_id'));
        $myaccount_page_url = str_replace(wp_parse_url($myaccount_page_url, PHP_URL_SCHEME) . '://', '', $myaccount_page_url);
        $checkout_url = str_replace(wp_parse_url($woocommerce->cart->get_checkout_url(), PHP_URL_SCHEME) . '://', '', $woocommerce->cart->get_checkout_url());
        $site_url = str_replace(wp_parse_url(site_url(), PHP_URL_SCHEME) . '://', '', site_url());
        $request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
        $post_id = url_to_postid($site_url . $request_uri);
        $page_title = get_the_title($post_id) ?: 'Unknown';
        if (preg_match("/product/", $this->current_url)) $page_title = get_the_title($post_id);
        if (preg_match("/cart/", $this->current_url)) $page_title = "Cart";
        if (preg_match("/checkout/", $this->current_url)) $page_title = "Checkout";
        if (preg_match("/my-account/", $this->current_url)) $page_title = "My-account";
        if (preg_match("/shop/", $this->current_url)) $page_title = "Shop";

        $post_type = get_post_type($post_id);
        $product = $post_type == 'product' ? get_the_title($post_id) : '';

        $get_cart_items = $woocommerce->cart->get_cart();
        $cart_items = [];
        foreach ($get_cart_items as $item => $values) {
            $_product = $values['data']->post;
            $cart_items[] = $_product->post_title;
        }
        $cart_items = json_encode($cart_items);

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $id = $wpdb->get_results($wpdb->prepare("SELECT ID, post_date FROM {$wpdb->posts} WHERE post_status IN (%s, %s)", 'wc-pending', 'wc-on-hold'), ARRAY_A);
        foreach ($id as $val) {
            $prod_id = $val['ID'];
            $diff = strtotime(current_time('Y-m-d H:i:s')) - strtotime($val['post_date']);
            $time_diff = round($diff / 3600);
            $order = wc_get_order($prod_id);
            if ($order && $time_diff >= 1) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                $check_entry = $wpdb->get_results($wpdb->prepare("SELECT order_id FROM wci_abandon_cart WHERE order_id = %d", $prod_id), ARRAY_A);
                if (empty($check_entry)) {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                    $wpdb->insert('wci_abandon_cart', [
                        'user_email' => $order->get_billing_email(),
                        'order_id' => $prod_id,
                        'date' => $val['post_date'],
                        'time_difference' => $time_diff
                    ]);
                } else {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                    $wpdb->update('wci_abandon_cart', ['time_difference' => $time_diff], ['order_id' => $prod_id]);
                }
            }
        }

        $current_user = wp_get_current_user();
        if (is_user_logged_in()) {
            $user_id = $current_user->ID;
            $user_email = $current_user->user_email;
            $user_name = $current_user->display_name;
            $is_user = "1";
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $user_session = $wpdb->get_results($wpdb->prepare("SELECT * FROM wci_maintain_session WHERE session_key = %s", $user_id));
            $session_id = !empty($user_session) ? $user_session[0]->session_id : null;
            $session_key = $user_id;
            $session_val = $this->wci_cookie_value;
        } else {
            $session_key = $temp_session_key;
            $session_val = $this->wci_cookie_value;
            $session_id = $this->wci_get_session_id($session_key);
            $guest_unique_id = substr($session_key, -4);
            $user_name = "Guest_" . $guest_unique_id;
            $user_email = !empty($wci_guest_email) ? $wci_guest_email : '';
            $is_user = "0";
        }

        $wci_cookie_key = isset( $_COOKIE['wci_unique_key'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['wci_unique_key'] ) ) : ''; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Class-level variable.
        $wci_global[$wci_cookie_key]['req'] = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : ''; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Class-level variable.
        $wci_global[$wci_cookie_key]['ip'] = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : ''; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Class-level variable.
        $wci_global[$wci_cookie_key]['country'] = $country_name; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Class-level variable.
        $wci_global[$wci_cookie_key]['ajaxurl'] = admin_url('admin-ajax.php'); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Class-level variable.
        $wci_global[$wci_cookie_key]['page_url'] = $this->current_url; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Class-level variable.
        $wci_global[$wci_cookie_key]['prod_id'] = $post_id; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Class-level variable.
        $wci_global[$wci_cookie_key]['page_title'] = $page_title; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Class-level variable.
        $wci_global[$wci_cookie_key]['product'] = $product; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Class-level variable.
        $wci_global[$wci_cookie_key]['cart_items'] = $cart_items; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Class-level variable.
        $wci_global[$wci_cookie_key]['user_email'] = $user_email; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Class-level variable.
        $wci_global[$wci_cookie_key]['user_name'] = $user_name; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Class-level variable.
        $wci_global[$wci_cookie_key]['is_user'] = $is_user; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Class-level variable.
        $wci_global[$wci_cookie_key]['session_id'] = $session_id; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Class-level variable.
        $wci_global[$wci_cookie_key]['session_key'] = $session_key; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Class-level variable.
        $wci_global[$wci_cookie_key]['session_val'] = $session_val; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Class-level variable.

        $js_glob_vars = $wci_global;
        unset($js_glob_vars[$wci_cookie_key]['cart_items']);
        unset($js_glob_vars[$wci_cookie_key]['session_val']);

        if ($user_email && !email_exists($user_email)) {
            $this->convert_guest($user_name, $user_email);
        }

        if ($current_url == $cart_url || $current_url == $shop_page_url || $current_url == $myaccount_page_url || $current_url == $checkout_url || $post_id != 0) {
            wp_enqueue_script('jquery');
            wp_enqueue_script('d3.min.js', 'https://d3js.org/d3.v7.min.js', [], SMACK_CCP_PLUGIN_VERSION, true);
            wp_enqueue_script('timeSpent', SMACK_CCP_PLUGIN_ASSETS_URL . 'js/wci_timespent.js', ['jquery'], SMACK_CCP_PLUGIN_VERSION, true);
            wp_localize_script('timeSpent', 'time_spent_global_vars', [
                'ajaxurl' => admin_url('admin-ajax.php'),
                'wci_global_vals' => json_encode($js_glob_vars),
            ]);
        }

        wp_send_json_success(['message' => 'Tracking history processed']);
    }

     public function sync_order_to_crt($order_id, $form_data)
    {
        $capturer = new CapturingProcessClassPRO();

        $sync_option = isset($form_data['syncOption']) ? $form_data['syncOption'] : 'CRM_DataBucket';
        $data = [
            'order_id' => $order_id,
            'credentials_id' => $form_data['credentials_id'],
            'ecom_crm' => $form_data['Credentials'],
            'module' => $form_data['module'],
            'duplicate_handling' => $form_data['Duplicate'],
            'lead_owner' => $form_data['Lead'],
        ];

        if ($sync_option === 'CRM_DataBucket') {
            $result = $capturer->ecom_mapped_submission($data);
        } elseif ($sync_option === 'Helpdesk_DataBucket') {
            $result = $capturer->ecom_create_ticket($data, $form_data['Credentials'], $order_id);
        } else {
            $result = ['status' => 'error', 'message' => 'Invalid sync option selected.'];
        }

        return $result;
    }

    public function WCI_order_status_completed($order_id) {
        if ($this->debug_mode) {
}
        global $wpdb;
        $order_status = "Completed";
        try {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $check_order_id = $wpdb->get_results($wpdb->prepare("SELECT * FROM wci_successful_purchases WHERE order_id = %d", $order_id));
            if (!empty($check_order_id)) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                $wpdb->update('wci_successful_purchases', ['order_status' => $order_status], ['order_id' => $order_id], ['%s'], ['%d']);
            }
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $checkorder_in_session = $wpdb->get_results($wpdb->prepare("SELECT order_id FROM wci_user_session WHERE order_id = %d", $order_id));
            if (!empty($checkorder_in_session)) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                $wpdb->update('wci_user_session', ['payment_success' => '1'], ['order_id' => $order_id], ['%d'], ['%d']);
            }
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $wpdb->update($wpdb->prefix . 'smack_lead_data', ['status' => 'synced'], ['order_id' => $order_id], ['%s'], ['%d']);
        } catch (Exception $e) {
}
    }

    public function wci_track_cart_info() {
        if ($this->debug_mode) {
}
        check_ajax_referer('smack-ccp-nonce', 'securekey');
        global $wci_global, $wpdb;
        $prodId = isset($_POST['add-to-cart']) ? intval($_POST['add-to-cart']) : 0;
        $ajax_prod_Id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;

        $new_prod_id = $prodId ?: $ajax_prod_Id;
        if (!$new_prod_id) return;

        $my_prod_title = get_the_title($new_prod_id) ?: 'Unknown Product';
        $date = gmdate('Y-m-d H:i:s', current_time('timestamp', 0));
        $date_without_time = gmdate('Y-m-d', current_time('timestamp', 0));
        $button_name = "AddToCart";

        foreach ($wci_global as $global_val) {
            $ip = $global_val['ip'];
            $country = $global_val['country'];
            $page_url = $global_val['page_url'];
            $user_email = $global_val['user_email'];
            $user_name = $global_val['user_name'];
            $session_id = $global_val['session_id'];
            $session_key = $global_val['session_key'];
        }

        $user_email = empty($user_email) ? '' : sanitize_email($user_email);
        if (isset($session_id) && $session_id != "") {
            try {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                $wpdb->insert('wci_events', [
                    'session_id' => $session_id,
                    'session_key' => $session_key,
                    'user_id' => $user_name,
                    'user_email' => $user_email,
                    'user_ip' => $ip,
                    'country' => $country,
                    'prod_id' => $new_prod_id,
                    'product' => $my_prod_title,
                    'button_name' => $button_name,
                    'page_url' => $page_url,
                    'date' => $date,
                    'count' => '1',
                    'date_without_time' => $date_without_time
                ], ['%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%d', '%s']);
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                $wpdb->insert('wci_user_session', [
                    'session_id' => $session_id,
                    'user_id' => $session_key,
                    'user_name' => $user_name,
                    'country' => $country,
                    'is_cart' => '1',
                    'product_key' => $new_prod_id,
                    'product_data' => $my_prod_title,
                    'session_value' => $this->wci_cookie_value,
                    'date' => $date
                ], ['%d', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s']);
            } catch (Exception $e) {
}
        }
    }

    public function wci_track_coupon_info() {
        if ($this->debug_mode) {
}
        global $wci_global, $wpdb;
        $date = gmdate('Y-m-d H:i:s', current_time('timestamp', 0));
        $date_without_time = gmdate('Y-m-d', current_time('timestamp', 0));
        $button_name = "ApplyCoupon";

        foreach ($wci_global as $global_val) {
            $ip = $global_val['ip'] ?? '';
            $country = $global_val['country'] ?? '';
            $page_url = $global_val['page_url'] ?? '';
            $prod_id = $global_val['prod_id'] ?? 0;
            $cart_items = $global_val['cart_items'] ?? '[]';
            $user_email = $global_val['user_email'] ?? '';
            $user_name = $global_val['user_name'] ?? '';
            $session_id = $global_val['session_id'] ?? 0;
            $session_key = $global_val['session_key'] ?? '';
        }

        $product = '';
        $decode_cart_items = json_decode($cart_items);
        foreach ($decode_cart_items as $cart_vals) {
            $product .= sanitize_text_field($cart_vals) . ",";
        }
        $product = rtrim($product, ",");

        $user_email = empty($user_email) ? '' : sanitize_email($user_email);
        if (isset($session_id) && $session_id != "") {
            try {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                $wpdb->insert('wci_events', [
                    'session_id' => $session_id,
                    'session_key' => $session_key,
                    'user_id' => $user_name,
                    'user_email' => $user_email,
                    'user_ip' => $ip,
                    'country' => $country,
                    'prod_id' => $prod_id,
                    'product' => $product,
                    'button_name' => $button_name,
                    'page_url' => $page_url,
                    'date' => $date,
                    'count' => '1',
                    'date_without_time' => $date_without_time
                ], ['%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%d', '%s']);
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                $wpdb->insert('wci_user_session', [
                    'session_id' => $session_id,
                    'user_id' => $session_key,
                    'user_name' => $user_name,
                    'country' => $country,
                    'product_data' => $product,
                    'session_value' => $this->wci_cookie_value,
                    'date' => $date
                ], ['%d', '%s', '%s', '%s', '%s', '%s', '%s']);
            } catch (Exception $e) {
}
        }
    }

    public function thankyou($order_id) {
        if ($this->debug_mode) {
}
        global $wpdb;
        $current_user = wp_get_current_user();
        $session_key = is_user_logged_in() ? $current_user->ID : $this->get_wci_session_key();
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $user_session = $wpdb->get_results($wpdb->prepare("SELECT session_id, user_id FROM wci_activity WHERE session_key = %s ORDER BY id DESC", $session_key));
        $session_id = !empty($user_session) ? $user_session[0]->session_id : null;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $get_id = $wpdb->get_results($wpdb->prepare("SELECT id FROM wci_user_session WHERE session_id = %s AND is_payment = '1' AND order_id = 0", $session_id));
        $id = !empty($get_id) ? $get_id[0]->id : null;

        if (!empty($id)) {
            try {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                $wpdb->update('wci_user_session', ['order_id' => $order_id], ['session_id' => $session_id, 'order_id' => 0], ['%d'], ['%d', '%d']);
            } catch (Exception $e) {
}
        }

        $order = wc_get_order($order_id);
        if (!$order) {
return;
        }

        $total_price = $order->get_total();
        $coupon = $order->get_used_coupons();
        $coupon_code = !empty($coupon) ? $coupon[0] : 'None';
        $coupon_details = new WC_Coupon($coupon_code);
        $coupon_amount = !empty($coupon) ? $coupon_details->coupon_amount : '--';
        $coupon_discount = !empty($coupon) ? $coupon_details->discount_type : '--';
        $order_status = $order->get_status();
        $items = $order->get_items();
        $pro_name = '';
        foreach ($items as $item_vals) {
            $pro_name .= $item_vals['name'] . ",";
        }
        $pro_name = rtrim($pro_name, ",");

        $order_email = $order->get_billing_email();
        $customer = get_userdata($order->get_customer_id());
        $order_cust_name = $customer ? $customer->display_name : ($user_session[0]->user_id ?? '');

        try {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $wpdb->insert('wci_successful_purchases', [
                'user_name' => $order_cust_name,
                'user_email' => $order_email,
                'order_id' => $order_id,
                'order_status' => $order_status,
                'date' => $order->get_date_created()->date('Y-m-d H:i:s'),
                'products' => $pro_name,
                'coupon_code' => $coupon_code,
                'coupon_amount' => $coupon_amount,
                'total_price' => $total_price,
                'discount_type' => $coupon_discount
            ], ['%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%f', '%s']);
        } catch (Exception $e) {
}
    }

    public function wci_track_checkout_info($checkout_info) {
        if ($this->debug_mode) {
}
        global $wci_global, $wpdb;
        $date = gmdate('Y-m-d H:i:s', current_time('timestamp', 0));
        $date_without_time = gmdate('Y-m-d', current_time('timestamp', 0));
        $button_name = "Checkout";

        foreach ($wci_global as $global_val) {
            $ip = $global_val['ip'] ?? '';
            $country = $global_val['country'] ?? '';
            $page_url = $global_val['page_url'] ?? '';
            $prod_id = $global_val['prod_id'] ?? 0;
            $cart_items = $global_val['cart_items'] ?? '[]';
            $user_email = $global_val['user_email'] ?? '';
            $user_name = $global_val['user_name'] ?? '';
            $session_id = $global_val['session_id'] ?? 0;
            $session_key = $global_val['session_key'] ?? '';
        }

        $product = '';
        $decode_cart_items = json_decode($cart_items);
        foreach ($decode_cart_items as $cart_vals) {
            $product .= sanitize_text_field($cart_vals) . ",";
        }
        $product = rtrim($product, ",");

        $user_email = empty($user_email) ? '' : sanitize_email($user_email);
        if ($session_id) {
            try {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                $wpdb->insert('wci_events', [
                    'session_id' => $session_id,
                    'session_key' => $session_key,
                    'user_id' => $user_name,
                    'user_email' => $user_email,
                    'user_ip' => $ip,
                    'country' => $country,
                    'prod_id' => $prod_id,
                    'product' => $product,
                    'button_name' => $button_name,
                    'page_url' => $page_url,
                    'date' => $date,
                    'count' => '1',
                    'date_without_time' => $date_without_time
                ], ['%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%d', '%s']);
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                $wpdb->insert('wci_user_session', [
                    'session_id' => $session_id,
                    'user_id' => $session_key,
                    'user_name' => $user_name,
                    'country' => $country,
                    'product_data' => $product,
                    'is_checkout' => '1',
                    'session_value' => $this->wci_cookie_value,
                    'date' => $date
                ], ['%d', '%s', '%s', '%s', '%s', '%d', '%s', '%s']);
            } catch (Exception $e) {
}
        }
    }

    public function wci_track_payment_info($order_id) {
        if ($this->debug_mode) {
}
        global $wci_global, $wpdb;
        $date = gmdate('Y-m-d H:i:s', current_time('timestamp', 0));
        $date_without_time = gmdate('Y-m-d', current_time('timestamp', 0));
        $get_payment_method = isset($_POST['payment_method']) ? \sanitize_text_field( wp_unslash( $_POST['payment_method'] ) ) : 'default'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Called from WooCommerce order hook; nonce not applicable.
        $button_name = match ($get_payment_method) {
            'cod' => 'CashOnDelivery',
            'bacs' => 'DirectBankTransfer',
            'paypal' => 'ProceedToPaypal',
            'cheque' => 'ChequePayment',
            default => 'Payment',
        };

        foreach ($wci_global as $global_val) {
            $ip = $global_val['ip'];
            $country = $global_val['country'];
            $page_url = $global_val['page_url'];
            $prod_id = $global_val['prod_id'];
            $cart_items = $global_val['cart_items'];
            $user_email = $global_val['user_email'];
            $user_name = $global_val['user_name'];
            $session_id = $global_val['session_id'];
            $session_key = $global_val['session_key'];
        }

        $product = '';
        $decode_cart_items = json_decode($cart_items);
        foreach ($decode_cart_items as $cart_vals) {
            $product .= \sanitize_text_field($cart_vals) . ",";
        }
        $product = rtrim($product, ",");

        $user_email = empty($user_email) ? '' : \sanitize_email($user_email);
        if ($session_id) {
            try {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                $wpdb->insert('wci_events', [
                    'session_id' => $session_id,
                    'session_key' => $session_key,
                    'user_id' => $user_name,
                    'user_email' => $user_email,
                    'user_ip' => $ip,
                    'country' => $country,
                    'prod_id' => $prod_id,
                    'product' => $product,
                    'button_name' => $button_name,
                    'page_url' => $page_url,
                    'date' => $date,
                    'count' => '1',
                    'date_without_time' => $date_without_time
                ], ['%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%d', '%s']);
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                $wpdb->insert('wci_user_session', [
                    'session_id' => $session_id,
                    'user_id' => $session_key,
                    'user_name' => $user_name,
                    'country' => $country,
                    'product_data' => $product,
                    'is_payment' => '1',
                    'session_value' => $this->wci_cookie_value,
                    'date' => $date
                ], ['%d', '%s', '%s', '%s', '%s', '%d', '%s', '%s']);

                $createaccount = isset($_POST['createaccount']) ? sanitize_text_field( wp_unslash( $_POST['createaccount'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Called from WooCommerce order hook; nonce not applicable.
                if ( '1' === $createaccount ) {
                    $new_wci_guest_email = isset( $_POST['billing_email'] ) ? \sanitize_email( wp_unslash( $_POST['billing_email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Called from WooCommerce order hook; nonce not applicable.
                    $get_wci_guest_user_id = get_user_by('email', $new_wci_guest_email);
                    if ($get_wci_guest_user_id) {
                        $wci_guest_converted_userid = $get_wci_guest_user_id->data->ID;
                        $wci_display_name = $get_wci_guest_user_id->data->display_name;
                        update_option('wci_converted_id_' . $session_key, $wci_guest_converted_userid);
                        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                        $wpdb->update('wci_activity', [
                            'session_key' => $wci_guest_converted_userid,
                            'user_id' => $wci_display_name,
                            'user_email' => $new_wci_guest_email,
                            'is_user' => '1'
                        ], ['session_key' => $session_key], ['%d', '%s', '%s', '%d'], ['%s']);
                        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                        $wpdb->update('wci_events', [
                            'session_key' => $wci_guest_converted_userid,
                            'user_id' => $wci_display_name,
                            'user_email' => $new_wci_guest_email
                        ], ['session_key' => $session_key], ['%d', '%s', '%s'], ['%s']);
                        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                        $wpdb->update('wci_user_session', [
                            'user_id' => $wci_guest_converted_userid,
                            'user_name' => $wci_display_name
                        ], ['user_id' => $session_key], ['%d', '%s'], ['%s']);
                    }
                }
            } catch (\Exception $e) {
}
        }
    }

    public function WCI_order_status_failed($order_id) {
        if ($this->debug_mode) {
}
        global $wpdb;
        $order_status = "Failed";
        try {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $check_order_id = $wpdb->get_results($wpdb->prepare("SELECT * FROM wci_successful_purchases WHERE order_id = %d", $order_id));
            if (!empty($check_order_id)) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                $wpdb->update('wci_successful_purchases', ['order_status' => $order_status], ['order_id' => $order_id], ['%s'], ['%d']);
            }
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $checkorder_in_session = $wpdb->get_results($wpdb->prepare("SELECT order_id FROM wci_user_session WHERE order_id = %d", $order_id));
            if (!empty($checkorder_in_session)) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                $wpdb->update('wci_user_session', ['payment_failure' => '1'], ['order_id' => $order_id], ['%d'], ['%d']);
            }
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $wpdb->update($wpdb->prefix . 'smack_lead_data', ['status' => 'failed'], ['order_id' => $order_id], ['%s'], ['%d']);
        } catch (\Exception $e) {
}
    }

    public function send_order_info_new($order) {
        if ($this->debug_mode) {
}
        $this->send_order_info($order->get_id(), [], []);
    }

    public function send_order_info($order_id, $data = [], $posted = [], $force = false) {
        if ($this->debug_mode) {
}
        global $wpdb;
        $order = \wc_get_order($order_id);
        if (!$order || !is_a($order, 'WC_Order') || is_a($order, 'WC_Order_Refund')) {
            return;
        }

        $user_id = $order->get_user_id();
        $email = $order->get_billing_email();
        $lead_data = [
            'first_name' => $order->get_billing_first_name(),
            'last_name' => $order->get_billing_last_name(),
            'email' => $email,
            'phone' => $order->get_billing_phone(),
            'company' => $order->get_billing_company(),
            'address_1' => $order->get_billing_address_1(),
            'address_2' => $order->get_billing_address_2(),
            'city' => $order->get_billing_city(),
            'state' => $order->get_billing_state(),
            'postcode' => $order->get_billing_postcode(),
            'country' => $order->get_billing_country(),
            'order_total' => $order->get_total(),
            'items' => [],
        ];
        foreach ($order->get_items() as $item) {
            $product = $item->get_product();
            $lead_data['items'][] = [
                'name' => $product ? $product->get_name() : $item['name'],
                'sku' => $product ? $product->get_sku() : 'N/A',
                'price' => $item->get_total(),
                'quantity' => $item->get_quantity(),
            ];
        }

        try {
            $unified_settings_raw = \get_option('smack_ccp_woocommerce_settings', []);
            $unified_settings = (is_string($unified_settings_raw) && !empty($unified_settings_raw)) ? \json_decode($unified_settings_raw, true) : (is_array($unified_settings_raw) ? $unified_settings_raw : []);

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $wpdb->insert(
                $wpdb->prefix . 'smack_lead_data',
                [
                    'order_id' => $order_id,
                    'user_id' => $user_id ?: 0,
                    'email' => $email,
                    'lead_data' => \wp_json_encode($lead_data),
                    'crm_type' => $unified_settings['sync_as'] ?? 'Leads',
                    'status' => 'pending',
                ],
                ['%d', '%d', '%s', '%s', '%s', '%s']
            );
        } catch (Exception $e) {
}
        
        $this->sync_order_data($order_id, null, $force);
    }

    private function sync_order_data($order_id, $raw_data = null, $force = false) {
        global $wpdb;

        // 1. Instant local process lock — skip if force (manual sync)
        if (isset(self::$sync_lock_cache[$order_id])) {
            return;
        }
        self::$sync_lock_cache[$order_id] = true;

        // 2. Strict database/transient lock — Lock to prevent duplicates from overlapping hooks or duplicate AJAX requests
        $lock_key = 'smack_ccp_sync_lock_' . $order_id;
        if (\get_transient($lock_key)) {
            return; // Order is already being synced right now
        }
        $lock_duration = $force ? 15 : 120; // 15 seconds for manual force, 2 mins for auto trigger
        \set_transient($lock_key, '1', $lock_duration);

        // 1. Check if auto-sync is enabled globally for WooCommerce
        $auto_sync = \get_option('smack_ccp_woocommerce_auto_sync', 'off');
        if ($auto_sync !== 'on' && $auto_sync !== '1' && !$force) {
            if ($this->debug_mode) {
                // error_log("CCP WooCommerce Sync: Skipped order $order_id because Auto-Sync is disabled.");
            }
            return;
        }

        // 2. Load unified WooCommerce sync settings
        $unified_settings_raw = \get_option('smack_ccp_woocommerce_settings', []);
        $unified_settings = (is_string($unified_settings_raw) && !empty($unified_settings_raw)) ? \json_decode($unified_settings_raw, true) : (is_array($unified_settings_raw) ? $unified_settings_raw : []);
        
        $credentials_id = $unified_settings['credentials_id'] ?? '';
        $module = $unified_settings['sync_as'] ?? 'Leads';
        $mapping = $unified_settings['mapping'] ?? [];

        if (empty($credentials_id) || empty($module) || empty($mapping)) {
            // Log a "not configured" entry so the user can see why the sync didn't run
            if ($force && !empty($credentials_id)) {
                $log_handler = \SmackCoders\CCP\SmackLogHandler::get_instance();
                $form_id = $this->get_or_create_wc_log_form_id($credentials_id);
                if ($form_id) {
                    $log_handler->ccp_track_history([
                        'form_id'         => $form_id,
                        'provider'        => 'unknown',
                        'credential_id'   => $credentials_id,
                        'module'          => $module ?: 'Leads',
                        'crm_payload'     => [],
                        'submission_data' => ['order_id' => $order_id],
                        'status'          => 'failed',
                        'return_id'       => '',
                        'message'         => 'WooCommerce sync not fully configured: field mapping is missing. Please save your Configuration Mapping first.',
                        'response'        => [],
                    ]);
                }
            }
            return; // Not fully configured
        }

        // 3. Resolve Provider
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT provider_id FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d",
            $credentials_id
        ), ARRAY_A);

        if (empty($row) || empty($row['provider_id'])) {
            return;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $provider = $wpdb->get_var($wpdb->prepare(
            "SELECT provider_name FROM {$wpdb->prefix}smack_ccp_provider_list WHERE id = %d",
            $row['provider_id']
        ));

        if (empty($provider)) {
            return;
        }

        // 4. Extract Billing Fields & Order info
        if ($raw_data) {
            $billing = [
                'billing_email' => $raw_data['billing_email'],
                'billing_first_name' => $raw_data['billing_first_name'],
                'billing_last_name' => $raw_data['billing_last_name'],
                'billing_company' => '',
                'billing_phone' => $raw_data['billing_phone'],
                'billing_address_1' => $raw_data['billing_address_1'],
                'billing_address_2' => '',
                'billing_city' => $raw_data['billing_city'],
                'billing_state' => $raw_data['billing_state'],
                'billing_postcode' => $raw_data['billing_postcode'],
                'billing_country' => $raw_data['billing_country']
            ];
            $items = $raw_data['items'];
            $order_status = $raw_data['status'];
            $order_total = $raw_data['order_total'];
            $user_id = 0;
        } else {
            $order = wc_get_order($order_id);
            if (!$order) {
                return;
            }
            $billing = $order->get_data()['billing'];
            $shipping = $order->get_data()['shipping'];
            foreach ($billing as $key => $val) {
                $billing['billing_' . $key] = $val;
            }
            foreach ($shipping as $key => $val) {
                $billing['shipping_' . $key] = $val;
            }
            $billing['billing_full_name'] = $order->get_billing_first_name() . ' ' . $order->get_billing_last_name();
            $billing['shipping_full_name'] = $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name();
            $billing['Order_Date'] = $order->get_date_created() ? $order->get_date_created()->date('Y-m-d H:i:s') : '';
            $billing['Payment_Method'] = $order->get_payment_method_title();
            $billing['Customer_Note'] = $order->get_customer_note();
            $billing['Order_Currency'] = $order->get_currency();
            
            // New fields
            $billing['Order_Tax_Total'] = $order->get_total_tax();
            $billing['Order_Shipping_Total'] = $order->get_shipping_total();
            $billing['Order_Discount_Total'] = $order->get_discount_total();
            
            $coupons = $order->get_coupon_codes();
            $billing['Order_Coupons'] = !empty($coupons) ? implode(', ', $coupons) : '';
            
            $item_summary = [];
            foreach ($order->get_items() as $item) {
                $item_summary[] = $item->get_name() . ' (x' . $item->get_quantity() . ')';
            }
            $billing['Cart_Summary'] = implode(', ', $item_summary);

            $items = $order->get_items();
            $order_status = $order->get_status();
            $order_total = $order->get_total();
            $user_id = (int)$order->get_user_id();
        }

        // 5. Get WC form field labels exactly like we passed to frontend
        $wc_field_labels = [
            'billing_first_name' => 'Billing First Name',
            'billing_last_name' => 'Billing Last Name',
            'billing_full_name' => 'Billing Full Name',
            'billing_company' => 'Billing Company',
            'billing_address_1' => 'Billing Address 1',
            'billing_address_2' => 'Billing Address 2',
            'billing_city' => 'Billing City',
            'billing_state' => 'Billing State',
            'billing_postcode' => 'Billing Postcode',
            'billing_country' => 'Billing Country',
            'billing_email' => 'Billing Email',
            'billing_phone' => 'Billing Phone',
            'shipping_first_name' => 'Shipping First Name',
            'shipping_last_name' => 'Shipping Last Name',
            'shipping_full_name' => 'Shipping Full Name',
            'shipping_company' => 'Shipping Company',
            'shipping_address_1' => 'Shipping Address 1',
            'shipping_address_2' => 'Shipping Address 2',
            'shipping_city' => 'Shipping City',
            'shipping_state' => 'Shipping State',
            'shipping_postcode' => 'Shipping Postcode',
            'shipping_country' => 'Shipping Country',
            'Order_Total' => 'Order Total',
            'Order_ID'    => 'Order ID',
            'Order_Status'=> 'Order Status',
            'Customer_ID' => 'Customer ID',
            'Order_Date'  => 'Order Date',
            'Payment_Method' => 'Payment Method',
            'Shipping_Method' => 'Shipping Method',
            'Customer_Note' => 'Customer Note',
            'Order_Currency' => 'Order Currency',
            'Order_Tax_Total' => 'Order Tax Total',
            'Order_Shipping_Total' => 'Order Shipping Total',
            'Order_Discount_Total' => 'Order Discount Total',
            'Order_Coupons' => 'Order Coupons',
            'Cart_Summary'  => 'Cart Summary',
        ];
        $billing['Order_ID'] = $order_id;
        $billing['Order_Total'] = $order_total;
        $billing['Order_Status'] = $order_status;
        $billing['Customer_ID'] = $user_id;

        // 6. Map WooCommerce fields to CRM fields using saved mapping
        $crm_payload = [];
        foreach ($billing as $wc_key => $wc_val) {
            $wc_label = $wc_field_labels[$wc_key] ?? $wc_key;
            // Iterate over all mappings
            foreach ($mapping as $crm_field => $mapped_wc_label) {
                // If the user selected this WC field (either by key or label)
                if ($mapped_wc_label === $wc_label || $mapped_wc_label === $wc_key) {
                    
                    $final_val = $wc_val;
                    // Salesforce Picklist handling: Convert ISO codes to full names for standard Country/State fields
                    if ($provider === 'salesforce') {
                        // If field contains 'Country' but NOT 'Code', it likely expects the full name
                        if (stripos($crm_field, 'Country') !== false && stripos($crm_field, 'Code') === false) {
                            $final_val = \WC()->countries->countries[$wc_val] ?? $wc_val;
                        } 
                        // If field contains 'State' but NOT 'Code', it likely expects the full name
                        elseif (stripos($crm_field, 'State') !== false && stripos($crm_field, 'Code') === false) {
                            $country_iso = (strpos($wc_key, 'shipping') !== false) ? ($billing['shipping_country'] ?? '') : ($billing['billing_country'] ?? '');
                            if (!empty($country_iso) && isset(\WC()->countries->states[$country_iso][$wc_val])) {
                                $final_val = \WC()->countries->states[$country_iso][$wc_val];
                            }
                        }
                    }

                    $crm_payload[$crm_field] = $final_val;
                }
            }
        }

        if (empty($crm_payload)) {
            // Log a "nothing mapped" entry so the user sees the attempt
            $log_handler = \SmackCoders\CCP\SmackLogHandler::get_instance();
            $form_id = $this->get_or_create_wc_log_form_id($credentials_id);
            if ($form_id) {
                $log_handler->ccp_track_history([
                    'form_id'         => $form_id,
                    'provider'        => $provider,
                    'credential_id'   => $credentials_id,
                    'module'          => $module,
                    'crm_payload'     => [],
                    'submission_data' => $billing,
                    'status'          => 'failed',
                    'return_id'       => '',
                    'message'         => "WooCommerce Sync: No fields matched the saved mapping for Order #$order_id. Please check your Configuration Mapping.",
                    'response'        => [],
                ]);
            }
            return; // Nothing mapped
        }

        // 7. Instantiate Auth Class 
        $instance = null;
        switch ($provider) {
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

        if (!$instance || !method_exists($instance, 'sync_data')) {
            return;
        }

        // 8. Fire request to CRM
        $result = $instance->sync_data($credentials_id, $module, $crm_payload);

        if (is_wp_error($result)) {
            $result = [
                'status'  => 'failed',
                'id'      => '',
                'message' => $result->get_error_message(),
                'response' => []
            ];
        }

        // 9. Mark synced if successful
        if (isset($result['status']) && $result['status'] === 'success') {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $wpdb->update(
                $wpdb->prefix . 'smack_lead_data',
                ['status' => 'synced'],
                ['order_id' => $order_id, 'crm_type' => $module],
                ['%s'],
                ['%d', '%s']
            );
        }

        // 10. Track history in central log table
        $log_handler = \SmackCoders\CCP\SmackLogHandler::get_instance();
        
        $form_id = $this->get_or_create_wc_log_form_id($credentials_id);

        if ($form_id) {
            $log_handler->ccp_track_history([
                'form_id'         => $form_id,
                'provider'        => $provider,
                'credential_id'   => $credentials_id,
                'module'          => $module,
                'crm_payload'     => $crm_payload,
                'submission_data' => $billing,
                'status'          => ($result['status'] ?? 'failed'),
                'return_id'       => ($result['id'] ?? ($result['return_id'] ?? '')),
                'message'         => ($result['message'] ?? 'WooCommerce Sync'),
                'response'        => ($result['response'] ?? $result),
            ]);
        }
    }

    private function get_or_create_wc_log_form_id($credentials_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'smack_ccp_form_handlers';
        
        // Get provider name
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedIdentifierPlaceholder -- Custom table queries; %i requires WP 6.2+.
        $provider = $wpdb->get_var($wpdb->prepare(
            "SELECT p.provider_name FROM %i p
             JOIN %i c ON p.id = c.provider_id
             WHERE c.id = %d",
            $wpdb->prefix . 'smack_ccp_provider_list',
            $wpdb->prefix . 'smack_ccp_credentials',
            $credentials_id
        ));
        $display_provider = !empty($provider) ? ' - ' . ucfirst(str_replace(['_', 'helpdesk', 'plus'], ['', ' Desk', ' Plus'], $provider)) : '';
        $form_name = 'WooCommerce Sync Settings' . $display_provider;

        // Try to find an existing one for this credential
        $id = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM %i WHERE credentials_id = %d AND form_type = 'woocommerce_sync' LIMIT 1",
            $table,
            $credentials_id
        ));
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

        if ($id) {
            // Update name in case it changed
            // phpcs:ignore
            $wpdb->update($table, ['form_name' => $form_name], ['id' => $id]);
            return $id;
        }

        // Create a hidden dummy record for logging purposes
        // phpcs:ignore
        $wpdb->insert($table, [
            'credentials_id' => $credentials_id,
            'form_name'      => $form_name,
            'shortcode'      => '[woocommerce_sync]',
            'module'         => 'WooCommerce',
            'mapping'        => json_encode([]),
            'form_type'      => 'woocommerce_sync',
            'status'         => 'active',
            'is_delete'      => 0
        ]);

        return $wpdb->insert_id;
    }


    public function convert_lead_into_contact($order_id) {
        if ($this->debug_mode) {
}
        $ecom_module_selected = get_option('ecom_wc_module');
        $convert_lead = get_option('ecom_wc_convert_lead');
        $crms = ['wpzohopro', 'wpzohopluspro', 'wptigerpro', 'wpsalesforcepro', 'wpsugarpro', 'freshsales'];
        global $wpdb;

        $order = wc_get_order($order_id);
        if (!$order) {
return;
        }

        // phpcs:ignore
        $get_lead_id = $wpdb->get_results($wpdb->prepare("SELECT crmid, lead_no, contact_no FROM wp_smack_ecom_info WHERE order_id = %d", $order_id));
        $ecom_lead_id = $get_lead_id[0]->crmid ?? null;
        $ecom_lead_no = $get_lead_id[0]->lead_no ?? null;
        $ecom_cont_no = $get_lead_id[0]->contact_no ?? null;

        foreach ($crms as $crm) {
            $ecom_option_name = get_option("ecom_wc_{$crm}_{$ecom_module_selected}_config");
            if (!$ecom_option_name) {
continue;
            }

            $final_sales_order_array = [];
            $product = [];

            if ($ecom_module_selected == 'Leads' && $convert_lead == 'on') {
                switch ($crm) {
                    case 'wptigerpro':
                        $final_sales_order_array = [
                            'subject' => $order->get_billing_first_name() . " SO-" . $order_id,
                            'sostatus' => 'complete',
                            'bill_street' => $order->get_billing_address_1() . ',' . $order->get_billing_address_2(),
                            'ship_street' => $order->get_shipping_address_1() . ',' . $order->get_shipping_address_2(),
                            'bill_city' => $order->get_billing_city(),
                            'ship_city' => $order->get_shipping_city(),
                            'bill_state' => $order->get_billing_state(),
                            'ship_state' => $order->get_shipping_state(),
                            'bill_code' => $order->get_billing_postcode(),
                            'ship_code' => $order->get_shipping_postcode(),
                            'bill_country' => $order->get_billing_country(),
                            'ship_country' => $order->get_shipping_country(),
                            'hdnGrandTotal' => $order->get_total(),
                            'assigned_user_id' => $ecom_option_name['ecom_assignedto'],
                            'invoicestatus' => 'complete',
                            'purchaseorder' => $order_id,
                        ];
                        // phpcs:ignore
                        $get_ecom_products = $wpdb->get_results($wpdb->prepare("SELECT product_id FROM wp_smack_ecom_info WHERE order_id = %d", $order_id));
                        $explode_prod_ids = !empty($get_ecom_products[0]->product_id) ? explode(',', $get_ecom_products[0]->product_id) : [];
                        $i = 0;
                        foreach ($order->get_items() as $item) {
                            $product[$i] = [
                                'productid' => $explode_prod_ids[$i] ?? '',
                                'quantity' => $item['qty'],
                                'listprice' => $item['line_subtotal'],
                            ];
                            $i++;
                        }
                        $final_sales_order_array['productid'] = $explode_prod_ids[0] ?? '';
                        $final_sales_order_array['LineItems'] = $product;
                        break;
                }

                require_once(SM_LB_PRO_DIR . "includes/Functions.php");
                $capture_obj = new CapturingProcessClassPRO();
                try {
                    $result = $capture_obj->ecom_convert_lead($ecom_lead_id, $order_id, $ecom_lead_no, $final_sales_order_array);
} catch (Exception $e) {
}
            }

            if ($ecom_module_selected == 'Contacts') {
                switch ($crm) {
                    case 'wptigerpro':
                        $final_sales_order_array = [
                            'subject' => $order->get_billing_first_name() . " SO-" . $order_id,
                            'sostatus' => 'complete',
                            'bill_street' => $order->get_billing_address_1() . ',' . $order->get_billing_address_2(),
                            'ship_street' => $order->get_shipping_address_1() . ',' . $order->get_shipping_address_2(),
                            'bill_city' => $order->get_billing_city(),
                            'ship_city' => $order->get_shipping_city(),
                            'bill_state' => $order->get_billing_state(),
                            'ship_state' => $order->get_shipping_state(),
                            'bill_code' => $order->get_billing_postcode(),
                            'ship_code' => $order->get_shipping_postcode(),
                            'bill_country' => $order->get_billing_country(),
                            'ship_country' => $order->get_shipping_country(),
                            'hdnGrandTotal' => $order->get_total(),
                            'assigned_user_id' => $ecom_option_name['ecom_assignedto'],
                            'contact_id' => $ecom_cont_no,
                            'invoicestatus' => 'complete',
                            'purchaseorder' => $order_id,
                        ];
                        // phpcs:ignore
                        $get_ecom_products = $wpdb->get_results($wpdb->prepare("SELECT product_id FROM wp_smack_ecom_info WHERE order_id = %d", $order_id));
                        $explode_prod_ids = !empty($get_ecom_products[0]->product_id) ? explode(',', $get_ecom_products[0]->product_id) : [];
                        $i = 0;
                        foreach ($order->get_items() as $item) {
                            $product[$i] = [
                                'productid' => $explode_prod_ids[$i] ?? '',
                                'quantity' => $item['qty'],
                                'listprice' => $item['line_subtotal'],
                            ];
                            $i++;
                        }
                        $final_sales_order_array['productid'] = $explode_prod_ids[0] ?? '';
                        $final_sales_order_array['LineItems'] = $product;
                        break;
                }

                require_once(SM_LB_PRO_DIR . "includes/Functions.php");
                $capture_obj = new CapturingProcessClassPRO();
                try {
                    $result = $capture_obj->ecom_create_sales_order($order_id, $ecom_cont_no, $final_sales_order_array);
} catch (Exception $e) {
}
            }
        }
    }

    public function create_helpdesk_ticket($order_id) {
        if ($this->debug_mode) {
}
        $helpdesks = ['zendesk', 'freshdesk', 'wpzohodesk', 'wptigerhelpdesk'];
        global $wpdb;

        $order = wc_get_order($order_id);
        if (!$order) {
return;
        }

        $items = $order->get_items();
        $product_list = [];
        foreach ($items as $item) {
            $product_list[] = $item['name'] . ' (Qty: ' . $item['qty'] . ', Price: ' . $item['line_subtotal'] . ')';
        }
        $product_description = implode(', ', $product_list);

        foreach ($helpdesks as $helpdesk) {
            $helpdesk_option_name = get_option("ecom_wc_{$helpdesk}_ticket_config");
            if (!$helpdesk_option_name) {
continue;
            }

            $ticket_data = [
                'subject' => "Order #{$order_id} from {$order->get_billing_first_name()} {$order->get_billing_last_name()}",
                'description' => "Order ID: {$order_id}\nCustomer: {$order->get_billing_email()}\nTotal: {$order->get_total()}\nProducts: {$product_description}",
                'email' => $order->get_billing_email(),
                'priority' => 'medium',
                'status' => 'open',
                'assigned_to' => $helpdesk_option_name['ecom_assignedto'] ?? '',
            ];

            switch ($helpdesk) {
                case 'zendesk':
                    $ticket_data['ticket'] = [
                        'subject' => $ticket_data['subject'],
                        'comment' => ['body' => $ticket_data['description']],
                        'requester' => ['email' => $ticket_data['email'], 'name' => $order->get_billing_first_name() . ' ' . $order->get_billing_last_name()],
                        'priority' => $ticket_data['priority'],
                        'status' => $ticket_data['status'],
                    ];
                    break;
                case 'freshdesk':
                    $ticket_data['description'] = $ticket_data['description'];
                    $ticket_data['subject'] = $ticket_data['subject'];
                    $ticket_data['email'] = $ticket_data['email'];
                    $ticket_data['priority'] = 2;
                    $ticket_data['status'] = 2;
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

            require_once(SM_LB_PRO_DIR . "includes/Functions.php");
            $capture_obj = new CapturingProcessClassPRO();
            try {
                $result = $capture_obj->ecom_create_ticket($ticket_data, $helpdesk, $order_id);
if ($result && isset($result['ticket_id'])) {
                    // phpcs:ignore
                    $wpdb->insert('wp_smack_ecom_info', [
                        'order_id' => $order_id,
                        'helpdesk' => $helpdesk,
                        'ticket_id' => $result['ticket_id'],
                    ], ['%d', '%s', '%s']);
                }
            } catch (Exception $e) {
}
        }
    }

    public function update_helpdesk_ticket($order_id) {
        if ($this->debug_mode) {
}
        $helpdesks = ['zendesk', 'freshdesk', 'wpzohodesk', 'wptigerhelpdesk'];
        global $wpdb;

        $order = wc_get_order($order_id);
        if (!$order) {
return;
        }

        $ticket_status = $order->get_status() === 'completed' ? 'closed' : 'open';

        foreach ($helpdesks as $helpdesk) {
            $helpdesk_option_name = get_option("ecom_wc_{$helpdesk}_ticket_config");
            if (!$helpdesk_option_name) {
continue;
            }

            // phpcs:ignore
            $ticket_id = $wpdb->get_var($wpdb->prepare("SELECT ticket_id FROM wp_smack_ecom_info WHERE order_id = %d AND helpdesk = %s", $order_id, $helpdesk));
            if (!$ticket_id) {
continue;
            }

            $ticket_data = [
                'ticket_id' => $ticket_id,
                'status' => $ticket_status,
                'description' => "Order #{$order_id} status updated to {$order->get_status()}",
            ];

            switch ($helpdesk) {
                case 'zendesk':
                    $ticket_data['ticket'] = [
                        'status' => $ticket_status,
                        'comment' => ['body' => $ticket_data['description']],
                    ];
                    break;
                case 'freshdesk':
                    $ticket_data['status'] = $ticket_status === 'closed' ? 5 : 2;
                    break;
                case 'wpzohodesk':
                    $ticket_data['status'] = ucfirst($ticket_status);
                    break;
                case 'wptigerhelpdesk':
                    $ticket_data['ticket_status'] = ucfirst($ticket_status);
                    break;
            }

            require_once(SM_LB_PRO_DIR . "includes/Functions.php");
            $capture_obj = new CapturingProcessClassPRO();
            try {
                $result = $capture_obj->ecom_update_ticket($ticket_data, $helpdesk, $order_id);
} catch (Exception $e) {
}
        }
    }



    public function manual_sync_orders() {
        \check_ajax_referer('smack-ccp-nonce', 'securekey');

        // Prevent multiple batch processes from running at the same time
        if (\get_transient('smack_ccp_manual_sync_running')) {
            \wp_send_json_error(['message' => 'A manual sync is already in progress. Please wait a moment.']);
        }
        \set_transient('smack_ccp_manual_sync_running', '1', 120); // 2 minute lock per batch

        global $wpdb;
        $offset = isset($_POST['offset']) ? intval($_POST['offset']) : 0;
        $limit = 10;

        $orders_query = \wc_get_orders([
            'type'   => 'shop_order',
            'limit'  => $limit,
            'offset' => $offset,
            'return' => 'ids',
            'orderby' => 'date',
            'order'   => 'DESC',
        ]);
        $orders = $orders_query;

        if (empty($orders)) {
            \delete_transient('smack_ccp_manual_sync_running');
            \wp_send_json_success(['message' => 'All orders processed.', 'done' => true]);
            exit;
        }

        $processed_count = 0;
        foreach ($orders as $order_id) {
            // Trigger sync integration
            $this->send_order_info($order_id, [], [], true); // true = force
            $processed_count++;
        }

        \delete_transient('smack_ccp_manual_sync_running');

        // Always advance the offset to avoid infinite loops
        $next_offset = $offset + $limit; 
        $is_done = count($orders) < $limit;

        \wp_send_json_success([
            'message' => "Processed batch at offset $offset.",
            'offset' => $next_offset,
            'done' => $is_done
        ]);
        exit;
    }

    public function smack_ccp_get_woocommerce_settings() {
        \check_ajax_referer('smack-ccp-nonce', 'securekey');

        $credentials_id = isset($_POST['credentials_id']) ? intval($_POST['credentials_id']) : 0;
        $sync_as        = isset($_POST['sync_as']) ? \sanitize_text_field( wp_unslash( $_POST['sync_as'] ) ) : 'Leads';

        // --- WooCommerce comprehensive fields ---
        $wc_standard_fields = [
            'billing_first_name' => 'Billing First Name',
            'billing_last_name' => 'Billing Last Name',
            'billing_full_name' => 'Billing Full Name',
            'billing_company' => 'Billing Company',
            'billing_address_1' => 'Billing Address 1',
            'billing_address_2' => 'Billing Address 2',
            'billing_city' => 'Billing City',
            'billing_state' => 'Billing State',
            'billing_postcode' => 'Billing Postcode',
            'billing_country' => 'Billing Country',
            'billing_email' => 'Billing Email',
            'billing_phone' => 'Billing Phone',
            'shipping_first_name' => 'Shipping First Name',
            'shipping_last_name' => 'Shipping Last Name',
            'shipping_full_name' => 'Shipping Full Name',
            'shipping_company' => 'Shipping Company',
            'shipping_address_1' => 'Shipping Address 1',
            'shipping_address_2' => 'Shipping Address 2',
            'shipping_city' => 'Shipping City',
            'shipping_state' => 'Shipping State',
            'shipping_postcode' => 'Shipping Postcode',
            'shipping_country' => 'Shipping Country',
            'Order_Total' => 'Order Total',
            'Order_ID'    => 'Order ID',
            'Order_Status'=> 'Order Status',
            'Customer_ID' => 'Customer ID',
            'Order_Date'  => 'Order Date',
            'Payment_Method' => 'Payment Method',
            'Shipping_Method' => 'Shipping Method',
            'Customer_Note' => 'Customer Note',
            'Order_Currency' => 'Order Currency',
            'Order_Tax_Total' => 'Order Tax Total',
            'Order_Shipping_Total' => 'Order Shipping Total',
            'Order_Discount_Total' => 'Order Discount Total',
            'Order_Coupons' => 'Order Coupons',
            'Cart_Summary'  => 'Cart Summary',
        ];
        $form_fields = [];
        foreach ($wc_standard_fields as $key => $label) {
            $form_fields[] = ['label' => $label, 'name' => $key];
        }

        // --- Provider / CRM fields (inline lookup, avoids broken smack_ccp_retrieve_provider_fields) ---
        $provider_fields = [];

        if ($credentials_id > 0) {
            global $wpdb;

            // Get provider name from DB
            // phpcs:ignore
            $provider_id = $wpdb->get_var($wpdb->prepare(
                "SELECT provider_id FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d AND status = 'active' AND is_delete = 0",
                $credentials_id
            ));

            // phpcs:ignore
            $provider_name = $provider_id ? $wpdb->get_var($wpdb->prepare(
                "SELECT provider_name FROM {$wpdb->prefix}smack_ccp_provider_list WHERE id = %d AND status = 'active' AND is_trash = 0",
                $provider_id
            )) : null;

            if ($provider_name) {
                $auth_map = [
                    'zoho'           => SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/ZohoAuth.php',
                    'zoho-plus'      => SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/ZohoPlusAuth.php',
                    'zoho_support'   => SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/ZohoDeskAuth.php',
                    'salesforce'     => SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/SalesforceAuth.php',
                    'freshsales'     => SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/FreshsalesAuth.php',
                    'vtiger'         => SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/VtigerAuth.php',
                    'suite'          => SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/SuiteAuth.php',
                    'freshdesk'      => SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/FreshDeskAuth.php',
                    'vtiger_helpdesk'=> SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/VtigerDeskAuth.php',
                    'zendesk'        => SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/ZenDeskAuth.php',
                ];

                if (isset($auth_map[$provider_name]) && file_exists($auth_map[$provider_name])) {
                    require_once $auth_map[$provider_name];
                    $class_map = [
                        'zoho'           => 'ZohoAuth',
                        'zoho-plus'      => 'ZohoPlusAuth',
                        'zoho_support'   => 'ZohoDeskAuth',
                        'salesforce'     => 'SalesforceAuth',
                        'freshsales'     => 'FreshsalesAuth',
                        'vtiger'         => 'VtigerAuth',
                        'suite'          => 'SuiteAuth',
                        'freshdesk'      => 'FreshDeskAuth',
                        'vtiger_helpdesk'=> 'VtigerDeskAuth',
                        'zendesk'        => 'ZenDeskAuth',
                    ];
                    $class_name = $class_map[$provider_name];
                    if (class_exists($class_name)) {
                        $instance = $class_name::get_instance();
                        $fields   = $instance->get_default_fields($credentials_id, $sync_as);
                        if (!is_wp_error($fields)) {
                            $provider_fields = $fields;
                        }
                    }
                }
            }
        }

        // --- Saved settings ---
        $settings = \get_option('smack_ccp_woocommerce_settings', []);
        $settings = (is_string($settings) && !empty($settings)) ? json_decode($settings, true) : $settings;

        \wp_send_json_success([
            'auto_sync'       => \get_option('smack_ccp_woocommerce_auto_sync', 'off'),
            'form_fields'     => $form_fields,
            'provider_fields' => $provider_fields,
            'mapping'         => $settings['mapping'] ?? [],
            'credentials_id'  => $settings['credentials_id'] ?? '',
            'sync_as'         => $settings['sync_as'] ?? 'Leads',
            'duplicate_handling' => $settings['duplicate_handling'] ?? 'Overwrite',
            'lead_owner'      => $settings['lead_owner'] ?? 'Admin',
            'sync_option'     => $settings['sync_option'] ?? 'CRM_DataBucket',
        ]);
    }

    public function smack_ccp_save_woocommerce_settings() {
        \check_ajax_referer('smack-ccp-nonce', 'securekey');

        if (isset($_POST['auto_sync'])) {
            $auto_sync = \sanitize_text_field( wp_unslash( $_POST['auto_sync'] ) );
            \update_option('smack_ccp_woocommerce_auto_sync', $auto_sync);
        }

        // Fetch existing settings to preserve mapping if not updating mapping
        $settings_raw = \get_option('smack_ccp_woocommerce_settings', []);
        $settings = (is_string($settings_raw) && !empty($settings_raw)) ? json_decode($settings_raw, true) : (is_array($settings_raw) ? $settings_raw : []);

        if (isset($_POST['mapping'])) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON blob sanitized via sanitize_textarea_field before decode.
            $settings['mapping'] = json_decode( sanitize_textarea_field( wp_unslash( $_POST['mapping'] ) ), true );
        }

        if (isset($_POST['credentials_id'])) {
            $settings['credentials_id'] = \sanitize_text_field( wp_unslash( $_POST['credentials_id'] ) );
        }

        if (isset($_POST['sync_as'])) {
            $settings['sync_as'] = \sanitize_text_field( wp_unslash( $_POST['sync_as'] ) );
        }

        if (isset($_POST['duplicate_handling'])) {
            $settings['duplicate_handling'] = \sanitize_text_field( wp_unslash( $_POST['duplicate_handling'] ) );
        }

        if (isset($_POST['lead_owner'])) {
            $settings['lead_owner'] = \sanitize_text_field( wp_unslash( $_POST['lead_owner'] ) );
        }

        if (isset($_POST['sync_option'])) {
            $settings['sync_option'] = \sanitize_text_field( wp_unslash( $_POST['sync_option'] ) );
        }

        $settings['updated_at'] = \current_time('mysql');

        \update_option('smack_ccp_woocommerce_settings', \wp_json_encode($settings));

        \wp_send_json_success(['message' => 'WooCommerce sync settings saved successfully.']);
    }
}


