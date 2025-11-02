<?php
// جلوگیری از دسترسی مستقیم
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// حذف جداول دیتابیس
global $wpdb;

$tables = [
    "{$wpdb->prefix}hmf_machinery_data",
    "{$wpdb->prefix}hmf_maintenance_logs",
    "{$wpdb->prefix}hmf_hse_checklists",
    "{$wpdb->prefix}hmf_certificates",
    "{$wpdb->prefix}hmf_telegram_logs",
    "{$wpdb->prefix}hmf_working_hours"
];

foreach ($tables as $table) {
    $wpdb->query("DROP TABLE IF EXISTS $table");
}

// حذف options
$options = [
    'hmf_telegram_bot_token',
    'hmf_telegram_chat_id',
    'hmf_daily_working_hours',
    'hmf_friday_working_hours',
    'hmf_oil_change_interval',
    'hmf_company_name',
    'hmf_company_logo',
    'hmf_alert_before_oil_change'
];

foreach ($options as $option) {
    delete_option($option);
}

// حذف cron jobs
wp_clear_scheduled_hook('hmf_daily_maintenance_check');
wp_clear_scheduled_hook('hmf_check_certificate_expiry');

// حذف post types و taxonomies
$posts = $wpdb->get_results(
    "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('machinery', 'certificate', 'checklist')"
);

foreach ($posts as $post) {
    wp_delete_post($post->ID, true);
}

// حذف upload files مربوط به پلاگین
$upload_dir = wp_upload_dir();
$plugin_upload_dir = $upload_dir['basedir'] . '/heavy-machinery-fleet';

if (file_exists($plugin_upload_dir)) {
    $files = glob($plugin_upload_dir . '/*');
    foreach ($files as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
    rmdir($plugin_upload_dir);
}