<?php

namespace SmackCoders\CCP;

if (!defined('ABSPATH')) {
    exit;
}

use WP_Error;

class SmackFormHandler {

    private static $instance = null;

    private function __construct() {
    
        add_action('wp_ajax_smack_ccp_retrieve_provider_fields', array($this, 'smack_ccp_retrieve_provider_fields'));
       
        add_action('wp_ajax_nopriv_smack_ccp_retrieve_provider_fields', array($this, 'smack_ccp_retrieve_provider_fields'));


        add_action('wp_ajax_smack_ccp_get_credentials_by_provider_type', [$this, 'smack_ccp_get_credentials_by_provider_type']);
       
        add_action('wp_ajax_nopriv_smack_ccp_get_credentials_by_provider_type', [$this,'smack_ccp_get_credentials_by_provider_type']);

    
        add_action('wp_ajax_smack_ccp_get_installed_form_plugins', [$this,'smack_ccp_get_installed_form_plugins']);
       
        add_action('wp_ajax_nopriv_smack_ccp_get_installed_form_plugins', [$this,'smack_ccp_get_installed_form_plugins']);
   
        
        add_action('wp_ajax_smack_ccp_get_forms_by_plugin', [$this, 'smack_ccp_get_forms_by_plugin']);
        
        add_action('wp_ajax_nopriv_smack_ccp_get_forms_by_plugin', [$this, 'smack_ccp_get_forms_by_plugin']);


        add_action('wp_ajax_smack_ccp_handle_form_save', [$this,'smack_ccp_handle_form_save']);
       
        add_action('wp_ajax_nopriv_smack_ccp_handle_form_save', [$this,'smack_ccp_handle_form_save']);

    
        add_action('wp_ajax_smack_ccp_handle_mapping_save', [$this, 'smack_ccp_handle_mapping_save']);
      
        add_action('wp_ajax_nopriv_smack_ccp_handle_mapping_save', [$this, 'smack_ccp_handle_mapping_save']);


        // add_action('wp_ajax_smack_ccp_get_form_fields_by_plugin', array($this, 'smack_ccp_get_form_fields_by_plugin'));
        
        // add_action('wp_ajax_nopriv_smack_ccp_get_form_fields_by_plugin', array($this, 'smack_ccp_get_form_fields_by_plugin'));


        add_action('wp_ajax_smack_ccp_get_all_forms', [$this, 'smack_ccp_get_all_forms']);
        
        add_action('wp_ajax_nopriv_smack_ccp_get_all_forms', [$this, 'smack_ccp_get_all_forms']);


        add_action('wp_ajax_smack_ccp_get_modules_by_provider', [$this, 'smack_ccp_get_modules_by_provider']);
        
        add_action('wp_ajax_nopriv_smack_ccp_get_modules_by_provider', [$this, 'smack_ccp_get_modules_by_provider']);
    

        add_action('wp_ajax_smack_ccp_get_form_by_id', [$this, 'smack_ccp_get_form_by_id']);
        
        add_action('wp_ajax_nopriv_smack_ccp_get_form_by_id',[$this, 'smack_ccp_get_form_by_id']);


        add_action('wp_ajax_smack_ccp_update_form_by_id', [$this,'smack_ccp_update_form_by_id']);
        
        add_action('wp_ajax_nopriv_smack_ccp_update_form_by_id', [$this,'smack_ccp_update_form_by_id']);


        add_shortcode('smack_ccp_form', [$this, 'smack_render_form']);


        add_action('wp_ajax_smack_ccp_handle_default_form_submission', [$this, 'smack_ccp_handle_default_form_submission']);
        
        add_action('wp_ajax_nopriv_smack_ccp_handle_default_form_submission', [$this, 'smack_ccp_handle_default_form_submission']);
        

        add_action('wp_ajax_smack_ccp_trash_form', [$this, 'smack_ccp_trash_form']);

        add_action('wp_ajax_nopriv_smack_ccp_trash_form', [$this, 'smack_ccp_trash_form']);

        add_action('wp_ajax_smack_ccp_debug_db', function() {
            global $wpdb;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $handlers = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}smack_ccp_form_handlers", ARRAY_A);
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $logs = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}smack_ccp_log_list LIMIT 10", ARRAY_A);
            wp_send_json_success(['handlers' => $handlers, 'logs' => $logs]);
        });

        add_action('wp_ajax_smack_ccp_get_builtin_forms', [$this, 'smack_ccp_get_builtin_forms']);
        add_action('wp_ajax_smack_ccp_save_builtin_form', [$this, 'smack_ccp_save_builtin_form']);
    }

    public static function get_instance() {
    
        if (self::$instance === null) {

            self::$instance = new self();

        }

        return self::$instance;

    }

    public function smack_ccp_retrieve_provider_fields($credentials_id = null, $module = null) {
        // error_log("CCP: smack_ccp_retrieve_provider_fields triggered. ID: " . print_r($credentials_id, true) . ", Module: " . print_r($module, true));

        if (empty($credentials_id)) {
            check_ajax_referer('smack-ccp-nonce', 'securekey');
        }
        global $wpdb;
        
        $is_ajax = empty($credentials_id); // If null, we assume it's an AJAX call and we read from POST
        
        if (empty($credentials_id) && isset($_POST['credentials_id'])) {
            $credentials_id = intval($_POST['credentials_id']);
        }
        
        if (empty($module) && isset($_POST['module_type'])) {
            $module = sanitize_text_field( wp_unslash( $_POST['module_type'] ) );
        }

        if (empty($module) && isset($_POST['form_type'])) {
            $form_type = sanitize_text_field( wp_unslash( $_POST['form_type'] ) );
            if (strpos($form_type, 'default_') === 0) {
                $parsed_module = substr($form_type, 8); // length of 'default_'
                if ($parsed_module === 'lead') $module = 'Leads';
                elseif ($parsed_module === 'contact') $module = 'Contacts';
                else $module = $parsed_module;
            }
        }

        // error_log("CCP DEBUG: credentials_id: $credentials_id, module: $module, POST: " . print_r($_POST, true));

        if (empty($credentials_id) || empty($module)) {
            // error_log("CCP Error: Missing credentials_id ($credentials_id) or module ($module) in retrieve_provider_fields");
            if ($is_ajax) wp_send_json_error(['message' => 'All fields are required. Missing credentials or module.']);
            return new \WP_Error('missing_args', 'All fields are required.');
        }
        
        // error_log("CCP: Fetching fields for provider: " . $this->get_provider_by_credentials($credentials_id) . ", Module: $module");
        
        $provider = $this->get_provider_by_credentials($credentials_id);
        
        if (is_wp_error($provider)) {
            wp_send_json_error(['message' => $provider->get_error_message()]);
        }
        
        switch ($provider) {
        
            case 'zoho':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/ZohoAuth.php';
                $instance = ZohoAuth::get_instance();
                break;
            
            case 'zoho-plus':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/ZohoPlusAuth.php';
                $instance = ZohoPlusAuth::get_instance();
                break;

            case 'zoho_support':
            case 'wpzohodesk':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/ZohoDeskAuth.php';
                $instance = ZohoDeskAuth::get_instance();
                // error_log("CCP DEBUG: ZohoDeskAuth instance created for provider: $provider");
                break;
        
            case 'salesforce':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/SalesforceAuth.php';
                $instance = SalesforceAuth::get_instance();
                break;

            case 'freshsales':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/FreshsalesAuth.php';
                $instance = FreshsalesAuth::get_instance();
                break;
            
            case 'vtiger':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/VtigerAuth.php';
                $instance = VtigerAuth::get_instance();
                break;
            
            case 'suite':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/SuiteAuth.php';
                $instance = SuiteAuth::get_instance();
                break;
            
            case 'freshdesk':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/FreshDeskAuth.php';
                $instance = FreshDeskAuth::get_instance();
                break;
            
            case 'vtiger_helpdesk':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/VtigerDeskAuth.php';
                $instance = VtigerDeskAuth::get_instance();
                break;
 
            case 'zendesk':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/ZenDeskAuth.php';
                $instance = ZenDeskAuth::get_instance();
                break;

            default:
                // error_log("CCP DEBUG: Unsupported provider encountered: $provider");
                wp_send_json_error(['message' => "Unsupported provider: $provider. Check DB smack_ccp_provider_list table."]);
                return;
        }

        $fields = $instance->get_default_fields($credentials_id, $module);
        
        if (is_wp_error($fields)) {
            wp_send_json_error([
                'form_fields' => [],
                'message'     => $fields->get_error_message(),
            ]);
        }
        
        if (empty($fields)) {
             wp_send_json_error([
                'form_fields' => [],
                'message'     => "No fields found for module: $module in $provider. Please check if the module has fields in your $provider account.",
            ]);
        }

        // error_log("CCP DEBUG: Fields fetched: " . print_r($fields, true));

        $result = [
            'provider_fields' => $fields,
            'form_fields'     => $fields,
            'fields'          => $fields,
        ];
        
        if ($is_ajax) {
            wp_send_json_success($result);
        }
        
        return $result;
    }
    
    public function smack_ccp_get_credentials_by_provider_type() {
        check_ajax_referer('smack-ccp-nonce', 'securekey');
        global $wpdb;
    
        $provider_table    = "{$wpdb->prefix}smack_ccp_provider_list";
        $credentials_table = "{$wpdb->prefix}smack_ccp_credentials";
    
        // Function to fetch credentials by type
        $get_credentials = function($type) use ($wpdb, $provider_table, $credentials_table) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedIdentifierPlaceholder -- Custom table query; %i requires WP 6.2+.
            return $wpdb->get_results( // phpcs:disable
                $wpdb->prepare(
                    "SELECT c.id, c.name 
                     FROM %i AS c
                     INNER JOIN %i AS p ON c.provider_id = p.id 
                     WHERE p.type = %s AND c.status = 'active' AND c.is_delete = 0 AND p.status = 'active' AND p.is_trash = 0",
                    $credentials_table,
                    $provider_table,
                    $type
                ),
                ARRAY_A
            );
            // phpcs:enable
        };
        
        // Fetch both types
        $crm_credentials = $get_credentials('crm');
        $helpdesk_credentials = $get_credentials('helpdesk');
    
        $response = [
            'crm'      => $crm_credentials,
            'helpdesk' => $helpdesk_credentials,
        ];
    
        wp_send_json_success($response);
    }
    
    private function get_provider_by_credentials($credentials_id) {

        global $wpdb;
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $provider_id = $wpdb->get_var($wpdb->prepare(
            "SELECT provider_id FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d AND status = 'active' AND is_delete = 0",
            $credentials_id
        ));

        if (!$provider_id) {
            return new WP_Error('no_provider_found', 'Provider not found for the provided credentials ID');
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $provider_name = $wpdb->get_var($wpdb->prepare(
            "SELECT provider_name FROM {$wpdb->prefix}smack_ccp_provider_list WHERE id = %d AND status = 'active' AND is_trash = 0",
            $provider_id
        ));
            
        if (!$provider_name) {
            return new WP_Error('no_provider_found', 'Active provider not found for the given provider ID');
        }
        
        // error_log("CCP DEBUG: Provider name fetched for credentials $credentials_id: $provider_name");
        return $provider_name;

    }
    
    //////////////////////////////////////////////////////////////////////////

    public function smack_ccp_get_installed_form_plugins() {
        check_ajax_referer('smack-ccp-nonce', 'securekey');

        require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/ThirdPartyFormProviders/ContactForm7Handler.php';
        require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/ThirdPartyFormProviders/GravityFormsHandler.php';
        require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/ThirdPartyFormProviders/NinjaFormsHandler.php';
        require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/ThirdPartyFormProviders/WPFormsHandler.php';
        require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/ThirdPartyFormProviders/WPFormsProHandler.php';
        require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/ThirdPartyFormProviders/ElementorFormsHandler.php';
        require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/ThirdPartyFormProviders/QuFormHandler.php';

        $handlers = [
            'Contact Form 7'   => ['handler' => ContactForm7Handler::get_instance(), 'file' => 'contact-form-7/wp-contact-form-7.php'],
            'Gravity Form'     => ['handler' => GravityFormsHandler::get_instance(),   'file' => 'gravityforms/gravityforms.php'],
            'Ninja Form'       => ['handler' => NinjaFormsHandler::get_instance(),     'file' => 'ninja-forms/ninja-forms.php'],
            'WP Forms'         => ['handler' => WPFormsHandler::get_instance(),        'file' => 'wpforms-lite/wpforms.php'],
            'WP Forms Pro'     => ['handler' => WPFormProFormsHandler::get_instance(), 'file' => 'wpforms/wpforms.php'],
            'Elementor Form'   => ['handler' => ElementorFormsHandler::get_instance(), 'file' => 'elementor-pro/elementor-pro.php'],
            'QU Forms'         => ['handler' => QUFormsHandler::get_instance(),        'file' => 'quform/quform.php'],
        ];

        $plugins_status = [];
        
        foreach ($handlers as $name => $data) {
            $file = $data['file'];
            $handler = $data['handler'];
    
            if (!file_exists(WP_PLUGIN_DIR . '/' . $file)) {
                $status = 'not_installed';
            } elseif (is_plugin_active($file)) {
                $status = 'active';
            } else {
                $status = 'inactive';
            }
    
            $plugins_status[] = [
                'name'   => $name,
                'slug'   => $file,
                'status' => $status,
            ];
        }
wp_send_json_success([
            'plugins' => $plugins_status,
        ]);

    }

    public function smack_ccp_get_forms_by_plugin() {
        check_ajax_referer('smack-ccp-nonce', 'securekey');
      
        $plugin = isset($_POST['plugin']) ? sanitize_text_field(wp_unslash($_POST['plugin'])) : '';
    
        if (empty($plugin)) {
        
            wp_send_json_error(['message' => 'No plugin specified']);
       
        }
                                                
        $plugin_handlers = [
            'Contact Form 7'   => ['file' => 'ContactForm7Handler.php',     'class' => 'SmackCoders\\CCP\\ContactForm7Handler'],
            'Gravity Form'     => ['file' => 'GravityFormsHandler.php',     'class' => 'SmackCoders\\CCP\\GravityFormsHandler'],
            'Ninja Form'       => ['file' => 'NinjaFormsHandler.php',       'class' => 'SmackCoders\\CCP\\NinjaFormsHandler'],
            'WP Forms'         => ['file' => 'WPFormsHandler.php',          'class' => 'SmackCoders\\CCP\\WPFormsHandler'],
            'WP Forms Pro'     => ['file' => 'WPFormsProHandler.php',       'class' => 'SmackCoders\\CCP\\WPFormsProHandler'],
            'Elementor Form'   => ['file' => 'ElementorFormsHandler.php',   'class' => 'SmackCoders\\CCP\\ElementorFormsHandler'],
            'Qu Forms'         => ['file' => 'QuFormHandler.php',           'class' => 'SmackCoders\\CCP\\QuFormsHandler'],
        ];
        
        if (!isset($plugin_handlers[$plugin])) {
            wp_send_json_error(['message' => 'Unsupported plugin']);
        }
        
        $handler_info = $plugin_handlers[$plugin];
        
        $file_path = SMACK_CCP_PLUGIN_PATH . 'src/php/modules/ThirdPartyFormProviders/' . $handler_info['file'];
$class_name = $handler_info['class'];
if (!file_exists($file_path)) {
            wp_send_json_error(['message' => 'Handler file missing']);
        }
        
        require_once $file_path;
        
        if (!class_exists($class_name)) {
            wp_send_json_error(['message' => 'Handler class not found']);
        }
        
        $instance = $class_name::get_instance();
        
        if (!method_exists($instance, 'get_forms')) {
            wp_send_json_error(['message' => 'get_forms() not implemented']);
        }
 
        $forms = $instance->get_forms();
        
        wp_send_json_success(['forms' => $forms]);

    }

    public function smack_ccp_get_form_fields_by_plugin($third_party_form_id, $plugin) {

        $plugin = sanitize_text_field($plugin);
    
        if (empty($plugin)) {
            wp_send_json_error(['message' => 'No plugin specified']);
        }
    
        // error_log("CCP: In smack_ccp_get_form_fields_by_plugin. plugin='$plugin', third_party_form_id='$third_party_form_id' (type: " . gettype($third_party_form_id) . ")");
        
        if (empty($third_party_form_id)) {
            wp_send_json_error(['message' => 'No form specified. Received: ' . serialize($third_party_form_id)]);
        }
    
        $plugin_handlers = [
            'Contact Form 7'   => ['file' => 'ContactForm7Handler.php',     'class' => 'SmackCoders\\CCP\\ContactForm7Handler'],
            'Gravity Form'     => ['file' => 'GravityFormsHandler.php',     'class' => 'SmackCoders\\CCP\\GravityFormsHandler'],
            'Ninja Form'       => ['file' => 'NinjaFormsHandler.php',       'class' => 'SmackCoders\\CCP\\NinjaFormsHandler'],
            'WP Forms'         => ['file' => 'WPFormsHandler.php',          'class' => 'SmackCoders\\CCP\\WPFormsHandler'],
            'WP Forms Pro'     => ['file' => 'WPFormsProHandler.php',       'class' => 'SmackCoders\\CCP\\WPFormsProHandler'],
            'Elementor Form'   => ['file' => 'ElementorFormsHandler.php',   'class' => 'SmackCoders\\CCP\\ElementorFormsHandler'],
            'Qu Forms'         => ['file' => 'QuFormHandler.php',           'class' => 'SmackCoders\\CCP\\QuFormsHandler'],
        ];
        
        if (!isset($plugin_handlers[$plugin])) {
            wp_send_json_error(['message' => 'Unsupported plugin']);
        }
    
        $handler_info = $plugin_handlers[$plugin];
    
        $file_path = SMACK_CCP_PLUGIN_PATH . 'src/php/modules/ThirdPartyFormProviders/' . $handler_info['file'];
$class_name = $handler_info['class'];
if (!file_exists($file_path)) {
            wp_send_json_error(['message' => 'Handler file missing']);
        }
        
        require_once $file_path;
    
        if (!class_exists($class_name)) {
            wp_send_json_error(['message' => 'Handler class not found']);
        }
    
        $instance = $class_name::get_instance();
    
        if (!method_exists($instance, 'get_form_fields')) {
            wp_send_json_error(['message' => 'get_form_fields() not implemented']);
        }
    
        $fields = $instance->get_form_fields($third_party_form_id);
    
        return ['fields' => $fields];
    }
    
    private function generate_thirdparty_shortcode($plugin, $form_id) {

        switch ($plugin) {

            case 'Contact Form 7':
                $contact_form_post = get_post($form_id);
                if ($contact_form_post && $contact_form_post->post_type === 'wpcf7_contact_form') {
                    $contact_form_title = $contact_form_post->post_title;
                    return '[contact-form-7 id="' . $form_id . '" title="' . esc_attr($contact_form_title) . '"]';
                }
                return '';
    
            case 'Elementor Form':
                return '[elementor_form id="' . intval($form_id) . '"]';
    
            case 'Gravity Form':
                return '[gravityform id="' . intval($form_id) . '" title="true" description="false"]';
            
            case 'Ninja Form':
                return '[ninja_form id="' . intval($form_id) . '"]';
    
            case 'WP Forms':
            case 'WP Forms Pro':
                return '[wpforms id="' . intval($form_id) . '"]';
    
            case 'Qu Forms':
                return '[quform id="' . intval($form_id) . '"]';
    
            default:    
                return '';
        }
    }    
    
    /////////////////////////////////////////////////////////////////////////////////

  public function smack_ccp_handle_form_save() {
    check_ajax_referer('smack-ccp-nonce', 'securekey');
    global $wpdb;

    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated -- validated below via empty() check.
    $form_name      = sanitize_text_field( wp_unslash( $_POST['form_name'] ?? '' ) );
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated -- validated below via empty() check.
    $form_type      = sanitize_text_field( wp_unslash( $_POST['form_type'] ?? '' ) );
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated -- validated below via empty() check.
    $credentials_id = intval( $_POST['credentials_id'] ?? 0 );
    $form_id        = isset($_POST['form_id']) ? intval($_POST['form_id']) : 0;

    if ( empty( $form_name ) || empty( $form_type ) || empty( $credentials_id ) ) {
        wp_send_json_error( [ 'message' => 'Required fields missing.' ] );
        return;
    }

    $plugin = isset($_POST['plugin']) ? sanitize_text_field( wp_unslash( $_POST['plugin'] ) ) : '';
    $module_type    = '';

    $duplicate_handling = isset($_POST['duplicate_handling']) ? sanitize_text_field(wp_unslash($_POST['duplicate_handling'])) : 'Overwrite';
    $lead_owner         = isset($_POST['lead_owner']) ? sanitize_text_field(wp_unslash($_POST['lead_owner'])) : 'Admin';

    if (strpos($form_type, 'default_') === 0) {
        $parsed_module = substr($form_type, 8);
        if ($parsed_module === 'lead') {
            $module_type = 'Leads';
        } elseif ($parsed_module === 'contact') {
            $module_type = 'Contacts';
        } else {
            $module_type = $parsed_module;
        }
    } elseif ($form_type === 'thirdparty') {
        $module_type = sanitize_text_field( wp_unslash( $_POST['module_type'] ?? '' ) );
    } else {
        wp_send_json_error(['message' => 'Invalid form type.']);
    }

    // error_log("CCP: handle_form_save - Type: $form_type, Module: $module_type, Plugin: $plugin, ID: $form_id");

    if (empty($credentials_id) || empty($form_name) || empty($module_type)) {
        wp_send_json_error(['message' => 'Credentials, form name and module are required.']);
    }

    $shortcode = '';
    $provider_fields         = [];
    $form_fields             = [];
    $default_mapping_fields  = [];

    // ─── When EDITING an existing form ───────────────────────────────────────────
    if ($form_id > 0) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedIdentifierPlaceholder -- Custom table query; %i requires WP 6.2+.
        $existing = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT mapping, shortcode FROM %i WHERE id = %d", // phpcs:ignore
                $wpdb->prefix . 'smack_ccp_form_handlers',
                $form_id
            ),
            ARRAY_A
        );

        $db_shortcode    = $existing ? ($existing['shortcode'] ?: '') : '';
        $saved_mapping   = ($existing && !empty($existing['mapping'])) ? json_decode($existing['mapping'], true) : [];
        $db_provider_fields = (!empty($saved_mapping) && is_array($saved_mapping[0])) ? $saved_mapping[0] : [];

        if ($form_type === 'thirdparty') {
            $third_party_form_id = isset($_POST['third_party_form_id']) ? intval($_POST['third_party_form_id']) : 0;

            // 1. Regenerate shortcode from the plugin (local, no Zoho needed)
            if ($third_party_form_id) {
                $new_shortcode = $this->generate_thirdparty_shortcode($plugin, $third_party_form_id);
                $shortcode = !empty($new_shortcode) ? $new_shortcode : $db_shortcode;
            } else {
                $shortcode = $db_shortcode;
            }

            // 2. Load form fields from plugin (local, no Zoho needed)
            if ($third_party_form_id) {
                $form_field_data = $this->smack_ccp_get_form_fields_by_plugin($third_party_form_id, $plugin);
                $form_fields = !empty($form_field_data['fields']) ? $form_field_data['fields'] : [];
            }

            // 3. Try to get CRM provider fields from Zoho; fall back to saved DB mapping if it fails
            $provider_data = $this->smack_ccp_retrieve_provider_fields($credentials_id, $module_type);
            if (!empty($provider_data['provider_fields'])) {
                $provider_fields = $provider_data['provider_fields'];
            } elseif (!empty($db_provider_fields)) {
                // Fall back: use saved mapping fields as provider fields (they carry name/label/required)
                $provider_fields = $db_provider_fields;
            }
            // If both fail, provider_fields stays [] and the mapping table will be empty

        } else {
            // default_lead / default_contact edit — load form_fields from Form Builder (wp_options)
            $shortcode = $db_shortcode;
            $builder_option = ( $form_type === 'default_lead' ) ? 'smack_ccp_builtin_form_default_lead' : 'smack_ccp_builtin_form_default_contact';
            $builder_raw    = get_option( $builder_option );
            if ( ! empty( $builder_raw ) ) {
                $builder_data = json_decode( $builder_raw, true );
                $form_fields  = $builder_data['fields'] ?? [];
            } else {
                $default_struct = $this->get_default_builtin_form_structure( $form_type );
                $form_fields    = $default_struct['fields'];
            }
            // Provider (CRM) fields come from the API
            $provider_data = $this->smack_ccp_retrieve_provider_fields( $credentials_id, $module_type );
            if ( ! empty( $provider_data['provider_fields'] ) ) {
                $provider_fields = $provider_data['provider_fields'];
            } elseif ( ! empty( $db_provider_fields ) ) {
                $provider_fields = $db_provider_fields;
            }
        }

    } else {

    // ─── NEW form – fetch everything live from the API ────────────────────────
    if (strpos($form_type, 'default_') === 0) {
        // NEW form — load form_fields from Form Builder (wp_options), provider_fields from CRM API
        $builder_option = ( $form_type === 'default_lead' ) ? 'smack_ccp_builtin_form_default_lead' : 'smack_ccp_builtin_form_default_contact';
        $builder_raw    = get_option( $builder_option );
        if ( ! empty( $builder_raw ) ) {
            $builder_data = json_decode( $builder_raw, true );
            $form_fields  = $builder_data['fields'] ?? [];
        } else {
            $default_struct = $this->get_default_builtin_form_structure( $form_type );
            $form_fields    = $default_struct['fields'];
        }

        $provider_data = $this->smack_ccp_retrieve_provider_fields( $credentials_id, $module_type );
        if ( ! empty( $provider_data['provider_fields'] ) ) {
            $provider_fields = $provider_data['provider_fields'];
        } else {
            if ( defined('WP_DEBUG') && WP_DEBUG ) {
                // error_log( "CCP: Could not retrieve provider fields for built-in form (type: $form_type, module: $module_type). Form will be saved with empty mapping." );
            }
            $provider_fields = [];
        }

        $shortcode = "[smack_ccp_form id='TEMP_ID']";

        // Build default auto-mapping by matching field names
        $provider_field_names = array_map( function( $f ) {
            return is_array( $f ) ? strtolower( $f['name'] ) : strtolower( $f );
        }, $provider_fields );
        $form_field_names = array_map( function( $f ) {
            return is_array( $f ) ? strtolower( $f['name'] ) : strtolower( $f );
        }, $form_fields );
        for ( $i = 0; $i < min( count( $provider_field_names ), count( $form_field_names ) ); $i++ ) {
            $default_mapping_fields[ $provider_field_names[ $i ] ] = $form_field_names[ $i ];
        }
    }

    if ($form_type === 'thirdparty') {
        $third_party_form_id = isset($_POST['third_party_form_id']) ? intval($_POST['third_party_form_id']) : 0;

        if (!$third_party_form_id) {
            wp_send_json_error(['message' => 'Third-party form ID is required.']);
        }

        $shortcode = $this->generate_thirdparty_shortcode($plugin, $third_party_form_id);
        if (empty($shortcode)) {
            wp_send_json_error(['message' => 'Unsupported plugin or invalid form ID.']);
        }

        $provider_data = $this->smack_ccp_retrieve_provider_fields($credentials_id, $module_type);

        if (empty($provider_data['provider_fields'])) {
            wp_send_json_error(['message' => 'Failed to retrieve provider fields.']);
        }

        $form_field_data = $this->smack_ccp_get_form_fields_by_plugin($third_party_form_id, $plugin);
        if (empty($form_field_data['fields'])) {
            wp_send_json_error(['message' => 'Failed to retrieve form fields.']);
        }

        $provider_fields = $provider_data['provider_fields'];
        $form_fields     = $form_field_data['fields'];
    }

    } // end else (new form)

    $existing_mapping = (isset($existing) && is_array($existing)) ? ($existing['mapping'] ?? null) : null;
    $form_id = $this->insert_form_handler($credentials_id, $form_name, $module_type, $form_type, $form_id, $duplicate_handling, $lead_owner, $existing_mapping);
    if (is_wp_error($form_id)) {
        wp_send_json_error(['message' => $form_id->get_error_message()]);
    }

    if (strpos($form_type, 'default_') === 0) {
        $shortcode = "[smack_ccp_form id='{$form_id}']";
    }

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
    $wpdb->update(
        $wpdb->prefix . 'smack_ccp_form_handlers',
        [
            'shortcode' => $shortcode,
            'form_type' => $form_type,
        ],
        ['id' => $form_id]
    );

    // Final response
    $response = [
        'message'         => 'Form saved successfully!',
        'shortcode'       => $shortcode,
        'id'              => $form_id,
        'form_type'       => $form_type,
        'provider_fields' => $provider_fields,
        'saved_mapping'   => isset($saved_mapping) ? $saved_mapping : [],
    ];

    if ($form_type === 'thirdparty') {
        $response['form_fields'] = $form_fields;
    }

    if (strpos($form_type, 'default_') === 0) {
        $response['form_fields']            = $form_fields;
        $response['default_mapping_fields'] = $default_mapping_fields;
    }

    wp_send_json_success($response);
}

    public function insert_form_handler($credentials_id, $form_name, $module_type, $form_type, $form_id = 0, $duplicate_handling = 'Overwrite', $lead_owner = 'Admin', $mapping = null) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'smack_ccp_form_handlers';

        $data = [
            'credentials_id'      => $credentials_id,
            'form_name'           => $form_name,
            'shortcode'           => '', // Will update later
            'module'              => $module_type,
            'form_type'           => $form_type,
            'status'              => 'active',
            'is_delete'           => 0,
            'duplicate_handling'  => $duplicate_handling,
            'lead_owner'          => $lead_owner,
            'created_at'          => current_time('mysql'),
            'updated_at'          => current_time('mysql'),
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in the calling AJAX entrypoint.
            'third_party_plugin'  => isset($_POST['plugin']) ? sanitize_text_field( wp_unslash( $_POST['plugin'] ) ) : '',
            'third_party_form_id' => null, // Initialize to null, will be set for thirdparty forms
            'mapping'             => $mapping !== null ? $mapping : json_encode([]), // Use provided mapping or default to empty
        ];
        
        // If thirdparty, include third_party_form_id
        if ($form_type === 'thirdparty') {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in the calling AJAX entrypoint.
            $third_party_form_id = isset($_POST['third_party_form_id']) ? sanitize_text_field( wp_unslash( $_POST['third_party_form_id'] ) ) : '';
            if (empty($third_party_form_id)) {
                return new WP_Error('missing_form_id', 'Third-party form ID is required for thirdparty form type.');
            }
            $data['third_party_form_id'] = $third_party_form_id;
        }

        if ($form_id > 0) {
            // Update mode: don't overwrite created_at
            unset($data['created_at']);
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $inserted = $wpdb->update($table_name, $data, ['id' => $form_id]);
            $returned_id = $form_id;
        } else {
            // Insert mode
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $inserted = $wpdb->insert($table_name, $data);
            $returned_id = $wpdb->insert_id;
        }
    
        if ($inserted === false) {
            return new WP_Error('db_insert_error', 'Failed to insert form handler.');
        }
    
        return $returned_id;
    }
    
    private function generate_and_save_shortcode( $form_id ) {
        
        global $wpdb;

        $table = $wpdb->prefix . 'smack_ccp_form_handlers';
    
        $shortcode = "[smack_ccp_form id='{$form_id}']";
    
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $wpdb->update(
            $table,
            [ 'shortcode' => $shortcode ],
            [ 'id' => $form_id ],
            [ '%s' ],
            [ '%d' ]
        );
    
        return $shortcode;

    }

    public function smack_ccp_handle_mapping_save() {
        check_ajax_referer('smack-ccp-nonce', 'securekey');
        global $wpdb;
        $form_id = isset($_POST['form_id']) ? intval($_POST['form_id']) : 0;

        $form_type = isset($_POST['form_type']) ? sanitize_text_field( wp_unslash( $_POST['form_type'] ) ) : '';
        // error_log(print_r(["Status Check" => "Final Log Path Set"], true), 3, WP_CONTENT_DIR . '/antony.log');
        // error_log(print_r(["Form Data" => $_POST], true), 3, WP_CONTENT_DIR . '/antony.log');
        
        $mapping_data = [];
        
        if (strpos($form_type, 'default_') === 0) {
            
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- JSON decoded and validated below.
            $provider_fields_raw = isset($_POST['default_form_mappings']) ? wp_unslash( $_POST['default_form_mappings'] ) : [];
$provider_fields = is_string($provider_fields_raw) ? json_decode(wp_unslash($provider_fields_raw), true) : $provider_fields_raw;
// 🧩 Extract all mandatory field names
            $mandatory_fields = array_column(array_filter($provider_fields, function($field) {
                return !empty($field['required']);
            }), 'name');
// ✅ Check that each mandatory field has a mapped value
            foreach ($mandatory_fields as $field_name) {
                $field = array_filter($provider_fields, function($f) use ($field_name) {
                    return isset($f['name']) && $f['name'] === $field_name;
                });
                $field = reset($field);
                $field_label = !empty($field['label']) ? $field['label'] : $field_name;
    
                if (empty($field['mapped_to'])) {
                    wp_send_json_error(['message' => "Mandatory field '{$field_label}' must be mapped."]);
                }
            }
            
            if (empty($provider_fields) || !is_array($provider_fields)) {
                wp_send_json_error(['message' => 'Missing or invalid Default form Mapping fields.']);
            }
            
            $mapping_data[] = $provider_fields;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $updated_mapping = $wpdb->update(
                $wpdb->prefix . 'smack_ccp_form_handlers',
                ['mapping' => wp_json_encode($mapping_data)],
                ['id' => $form_id]
            );
            if ($updated_mapping !== false) {
                wp_send_json_success(['message' => 'Default mapping saved successfully.']);
            } else {
                wp_send_json_error(['message' => 'Failed to save default mapping.']);
            }
        }
    
        if ($form_type === 'thirdparty') {

            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- JSON decoded and validated below.
            $thirdparty_mappings_raw = isset( $_POST['thirdparty_mappings'] ) ? wp_unslash( $_POST['thirdparty_mappings'] ) : '';
            $thirdparty_mappings = is_string($thirdparty_mappings_raw) ? json_decode(wp_unslash($thirdparty_mappings_raw), true) : $thirdparty_mappings_raw;
    
            if (json_last_error() !== JSON_ERROR_NONE) {
                $error_msg = json_last_error_msg();
wp_send_json_error(['message' => "Invalid JSON in thirdparty_mappings: $error_msg"]);
            }
if (empty($thirdparty_mappings) || !is_array($thirdparty_mappings)) {
                wp_send_json_error(['message' => 'Missing or invalid Thirdparty Form mapping fields.']);
            }
         
            // ✅ Check that each mandatory field has a mapping
            $mandatory_fields = array_column(array_filter($thirdparty_mappings, function($field) {
                return !empty($field['required']);
            }), 'name');
foreach ($mandatory_fields as $field_name) {
                $field = array_filter($thirdparty_mappings, function($f) use ($field_name) {
                    return isset($f['name']) && $f['name'] === $field_name;
                });
                $field = reset($field);
                $field_label = !empty($field['label']) ? $field['label'] : $field_name;
    
                if (empty($field['mapped_to'])) {
                    wp_send_json_error(['message' => "Mandatory field '{$field_label}' must be mapped."]);
                }
            }
            
            $mapping_data[] = $thirdparty_mappings;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $updated_mapping = $wpdb->update(
                $wpdb->prefix . 'smack_ccp_form_handlers',
                ['mapping' => wp_json_encode($mapping_data)],
                ['id' => $form_id]
            );
            if ($updated_mapping !== false) {
                wp_send_json_success(['message' => 'Thirdparty mapping saved successfully.']);
            } else {
                wp_send_json_error(['message' => 'Failed to save thirdparty mapping.']);
            }
        }        
    
        wp_send_json_error(['message' => 'Invalid form type provided.']);
    }
    
  public function smack_ccp_get_all_forms() {
    check_ajax_referer('smack-ccp-nonce', 'securekey');
    global $wpdb;

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
    $forms = $wpdb->get_results(
        "
        SELECT
            f.id AS form_id,
            f.form_name,
            f.shortcode,
            f.module,
            f.form_type,
            f.status,
            f.third_party_form_id,
            f.duplicate_handling,
            f.lead_owner,
            f.created_at,
            c.id AS credential_id,
            c.name AS credential_name,
            f.third_party_plugin,
            p.id AS provider_id,
            p.provider_name,
            p.type AS provider_type
        FROM {$wpdb->prefix}smack_ccp_form_handlers AS f
        LEFT JOIN {$wpdb->prefix}smack_ccp_credentials AS c 
            ON f.credentials_id = c.id AND c.is_delete = 0
        LEFT JOIN {$wpdb->prefix}smack_ccp_provider_list AS p 
            ON c.provider_id = p.id AND p.is_trash = 0
        WHERE f.is_delete = 0
        ",
        ARRAY_A
    );

    if (!empty($forms)) {
        wp_send_json_success(['forms' => $forms]);
    } else {
        wp_send_json_error(['message' => 'No forms found.']);
    }
}


    public function smack_ccp_get_modules_by_provider(){
        check_ajax_referer('smack-ccp-nonce', 'securekey');
        global $wpdb;

        $credentials_table = $wpdb->prefix . 'smack_ccp_credentials';
        $provider_table = $wpdb->prefix . 'smack_ccp_provider_list';
    
        $credentials_id = isset($_POST['credential_id']) ? sanitize_text_field( wp_unslash( $_POST['credential_id'] ) ) : ( isset($_POST['credentials_id']) ? sanitize_text_field( wp_unslash( $_POST['credentials_id'] ) ) : '' );
    
        if (empty($credentials_id)) {
            wp_send_json_error(['message' => 'Credential id is required.']);
            return;
        }

        // Get credentials info
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $credentials = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM %i WHERE id = %d AND is_delete = 0", $credentials_table, $credentials_id), // phpcs:ignore
            ARRAY_A
        );
        if (!$credentials) {
            return '<p>Associated credentials not found.</p>';
        }

        $provider_id = intval($credentials['provider_id']);
        // Get provider info
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $provider = $wpdb->get_var(
            $wpdb->prepare("SELECT provider_name FROM %i WHERE id = %d AND is_trash = 0 AND status = 'active'", $provider_table, $provider_id) // phpcs:ignore
        );
