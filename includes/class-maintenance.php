<?php

class HMF_Maintenance_Calculator {
    
    private $oil_change_interval = 115; // ساعت
    
    public function __construct() {
        $this->oil_change_interval = get_option('hmf_oil_change_interval', 115);
    }
    
    public function calculate_working_hours($machinery_id, $start_date, $end_date) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_working_hours';
        
        $query = $wpdb->prepare(
            "SELECT SUM(daily_hours) as total_hours 
             FROM $table_name 
             WHERE machinery_id = %d AND work_date BETWEEN %s AND %s",
            $machinery_id,
            $start_date,
            $end_date
        );
        
        $result = $wpdb->get_var($query);
        return $result ? floatval($result) : 0;
    }
    
    public function calculate_jalali_working_hours($machinery_id, $start_jalali, $end_jalali) {
        $jalali_date = new HMF_Jalali_Date();
        
        $total_hours = 0;
        $current_date = $start_jalali;
        
        while ($jalali_date->compare_dates($current_date, $end_jalali) <= 0) {
            $day_of_week = $jalali_date->get_day_of_week($current_date);
            $daily_hours = ($day_of_week == 6) ? 6 : 8; // جمعه 6 ساعت، سایر روزها 8 ساعت
            
            // بررسی وجود رکورد برای این تاریخ
            $gregorian_date = $jalali_date->jalali_to_gregorian($current_date);
            $existing_hours = $this->get_daily_working_hours($machinery_id, $gregorian_date);
            
            if ($existing_hours > 0) {
                $daily_hours = min($daily_hours, $existing_hours);
            }
            
            $total_hours += $daily_hours;
            $current_date = $jalali_date->add_days($current_date, 1);
        }
        
        return $total_hours;
    }
    
    public function check_oil_change_alert($machinery_id) {
        $machinery_data = HMF_Database::get_machinery_data($machinery_id);
        
        if (empty($machinery_data['last_oil_change_date'])) {
            return array(
                'total_hours' => 0,
                'remaining_hours' => $this->oil_change_interval,
                'percentage' => 0,
                'alert_level' => 'none'
            );
        }
        
        $last_change_date = $machinery_data['last_oil_change_date'];
        $current_date = date('Y-m-d');
        
        // محاسبه ساعت کارکرد از آخرین تعویض
        $total_hours = $this->calculate_working_hours($machinery_id, $last_change_date, $current_date);
        $remaining_hours = $this->oil_change_interval - $total_hours;
        $percentage = ($total_hours / $this->oil_change_interval) * 100;
        
        // تعیین سطح هشدار
        $alert_level = 'none';
        if ($remaining_hours <= 0) {
            $alert_level = 'critical';
        } elseif ($remaining_hours <= 24) {
            $alert_level = 'high';
        } elseif ($remaining_hours <= 72) {
            $alert_level = 'medium';
        }
        
        // ارسال هشدار اگر لازم باشد
        if ($alert_level !== 'none') {
            $this->send_oil_change_alert($machinery_id, $alert_level, $remaining_hours);
        }
        
        return array(
            'total_hours' => $total_hours,
            'remaining_hours' => $remaining_hours,
            'percentage' => $percentage,
            'alert_level' => $alert_level
        );
    }
    
    private function send_oil_change_alert($machinery_id, $alert_level, $remaining_hours) {
        $telegram_bot = new HMF_Telegram_Bot();
        $machinery_data = HMF_Database::get_machinery_data($machinery_id);
        $machinery_name = get_the_title($machinery_id);
        
        $alert_types = array(
            'critical' => array(
                'message' => "🚨 هشدار فوری تعویض روغن\n\nدستگاه {$machinery_name} از موعد تعویض روغن گذشته است!\nساعت کارکرد از آخرین تعویض: {$machinery_data['total_working_hours']} ساعت\nلطفاً فوراً اقدام کنید.",
                'priority' => 'high'
            ),
            'high' => array(
                'message' => "⚠️ هشدار تعویض روغن\n\nدستگاه {$machinery_name} کمتر از 24 ساعت تا تعویض روغن فرصت دارد.\nساعت باقیمانده: {$remaining_hours} ساعت\nلطفاً برنامه‌ریزی لازم را انجام دهید.",
                'priority' => 'medium'
            ),
            'medium' => array(
                'message' => "📢 یادآوری تعویض روغن\n\nدستگاه {$machinery_name} کمتر از 72 ساعت تا تعویض روغن فرصت دارد.\nساعت باقیمانده: {$remaining_hours} ساعت",
                'priority' => 'low'
            )
        );
        
        if (isset($alert_types[$alert_level])) {
            $alert_data = $alert_types[$alert_level];
            $telegram_bot->send_alert($machinery_id, 'oil_change', $alert_data);
        }
    }
    
    public function log_oil_change($machinery_id, $change_date = null) {
        if (!$change_date) {
            $change_date = date('Y-m-d');
        }
        
        $machinery_data = HMF_Database::get_machinery_data($machinery_id);
        $working_hours_before = $machinery_data['total_working_hours'] ?? 0;
        
        // ثبت لاگ تعویض روغن
        $maintenance_data = array(
            'machinery_id' => $machinery_id,
            'maintenance_type' => 'oil_change',
            'description' => 'تعویض روغن موتور',
            'performed_date' => $change_date,
            'working_hours_before' => $working_hours_before
        );
        
        HMF_Database::log_maintenance($maintenance_data);
        
        // به‌روزرسانی تاریخ آخرین تعویض روغن
        HMF_Database::update_machinery_data($machinery_id, array(
            'last_oil_change_date' => $change_date
        ));
        
        // پاکسازی هشدارها
        $this->clear_oil_change_alerts($machinery_id);
        
        return true;
    }
    
    private function clear_oil_change_alerts($machinery_id) {
        // این متد می‌تواند برای پاکسازی هشدارهای نمایش داده شده استفاده شود
        // در پیاده‌سازی واقعی، ممکن است نیاز به به‌روزرسانی وضعیت در دیتابیس باشد
    }
    
    public function calculate_fuel_efficiency($machinery_id, $period_days = 30) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_working_hours';
        $start_date = date('Y-m-d', strtotime("-$period_days days"));
        
        $query = $wpdb->prepare(
            "SELECT 
                SUM(daily_hours) as total_hours,
                SUM(fuel_consumption) as total_fuel,
                AVG(fuel_consumption) as avg_daily_fuel,
                AVG(fuel_consumption / NULLIF(daily_hours, 0)) as efficiency
             FROM $table_name 
             WHERE machinery_id = %d AND work_date >= %s AND fuel_consumption > 0",
            $machinery_id,
            $start_date
        );
        
        $result = $wpdb->get_row($query, ARRAY_A);
        
        if (!$result || !$result['total_hours']) {
            return array(
                'efficiency' => 0,
                'total_fuel' => 0,
                'total_hours' => 0,
                'avg_daily_fuel' => 0,
                'rating' => 'N/A'
            );
        }
        
        $efficiency = $result['efficiency'] ? round($result['efficiency'], 2) : 0;
        $rating = $this->get_fuel_efficiency_rating($efficiency);
        
        return array(
            'efficiency' => $efficiency,
            'total_fuel' => round($result['total_fuel'], 2),
            'total_hours' => round($result['total_hours'], 2),
            'avg_daily_fuel' => round($result['avg_daily_fuel'], 2),
            'rating' => $rating
        );
    }
    
    private function get_fuel_efficiency_rating($efficiency) {
        // این مقادیر باید بر اساس مشخصات فنی هر دستگاه تنظیم شوند
        if ($efficiency <= 5) {
            return 'عالی';
        } elseif ($efficiency <= 8) {
            return 'خوب';
        } elseif ($efficiency <= 12) {
            return 'متوسط';
        } else {
            return 'ضعیف';
        }
    }
    
    public function get_maintenance_schedule($machinery_id) {
        $schedule = array(
            'daily' => array(
                'title' => 'بررسی‌های روزانه',
                'items' => array(
                    'بررسی سطح روغن موتور',
                    'بررسی سطح مایع خنک‌کننده',
                    'بررسی فشار باد لاستیک‌ها',
                    'بررسی سیستم ترمز'
                )
            ),
            'weekly' => array(
                'title' => 'بررسی‌های هفتگی',
                'items' => array(
                    'بررسی سیستم هیدرولیک',
                    'بررسی اتصالات و بست‌ها',
                    'تمیزکاری دستگاه'
                )
            ),
            'monthly' => array(
                'title' => 'بررسی‌های ماهانه',
                'items' => array(
                    'تعویض فیلترهای هوا',
                    'بررسی سیستم الکتریکی',
                    'گریس‌کاری اتصالات'
                )
            )
        );
        
        return $schedule;
    }
    
    public function daily_maintenance_check() {
        global $wpdb;
        
        // دریافت تمام دستگاه‌های فعال
        $table_name = $wpdb->prefix . 'hmf_machinery_data';
        $query = "SELECT machinery_id FROM $table_name WHERE status = 'active'";
        $machinery_ids = $wpdb->get_col($query);
        
        foreach ($machinery_ids as $machinery_id) {
            // بررسی تعویض روغن
            $this->check_oil_change_alert($machinery_id);
            
            // بررسی گواهینامه‌ها
            $this->check_certificate_expiry($machinery_id);
            
            // بررسی سلامت دستگاه
            $this->update_health_score($machinery_id);
        }
    }
    
    private function check_certificate_expiry($machinery_id) {
        $hse_manager = new HMF_HSE_Manager();
        $expiring_certificates = $hse_manager->get_expiring_certificates($machinery_id, 7); // 7 روز آینده
        
        if (!empty($expiring_certificates)) {
            $telegram_bot = new HMF_Telegram_Bot();
            
            foreach ($expiring_certificates as $certificate) {
                $telegram_bot->send_alert($machinery_id, 'certificate_expiry', $certificate);
            }
        }
    }
    
    private function update_health_score($machinery_id) {
        $machinery_data = HMF_Database::get_machinery_data($machinery_id);
        
        $base_score = 100;
        
        // کسر بر اساس ساعت کارکرد از آخرین تعویض روغن
        $oil_change_data = $this->check_oil_change_alert($machinery_id);
        if ($oil_change_data['alert_level'] === 'critical') {
            $base_score -= 30;
        } elseif ($oil_change_data['alert_level'] === 'high') {
            $base_score -= 15;
        } elseif ($oil_change_data['alert_level'] === 'medium') {
            $base_score -= 5;
        }
        
        // کسر بر اساس تعداد تعمیرات اخیر
        $recent_maintenance = $this->get_recent_maintenance_count($machinery_id);
        if ($recent_maintenance > 3) {
            $base_score -= 20;
        } elseif ($recent_maintenance > 1) {
            $base_score -= 10;
        }
        
        // کسر بر اساس گواهینامه‌های منقضی
        $expired_certificates = $this->get_expired_certificates_count($machinery_id);
        if ($expired_certificates > 0) {
            $base_score -= 25;
        }
        
        $health_score = max(0, min(100, $base_score));
        
        // به‌روزرسانی امتیاز سلامت
        HMF_Database::update_machinery_data($machinery_id, array(
            'health_percentage' => $health_score
        ));
        
        return $health_score;
    }
    
    private function get_recent_maintenance_count($machinery_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_maintenance_logs';
        $query = $wpdb->prepare(
            "SELECT COUNT(*) 
             FROM $table_name 
             WHERE machinery_id = %d AND performed_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)",
            $machinery_id
        );
        
        return $wpdb->get_var($query) ?: 0;
    }
    
    private function get_expired_certificates_count($machinery_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_certificates';
        $query = $wpdb->prepare(
            "SELECT COUNT(*) 
             FROM $table_name 
             WHERE machinery_id = %d AND expiry_date <= NOW() AND status = 'active'",
            $machinery_id
        );
        
        return $wpdb->get_var($query) ?: 0;
    }
    
    private function get_daily_working_hours($machinery_id, $date) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_working_hours';
        $query = $wpdb->prepare(
            "SELECT daily_hours 
             FROM $table_name 
             WHERE machinery_id = %d AND work_date = %s",
            $machinery_id,
            $date
        );
        
        $result = $wpdb->get_var($query);
        return $result ? floatval($result) : 0;
    }
    
    public function add_working_hours($machinery_id, $date, $hours, $fuel_consumption = null, $project_id = null, $operator_id = null, $notes = '') {
        $data = array(
            'machinery_id' => $machinery_id,
            'work_date' => $date,
            'daily_hours' => $hours,
            'fuel_consumption' => $fuel_consumption,
            'project_id' => $project_id,
            'operator_id' => $operator_id,
            'notes' => $notes
        );
        
        $result = HMF_Database::add_working_hours($data);
        
        if ($result) {
            // به‌روزرسانی کارکرد کل دستگاه
            $this->update_total_working_hours($machinery_id);
        }
        
        return $result;
    }
    
    private function update_total_working_hours($machinery_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_working_hours';
        $query = $wpdb->prepare(
            "SELECT SUM(daily_hours) as total_hours 
             FROM $table_name 
             WHERE machinery_id = %d",
            $machinery_id
        );
        
        $total_hours = $wpdb->get_var($query) ?: 0;
        
        HMF_Database::update_machinery_data($machinery_id, array(
            'total_working_hours' => $total_hours
        ));
    }
    
    public function get_performance_report($machinery_id, $start_date, $end_date) {
        $working_hours = $this->calculate_working_hours($machinery_id, $start_date, $end_date);
        $fuel_data = $this->calculate_fuel_efficiency_by_date($machinery_id, $start_date, $end_date);
        $maintenance_data = $this->get_maintenance_in_period($machinery_id, $start_date, $end_date);
        
        return array(
            'period' => array(
                'start_date' => $start_date,
                'end_date' => $end_date,
                'days' => $this->get_date_difference($start_date, $end_date)
            ),
            'working_hours' => $working_hours,
            'fuel_efficiency' => $fuel_data,
            'maintenance' => $maintenance_data,
            'availability_rate' => $this->calculate_availability_rate($machinery_id, $start_date, $end_date)
        );
    }
    
    private function calculate_fuel_efficiency_by_date($machinery_id, $start_date, $end_date) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_working_hours';
        $query = $wpdb->prepare(
            "SELECT 
                SUM(daily_hours) as total_hours,
                SUM(fuel_consumption) as total_fuel
             FROM $table_name 
             WHERE machinery_id = %d AND work_date BETWEEN %s AND %s AND fuel_consumption > 0",
            $machinery_id,
            $start_date,
            $end_date
        );
        
        $result = $wpdb->get_row($query, ARRAY_A);
        
        if (!$result || !$result['total_hours']) {
            return array('efficiency' => 0, 'total_fuel' => 0);
        }
        
        $efficiency = $result['total_fuel'] / $result['total_hours'];
        
        return array(
            'efficiency' => round($efficiency, 2),
            'total_fuel' => round($result['total_fuel'], 2),
            'total_hours' => round($result['total_hours'], 2)
        );
    }
    
    private function get_maintenance_in_period($machinery_id, $start_date, $end_date) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_maintenance_logs';
        $query = $wpdb->prepare(
            "SELECT maintenance_type, COUNT(*) as count, SUM(cost) as total_cost 
             FROM $table_name 
             WHERE machinery_id = %d AND performed_date BETWEEN %s AND %s 
             GROUP BY maintenance_type",
            $machinery_id,
            $start_date,
            $end_date
        );
        
        return $wpdb->get_results($query, ARRAY_A);
    }
    
    private function calculate_availability_rate($machinery_id, $start_date, $end_date) {
        $total_days = $this->get_date_difference($start_date, $end_date);
        $working_days = $this->get_working_days_count($machinery_id, $start_date, $end_date);
        
        if ($total_days == 0) {
            return 100;
        }
        
        return round(($working_days / $total_days) * 100, 2);
    }
    
    private function get_date_difference($start_date, $end_date) {
        $start = new DateTime($start_date);
        $end = new DateTime($end_date);
        return $end->diff($start)->days + 1;
    }
    
    private function get_working_days_count($machinery_id, $start_date, $end_date) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_working_hours';
        $query = $wpdb->prepare(
            "SELECT COUNT(DISTINCT work_date) as working_days 
             FROM $table_name 
             WHERE machinery_id = %d AND work_date BETWEEN %s AND %s AND daily_hours > 0",
            $machinery_id,
            $start_date,
            $end_date
        );
        
        return $wpdb->get_var($query) ?: 0;
    }
}