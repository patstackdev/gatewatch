
<?php
if (!defined('ABSPATH')) {
    exit;
}

add_action('admin_init', function () {
    register_setting(
        'gatewatch_settings_group',
        'gatewatch_settings',
        [
            'sanitize_callback' => function ($input) {
                $existing = get_option('gatewatch_settings', []);
                $existing = is_array($existing) ? $existing : [];
                $input = is_array($input) ? $input : [];

                $sanitize_string = function ($value, $default = '') {
                    return is_scalar($value)
                        ? sanitize_text_field((string) $value)
                        : $default;
                };

                $role_redirects = is_array($existing['role_redirects'] ?? null)
                    ? $existing['role_redirects']
                    : [];

                if (isset($input['role_redirects']) && is_array($input['role_redirects'])) {
                    foreach (wp_roles()->roles as $role_slug => $role_data) {
                        $destination = $sanitize_string(
                            $input['role_redirects'][$role_slug] ?? 'admin',
                            'admin'
                        );

                        if (in_array($destination, ['admin', 'home', 'myaccount'], true)) {
                            $role_redirects[$role_slug] = $destination;
                            continue;
                        }

                        $page_id = absint($destination);

                        if (
                            $page_id &&
                            get_post_type($page_id) === 'page' &&
                            get_post_status($page_id) === 'publish'
                        ) {
                            $role_redirects[$role_slug] = (string) $page_id;
                        } else {
                            $role_redirects[$role_slug] = 'admin';
                        }
                    }
                }

                $captcha_provider = $sanitize_string(
                    $input['captcha_provider'] ?? $existing['captcha_provider'] ?? 'none',
                    'none'
                );

                if (!in_array($captcha_provider, ['none', 'turnstile', 'recaptcha'], true)) {
                    $captcha_provider = 'none';
                }

                $captcha_secret = function ($key) use ($input, $existing, $sanitize_string) {
                    if (!array_key_exists($key, $input)) {
                        return $existing[$key] ?? '';
                    }

                    $value = $sanitize_string($input[$key]);

                    return $value !== '' ? $value : ($existing[$key] ?? '');
                };

                $gatewatch_logo_id = array_key_exists('logo', $input)
                    ? absint($input['logo'])
                    : absint($existing['logo'] ?? 0);

                if ($gatewatch_logo_id && !wp_attachment_is_image($gatewatch_logo_id)) {
                    $gatewatch_logo_id = 0;
                }

                $gatewatch_logo_width = array_key_exists('logo_width', $input)
                    ? absint($input['logo_width'])
                    : absint($existing['logo_width'] ?? 200);

                $gatewatch_logo_width = min(1000, max(20, $gatewatch_logo_width));

                $recaptcha_version = $sanitize_string(
                    $input['recaptcha_version'] ?? $existing['recaptcha_version'] ?? 'v3',
                    'v3'
                );

                if (!in_array($recaptcha_version, ['v2', 'v3'], true)) {
                    $recaptcha_version = 'v3';
                }

                $sanitize_color = function ($key, $default) use ($input, $existing) {
                    if (!array_key_exists($key, $input)) {
                        $color = $existing[$key] ?? $default;
                    } else {
                        $color = is_scalar($input[$key])
                            ? sanitize_hex_color((string) $input[$key])
                            : false;
                    }

                    return $color ?: $default;
                };

                $login_slug = array_key_exists('login_slug', $input)
                    ? sanitize_title($sanitize_string($input['login_slug']))
                    : ($existing['login_slug'] ?? 'login');

                return [
                    'enabled' => array_key_exists('enabled', $input)
                        ? (!empty($input['enabled']) ? 1 : 0)
                        : (int) ($existing['enabled'] ?? 0),

                    'login_slug' => $login_slug ?: 'login',

                    'button_text' => array_key_exists('button_text', $input)
                        ? $sanitize_string($input['button_text'])
                        : ($existing['button_text'] ?? 'Log In'),

                    'logo' => $gatewatch_logo_id,

                    'logo_width' => $gatewatch_logo_width,

                    'button_bg' => $sanitize_color('button_bg', '#2271b1'),

                    'button_text_color' => $sanitize_color('button_text_color', '#ffffff'),

                    'button_hover_bg' => $sanitize_color('button_hover_bg', '#135e96'),

                    'button_hover_text' => $sanitize_color('button_hover_text', '#ffffff'),

                    'role_redirects' => $role_redirects,

                    'captcha_provider' => $captcha_provider,

                    'turnstile_site_key' => array_key_exists('turnstile_site_key', $input)
                        ? $sanitize_string($input['turnstile_site_key'])
                        : ($existing['turnstile_site_key'] ?? ''),

                    'turnstile_secret_key' => $captcha_secret('turnstile_secret_key'),

                    'recaptcha_version' => $recaptcha_version,

                    'recaptcha_site_key' => array_key_exists('recaptcha_site_key', $input)
                        ? $sanitize_string($input['recaptcha_site_key'])
                        : ($existing['recaptcha_site_key'] ?? ''),

                    'recaptcha_secret_key' => $captcha_secret('recaptcha_secret_key'),
                ];
            }
        ]
    );
});