if (!$provider) {
            return '<p>Provider not found or inactive.</p>';
        }  
        
        switch ($provider) {
          
             case 'zoho':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/ZohoAuth.php';
                $instance = ZohoAuth::get_instance();
                break;

            case 'zoho-plus':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/ZohoPlusAuth.php';
                $instance = ZohoPlusAuth::get_instance();
                break;

            case 'zoho_support':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/ZohoDeskAuth.php';
                $instance = ZohoDeskAuth::get_instance();
                break;

            case 'salesforce':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/SalesforceAuth.php';
                $instance = SalesforceAuth::get_instance();
                break;
    
           case 'freshsales':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/FreshsalesAuth.php';
                $instance = FreshsalesAuth::get_instance();
                break;

            case 'vtiger':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/VtigerAuth.php';
                $instance = VtigerAuth::get_instance();
                break;

            case 'suite':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/SuiteAuth.php';
                $instance = SuiteAuth::get_instance();
                break;

            case 'freshdesk':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/FreshDeskAuth.php';
                $instance = FreshDeskAuth::get_instance();
                break;

            case 'vtiger_helpdesk':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/VtigerDeskAuth.php';
                $instance = VtigerDeskAuth::get_instance();
                break;

            case 'zendesk':
                require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/ZenDeskAuth.php';
                $instance = ZenDeskAuth::get_instance();
                break;
    
            default:
                return '<p>Unsupported provider specified.</p>';
            
            }

            $get_modules = $instance->get_modules($credentials_id);

            // Log the result for debugging
