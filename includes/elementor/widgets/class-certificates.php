<?php

class Elementor_Certificates_Widget extends \Elementor\Widget_Base {
    
    public function get_name() {
        return 'hmf_certificates';
    }
    
    public function get_title() {
        return 'گواهینامه‌ها';
    }
    
    public function get_icon() {
        return 'eicon-document-file';
    }
    
    public function get_categories() {
        return ['hmf-widgets'];
    }
    
    protected function _register_controls() {
        $this->start_controls_section(
            'content_section',
            [
                'label' => 'محتوا',
                'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
            ]
        );
        
        $this->add_control(
            'machinery_id',
            [
                'label' => 'انتخاب دستگاه',
                'type' => \Elementor\Controls_Manager::SELECT2,
                'options' => $this->get_machinery_options(),
                'default' => '',
                'label_block' => true,
            ]
        );
        
        $this->add_control(
            'show_expired',
            [
                'label' => 'نمایش گواهینامه‌های منقضی',
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => 'بله',
                'label_off' => 'خیر',
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );
        
        $this->add_control(
            'max_items',
            [
                'label' => 'حداکثر تعداد نمایش',
                'type' => \Elementor\Controls_Manager::NUMBER,
                'min' => 1,
                'max' => 20,
                'step' => 1,
                'default' => 5,
            ]
        );
        
        $this->end_controls_section();
    }
    
    protected function render() {
        $settings = $this->get_settings_for_display();
        $machinery_id = $settings['machinery_id'];
        
        if (!$machinery_id) {
            echo '<div class="hmf-widget-alert">لطفاً یک دستگاه انتخاب کنید</div>';
            return;
        }
        
        $hse_manager = new HMF_HSE_Manager();
        $certificates = $hse_manager->get_machinery_certificates($machinery_id);
        
        if (empty($certificates)) {
            echo '<div class="hmf-no-certificates">هیچ گواهینامه‌ای برای این دستگاه ثبت نشده است</div>';
            return;
        }
        
        // فیلتر کردن گواهینامه‌های منقضی اگر نیاز نباشد
        if ($settings['show_expired'] !== 'yes') {
            $certificates = array_filter($certificates, function($cert) {
                return $this->is_certificate_valid($cert['expiry_date']);
            });
        }
        
        // محدود کردن تعداد
        $certificates = array_slice($certificates, 0, $settings['max_items']);
        ?>
        
        <div class="hmf-certificates-widget">
            <h4 class="hmf-widget-title">گواهینامه‌های دستگاه</h4>
            
            <div class="hmf-certificates-list">
                <?php foreach ($certificates as $certificate): ?>
                <div class="hmf-certificate-item <?php echo $this->get_certificate_status_class($certificate['expiry_date']); ?>">
                    <div class="hmf-certificate-icon">
                        <?php echo $this->get_certificate_icon($certificate['certificate_type']); ?>
                    </div>
                    
                    <div class="hmf-certificate-details">
                        <h5 class="hmf-certificate-title"><?php echo $this->get_certificate_type_label($certificate['certificate_type']); ?></h5>
                        <p class="hmf-certificate-number">شماره: <?php echo esc_html($certificate['certificate_number']); ?></p>
                        <p class="hmf-certificate-expiry">انقضا: <?php echo $this->format_jalali_date($certificate['expiry_date']); ?></p>
                    </div>
                    
                    <div class="hmf-certificate-status">
                        <span class="hmf-status-badge"><?php echo $this->get_certificate_status_label($certificate['expiry_date']); ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="hmf-certificates-summary">
                <div class="hmf-summary-item">
                    <span class="hmf-summary-label">کل گواهینامه‌ها:</span>
                    <span class="hmf-summary-value"><?php echo count($certificates); ?></span>
                </div>
                <div class="hmf-summary-item">
                    <span class="hmf-summary-label">منقضی شده:</span>
                    <span class="hmf-summary-value hmf-expired-count"><?php echo $this->count_expired_certificates($certificates); ?></span>
                </div>
            </div>
        </div>
        
        <style>
        .hmf-certificates-widget {
            direction: rtl;
            text-align: right;
            font-family: Tahoma, Arial, sans-serif;
            padding: 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .hmf-widget-title {
            margin: 0 0 20px 0;
            font-size: 18px;
            color: #333;
            border-bottom: 2px solid #2c5aa0;
            padding-bottom: 10px;
        }
        
        .hmf-certificates-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .hmf-certificate-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #e0e0e0;
            transition: all 0.3s ease;
        }
        
        .hmf-certificate-item:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        
        .hmf-certificate-item.expired {
            border-color: #f44336;
            background: #ffebee;
        }
        
        .hmf-certificate-item.warning {
            border-color: #ff9800;
            background: #fff3e0;
        }
        
        .hmf-certificate-icon {
            flex: 0 0 40px;
            height: 40px;
            background: #f8f9fa;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }
        
        .hmf-certificate-details {
            flex: 1;
        }
        
        .hmf-certificate-title {
            margin: 0 0 5px 0;
            font-size: 14px;
            font-weight: bold;
            color: #333;
        }
        
        .hmf-certificate-number {
            margin: 0 0 3px 0;
            font-size: 12px;
            color: #666;
        }
        
        .hmf-certificate-expiry {
            margin: 0;
            font-size: 12px;
            color: #666;
        }
        
        .hmf-certificate-status {
            flex: 0 0 auto;
        }
        
        .hmf-status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: bold;
            text-align: center;
        }
        
        .hmf-certificate-item.valid .hmf-status-badge { background: #e8f5e8; color: #2e7d32; }
        .hmf-certificate-item.warning .hmf-status-badge { background: #fff3e0; color: #ef6c00; }
        .hmf-certificate-item.expired .hmf-status-badge { background: #ffebee; color: #c62828; }
        
        .hmf-certificates-summary {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            padding-top: 15px;
            border-top: 1px solid #e0e0e0;
        }
        
        .hmf-summary-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 12px;
            background: #f8f9fa;
            border-radius: 6px;
            font-size: 12px;
        }
        
        .hmf-summary-label {
            color: #666;
        }
        
        .hmf-summary-value {
            font-weight: bold;
            color: #333;
        }
        
        .hmf-expired-count {
            color: #f44336;
        }
        
        .hmf-no-certificates {
            text-align: center;
            padding: 40px 20px;
            color: #666;
            font-style: italic;
        }
        
        .hmf-widget-alert {
            padding: 20px;
            background: #fff3e0;
            border: 1px solid #ff9800;
            border-radius: 4px;
            text-align: center;
            color: #ef6c00;
        }
        </style>
        <?php
    }
    
    private function get_certificate_status_class($expiry_date) {
        $jalali_date = new HMF_Jalali_Date();
        $status = $jalali_date->get_certificate_status($expiry_date);
        
        return $status;
    }
    
    private function get_certificate_status_label($expiry_date) {
        $jalali_date = new HMF_Jalali_Date();
        return $jalali_date->get_certificate_status_label($expiry_date);
    }
    
    private function get_certificate_icon($type) {
        $icons = [
            'safety_certificate' => '🛡️',
            'technical_inspection' => '🔧',
            'operator_license' => '👨‍💼',
            'insurance' => '📄',
            'environmental' => '🌿'
        ];
        
        return $icons[$type] ?? '📋';
    }
    
    private function get_certificate_type_label($type) {
        $labels = [
            'safety_certificate' => 'گواهینامه ایمنی',
            'technical_inspection' => 'معاینه فنی',
            'operator_license' => 'گواهینامه اپراتور',
            'insurance' => 'بیمه نامه',
            'environmental' => 'گواهینامه زیست محیطی'
        ];
        
        return $labels[$type] ?? $type;
    }
    
    private function format_jalali_date($gregorian_date) {
        $jalali_date = new HMF_Jalali_Date();
        return $jalali_date->format_jalali_date($gregorian_date, 'Y/m/d');
    }
    
    private function is_certificate_valid($expiry_date) {
        $jalali_date = new HMF_Jalali_Date();
        return $jalali_date->get_certificate_status($expiry_date) === 'valid';
    }
    
    private function count_expired_certificates($certificates) {
        $count = 0;
        foreach ($certificates as $certificate) {
            if (!$this->is_certificate_valid($certificate['expiry_date'])) {
                $count++;
            }
        }
        return $count;
    }
    
    private function get_machinery_options() {
        $options = ['' => 'انتخاب دستگاه'];
        
        $machineries = get_posts([
            'post_type' => 'machinery',
            'numberposts' => -1,
            'post_status' => 'publish'
        ]);
        
        foreach ($machineries as $machinery) {
            $options[$machinery->ID] = $machinery->post_title;
        }
        
        return $options;
    }
}