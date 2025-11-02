<?php

class Elementor_Quick_Status_Widget extends \Elementor\Widget_Base {
    
    public function get_name() {
        return 'hmf_quick_status';
    }
    
    public function get_title() {
        return 'وضعیت سریع';
    }
    
    public function get_icon() {
        return 'eicon-dashboard';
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
            'show_urgent_alerts',
            [
                'label' => 'نمایش هشدارهای فوری',
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => 'بله',
                'label_off' => 'خیر',
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );
        
        $this->add_control(
            'show_maintenance',
            [
                'label' => 'نمایش دستگاه‌های نیازمند تعمیر',
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => 'بله',
                'label_off' => 'خیر',
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );
        
        $this->add_control(
            'show_certificates',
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
                'label' => 'حداکثر تعداد در هر بخش',
                'type' => \Elementor\Controls_Manager::NUMBER,
                'min' => 1,
                'max' => 10,
                'step' => 1,
                'default' => 3,
            ]
        );
        
        $this->end_controls_section();
    }
    
    protected function render() {
        $settings = $this->get_settings_for_display();
        
        $urgent_alerts = $this->get_urgent_alerts($settings['max_items']);
        $maintenance_needed = $this->get_maintenance_needed($settings['max_items']);
        $expired_certificates = $this->get_expired_certificates($settings['max_items']);
        ?>
        
        <div class="hmf-quick-status-widget">
            <h4 class="hmf-widget-title">وضعیت سریع ناوگان</h4>
            
            <?php if ($settings['show_urgent_alerts'] === 'yes' && !empty($urgent_alerts)): ?>
            <div class="hmf-status-section">
                <h5 class="hmf-section-title">
                    <span class="hmf-title-icon">🚨</span>
                    هشدارهای فوری
                </h5>
                <div class="hmf-alerts-list">
                    <?php foreach ($urgent_alerts as $alert): ?>
                    <div class="hmf-alert-item hmf-alert-<?php echo esc_attr($alert['type']); ?>">
                        <div class="hmf-alert-content">
                            <strong><?php echo esc_html($alert['machinery_name']); ?></strong>
                            <p><?php echo esc_html($alert['message']); ?></p>
                        </div>
                        <div class="hmf-alert-time"><?php echo esc_html($alert['time']); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($settings['show_maintenance'] === 'yes' && !empty($maintenance_needed)): ?>
            <div class="hmf-status-section">
                <h5 class="hmf-section-title">
                    <span class="hmf-title-icon">🔧</span>
                    نیازمند تعمیر
                </h5>
                <div class="hmf-maintenance-list">
                    <?php foreach ($maintenance_needed as $machine): ?>
                    <div class="hmf-maintenance-item">
                        <div class="hmf-machine-info">
                            <strong><?php echo esc_html($machine['name']); ?></strong>
                            <span class="hmf-health-badge" style="background: <?php echo esc_attr($machine['health_color']); ?>">
                                <?php echo esc_html($machine['health']); ?>%
                            </span>
                        </div>
                        <div class="hmf-maintenance-reason"><?php echo esc_html($machine['reason']); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($settings['show_certificates'] === 'yes' && !empty($expired_certificates)): ?>
            <div class="hmf-status-section">
                <h5 class="hmf-section-title">
                    <span class="hmf-title-icon">📄</span>
                    گواهینامه‌های منقضی
                </h5>
                <div class="hmf-certificates-list">
                    <?php foreach ($expired_certificates as $cert): ?>
                    <div class="hmf-certificate-alert">
                        <div class="hmf-cert-info">
                            <strong><?php echo esc_html($cert['machinery_name']); ?></strong>
                            <span><?php echo esc_html($cert['certificate_type']); ?></span>
                        </div>
                        <div class="hmf-cert-expiry">منقضی شده</div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (empty($urgent_alerts) && empty($maintenance_needed) && empty($expired_certificates)): ?>
            <div class="hmf-all-clear">
                <div class="hmf-clear-icon">✅</div>
                <h5>همه چیز تحت کنترل است!</h5>
                <p>هیچ هشدار یا مشکل فوری وجود ندارد</p>
            </div>
            <?php endif; ?>
        </div>
        
        <style>
        .hmf-quick-status-widget {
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
        
        .hmf-status-section {
            margin-bottom: 25px;
        }
        
        .hmf-status-section:last-child {
            margin-bottom: 0;
        }
        
        .hmf-section-title {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0 0 15px 0;
            font-size: 14px;
            color: #333;
            padding-bottom: 8px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .hmf-title-icon {
            font-size: 16px;
        }
        
        .hmf-alerts-list,
        .hmf-maintenance-list,
        .hmf-certificates-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .hmf-alert-item {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 12px;
            border-radius: 6px;
            border-right: 4px solid;
        }
        
        .hmf-alert-critical {
            background: #ffebee;
            border-right-color: #f44336;
        }
        
        .hmf-alert-high {
            background: #fff3e0;
            border-right-color: #ff9800;
        }
        
        .hmf-alert-medium {
            background: #fffde7;
            border-right-color: #ffeb3b;
        }
        
        .hmf-alert-content {
            flex: 1;
        }
        
        .hmf-alert-content strong {
            display: block;
            margin-bottom: 5px;
            font-size: 13px;
        }
        
        .hmf-alert-content p {
            margin: 0;
            font-size: 12px;
            color: #666;
        }
        
        .hmf-alert-time {
            font-size: 11px;
            color: #999;
            white-space: nowrap;
            margin-right: 10px;
        }
        
        .hmf-maintenance-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 12px;
            background: #f8f9fa;
            border-radius: 6px;
            border-left: 3px solid #ff9800;
        }
        
        .hmf-machine-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .hmf-machine-info strong {
            font-size: 13px;
        }
        
        .hmf-health-badge {
            padding: 2px 6px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: bold;
            color: white;
        }
        
        .hmf-maintenance-reason {
            font-size: 11px;
            color: #666;
        }
        
        .hmf-certificate-alert {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 12px;
            background: #ffebee;
            border-radius: 6px;
            border-left: 3px solid #f44336;
        }
        
        .hmf-cert-info {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        
        .hmf-cert-info strong {
            font-size: 13px;
        }
        
        .hmf-cert-info span {
            font-size: 11px;
            color: #666;
        }
        
        .hmf-cert-expiry {
            font-size: 11px;
            color: #f44336;
            font-weight: bold;
        }
        
        .hmf-all-clear {
            text-align: center;
            padding: 40px 20px;
            color: #666;
        }
        
        .hmf-clear-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }
        
        .hmf-all-clear h5 {
            margin: 0 0 10px 0;
            color: #4caf50;
            font-size: 16px;
        }
        
        .hmf-all-clear p {
            margin: 0;
            font-size: 14px;
        }
        </style>
        <?php
    }
    
    private function get_urgent_alerts($max_items) {
        // داده‌های نمونه - در پیاده‌سازی واقعی از دیتابیس گرفته می‌شود
        return [
            [
                'type' => 'critical',
                'machinery_name' => 'لودر کوماتسو PC200',
                'message' => 'تعویض روغن overdue - 15 ساعت تأخیر',
                'time' => '2 ساعت پیش'
            ],
            [
                'type' => 'high',
                'machinery_name' => 'بولدوزر کاترپیلار D6',
                'message' => 'هشدار مصرف سوخت غیرعادی',
                'time' => '5 ساعت پیش'
            ],
            [
                'type' => 'medium',
                'machinery_name' => 'کامیون کمپرسی VOLVO',
                'message' => 'چک‌لیست ایمنی انجام نشده',
                'time' => '1 روز پیش'
            ]
        ];
    }
    
    private function get_maintenance_needed($max_items) {
        // داده‌های نمونه
        return [
            [
                'name' => 'بیل مکانیکی هیتاچی',
                'health' => 45,
                'health_color' => '#f44336',
                'reason' => 'سلامت پایین - نیاز به بازرسی فنی'
            ],
            [
                'name' => 'غلطک آسفالت',
                'health' => 62,
                'health_color' => '#ff9800',
                'reason' => 'تعمیرات دوره‌ای pending'
            ],
            [
                'name' => 'جرثقیل موبایل',
                'health' => 58,
                'health_color' => '#ff9800',
                'reason' => 'هیدرولیک نیاز به سرویس'
            ]
        ];
    }
    
    private function get_expired_certificates($max_items) {
        // داده‌های نمونه
        return [
            [
                'machinery_name' => 'لودر کوماتسو PC200',
                'certificate_type' => 'معاینه فنی'
            ],
            [
                'machinery_name' => 'کامیون کمپرسی VOLVO',
                'certificate_type' => 'بیمه نامه'
            ]
        ];
    }
}