add_action('admin_menu', function () {
    add_options_page(
        __('Gatewatch', 'gatewatch'),
        __('Gatewatch', 'gatewatch'),
        'manage_options',
        'gatewatch',
        'gatewatch_settings_page'
    );
});

add_action('admin_enqueue_scripts', function ($hook) {
    if ($hook !== 'settings_page_gatewatch') {
        return;
    }

    wp_enqueue_media();
    wp_enqueue_style('wp-color-picker');
    wp_enqueue_script('wp-color-picker');

    $translations = [
        'selectLogo' => __('Select Login Logo', 'gatewatch'),
        'useLogo' => __('Use this logo', 'gatewatch'),
        'logoAlt' => __('Login logo', 'gatewatch'),
    ];

    wp_add_inline_script(
        'wp-color-picker',
        '
        jQuery(function($) {
            const strings = ' . wp_json_encode($translations) . ';

            $(".gatewatch-color").wpColorPicker();

            let frame;

            $("#gatewatch-upload-logo").on("click", function(e) {
                e.preventDefault();

                if (frame) {
                    frame.open();
                    return;
                }

                frame = wp.media({
                    title: strings.selectLogo,
                    button: {
                        text: strings.useLogo
                    },
                    multiple: false
                });

                frame.on("select", function() {
                    const attachment = frame.state().get("selection").first().toJSON();

                    $("#gatewatch-logo").val(attachment.id);

                    const img = $("<img>", {
                        src: attachment.url,
                        alt: attachment.alt || strings.logoAlt,
                        css: {
                            maxWidth: "200px",
                            height: "auto",
                            display: "block",
                            marginBottom: "10px"
                        }
                    });

                    $("#gatewatch-logo-preview").empty().append(img);
                });

                frame.open();
            });

            $("#gatewatch-remove-logo").on("click", function(e) {
                e.preventDefault();

                $("#gatewatch-logo").val("");
                $("#gatewatch-logo-preview").empty();
            });

            $(".gatewatch-number-btn").on("click", function() {
                const input = $(this).siblings("input[type=number]")[0];

                if (!input) {
                    return;
                }

                const step = Number(input.step) || 1;
                const min = Number(input.min);
                const max = Number(input.max);

                let value = Number(input.value) || 0;

                value += $(this).data("action") === "increase" ? step : -step;
                value = Math.min(max, Math.max(min, value));

                input.value = value;

                $(input).trigger("input").trigger("change");
            });

            const toggleCaptchaSettings = () => {
                const provider = $(".gatewatch-captcha-provider").val();

                $(".gatewatch-captcha-settings").each(function() {
                    $(this).prop("hidden", $(this).data("provider") !== provider);
                });
            };

            $(".gatewatch-captcha-provider").on("change", toggleCaptchaSettings);

            toggleCaptchaSettings();
        });
        '
    );
});