// Check for WP_Error and return error response
            if (is_wp_error($get_modules)) {
                wp_send_json_error($get_modules->get_error_message());
                return; // Make sure to stop execution after sending response
            }
   
            // Send success JSON response
            wp_send_json_success($get_modules);


    }
    
    public function smack_ccp_get_form_by_id(){
        check_ajax_referer('smack-ccp-nonce', 'securekey');

        global $wpdb;

        $form_id = isset($_POST['form_id']) ? intval($_POST['form_id']) : 0;
        
        if (!$form_id) {
            wp_send_json_error(['message' => 'Invalid form ID']);
        }   

        $table_name = $wpdb->prefix . 'smack_ccp_form_handlers';

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $form = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM %i WHERE id = %d AND is_delete = 0", $table_name, $form_id), // phpcs:ignore
            ARRAY_A
        );
        
        if ($form) {
            wp_send_json_success(['form' => $form]);
        } else {
            wp_send_json_error(['message' => 'Form not found']);
        }

    }

    public function smack_ccp_update_form_by_id() {
        check_ajax_referer('smack-ccp-nonce', 'securekey');

        global $wpdb;

        $form_id = isset($_POST['form_id']) ? intval($_POST['form_id']) : 0;
        if (!$form_id) {
            wp_send_json_error(['message' => 'Form ID is required.']);
        }

        $form_name = isset($_POST['form_name']) ? sanitize_text_field( wp_unslash( $_POST['form_name'] ) ) : '';
        $shortcode = isset($_POST['shortcode']) ? sanitize_text_field( wp_unslash( $_POST['shortcode'] ) ) : '';
        $module = isset($_POST['module']) ? sanitize_text_field( wp_unslash( $_POST['module'] ) ) : '';
        $form_type = isset($_POST['form_type']) ? sanitize_text_field( wp_unslash( $_POST['form_type'] ) ) : '';
        $third_party_form_id = isset($_POST['third_party_form_id']) ? sanitize_text_field( wp_unslash( $_POST['third_party_form_id'] ) ) : null;
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- JSON encoded mapping; sanitized on decode.
        $mapping = isset($_POST['mapping']) ? wp_unslash( $_POST['mapping'] ) : [];

        if (empty($form_name) || empty($shortcode) || empty($module) || empty($form_type)) {
            wp_send_json_error(['message' => 'Missing required form fields.']);
        }
        
        $mapping_json = is_string($mapping) ? $mapping : wp_json_encode($mapping);

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $updated = $wpdb->update(
            $wpdb->prefix . 'smack_ccp_form_handlers',
            [
                'form_name' => $form_name,
                'shortcode' => $shortcode,
                'module' => $module,
                'form_type' => $form_type,
                'third_party_form_id' => $third_party_form_id,
                'mapping' => $mapping_json,
                'updated_at' => current_time('mysql', 1)
            ],
            ['id' => $form_id]
        );

        if ($updated !== false) {
            wp_send_json_success(['message' => 'Form updated successfully.']);
        } else {
            wp_send_json_error(['message' => 'Failed to update the form.']);
        }

    }

     /**
     * Shortcode callback: renders the form by ID.
     */
   public static function smack_render_form($atts) {
    global $wpdb;

    // Enqueue form styles
    wp_enqueue_style(
        'smack-ccp-form',
        SMACK_CCP_PLUGIN_URL . 'assets/css/smack-ccp-form.css',
        [],
        '1.0.0'
    );
    // Enqueue jQuery and custom script
    wp_enqueue_script('jquery');
    wp_enqueue_script(
        'smack-ccp-form',
        SMACK_CCP_PLUGIN_URL . 'assets/js/smack-ccp-form.js',
        ['jquery'],
        '1.0.0',
        true // Load in footer
    );
    // Localize ajaxurl for the script
    wp_localize_script('smack-ccp-form', 'smack_ccp_vars', [
        'ajaxurl' => admin_url('admin-ajax.php')
    ]);

    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only data retrieval.
    if (isset($_GET['smack_ccp_form_status']) && sanitize_text_field( wp_unslash( $_GET['smack_ccp_form_status'] ) ) === 'success') {
        echo '<p class="success-message">Form submitted successfully!</p>';
    }
    
    $atts = shortcode_atts([
        'id' => 0,
    ], $atts);

    $form_id = intval($atts['id']);
    
    if (!$form_id) {
        return '<p>Invalid form ID.</p>';
    }
    
    $form_table = $wpdb->prefix . 'smack_ccp_form_handlers';
    $credentials_table = $wpdb->prefix . 'smack_ccp_credentials';
    $provider_table = $wpdb->prefix . 'smack_ccp_provider_list';
    
    // Get the form
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
    $form = $wpdb->get_row(
        $wpdb->prepare("SELECT * FROM %i WHERE id = %d AND status = 'active' AND is_delete = 0", $form_table, $form_id), // phpcs:ignore
        ARRAY_A
    );

    if (!$form) {
        return '<p>Form not found or inactive.</p>';
    }

    $credentials_id = intval($form['credentials_id']);
    $module = sanitize_text_field($form['module']);
    // Get credentials info
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
    $credentials = $wpdb->get_row(
        $wpdb->prepare("SELECT * FROM %i WHERE id = %d AND is_delete = 0", $credentials_table, $credentials_id), // phpcs:ignore
        ARRAY_A
    );

    if (!$credentials) {
        return '<p>Associated credentials not found.</p>';
    }

    $provider_id = intval($credentials['provider_id']);

    // Get provider info
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
    $provider = $wpdb->get_var(
        $wpdb->prepare("SELECT provider_name FROM %i WHERE id = %d AND is_trash = 0 AND status = 'active'", $provider_table, $provider_id) // phpcs:ignore
    );
    
    if (!$provider) {
        return '<p>Provider not found or inactive.</p>';
    }
    
    // Instantiate corresponding auth class
    switch ($provider) {
        case 'zoho':
            require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/ZohoAuth.php';
            $instance = ZohoAuth::get_instance();
            break;
    
        case 'zoho-plus':
            require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/ZohoPlusAuth.php';
            $instance = ZohoPlusAuth::get_instance();
            break;
        
        case 'zoho_support':
            require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/ZohoDeskAuth.php';
            $instance = ZohoDeskAuth::get_instance();
            break;
    
        case 'salesforce':
            require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/SalesforceAuth.php';
            $instance = SalesforceAuth::get_instance();
            break;
    
        case 'freshsales':
            require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/FreshsalesAuth.php';
            $instance = FreshsalesAuth::get_instance();
            break;
    
        case 'vtiger':
            require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/VtigerAuth.php';
            $instance = VtigerAuth::get_instance();
            break;
    
        case 'suite':
            require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/SuiteAuth.php';
            $instance = SuiteAuth::get_instance();
            break;
    
        case 'freshdesk':
            require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/FreshDeskAuth.php';
            $instance = FreshDeskAuth::get_instance();
            break;
    
        case 'vtiger_helpdesk':
            require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/VtigerDeskAuth.php';
            $instance = VtigerDeskAuth::get_instance();
            break;
    
        case 'zendesk':
            require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/ZenDeskAuth.php';
            $instance = ZenDeskAuth::get_instance();
            break;
    
        default:
            return '<p>Unsupported provider specified.</p>';
    }
        
    $fields = [];

    // For built-in forms, always load fields & styles from the Form Builder (wp_options)
    if ( strpos( $form['form_type'] ?? '', 'default_' ) === 0 ) {
        $builder_option = ( $form['form_type'] === 'default_lead' )
            ? 'smack_ccp_builtin_form_default_lead'
            : 'smack_ccp_builtin_form_default_contact';
        $builder_raw = get_option( $builder_option );
        if ( ! empty( $builder_raw ) ) {
            $builder_data = json_decode( $builder_raw, true );
            $fields       = $builder_data['fields'] ?? [];
            if ( ! empty( $builder_data['form_settings'] ) ) {
                $form['form_settings'] = wp_json_encode( $builder_data['form_settings'] );
            }
        } else {
            $default_struct        = self::get_default_builtin_form_structure( $form['form_type'] );
            $fields                = $default_struct['fields'];
            $form['form_settings'] = wp_json_encode( $default_struct['form_settings'] );
        }
    } else {
        $saved_mapping = json_decode( $form['mapping'], true );
        if ( ! empty( $saved_mapping ) && is_array( $saved_mapping[0] ) ) {
            $fields = $saved_mapping[0];
        } else {
            if ( ! method_exists( $instance, 'get_default_fields' ) ) {
                return '<p>Provider does not support fetching fields.</p>';
            }
            $fields = $instance->get_default_fields( $credentials_id, $module );
        }
    }

    if ( empty( $fields ) || ! is_array( $fields ) ) {
        return '<p>No fields available to render.</p>';
    }

    return self::generate_form_html( $form_id, $fields, $form );
}
/**
 * Centralized CRM payload sanitizer.
 *
 * Cleans and validates field values before sending to ANY CRM or helpdesk provider.
 * Call this right after building $crm_payload and before calling $instance->sync_data().
 *
 * @param array  $crm_payload  Associative array of CRM field => value pairs.
 * @param string $provider     Provider name (e.g. 'zoho', 'salesforce', 'freshdesk').
 * @return array  Sanitized payload.
 */
