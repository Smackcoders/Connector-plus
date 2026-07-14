<?php
namespace SmackCoders\CRMConnectorPlus;

if (!defined('ABSPATH')) exit;

class SmackCcpUserSyncHandler {

    private static ?self $instance = null;

    public static function get_instance(): self {
        return self::$instance ??= new self();
    }

    /**
     * Sync a WordPress user to CRM.
     *
     * @param int $user_id
     * @return array
     */
    public function sync(int $user_id): array {
        $user = get_user_by('ID', $user_id);

        if (!$user) {
            return [
                'status'  => 'error',
                'message' => 'Invalid user ID',
                'user_id' => $user_id,
            ];
        }

        // Extract WordPress user data
        $user_data = [
            'ID'            => $user->ID,
            'user_login'    => $user->user_login,
            'user_email'    => $user->user_email,
            'display_name'  => $user->display_name,
            'first_name'    => get_user_meta($user->ID, 'first_name', true),
            'last_name'     => get_user_meta($user->ID, 'last_name', true),
            'user_registered' => $user->user_registered,
            'roles'         => $user->roles,
        ];

        // Log the data (for development)
        if (defined('WP_DEBUG') && WP_DEBUG === true) {
            // error_log('[CRM SYNC] User data: ' . print_r($user_data, true));
        }

        // ───── Stub CRM API logic (replace below with real integration) ─────
        $success = true; // Simulate CRM success response
        $crm_response = [
            'id'       => uniqid('crm_', true),
            'message'  => 'Pushed to CRM successfully',
        ];

        if ($success) {
            return [
                'status'     => 'success',
                'user_id'    => $user->ID,
                'crm_result' => $crm_response,
            ];
        }

        return [
            'status'  => 'error',
            'user_id' => $user->ID,
            'message' => 'Failed to push to CRM',
        ];
    }
}
