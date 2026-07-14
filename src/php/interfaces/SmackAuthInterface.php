<?php

namespace SmackCoders\CCP;

if (!defined('ABSPATH')) {
    exit;
}

interface SmackAuthInterface {
    public function authenticate(array $credentials);

    public function get_modules($credential_id);
  
    public function get_default_fields($credential_id,$module);
    
    public function sync_data($credential_id, $module, array $crm_payload);

}