public static function sanitize_crm_payload(array $crm_payload, string $provider = ''): array {

    // 1. Drop empty-string / null values so CRM APIs don't receive empty fields.
    foreach ($crm_payload as $key => $value) {
        if ($value === '' || $value === null) {
            unset($crm_payload[$key]);
        }
    }

    // 2. Lookup / User-ID fields — must be 15+ digit bigints (Zoho, Vtiger, Suite CRM style).
    //    Remove values like "1", "0", "admin" that would cause INVALID_DATA errors.
    $lookup_id_fields = ['Owner', 'id', 'Id', 'Contact_Id', 'Account_Id', 'Lead_Id', 'Deal_Id', 'Ticket_Id'];
    foreach ($lookup_id_fields as $field) {
        if (isset($crm_payload[$field])) {
            $val = (string) $crm_payload[$field];
            $digits = ltrim($val, '-');
            // Remove if not all-digit or shorter than 15 characters
            if (!ctype_digit($digits) || strlen($digits) < 15) {
                unset($crm_payload[$field]);
            }
        }
    }

    // 3. Email fields — must pass basic format validation.
    $email_fields = ['Email', 'email', 'Secondary_Email', 'Other_Email'];
    foreach ($email_fields as $field) {
        if (isset($crm_payload[$field]) && !is_email($crm_payload[$field])) {
            unset($crm_payload[$field]);
        }
    }

    // 4. Website / URL fields — must contain a dot, not be an email, and be >= 5 chars.
    $url_fields = ['Website', 'website', 'URL', 'url'];
    $invalid_urls = ['n/a', 'none', 'nil', 'http://', 'https://', 'http://--', 'https://--', 'na', '-'];
    foreach ($url_fields as $field) {
        if (isset($crm_payload[$field])) {
            $url = trim($crm_payload[$field]);
            if (
                strlen($url) < 5 ||
                strpos($url, '.') === false ||
                strpos($url, '@') !== false ||
                in_array(strtolower($url), $invalid_urls)
            ) {
                unset($crm_payload[$field]);
            }
        }
    }

    // 5. Phone fields — strip everything except digits, +, -, (, ), space.
    //    Remove if less than 5 chars after stripping.
    $phone_fields = ['Phone', 'phone', 'Mobile', 'mobile', 'Fax', 'fax', 'Home_Phone', 'Other_Phone', 'Assistant_Phone'];
    foreach ($phone_fields as $field) {
        if (isset($crm_payload[$field])) {
            $phone = preg_replace('/[^\d\+\-\(\)\s]/', '', $crm_payload[$field]);
            if (strlen(preg_replace('/[\s\+\-\(\)]/', '', $phone)) < 5) {
                unset($crm_payload[$field]);
            } else {
                $crm_payload[$field] = $phone;
            }
        }
    }

    // 6. Geo-coordinate fields — Latitude must be -90 to 90, Longitude -180 to 180.
    //    Remove whole-number placeholders (0, 1, -1).
    $geo_fields = [
        'Latitude'  => [-90, 90],
        'Longitude' => [-180, 180],
    ];
    foreach ($geo_fields as $field => $range) {
        if (isset($crm_payload[$field])) {
            $geo_val = (float) $crm_payload[$field];
            $is_placeholder = ($geo_val === 0.0 || ($geo_val >= -1.0 && $geo_val <= 1.0 && fmod($geo_val, 1.0) === 0.0));
            $out_of_range = ($geo_val < $range[0] || $geo_val > $range[1]);
            if ($is_placeholder || $out_of_range) {
                unset($crm_payload[$field]);
            }
        }
    }

    // 7. Purely numeric fields — cast strings to numbers to prevent type mismatches.
    $numeric_fields = ['Annual_Revenue', 'Revenue', 'No_of_Employees', 'Number_Of_Employees', 'Rating', 'Priority'];
    foreach ($numeric_fields as $field) {
        if (isset($crm_payload[$field])) {
            $val = $crm_payload[$field];
            if (is_numeric($val)) {
                // Preserve integer vs float
                $crm_payload[$field] = (strpos((string) $val, '.') !== false) ? (float) $val : (int) $val;
            } else {
                // Non-numeric value for a numeric field — remove it
                unset($crm_payload[$field]);
            }
        }
    }

    // 8. Boolean fields — normalize to true PHP booleans.
    $boolean_fields = ['Email_Opt_Out', 'email_opt_out', 'Unsubscribed_Mode', 'Do_Not_Disturb'];
    foreach ($boolean_fields as $field) {
        if (isset($crm_payload[$field])) {
            $val = $crm_payload[$field];
            if (is_string($val)) {
                $crm_payload[$field] = in_array(strtolower(trim($val)), ['true', '1', 'yes', 'on'], true);
            } else {
                $crm_payload[$field] = (bool) $val;
            }
        }
    }

    // 9. Date / DateTime fields — normalize to ISO 8601.
    $date_fields = ['Closing_Date', 'Date_of_Birth', 'Lead_Conversion_Time', 'Close_Date'];
    foreach ($date_fields as $field) {
        if (isset($crm_payload[$field])) {
            $ts = strtotime($crm_payload[$field]);
            if ($ts === false) {
                unset($crm_payload[$field]);
            } else {
                $crm_payload[$field] = gmdate('Y-m-d', $ts);
            }
        }
    }

    return $crm_payload;
}

