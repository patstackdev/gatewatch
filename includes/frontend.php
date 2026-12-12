
<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Get plugin settings.
 */
function gatewatch_get_settings() {
    $settings = get_option('gatewatch_settings', []);

    return is_array($settings) ? $settings : [];
}

/**
 * Check if Gatewatch is enabled.
 */
function gatewatch_is_enabled() {
    $settings = gatewatch_get_settings();

    return !empty($settings['enabled']);
}

/**
 * Get login slug.
 */
function gatewatch_get_login_slug() {
    $settings = gatewatch_get_settings();

    return sanitize_title($settings['login_slug'] ?? 'login') ?: 'login';
}

/**
 * Get login URL.
 */
function gatewatch_get_login_url() {
    return home_url('/' . gatewatch_get_login_slug() . '/');
}

/**
 * Get the current request path relative to the WordPress home URL.
 */
function gatewatch_get_request_path() {
    $request_uri = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI'])
        ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI']))
        : '/';

    $request_path = wp_parse_url($request_uri, PHP_URL_PATH);

    if (!is_string($request_path)) {
        return '';
    }

    $request_path = trim(rawurldecode($request_path), '/');

    $home_path = wp_parse_url(home_url('/'), PHP_URL_PATH);
    $home_path = is_string($home_path) ? trim($home_path, '/') : '';

    // Remove WordPress installation subdirectory if applicable.
    if ($home_path !== '') {
        if ($request_path === $home_path) {
            $request_path = '';
        } elseif (strpos($request_path, $home_path . '/') === 0) {
            $request_path = substr($request_path, strlen($home_path) + 1);
        }
    }

    return untrailingslashit($request_path);
}

/**
 * Check if the current request is our custom login URL.
 */
function gatewatch_is_login_request() {
    if (!gatewatch_is_enabled()) {
        return false;
    }

    return gatewatch_get_request_path() === gatewatch_get_login_slug();
}

/**
 * Block default WordPress login endpoint.
 */
function gatewatch_redirect_login() {
    if (!gatewatch_is_enabled()) {
        return;
    }

    status_header(404);
    nocache_headers();

    include get_404_template();
    exit;
}
add_action('login_init', 'gatewatch_redirect_login');

/**
 * Replace WordPress-generated login URLs.
 */
function gatewatch_login_url($url, $redirect, $force_reauth) {
    if (!gatewatch_is_enabled()) {
        return $url;
    }

    $url = gatewatch_get_login_url();

    if ($redirect) {
        $url = add_query_arg('redirect_to', $redirect, $url);
    }

    if ($force_reauth) {
        $url = add_query_arg('reauth', '1', $url);
    }

    return $url;
}
add_filter('login_url', 'gatewatch_login_url', 10, 3);

/**
 * Block wp-admin for logged-out visitors.
 */
function gatewatch_block_admin() {
    if (!gatewatch_is_enabled() || is_user_logged_in()) {
        return;
    }

    if (wp_doing_ajax()) {
        return;
    }

    $request_path = gatewatch_get_request_path();

    if (
        $request_path === 'wp-admin/admin-ajax.php' ||
        $request_path === 'wp-admin/admin-post.php'
    ) {
        return;
    }

    if (
        $request_path !== 'wp-admin' &&
        strpos($request_path, 'wp-admin/') !== 0
    ) {
        return;
    }

    status_header(404);
    nocache_headers();

    wp_die(
        esc_html__('Not Found', 'gatewatch-custom-admin-login-page'),
        esc_html__('404 Not Found', 'gatewatch-custom-admin-login-page'),
        [
            'response' => 404,
        ]
    );
}
add_action('wp_loaded', 'gatewatch_block_admin', 0);

/**
 * Get redirect URL based on user role.
 */
function gatewatch_get_role_redirect($user) {
    if (!($user instanceof WP_User)) {
        return admin_url();
    }

    $settings = gatewatch_get_settings();
    $redirects = $settings['role_redirects'] ?? [];

    if (!is_array($redirects)) {
        $redirects = [];
    }

    foreach ($user->roles as $role) {
        $destination = $redirects[$role] ?? 'admin';

        if (!is_string($destination)) {
            $destination = 'admin';
        }

        if ($destination === 'admin') {
            return admin_url();
        }

        if ($destination === 'home') {
            return home_url('/');
        }

        if ($destination === 'myaccount' && function_exists('wc_get_page_permalink')) {
            $account_url = wc_get_page_permalink('myaccount');

            if (is_string($account_url) && $account_url !== '') {
                return $account_url;
            }

            continue;
        }

        $page_id = absint($destination);

        if (
            $page_id &&
            get_post_type($page_id) === 'page' &&
            get_post_status($page_id) === 'publish'
        ) {
            $page_url = get_permalink($page_id);

            if ($page_url) {
                return $page_url;
            }
        }
    }

    return admin_url();
}

