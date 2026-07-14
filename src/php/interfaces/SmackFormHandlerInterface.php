<?php


namespace SmackCoders\CCP;

if (!defined('ABSPATH')) {
    exit;
}

interface SmackThirdPartyPluginHandlerInterface {
    /**
     * Check if the plugin is installed and active.
     *
     * @return bool
     */
    public function is_plugin_active(): bool;
    
    /**
     * Retrieve forms from the plugin.
     *
     * @return array
     */
    public function get_forms(): array;

    /**
     * Retrieve fields of a specific form.
     *
     * @param int $form_id
     * @return array
     */
    public function get_form_fields(int $form_id): array;
}