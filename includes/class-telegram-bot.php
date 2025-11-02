<?php

class HMF_Telegram_Bot {
    
    private $bot_token;
    private $chat_id;
    private $enabled;
    
    public function __construct() {
        $this->bot_token = get_option('hmf_telegram_bot_token');
        $this->chat_id = get_option('hmf_telegram_chat_id');
        $this->enabled = !empty($this->bot_token) && !empty($this->chat_id);
        
        add_action('wp_ajax_hmf_test_telegram', array($this, 'ajax_test_telegram'));
        add_action('hmf_send_telegram_alert', array($this, 'send_alert'), 10, 3);
    }
    
    public function send_alert($machinery_id, $alert_type, $data = array()) {
        if (!$this->enabled) {
            $this->log_alert($machinery_id, $alert_type, 'تلگرام غیرفعال است', 'failed');
            return false;
        }
        
        $message = $this->format_message($machinery_id, $alert_type, $data);
        $photo_url = $this->get_machinery_photo($machinery_id);
        
        $success = false;
        
        if ($photo_url) {
            $success = $this->send_photo($photo_url, $message);
        } else {
            $success = $this->send_message($message);
        }
        
        // ثبت در لاگ
        $this->log_alert($machinery_id, $alert_type, $message, $success ? 'sent' : 'failed');
        
        return $success;
    }
    
    private function format_message($machinery_id, $alert_type, $data) {
        $machinery_name = get_the_title($machinery_id);
        $machinery_data = HMF_Database::get_machinery_data($machinery_id);
        $project = $machinery_data['current_project'] ?? 'نامشخص';
        
        $message = "";
        
        switch ($alert_type) {
            case 'oil_change_soon':
                $message = "🛢️ هشدار تعویض روغن\n\n";
                $message .= "دستگاه: {$machinery_name}\n";
                $message .= "پروژه: {$project}\n";
                $message .= "ساعت کارکرد از آخرین تعویض: {$data['total_hours']} ساعت\n";
                $message .= "ساعت باقیمانده: {$data['remaining_hours']} ساعت\n";
                $message .= "وضعیت: ⚠️ نزدیک به موعد تعویض\n\n";
                $message .= "لطفاً برای تعویض روغن برنامه‌ریزی کنید.";
                break;
                
            case 'oil_change_overdue':
                $message = "🚨 هشدار فوری تعویض روغن\n\n";
                $message .= "دستگاه: {$machinery_name}\n";
                $message .= "پروژه: {$project}\n";
                $message .= "ساعت کارکرد از آخرین تعویض: {$data['total_hours']} ساعت\n";
                $message .= "تأخیر: " . abs($data['remaining_hours']) . " ساعت\n";
                $message .= "وضعیت: 🔴 گذشته از موعد تعویض\n\n";
                $message .= "لطفاً فوراً برای تعویض روغن اقدام نمایید.";
                break;
                
            case 'certificate_expiry':
                $message = "📄 هشدار انقضای گواهینامه\n\n";
                $message .= "دستگاه: {$machinery_name}\n";
                $message .= "پروژه: {$project}\n";
                $message .= "نوع مدرک: {$data['certificate_type']}\n";
                $message .= "شماره: {$data['certificate_number']}\n";
                $message .= "تاریخ انقضا: {$this->format_date($data['expiry_date'])}\n";
                $message .= "روزهای باقیمانده: {$data['remaining_days']} روز\n\n";
                $message .= "لطفاً برای تمدید اقدام نمایید.";
                break;
                
            case 'maintenance_required':
                $message = "🔧 هشدار تعمیر و نگهداری\n\n";
                $message .= "دستگاه: {$machinery_name}\n";
                $message .= "پروژه: {$project}\n";
                $message .= "نوع تعمیر: {$data['maintenance_type']}\n";
                $message .= "توضیحات: {$data['description']}\n";
                $message .= "اولویت: {$data['priority']}\n\n";
                $message .= "لطفاً برای سرویس دستگاه برنامه‌ریزی کنید.";
                break;
                
            case 'fuel_consumption_alert':
                $message = "⛽ هشدار مصرف سوخت\n\n";
                $message .= "دستگاه: {$machinery_name}\n";
                $message .= "پروژه: {$project}\n";
                $message .= "مصرف فعلی: {$data['current_consumption']} لیتر/ساعت\n";
                $message .= "میانگین نرمال: {$data['normal_consumption']} لیتر/ساعت\n";
                $message .= "انحراف: {$data['deviation']}%\n\n";
                $message .= "لطفاً دستگاه را بررسی نمایید.";
                break;
                
            case 'safety_alert':
                $message = "🚨 هشدار ایمنی\n\n";
                $message .= "دستگاه: {$machinery_name}\n";
                $message .= "پروژه: {$project}\n";
                $message .= "موضوع: {$data['subject']}\n";
                $message .= "توضیحات: {$data['description']}\n";
                $message .= "سطح خطر: {$data['risk_level']}\n\n";
                $message .= "لطفاً فوراً اقدامات لازم را انجام دهید.";
                break;
                
            default:
                $message = "📢 اعلان سیستم\n\n";
                $message .= "دستگاه: {$machinery_name}\n";
                $message .= "پروژه: {$project}\n";
                $message .= "پیام: {$data['message']}\n";
                break;
        }
        
        // اضافه کردن تاریخ و ساعت
        $jalali_date = new HMF_Jalali_Date();
        $current_time = $jalali_date->get_current_jalali_datetime();
        $message .= "\n\n⏰ " . $current_time;
        
        return $message;
    }
    