function gatewatch_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $gatewatch_settings = get_option('gatewatch_settings', []);
    $gatewatch_settings = is_array($gatewatch_settings) ? $gatewatch_settings : [];

    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- GET parameter only selects the settings tab; form submissions are verified by options.php.
    $tab = isset($_GET['tab']) && is_string($_GET['tab'])
        ? sanitize_key(wp_unslash($_GET['tab']))
        : 'general';

    // phpcs:enable WordPress.Security.NonceVerification.Recommended
    if (!in_array($tab, ['general', 'design', 'redirects', 'captcha'], true)) {
        $tab = 'general';
    }

    $gatewatch_logo_id = absint($gatewatch_settings['logo'] ?? 0);
    $gatewatch_logo_url = ($gatewatch_logo_id && wp_attachment_is_image($gatewatch_logo_id))
        ? wp_get_attachment_image_url($gatewatch_logo_id, 'full')
        : '';

    ?>

    <div class="wrap gatewatch-settings">

        <h1><?php esc_html_e('Gatewatch', 'gatewatch'); ?></h1>

        <h2 class="nav-tab-wrapper">
            <a href="<?php echo esc_url(admin_url('options-general.php?page=gatewatch&tab=general')); ?>" class="nav-tab <?php echo $tab === 'general' ? 'nav-tab-active' : ''; ?>">
                <?php esc_html_e('General', 'gatewatch'); ?>
            </a>

            <a href="<?php echo esc_url(admin_url('options-general.php?page=gatewatch&tab=design')); ?>" class="nav-tab <?php echo $tab === 'design' ? 'nav-tab-active' : ''; ?>">
                <?php esc_html_e('Design', 'gatewatch'); ?>
            </a>

            <a href="<?php echo esc_url(admin_url('options-general.php?page=gatewatch&tab=redirects')); ?>" class="nav-tab <?php echo $tab === 'redirects' ? 'nav-tab-active' : ''; ?>">
                <?php esc_html_e('Redirects', 'gatewatch'); ?>
            </a>

            <a href="<?php echo esc_url(admin_url('options-general.php?page=gatewatch&tab=captcha')); ?>" class="nav-tab <?php echo $tab === 'captcha' ? 'nav-tab-active' : ''; ?>">
                <?php esc_html_e('Captcha', 'gatewatch'); ?>
            </a>
        </h2>

        <form method="post" action="options.php">
            <?php settings_fields('gatewatch_settings_group'); ?>

            <?php if ($tab === 'general') : ?>
                <div class="gatewatch-card">
                    <h2><?php esc_html_e('General Settings', 'gatewatch'); ?></h2>
                    <p class="description"><?php esc_html_e('Configure your custom login page.', 'gatewatch'); ?></p>

                    <table class="form-table" role="presentation">

                        <tr>
                            <th scope="row"><?php esc_html_e('Enable Gatewatch', 'gatewatch'); ?></th>
                            <td>
                                <label>
                                    <input type="hidden" name="gatewatch_settings[enabled]" value="0">
                                    <input
                                        type="checkbox"
                                        name="gatewatch_settings[enabled]"
                                        value="1"
                                        <?php checked($gatewatch_settings['enabled'] ?? 0, 1); ?>
                                    >
                                    <?php esc_html_e('Enable custom login page', 'gatewatch'); ?>
                                </label>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="gatewatch-login-slug"><?php esc_html_e('Login URL', 'gatewatch'); ?></label>
                            </th>
                            <td>
                                <code><?php echo esc_html(home_url('/')); ?></code>
                                <input
                                    type="text"
                                    id="gatewatch-login-slug"
                                    name="gatewatch_settings[login_slug]"
                                    value="<?php echo esc_attr($gatewatch_settings['login_slug'] ?? 'login'); ?>"
                                    class="regular-text"
                                >
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="gatewatch-button-text"><?php esc_html_e('Button Text', 'gatewatch'); ?></label>
                            </th>
                            <td>
                                <input
                                    type="text"
                                    id="gatewatch-button-text"
                                    name="gatewatch_settings[button_text]"
                                    value="<?php echo esc_attr($gatewatch_settings['button_text'] ?? 'Log In'); ?>"
                                    class="regular-text"
                                >
                            </td>
                        </tr>

                    </table>
                </div>
            <?php elseif ($tab === 'design') : ?>
                <div class="gatewatch-card">
                    <h2><?php esc_html_e('Logo', 'gatewatch'); ?></h2>
                    <p class="description"><?php esc_html_e('Customize the logo displayed on your login page.', 'gatewatch'); ?></p>

                    <table class="form-table" role="presentation">

                        <tr>
                            <th scope="row"><?php esc_html_e('Logo Image', 'gatewatch'); ?></th>
                            <td>
                                <div id="gatewatch-logo-preview">
                                    <?php if ($gatewatch_logo_url) : ?>
                                        <img
                                            src="<?php echo esc_url($gatewatch_logo_url); ?>"
                                            alt="<?php esc_attr_e('Login logo', 'gatewatch'); ?>"
                                            style="max-width:200px;height:auto;display:block;margin-bottom:10px;"
                                        >
                                    <?php endif; ?>
                                </div>

                                <input
                                    type="hidden"
                                    id="gatewatch-logo"
                                    name="gatewatch_settings[logo]"
                                    value="<?php echo esc_attr($gatewatch_logo_id); ?>"
                                >

                                <button type="button" class="button" id="gatewatch-upload-logo">
                                    <?php esc_html_e('Select Logo', 'gatewatch'); ?>
                                </button>

                                <button type="button" class="button" id="gatewatch-remove-logo">
                                    <?php esc_html_e('Remove Logo', 'gatewatch'); ?>
                                </button>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="gatewatch-logo-width"><?php esc_html_e('Logo Max Width', 'gatewatch'); ?></label>
                            </th>
                            <td>
                                <div class="gatewatch-number-control">
                                    <button
                                        type="button"
                                        class="gatewatch-number-btn"
                                        data-action="decrease"
                                        aria-label="<?php esc_attr_e('Decrease logo width', 'gatewatch'); ?>"
                                    >−</button>

                                    <input
                                        type="number"
                                        id="gatewatch-logo-width"
                                        name="gatewatch_settings[logo_width]"
                                        value="<?php echo esc_attr($gatewatch_settings['logo_width'] ?? 200); ?>"
                                        min="20"
                                        max="1000"
                                        step="1"
                                        class="small-text"
                                    >

                                    <button
                                        type="button"
                                        class="gatewatch-number-btn"
                                        data-action="increase"
                                        aria-label="<?php esc_attr_e('Increase logo width', 'gatewatch'); ?>"
                                    >+</button>

                                    <span>px</span>
                                </div>

                                <p class="description"><?php esc_html_e('Maximum width of the logo. Height will scale automatically.', 'gatewatch'); ?></p>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="gatewatch-card">
                    <h2><?php esc_html_e('Login Button', 'gatewatch'); ?></h2>
                    <p class="description"><?php esc_html_e('Customize the appearance of the login button.', 'gatewatch'); ?></p>

                    <table class="form-table" role="presentation">

                        <tr>
                            <th scope="row">
                                <label for="gatewatch-button-bg"><?php esc_html_e('Background', 'gatewatch'); ?></label>
                            </th>
                            <td>
                                <input
                                    type="text"
                                    id="gatewatch-button-bg"
                                    name="gatewatch_settings[button_bg]"
                                    value="<?php echo esc_attr($gatewatch_settings['button_bg'] ?? '#2271b1'); ?>"
                                    class="gatewatch-color"
                                    data-default-color="#2271b1"
                                >
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="gatewatch-button-text-color"><?php esc_html_e('Text Color', 'gatewatch'); ?></label>
                            </th>
                            <td>
                                <input
                                    type="text"
                                    id="gatewatch-button-text-color"
                                    name="gatewatch_settings[button_text_color]"
                                    value="<?php echo esc_attr($gatewatch_settings['button_text_color'] ?? '#ffffff'); ?>"
                                    class="gatewatch-color"
                                    data-default-color="#ffffff"
                                >
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="gatewatch-button-hover-bg"><?php esc_html_e('Hover Background', 'gatewatch'); ?></label>
                            </th>
                            <td>
                                <input
                                    type="text"
                                    id="gatewatch-button-hover-bg"
                                    name="gatewatch_settings[button_hover_bg]"
                                    value="<?php echo esc_attr($gatewatch_settings['button_hover_bg'] ?? '#135e96'); ?>"
                                    class="gatewatch-color"
                                    data-default-color="#135e96"
                                >
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="gatewatch-button-hover-text"><?php esc_html_e('Hover Text Color', 'gatewatch'); ?></label>
                            </th>
                            <td>
                                <input
                                    type="text"
                                    id="gatewatch-button-hover-text"
                                    name="gatewatch_settings[button_hover_text]"
                                    value="<?php echo esc_attr($gatewatch_settings['button_hover_text'] ?? '#ffffff'); ?>"
                                    class="gatewatch-color"
                                    data-default-color="#ffffff"
                                >
                            </td>
                        </tr>

                    </table>
                </div>

            <?php elseif ($tab === 'redirects') : ?>
                <?php
                $roles = wp_roles()->roles;

                $pages = get_pages([
                    'post_status' => 'publish',
                    'sort_column' => 'post_title',
                    'sort_order' => 'ASC',
                ]);

                $role_redirects = $gatewatch_settings['role_redirects'] ?? [];
                $role_redirects = is_array($role_redirects) ? $role_redirects : [];
                ?>

                <div class="gatewatch-card">
                    <h2><?php esc_html_e('Role Redirects', 'gatewatch'); ?></h2>
                    <p class="description"><?php esc_html_e('Choose where users should be redirected after successfully logging in.', 'gatewatch'); ?></p>

                    <table class="form-table" role="presentation">
                        <?php foreach ($roles as $role_slug => $role_data) : ?>
                            <?php if (in_array($role_slug, ['subscriber', 'customer'], true)) continue; ?>

                            <tr>
                                <th scope="row">
                                    <?php echo esc_html(translate_user_role($role_data['name'])); ?>
                                </th>
                                <td>
                                    <select
                                        name="gatewatch_settings[role_redirects][<?php echo esc_attr($role_slug); ?>]"
                                        class="regular-text"
                                    >
                                        <option value="admin" <?php selected($role_redirects[$role_slug] ?? 'admin', 'admin'); ?>>
                                            <?php esc_html_e('Default WP Admin', 'gatewatch'); ?>
                                        </option>

                                        <option value="home" <?php selected($role_redirects[$role_slug] ?? 'admin', 'home'); ?>>
                                            <?php esc_html_e('Default Homepage', 'gatewatch'); ?>
                                        </option>

                                        <?php if ($role_slug === 'customer' && class_exists('WooCommerce')) : ?>
                                            <option value="myaccount" <?php selected($role_redirects[$role_slug] ?? 'admin', 'myaccount'); ?>>
                                                <?php esc_html_e('WooCommerce My Account', 'gatewatch'); ?>
                                            </option>
                                        <?php endif; ?>

                                        <?php foreach ($pages as $page) : ?>
                                            <option
                                                value="<?php echo esc_attr($page->ID); ?>"
                                                <?php selected(
                                                    (string) ($role_redirects[$role_slug] ?? 'admin'),
                                                    (string) $page->ID
                                                ); ?>
                                            >
                                                <?php echo esc_html($page->post_title); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php elseif ($tab === 'captcha') : ?>
                <div class="gatewatch-card">
                    <h2><?php esc_html_e('CAPTCHA Protection', 'gatewatch'); ?></h2>
                    <p class="description"><?php esc_html_e('Protect your forms against automated submissions and unwanted bots.', 'gatewatch'); ?></p>

                    <table class="form-table" role="presentation">

                        <tr>
                            <th scope="row">
                                <label for="gatewatch-captcha-provider"><?php esc_html_e('CAPTCHA Provider', 'gatewatch'); ?></label>
                            </th>
                            <td>
                                <select
                                    id="gatewatch-captcha-provider"
                                    name="gatewatch_settings[captcha_provider]"
                                    class="regular-text gatewatch-captcha-provider"
                                >
                                    <option value="none" <?php selected($gatewatch_settings['captcha_provider'] ?? 'none', 'none'); ?>>
                                        <?php esc_html_e('Disabled', 'gatewatch'); ?>
                                    </option>

                                    <option value="turnstile" <?php selected($gatewatch_settings['captcha_provider'] ?? 'none', 'turnstile'); ?>>
                                        <?php esc_html_e('Cloudflare Turnstile', 'gatewatch'); ?>
                                    </option>

                                    <option value="recaptcha" <?php selected($gatewatch_settings['captcha_provider'] ?? 'none', 'recaptcha'); ?>>
                                        <?php esc_html_e('Google reCAPTCHA', 'gatewatch'); ?>
                                    </option>
                                </select>
                            </td>
                        </tr>

                    </table>
                </div>

                <div class="gatewatch-card gatewatch-captcha-settings" data-provider="turnstile">
                    <h2><?php esc_html_e('Cloudflare Turnstile', 'gatewatch'); ?></h2>
                    <p class="description">
                        <?php esc_html_e('Configure your Cloudflare Turnstile credentials.', 'gatewatch'); ?>
                        <!-- phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- External link to Cloudflare's Turnstile dashboard; no assets or scripts are loaded remotely. -->
                        <a href="https://dash.cloudflare.com/?to=/:account/turnstile" target="_blank" rel="noopener noreferrer">
                            <?php esc_html_e('Get your API keys', 'gatewatch'); ?>
                        </a>
                    </p>

                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row">
                                <label for="gatewatch-turnstile-site-key"><?php esc_html_e('Site Key', 'gatewatch'); ?></label>
                            </th>
                            <td>
                                <input
                                    type="text"
                                    id="gatewatch-turnstile-site-key"
                                    name="gatewatch_settings[turnstile_site_key]"
                                    value="<?php echo esc_attr($gatewatch_settings['turnstile_site_key'] ?? ''); ?>"
                                    class="regular-text"
                                    autocomplete="off"
                                >
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="gatewatch-turnstile-secret-key"><?php esc_html_e('Secret Key', 'gatewatch'); ?></label>
                            </th>
                            <td>
                                <input
                                    type="password"
                                    id="gatewatch-turnstile-secret-key"
                                    name="gatewatch_settings[turnstile_secret_key]"
                                    value=""
                                    class="regular-text"
                                    autocomplete="new-password"
                                    placeholder="<?php
                                        echo esc_attr(
                                            !empty($gatewatch_settings['turnstile_secret_key'])
                                                ? __('Saved — leave blank to keep current key', 'gatewatch')
                                                : __('Enter your secret key', 'gatewatch')
                                        );
                                    ?>"
                                >
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="gatewatch-card gatewatch-captcha-settings" data-provider="recaptcha">
                    <h2><?php esc_html_e('Google reCAPTCHA', 'gatewatch'); ?></h2>
                    <p class="description">
                        <?php esc_html_e('Configure your Google reCAPTCHA credentials.', 'gatewatch'); ?>
                        <a href="https://www.google.com/recaptcha/admin/" target="_blank" rel="noopener noreferrer">
                            <?php esc_html_e('Get your API keys', 'gatewatch'); ?>
                        </a>.
                    </p>

                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><?php esc_html_e('reCAPTCHA Version', 'gatewatch'); ?></th>
                            <td>
                                <fieldset>
                                    <label>
                                        <input
                                            type="radio"
                                            name="gatewatch_settings[recaptcha_version]"
                                            value="v3"
                                            <?php checked($gatewatch_settings['recaptcha_version'] ?? 'v3', 'v3'); ?>
                                        >
                                        <?php esc_html_e('reCAPTCHA v3 (Score-based)', 'gatewatch'); ?>
                                    </label>

                                    <br>

                                    <label>
                                        <input
                                            type="radio"
                                            name="gatewatch_settings[recaptcha_version]"
                                            value="v2"
                                            <?php checked($gatewatch_settings['recaptcha_version'] ?? 'v3', 'v2'); ?>
                                        >
                                        <?php esc_html_e('reCAPTCHA v2 (Checkbox)', 'gatewatch'); ?>
                                    </label>
                                </fieldset>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="gatewatch-recaptcha-site-key"><?php esc_html_e('Site Key', 'gatewatch'); ?></label>
                            </th>
                            <td>
                                <input
                                    type="text"
                                    id="gatewatch-recaptcha-site-key"
                                    name="gatewatch_settings[recaptcha_site_key]"
                                    value="<?php echo esc_attr($gatewatch_settings['recaptcha_site_key'] ?? ''); ?>"
                                    class="regular-text"
                                    autocomplete="off"
                                >
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="gatewatch-recaptcha-secret-key"><?php esc_html_e('Secret Key', 'gatewatch'); ?></label>
                            </th>
                            <td>
                                <input
                                    type="password"
                                    id="gatewatch-recaptcha-secret-key"
                                    name="gatewatch_settings[recaptcha_secret_key]"
                                    value=""
                                    class="regular-text"
                                    autocomplete="new-password"
                                    placeholder="<?php
                                        echo esc_attr(
                                            !empty($gatewatch_settings['recaptcha_secret_key'])
                                                ? __('Saved — leave blank to keep current key', 'gatewatch')
                                                : __('Enter your secret key', 'gatewatch')
                                        );
                                    ?>"
                                >
                            </td>
                        </tr>
                    </table>
                </div>
            <?php endif; ?>

            <?php submit_button(__('Save Settings', 'gatewatch')); ?>
        </form>
    </div>

    <style>
        .gatewatch-settings {
            max-width: 900px;
        }

        .gatewatch-card {
            background: #fff;
            border: 1px solid #dcdcde;
            border-radius: 8px;
            padding: 20px 24px;
            margin-top: 20px;
        }

        .gatewatch-card h2 {
            margin: 0 0 5px;
            padding: 0;
            font-size: 16px;
        }

        .gatewatch-card .description {
            margin: 8px 0 0;
        }

        .gatewatch-card .form-table {
            margin-top: 15px;
        }

        .gatewatch-card .form-table th {
            width: 200px;
            padding-left: 0;
        }

        .gatewatch-card .form-table td {
            padding-right: 0;
        }

        .gatewatch-number-control {
            display: flex;
            align-items: center;
        }

        .gatewatch-number-control input[type="number"] {
            width: 75px;
            height: 36px;
            min-height: 36px;
            text-align: center;
            padding: 0 5px;
            appearance: textfield;
            -moz-appearance: textfield;
            border-left: 0;
            border-right: 0;
            border-radius: 0;
            margin: 0 -1px;
        }

        .gatewatch-number-control input::-webkit-inner-spin-button,
        .gatewatch-number-control input::-webkit-outer-spin-button {
            appearance: none;
            -webkit-appearance: none;
            margin: 0;
        }

        .gatewatch-number-btn {
            width: 36px;
            height: 36px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #949494;
            background: #fff;
            color: #3c434a;
            font-size: 20px;
            line-height: 1;
            cursor: pointer;
            transition: all .15s ease;
            position: relative;
            z-index: 1;
        }

        .gatewatch-number-btn:hover {
            background: #f0f0f1;
            border-color: #8c8f94;
            color: #2271b1;
        }

        .gatewatch-number-btn:active {
            background: #e5e5e5;
        }

        .gatewatch-number-control span {
            padding-left: 8px;
        }
    </style>
    <?php
}
