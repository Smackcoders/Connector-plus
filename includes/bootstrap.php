<?php
namespace SmackCoders\CCP;

if (!defined('ABSPATH')) {
    exit;
}

///////////////////////////////////////////////////////////////////////////////////
// Load Helper Class

///////////////////////////////////////////////////////////////////////////////////
// Load Modules

require_once SMACK_CCP_PLUGIN_PATH . 'src/php/interfaces/SmackAuthInterface.php';

require_once SMACK_CCP_PLUGIN_PATH . 'src/php/interfaces/SmackFormHandlerInterface.php';

require_once SMACK_CCP_PLUGIN_PATH . 'src/php/class-ccp-credential-handler.php';

require_once SMACK_CCP_PLUGIN_PATH . 'src/php/class-ccp-get-provider-fields.php';

require_once SMACK_CCP_PLUGIN_PATH . 'src/php/class-ccp-form-handler.php';

require_once SMACK_CCP_PLUGIN_PATH . 'src/php/class-ccp-custom-views.php';

require_once SMACK_CCP_PLUGIN_PATH . 'src/php/class-ccp-log-handler.php';

require_once SMACK_CCP_PLUGIN_PATH . 'src/php/class-ccp-woocommerce-integration.php';

require_once SMACK_CCP_PLUGIN_PATH . 'src/php/class-ccp-marketplace.php';

require_once SMACK_CCP_PLUGIN_PATH . 'src/php/class-ccp-settings.php';



require_once SMACK_CCP_PLUGIN_PATH . 'src/php/class-ccp-usersync-integration.php';


require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/ThirdPartyFormProviders/ContactForm7Handler.php';

require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/ThirdPartyFormProviders/ElementorFormsHandler.php';

require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/ThirdPartyFormProviders/GravityFormsHandler.php';

require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/ThirdPartyFormProviders/NinjaFormsHandler.php';

require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/ThirdPartyFormProviders/WPFormsHandler.php';

require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/ThirdPartyFormProviders/WPFormsProHandler.php';

require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/ThirdPartyFormProviders/QuFormHandler.php';




require_once SMACK_CCP_PLUGIN_PATH . 'src/php/handlers/class-ccp-user-sync-handler.php';




///////////////////////////////////////////////////////////////////////////////////

class Smack_CCP
{

    private static $instance = null;
    private static $smack_ccp_credential_handler_instance = null;
    private static $smack_ccp_get_provider_fields_instance = null;
    private static $smack_ccp_form_handler_instance = null;
    private static $smack_ccp_custom_view_handler_instance = null;
    private static $smack_ccp_log_handler_instance = null;
    private static $smack_ccp_cf7_handler_instance = null;
    private static $smack_ccp_elementor_handler_instance = null;
    private static $smack_ccp_gravity_hanlder_instance = null;
    private static $smack_ccp_ninja_handler_instance = null;
    private static $smack_ccp_wp_form_handler_instance = null;
    private static $smack_ccp_wp_pro_form_handler_instance = null;
    private static $smack_ccp_qu_handler_instance = null;
    private static $smack_ccp_woocommerce_integration_instance = null;
    private static $smack_ccp_woocommerce_sync_instance = null;
    private static $smack_ccp_settings_instance = null;
    private static $smack_ccp_market_instance = null;



    private static $smack_ccp_user_integration_instance = null;

    private function __construct()
    {

        add_action('admin_menu', [$this, 'smack_ccp_register_menus']);

        add_action('init', [$this, 'smack_ccp_load_textdomain']);

        add_action('admin_enqueue_scripts', [$this, 'smack_ccp_enqueue_assets']);


        add_action('plugins_loaded', [$this, 'smack_ccp_plugins_load']);





    }

