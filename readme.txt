=== Gatewatch – Custom Admin Login Page ===
Contributors: patrick
Tags: custom login, login security, hide wp-login, login redirect, custom login page
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Tested up to: 7.2

Lock down your WordPress login by hiding default login and admin pages, using a custom login URL, and adding CAPTCHA protection.

For more information, documentation, and support, visit:
https://www.patrickcodes.com/plugins/gatewatch-login-wordpress

== Description ==

**Your WordPress login. Your rules.**

Gatewatch gives you more control over how users access your WordPress website, with an extra layer of security against unwanted access.

Replace the default WordPress login URL with a custom slug, hide the standard WordPress login and admin pages from unauthorized visitors, restrict access to standard login endpoints, customize your login page, and decide where users land after signing in.

Whether you're looking to improve login security, keep the usual WordPress login and admin pages out of sight, or create a cleaner login experience, Gatewatch keeps things simple.

**Less default. More control.**

== Features ==

* **Custom Login URL** – Replace the default WordPress login URL with your own custom slug.
* **Hide Default Login** – Restrict access to the standard `wp-login.php` endpoint for logged-out visitors.
* **WP Admin Protection** – Restrict access to the WordPress admin area for logged-out visitors while allowing necessary AJAX and admin-post requests.
* **Custom Login Page** – Replace the standard WordPress login screen with a dedicated frontend login page.
* **Custom Branding** – Upload your own logo and control its maximum width.
* **Login Button Styling** – Customize button backgrounds, text colors, and hover states.
* **Role-Based Redirects** – Choose where users are redirected after successfully logging in.
* **Simple Settings** – Configure everything from one place in your WordPress dashboard.

== Installation ==

1. Upload the `gatewatch` folder to the `/wp-content/plugins/` directory, or install Gatewatch through the WordPress Plugins screen.
2. Activate Gatewatch through the **Plugins** menu.
3. Navigate to **Settings → Gatewatch**.
4. Enable Gatewatch and configure your custom login URL.
5. Customize your login page under the **Design** tab.
6. Configure role-based redirects under the **Redirects** tab.
7. Save your settings.

**Important:** Remember your custom login URL. Once Gatewatch is enabled, the default login endpoint will no longer be available to logged-out visitors.

== Frequently Asked Questions ==

= How do I access my WordPress login page? =

Visit the custom login URL configured in Gatewatch settings.

= Can I customize the login page? =

Yes. You can upload your own logo, adjust its maximum width, customize the login button text, and change button and hover colors.

= Can I redirect users based on their roles? =

Yes. Gatewatch allows you to configure redirect destinations for supported user roles.

Available destinations include:

* WordPress Admin
* Homepage
* Published WordPress pages

= Does Gatewatch replace the default WordPress login page? =

Yes. Gatewatch provides a dedicated login page at your configured custom URL and restricts access to the default login endpoint.

= What happens if I enter an incorrect password? =

Gatewatch displays a login error on your custom login page instead of sending users back to the default WordPress login screen.

= Does Gatewatch require WooCommerce? =

No. Gatewatch works independently of WooCommerce.

== Screenshots ==

1. General settings.
2. Login page design settings.
3. Role-based redirect settings.
4. Captcha settings.
5. Custom frontend login page.

== Translations ==

Gatewatch includes translations for the following languages:

- German
- Spanish
- French
- Italian
- Portuguese (Brazil)
- Dutch
- Russian
- Japanese
- Chinese (Simplified)
- Korean
- Arabic
- Hindi
- Polish
- Turkish
- Indonesian
- Thai

**Translation note:** These translations were generated with the assistance of AI. They may not be perfect, so feedback and corrections from native speakers are welcome.

== Changelog ==

= 1.0.0 =
* Initial release.
* Added custom WordPress login URLs.
* Added protection for the default login endpoint.
* Added logged-out WP Admin access restrictions.
* Added a custom frontend login page.
* Added custom logo and login button styling.
* Added role-based login redirects.
* Added CAPTCHA provider configuration settings.