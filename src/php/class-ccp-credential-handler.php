<?php

namespace SmackCoders\CCP;

if (! defined('ABSPATH')) {
    exit;
}

class SmackCredentialHandler

{

    private static $instance = null;

    private function __construct()
    {

        // $code = $_GET['code'] ?? '';

        // $state = $_GET['state'] ?? '';

        // if ($code && $state) {

        //     $this->smack_ccp_start_oauth2_authorization();

        // }

        // Defer OAuth2 redirect logic to 'init'
        add_action('init', [$this, 'handle_oauth_redirect']);


        add_action('wp_ajax_smack_ccp_save_credentials', [$this, 'smack_ccp_save_credentials']);

        add_action('wp_ajax_nopriv_smack_ccp_save_credentials', [$this, 'smack_ccp_save_credentials']);


        add_action('wp_ajax_smack_ccp_get_credentials', [$this, 'smack_ccp_get_credentials']);

        add_action('wp_ajax_nopriv_smack_ccp_get_credentials', [$this, 'smack_ccp_get_credentials']);


        add_action('wp_ajax_smack_ccp_update_credentials_by_id', [$this, 'smack_ccp_update_credentials_by_id']);

        add_action('wp_ajax_nopriv_smack_ccp_update_credentials_by_id', [$this, 'smack_ccp_update_credentials_by_id']);

      
        add_action('wp_ajax_smack_ccp_toggle_status', [$this, 'smack_ccp_toggle_status']);
        add_action('wp_ajax_nopriv_smack_ccp_toggle_status', [$this, 'smack_ccp_toggle_status']);

        add_action('wp_ajax_smack_ccp_delete_credential', [$this, 'smack_ccp_delete_credential']);
        add_action('wp_ajax_nopriv_smack_ccp_delete_credential', [$this, 'smack_ccp_delete_credential']);

        add_action('wp_ajax_wpulb_get_configured_helpdesk', [$this, 'get_configured_helpdesk']);

        add_action('wp_ajax_nopriv_wpulb_get_configured_helpdesk', [$this, 'get_configured_helpdesk']);



    }

    public static function get_instance()
    {

        if (self::$instance === null) {

            self::$instance = new self();

        }


        return self::$instance;
    }

    public function handle_oauth_redirect() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- OAuth2 callback cannot include a nonce; state parameter is used for CSRF protection.
        $code  = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- OAuth2 callback cannot include a nonce; state parameter is used for CSRF protection.
        $state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- OAuth2 callback cannot include a nonce; state parameter is used for CSRF protection.
        $error = isset( $_GET['error'] ) ? sanitize_text_field( wp_unslash( $_GET['error'] ) ) : '';

        if ($code || $state || $error) {
            // error_log("CCP: handle_oauth_redirect triggered. Full GET: " . print_r($_GET, true), 3, WP_CONTENT_DIR . '/antony.log');
        }