public static function smack_ccp_handle_default_form_submission() {

    global $wpdb;

    $log_file = SMACK_CCP_PLUGIN_PATH . 'debug.log';

    function safe_log($label, $data, $log_file) {
        if ( defined('WP_DEBUG') && WP_DEBUG ) {
            $timestamp = wp_date('Y-m-d H:i:s');
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r -- Debug logging only.
            $log_entry = "[CCP Form] [$timestamp] [$label] " . print_r($data, true);
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug logging only.
            // error_log($log_entry);
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable -- Simple existence check.
            if (is_writable($log_file)) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug logging only.
                // error_log($log_entry . "\n", 3, $log_file);
            }
        }
    }

    try {
        $form_id = isset($_POST['form_id']) ? intval($_POST['form_id']) : 0;
        if (!$form_id || $form_id <= 0) {
            safe_log('Error', 'Invalid or missing form_id', $log_file);
            wp_send_json_error(['message' => 'Invalid or missing form_id']);
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- wp_verify_nonce handles its own sanitization.
        if (!isset($_POST['smack_ccp_nonce']) || !wp_verify_nonce( wp_unslash( $_POST['smack_ccp_nonce'] ), 'smack_ccp_form_submit_' . $form_id)) {
            safe_log('Error', 'Nonce check failed', $log_file);
            wp_send_json_error(['message' => 'Security check failed']);
        }

        $form_data = $_POST;
        unset($form_data['action'], $form_data['form_id'], $form_data['smack_ccp_nonce'], $form_data['_wp_http_referer']);

        $sanitized_data = [];
        foreach ($form_data as $key => $value) {
            $sanitized_data[$key] = is_array($value)
                ? array_map('sanitize_text_field', $value)
                : sanitize_text_field($value);
        }

        safe_log('Sanitized Data', $sanitized_data, $log_file);

        // Insert into default submissions table
        $table_name = $wpdb->prefix . 'smack_ccp_default_form_submissions';
        $data = [
            'form_id' => $form_id,
            'submitted_data' => wp_json_encode($sanitized_data), // Changed from submission_data
            'submitted_at' => current_time('mysql'),
        ];

        safe_log('Insert Data', $data, $log_file);

        // Verify table exists
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $table_exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table_name)) === $table_name;
        if (!$table_exists) {
            safe_log('Error', "Table $table_name does not exist", $log_file);
            wp_send_json_error(['message' => 'Database table missing']);
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $inserted = $wpdb->insert($table_name, $data);

        if ($inserted === false) {
            safe_log('DB Error', 'Last error: ' . $wpdb->last_error . ' | Last query: ' . $wpdb->last_query, $log_file);
            wp_send_json_error(['message' => 'Database insertion failed']);
        }

        safe_log('Insert Success', 'Data inserted for form_id: ' . $form_id, $log_file);

        // Email
        $user_email = isset($sanitized_data['Email']) ? sanitize_email($sanitized_data['Email']) : '';
        if (!empty($user_email) && is_email($user_email)) {
            $subject = "Thanks for Your Submission!";
            $body = "<p>Hi,</p><p>Thank you for submitting the form. Here is a summary of your submission:</p><table style='border-collapse: collapse; width: 100%;'>";
            foreach ($sanitized_data as $key => $value) {
                $display_value = is_array($value) ? implode(', ', array_map('esc_html', $value)) : esc_html($value);
                $body .= "<tr><td style='border: 1px solid #ddd; padding: 8px; font-weight: bold; background-color: #f9f9f9;'>"
                    . esc_html(ucfirst($key)) . "</td><td style='border: 1px solid #ddd; padding: 8px;'>"
                    . $display_value . "</td></tr>";
            }
            $body .= "</table>";
            $headers = ['Content-Type: text/html; charset=UTF-8'];

            $mail_sent = wp_mail($user_email, $subject, $body, $headers);
            safe_log('Mail Status', $mail_sent ? "Mail sent to $user_email" : "Mail FAILED to $user_email", $log_file);
        }

        // Fetch form handler
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $form_handler = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT credentials_id, module, mapping
                 FROM {$wpdb->prefix}smack_ccp_form_handlers
                 WHERE id = %d AND status = 'active'",
                $form_id
            ),
            ARRAY_A
        );

        if (empty($form_handler)) {
            safe_log('Error', "No form handler found for form_id: $form_id", $log_file);
            wp_send_json_error(['message' => 'No form handler configuration found']);
        }

        foreach ($form_handler as $credentials) {
            $credentials_id = intval($credentials['credentials_id']);
            $module = sanitize_text_field($credentials['module']);
            $mapping = json_decode($credentials['mapping'], true);

            // Fallback mapping if empty
            if (empty($mapping)) {
                $default_keys = ['First_Name', 'Last_Name', 'Email', 'Phone', 'Lead_Source', 'Account_Name'];
                $generated_mapping = ['group_1' => []];
                foreach ($default_keys as $field) {
                    if (isset($sanitized_data[$field])) {
                        $generated_mapping['group_1'][$field] = $field;
                    }
                }
                $mapping = [$generated_mapping];
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                $wpdb->update(
                    $wpdb->prefix . 'smack_ccp_form_handlers',
                    ['mapping' => wp_json_encode($mapping)],
                    ['id' => $form_id]
                );
            }

            // Provider ID & name
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $provider_id = $wpdb->get_var($wpdb->prepare(
                "SELECT provider_id FROM {$wpdb->prefix}smack_ccp_credentials WHERE id = %d AND status = 'active' AND is_delete = 0",
                $credentials_id
            ));

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $provider = $wpdb->get_var($wpdb->prepare(
                "SELECT provider_name FROM {$wpdb->prefix}smack_ccp_provider_list WHERE id = %d AND status = 'active' AND is_trash = 0",
                $provider_id
            ));

            if (empty($provider)) {
                safe_log('Error', "Provider not found for credential_id: $credentials_id", $log_file);
                wp_send_json_error(['message' => 'Invalid CRM provider']);
            }

            // CRM Auth
            switch ($provider) {
                case 'zoho': require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/ZohoAuth.php'; $instance = ZohoAuth::get_instance(); break;
                case 'zoho-plus': require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/ZohoPlusAuth.php'; $instance = ZohoPlusAuth::get_instance(); break;
                case 'zoho_support': require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/ZohoDeskAuth.php'; $instance = ZohoDeskAuth::get_instance(); break;
                case 'salesforce': require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/SalesforceAuth.php'; $instance = SalesforceAuth::get_instance(); break;
                case 'freshsales': require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/FreshsalesAuth.php'; $instance = FreshsalesAuth::get_instance(); break;
                case 'vtiger': require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/VtigerAuth.php'; $instance = VtigerAuth::get_instance(); break;
                case 'suite': require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/crm/SuiteAuth.php'; $instance = SuiteAuth::get_instance(); break;
                case 'freshdesk': require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/FreshDeskAuth.php'; $instance = FreshDeskAuth::get_instance(); break;
                case 'vtiger_helpdesk': require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/VtigerDeskAuth.php'; $instance = VtigerDeskAuth::get_instance(); break;
                case 'zendesk': require_once SMACK_CCP_PLUGIN_PATH . 'src/php/modules/authentication/helpdesk/ZenDeskAuth.php'; $instance = ZenDeskAuth::get_instance(); break;
                default: wp_send_json_error(['message' => 'Unsupported provider']); return;
            }

            // Prepare payload
            $first_group = is_array($mapping) ? reset($mapping) : [];
            $mapping_flat = self::flatten_mapping($first_group);

            $crm_payload = [];
            foreach ($mapping_flat as $crm_field => $form_field_name) {
                if (isset($form_data[$form_field_name])) {
                    $raw_value = $form_data[$form_field_name];
                    $value = is_array($raw_value) ? sanitize_text_field(reset($raw_value)) : sanitize_text_field($raw_value);
                    $crm_payload[$crm_field] = $value;
                }
            }

            // Build required-field registry from the raw mapping (uses the 'required' flag per field)
            $required_fields = []; // [ 'crm_field_name' => 'Human Label' ]
            if (is_array($first_group)) {
                foreach ($first_group as $field_def) {
                    if (!is_array($field_def)) continue;
                    $is_required = !empty($field_def['required']) || !empty($field_def['mandatory']);
                    if ($is_required) {
                        $crm_key   = $field_def['mapped_to'] ?? ($field_def['name'] ?? '');
                        $label     = $field_def['label'] ?? $crm_key;
                        if (!empty($crm_key)) {
                            $required_fields[$crm_key] = $label;
                        }
                    }
                }
            }

            safe_log('CRM Payload (raw)', $crm_payload, $log_file);

            // Centralized validation: clean payload before sending to any CRM/helpdesk provider
            $crm_payload = self::sanitize_crm_payload($crm_payload, $provider);

            safe_log('CRM Payload (sanitized)', $crm_payload, $log_file);

            // Mandatory field check — verify all required fields survived sanitization and are non-empty
            $missing_fields = [];
            foreach ($required_fields as $crm_key => $label) {
                if (!isset($crm_payload[$crm_key]) || $crm_payload[$crm_key] === '') {
                    $missing_fields[] = $label;
                }
            }
            if (!empty($missing_fields)) {
                $missing_list = implode(', ', $missing_fields);
                safe_log('Missing required fields', $missing_fields, $log_file);
                wp_send_json_error([
                    'message'        => 'Please fill in all required fields before submitting.',
                    'missing_fields' => $missing_fields,
                    'missing_label'  => 'Required field' . (count($missing_fields) > 1 ? 's' : '') . ' missing: ' . $missing_list,
                ]);
                return;
            }

            $sync_result = $instance->sync_data($credentials_id, $module, $crm_payload);

            if (is_wp_error($sync_result)) {
                safe_log('Sync Error', $sync_result->get_error_message(), $log_file);
                wp_send_json_error([
                    'message' => 'CRM sync error',
                    'error' => $sync_result->get_error_message()
                ]);
                return;
            }

            safe_log('Sync Result', $sync_result, $log_file);

            $sync_status  = $sync_result['status'] ?? 'failed';
            $sync_message = $sync_result['message'] ?? 'Unknown result';

            // Insert log
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $log_inserted = $wpdb->insert($wpdb->prefix . 'smack_ccp_log_list', [
                'form_id'          => $form_id,
                'submission_data'  => maybe_serialize($form_data),
                'submitted_at'     => current_time('mysql'),
                'status'           => $sync_status,
                'response'         => is_array($sync_result['response'] ?? null) ? json_encode($sync_result['response']) : ($sync_result['response'] ?? ''),
                'return_id'        => $sync_result['id'] ?? '',
                'message'          => is_array($sync_message) ? json_encode($sync_message) : $sync_message,
                'resync_attempted' => 0,
                'resync_date'      => null,
                'provider'         => $provider,
                'credential_id'    => $credentials_id,
                'module'           => $module,
                'crm_payload'      => maybe_serialize($crm_payload),
                'submission_count' => 1
            ]);

            if ($log_inserted === false) {
                safe_log('Log Insertion Error', $wpdb->last_error, $log_file);
            }

            // If this handler failed, return error immediately
            if ($sync_status === 'failed') {
                wp_send_json_error([
                    'message' => 'CRM sync failed: ' . (is_array($sync_message) ? json_encode($sync_message) : $sync_message),
                ]);
                return;
            }
        }

        wp_send_json_success(['message' => "Data successfully synced to $provider provider"]);

    } catch (Exception $e) {
        safe_log('Fatal Exception', $e->getMessage(), $log_file);
        wp_send_json_error(['message' => 'Unexpected error occurred.', 'error' => $e->getMessage()]);
    }
}





