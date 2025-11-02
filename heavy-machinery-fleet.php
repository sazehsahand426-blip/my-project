<?php
/**
 * Plugin Name: مدیریت ناوگان ماشین آلات سنگین
 * Plugin URI: https://example.com/heavy-machinery-fleet
 * Description: پلاگین جامع مدیریت ناوگان ماشین آلات سنگین با قابلیت‌های پیشرفته
 * Version: 1.0.0
 * Author: Your Name
 * Text Domain: hmf
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

// جلوگیری از دسترسی مستقیم
if (!defined('ABSPATH')) {
    exit;
}

// تعریف ثابت‌ها
define('HMF_PLUGIN_URL', plugin_dir_url(__FILE__));
define('HMF_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('HMF_PLUGIN_VERSION', '1.0.0');
define('HMF_PLUGIN_BASENAME', plugin_basename(__FILE__));

// بررسی وجود المنتور
if (!defined('ELEMENTOR_VERSION')) {
    add_action('admin_notices', function() {
        ?>
        <div class="notice notice-warning is-dismissible">
            <p>پلاگین مدیریت ناوگان ماشین آلات برای عملکرد کامل نیاز به پلاگین المنتور دارد.</p>
        </div>
        <?php
    });
}

// بارگذاری فایل‌های اصلی
$required_files = [
    'includes/class-core.php',
    'includes/class-database.php',
    'includes/class-machinery.php',
    'includes/class-maintenance.php',
    'includes/class-hse.php',
    'includes/class-telegram-bot.php',
    'includes/class-reports.php',
    'includes/class-settings.php',
    'includes/class-jalali-date.php',
    'includes/class-cache.php',
    'includes/class-security.php',
    'includes/class-barcode.php',
    'includes/elementor/class-elementor-widgets.php'
];

foreach ($required_files as $file) {
    if (file_exists(HMF_PLUGIN_DIR . $file)) {
        require_once HMF_PLUGIN_DIR . $file;
    }
}

// راه‌اندازی پلاگین
function hmf_initialize_plugin() {
    $hmf_core = HMF_Core::get_instance();
    $hmf_core->init();
}
add_action('plugins_loaded', 'hmf_initialize_plugin');

// فعال‌سازی پلاگین
register_activation_hook(__FILE__, 'hmf_activate_plugin');
function hmf_activate_plugin() {
    // ایجاد جداول دیتابیس
    HMF_Database::create_tables();
    
    // تنظیمات پیش‌فرض
    HMF_Settings::set_default_options();
    
    // بازنویسی permalink
    flush_rewrite_rules();
    
    // ریدایرکت به صفحه تنظیمات پس از فعال‌سازی
    set_transient('hmf_activation_redirect', true, 30);
}

// غیرفعال‌سازی پلاگین
register_deactivation_hook(__FILE__, 'hmf_deactivate_plugin');
function hmf_deactivate_plugin() {
    flush_rewrite_rules();
    wp_clear_scheduled_hook('hmf_daily_maintenance_check');
}

// ریدایرکت پس از فعال‌سازی
add_action('admin_init', 'hmf_activation_redirect');
function hmf_activation_redirect() {
    if (!get_transient('hmf_activation_redirect')) {
        return;
    }
    
    delete_transient('hmf_activation_redirect');
    
    if (is_network_admin() || isset($_GET['activate-multi'])) {
        return;
    }
    
    wp_safe_redirect(admin_url('admin.php?page=hmf-settings'));
    exit;
}

// بارگذاری فایل ترجمه
add_action('init', 'hmf_load_textdomain');
function hmf_load_textdomain() {
    load_plugin_textdomain('hmf', false, dirname(HMF_PLUGIN_BASENAME) . '/languages');
}