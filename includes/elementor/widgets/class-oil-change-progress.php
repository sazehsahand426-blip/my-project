<?php

class Elementor_Oil_Change_Progress_Widget extends \Elementor\Widget_Base {
    
    public function get_name() {
        return 'hmf_oil_change_progress';
    }
    
    public function get_title() {
        return 'نوار پیشرفت تعویض روغن';
    }
    
    public function get_icon() {
        return 'eicon-progress-tracker';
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
            'show_remaining_hours',
            [
                'label' => 'نمایش ساعت باقیمانده',
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => 'بله',
                'label_off' => 'خیر',
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );
        
        $this->add_control(
            'show_alert',
            [
                'label' => 'نمایش هشدار',
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => 'بله',
                'label_off' => 'خیر',
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );
        
        $this->end_controls_section();
        
        // استایل نوار پیشرفت
        $this->start_controls_section(
            'progress_style_section',
            [
                'label' => 'استایل نوار',
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );
        
        $this->add_control(
            'progress_height',
            [
                'label' => 'ارتفاع نوار',
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range' => [
                    'px' => [
                        'min' => 10,
                        'max' => 50,
                    ],
                ],
                'default' => [
                    'unit' => 'px',
                    'size' => 20,
                ],
                'selectors' => [
                    '{{WRAPPER}} .hmf-oil-progress-bar' => 'height: {{SIZE}}{{UNIT}};',
                ],
            ]
        );
        
        $this->add_control(
            'progress_background',
            [
                'label' => 'پس‌زمینه نوار',
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .hmf-oil-progress-bar' => 'background-color: {{VALUE}}',
                ],
                'default' => '#f0f0f0',
            ]
        );
        
        $this->add_control(
            'progress_color_normal',
            [
                'label' => 'رنگ نرمال',
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#4CAF50',
                'condition' => [
                    'show_alert' => 'yes',
                ],
            ]
        );
        
        $this->add_control(
            'progress_color_warning',
            [
                'label' => 'رنگ هشدار',
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#FF9800',
                'condition' => [
                    'show_alert' => 'yes',
                ],
            ]
        );
        
        $this->add_control(
            'progress_color_danger',
            [
                'label' => 'رنگ خطر',
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#F44336',
                'condition' => [
                    'show_alert' => 'yes',
                ],
            ]
        );
        
        $this->add_control(
            'progress_border_radius',
            [
                'label' => 'شعاع حاشیه',
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range' => [
                    'px' => [
                        'min' => 0,
                        'max' => 20,
                    ],
                ],
                'selectors' => [
                    '{{WRAPPER}} .hmf-oil-progress-bar' => 'border-radius: {{SIZE}}{{UNIT}};',
                    '{{WRAPPER}} .hmf-oil-progress-fill' => 'border-radius: {{SIZE}}{{UNIT}};',
                ],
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
        
        $maintenance_calculator = new HMF_Maintenance_Calculator();
        $oil_change_data = $maintenance_calculator->check_oil_change_alert($machinery_id);
        
        $percentage = $oil_change_data['percentage'];
        $remaining_hours = $oil_change_data['remaining_hours'];
        $alert_level = $oil_change_data['alert_level'];
        
        // تعیین رنگ بر اساس سطح هشدار
        $progress_color = $settings['progress_color_normal'];
        if ($alert_level === 'medium') {
            $progress_color = $settings['progress_color_warning'];
        } elseif ($alert_level === 'high' || $alert_level === 'critical') {
            $progress_color = $settings['progress_color_danger'];
        }
        ?>
        
        <div class="hmf-oil-change-widget">
            <div class="hmf-oil-progress-header">
                <h4 class="hmf-progress-title">وضعیت تعویض روغن</h4>
                <?php if ($settings['show_remaining_hours'] === 'yes'): ?>
                <div class="hmf-remaining-hours">
                    <?php echo esc_html($remaining_hours); ?> ساعت باقیمانده
                </div>
                <?php endif; ?>
            </div>
            
            <div class="hmf-oil-progress-bar">
                <div class="hmf-oil-progress-fill" 
                     style="width: <?php echo esc_attr($percentage); ?>%; background-color: <?php echo esc_attr($progress_color); ?>">
                </div>
            </div>
            
            <div class="hmf-oil-progress-labels">
                <span class="hmf-label-start">تعویض جدید</span>
                <span class="hmf-label-end">تعویض لازم</span>
            </div>
            
            <?php if ($settings['show_alert'] === 'yes' && $alert_level !== 'none'): ?>
            <div class="hmf-oil-alert hmf-alert-<?php echo esc_attr($alert_level); ?>">
                <?php echo $this->get_alert_message($alert_level, $remaining_hours); ?>
            </div>
            <?php endif; ?>
            
            <div class="hmf-oil-stats">
                <div class="hmf-stat">
                    <span class="hmf-stat-label">ساعت کارکرد:</span>
                    <span class="hmf-stat-value"><?php echo esc_html($oil_change_data['total_hours']); ?> ساعت</span>
                </div>
                <div class="hmf-stat">
                    <span class="hmf-stat-label">درصد پیشرفت:</span>
                    <span class="hmf-stat-value"><?php echo round($percentage, 1); ?>%</span>
                </div>
            </div>
        </div>
        
        <style>
        .hmf-oil-change-widget {
            direction: rtl;
            text-align: right;
            font-family: Tahoma, Arial, sans-serif;
            padding: 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .hmf-oil-progress-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .hmf-progress-title {
            margin: 0;
            font-size: 16px;
            color: #333;
        }
        
        .hmf-remaining-hours {
            font-size: 14px;
            font-weight: bold;
            color: #2c5aa0;
        }
        
        .hmf-oil-progress-bar {
            background: #f0f0f0;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 10px;
            position: relative;
        }
        
        .hmf-oil-progress-fill {
            height: 100%;
            transition: width 0.5s ease, background-color 0.5s ease;
        }
        
        .hmf-oil-progress-labels {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            font-size: 12px;
            color: #666;
        }
        
        .hmf-oil-alert {
            padding: 10px 15px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-size: 14px;
        }
        
        .hmf-alert-medium {
            background: #fff3e0;
            border: 1px solid #ff9800;
            color: #ef6c00;
        }
        
        .hmf-alert-high {
            background: #ffebee;
            border: 1px solid #f44336;
            color: #c62828;
        }
        
        .hmf-alert-critical {
            background: #f44336;
            border: 1px solid #d32f2f;
            color: white;
            font-weight: bold;
        }
        
        .hmf-oil-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        
        .hmf-stat {
            display: flex;
            justify-content: space-between;
            padding: 8px 12px;
            background: #f8f9fa;
            border-radius: 4px;
            font-size: 12px;
        }
        
        .hmf-stat-label {
            color: #666;
        }
        
        .hmf-stat-value {
            font-weight: bold;
            color: #333;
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
    
    private function get_alert_message($alert_level, $remaining_hours) {
        $messages = [
            'medium' => '⚠️ دستگاه به زودی نیاز به تعویض روغن دارد',
            'high' => '🚨 دستگاه نیاز فوری به تعویض روغن دارد',
            'critical' => '🔥 تعویض روغن overdue! اقدام فوری لازم است'
        ];
        
        return $messages[$alert_level] ?? '';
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