<?php

class HMF_Elementor_Widgets {
    
    private $widgets = array();
    
    public function __construct() {
        $this->widgets = array(
            'machinery_card' => 'Elementor_Machinery_Card_Widget',
            'fuel_gauge' => 'Elementor_Fuel_Gauge_Widget',
            'oil_change_progress' => 'Elementor_Oil_Change_Progress_Widget',
            'certificates' => 'Elementor_Certificates_Widget',
            'performance_charts' => 'Elementor_Performance_Charts_Widget',
            'quick_status' => 'Elementor_Quick_Status_Widget',
            'efficiency_comparator' => 'Elementor_Efficiency_Comparator_Widget'
        );
        
        add_action('elementor/widgets/register', array($this, 'register_widgets'));
        add_action('elementor/elements/categories_registered', array($this, 'register_category'));
        add_action('elementor/frontend/after_enqueue_styles', array($this, 'enqueue_styles'));
        add_action('elementor/frontend/after_register_scripts', array($this, 'enqueue_scripts'));
    }
    
    public function register_widgets($widgets_manager) {
        // بارگذاری فایل‌های ویجت‌ها
        foreach ($this->widgets as $widget_file => $widget_class) {
            $file_path = HMF_PLUGIN_DIR . "includes/elementor/widgets/class-{$widget_file}.php";
            
            if (file_exists($file_path)) {
                require_once $file_path;
                
                if (class_exists($widget_class)) {
                    $widgets_manager->register(new $widget_class());
                }
            }
        }
    }
    
    public function register_category($elements_manager) {
        $elements_manager->add_category(
            'hmf-widgets',
            array(
                'title' => 'مدیریت ناوگان',
                'icon' => 'fa fa-truck'
            )
        );
    }
    
    public function enqueue_styles() {
        wp_enqueue_style(
            'hmf-elementor-css',
            HMF_PLUGIN_URL . 'assets/css/elementor.css',
            array(),
            HMF_PLUGIN_VERSION
        );
    }
    
    public function enqueue_scripts() {
        wp_enqueue_script(
            'hmf-elementor-js',
            HMF_PLUGIN_URL . 'assets/js/elementor.js',
            array('jquery', 'elementor-frontend'),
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
        
        // محلی‌سازی اسکریپت
        wp_localize_script('hmf-elementor-js', 'hmf_elementor', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('hmf_ajax_nonce')
        ));
    }
}