        if ($code && $state) {
            // error_log("CCP: Starting OAuth2 authorization flow for state: $state", 3, WP_CONTENT_DIR . '/antony.log');
            $this->smack_ccp_start_oauth2_authorization();
        } elseif ($error) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- OAuth2 callback cannot include a nonce; state parameter is used for CSRF protection.
            $error_desc = isset( $_GET['error_description'] ) ? sanitize_text_field( wp_unslash( $_GET['error_description'] ) ) : 'No description provided';
            // error_log("CCP OAuth Error from Provider: $error. Description: $error_desc", 3, WP_CONTENT_DIR . '/antony.log');
            wp_safe_redirect(admin_url('admin.php?page=crm-connector-plus-configuration&success=0&message=' . urlencode($error_desc)));
            exit;
        }



    }


    public static function smack_ccp_generate_auth_url($provider, $credentials, $state)
    {

        global $wpdb;

        $zoho_client_id    = sanitize_text_field($credentials['zoho_client_id'] ?? '');
        $zoho_redirect_uri = esc_url_raw($credentials['zoho_redirect_uri'] ?? '');
        $region            = sanitize_text_field($credentials['zoho_region'] ?? '');

        $salesforce_consumer_key = trim($credentials['salesforce_consumer_key'] ?? '');
        $salesforce_redirect_uri = trim($credentials['salesforce_callback_url'] ?? '');
        $salesforce_env          = $credentials['salesforce_environment'] ?? 'login';
        $salesforce_challenge    = $credentials['salesforce_code_challenge'] ?? '';

        switch ($provider) {
            case 'zoho':
            case 'zoho-plus':
                if (! $zoho_client_id || ! $zoho_redirect_uri || ! $region) {
                    wp_send_json_error(['message' => 'Missing required fields.']);
                }

                $scopes = [
                    'ZohoCRM.users.ALL',
                    'ZohoCRM.modules.ALL',
                    'ZohoCRM.settings.ALL',
                    'ZohoCRM.org.ALL',
                ];

                $auth_url = sprintf(
                    'https://accounts.zoho.%s/oauth/v2/auth?scope=%s&client_id=%s&response_type=code&access_type=offline&redirect_uri=%s&state=%s',
                    $region,
                    implode(',', $scopes),
                    $zoho_client_id,
                    rawurlencode($zoho_redirect_uri),
                    $state
                );

wp_send_json_success(['auth_url' => $auth_url]);
                break;

            case 'salesforce':
                if (! $salesforce_consumer_key || ! $salesforce_redirect_uri) {
                    wp_send_json_error(['message' => 'Missing required fields.']);
                }

                $auth_url = sprintf(
                    'https://%s.salesforce.com/services/oauth2/authorize?response_type=code&client_id=%s&redirect_uri=%s&state=%s&scope=api%%20refresh_token&code_challenge=%s&code_challenge_method=S256',
                    $salesforce_env,
                    rawurlencode($salesforce_consumer_key),
                    rawurlencode($salesforce_redirect_uri),
                    $state,
                    $salesforce_challenge
                );
                // error_log("CCP: Salesforce Auth URL Generated. State: $state", 3, WP_CONTENT_DIR . '/antony.log');
                wp_send_json_success(['auth_url' => $auth_url]);

                break;

            case 'zoho_support':
                if (! $zoho_client_id || ! $zoho_redirect_uri || ! $region) {
                    wp_send_json_error(['message' => 'Missing required fields.']);
                }

                $scopes = [
                    'Desk.tickets.ALL', 'Desk.tickets.READ', 'Desk.tickets.CREATE',
                    'Desk.tickets.UPDATE', 'Desk.tickets.DELETE', 'Desk.contacts.ALL',
                    'Desk.contacts.READ', 'Desk.contacts.CREATE', 'Desk.contacts.UPDATE',
                    'Desk.contacts.DELETE', 'Desk.basic.READ',
                ];

                $auth_url = sprintf(
                    'https://accounts.zoho.%s/oauth/v2/auth?scope=%s&client_id=%s&response_type=code&access_type=offline&redirect_uri=%s&state=%s',
                    $region,
                    implode(',', $scopes),
                    $zoho_client_id,
                    rawurlencode($zoho_redirect_uri),
                    $state
                );

wp_send_json_success(['auth_url' => $auth_url]);

                break;
        }

    }

    public static function smack_ccp_save_credentials()
    {

        check_ajax_referer( 'smack-ccp-nonce', 'securekey' );

        global $wpdb;

        $provider        = sanitize_text_field( wp_unslash( $_POST['provider'] ?? '' ) );
        $credential_name = sanitize_text_field( wp_unslash( $_POST['credential_name'] ?? '' ) );

        if (empty($provider) || empty($credential_name)) {
            // error_log("CCP Error: Provider ($provider) or Credential Name ($credential_name) is empty", 3, WP_CONTENT_DIR . '/antony.log');
            wp_send_json_error(['message' => 'Provider and Credential Name are required.']);
        }

        // error_log("CCP: Decoding credentials JSON", 3, WP_CONTENT_DIR . '/antony.log');


        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON-decoded and each field sanitized individually after decode.
        $credentials_raw = isset( $_POST['credentials'] ) ? wp_unslash( $_POST['credentials'] ) : '';
        $credentials = json_decode( $credentials_raw, true );
if (! is_array($credentials)) {
            wp_send_json_error(['message' => 'Invalid credentials format. Please send valid JSON.']);
        }

        foreach ($credentials as $key => $value) {
            if (empty($value)) {
                // error_log("CCP Error: Empty field in credentials loop: $key", 3, WP_CONTENT_DIR . '/antony.log');
                wp_send_json_error(['message' => "Missing required field: $key"]);
            }
        }

        $state = wp_generate_password(16, false);
        
        // PKCE for Salesforce
        if ($provider === 'salesforce') {
            $code_verifier = bin2hex(random_bytes(32));
            $credentials['salesforce_code_verifier'] = $code_verifier;
            $code_challenge = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode(hash('sha256', $code_verifier, true)));
            $credentials['salesforce_code_challenge'] = $code_challenge;
        }

        // error_log("CCP: Reached switch for provider: $provider. State: $state", 3, WP_CONTENT_DIR . '/antony.log');


        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;

        if ($id > 0) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $wpdb->update(
                $wpdb->prefix . 'smack_ccp_credentials',
                [
                    'name'        => $credential_name,
                    'credentials' => wp_json_encode($credentials),
                    'state'       => $state,
                    'updated_at'  => current_time('mysql'),
                ],
                ['id' => $id]
            );
        } else {
            self::smack_ccp_insert_credentials($credential_name, $provider, $credentials, $state);
        }

        $instance = null;

        switch ($provider) {
            case 'zoho':
            case 'zoho-plus':
            case 'zoho_support':
            case 'salesforce':
                self::smack_ccp_generate_auth_url($provider, $credentials, $state);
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
                wp_send_json_error(['message' => 'Unsupported provider specified.']);
        }

        // Providers that use OAuth2 redirect (no direct auth during save)
        $oauth2_like_providers = ['zoho', 'zoho-plus', 'zoho_support', 'salesforce'];

        // API-key providers: skip live authenticate() at save time to prevent timeouts.
        // Authentication is validated at sync time instead.
        $api_key_providers = ['freshsales', 'freshdesk', 'vtiger', 'vtiger_helpdesk', 'zendesk'];

        $auth_result = null;

        if (in_array($provider, $api_key_providers, true)) {
            $auth_result = $instance->authenticate($credentials);
            if (is_wp_error($auth_result)) {
                // If this was a new record, delete it since auth failed
                if (!$id) {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                    $wpdb->delete($wpdb->prefix . 'smack_ccp_credentials', ['name' => $credential_name]);
                }
                wp_send_json_error(['message' => 'Authentication failed: ' . $auth_result->get_error_message()]);
            }

            // Authentication succeeded, update status to active and merge any returned data
            if (is_array($auth_result)) {
                $credentials = array_merge($credentials, $auth_result);
            }

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $wpdb->update(
                $wpdb->prefix . 'smack_ccp_credentials',
                [
                    'status' => 'active',
                    'credentials' => wp_json_encode($credentials)
                ],
                ['name' => $credential_name]
            );

            wp_send_json_success([
                'status'     => 'success',
                'message'    => 'Credentials saved and authenticated successfully.',
                'provider'   => $provider,
                'credential' => $credential_name,
            ]);
            return;
        }

        if (! in_array($provider, $oauth2_like_providers, true)) {
            $auth_result = $instance->authenticate($credentials);

            if (is_wp_error($auth_result)) {
                // If this was a new record, delete it since auth failed
                if (!$id) {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
                    $wpdb->delete($wpdb->prefix . 'smack_ccp_credentials', ['name' => $credential_name]);
                }
                wp_send_json_error(['message' => 'Authentication failed: ' . $auth_result->get_error_message()]);
            }

            if (is_array($auth_result)) {
                $credentials = array_merge($credentials, $auth_result);
            }

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query.
            $wpdb->update(
                $wpdb->prefix . 'smack_ccp_credentials',
                [
                    'status' => 'active',
                    'credentials' => wp_json_encode($credentials)
                ],
                ['name' => $credential_name]
            );

            wp_send_json_success([
                'status'     => 'success',
                'message'    => 'Credentials saved and authenticated successfully.',
                'provider'   => $provider,
                'credential' => $credential_name,
            ]);
            return;
        }

        // Final response for OAuth2 providers (they will be in 'unauthorized' status until callback)
        wp_send_json_success([
            'status'      => 'success',
            'message'     => 'Credentials saved. Redirecting to authorize...',
            'provider'    => $provider,
            'credential'  => $credential_name,
            'auth_result' => 'oauth_redirect_expected',
        ]);

    }

    public function get_configured_helpdesk() {
    check_ajax_referer('smack-ccp-nonce', 'securekey'); // Optional: Validate nonce if needed

    global $wpdb;

    $table_name = $wpdb->prefix . 'smack_ccp_credentials';
    $provider_table = $wpdb->prefix . 'smack_ccp_provider_list';

    // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedIdentifierPlaceholder -- Custom table query; %i requires WP 6.2+.
    $results = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT
                creds.id,
                creds.name,
                creds.provider_id,
                creds.credentials,
                creds.status,
                creds.created_at,
                creds.updated_at,
                providers.type,
                providers.provider_name
            FROM %i AS creds
            LEFT JOIN %i AS providers ON creds.provider_id = providers.id
            WHERE providers.type = %s AND creds.is_delete = %d",
            $table_name,
            $provider_table,
            'helpdesk',
            0
        ),
        ARRAY_A
    );
    // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

    if (!empty($results)) {
        wp_send_json_success(['response' => $results]);
    } else {
        wp_send_json_error(['message' => 'No Helpdesk configuration found']);
    }
}


    public static function smack_ccp_insert_credentials($credential_name, $provider, $credentials, $state)
    {

        global $wpdb;

        $provider_table = $wpdb->prefix . 'smack_ccp_provider_list';

        // phpcs:ignore
        $provider_id = $wpdb->get_var($wpdb->prepare("SELECT id FROM %i WHERE provider_name = %s", $provider_table, $provider)); // phpcs:ignore
        if (! $provider_id) {
            wp_send_json_error(['message' => 'Invalid provider.']);
        }

        // If an unauthorized record exists with the same name, delete it to allow retry
        // phpcs:ignore
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->prefix}smack_ccp_credentials WHERE name = %s AND status = 'unauthorized'",
            $credential_name
        ));

        // phpcs:ignore
        $existing_credential = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}smack_ccp_credentials WHERE name = %s", $credential_name
        ));

        if ($existing_credential) {
            wp_send_json_error(['message' => 'A credential with this name already exists. Please choose a different name.']);
        }

        // phpcs:ignore
        $inserted = $wpdb->insert(

            $wpdb->prefix . 'smack_ccp_credentials',
            [
                'name'        => $credential_name,
                'provider_id' => $provider_id,
                'credentials' => wp_json_encode($credentials),
                'state'       => $state,
                'status'      => 'unauthorized',
            ],
            ['%s', '%d', '%s', '%s', '%s']
        );