public static function flatten_mapping($mapping): array {
    if (!is_array($mapping)) {
        return [];
    }

    $result = [];
    foreach ($mapping as $key => $value) {
        if (is_array($value)) {
            if (isset($value['name']) || isset($value['label']) || isset($value['mapped_to'])) {
                $form_field = $value['name'] ?? $value['label'] ?? '';
                $crm_field = $value['mapped_to'] ?? $form_field;
                if (!empty($crm_field) && !empty($form_field) && !is_array($form_field) && !is_array($crm_field)) {
                    $result[$crm_field] = $form_field;
                }
            } else {
                foreach ($value as $k => $v) {
                    if (is_array($v)) {
                        if (isset($v['name']) || isset($v['label']) || isset($v['mapped_to'])) {
                            $form_field = $v['name'] ?? $v['label'] ?? '';
                            $crm_field = $v['mapped_to'] ?? $form_field;
                            if (!empty($crm_field) && !empty($form_field) && !is_array($form_field) && !is_array($crm_field)) {
                                $result[$crm_field] = $form_field;
                            }
                        }
                    } else {
                        if (!is_array($k) && !is_array($v)) {
                            $result[$k] = $v;
                        }
                    }
                }
            }
        } else {
            $result[$key] = $value;
        }
    }
    return $result;
}
public function saveFormMapping() {
    check_ajax_referer( 'smack-ccp-nonce', 'securekey' );
    global $wpdb;

    $form_id = isset( $_POST['form_id'] ) ? intval( $_POST['form_id'] ) : 0;
    if ( empty( $form_id ) ) {
        wp_send_json_error( [ 'message' => 'Required.' ] );
        return;
    }
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- JSON encoded mapping; sanitized on decode.
    $raw_mapping = isset($_POST['mapping']) ? wp_unslash( $_POST['mapping'] ) : [];

    if (!empty($raw_mapping)) {
        // Optional: sanitize or validate if needed
        $mapping_json = wp_json_encode($raw_mapping);

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $wpdb->update(
            "{$wpdb->prefix}smack_ccp_form_handlers",
            ['mapping' => $mapping_json],
            ['id' => $form_id]
        );

        wp_send_json_success(['message' => 'Mapping saved successfully']);
    } else {
        wp_send_json_error(['message' => 'Mapping is empty']);
    }
}




    private static function generate_form_html($form_id, $fields, $form = null) {
        ob_start();
        
        $settings = [];
        if ($form && !empty($form['form_settings'])) {
            $settings = json_decode($form['form_settings'], true);
            if (!is_array($settings)) {
                $settings = [];
            }
        }
        
        $header_title = $settings['header_title'] ?? '';
        $header_desc = $settings['header_desc'] ?? '';
        $label_layout = $settings['label_layout'] ?? 'block'; 
        $form_width = $settings['form_width'] ?? '600px';
        $theme_color = $settings['theme_color'] ?? '#6c5ce7';
        $label_color = $settings['label_color'] ?? '#333333';
        $label_font_size = $settings['label_font_size'] ?? '14px';
        $label_font_weight = $settings['label_font_weight'] ?? '600';
        $submit_button_text = $settings['submit_button_text'] ?? 'Submit';
        $submit_button_color = $settings['submit_button_color'] ?? '#6c5ce7';
        $submit_button_text_color = $settings['submit_button_text_color'] ?? '#ffffff';
        $submit_button_loading_text = $settings['submit_button_loading_text'] ?? 'Submitting...';
        $submit_button_loading_indicator = $settings['submit_button_loading_indicator'] ?? 'spinner';
        $submit_button_loading_gif_url = $settings['submit_button_loading_gif_url'] ?? '';
        $input_bg_color = $settings['input_bg_color'] ?? '#ffffff';
        $input_border_radius = $settings['input_border_radius'] ?? '6px';
        $after_submit = $settings['after_submit'] ?? 'message'; 
        $success_message = $settings['success_message'] ?? 'Thank you for your submission!';
        $redirect_url = $settings['redirect_url'] ?? '';
        $form_action = $settings['form_action'] ?? '';
        $popup_title = $settings['popup_title'] ?? 'Success!';

        // Container / wrapper layout settings
        $container_display = $settings['container_display'] ?? 'block';
        $container_flex_direction = $settings['container_flex_direction'] ?? 'row';
        $container_flex_justify = $settings['container_flex_justify'] ?? 'flex-start';
        $container_flex_align = $settings['container_flex_align'] ?? 'stretch';
        $container_flex_wrap = $settings['container_flex_wrap'] ?? 'nowrap';
        $container_grid_columns = $settings['container_grid_columns'] ?? '1fr';
        $container_grid_gap = $settings['container_grid_gap'] ?? '16px';
        $container_padding = $settings['container_padding'] ?? '';
        $container_bg = $settings['container_bg'] ?? '';

        // Thank-you replacement content settings
        $thankyou_content = $settings['thankyou_content'] ?? '<h2>Thank you!</h2><p>Your submission has been received.</p>';
        $thankyou_text_align = $settings['thankyou_text_align'] ?? 'center';
        $thankyou_padding = $settings['thankyou_padding'] ?? '48px 32px';
        $thankyou_color = $settings['thankyou_color'] ?? '#1a1a1a';
        $thankyou_bg = $settings['thankyou_bg'] ?? '#f4f3ff';
        $thankyou_font_size = $settings['thankyou_font_size'] ?? '16px';
        $thankyou_border_radius = $settings['thankyou_border_radius'] ?? '12px';

        $form_class = 'smack-ccp-form-' . esc_attr( (string) $form_id );

        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS output; $form_class is derived from integer form_id and all values are esc_attr'd.
        echo '<style>';
        echo '.' . $form_class . ' {';
        echo '    max-width: ' . esc_attr($form_width) . ';';
        echo '    margin: 24px auto;';
        echo '    padding: 32px;';
        echo '    background: #ffffff;';
        echo '    border-radius: 12px;';
        echo '    box-shadow: 0 8px 30px rgba(0,0,0,0.05);';
        echo '    border: 1px solid #f0f0f0;';
        echo '    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;';
        echo '    box-sizing: border-box;';
        $form_container_css = self::convert_style_to_css($settings['form_container_style'] ?? []);
        if (!empty($form_container_css)) {
            echo $form_container_css;
        }
        echo '}';
        
        echo '.' . $form_class . ' .form-header {';
        echo '    margin-bottom: 24px;';
        echo '    border-bottom: 1px solid #f0f0f0;';
        echo '    padding-bottom: 16px;';
        echo '}';
        echo '.' . $form_class . ' .form-header h2 {';
        echo '    margin: 0 0 8px 0;';
        echo '    font-size: 22px;';
        echo '    font-weight: 700;';
        echo '    color: #1a1a1a;';
        echo '}';
        echo '.' . $form_class . ' .form-header p {';
        echo '    margin: 0;';
        echo '    font-size: 14px;';
        echo '    color: #666;';
        echo '    line-height: 1.5;';
        echo '}';

        echo '.' . $form_class . ' .smack-field-wrap {';
        echo '    margin-bottom: 20px;';
        if ($label_layout === 'inline') {
            echo '    display: flex;';
            echo '    align-items: center;';
            echo '    justify-content: space-between;';
            echo '    gap: 16px;';
        } else {
            echo '    display: block;';
        }
        echo '}';
        
        echo '.' . $form_class . ' label.smack-ccp-label {';
        echo '    display: block;';
        if ($label_layout === 'inline') {
            echo '    width: 30%;';
            echo '    margin-bottom: 0;';
        } else {
            echo '    width: 100%;';
            echo '    margin-bottom: 6px;';
        }
        echo '    font-size: ' . esc_attr($label_font_size) . ';';
        echo '    font-weight: ' . esc_attr($label_font_weight) . ';';
        echo '    color: ' . esc_attr($label_color) . ';';
        echo '}';

        echo '.' . $form_class . ' .smack-input-container {';
        if ($label_layout === 'inline') {
            echo '    width: 70%;';
        } else {
            echo '    width: 100%;';
        }
        echo '}';

        echo '.' . $form_class . ' input[type="text"],';
        echo '.' . $form_class . ' input[type="email"],';
        echo '.' . $form_class . ' input[type="number"],';
        echo '.' . $form_class . ' input[type="tel"],';
        echo '.' . $form_class . ' input[type="url"],';
        echo '.' . $form_class . ' input[type="password"],';
        echo '.' . $form_class . ' input[type="date"],';
        echo '.' . $form_class . ' textarea,';
        echo '.' . $form_class . ' select {';
        echo '    width: 100%;';
        echo '    padding: 10px 14px;';
        echo '    border: 1px solid #dcdde1;';
        echo '    border-radius: ' . esc_attr($input_border_radius) . ';';
        echo '    background-color: ' . esc_attr($input_bg_color) . ';';
        echo '    font-size: 14px;';
        echo '    color: #2f3640;';
        echo '    box-sizing: border-box;';
        echo '    transition: all 0.3s ease;';
        echo '}';
        
        echo '.' . $form_class . ' input:focus,';
        echo '.' . $form_class . ' textarea:focus,';
        echo '.' . $form_class . ' select:focus {';
        echo '    border-color: ' . esc_attr($theme_color) . ';';
        echo '    outline: none;';
        echo '    box-shadow: 0 0 0 3px ' . esc_attr(self::hex2rgba($theme_color, 0.15)) . ';';
        echo '}';

        echo '.' . $form_class . ' input[type="submit"], .' . $form_class . ' button[type="submit"] {';
        echo '    background: ' . esc_attr($submit_button_color) . ';';
        echo '    color: ' . esc_attr($submit_button_text_color) . ';';
        echo '    border: none;';
        echo '    padding: 12px 28px;';
        echo '    border-radius: ' . esc_attr($input_border_radius) . ';';
        echo '    font-size: 15px;';
        echo '    font-weight: 600;';
        echo '    cursor: pointer;';
        echo '    transition: all 0.3s ease;';
        echo '    width: 100%;';
        echo '    display: inline-flex;';
        echo '    align-items: center;';
        echo '    justify-content: center;';
        echo '    gap: 8px;';
        $submit_button_css = self::convert_style_to_css($settings['submit_button_style'] ?? []);
        if (!empty($submit_button_css)) {
            echo $submit_button_css;
        }
        echo '}';
        echo '.' . $form_class . ' input[type="submit"]:hover, .' . $form_class . ' button[type="submit"]:hover {';
        echo '    opacity: 0.9;';
        echo '    transform: translateY(-1px);';
        echo '}';
        echo '.' . $form_class . ' input[type="submit"]:disabled, .' . $form_class . ' button[type="submit"]:disabled {';
        echo '    opacity: 0.8;';
        echo '    cursor: not-allowed;';
        echo '    transform: none;';
        echo '}';
        echo '.' . $form_class . ' .smack-ccp-spinner {';
        echo '    display: inline-block;';
        echo '    width: 16px;';
        echo '    height: 16px;';
        echo '    border: 2px solid currentColor;';
        echo '    border-top-color: transparent;';
        echo '    border-radius: 50%;';
        echo '    animation: smack-spin 0.8s linear infinite;';
        echo '}';
        echo '.' . $form_class . ' .smack-ccp-loading-gif {';
        echo '    display: inline-block;';
        echo '    width: 20px;';
        echo '    height: 20px;';
        echo '    vertical-align: middle;';
        echo '}';
        echo '@keyframes smack-spin {';
        echo '    to { transform: rotate(360deg); }';
        echo '}';
        
        echo '.' . $form_class . ' .smack-ccp-inline-success {';
        echo '    padding: 14px;';
        echo '    border-radius: 8px;';
        echo '    background-color: #d4edda;';
        echo '    color: #155724;';
        echo '    border: 1px solid #c3e6cb;';
        echo '    margin-top: 15px;';
        echo '    font-size: 14px;';
        echo '    text-align: center;';
        echo '}';
        echo '.' . $form_class . ' .smack-ccp-popup-overlay {';
        echo '    display: none; position: fixed; top:0; left:0; width:100%; height:100%;';
        echo '    background: rgba(0,0,0,0.5); z-index: 99999; align-items: center; justify-content: center;';
        echo '}';
        echo '.' . $form_class . '-wrapper .smack-ccp-popup-overlay.active { display: flex; }';
        echo '.' . $form_class . ' .smack-ccp-popup-box {';
        echo '    background: #fff; border-radius: 16px; padding: 40px 32px; max-width: 420px;';
        echo '    width: 90%; text-align: center; box-shadow: 0 20px 60px rgba(0,0,0,0.25); position: relative;';
        echo '    animation: smack-popup-in 0.35s cubic-bezier(0.175,0.885,0.32,1.275);';
        echo '}';
        echo '@keyframes smack-popup-in { from { opacity:0; transform: scale(0.7); } to { opacity:1; transform: scale(1); } }';
        echo '.' . $form_class . ' .smack-ccp-popup-icon { font-size: 52px; margin-bottom: 12px; }';
        echo '.' . $form_class . ' .smack-ccp-popup-title { font-size: 22px; font-weight: 700; color: #1a1a1a; margin-bottom: 8px; }';
        echo '.' . $form_class . ' .smack-ccp-popup-msg { font-size: 14px; color: #555; line-height: 1.6; margin-bottom: 20px; }';
        echo '.' . $form_class . ' .smack-ccp-popup-close {';
        echo '    background: ' . esc_attr($submit_button_color) . '; color: ' . esc_attr($submit_button_text_color) . ';';
        echo '    border: none; padding: 10px 28px; border-radius: ' . esc_attr($input_border_radius) . ';';
        echo '    font-size: 14px; font-weight: 600; cursor: pointer;';
        echo '}';
        echo '</style>';
        // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped

        // Container wrapper styles
        $container_styles = 'display:' . esc_attr($container_display) . ';';
        if (!empty($container_padding)) {
            $container_styles .= 'padding:' . esc_attr($container_padding) . ';';
        }
        if (!empty($container_bg)) {
            $container_styles .= 'background:' . esc_attr($container_bg) . ';';
        }
        if ($container_display === 'flex') {
            $container_styles .= 'flex-direction:' . esc_attr($container_flex_direction) . ';';
            $container_styles .= 'justify-content:' . esc_attr($container_flex_justify) . ';';
            $container_styles .= 'align-items:' . esc_attr($container_flex_align) . ';';
            $container_styles .= 'flex-wrap:' . esc_attr($container_flex_wrap) . ';';
        } elseif ($container_display === 'grid') {
            $container_styles .= 'grid-template-columns:' . esc_attr($container_grid_columns) . ';';
            $container_styles .= 'gap:' . esc_attr($container_grid_gap) . ';';
        }

        // Popup HTML (outside form)
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $container_styles is built from esc_attr() calls above.
        echo '<div class="' . esc_attr($form_class) . '-wrapper" style="' . $container_styles . '">';
        if ($after_submit === 'popup') {
            echo '<div class="smack-ccp-popup-overlay" id="popup-' . esc_attr($form_id) . '">';
            echo '<div class="smack-ccp-popup-box">';
            echo '<div class="smack-ccp-popup-icon">✅</div>';
            echo '<div class="smack-ccp-popup-title">' . esc_html($popup_title) . '</div>';
            echo '<div class="smack-ccp-popup-msg">' . esc_html($success_message) . '</div>';
            echo '<button class="smack-ccp-popup-close" onclick="document.getElementById(\'popup-' . esc_attr($form_id) . '\').classList.remove(\'active\')">Close</button>';
            echo '</div></div>';
        }
        echo '<form method="post"'
            . (!empty($form_action) ? ' action="' . esc_url($form_action) . '"' : '')
            . ' class="smack-ccp-form ' . esc_attr($form_class) . '" data-form-id="' . esc_attr($form_id) . '">';
        echo '<input type="hidden" name="form_id" value="' . esc_attr($form_id) . '" />';
        
        if (!empty($header_title) || !empty($header_desc)) {
            echo '<div class="form-header">';
            if (!empty($header_title)) {
                echo '<h2>' . esc_html($header_title) . '</h2>';
            }
            if (!empty($header_desc)) {
                echo '<p>' . esc_html($header_desc) . '</p>';
            }
            echo '</div>';
        }
    
        foreach ($fields as $row) {
            if (!is_array($row)) {
                continue;
            }
            if (isset($row['name'])) {
                $field_name = $row['name'];
                if (empty($field_name)) continue;
                $row['required'] = !empty($row['required']) || !empty($row['mandatory']);
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML is built with esc_* functions inside render_field_with_wrap.
                echo self::render_field_with_wrap($field_name, $row);
            } else {
                foreach ($row as $field_data) {
                    if (!is_array($field_data)) continue;
                    $field_name = $field_data['name'] ?? $field_data['mapped_to'] ?? '';
                    if (empty($field_name)) continue;
                    $field_data['required'] = !empty($field_data['required']) || !empty($field_data['mandatory']);
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML is built with esc_* functions inside render_field_with_wrap.
                    echo self::render_field_with_wrap($field_name, $field_data);
                }
            }
        }
    
        wp_nonce_field('smack_ccp_form_submit_' . $form_id, 'smack_ccp_nonce');
        echo '<p style="margin-top: 24px;">';
        echo '<button type="submit" class="smack-ccp-submit-btn">';
        echo '<span class="smack-ccp-btn-text">' . esc_html($submit_button_text) . '</span>';
        echo '</button>';
        echo '</p>';
        echo '<div class="smack-ccp-success-placeholder"></div>';
        echo '</form>';
        echo '</div>';
    
        ?>
    
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            $('.<?php echo esc_attr( $form_class ); ?>').on('submit', function(e) {
                e.preventDefault();
                var $form = $(this);
                var formData = $form.serialize();
                var $submitBtn = $form.find('.smack-ccp-submit-btn, input[type="submit"]');
                var originalBtnVal = $submitBtn.is('input') ? $submitBtn.val() : $submitBtn.html();
                
                var loadingText = <?php echo wp_json_encode($submit_button_loading_text); ?>;
                var indicator = <?php echo wp_json_encode($submit_button_loading_indicator); ?>;
                var gifUrl = <?php echo wp_json_encode($submit_button_loading_gif_url); ?>;
                
                if ($submitBtn.is('input')) {
                    $submitBtn.prop('disabled', true).val(loadingText);
                } else {
                    var loadingHtml = '';
                    if (indicator === 'spinner') {
                        loadingHtml += '<span class="smack-ccp-spinner"></span> ';
                    } else if (indicator === 'custom_gif' && gifUrl) {
                        loadingHtml += '<img class="smack-ccp-loading-gif" src="' + $('<div/>').text(gifUrl).html() + '" /> ';
                    }
                    loadingHtml += '<span>' + $('<div/>').text(loadingText).html() + '</span>';
                    $submitBtn.prop('disabled', true).html(loadingHtml);
                }
    
                $.ajax({
                    url: "<?php echo esc_url(admin_url('admin-ajax.php')); ?>",
                    type: "POST",
                    data: formData + '&action=smack_ccp_handle_default_form_submission',
                    success: function(response) {
                        if ($submitBtn.is('input')) {
                            $submitBtn.prop('disabled', false).val(originalBtnVal);
                        } else {
                            $submitBtn.prop('disabled', false).html(originalBtnVal);
                        }
                        if (response.success) {
                            <?php if ($after_submit === 'redirect' && !empty($redirect_url)) : ?>
                                window.location.href = "<?php echo esc_url($redirect_url); ?>";
                            <?php elseif ($after_submit === 'replace') : ?>
                                var $wrapper = $form.closest('.<?php echo esc_attr( $form_class ); ?>-wrapper');
                                $wrapper.html('<div class="smack-ccp-thankyou" style="text-align:<?php echo esc_js($thankyou_text_align); ?>;padding:<?php echo esc_js($thankyou_padding); ?>;background:<?php echo esc_js($thankyou_bg); ?>;color:<?php echo esc_js($thankyou_color); ?>;font-size:<?php echo esc_js($thankyou_font_size); ?>;border-radius:<?php echo esc_js($thankyou_border_radius); ?>;"><?php echo wp_kses_post($thankyou_content); ?></div>');
                            <?php elseif ($after_submit === 'popup') : ?>
                                document.getElementById('popup-<?php echo esc_js($form_id); ?>').classList.add('active');
                                $form[0].reset();
                            <?php elseif ($after_submit === 'alert') : ?>
                                alert("<?php echo esc_js($success_message); ?>");
                                $form[0].reset();
                            <?php else : ?>
                                $form.find('.smack-ccp-success-placeholder').html('<div class="smack-ccp-inline-success"><?php echo esc_js($success_message); ?></div>');
                                $form[0].reset();
                            <?php endif; ?>
                        } else {
                            alert(response.data.message || 'Form submission failed');
                        }
                    },
                    error: function(xhr) {
                        if ($submitBtn.is('input')) {
                            $submitBtn.prop('disabled', false).val(originalBtnVal);
                        } else {
                            $submitBtn.prop('disabled', false).html(originalBtnVal);
                        }
                        alert('Submission failed: ' + (xhr.responseJSON?.data?.message || 'Unknown error'));
                    }
                });
            });
        });
        </script>
    
        <?php
    
        return ob_get_clean();
    }

    private static function render_field_with_wrap($name, $data) {
        $label = esc_html($data['label'] ?? ucfirst($name));
        $type = esc_attr(strtolower($data['type'] ?? 'text'));
        $required = !empty($data['required']) ? 'required' : '';
        $placeholder = isset($data['placeholder']) ? esc_attr($data['placeholder']) : '';
        $placeholder_attr = $placeholder ? "placeholder='{$placeholder}'" : '';

        // Extract style config strings
        $wrapper_style = self::convert_style_to_css($data['wrapper_style'] ?? []);
        $label_style = self::convert_style_to_css($data['label_style'] ?? []);
        $input_style = self::convert_style_to_css($data['input_style'] ?? []);

        $html = '<div class="smack-field-wrap" style="' . $wrapper_style . '">';
        
        if ($type !== 'checkbox' || (!empty($data['options']))) {
            $html .= '<label class="smack-ccp-label" style="' . $label_style . '">' . $label . ($required ? ' <span style="color:red;">*</span>' : '') . '</label>';
        }
        
        // For radio/checkbox lists, style the container div as well
        $container_style_attr = ($type === 'radio' || $type === 'checkbox') ? ' style="' . $input_style . '"' : '';
        $html .= '<div class="smack-input-container"' . $container_style_attr . '>';

        switch ($type) {
            case 'textarea':
                $html .= "<textarea name='{$name}' {$required} {$placeholder_attr} style='{$input_style}'></textarea>";
                break;
            
            case 'select':
                $options_html = '';
                if (!empty($data['options'])) {
                    $opts = is_array($data['options']) ? $data['options'] : explode(',', $data['options']);
                    foreach ($opts as $key => $display) {
                        if (is_numeric($key) && is_string($display)) {
                            $key = $display = trim($display);
                        }
                        $key = esc_attr($key);
                        $display = esc_html($display);
                        $options_html .= "<option value='{$key}'>{$display}</option>";
                    }
                }
                $html .= "<select name='{$name}' {$required} style='{$input_style}'><option value=''>Select...</option>{$options_html}</select>";
                break;
            
            case 'radio':
                $radios = '';
                if (!empty($data['options'])) {
                    $opts = is_array($data['options']) ? $data['options'] : explode(',', $data['options']);
                    foreach ($opts as $key => $display) {
                        if (is_numeric($key) && is_string($display)) {
                            $key = $display = trim($display);
                        }
                        $key = esc_attr($key);
                        $display = esc_html($display);
                        $radios .= "<label style='display:inline-block; margin-right: 15px; font-weight:normal;'><input type='radio' name='{$name}' value='{$key}' {$required}> {$display}</label>";
                    }
                }
                $html .= $radios;
                break;

            case 'checkbox':
                if (!empty($data['options'])) {
                    $checkboxes = '';
                    $opts = is_array($data['options']) ? $data['options'] : explode(',', $data['options']);
                    foreach ($opts as $key => $display) {
                        if (is_numeric($key) && is_string($display)) {
                            $key = $display = trim($display);
                        }
                        $key = esc_attr($key);
                        $display = esc_html($display);
                        $checkboxes .= "<label style='display:inline-block; margin-right: 15px; font-weight:normal;'><input type='checkbox' name='{$name}[]' value='{$key}'> {$display}</label>";
                    }
                    $html .= $checkboxes;
                } else {
                    $html .= "<label style='font-weight:normal;'><input type='checkbox' name='{$name}' value='1' {$required}> {$label}</label>";
                }
                break;

            case 'date':
                $html .= "<input type='date' name='{$name}' {$required} {$placeholder_attr} style='{$input_style}'>";
                break;

            case 'file':
                $html .= "<input type='file' name='{$name}' {$required} style='{$input_style}'>";
                break;

            default:
                $html .= "<input type='{$type}' name='{$name}' {$required} {$placeholder_attr} style='{$input_style}'>";
                break;
        }

        $html .= '</div>';
        $html .= '</div>';
        return $html;
    }

    private static function convert_style_to_css($style) {
        if (!is_array($style)) {
            return '';
        }
        $css = '';
        $mappings = [
            'padding' => 'padding',
            'margin' => 'margin',
            'fontFamily' => 'font-family',
            'fontSize' => 'font-size',
            'fontWeight' => 'font-weight',
            'lineHeight' => 'line-height',
            'letterSpacing' => 'letter-spacing',
            'color' => 'color',
            'backgroundColor' => 'background-color',
            'textAlign' => 'text-align',
            'borderRadius' => 'border-radius',
            'width' => 'width',
            'height' => 'height',
            'display' => 'display',
            'flexDirection' => 'flex-direction',
            'justifyContent' => 'justify-content',
            'alignItems' => 'align-items',
            'alignContent' => 'align-content',
            'flexWrap' => 'flex-wrap',
            'gap' => 'gap'
        ];
        foreach ($mappings as $js_prop => $css_prop) {
            if (!empty($style[$js_prop])) {
                $css .= $css_prop . ':' . esc_attr($style[$js_prop]) . ';';
            }
        }
        // Handle border details
        $border_width = $style['borderWidth'] ?? '';
        $border_style = $style['borderStyle'] ?? '';
        $border_color = $style['borderColor'] ?? '';
        if (!empty($border_width) || !empty($border_style) || !empty($border_color)) {
            $bw = !empty($border_width) ? $border_width : '1px';
            $bs = !empty($border_style) ? $border_style : 'solid';
            $bc = !empty($border_color) ? $border_color : '#ddd';
            $css .= 'border:' . esc_attr($bw) . ' ' . esc_attr($bs) . ' ' . esc_attr($bc) . ';';
        }
        return $css;
    }

    private static function hex2rgba($color, $opacity = false) {
        $default = 'rgb(0,0,0)';
        if(empty($color)) return $default; 
        if ($color[0] == '#' ) {
            $color = substr( $color, 1 );
        }
        if (strlen($color) == 6) {
            $hex = array( $color[0] . $color[1], $color[2] . $color[3], $color[4] . $color[5] );
        } elseif ( strlen( $color ) == 3 ) {
            $hex = array( $color[0] . $color[0], $color[1] . $color[1], $color[2] . $color[2] );
        } else {
            return $default;
        }
        $rgb =  array_map('hexdec', $hex);
        if($opacity !== false){
            if(abs($opacity) > 1) $opacity = 1.0;
            $output = 'rgba('.implode(",",$rgb).','.$opacity.')';
        } else {
            $output = 'rgb('.implode(",",$rgb).')';
        }
        return $output;
    }

    /**
     * Renders a single form field.
     */ 
    private static function render_field($name, $data) {

        $label = esc_html($data['label'] ?? ucfirst($name));
        $type = esc_attr(strtolower($data['type'] ?? 'text'));
        $required = !empty($data['required']) ? 'required' : '';
        $placeholder = isset($data['placeholder']) ? esc_attr($data['placeholder']) : '';
        $placeholder_attr = $placeholder ? "placeholder='{$placeholder}'" : '';

        switch ($type) {

            case 'textarea':
                return "<p><label>{$label}</label><br><textarea name='{$name}' {$required} {$placeholder_attr}></textarea></p>";
            
            case 'select':
                $options_html = '';
                if (!empty($data['options']) && is_array($data['options'])) {
                    foreach ($data['options'] as $value => $display) {
                        $value = esc_attr($value);
                        $display = esc_html($display);
                        $options_html .= "<option value='{$value}'>{$display}</option>";
                    }
                }
                return "<p><label>{$label}</label><br><select name='{$name}' {$required}>{$options_html}</select></p>";
            
            case 'radio':
                $radios = '';
                if (!empty($data['options']) && is_array($data['options'])) {
                    foreach ($data['options'] as $value => $display) {
                        $value = esc_attr($value);
                        $display = esc_html($display);
                        $radios .= "<label><input type='radio' name='{$name}' value='{$value}' {$required}> {$display}</label><br>";
                    }
                }
                return "<p><label>{$label}</label><br>{$radios}</p>";

            case 'checkbox':
                if (!empty($data['options']) && is_array($data['options'])) {
                    $checkboxes = '';
                    foreach ($data['options'] as $value => $display) {
                        $value = esc_attr($value);
                        $display = esc_html($display);
                        $checkboxes .= "<label><input type='checkbox' name='{$name}[]' value='{$value}'> {$display}</label><br>";
                    }
                    return "<p><label>{$label}</label><br>{$checkboxes}</p>";
                } else {
                    // Single checkbox
                    return "<p><label><input type='checkbox' name='{$name}' value='1' {$required}> {$label}</label></p>";
                }

            case 'date':
                return "<p><label>{$label}</label><br><input type='date' name='{$name}' {$required} {$placeholder_attr}></p>";

            case 'file':
                return "<p><label>{$label}</label><br><input type='file' name='{$name}' {$required}></p>";

            default: // text, email, number, password, etc.
                return "<p><label>{$label}</label><br><input type='{$type}' name='{$name}' {$required} {$placeholder_attr}></p>";

        }
    }

    /**
     * Returns the default structure for a built-in form (Lead or Contact).
     * Used when the wp_option is not yet set (first run / fresh install).
     *
     * @param string $type 'default_lead' | 'default_contact'
     * @return array
     */
    public static function get_default_builtin_form_structure( $type ) {
        $is_lead   = ( $type === 'default_lead' );
        $form_name = $is_lead ? 'Lead Form' : 'Contact Form';

        $common_fields = [
            [
                'name' => 'First_Name', 'label' => 'First Name', 'type' => 'text',
                'placeholder' => 'Enter First Name', 'required' => false, 'mandatory' => false,
                'options' => '', 'default_value' => '', 'width' => '100%',
                'wrapper_style' => new \stdClass(), 'label_style' => new \stdClass(), 'input_style' => new \stdClass(),
            ],
            [
                'name' => 'Last_Name', 'label' => 'Last Name', 'type' => 'text',
                'placeholder' => 'Enter Last Name', 'required' => false, 'mandatory' => false,
                'options' => '', 'default_value' => '', 'width' => '100%',
                'wrapper_style' => new \stdClass(), 'label_style' => new \stdClass(), 'input_style' => new \stdClass(),
            ],
            [
                'name' => 'Email', 'label' => 'Email', 'type' => 'email',
                'placeholder' => 'Enter Email Address', 'required' => true, 'mandatory' => false,
                'options' => '', 'default_value' => '', 'width' => '100%',
                'wrapper_style' => new \stdClass(), 'label_style' => new \stdClass(), 'input_style' => new \stdClass(),
            ],
            [
                'name' => 'Phone', 'label' => 'Phone', 'type' => 'tel',
                'placeholder' => 'Enter Phone Number', 'required' => false, 'mandatory' => false,
                'options' => '', 'default_value' => '', 'width' => '100%',
                'wrapper_style' => new \stdClass(), 'label_style' => new \stdClass(), 'input_style' => new \stdClass(),
            ],
        ];

        $extra_field = $is_lead
            ? [
                'name' => 'Company', 'label' => 'Company', 'type' => 'text',
                'placeholder' => 'Enter Company Name', 'required' => false, 'mandatory' => false,
                'options' => '', 'default_value' => '', 'width' => '100%',
                'wrapper_style' => new \stdClass(), 'label_style' => new \stdClass(), 'input_style' => new \stdClass(),
            ]
            : [
                'name' => 'Subject', 'label' => 'Subject', 'type' => 'text',
                'placeholder' => 'Enter Subject', 'required' => false, 'mandatory' => false,
                'options' => '', 'default_value' => '', 'width' => '100%',
                'wrapper_style' => new \stdClass(), 'label_style' => new \stdClass(), 'input_style' => new \stdClass(),
            ];

        $desc_field = [
            'name' => 'Description', 'label' => 'Description', 'type' => 'textarea',
            'placeholder' => 'Enter Description', 'required' => false, 'mandatory' => false,
            'options' => '', 'default_value' => '', 'width' => '100%',
            'wrapper_style' => new \stdClass(), 'label_style' => new \stdClass(), 'input_style' => new \stdClass(),
        ];

        $fields = array_merge( $common_fields, [ $extra_field, $desc_field ] );

        return [
            'id'           => $type,
            'form_name'    => $form_name,
            'form_type'    => $type,
            'fields'       => $fields,
            'form_settings' => [
                'header_title'         => $form_name,
                'header_desc'          => 'Fill out the form below.',
                'theme_color'          => '#6c5ce7',
                'submit_button_text'   => 'Submit',
                'form_action'          => '',
                'after_submit'         => 'replace',
                'success_message'      => 'Thank you for your submission!',
                'redirect_url'         => '',
                'popup_title'          => 'Success!',
                'thankyou_content'     => '<h2 style="margin:0 0 12px">Thank you! &#x1F389;</h2><p style="margin:0;color:#555">Your submission has been received.</p>',
                'thankyou_text_align'  => 'center',
                'thankyou_padding'     => '48px 32px',
                'thankyou_color'       => '#1a1a1a',
                'thankyou_bg'          => '#f4f3ff',
                'thankyou_font_size'   => '16px',
                'thankyou_border_radius' => '12px',
                'form_container_style' => new \stdClass(),
                'submit_button_style'  => new \stdClass(),
            ],
        ];
    }

    /**
     * AJAX: Return the two built-in forms (Lead & Contact) from wp_options.
     * Falls back to default structure if options are not yet set.
     */
    public function smack_ccp_get_builtin_forms() {
        check_ajax_referer( 'smack-ccp-nonce', 'securekey' );

        $forms = [];
        foreach ( [ 'default_lead', 'default_contact' ] as $type ) {
            $option_name = 'smack_ccp_builtin_form_' . $type;
            $raw         = get_option( $option_name );
            if ( ! empty( $raw ) ) {
                $form = json_decode( $raw, true );
                // Ensure id/form_type are present even if stored data is older
                $form['id']        = $form['id'] ?? $type;
                $form['form_type'] = $form['form_type'] ?? $type;
            } else {
                $form = self::get_default_builtin_form_structure( $type );
            }
            $forms[] = $form;
        }

        wp_send_json_success( [ 'forms' => $forms ] );
    }

    /**
     * AJAX: Save a built-in form's structure (fields + settings) to wp_options.
     * Accepts form_id as a string: 'default_lead' or 'default_contact'.
     */
    public function smack_ccp_save_builtin_form() {
        check_ajax_referer( 'smack-ccp-nonce', 'securekey' );

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized below.
        $form_id = isset( $_POST['form_id'] ) ? sanitize_text_field( wp_unslash( $_POST['form_id'] ) ) : '';
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON decoded and validated below.
        $fields_raw = isset( $_POST['fields'] ) ? wp_unslash( $_POST['fields'] ) : '';
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON settings string.
        $form_settings_raw = isset( $_POST['form_settings'] ) ? wp_unslash( $_POST['form_settings'] ) : '';

        if ( ! in_array( $form_id, [ 'default_lead', 'default_contact' ], true ) || empty( $fields_raw ) ) {
            wp_send_json_error( [ 'message' => 'Invalid data provided.' ] );
            return;
        }

        $fields = json_decode( $fields_raw, true );
        if ( json_last_error() !== JSON_ERROR_NONE ) {
            wp_send_json_error( [ 'message' => 'Invalid JSON in fields.' ] );
            return;
        }

        $form_settings = ! empty( $form_settings_raw ) ? json_decode( $form_settings_raw, true ) : [];
        $form_name     = ( $form_id === 'default_lead' ) ? 'Lead Form' : 'Contact Form';

        $data = [
            'id'           => $form_id,
            'form_name'    => $form_name,
            'form_type'    => $form_id,
            'fields'       => $fields,
            'form_settings' => $form_settings,
        ];

        $option_name = 'smack_ccp_builtin_form_' . $form_id;
        update_option( $option_name, wp_json_encode( $data ) );

        wp_send_json_success( [ 'message' => 'Form configuration saved successfully.' ] );
    }

    public static function smack_ccp_trash_form() {
    
        check_ajax_referer('smack-ccp-nonce', 'securekey');

        // Validate and sanitize input
        $form_id = isset($_POST['form_id']) ? intval($_POST['form_id']) : 0;
        if (!$form_id) {
            wp_send_json_error(['message' => 'Invalid form ID']);
        }

        global $wpdb;
        $table = $wpdb->prefix . 'smack_ccp_form_handlers';

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
        $updated = $wpdb->update(
            $table,
            ['is_delete' => 1],
            ['id' => $form_id],
            ['%d'],
            ['%d']
        );

        if ($updated === false) {
            wp_send_json_error(['message' => 'Failed to move form to trash']);
        }

        wp_send_json_success(['message' => 'Form has been successfully trashed']);
    }

}