    private function send_message($message) {
        $url = "https://api.telegram.org/bot{$this->bot_token}/sendMessage";
        
        $response = wp_remote_post($url, array(
            'timeout' => 30,
            'body' => array(
                'chat_id' => $this->chat_id,
                'text' => $message,
                'parse_mode' => 'HTML'
            )
        ));
        
        if (is_wp_error($response)) {
            error_log('Telegram API Error: ' . $response->get_error_message());
            return false;
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
        return $body['ok'] ?? false;
    }
    
    private function send_photo($photo_url, $caption = '') {
        $url = "https://api.telegram.org/bot{$this->bot_token}/sendPhoto";
        
        $response = wp_remote_post($url, array(
            'timeout' => 30,
            'body' => array(
                'chat_id' => $this->chat_id,
                'photo' => $photo_url,
                'caption' => $caption,
                'parse_mode' => 'HTML'
            )
        ));
        
        if (is_wp_error($response)) {
            error_log('Telegram Photo API Error: ' . $response->get_error_message());
            return false;
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
        return $body['ok'] ?? false;
    }
    
    private function get_machinery_photo($machinery_id) {
        $thumbnail_id = get_post_thumbnail_id($machinery_id);
        
        if ($thumbnail_id) {
            $image_url = wp_get_attachment_image_url($thumbnail_id, 'medium');
            return $image_url;
        }
        
        // اگر تصویر اصلی موجود نبود، از گالری استفاده کن
        $gallery_images = get_post_meta($machinery_id, 'machinery_gallery', true);
        if ($gallery_images) {
            $image_ids = explode(',', $gallery_images);
            $first_image_id = $image_ids[0];
            $image_url = wp_get_attachment_image_url($first_image_id, 'medium');
            return $image_url;
        }
        
        return false;
    }
    
    private function log_alert($machinery_id, $alert_type, $message, $status) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_telegram_logs';
        
        $data = array(
            'machinery_id' => $machinery_id,
            'alert_type' => $alert_type,
            'message' => $message,
            'sent_to' => $this->chat_id,
            'status' => $status,
            'sent_at' => current_time('mysql')
        );
        
        if ($status === 'failed') {
            $data['error_message'] = 'ارسال ناموفق';
        }
        
        $wpdb->insert($table_name, $data);
    }
    
    private function format_date($date) {
        if (empty($date)) {
            return 'نامشخص';
        }
        
        $jalali_date = new HMF_Jalali_Date();
        return $jalali_date->gregorian_to_jalali($date);
    }
    
    public function ajax_test_telegram() {
        if (!wp_verify_nonce($_POST['nonce'], 'hmf_ajax_nonce') || !current_user_can('manage_options')) {
            wp_send_json_error('دسترسی غیرمجاز');
        }
        
        $test_message = "🧪 تست اتصال ربات تلگرام\n\n";
        $test_message .= "این یک پیام تست از سیستم مدیریت ناوگان ماشین آلات است.\n";
        $test_message .= "زمان تست: " . (new HMF_Jalali_Date())->get_current_jalali_datetime() . "\n\n";
        $test_message .= "✅ اگر این پیام را دریافت می‌کنید، اتصال تلگرام به درستی کار می‌کند.";
        
        $success = $this->send_message($test_message);
        
        if ($success) {
            wp_send_json_success('پیام تست با موفقیت ارسال شد');
        } else {
            wp_send_json_error('خطا در ارسال پیام تست. لطفاً تنظیمات را بررسی کنید.');
        }
    }
    
    public function get_alert_stats($days = 7) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_telegram_logs';
        $start_date = date('Y-m-d', strtotime("-$days days"));
        
        $query = $wpdb->prepare(
            "SELECT 
                alert_type,
                COUNT(*) as total,
                SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as successful,
                SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
             FROM $table_name 
             WHERE sent_at >= %s 
             GROUP BY alert_type 
             ORDER BY total DESC",
            $start_date
        );
        
        $stats = $wpdb->get_results($query, ARRAY_A);
        
        $total_stats = array(
            'total' => 0,
            'successful' => 0,
            'failed' => 0
        );
        
        foreach ($stats as &$stat) {
            $total_stats['total'] += $stat['total'];
            $total_stats['successful'] += $stat['successful'];
            $total_stats['failed'] += $stat['failed'];
            
            $stat['success_rate'] = $stat['total'] > 0 ? 
                round(($stat['successful'] / $stat['total']) * 100, 1) : 0;
        }
        
        $total_stats['success_rate'] = $total_stats['total'] > 0 ? 
            round(($total_stats['successful'] / $total_stats['total']) * 100, 1) : 0;
        
        return array(
            'by_type' => $stats,
            'total' => $total_stats
        );
    }
    
