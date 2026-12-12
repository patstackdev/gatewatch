
<?php
/**
 * Plugin Name: Gatewatch – Custom Admin Login Page
 * Plugin URI: https://www.patrickcodes.com/plugins/gatewatch-login-wordpress
 * Description: Replace the default WordPress login experience with a custom login page.
 * Version: 1.0.0
 * Author: Patrick
 * Author URI: https://www.patrickcodes.com
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: gatewatch-custom-admin-login-page
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

define('GATEWATCH_VERSION', '1.0.0');
define('GATEWATCH_FILE', __FILE__);
define('GATEWATCH_PATH', plugin_dir_path(__FILE__));
define('GATEWATCH_URL', plugin_dir_url(__FILE__));

require_once GATEWATCH_PATH . 'includes/admin.php';
require_once GATEWATCH_PATH . 'includes/frontend.php';

register_activation_hook(__FILE__, function () {
    $role_redirects = [];

    foreach (wp_roles()->roles as $role_slug => $role_data) {
        $role_redirects[$role_slug] = 'admin';
    }

    if (isset($role_redirects['subscriber'])) {
        $role_redirects['subscriber'] = 'home';
    }

    if (isset($role_redirects['customer'])) {
        $role_redirects['customer'] = 'myaccount';
    }

    add_option('gatewatch_settings', [
        'enabled' => 0,
        'login_slug' => 'vault',
        'button_text' => __('Log In', 'gatewatch-custom-admin-login-page'),
        'logo' => 0,
        'logo_width' => 200,
        'button_bg' => '#2271b1',
        'button_text_color' => '#ffffff',
        'button_hover_bg' => '#135e96',
        'button_hover_text' => '#ffffff',
        'role_redirects' => $role_redirects,
    ]);

    flush_rewrite_rules();
});

register_deactivation_hook(__FILE__, function () {
    flush_rewrite_rules();
});
