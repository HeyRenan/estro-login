<?php
/**
 * Plugin Name:       Sutil Login
 * Plugin URI:        https://github.com/HeyRenan/sutil-login
 * Description:       Lightweight, zero-dependency WordPress login customizer with live preview, 3 layouts, WCAG auto-contrast, and security hygiene.
 * Version:           1.3.0
 * Requires at least: 6.7
 * Requires PHP:      8.1
 * Author:            Renan Cordeiro
 * Author URI:        https://github.com/HeyRenan
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sutil-login
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

define('SUTIL_LOGIN_VERSION', '1.3.0');
define('SUTIL_LOGIN_FILE', __FILE__);
define('SUTIL_LOGIN_DIR', plugin_dir_path(__FILE__));
define('SUTIL_LOGIN_URL', plugin_dir_url(__FILE__));
define('SUTIL_LOGIN_OPTION', 'sutil_login_settings');

require_once SUTIL_LOGIN_DIR . 'includes/Styles.php';
require_once SUTIL_LOGIN_DIR . 'includes/Options.php';
require_once SUTIL_LOGIN_DIR . 'includes/AdminPage.php';
require_once SUTIL_LOGIN_DIR . 'includes/LoginRenderer.php';

register_activation_hook(__FILE__, static function (): void {
    if (get_option(SUTIL_LOGIN_OPTION, null) === null) {
        add_option(SUTIL_LOGIN_OPTION, SutilLogin\Options::defaults(), '', false);
    }
});

(new SutilLogin\AdminPage())->register();
(new SutilLogin\LoginRenderer())->register();
