
<?php

if (!defined('ABSPATH')) {
    exit;
}

// GET USERS BY ROLE
function dd_get_users_by_role($role) {

    $users = get_users([
        'role' => $role,
        'orderby' => 'display_name',
        'order' => 'ASC'
    ]);

    $result = [];

    foreach ($users as $user) {

        $result[] = [
            'id' => $user->ID,
            'name' => $user->display_name,
            'email' => $user->user_email,
            'code' => get_user_meta(
                $user->ID,
                'dd_employee_code',
                true
            ),
            'rate' => get_user_meta(
                $user->ID,
                'dd_rate',
                true
            )
        ];
    }

    return $result;
}


// CREATE EMPLOYEE OR MANAGER
function dd_create_team_member($data) {

    $name = sanitize_text_field($data['name'] ?? '');
    $email = sanitize_email($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $role = sanitize_key($data['role'] ?? '');

    if (!$name || !is_email($email) || strlen($password) < 12) {
        return new WP_Error(
            'invalid_data',
            'Enter a valid name, email and password of at least 12 characters.',
            ['status' => 400]
        );
    }

    if (!in_array($role, ['dd_manager', 'dd_employee', 'dd_intern'], true)) {
        return new WP_Error(
            'invalid_role',
            'Invalid user role.',
            ['status' => 400]
        );
    }

    if (email_exists($email)) {
        return new WP_Error(
            'email_exists',
            'This email is already registered.',
            ['status' => 409]
        );
    }

    $user_id = wp_insert_user([
        'user_login' => $email,
        'user_email' => $email,
        'user_pass' => $password,
        'display_name' => $name,
        'role' => $role
    ]);

    if (is_wp_error($user_id)) {
        return $user_id;
    }

    update_user_meta(
        $user_id,
        'dd_employee_code',
        sanitize_text_field($data['code'] ?? '')
    );

    update_user_meta(
        $user_id,
        'dd_rate',
        max(0, floatval($data['rate'] ?? 0))
    );

    return [
        'success' => true,
        'user_id' => $user_id,
        'message' => 'Team member created successfully.'
    ];
}


// ALLOCATE TASK
function dd_create_admin_task($data) {

    global $wpdb;

    $table = $wpdb->prefix . 'dd_tasks';

    $title = sanitize_text_field($data['task_title'] ?? '');
    $employee = absint($data['employee_id'] ?? 0);
    $manager = absint($data['manager_id'] ?? 0);
    $count = absint($data['deliverable_count'] ?? 0);

    $employee_user = get_user_by('id', $employee);
    $manager_user = $manager ? get_user_by('id', $manager) : false;

    if (
        !$title ||
        !$employee_user ||
        !in_array('dd_employee', (array) $employee_user->roles, true) &&
        !in_array('dd_intern', (array) $employee_user->roles, true) ||
        !$count
    ) {
        return new WP_Error(
            'invalid_task',
            'Please enter valid task details.',
            ['status' => 400]
        );
    }

    if ($manager && (
        !$manager_user ||
        !in_array('dd_manager', (array) $manager_user->roles, true)
    )) {
        return new WP_Error(
            'invalid_manager',
            'Please select a valid manager.',
            ['status' => 400]
        );
    }

    $task_date = sanitize_text_field($data['task_date'] ?? '');
    $deadline = sanitize_text_field($data['deadline'] ?? '');

    $date_format = '/^\d{4}-\d{2}-\d{2}$/';

    if (
        !preg_match($date_format, $task_date) ||
        !preg_match($date_format, $deadline) ||
        !checkdate(
            (int) substr($task_date, 5, 2),
            (int) substr($task_date, 8, 2),
            (int) substr($task_date, 0, 4)
        ) ||
        !checkdate(
            (int) substr($deadline, 5, 2),
            (int) substr($deadline, 8, 2),
            (int) substr($deadline, 0, 4)
        ) ||
        $deadline < $task_date
    ) {
        return new WP_Error(
            'invalid_dates',
            'Enter valid task and deadline dates.',
            ['status' => 400]
        );
    }

    $slot = sanitize_key($data['time_slot'] ?? 'morning');
    $priority = sanitize_key($data['priority'] ?? 'medium');

    if (!in_array($slot, ['morning', 'afternoon', 'evening'], true)) {
        return new WP_Error('invalid_slot', 'Invalid time slot.', ['status' => 400]);
    }

    if (!in_array($priority, ['low', 'medium', 'high'], true)) {
        return new WP_Error('invalid_priority', 'Invalid priority.', ['status' => 400]);
    }

    $inserted = $wpdb->insert(
        $table,
        [
            'client_id' => absint($data['client_id'] ?? 0) ?: null,
            'task_title' => $title,
            'instructions' => sanitize_textarea_field($data['instructions'] ?? ''),
            'assigned_employee' => $employee,
            'assigned_manager' => $manager ?: null,
            'deliverable_count' => $count,
            'task_date' => $task_date,
            'deadline' => $deadline,
            'time_slot' => $slot,
            'priority' => $priority,
            'reference_link' => esc_url_raw($data['reference_link'] ?? ''),
            'status' => 'yet_to_start'
        ],
        ['%d', '%s', '%s', '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s']
    );

    if (!$inserted) {
        return new WP_Error(
            'database_error',
            'Task could not be saved.',
            ['status' => 500]
        );
    }

    return [
        'success' => true,
        'task_id' => $wpdb->insert_id,
        'message' => 'Task allocated successfully.'
    ];
}


// ADMIN DASHBOARD STATISTICS
function dd_get_admin_statistics() {

    global $wpdb;

    $tasks = $wpdb->prefix . 'dd_tasks';

    $employee_count = count(get_users([
        'role__in' => ['dd_employee', 'dd_intern'],
        'fields' => 'ID'
    ]));

    $manager_count = count(get_users([
        'role' => 'dd_manager',
        'fields' => 'ID'
    ]));

    $total_tasks = (int) $wpdb->get_var(
        "SELECT COUNT(*) FROM $tasks"
    );

    $completed = (int) $wpdb->get_var(
        "SELECT COUNT(*) FROM $tasks WHERE status = 'completed'"
    );

    $pending = (int) $wpdb->get_var(
        "SELECT COUNT(*) FROM $tasks WHERE status != 'completed'"
    );

    return [
        'employees' => $employee_count,
        'managers' => $manager_count,
        'total_tasks' => $total_tasks,
        'completed_tasks' => $completed,
        'pending_tasks' => $pending
    ];
}