    public function send_daily_report() {
        if (!$this->enabled) {
            return false;
        }
        
        $report_data = $this->generate_daily_report_data();
        $message = $this->format_daily_report($report_data);
        
        return $this->send_message($message);
    }
    
    private function generate_daily_report_data() {
        global $wpdb;
        
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        
        // آمار دستگاه‌ها
        $machinery_stats = $wpdb->get_row("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END) as maintenance,
                SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive
            FROM {$wpdb->prefix}hmf_machinery_data
        ", ARRAY_A);
        
        // هشدارهای فعال
        $active_alerts = $wpdb->get_var($wpdb->prepare("
            SELECT COUNT(*) 
            FROM {$wpdb->prefix}hmf_telegram_logs 
            WHERE DATE(sent_at) = %s AND alert_type IN ('oil_change_overdue', 'safety_alert', 'critical')
        ", $today));
        
        // چک‌لیست‌های امروز
        $today_checklists = $wpdb->get_var($wpdb->prepare("
            SELECT COUNT(*) 
            FROM {$wpdb->prefix}hmf_hse_checklists 
            WHERE checklist_date = %s
        ", $today));
        
        // گواهینامه‌های منقضی
        $expired_certificates = $wpdb->get_var("
            SELECT COUNT(*) 
            FROM {$wpdb->prefix}hmf_certificates 
            WHERE expiry_date <= CURDATE() AND status = 'active'
        ");
        
        return array(
            'machinery' => $machinery_stats,
            'active_alerts' => $active_alerts,
            'today_checklists' => $today_checklists,
            'expired_certificates' => $expired_certificates,
            'report_date' => $today
        );
    }
    
    private function format_daily_report($data) {
        $jalali_date = new HMF_Jalali_Date();
        $report_date = $jalali_date->gregorian_to_jalali($data['report_date']);
        
        $message = "📊 گزارش روزانه ناوگان\n\n";
        $message .= "📅 تاریخ: {$report_date}\n\n";
        
        $message .= "🚜 آمار دستگاه‌ها:\n";
        $message .= "   • کل دستگاه‌ها: {$data['machinery']['total']}\n";
        $message .= "   • فعال: {$data['machinery']['active']}\n";
        $message .= "   • در حال تعمیر: {$data['machinery']['maintenance']}\n";
        $message .= "   • غیرفعال: {$data['machinery']['inactive']}\n\n";
        
        $message .= "⚠️ هشدارهای فعال: {$data['active_alerts']}\n";
        $message .= "📋 چک‌لیست‌های امروز: {$data['today_checklists']}\n";
        $message .= "📄 گواهینامه‌های منقضی: {$data['expired_certificates']}\n\n";
        
        if ($data['active_alerts'] > 0 || $data['expired_certificates'] > 0) {
            $message .= "🔔 نیاز به توجه فوری!\n";
        } else {
            $message .= "✅ همه چیز در وضعیت مطلوب است.\n";
        }
        
        $message .= "\n⏰ " . $jalali_date->get_current_jalali_datetime();
        
        return $message;
    }
    
    public function is_enabled() {
        return $this->enabled;
    }
    
    public function get_bot_info() {
        if (!$this->enabled) {
            return false;
        }
        
        $url = "https://api.telegram.org/bot{$this->bot_token}/getMe";
        $response = wp_remote_get($url);
        
        if (is_wp_error($response)) {
            return false;
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        if ($body['ok'] ?? false) {
            return $body['result'];
        }
        
        return false;
    }
}