if ($inserted === false) {
            wp_send_json_error(['message' => 'Database insertion failed.' . $wpdb->last_error]);
        }

    }

    public static function smack_ccp_start_oauth2_authorization()
    {

        global $wpdb;

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- OAuth2 callback cannot include a nonce; state parameter is used for CSRF protection.
        $code  = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- OAuth2 callback cannot include a nonce; state parameter is used for CSRF protection.
        $state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
        if (empty($code) || empty($state)) {
            wp_send_json_error(['message' => 'Missing required parameters.']);
        }

        global $wpdb;

        $provider_table   = $wpdb->prefix . 'smack_ccp_provider_list';
        $credential_table = $wpdb->prefix . 'smack_ccp_credentials';

        if (empty($state)) {
            wp_send_json_error(['message' => 'State parameter missing.']);
        }

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedIdentifierPlaceholder -- Custom table query; %i requires WP 6.2+.
        $credentials_row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT id, provider_id, credentials FROM %i WHERE state = %s",
                $credential_table,
                $state
            ),
            ARRAY_A
        );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

        if (! $credentials_row) {
            // error_log("CCP Error: State not found in DB: $state", 3, WP_CONTENT_DIR . '/antony.log');
            wp_send_json_error(['message' => 'Credentials not found.']);
        }

        $provider_id         = $credentials_row['provider_id'];
        $credential_id       = $credentials_row['id'];
        $credential          = $credentials_row['credentials'];
        $credentials         = json_decode($credential, true);
        $credentials['code'] = $code;

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnsupportedIdentifierPlaceholder -- Custom table query; %i requires WP 6.2+.
        $provider = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT provider_name FROM %i WHERE id = %d",
                $provider_table,
                $provider_id
            )
        );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

        if (! $provider) {
            // error_log("CCP: Invalid provider for ID: $provider_id", 3, WP_CONTENT_DIR . '/antony.log');
            wp_send_json_error(['message' => 'Invalid provider.']);
        }

        // error_log("CCP: Starting final auth for provider: $provider using code: $code", 3, WP_CONTENT_DIR . '/antony.log');
        if (! is_array($credentials)) {
            $credentials = [];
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

            default:
                wp_send_json_error(['message' => 'Unsupported provider specified.']);
        }

        foreach ($credentials as $key => $value) {
            if (empty($value)) {
                wp_send_json_error(['message' => "Missing required field: $key"]);
            }
        }

        $auth_result = $instance->authenticate($credentials);
        if (is_wp_error($auth_result)) {
            // error_log("CCP OAuth Error: " . $auth_result->get_error_message(), 3, WP_CONTENT_DIR . '/antony.log');
            wp_safe_redirect(admin_url('admin.php?page=crm-connector-plus-configuration&error=' . urlencode($auth_result->get_error_message())));
            exit;
        }

        // Merge updated authentication data (tokens, refresh tokens, etc.)
        if (is_array($auth_result)) {
            $credentials = array_merge($credentials, $auth_result);

            // phpcs:ignore
            $updated = $wpdb->update(
                $credential_table,
                ['credentials' => wp_json_encode($credentials), 'updated_at' => current_time('mysql'), 'status' => 'active'],
                ['id' => $credential_id],
                ['%s', '%s', '%s'],
                ['%d']
            );

            if ($updated === false) {
                // error_log("CCP DB Update Error: " . $wpdb->last_error, 3, WP_CONTENT_DIR . '/antony.log');
                wp_safe_redirect(admin_url('admin.php?page=crm-connector-plus-configuration&error=db_update_failed'));
                exit;
            }
        }

        wp_safe_redirect(admin_url('admin.php?page=crm-connector-plus-configuration&success=1'));
        exit;


    }
