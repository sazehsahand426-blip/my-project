<?php

class HMF_Security {
    
    public function __construct() {
        add_action('init', array($this, 'security_headers'));
        add_filter('wp_kses_allowed_html', array($this, 'custom_kses_allowed_html'), 10, 2);
    }
    
    public function security_headers() {
        if (!headers_sent()) {
            header('X-Content-Type-Options: nosniff');
            header('X-Frame-Options: SAMEORIGIN');
            header('X-XSS-Protection: 1; mode=block');
        }
    }
    
    public function validate_machinery_data($data) {
        $errors = array();
        
        // اعتبارسنجی مدل
        if (empty($data['model']) || strlen($data['model']) > 100) {
            $errors[] = 'مدل دستگاه معتبر نیست';
        }
        
        // اعتبارسنجی شماره سریال
        if (empty($data['serial_number']) || strlen($data['serial_number']) > 100) {
            $errors[] = 'شماره سریال معتبر نیست';
        }
        
        // اعتبارسنجی سال ساخت
        if (!empty($data['manufacture_year'])) {
            $current_year = (int)date('Y');
            $manufacture_year = (int)$data['manufacture_year'];
            
            if ($manufacture_year < 1900 || $manufacture_year > $current_year) {
                $errors[] = 'سال ساخت معتبر نیست';
            }
        }
        
        // اعتبارسنجی ساعت کارکرد
        if (!empty($data['total_working_hours'])) {
            $working_hours = (int)$data['total_working_hours'];
            if ($working_hours < 0 || $working_hours > 100000) {
                $errors[] = 'ساعت کارکرد معتبر نیست';
            }
        }
        
        // اعتبارسنجی درصد سلامت
        if (!empty($data['health_percentage'])) {
            $health = (int)$data['health_percentage'];
            if ($health < 0 || $health > 100) {
                $errors[] = 'درصد سلامت معتبر نیست';
            }
        }
        
        return $errors;
    }
    
    public function validate_maintenance_data($data) {
        $errors = array();
        
        // اعتبارسنجی نوع تعمیر
        $allowed_types = array('oil_change', 'regular_maintenance', 'repair', 'inspection');
        if (!in_array($data['maintenance_type'], $allowed_types)) {
            $errors[] = 'نوع تعمیر معتبر نیست';
        }
        
        // اعتبارسنجی تاریخ
        if (!empty($data['performed_date']) && !$this->is_valid_date($data['performed_date'])) {
            $errors[] = 'تاریخ انجام معتبر نیست';
        }
        
        // اعتبارسنجی هزینه
        if (!empty($data['cost'])) {
            $cost = (float)$data['cost'];
            if ($cost < 0 || $cost > 1000000000) { // 1 میلیارد
                $errors[] = 'هزینه معتبر نیست';
            }
        }
        
        return $errors;
    }
    
    public function validate_hse_data($data) {
        $errors = array();
        
        // اعتبارسنجی امتیاز کلی
        if (!empty($data['overall_score'])) {
            $score = (int)$data['overall_score'];
            if ($score < 0 || $score > 100) {
                $errors[] = 'امتیاز کلی معتبر نیست';
            }
        }
        
        // اعتبارسنجی تاریخ بازرسی
        if (!empty($data['inspection_date']) && !$this->is_valid_date($data['inspection_date'])) {
            $errors[] = 'تاریخ بازرسی معتبر نیست';
        }
        
        return $errors;
    }
    
    public function sanitize_input($input) {
        if (is_array($input)) {
            return array_map(array($this, 'sanitize_input'), $input);
        }
        
        // حذف تگ‌های HTML و JavaScript
        $clean = wp_strip_all_tags($input);
        
        // حذف کاراکترهای کنترل
        $clean = preg_replace('/[\x00-\x1F\x7F]/u', '', $clean);
        
        // حذف اسپیس‌های اضافه
        $clean = trim($clean);
        
        return $clean;
    }
    
    public function sanitize_sql($value) {
        global $wpdb;
        return $wpdb->_real_escape($value);
    }
    
    public function validate_nonce($action, $nonce) {
        return wp_verify_nonce($nonce, $action);
    }
    
    public function check_capability($capability = 'manage_options') {
        return current_user_can($capability);
    }
    
    public function log_security_event($event_type, $description, $user_id = null, $ip_address = null) {
        if ($user_id === null) {
            $user_id = get_current_user_id();
        }
        
        if ($ip_address === null) {
            $ip_address = $this->get_client_ip();
        }
        
        $log_data = array(
            'event_type' => $event_type,
            'description' => $description,
            'user_id' => $user_id,
            'ip_address' => $ip_address,
            'timestamp' => current_time('mysql')
        );
        
        $this->write_security_log($log_data);
    }
    
