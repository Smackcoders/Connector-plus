<?php

namespace SmackCoders\CCP;

if (!defined('ABSPATH')) {
    exit;
}

use WP_Error;
class JoforceAuth implements SmackAuthInterface {
    private static $instance = null;

    private function __construct() {


    }

    public static function get_instance() {

        if (self::$instance === null) {

            self::$instance = new self();

        }

        return self::$instance;

    }

    public function get_modules($credential_id) {
        return [];
    }
    
    public function authenticate(array $credentials) {

        return true;
    }
    
    /////////////////////////////////////////////////////////////////////////////

    public function get_default_fields($credential_id,$module) {

    }

    public function sync_data($credential_id, $module, array $crm_payload) {
        
    }

}