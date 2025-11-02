<?php

class HMF_Database {
    
    public static function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $tables = [
            "{$wpdb->prefix}hmf_machinery_data",
            "{$wpdb->prefix}hmf_maintenance_logs",
            "{$wpdb->prefix}hmf_hse_checklists",
            "{$wpdb->prefix}hmf_certificates",
            "{$wpdb->prefix}hmf_telegram_logs",
            "{$wpdb->prefix}hmf_working_hours"
        ];
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        
        // جدول اطلاعات دستگاه‌ها
        $sql1 = "CREATE TABLE {$wpdb->prefix}hmf_machinery_data (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            machinery_id bigint(20) NOT NULL,
            model varchar(100) NOT NULL,
            serial_number varchar(100) NOT NULL,
            manufacture_year int(4) NOT NULL,
            current_project varchar(100),
            status varchar(50) DEFAULT 'active',
            health_percentage int(3) DEFAULT 100,
            last_oil_change_date date,
            total_working_hours int(11) DEFAULT 0,
            current_operator varchar(100),
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY machinery_id (machinery_id),
            KEY status (status),
            KEY current_project (current_project)
        ) $charset_collate;";
        
        // جدول لاگ تعمیرات و نگهداری
        $sql2 = "CREATE TABLE {$wpdb->prefix}hmf_maintenance_logs (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            machinery_id bigint(20) NOT NULL,
            maintenance_type varchar(100) NOT NULL,
            description text,
            cost decimal(10,2),
            performed_by varchar(100),
            performed_date date,
            next_due_date date,
            working_hours_before int(11),
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY machinery_id (machinery_id),
            KEY maintenance_type (maintenance_type),
            KEY next_due_date (next_due_date)
        ) $charset_collate;";
        
        // جدول چک‌لیست‌های HSE
        $sql3 = "CREATE TABLE {$wpdb->prefix}hmf_hse_checklists (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            machinery_id bigint(20) NOT NULL,
            checklist_date date NOT NULL,
            inspector_name varchar(100) NOT NULL,
            checklist_data json NOT NULL,
            overall_score int(3),
            status varchar(50) DEFAULT 'pending',
            notes text,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY machinery_id (machinery_id),
            KEY checklist_date (checklist_date),
            KEY status (status)
        ) $charset_collate;";
        
        // جدول گواهینامه‌ها و مدارک
        $sql4 = "CREATE TABLE {$wpdb->prefix}hmf_certificates (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            machinery_id bigint(20) NOT NULL,
            certificate_type varchar(100) NOT NULL,
            certificate_number varchar(100) NOT NULL,
            issue_date date NOT NULL,
            expiry_date date NOT NULL,
            issuing_authority varchar(100),
            document_path varchar(255),
            status varchar(50) DEFAULT 'active',
            reminder_sent boolean DEFAULT FALSE,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY machinery_id (machinery_id),
            KEY certificate_type (certificate_type),
            KEY expiry_date (expiry_date),
            KEY status (status)
        ) $charset_collate;";
        
        // جدول لاگ تلگرام
        $sql5 = "CREATE TABLE {$wpdb->prefix}hmf_telegram_logs (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            machinery_id bigint(20),
            alert_type varchar(100) NOT NULL,
            message text NOT NULL,
            sent_to varchar(100),
            sent_at datetime DEFAULT CURRENT_TIMESTAMP,
            status varchar(50) DEFAULT 'sent',
            error_message text,
            PRIMARY KEY (id),
            KEY machinery_id (machinery_id),
            KEY alert_type (alert_type),
            KEY sent_at (sent_at)
        ) $charset_collate;";
        
        // جدول ساعت‌های کاری
        $sql6 = "CREATE TABLE {$wpdb->prefix}hmf_working_hours (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            machinery_id bigint(20) NOT NULL,
            work_date date NOT NULL,
            daily_hours decimal(4,2) NOT NULL,
            fuel_consumption decimal(8,2),
            project_id bigint(20),
            operator_id bigint(20),
            notes text,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY machinery_id (machinery_id),
            KEY work_date (work_date),
            KEY project_id (project_id),
            UNIQUE KEY unique_machinery_date (machinery_id, work_date)
        ) $charset_collate;";
        
        dbDelta($sql1);
        dbDelta($sql2);
        dbDelta($sql3);
        dbDelta($sql4);
        dbDelta($sql5);
        dbDelta($sql6);
    }
    
    public static function insert_machinery_data($data) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_machinery_data';
        
        $result = $wpdb->insert(
            $table_name,
            $data,
            array(
                '%d', // machinery_id
                '%s', // model
                '%s', // serial_number
                '%d', // manufacture_year
                '%s', // current_project
                '%s', // status
                '%d', // health_percentage
                '%s', // last_oil_change_date
                '%d', // total_working_hours
                '%s', // current_operator
                '%s', // created_at
                '%s'  // updated_at
            )
        );
        
        return $result !== false;
    }
    
    public static function update_machinery_data($machinery_id, $data) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_machinery_data';
        
        $result = $wpdb->update(
            $table_name,
            $data,
            array('machinery_id' => $machinery_id),
            array('%s', '%s', '%d', '%s', '%s', '%d', '%s', '%d', '%s'),
            array('%d')
        );
        
        return $result !== false;
    }
    
    public static function get_machinery_data($machinery_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_machinery_data';
        
        $query = $wpdb->prepare(
            "SELECT * FROM $table_name WHERE machinery_id = %d",
            $machinery_id
        );
        
        return $wpdb->get_row($query, ARRAY_A);
    }
    
    public static function log_maintenance($data) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_maintenance_logs';
        
        $result = $wpdb->insert(
            $table_name,
            $data,
            array(
                '%d', // machinery_id
                '%s', // maintenance_type
                '%s', // description
                '%f', // cost
                '%s', // performed_by
                '%s', // performed_date
                '%s', // next_due_date
                '%d', // working_hours_before
                '%s'  // created_at
            )
        );
        
        return $result !== false;
    }
    
    public static function get_maintenance_history($machinery_id, $limit = 10) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_maintenance_logs';
        
        $query = $wpdb->prepare(
            "SELECT * FROM $table_name WHERE machinery_id = %d ORDER BY performed_date DESC LIMIT %d",
            $machinery_id,
            $limit
        );
        
        return $wpdb->get_results($query, ARRAY_A);
    }
    
    public static function add_working_hours($data) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_working_hours';
        
        // بررسی وجود رکورد برای تاریخ و دستگاه مشخص
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table_name WHERE machinery_id = %d AND work_date = %s",
            $data['machinery_id'],
            $data['work_date']
        ));
        
        if ($existing) {
            $result = $wpdb->update(
                $table_name,
                $data,
                array('id' => $existing),
                array('%d', '%s', '%f', '%f', '%d', '%d', '%s'),
                array('%d')
            );
        } else {
            $result = $wpdb->insert(
                $table_name,
                $data,
                array(
                    '%d', // machinery_id
                    '%s', // work_date
                    '%f', // daily_hours
                    '%f', // fuel_consumption
                    '%d', // project_id
                    '%d', // operator_id
                    '%s'  // notes
                )
            );
        }
        
        return $result !== false;
    }
    
    public static function get_working_hours_summary($machinery_id, $start_date, $end_date) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_working_hours';
        
        $query = $wpdb->prepare(
            "SELECT 
                SUM(daily_hours) as total_hours,
                AVG(daily_hours) as average_daily_hours,
                SUM(fuel_consumption) as total_fuel,
                AVG(fuel_consumption) as average_daily_fuel
             FROM $table_name 
             WHERE machinery_id = %d AND work_date BETWEEN %s AND %s",
            $machinery_id,
            $start_date,
            $end_date
        );
        
        return $wpdb->get_row($query, ARRAY_A);
    }
    
    public static function get_expiring_certificates($days_before = 30) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_certificates';
        $future_date = date('Y-m-d', strtotime("+$days_before days"));
        
        $query = $wpdb->prepare(
            "SELECT c.*, p.post_title as machinery_name 
             FROM $table_name c
             LEFT JOIN {$wpdb->posts} p ON c.machinery_id = p.ID
             WHERE c.expiry_date BETWEEN %s AND %s AND c.status = 'active'",
            date('Y-m-d'),
            $future_date
        );
        
        return $wpdb->get_results($query, ARRAY_A);
    }
}