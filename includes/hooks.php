<?php

namespace SmackCoders\CCP;

if (!defined('ABSPATH'))

    exit;

global $smack_ccp_ajax_hooks;

$smack_ccp_ajax_hooks = [

    'smack_ccp_get_provider_fields',

    'smack_ccp_generate_auth_url',

    'smack_ccp_save_credentials',

    'smack_ccp_get_credentials',

    'smack_ccp_create_form',
    
];