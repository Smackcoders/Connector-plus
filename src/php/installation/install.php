<?php

namespace SmackCoders\CCP;

if (!defined('ABSPATH')) {
    exit;
}

class SmackCCPSchemaInstall
{

    private static $instance = null;
    private $debug_mode = true; // Toggle for logging

    private function __construct()
    {
        add_action('init', [$this, 'ccp_register_post_type'], 5);
    }

    public static function get_instance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function activate()
    {
        $installer = SmackCCPSchemaInstall::get_instance();
        $installer->smack_ccp_create_plugin_tables();
        $installer->smack_ccp_insert_provider_data();
        flush_rewrite_rules();
    }

    public static function deactivate()
    {
        require_once SMACK_CCP_PLUGIN_PATH . 'src/php/installation/deactivation.php';
        smack_ccp_deactivate();
    }

    public static function uninstall()
    {
        // uninstall.php is called directly by WordPress via register_uninstall_hook.
    }

    public function smack_ccp_create_plugin_tables()
    {
        global $wpdb;

        if ($this->debug_mode) {
            // error_log(print_r(["smack_ccp_create_plugin_tables" => "Triggered at " . gmdate('h:i A T, F j, Y')], true), 3, WP_CONTENT_DIR . '/antony.log');
        }

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset_collate = $wpdb->get_charset_collate();

        // Table 1: Provider List
        $ccp_provider_list_table = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}smack_ccp_provider_list (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            provider_name VARCHAR(255) NOT NULL,
            type ENUM('crm', 'helpdesk') NOT NULL,
            fields JSON NOT NULL,
            auth_type ENUM('api_key', 'oauth2', 'basic_auth', 'custom') NOT NULL,
            status ENUM('active', 'inactive') DEFAULT 'active',
            is_trash TINYINT(1) DEFAULT 0
        ) ENGINE=InnoDB $charset_collate;";