    // // Register Admin Menus
    public function smack_ccp_register_menus()
    {

        add_menu_page(
            __('Crm Connector Plus','connector-plus-free'),
            __('Crm Connector','connector-plus-free'),
            'manage_options',
            'crm-connector-plus',
            [$this, 'render_ccp_list_page'],
            'dashicons-id-alt',
            75
        );

        add_submenu_page(
            'crm-connector-plus',
            __('Forms','connector-plus-free'),
            __('Forms','connector-plus-free'),
            'manage_options',
            'crm-connector-plus',
            [$this, 'render_ccp_list_page']
        );

        add_submenu_page(
            'crm-connector-plus',
            __('Log','connector-plus-free'),
            __('Log','connector-plus-free'),
            'manage_options',
            'crm-connector-plus-log',
            [$this, 'render_ccp_list_page']
        );

        add_submenu_page(
            'crm-connector-plus',
            __('User Sync','connector-plus-free'),
            __('User Sync','connector-plus-free'),
            'manage_options',
            'crm-connector-plus-user-sync',
            [$this, 'render_ccp_list_page']
        );

        add_submenu_page(
            'crm-connector-plus',
            __('Form Editor','connector-plus-free'),
            __('Form Editor','connector-plus-free'),
            'manage_options',
            'crm-connector-plus-form-editor',
            [$this, 'render_ccp_list_page']
        );

        add_submenu_page(
            'crm-connector-plus',
            __('WooCommerce Sync','connector-plus-free'),
            __('WooCommerce Sync','connector-plus-free'),
            'manage_options',
            'crm-connector-plus-woo-sync',
            [$this, 'render_ccp_list_page']
        );

        add_submenu_page(
            'crm-connector-plus',
            __('Configuration','connector-plus-free'),
            __('Configuration','connector-plus-free'),
            'manage_options',
            'crm-connector-plus-configuration',
            [$this, 'render_ccp_list_page']
        );


        add_submenu_page(
            'crm-connector-plus',
            __('Settings','connector-plus-free'),
            __('Settings','connector-plus-free'),
            'manage_options',
            'crm-connector-plus-settings',
            [$this, 'render_ccp_list_page']
        );

        add_submenu_page(
            'crm-connector-plus',
            __('Marketplace','connector-plus-free'),
            __('Marketplace','connector-plus-free'),
            'manage_options',
            'crm-connector-plus-marketplace',
            [$this, 'render_ccp_list_page']
        );

        add_action('admin_head', function () {
            echo '<style>
                /* Hide all submenus for Crm Connector Plus to keep the sidebar clean */
                #toplevel_page_crm-connector-plus .wp-submenu {
                    display: none !important;
                }
                /* Optional: Adjust spacing if needed */
                #toplevel_page_crm-connector-plus {
                    margin-bottom: 0 !important;
                }
            </style>';
        });
    }

    public function render_ccp_list_page()
    {

        require_once SMACK_CCP_PLUGIN_PATH . 'templates/app.php';

    }

    public function smack_ccp_load_textdomain()
    {
        // load_plugin_textdomain() is auto-called by WordPress since 4.6 — no manual call needed.
    }
    public function smack_ccp_enqueue_assets()
    {
        $current_page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
        if (strpos($current_page, 'crm-connector-plus') !== 0) {
            return;
        }

        $is_dev = false;

        if ($is_dev) {
            // Development: Load from localhost
            wp_enqueue_script('smack-ccp-js', 'http://localhost:3000/static/js/bundle.js', ['jquery'], SMACK_CCP_PLUGIN_VERSION, true);
            wp_enqueue_style('smack-ccp-css', 'http://localhost:3000/static/css/main.css', [], SMACK_CCP_PLUGIN_VERSION);
        } else {
            // Production: Load from plugin build/ folder
            // error_log(print_r(["Production" => "Triggered"], true), 3, WP_CONTENT_DIR . '/antony.log');

            $plugin_build_dir = SMACK_CCP_PLUGIN_PATH . 'my-app/build/';
            $plugin_build_url = SMACK_CCP_PLUGIN_URL . 'my-app/build/';

            $manifest_path = $plugin_build_dir . 'asset-manifest.json';

            if (file_exists($manifest_path)) {
                $manifest = json_decode(file_get_contents($manifest_path), true);

                if (isset($manifest['entrypoints'])) {
                    foreach ($manifest['entrypoints'] as $file) {
                        $file_url = $plugin_build_url . ltrim($file, '/');
                        $file_ext = pathinfo($file, PATHINFO_EXTENSION);

                        if ($file_ext === 'js') {
                            wp_enqueue_script('smack-ccp-js', $file_url, ['jquery'], time(), true);
                        } elseif ($file_ext === 'css') {
                            wp_enqueue_style('smack-ccp-css', $file_url, [], time());
                        }
                    }
                }
            }
        }

        // Determine current admin page URL
        $admin_page_url = admin_url('admin.php');
        $redirect_url = admin_url('admin.php?page=crm-connector-plus-configuration');

        // error_log(print_r(["redirect_url" => $redirect_url], true), 3, WP_CONTENT_DIR . '/antony.log');

        // Localize script with data
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading admin page slug for tab routing only, no data mutation.
        $current_page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
        $active_tab = 0;
        switch ($current_page) {
            case 'crm-connector-plus':
                $active_tab = 0;
                break;
            case 'crm-connector-plus-log':
                $active_tab = 1;
                break;
            case 'crm-connector-plus-user-sync':
                $active_tab = 2;
                break;
            case 'crm-connector-plus-woo-sync':
                $active_tab = 3;
                break;
            case 'crm-connector-plus-configuration':
                $active_tab = 4;
                break;
            case 'crm-connector-plus-settings':
                $active_tab = 5;
                break;
            case 'crm-connector-plus-marketplace':
                $active_tab = 6;
                break;
            case 'crm-connector-plus-form-editor':
                $active_tab = 7;
                break;
        }

        wp_localize_script('smack-ccp-js', 'smack_ccp_data', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('smack-ccp-nonce'),
            'admin_url' => admin_url(),
            'admin_page_url' => $admin_page_url,
            'redirect_url' => $redirect_url,
            'imagePath' => SMACK_CCP_PLUGIN_ASSETS_URL . 'images',
            'activeTab' => $active_tab,
            'callback_url' => admin_url('admin.php?page=crm-connector-plus'),
        ]);
    }


    public function smack_ccp_plugins_load()
    {
        require_once SMACK_CCP_PLUGIN_PATH . 'includes/hooks.php';
    }

    public static function getInstance()
    {

        if (Smack_CCP::$instance == null) {

            Smack_CCP::$instance = new Smack_CCP();

            Smack_CCP::$smack_ccp_credential_handler_instance = SmackCredentialHandler::get_instance();

            Smack_CCP::$smack_ccp_get_provider_fields_instance = SmackGetProviderFields::get_instance();

            Smack_CCP::$smack_ccp_form_handler_instance = SmackFormHandler::get_instance();

            Smack_CCP::$smack_ccp_custom_view_handler_instance = SmackCustomViewsHandler::get_instance();

            Smack_CCP::$smack_ccp_log_handler_instance = SmackLogHandler::get_instance();

            Smack_CCP::$smack_ccp_cf7_handler_instance = ContactForm7Handler::get_instance();

            Smack_CCP::$smack_ccp_elementor_handler_instance = ElementorFormsHandler::get_instance();

            Smack_CCP::$smack_ccp_gravity_hanlder_instance = GravityFormsHandler::get_instance();

            Smack_CCP::$smack_ccp_ninja_handler_instance = NinjaFormsHandler::get_instance();

            Smack_CCP::$smack_ccp_wp_form_handler_instance = WPFormsHandler::get_instance();

            Smack_CCP::$smack_ccp_wp_pro_form_handler_instance = WPFormProFormsHandler::get_instance();

            Smack_CCP::$smack_ccp_qu_handler_instance = QUFormsHandler::get_instance();

            Smack_CCP::$smack_ccp_woocommerce_integration_instance = SmackWoocommerceIntegration::get_instance();

            // Smack_CCP::$smack_ccp_woocommerce_sync_instance = SmackCcpWooCommerceIntegration::get_instance();


            Smack_CCP::$smack_ccp_user_integration_instance = SmackUserSyncIntegration::get_instance();

            Smack_CCP::$smack_ccp_settings_instance = SmackCcpLicenseManager::get_instance();

            Smack_CCP::$smack_ccp_market_instance = SmackCcpmarketplace::get_instance();






            return Smack_CCP::$instance;

        }

        return Smack_CCP::$instance;

    }



}

Smack_CCP::getInstance();