/**
 * Verify a Cloudflare Turnstile response.
 */
function gatewatch_verify_turnstile() {
    $settings = gatewatch_get_settings();

    $site_key = $settings['turnstile_site_key'] ?? '';
    $secret_key = $settings['turnstile_secret_key'] ?? '';

    if (
        !is_string($site_key) ||
        $site_key === '' ||
        !is_string($secret_key) ||
        $secret_key === ''
    ) {
        return false;
    }

    $token = isset($_POST['cf-turnstile-response']) && is_string($_POST['cf-turnstile-response'])
        ? sanitize_text_field(wp_unslash($_POST['cf-turnstile-response']))
        : '';

    if ($token === '') {
        return false;
    }

    $body = [
        'secret'   => $secret_key,
        'response' => $token,
    ];

    if (isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR'])) {
        $remote_ip = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']));

        if (filter_var($remote_ip, FILTER_VALIDATE_IP)) {
            $body['remoteip'] = $remote_ip;
        }
    }

    $response = wp_remote_post(
        'https://challenges.cloudflare.com/turnstile/v0/siteverify',
        [
            'timeout' => 10,
            'body'    => $body,
        ]
    );

    if (is_wp_error($response)) {
        return false;
    }

    if (wp_remote_retrieve_response_code($response) !== 200) {
        return false;
    }

    $result = json_decode(wp_remote_retrieve_body($response), true);

    return is_array($result) && !empty($result['success']);
}

/**
 * Verify a Google reCAPTCHA v2 response.
 */
function gatewatch_verify_recaptcha_v2() {
    $settings = gatewatch_get_settings();

    $site_key = $settings['recaptcha_site_key'] ?? '';
    $secret_key = $settings['recaptcha_secret_key'] ?? '';

    if (
        !is_string($site_key) ||
        $site_key === '' ||
        !is_string($secret_key) ||
        $secret_key === ''
    ) {
        return false;
    }

    $token = isset($_POST['g-recaptcha-response']) && is_string($_POST['g-recaptcha-response'])
        ? sanitize_text_field(wp_unslash($_POST['g-recaptcha-response']))
        : '';

    if ($token === '') {
        return false;
    }

    $body = [
        'secret'   => $secret_key,
        'response' => $token,
    ];

    if (isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR'])) {
        $remote_ip = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']));

        if (filter_var($remote_ip, FILTER_VALIDATE_IP)) {
            $body['remoteip'] = $remote_ip;
        }
    }

    $response = wp_remote_post(
        'https://www.google.com/recaptcha/api/siteverify',
        [
            'timeout' => 10,
            'body'    => $body,
        ]
    );

    if (is_wp_error($response)) {
        return false;
    }

    if (wp_remote_retrieve_response_code($response) !== 200) {
        return false;
    }

    $result = json_decode(wp_remote_retrieve_body($response), true);

    if (!is_array($result) || empty($result['success'])) {
        return false;
    }

    // Verify that the response belongs to this website.
    $expected_hostname = wp_parse_url(home_url(), PHP_URL_HOST);
    $response_hostname = $result['hostname'] ?? '';

    return (
        is_string($expected_hostname) &&
        is_string($response_hostname) &&
        strtolower($expected_hostname) === strtolower($response_hostname)
    );
}

function gatewatch_verify_recaptcha_v3() {
    $settings = gatewatch_get_settings();

    $site_key = $settings['recaptcha_site_key'] ?? '';
    $secret_key = $settings['recaptcha_secret_key'] ?? '';

    if (
        !is_string($site_key) ||
        $site_key === '' ||
        !is_string($secret_key) ||
        $secret_key === ''
    ) {
        return false;
    }

    $token = isset($_POST['g-recaptcha-response']) && is_string($_POST['g-recaptcha-response'])
        ? sanitize_text_field(wp_unslash($_POST['g-recaptcha-response']))
        : '';

    if ($token === '') {
        return false;
    }

    $response = wp_remote_post(
        'https://www.google.com/recaptcha/api/siteverify',
        [
            'timeout' => 10,
            'body'    => [
                'secret'   => $secret_key,
                'response' => $token,
            ],
        ]
    );

    if (is_wp_error($response)) {
        return false;
    }

    if (wp_remote_retrieve_response_code($response) !== 200) {
        return false;
    }

    $result = json_decode(wp_remote_retrieve_body($response), true);

    if (
        !is_array($result) ||
        empty($result['success']) ||
        !isset($result['score']) ||
        !is_numeric($result['score'])
    ) {
        return false;
    }

    $expected_hostname = wp_parse_url(home_url(), PHP_URL_HOST);
    $response_hostname = $result['hostname'] ?? '';

    if (
        !is_string($expected_hostname) ||
        !is_string($response_hostname) ||
        strtolower($expected_hostname) !== strtolower($response_hostname)
    ) {
        return false;
    }

    if (($result['action'] ?? '') !== 'gatewatch_login') {
        return false;
    }

    return (float) $result['score'] >= 0.5;
}