    public function detect_sql_injection($input) {
        $sql_keywords = array(
            'SELECT', 'INSERT', 'UPDATE', 'DELETE', 'DROP', 'UNION', 'OR', 'AND',
            'WHERE', 'FROM', 'TABLE', 'DATABASE', 'ALTER', 'CREATE', 'EXEC'
        );
        
        $upper_input = strtoupper($input);
        
        foreach ($sql_keywords as $keyword) {
            if (strpos($upper_input, $keyword) !== false) {
                // بررسی کنید که آیا این یک حمله واقعی است یا فقط یک coincidence
                if ($this->is_suspicious_sql_pattern($upper_input, $keyword)) {
                    $this->log_security_event('sql_injection_attempt', 
                        "Potential SQL injection detected: {$input}");
                    return true;
                }
            }
        }
        
        return false;
    }
    
    public function detect_xss($input) {
        $xss_patterns = array(
            '/<script/i',
            '/javascript:/i',
            '/onload=/i',
            '/onerror=/i',
            '/onclick=/i',
            '/<iframe/i',
            '/<object/i',
            '/<embed/i'
        );
        
        foreach ($xss_patterns as $pattern) {
            if (preg_match($pattern, $input)) {
                $this->log_security_event('xss_attempt', 
                    "Potential XSS detected: {$input}");
                return true;
            }
        }
        
        return false;
    }
    
    public function validate_file_upload($file, $allowed_types = array(), $max_size = 0) {
        $errors = array();
        
        // بررسی وجود فایل
        if (empty($file['name'])) {
            $errors[] = 'فایلی انتخاب نشده است';
            return $errors;
        }
        
        // بررسی خطاهای آپلود
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = $this->get_upload_error_message($file['error']);
            return $errors;
        }
        
        // بررسی نوع فایل
        if (!empty($allowed_types)) {
            $file_type = wp_check_filetype($file['name']);
            if (!in_array($file_type['type'], $allowed_types)) {
                $errors[] = 'نوع فایل مجاز نیست';
            }
        }
        
        // بررسی اندازه فایل
        if ($max_size > 0 && $file['size'] > $max_size) {
            $errors[] = 'حجم فایل بیش از حد مجاز است';
        }
        
        // بررسی نام فایل
        if (!$this->is_valid_filename($file['name'])) {
            $errors[] = 'نام فایل معتبر نیست';
        }
        
