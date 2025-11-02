<?php

class HMF_Core {
    
    private static $instance = null;
    private $machinery_manager;
    private $maintenance_calculator;
    private $hse_manager;
    private $telegram_bot;
    private $report_generator;
    private $settings;
    private $jalali_date;
    private $cache_manager;
    private $security;
    private $barcode_generator;
    private $elementor_widgets;
    
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        // جلوگیری از ایجاد نمونه مستقیم
    }
    
    public function init() {
        $this->initialize_components();
        $this->setup_hooks();
        $this->setup_cron_jobs();
    }
    
    private function initialize_components() {
        $this->machinery_manager = new HMF_Machinery_Manager();
        $this->maintenance_calculator = new HMF_Maintenance_Calculator();
        $this->hse_manager = new HMF_HSE_Manager();
        $this->telegram_bot = new HMF_Telegram_Bot();
        $this->report_generator = new HMF_Report_Generator();
        $this->settings = new HMF_Settings();
        $this->jalali_date = new HMF_Jalali_Date();
        $this->cache_manager = new HMF_Cache_Manager();
        $this->security = new HMF_Security();
        $this->barcode_generator = new HMF_Barcode_Generator();
        $this->elementor_widgets = new HMF_Elementor_Widgets();
    }
    
    private function setup_hooks() {
        // هوک‌های مدیریت
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_scripts'));
        add_action('init', array($this, 'register_post_types'));
        add_action('init', array($this, 'register_taxonomies'));
        
        // هوک‌های المنتور
        add_action('elementor/widgets/register', array($this->elementor_widgets, 'register_widgets'));
        add_action('elementor/elements/categories_registered', array($this->elementor_widgets, 'register_category'));
        
        // هوک‌های AJAX
        add_action('wp_ajax_hmf_save_machinery_data', array($this, 'ajax_save_machinery_data'));
        add_action('wp_ajax_hmf_get_machinery_stats', array($this, 'ajax_get_machinery_stats'));
        add_action('wp_ajax_hmf_generate_report', array($this, 'ajax_generate_report'));
        add_action('wp_ajax_nopriv_hmf_get_barcode_data', array($this, 'ajax_get_barcode_data'));
        
        // هوک‌های قالب
        add_filter('single_template', array($this, 'load_machinery_template'));
        add_filter('archive_template', array($this, 'load_machinery_archive_template'));
        
        // هوک‌های زمان‌بندی شده
        add_action('hmf_daily_maintenance_check', array($this->maintenance_calculator, 'daily_maintenance_check'));
        add_action('hmf_check_certificate_expiry', array($this->hse_manager, 'check_certificate_expiry'));
    }
    
    private function setup_cron_jobs() {
        if (!wp_next_scheduled('hmf_daily_maintenance_check')) {
            wp_schedule_event(time(), 'daily', 'hmf_daily_maintenance_check');
        }
        
        if (!wp_next_scheduled('hmf_check_certificate_expiry')) {
            wp_schedule_event(time(), 'daily', 'hmf_check_certificate_expiry');
        }
    }
    
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'hmf') === false && $hook !== 'post.php' && $hook !== 'post-new.php') {
            return;
        }
        
        wp_enqueue_style(
            'hmf-admin-css',
            HMF_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            HMF_PLUGIN_VERSION
        );
        
        wp_enqueue_script(
            'hmf-admin-js',
            HMF_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery', 'jquery-ui-datepicker'),
            HMF_PLUGIN_VERSION,
            true
        );
        
        wp_enqueue_script(
            'hmf-charts-js',
            HMF_PLUGIN_URL . 'assets/js/charts.js',
            array('jquery'),
            HMF_PLUGIN_VERSION,
            true
        );
        
        // محلی‌سازی اسکریپت
        wp_localize_script('hmf-admin-js', 'hmf_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('hmf_ajax_nonce'),
            'loading_text' => __('در حال بارگذاری...', 'hmf'),
            'error_text' => __('خطا در بارگذاری اطلاعات', 'hmf')
        ));
    }
    
    public function enqueue_frontend_scripts() {
        if (is_singular('machinery') || is_post_type_archive('machinery')) {
            wp_enqueue_style(
                'hmf-frontend-css',
                HMF_PLUGIN_URL . 'assets/css/frontend.css',
                array(),
                HMF_PLUGIN_VERSION
            );
            
            wp_enqueue_script(
                'hmf-frontend-js',
                HMF_PLUGIN_URL . 'assets/js/frontend.js',
                array('jquery'),
                HMF_PLUGIN_VERSION,
                true
            );
            
            wp_enqueue_script(
                'chart-js',
                'https://cdn.jsdelivr.net/npm/chart.js',
                array(),
                '3.7.0',
                true
            );
        }
    }
    
    public function register_post_types() {
        $this->machinery_manager->register_machinery_post_type();
        $this->hse_manager->register_hse_post_types();
    }
    
    public function register_taxonomies() {
        $this->machinery_manager->register_machinery_taxonomies();
    }
    
    public function load_machinery_template($template) {
        if (is_singular('machinery')) {
            $custom_template = HMF_PLUGIN_DIR . 'templates/machinery-single.php';
            if (file_exists($custom_template)) {
                return $custom_template;
            }
        }
        return $template;
    }
    
    public function load_machinery_archive_template($template) {
        if (is_post_type_archive('machinery')) {
            $custom_template = HMF_PLUGIN_DIR . 'templates/machinery-archive.php';
            if (file_exists($custom_template)) {
                return $custom_template;
            }
        }
        return $template;
    }
    
    public function ajax_save_machinery_data() {
        // بررسی nonce
        if (!wp_verify_nonce($_POST['nonce'], 'hmf_ajax_nonce')) {
            wp_die('عدم دسترسی مجاز');
        }
        
        // اعتبارسنجی داده‌ها
        $data = $this->security->sanitize_input($_POST['data']);
        $errors = $this->security->validate_machinery_data($data);
        
        if (!empty($errors)) {
            wp_send_json_error(array('errors' => $errors));
        }
        
        // ذخیره داده‌ها
        $result = $this->machinery_manager->save_machinery_data($data);
        
        if ($result) {
            wp_send_json_success(array('message' => 'اطلاعات با موفقیت ذخیره شد'));
        } else {
            wp_send_json_error(array('message' => 'خطا در ذخیره اطلاعات'));
        }
    }
    
    public function ajax_get_machinery_stats() {
        if (!wp_verify_nonce($_POST['nonce'], 'hmf_ajax_nonce')) {
            wp_die('عدم دسترسی مجاز');
        }
        
        $machinery_id = intval($_POST['machinery_id']);
        $stats = $this->machinery_manager->get_machinery_stats($machinery_id);
        
        wp_send_json_success($stats);
    }
    
    public function ajax_generate_report() {
        if (!wp_verify_nonce($_POST['nonce'], 'hmf_ajax_nonce')) {
            wp_die('عدم دسترسی مجاز');
        }
        
        $machinery_id = intval($_POST['machinery_id']);
        $report_type = sanitize_text_field($_POST['report_type']);
        
        $report = $this->report_generator->generate_machinery_report($machinery_id, $report_type);
        
        wp_send_json_success(array('report' => $report));
    }
    
    public function ajax_get_barcode_data() {
        $machinery_id = intval($_POST['machinery_id']);
        $barcode_data = $this->barcode_generator->generate_barcode_data($machinery_id);
        
        wp_send_json_success($barcode_data);
    }
    
    // متدهای دسترسی به کامپوننت‌ها
    public function get_machinery_manager() {
        return $this->machinery_manager;
    }
    
    public function get_maintenance_calculator() {
        return $this->maintenance_calculator;
    }
    
    public function get_hse_manager() {
        return $this->hse_manager;
    }
    
    public function get_telegram_bot() {
        return $this->telegram_bot;
    }
    
    public function get_report_generator() {
        return $this->report_generator;
    }
}