/**
 * Process login form.
 */
function gatewatch_process_login() {
    if (!gatewatch_is_login_request()) {
        return;
    }

    $request_method = isset($_SERVER['REQUEST_METHOD'])
        ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))
        : '';

    if ($request_method !== 'POST') {
        return;
    }

    $nonce = isset($_POST['gatewatch_nonce']) && is_string($_POST['gatewatch_nonce'])
        ? sanitize_text_field(wp_unslash($_POST['gatewatch_nonce']))
        : '';

    if (!wp_verify_nonce($nonce, 'gatewatch_login')) {
        wp_die(
            esc_html__('Invalid login request.', 'gatewatch-custom-admin-login-page'),
            esc_html__('Login Error', 'gatewatch-custom-admin-login-page'),
            [
                'response' => 403,
            ]
        );
    }
    
    $settings = gatewatch_get_settings();
    $captcha_provider = $settings['captcha_provider'] ?? 'none';
    $captcha_version = $settings['recaptcha_version'] ?? 'v3';

    if ($captcha_provider !== 'none') {
        $captcha_valid = false;

        if ($captcha_provider === 'turnstile') {
            $captcha_valid = gatewatch_verify_turnstile();
        } elseif ($captcha_provider === 'recaptcha') {
            if ($captcha_version === 'v2') {
                $captcha_valid = gatewatch_verify_recaptcha_v2();
            } elseif ($captcha_version === 'v3') {
                $captcha_valid = gatewatch_verify_recaptcha_v3();
            }
        }

        if (!$captcha_valid) {
            wp_safe_redirect(
                add_query_arg('login', 'captcha_failed', gatewatch_get_login_url())
            );
            exit;
        }
    }

    $username = isset($_POST['log']) && is_string($_POST['log'])
        ? sanitize_text_field(wp_unslash($_POST['log']))
        : '';

    $password = '';

    if (isset($_POST['pwd']) && is_string($_POST['pwd'])) {
        // Passwords must remain unchanged for authentication.
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Passwords must not be sanitized or modified.
        $password = wp_unslash($_POST['pwd']);
    }

    $remember = isset($_POST['rememberme']) && is_scalar($_POST['rememberme'])
        ? sanitize_text_field(wp_unslash((string) $_POST['rememberme']))
        : '';

    $credentials = [
        'user_login'    => $username,
        'user_password' => $password,
        'remember'      => !empty($remember),
    ];

    $user = wp_signon($credentials, is_ssl());

    if (is_wp_error($user)) {
        wp_safe_redirect(
            add_query_arg('login', 'failed', gatewatch_get_login_url())
        );
        exit;
    }

    $fallback_redirect = gatewatch_get_role_redirect($user);

    $redirect = '';

    if (isset($_POST['redirect_to']) && is_string($_POST['redirect_to'])) {
        $redirect_input = esc_url_raw(wp_unslash($_POST['redirect_to']));
        $redirect = wp_validate_redirect($redirect_input, $fallback_redirect);
    } else {
        $redirect = $fallback_redirect;
    }

    if ($redirect === '') {
        $redirect = $fallback_redirect;
    }

    wp_safe_redirect($redirect);
    exit;
}

/**
 * Load plugin login template directly.
 */
function gatewatch_load_login_template() {
    if (!gatewatch_is_login_request()) {
        return;
    }

    $template = GATEWATCH_PATH . 'templates/login.php';

    if (!file_exists($template)) {
        wp_die(
            esc_html__('Gatewatch: Login template not found.', 'gatewatch-custom-admin-login-page'),
            esc_html__('Login Error', 'gatewatch-custom-admin-login-page'),
            [
                'response' => 500,
            ]
        );
    }

    gatewatch_process_login();

    status_header(200);
    nocache_headers();

    require $template;
    exit;
}
add_action('template_redirect', 'gatewatch_load_login_template', 0);