        // Table 2: CRM Credentials
        $ccp_credentials_table = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}smack_ccp_credentials (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL UNIQUE,
            provider_id INT UNSIGNED NOT NULL,
            credentials JSON NOT NULL,
            state VARCHAR(100) NOT NULL UNIQUE,
            status ENUM('active', 'inactive') DEFAULT 'active',
            is_delete TINYINT(1) DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (provider_id) REFERENCES {$wpdb->prefix}smack_ccp_provider_list(id) ON DELETE CASCADE
        ) ENGINE=InnoDB $charset_collate;";

        // Table 3: Form Handlers
        $ccp_form_handlers_table = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}smack_ccp_form_handlers (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            credentials_id INT UNSIGNED NOT NULL,
            form_name VARCHAR(255) NOT NULL,
            shortcode VARCHAR(255) NOT NULL,
            module VARCHAR(255) NOT NULL,
            mapping JSON NOT NULL,
            form_settings TEXT DEFAULT NULL,
            mandatory_fields JSON DEFAULT NULL,
            form_type VARCHAR(255) NOT NULL,
            third_party_form_id VARCHAR(255) DEFAULT NULL,
            third_party_plugin VARCHAR(255) DEFAULT NULL,
            status ENUM('active', 'inactive') DEFAULT 'active',
            is_delete TINYINT(1) DEFAULT 0,
            duplicate_handling VARCHAR(255) DEFAULT 'Overwrite',
            lead_owner VARCHAR(255) DEFAULT 'Admin',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (credentials_id) REFERENCES {$wpdb->prefix}smack_ccp_credentials(id) ON DELETE CASCADE
        ) ENGINE=InnoDB $charset_collate;";

        // Table 4: Custom Views
        $ccp_custom_views_table = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}smack_custom_views (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            form_id INT UNSIGNED NOT NULL,
            cus_view_name VARCHAR(255) NOT NULL,
            filter JSON NOT NULL,
            fields JSON NOT NULL,
            status ENUM('active', 'inactive') DEFAULT 'active',
            is_delete TINYINT(1) DEFAULT 0,
            FOREIGN KEY (form_id) REFERENCES {$wpdb->prefix}smack_ccp_form_handlers(id) ON DELETE CASCADE
        ) ENGINE=InnoDB $charset_collate;";

        // Table 5: Log Table
        $ccp_log_list_table = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}smack_ccp_log_list (
            id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            form_id INT UNSIGNED NOT NULL,
            provider VARCHAR(255),
            credential_id INT UNSIGNED NOT NULL,
            module TEXT,
            crm_payload LONGTEXT,
            submission_data LONGTEXT,
            submitted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            status ENUM('success', 'failed', 'pending') DEFAULT 'pending',
            return_id VARCHAR(255),
            message TEXT,
            response LONGTEXT,
            resync_attempted TINYINT(1) DEFAULT 0,
            resync_date DATETIME DEFAULT NULL,
            submission_count INT DEFAULT 1,
            FOREIGN KEY (form_id) REFERENCES {$wpdb->prefix}smack_ccp_form_handlers(id) ON DELETE CASCADE
            
        ) ENGINE=InnoDB $charset_collate;";

        // Table 6: WooCommerce Handler
        $ccp_woocommerce_handler_table = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}smack_ccp_woocommerce_handler (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            credentials_id INT UNSIGNED NOT NULL,
            module VARCHAR(255) NOT NULL,
            mapping JSON NOT NULL,
            mandatory_fields JSON DEFAULT NULL,
            status ENUM('active', 'inactive') DEFAULT 'active',
            is_delete TINYINT(1) DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (credentials_id) REFERENCES {$wpdb->prefix}smack_ccp_credentials(id) ON DELETE CASCADE
        ) ENGINE=InnoDB $charset_collate;";

        // Table 7: Ecom Info
        $ccp_ecom_info_table = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}smack_ecom_info (
            id INT(6) UNSIGNED NOT NULL AUTO_INCREMENT,
            crmid VARCHAR(100) DEFAULT NULL,
            crm_name VARCHAR(100) NOT NULL,
            wp_user_id VARCHAR(100) NOT NULL,
            is_user INT(30) NOT NULL,
            lead_no VARCHAR(100) DEFAULT NULL,
            product_id VARCHAR(100) DEFAULT NULL,
            contact_no VARCHAR(100) DEFAULT NULL,
            order_id VARCHAR(100) DEFAULT NULL,
            sales_orderid VARCHAR(100) DEFAULT NULL,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB $charset_collate;";

        // Table 8: Form Submissions
        $ccp_form_submissions_table = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}smack_ccp_form_submissions (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            form_id INT UNSIGNED NOT NULL,
            submission_data LONGTEXT NOT NULL,
            submitted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            FOREIGN KEY (form_id) REFERENCES {$wpdb->prefix}smack_ccp_form_handlers(id) ON DELETE CASCADE
        ) ENGINE=InnoDB $charset_collate;";

        // Table 9: Customer Insight Activity
        $ccp_wci_activity_table = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}wci_activity (
            id INT(20) NOT NULL AUTO_INCREMENT,
            session_id INT(20) NOT NULL,
            session_key VARCHAR(200) NOT NULL,
            user_id VARCHAR(200) DEFAULT NULL,
            user_email VARCHAR(200) DEFAULT NULL,
            is_user INT(10) DEFAULT NULL,
            user_ip VARCHAR(30) DEFAULT NULL,
            country VARCHAR(200) DEFAULT NULL,
            date DATE DEFAULT NULL,
            information LONGBLOB DEFAULT NULL,
            visited_url LONGBLOB DEFAULT NULL,
            page_id INT(20) DEFAULT NULL,
            page_title VARCHAR(200) DEFAULT NULL,
            spent_time INT(20) DEFAULT NULL,
            clicked_button VARCHAR(100) DEFAULT NULL,
            date_time DATETIME DEFAULT NULL,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB $charset_collate;";

        // Table 10: Customer Insight Events
        $ccp_wci_events_table = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}wci_events (
            id INT(20) NOT NULL AUTO_INCREMENT,
            session_id INT(20) NOT NULL,
            session_key VARCHAR(200) NOT NULL,
            user_id VARCHAR(200) DEFAULT NULL,
            user_email VARCHAR(200) DEFAULT NULL,
            user_ip VARCHAR(40) DEFAULT NULL,
            country VARCHAR(100) DEFAULT NULL,
            prod_id INT(20) DEFAULT NULL,
            product LONGBLOB DEFAULT NULL,
            button_name VARCHAR(100) DEFAULT NULL,
            page_url LONGBLOB DEFAULT NULL,
            date DATETIME DEFAULT '0000-00-00 00:00:00',
            count INT(30) DEFAULT NULL,
            date_without_time DATE DEFAULT NULL,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB $charset_collate;";

        // Table 11: Customer Insight History
        $ccp_wci_history_table = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}wci_history (
            id INT(20) NOT NULL AUTO_INCREMENT,
            user_id INT(30) DEFAULT NULL,
            user_name VARCHAR(200) DEFAULT NULL,
            email VARCHAR(200) DEFAULT NULL,
            date DATETIME DEFAULT '0000-00-00 00:00:00',
            role VARCHAR(100) DEFAULT NULL,
            login_time DATETIME DEFAULT '0000-00-00 00:00:00',
            logout_time DATETIME DEFAULT '0000-00-00 00:00:00',
            status VARCHAR(100) DEFAULT NULL,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB $charset_collate;";

        // Table 12: Customer Insight User Purchased History
        $ccp_wci_user_purchased_history_table = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}wci_user_purchased_history (
            id INT(20) NOT NULL AUTO_INCREMENT,
            user_ip VARCHAR(30) DEFAULT NULL,
            user_id VARCHAR(20) DEFAULT NULL,
            user_email VARCHAR(100) DEFAULT NULL,
            product_id INT(50) DEFAULT NULL,
            product_name VARCHAR(200) DEFAULT NULL,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB $charset_collate;";

        // Table 13: Customer Insight User Profile Updated
        $wci_user_profile_updated_table = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}wci_user_profile_updated (
            id INT(20) NOT NULL AUTO_INCREMENT,
            user_id INT(20) UNIQUE NOT NULL,
            user_name VARCHAR(200) DEFAULT NULL,
            email VARCHAR(200) DEFAULT NULL,
            date DATETIME DEFAULT '0000-00-00 00:00:00',
            role VARCHAR(30) DEFAULT NULL,
            login_time DATETIME DEFAULT '0000-00-00 00:00:00',
            logout_time DATETIME DEFAULT '0000-00-00 00:00:00',
            PRIMARY KEY (id)
        ) ENGINE=InnoDB $charset_collate;";

        // Table 14: Customer Insight Abandon Cart
        $wci_abandon_cart_table = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}wci_abandon_cart (
            id INT(20) NOT NULL AUTO_INCREMENT,
            user_email VARCHAR(100) NOT NULL,
            order_id INT(30) UNIQUE NOT NULL,
            date DATETIME DEFAULT NULL,
            time_difference INT(30) DEFAULT NULL,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB $charset_collate;";

        // Table 15: Customer Insight Successful Purchases
        $wci_successful_purchases_table = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}wci_successful_purchases (
            id INT(20) NOT NULL AUTO_INCREMENT,
            user_name VARCHAR(200) NOT NULL,
            user_email VARCHAR(200) NOT NULL,
            order_id INT(30) UNIQUE NOT NULL,
            order_status VARCHAR(30) NOT NULL,
            date DATETIME DEFAULT NULL,
            products LONGBLOB DEFAULT NULL,
            coupon_code VARCHAR(100) DEFAULT NULL,
            coupon_amount VARCHAR(100) DEFAULT NULL,
            total_price INT(30) DEFAULT NULL,
            discount_type VARCHAR(100) DEFAULT NULL,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB $charset_collate;";

        // Table 16: Customer Insight User Session
        $wci_user_session_table = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}wci_user_session (
            id INT(40) NOT NULL AUTO_INCREMENT,
            session_id INT(20) NOT NULL,
            user_id VARCHAR(200) NOT NULL,
            user_name VARCHAR(200) NOT NULL,
            country VARCHAR(100) NOT NULL,
            is_cart INT(10) NOT NULL,
            product_key VARCHAR(200) NOT NULL,
            product_data LONGBLOB DEFAULT NULL,
            is_checkout INT(10) NOT NULL,
            is_payment INT(10) NOT NULL,
            order_id INT(30) NOT NULL,
            payment_success INT(20) NOT NULL,
            payment_failure INT(20) NOT NULL,
            session_value LONGBLOB DEFAULT NULL,
            date DATETIME DEFAULT '0000-00-00 00:00:00',
            PRIMARY KEY (id)
        ) ENGINE=InnoDB $charset_collate;";

        // Table 17: Session Table
        $wci_maintain_session_table = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}wci_maintain_session (
            session_id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            session_key VARCHAR(255) NOT NULL,
            user_id VARCHAR(255) NOT NULL,
            session_value TEXT,
            session_expiry BIGINT(20) NOT NULL,
            PRIMARY KEY (session_id)
        ) ENGINE=InnoDB $charset_collate;";

        // Table 18: Lead Data Table
        $smack_lead_data_table = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}smack_lead_data (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            order_id BIGINT(20) DEFAULT NULL,
            user_id BIGINT(20) DEFAULT NULL,
            email VARCHAR(255) NOT NULL,
            lead_data LONGTEXT NOT NULL,
            crm_type VARCHAR(50) DEFAULT NULL,
            status VARCHAR(20) DEFAULT 'pending',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY email (email)
        ) ENGINE=InnoDB $charset_collate;";

        // Table 19: Default Form Submissions
        $smack_ccp_default_form_submissions_table = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}smack_ccp_default_form_submissions (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            form_id BIGINT UNSIGNED NOT NULL,
            submitted_data LONGTEXT NOT NULL,
            submitted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB $charset_collate;";

        // Run dbDelta for all tables
        dbDelta($ccp_provider_list_table);
        dbDelta($ccp_credentials_table);
        dbDelta($ccp_form_handlers_table);
        dbDelta($ccp_custom_views_table);
        dbDelta($ccp_log_list_table);
        dbDelta($ccp_woocommerce_handler_table);
        dbDelta($ccp_ecom_info_table);
        dbDelta($ccp_form_submissions_table);
        dbDelta($ccp_wci_activity_table);
        dbDelta($ccp_wci_events_table);
        dbDelta($ccp_wci_history_table);
        dbDelta($ccp_wci_user_purchased_history_table);
        dbDelta($wci_user_profile_updated_table);
        dbDelta($wci_abandon_cart_table);
        dbDelta($wci_successful_purchases_table);
        dbDelta($wci_user_session_table);
        dbDelta($wci_maintain_session_table);
        dbDelta($smack_lead_data_table);
        dbDelta($smack_ccp_default_form_submissions_table);

        if ($this->debug_mode) {
            // error_log("All plugin tables creation attempted at " . gmdate('h:i A T, F j, Y'), 3, WP_CONTENT_DIR . '/antony.log');
        }
    }

    public function smack_ccp_create_tables()
    {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        $table_name = $wpdb->prefix . 'smack_ccp_default_form_submissions';

        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            form_id BIGINT UNSIGNED NOT NULL,
            submitted_data LONGTEXT NOT NULL,
            submitted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);

        if ($this->debug_mode) {
            // error_log("Default form submissions table creation attempted for $table_name at " . gmdate('h:i A T, F j, Y'), 3, WP_CONTENT_DIR . '/antony.log');
        }
    }

    public function smack_ccp_insert_provider_data()
    {
        global $wpdb;

        $ccp_provider_list_table = $wpdb->prefix . 'smack_ccp_provider_list';
        $providers = $this->smack_ccp_get_all_provider_definitions();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedIdentifierPlaceholder -- Seeding provider list; no WP API equivalent; %i requires WP 6.2+.
        $existing_providers = $wpdb->get_col( $wpdb->prepare( "SELECT provider_name FROM %i", $ccp_provider_list_table ) );
        $normalized_existing = array_map(function ($name) {
            return strtolower(trim($name));
        }, $existing_providers);

        foreach ($providers as $provider) {
            $provider_name = trim(strtolower($provider['provider_name']));
            if (!in_array($provider_name, $normalized_existing, true)) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Seeding initial provider data.
                $wpdb->insert($ccp_provider_list_table, [
                    'provider_name' => $provider['provider_name'],
                    'type' => $provider['type'],
                    'fields' => wp_json_encode($provider['fields']),
                    'auth_type' => $provider['auth_type'],
                    'status' => 'active',
                    'is_trash' => 0,
                ]);
                if ($this->debug_mode) {
                    // error_log("Inserted provider: $provider_name at " . gmdate('h:i A T, F j, Y'), 3, WP_CONTENT_DIR . '/antony.log');
                }
            } else {
                if ($this->debug_mode) {
                    // error_log("Skipped existing provider: $provider_name at " . gmdate('h:i A T, F j, Y'), 3, WP_CONTENT_DIR . '/antony.log');
                }
            }
        }
    }

    public function smack_ccp_get_all_provider_definitions()
    {
        return [
            'zoho' => [
                'provider_name' => 'zoho',
                'type' => 'crm',
                'auth_type' => 'oauth2',
                'fields' => [
                    ['label' => 'Client ID', 'name' => 'zoho_client_id', 'type' => 'text'],
                    ['label' => 'Client Secret', 'name' => 'zoho_client_secret', 'type' => 'text'],
                    ['label' => 'Redirect URI', 'name' => 'zoho_redirect_uri', 'type' => 'text'],
                    [
                        'label' => 'Available Domains',
                        'name' => 'zoho_region',
                        'type' => 'select',
                        'options' => [
                            ['label' => 'zoho.com', 'value' => 'com'],
                            ['label' => 'zoho.in', 'value' => 'in'],
                            ['label' => 'zoho.eu', 'value' => 'eu'],
                            ['label' => 'zoho.com.au', 'value' => 'com.au'],
                            ['label' => 'zoho.com.cn', 'value' => 'com.cn'],
                            ['label' => 'zoho.jp', 'value' => 'jp'],
                        ],
                    ],
                ],
            ],
            'zoho_plus' => [
                'provider_name' => 'zoho-plus',
                'type' => 'crm',
                'auth_type' => 'oauth2',
                'fields' => [
                    ['label' => 'Client ID', 'name' => 'zoho_client_id', 'type' => 'text'],
                    ['label' => 'Client Secret', 'name' => 'zoho_client_secret', 'type' => 'text'],
                    ['label' => 'Redirect URI', 'name' => 'zoho_redirect_uri', 'type' => 'text'],
                    [
                        'label' => 'Available Domains',
                        'name' => 'zoho_region',
                        'type' => 'select',
                        'options' => [
                            ['label' => 'zoho.com', 'value' => 'com'],
                            ['label' => 'zoho.in', 'value' => 'in'],
                            ['label' => 'zoho.eu', 'value' => 'eu'],
                            ['label' => 'zoho.au', 'value' => 'au'],
                        ],
                    ],
                ],
            ],
            'vtiger' => [
                'provider_name' => 'vtiger',
                'type' => 'crm',
                'auth_type' => 'api_key',
                'fields' => [
                    ['label' => 'Domain URL', 'name' => 'vtiger_domain_url', 'type' => 'text'],
                    ['label' => 'Username', 'name' => 'vtiger_username', 'type' => 'text'],
                    ['label' => 'Access Key', 'name' => 'vtiger_accesskey', 'type' => 'text'],
                ],
            ],
            'suite' => [
                'provider_name' => 'suite',
                'type' => 'crm',
                'auth_type' => 'basic_auth',
                'fields' => [
                    ['label' => 'CRM URL', 'name' => 'suite_url', 'type' => 'text'],
                    ['label' => 'Username', 'name' => 'suite_username', 'type' => 'text'],
                    ['label' => 'Password', 'name' => 'suite_password', 'type' => 'password'],
                ],
            ],
            'freshsales' => [
                'provider_name' => 'freshsales',
                'type' => 'crm',
                'auth_type' => 'basic_auth',
                'fields' => [
                    ['label' => 'Domain URL', 'name' => 'freshsales_domain_url', 'type' => 'text'],
                    ['label' => 'Username', 'name' => 'freshsales_username', 'type' => 'text'],
                    ['label' => 'Password', 'name' => 'freshsales_password', 'type' => 'text'],
                ],
            ],
            'salesforce' => [
                'provider_name' => 'salesforce',
                'type' => 'crm',
                'auth_type' => 'oauth2',
                'fields' => [
                    ['label' => 'Consumer Key', 'name' => 'salesforce_consumer_key', 'type' => 'text'],
                    ['label' => 'Consumer Secret', 'name' => 'salesforce_consumer_secret', 'type' => 'text'],
                    ['label' => 'Redirect URI', 'name' => 'salesforce_callback_url', 'type' => 'text'],
                    [
                        'label' => 'Environment',
                        'name' => 'salesforce_environment',
                        'type' => 'select',
                        'options' => [
                            ['label' => 'Production', 'value' => 'login'],
                            ['label' => 'Sandbox', 'value' => 'test'],
                        ],
                    ],
                ],
            ],
            'zendesk' => [
                'provider_name' => 'zendesk',
                'type' => 'helpdesk',
                'auth_type' => 'basic_auth',
                'fields' => [
                    ['label' => 'Domain URL', 'name' => 'zendesk_domain_url', 'type' => 'text'],
                    ['label' => 'Username', 'name' => 'zendesk_username', 'type' => 'text'],
                    ['label' => 'Api Key', 'name' => 'zendesk_apikey', 'type' => 'password'],
                ],
            ],
            'freshdesk' => [
                'provider_name' => 'freshdesk',
                'type' => 'helpdesk',
                'auth_type' => 'basic_auth',
                'fields' => [
                    ['label' => 'Domain URL', 'name' => 'freshdesk_domain_url', 'type' => 'text'],
                    ['label' => 'Api Key', 'name' => 'freshdesk_apikey', 'type' => 'password'],
                ],
            ],
            'vtiger_helpdesk' => [
                'provider_name' => 'vtiger_helpdesk',
                'type' => 'helpdesk',
                'auth_type' => 'basic_auth',
                'fields' => [
                    ['label' => 'Domain URL', 'name' => 'vtiger_domain_url', 'type' => 'text'],
                    ['label' => 'Username', 'name' => 'vtiger_username', 'type' => 'text'],
                    ['label' => 'Access Key', 'name' => 'vtiger_accesskey', 'type' => 'password'],
                ],
            ],
            'zoho_support' => [
                'provider_name' => 'zoho_support',
                'type' => 'helpdesk',
                'auth_type' => 'basic_auth',
                'fields' => [
                    ['label' => 'Client ID', 'name' => 'zoho_client_id', 'type' => 'text'],
                    ['label' => 'Client Secret', 'name' => 'zoho_client_secret', 'type' => 'text'],
                    ['label' => 'Redirect URI', 'name' => 'zoho_redirect_uri', 'type' => 'text'],
                    [
                        'label' => 'Available Domains',
                        'name' => 'zoho_region',
                        'type' => 'select',
                        'options' => [
                            ['label' => 'zoho.com', 'value' => 'com'],
                            ['label' => 'zoho.in', 'value' => 'in'],
                            ['label' => 'zoho.eu', 'value' => 'eu'],
                            ['label' => 'zoho.au', 'value' => 'au'],
                        ],
                    ],
                ],
            ],
        ];
    }

    public function ccp_register_post_type()
    {
        // Placeholder for post type registration if needed
    }
}