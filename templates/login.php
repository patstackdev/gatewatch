<?php
if (!defined('ABSPATH')) {
    exit;
}

$gatewatch_settings = get_option('gatewatch_settings', []);
$gatewatch_settings = is_array($gatewatch_settings) ? $gatewatch_settings : [];

$gatewatch_logo_id = absint($gatewatch_settings['logo'] ?? 0);

$gatewatch_logo_url = ($gatewatch_logo_id && wp_attachment_is_image($gatewatch_logo_id))
    ? wp_get_attachment_image_url($gatewatch_logo_id, 'full')
    : '';

$gatewatch_logo_width = min(1000, max(20, absint($gatewatch_settings['logo_width'] ?? 200)));

$gatewatch_button_text = $gatewatch_settings['button_text'] ?? 'Log In';
$gatewatch_button_text = is_scalar($gatewatch_button_text)
    ? (string) $gatewatch_button_text
    : 'Log In';

$gatewatch_button_bg = sanitize_hex_color($gatewatch_settings['button_bg'] ?? '') ?: '#2271b1';
$gatewatch_button_color = sanitize_hex_color($gatewatch_settings['button_text_color'] ?? '') ?: '#ffffff';
$gatewatch_button_hover_bg = sanitize_hex_color($gatewatch_settings['button_hover_bg'] ?? '') ?: '#135e96';
$gatewatch_button_hover_color = sanitize_hex_color($gatewatch_settings['button_hover_text'] ?? '') ?: '#ffffff';

// These GET parameters only control template display.
// The actual login POST request is nonce-verified in gatewatch_process_login().

$gatewatch_login_status = '';

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- GET parameter only controls the displayed login status; login POST is verified separately.
if (isset($_GET['login']) && is_string($_GET['login'])) {
    $gatewatch_login_status = sanitize_key(wp_unslash($_GET['login']));
}
// phpcs:enable WordPress.Security.NonceVerification.Recommended

$gatewatch_login_error = ($gatewatch_login_status === 'failed');

$gatewatch_redirect_input = '';

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- GET parameter only supplies a redirect destination; it is sanitized and validated below.
if (isset($_GET['redirect_to']) && is_string($_GET['redirect_to'])) {
    $gatewatch_redirect_input = esc_url_raw(wp_unslash($_GET['redirect_to']));
}
// phpcs:enable WordPress.Security.NonceVerification.Recommended

$gatewatch_redirect = $gatewatch_redirect_input !== ''
    ? wp_validate_redirect($gatewatch_redirect_input, '')
    : '';
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>
        <?php
        printf(
            /* translators: %s: Site name. */
            esc_html__('%s - Log In', 'gatewatch'),
            esc_html(get_bloginfo('name'))
        );
        ?>
    </title>

    <?php wp_head(); ?>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: #f5f5f5;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        .gatewatch {
            width: 100%;
            max-width: 400px;
            padding: 40px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, .06);
        }

        .gatewatch-logo {
            display: block;
            width: 100%;
            max-width: <?php echo esc_attr($gatewatch_logo_width); ?>px;
            height: auto;
            margin: 0 auto 30px;
        }

        .gatewatch-field {
            margin-bottom: 20px;
        }

        .gatewatch-field label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 600;
        }

        .gatewatch-field input {
            width: 100%;
            height: 46px;
            padding: 0 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            background: #fff;
            font: inherit;
        }

        .gatewatch-field input:focus {
            outline: none;
            border-color: #777;
        }

        .gatewatch-remember {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 24px;
            font-size: 14px;
        }

        .gatewatch-button {
            width: 100%;
            height: 48px;
            border: 0;
            border-radius: 6px;
            background: <?php echo esc_attr($gatewatch_button_bg); ?>;
            color: <?php echo esc_attr($gatewatch_button_color); ?>;
            font: inherit;
            font-weight: 600;
            cursor: pointer;
            transition: background .2s, color .2s;
        }

        .gatewatch-button:hover {
            background: <?php echo esc_attr($gatewatch_button_hover_bg); ?>;
            color: <?php echo esc_attr($gatewatch_button_hover_color); ?>;
        }

        .gatewatch-error {
            margin-bottom: 20px;
            padding: 12px;
            border-radius: 6px;
            background: #fce8e8;
            color: #b42318;
            font-size: 14px;
        }
    </style>
</head>

<body>
    <main class="gatewatch">

        <?php if ($gatewatch_logo_url) : ?>
            <img
                class="gatewatch-logo"
                src="<?php echo esc_url($gatewatch_logo_url); ?>"
                alt="<?php echo esc_attr(get_bloginfo('name')); ?>"
            >
        <?php endif; ?>

        <?php if ($gatewatch_login_error) : ?>
            <div class="gatewatch-error" role="alert">
                <?php esc_html_e('Incorrect username or password.', 'gatewatch'); ?>
            </div>
        <?php endif; ?>

        <form method="post" action="<?php echo esc_url(gatewatch_get_login_url()); ?>">

            <?php wp_nonce_field('gatewatch_login', 'gatewatch_nonce'); ?>

            <div class="gatewatch-field">
                <label for="gatewatch-username">
                    <?php esc_html_e('Username or Email', 'gatewatch'); ?>
                </label>

                <input
                    type="text"
                    id="gatewatch-username"
                    name="log"
                    autocomplete="username"
                    required
                    autofocus
                >
            </div>

            <div class="gatewatch-field">
                <label for="gatewatch-password">
                    <?php esc_html_e('Password', 'gatewatch'); ?>
                </label>

                <input
                    type="password"
                    id="gatewatch-password"
                    name="pwd"
                    autocomplete="current-password"
                    required
                >
            </div>

            <label class="gatewatch-remember">
                <input type="checkbox" name="rememberme" value="1">
                <?php esc_html_e('Remember Me', 'gatewatch'); ?>
            </label>

            <input
                type="hidden"
                name="redirect_to"
                value="<?php echo esc_attr($gatewatch_redirect); ?>"
            >

            <button type="submit" class="gatewatch-button">
                <?php echo esc_html($gatewatch_button_text); ?>
            </button>

        </form>
    </main>

    <?php wp_footer(); ?>

</body>
</html>