        return $errors;
    }
    
    public function generate_secure_filename($filename) {
        $info = pathinfo($filename);
        $extension = isset($info['extension']) ? $info['extension'] : '';
        $name = basename($filename, '.' . $extension);
        
        // حذف کاراکترهای غیرمجاز
        $name = preg_replace('/[^a-zA-Z0-9\-_]/', '', $name);
        
        // اضافه کردن timestamp برای یکتایی
        $timestamp = time();
        
        // اضافه کردن hash برای امنیت بیشتر
        $hash = substr(md5($name . $timestamp), 0, 8);
        
        $secure_name = $name . '_' . $hash . '_' . $timestamp;
        
        if ($extension) {
            $secure_name .= '.' . $extension;
        }
        
        return $secure_name;
    }
    
    public function custom_kses_allowed_html($allowed_tags, $context) {
        if ($context === 'hmf_data') {
            $allowed_tags = array_merge($allowed_tags, array(
                'div' => array(
                    'class' => true,
                    'id' => true,
                    'style' => true
                ),
                'span' => array(
                    'class' => true,
                    'id' => true,
                    'style' => true
                ),
                'table' => array(
                    'class' => true,
                    'id' => true,
                    'border' => true,
                    'cellpadding' => true,
                    'cellspacing' => true
                ),
                'tr' => array(
                    'class' => true,
                    'id' => true
                ),
                'td' => array(
                    'class' => true,
                    'id' => true,
                    'colspan' => true,
                    'rowspan' => true
                ),
                'th' => array(
                    'class' => true,
                    'id' => true,
                    'colspan' => true,
                    'rowspan' => true
                )
            ));
        }
        
        return $allowed_tags;
    }
    
    public function encrypt_data($data, $key = null) {
        if ($key === null) {
            $key = $this->get_encryption_key();
        }
        
        $method = 'AES-256-CBC';
        $iv_length = openssl_cipher_iv_length($method);
        $iv = openssl_random_pseudo_bytes($iv_length);
        
        $encrypted = openssl_encrypt($data, $method, $key, 0, $iv);
        
        return base64_encode($iv . $encrypted);
    }
    
    public function decrypt_data($data, $key = null) {
        if ($key === null) {
            $key = $this->get_encryption_key();
        }
        
        $method = 'AES-256-CBC';
        $data = base64_decode($data);
        $iv_length = openssl_cipher_iv_length($method);
        $iv = substr($data, 0, $iv_length);
        $encrypted = substr($data, $iv_length);
        
        return openssl_decrypt($encrypted, $method, $key, 0, $iv);
    }
    
    private function get_encryption_key() {
        $key = get_option('hmf_encryption_key');
        
        if (!$key) {
            $key = $this->generate_encryption_key();
            update_option('hmf_encryption_key', $key);
        }
        
        return $key;
    }
    
    private function generate_encryption_key() {
        return bin2hex(openssl_random_pseudo_bytes(32));
    }
    
    private function is_valid_date($date) {
        if (empty($date)) {
            return true;
        }
        
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }
    
    private function is_suspicious_sql_pattern($input, $keyword) {
        $suspicious_patterns = array(
            "/{$keyword}\s+[\w]+\s*=/",
            "/{$keyword}\s*\(\s*SELECT/i",
            "/{$keyword}.*[\"']\s*[\"']/",
            "/{$keyword}.*--/",
            "/{$keyword}.*;/"
        );
        
        foreach ($suspicious_patterns as $pattern) {
            if (preg_match($pattern, $input)) {
                return true;
            }
        }
        
        return false;
    }
    
    private function get_upload_error_message($error_code) {
        $error_messages = array(
            UPLOAD_ERR_INI_SIZE => 'حجم فایل بیش از حد مجاز سرور است',
            UPLOAD_ERR_FORM_SIZE => 'حجم فایل بیش از حد مجاز فرم است',
            UPLOAD_ERR_PARTIAL => 'فایل به طور کامل آپلود نشد',
            UPLOAD_ERR_NO_FILE => 'هیچ فایلی آپلود نشد',
            UPLOAD_ERR_NO_TMP_DIR => 'پوشه موقت وجود ندارد',
            UPLOAD_ERR_CANT_WRITE => 'نوشتن فایل روی دیسک失敗 شد',
            UPLOAD_ERR_EXTENSION => 'یک افزونه PHP آپلود فایل را متوقف کرد'
        );
        
        return $error_messages[$error_code] ?? 'خطای ناشناخته در آپلود فایل';
    }
    
    private function is_valid_filename($filename) {
        // حذف کاراکترهای خطرناک
        $invalid_chars = array('\\', '/', ':', '*', '?', '"', '<', '>', '|');
        foreach ($invalid_chars as $char) {
            if (strpos($filename, $char) !== false) {
                return false;
            }
        }
        
        // بررسی طول نام فایل
        if (strlen($filename) > 255) {
            return false;
        }
        
        return true;
    }
    
    private function get_client_ip() {
        $ip_keys = array('HTTP_X_FORWARDED_FOR', 'HTTP_CLIENT_IP', 'REMOTE_ADDR');
        
        foreach ($ip_keys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = $_SERVER[$key];
                if (strpos($ip, ',') !== false) {
                    $ips = explode(',', $ip);
                    $ip = trim($ips[0]);
                }
                
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
        
        return '0.0.0.0';
    }
    
    private function write_security_log($log_data) {
        $upload_dir = wp_upload_dir();
        $log_dir = $upload_dir['basedir'] . '/hmf-logs';
        
        if (!file_exists($log_dir)) {
            wp_mkdir_p($log_dir);
        }
        
        $log_file = $log_dir . '/security.log';
        $log_entry = sprintf(
            "[%s] %s: %s (User: %d, IP: %s)\n",
            $log_data['timestamp'],
            $log_data['event_type'],
            $log_data['description'],
            $log_data['user_id'],
            $log_data['ip_address']
        );
        
        file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
    }
    
    public function get_security_report($days = 7) {
        $upload_dir = wp_upload_dir();
        $log_file = $upload_dir['basedir'] . '/hmf-logs/security.log';
        
        if (!file_exists($log_file)) {
            return array();
        }
        
        $logs = file($log_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $report = array();
        $cutoff_time = strtotime("-$days days");
        
        foreach ($logs as $log) {
            preg_match('/\[([^\]]+)\]\s+(\w+):\s+(.+?)\s+\(User:\s+(\d+),\s+IP:\s+([^)]+)\)/', $log, $matches);
            
            if (count($matches) === 6) {
                $timestamp = strtotime($matches[1]);
                
                if ($timestamp >= $cutoff_time) {
                    $event_type = $matches[2];
                    
                    if (!isset($report[$event_type])) {
                        $report[$event_type] = 0;
                    }
                    
                    $report[$event_type]++;
                }
            }
        }
        
        return $report;
    }
}