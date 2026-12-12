=== Gatewatch – Custom Login & Access Control ===
Contributors: patrick
Tags: custom login, login security, hide wp-login, login redirect, custom login page
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Tested up to: 7.2

Customize your login URL, branding, and role-based redirects for a cleaner login experience.

== Description ==

Gatewatch gives you more control over your WordPress login experience.

Replace the default WordPress login URL with a custom one, keep the standard login endpoints hidden from logged-out visitors, customize your login page, and configure role-based redirects.

No unnecessary complexity. Just a cleaner, more controlled login experience.

**Take control of your WordPress login.**

== Features ==

* **Custom Login URL** – Replace the default WordPress login URL with your own custom slug.
* **Hide Default Login** – Prevent logged-out visitors from accessing the default wp-login.php endpoint.
* **Protect WP Admin** – Restrict access to wp-admin for logged-out visitors while allowing necessary WordPress AJAX and admin-post requests.
* **Custom Login Page** – Use a dedicated frontend login page instead of the default WordPress login screen.
* **Custom Branding** – Add your own logo and control its maximum width.
* **Button Customization** – Customize login button colors, text colors, and hover states.
* **Role-Based Redirects** – Choose where users are sent after successfully logging in.
* **Simple Configuration** – Manage everything through the WordPress administration panel.

== Installation ==

1. Upload the `gatewatch` folder to the `/wp-content/plugins/` directory, or install the plugin through the WordPress Plugins screen.
2. Activate Gatewatch through the Plugins menu.
3. Navigate to Settings → Gatewatch.
4. Enable Gatewatch.
5. Configure your custom login URL.
6. Customize the login page under the Design tab.
7. Configure role redirects if needed.
8. Save your settings.

**Important:** Remember your custom login URL. Once Gatewatch is enabled, the default login endpoint will no longer be available to logged-out visitors.

== Frequently Asked Questions ==

= How do I access my WordPress login page? =

Visit the custom login URL configured in Gatewatch settings.

= Can I customize the login page? =

Yes. You can upload your own logo, adjust its maximum width, customize the login button text, and configure button and hover colors.

= Can I redirect users based on their roles? =

Yes. Gatewatch allows you to configure redirect destinations for supported user roles.

Available destinations include:

* WordPress Admin
* Homepage
* Published WordPress pages

= Does Gatewatch replace the default WordPress login page? =

Yes. Gatewatch provides a dedicated login page using your configured custom URL and restricts access to the default login endpoint.

= What happens if I enter an incorrect password? =

Gatewatch displays a login error on the custom login page without redirecting the user to the default WordPress login screen.

= Does Gatewatch require WooCommerce? =

No. Gatewatch works independently of WooCommerce.

== Screenshots ==

1. Gatewatch general settings.
2. Custom login page design settings.
3. Role-based redirect settings.
4. Custom frontend login page.

== Changelog ==

= 1.0.0 =
* Initial release.
* Custom WordPress login URL.
* Default login endpoint protection.
* Logged-out WP Admin access restriction.
* Custom frontend login page.
* Custom logo and login button styling.
* Role-based login redirects.
* CAPTCHA provider configuration settings.