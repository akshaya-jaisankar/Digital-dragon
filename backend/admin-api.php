
<?php

if (!defined('ABSPATH')) {
    exit;
}

add_action('rest_api_init', function () {

    register_rest_route('digital-dragon/v1', '/admin/stats', [
        'methods' => 'GET',
        'callback' => function () {
            return dd_get_admin_statistics();
        },
        'permission_callback' => 'dd_admin_permission_check'
    ]);

    register_rest_route('digital-dragon/v1', '/admin/employees', [
        [
            'methods' => 'GET',
            'callback' => function () {
                return dd_get_users_by_role('dd_employee');
            },
            'permission_callback' => 'dd_admin_permission_check'
        ],
        [
            'methods' => 'POST',
            'callback' => function ($request) {
                $data = $request->get_json_params() ?: [];
                $data['role'] = 'dd_employee';
                return dd_create_team_member($data);
            },
            'permission_callback' => 'dd_admin_permission_check'
        ]
    ]);

    register_rest_route('digital-dragon/v1', '/admin/managers', [
        [
            'methods' => 'GET',
            'callback' => function () {
                return dd_get_users_by_role('dd_manager');
            },
            'permission_callback' => 'dd_admin_permission_check'
        ],
        [
            'methods' => 'POST',
            'callback' => function ($request) {
                $data = $request->get_json_params() ?: [];
                $data['role'] = 'dd_manager';
                return dd_create_team_member($data);
            },
            'permission_callback' => 'dd_admin_permission_check'
        ]
    ]);

    register_rest_route('digital-dragon/v1', '/admin/tasks', [
        'methods' => 'POST',
        'callback' => function ($request) {
            $data = $request->get_json_params() ?: [];
            return dd_create_admin_task($data);
        },
        'permission_callback' => 'dd_admin_permission_check'
    ]);

});
