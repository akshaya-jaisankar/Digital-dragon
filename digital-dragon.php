
<?php
/**
 * Plugin Name: Digital Dragon
 * Description: Workforce Management and Productivity Platform.
 * Version: 1.0.0
 * Author: Digital Dragon Development Team
 */

if (!defined('ABSPATH')) {
    exit;
}

define('DD_PATH', plugin_dir_path(__FILE__));
define('DD_URL', plugin_dir_url(__FILE__));


// LOAD DATABASE
require_once DD_PATH . 'database/db-install.php';

// LOAD PERMISSIONS
require_once DD_PATH . 'includes/permissions.php';

// LOAD BACKEND
require_once DD_PATH . 'backend/admin-functions.php';
require_once DD_PATH . 'backend/admin-api.php';

// LOAD FRONTEND
require_once DD_PATH . 'frontend/admin-dashboard.php';


// PLUGIN ACTIVATION
function dd_activate_plugin() {

    dd_register_user_roles();

    dd_admin_install_tables();
}

register_activation_hook(__FILE__, 'dd_activate_plugin');


// LOAD FRONTEND FILES
function dd_load_admin_assets() {

    if (!is_singular()) {
        return;
    }

    global $post;

    if (!$post || !has_shortcode(
        $post->post_content,
        'digital_dragon_admin'
    )) {
        return;
    }

    if (!current_user_can('manage_options')) {
        return;
    }

    wp_enqueue_style(
        'dd-admin-style',
        DD_URL . 'frontend/admin-style.css',
        [],
        '1.0'
    );

    wp_enqueue_script(
        'dd-admin-script',
        DD_URL . 'frontend/admin-script.js',
        [],
        '1.0',
        true
    );

    wp_localize_script(
        'dd-admin-script',
        'DD_ADMIN_API',
        [
            'root' => esc_url_raw(
                rest_url('digital-dragon/v1/')
            ),
            'nonce' => wp_create_nonce('wp_rest')
        ]
    );
}

add_action('wp_enqueue_scripts', 'dd_load_admin_assets');