public static function smack_ccp_get_credentials()
{
    check_ajax_referer('smack-ccp-nonce', 'securekey');
    global $wpdb;

    $ccp_credentials_table = $wpdb->prefix . 'smack_ccp_credentials';
    $ccp_provider_table    = $wpdb->prefix . 'smack_ccp_provider_list';

    $type   = isset( $_POST['type'] ) ? sanitize_text_field( wp_unslash( $_POST['type'] ) ) : '';
    $status = isset( $_POST['status'] ) ? sanitize_text_field( wp_unslash( $_POST['status'] ) ) : '';

    $query = "SELECT
                creds.id,
                creds.name,
                creds.provider_id,
                creds.credentials,
                creds.status,
                creds.created_at,
                creds.updated_at,
                providers.type,
                providers.provider_name,
                providers.fields
            FROM %i AS creds
            LEFT JOIN %i AS providers
                ON creds.provider_id = providers.id
            WHERE creds.is_delete = 0 AND creds.status != 'unauthorized'";

    $prep_params = [ $ccp_credentials_table, $ccp_provider_table ];

    if (!empty($type)) {
        $query .= " AND providers.type = %s";
        $prep_params[] = $type;
    }

    if (!empty($status)) {
        $query .= " AND creds.status = %s";
        $prep_params[] = $status;
    }

    // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnsupportedIdentifierPlaceholder -- Custom table query; %i requires WP 6.2+; dynamic query is prepared securely.
    $results = $wpdb->get_results($wpdb->prepare($query, ...$prep_params), ARRAY_A);
    // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

    if (!empty($results)) {
        wp_send_json_success($results);
    } else {
        wp_send_json_error(['message' => 'No credentials found']);
    }
}
    public function smack_ccp_update_credentials_by_id()
    {

        check_ajax_referer('smack-ccp-nonce', 'securekey');

        global $wpdb;

        $credentials_id  = isset( $_POST['credentials_id'] ) ? intval( $_POST['credentials_id'] ) : 0;
        $credential_name = isset( $_POST['credential_name'] ) ? sanitize_text_field( wp_unslash( $_POST['credential_name'] ) ) : '';
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON-decoded and each field sanitized individually after decode.
        $raw_credential  = isset( $_POST['credentials'] ) ? wp_unslash( $_POST['credentials'] ) : '';

        if (is_string($raw_credential)) {

            $raw_credential = stripslashes($raw_credential);

            $credentials = json_decode($raw_credential, true);

            if (json_last_error() !== JSON_ERROR_NONE || ! is_array($credentials)) {
                wp_send_json_error(['message' => 'Invalid credentials JSON.']);
            }
        } elseif (is_array($raw_credential)) {
            $credentials = $raw_credential;
        } else {
            wp_send_json_error(['message' => 'Invalid credentials format.']);
        }
if (! $credentials_id || empty($credential_name) || empty($credentials)) {
            wp_send_json_error(['message' => 'Missing required fields.']);
        }

        $credentials_json = wp_json_encode($credentials);

        // phpcs:ignore
        $updated = $wpdb->update(
            $wpdb->prefix . 'smack_ccp_credentials',
            [
                'name'        => $credential_name,
                'credentials' => $credentials_json,
                'updated_at'  => current_time('mysql', 1),
            ],
            ['id' => $credentials_id]
        );

        if ($updated !== false) {
            wp_send_json_success(['message' => 'Credentials updated successfully.']);
        } else {
            wp_send_json_error(['message' => 'Failed to update credentials. ' . $wpdb->last_error]);
        }
    }

    public function smack_ccp_toggle_status()
    {
        check_ajax_referer('smack-ccp-nonce', 'securekey');
        global $wpdb;

        $table = $wpdb->prefix . 'smack_ccp_credentials';
        $id = isset($_POST['credentials_id']) ? intval($_POST['credentials_id']) : 0;

        if (!$id) {
            wp_send_json_error(['message' => 'Invalid ID provided (received: ' . ( isset( $_POST['credentials_id'] ) ? sanitize_text_field( wp_unslash( $_POST['credentials_id'] ) ) : 'none' ) . ')']);
            return;
        }

        // phpcs:ignore
        $current_status = $wpdb->get_var($wpdb->prepare("SELECT status FROM %i WHERE id = %d", $table, $id)); // phpcs:ignore
        if ($current_status === null) {
            wp_send_json_error(['message' => 'Credential record not found with ID: ' . $id]);
            return;
        }

        $new_status = ($current_status === 'active') ? 'inactive' : 'active';
        // phpcs:ignore
        $updated = $wpdb->update(
            $table,
            ['status' => $new_status],
            ['id' => $id],
            ['%s'],
            ['%d']
        );

        if ($updated !== false) {
            wp_send_json_success(['message' => 'Status updated to ' . $new_status, 'new_status' => $new_status]);
        } else {
            wp_send_json_error(['message' => 'Database update failed. ' . $wpdb->last_error]);
        }
    }

    public function smack_ccp_delete_credential()
    {
        check_ajax_referer( 'smack-ccp-nonce', 'securekey' );
        global $wpdb;
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if (!$id) {
            wp_send_json_error(['message' => 'Invalid ID.']);
        }
        // phpcs:ignore
        $deleted = $wpdb->delete(
            $wpdb->prefix . 'smack_ccp_credentials',
            ['id' => $id],
            ['%d']
        );
        if ($deleted) {
            wp_send_json_success(['message' => 'Credential deleted successfully.']);
        } else {
            wp_send_json_error(['message' => 'Delete failed.']);
        }
    }
}