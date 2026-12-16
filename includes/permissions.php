
<?php

if (!defined('ABSPATH')) {
    exit;
}

function dd_register_user_roles() {

    add_role(
        'dd_manager',
        'Digital Dragon Manager',
        [
            'read' => true
        ]
    );

    add_role(
        'dd_employee',
        'Digital Dragon Employee',
        [
            'read' => true
        ]
    );

    add_role(
        'dd_intern',
        'Digital Dragon Intern',
        [
            'read' => true
        ]
    );
}

function dd_is_admin() {

    return current_user_can('manage_options');
}

function dd_admin_permission_check() {

    if (!dd_is_admin()) {
        return new WP_Error(
            'access_denied',
            'You do not have permission to access this module.',
            ['status' => 403]
        );
    }

    return true;
}
