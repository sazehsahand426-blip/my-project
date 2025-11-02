<?php

class Elementor_Machinery_Card_Widget extends \Elementor\Widget_Base {
    
    public function get_name() {
        return 'hmf_machinery_card';
    }
    
    public function get_title() {
        return 'کارت دستگاه';
    }
    
    public function get_icon() {
        return 'eicon-cards';
    }
    
    public function get_categories() {
        return ['hmf-widgets'];
    }
    
    public function get_keywords() {
        return ['ماشین آلات', 'دستگاه', 'کارت', 'ناوگان'];
    }
    
    protected function _register_controls() {
        // بخش محتوا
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
            'show_image',
            [
                'label' => 'نمایش تصویر',
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => 'بله',
                'label_off' => 'خیر',
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );
        
        $this->add_control(
            'show_status',
            [
                'label' => 'نمایش وضعیت',
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => 'بله',
                'label_off' => 'خیر',
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );
        
        $this->add_control(
            'show_health',
            [
                'label' => 'نمایش سلامت',
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => 'بله',
                'label_off' => 'خیر',
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );
        
        $this->add_control(
            'show_oil_change',
            [
                'label' => 'نمایش تعویض روغن',
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => 'بله',
                'label_off' => 'خیر',
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );
        
        $this->end_controls_section();
        
        // بخش استایل
        $this->start_controls_section(
            'style_section',
            [
                'label' => 'استایل',
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );
        
        $this->add_control(
            'card_background',
            [
                'label' => 'پس‌زمینه کارت',
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .hmf-machinery-card-elementor' => 'background-color: {{VALUE}}',
                ],
                'default' => '#ffffff',
            ]
        );
        
        $this->add_control(
            'card_padding',
            [
                'label' => 'فاصله داخلی',
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'selectors' => [
                    '{{WRAPPER}} .hmf-machinery-card-elementor' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );
        
        $this->add_group_control(
            \Elementor\Group_Control_Border::get_type(),
            [
                'name' => 'card_border',
                'selector' => '{{WRAPPER}} .hmf-machinery-card-elementor',
                'separator' => 'before',
            ]
        );
        
        $this->add_group_control(
            \Elementor\Group_Control_Box_Shadow::get_type(),
            [
                'name' => 'card_shadow',
                'selector' => '{{WRAPPER}} .hmf-machinery-card-elementor',
            ]
        );
        
        $this->add_control(
            'card_border_radius',
            [
                'label' => 'شعاع حاشیه',
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'selectors' => [
                    '{{WRAPPER}} .hmf-machinery-card-elementor' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );
        
        $this->end_controls_section();
        
        // استایل عنوان
        $this->start_controls_section(
            'title_style_section',
            [
                'label' => 'عنوان',
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );
        
        $this->add_control(
            'title_color',
            [
                'label' => 'رنگ عنوان',
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .hmf-machinery-title' => 'color: {{VALUE}}',
                ],
            ]
        );
        
        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'title_typography',
                'selector' => '{{WRAPPER}} .hmf-machinery-title',
            ]
        );
        
        $this->add_control(
            'title_margin',
            [
                'label' => 'فاصله',
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'selectors' => [
                    '{{WRAPPER}} .hmf-machinery-title' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );
        
        $this->end_controls_section();
        
        // استایل نوار پیشرفت
        $this->start_controls_section(
            'progress_style_section',
            [
                'label' => 'نوار پیشرفت',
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
                        'min' => 2,
                        'max' => 20,
                    ],
                ],
                'selectors' => [
                    '{{WRAPPER}} .hmf-progress-bar' => 'height: {{SIZE}}{{UNIT}};',
                ],
            ]
        );
        
        $this->add_control(
            'progress_background',
            [
                'label' => 'پس‌زمینه نوار',
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .hmf-progress-bar' => 'background-color: {{VALUE}}',
                ],
                'default' => '#f0f0f0',
            ]
        );
        
        $this->add_control(
            'progress_fill_color',
            [
                'label' => 'رنگ پر شدن',
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .hmf-progress-fill' => 'background-color: {{VALUE}}',
                ],
                'default' => '#4CAF50',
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
                    '{{WRAPPER}} .hmf-progress-bar' => 'border-radius: {{SIZE}}{{UNIT}};',
                    '{{WRAPPER}} .hmf-progress-fill' => 'border-radius: {{SIZE}}{{UNIT}};',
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
        
        $machinery_data = HMF_Database::get_machinery_data($machinery_id);
        $maintenance_calculator = new HMF_Maintenance_Calculator();
        $oil_change_data = $maintenance_calculator->check_oil_change_alert($machinery_id);
        
        if (!$machinery_data) {
            echo '<div class="hmf-widget-alert">دستگاه یافت نشد</div>';
            return;
        }
        
        $status = $machinery_data['status'] ?? 'active';
        $health_percentage = $machinery_data['health_percentage'] ?? 100;
        ?>
        
        <div class="hmf-machinery-card-elementor">
            <div class="hmf-card-header">
                <?php if ($settings['show_image'] === 'yes' && has_post_thumbnail($machinery_id)): ?>
                <div class="hmf-machinery-image">
                    <?php echo get_the_post_thumbnail($machinery_id, 'medium', ['class' => 'hmf-card-image']); ?>
                </div>
                <?php endif; ?>
                
                <?php if ($settings['show_status'] === 'yes'): ?>
                <div class="hmf-status-indicator <?php echo esc_attr($status); ?>">
                    <span class="hmf-status-dot"></span>
                    <?php echo $this->get_status_label($status); ?>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="hmf-card-body">
                <h3 class="hmf-machinery-title"><?php echo get_the_title($machinery_id); ?></h3>
                <p class="hmf-machinery-model"><?php echo esc_html($machinery_data['model'] ?? ''); ?></p>
                
                <?php if ($settings['show_health'] === 'yes'): ?>
                <div class="hmf-health-progress">
                    <div class="hmf-progress-label">
                        <span>سلامت دستگاه</span>
                        <span><?php echo esc_html($health_percentage); ?>%</span>
                    </div>
                    <div class="hmf-progress-bar">
                        <div class="hmf-progress-fill" style="width: <?php echo esc_attr($health_percentage); ?>%"></div>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($settings['show_oil_change'] === 'yes'): ?>
                <div class="hmf-oil-change-progress">
                    <div class="hmf-progress-label">
                        <span>تعویض روغن</span>
                        <span><?php echo esc_html($oil_change_data['remaining_hours']); ?> ساعت باقیمانده</span>
                    </div>
                    <div class="hmf-progress-bar">
                        <div class="hmf-progress-fill oil-change" 
                             style="width: <?php echo esc_attr($oil_change_data['percentage']); ?>%"></div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="hmf-card-footer">
                <a href="<?php echo get_permalink($machinery_id); ?>" class="hmf-view-details-btn">
                    مشاهده جزئیات
                </a>
            </div>
        </div>
        
        <style>
        .hmf-machinery-card-elementor {
            direction: rtl;
            text-align: right;
            font-family: Tahoma, Arial, sans-serif;
        }
        
        .hmf-card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .hmf-machinery-image {
            flex: 0 0 80px;
        }
        
        .hmf-card-image {
            width: 100%;
            height: auto;
            border-radius: 8px;
        }
        
        .hmf-status-indicator {
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
        }
        
        .hmf-status-indicator.active { background: #e8f5e8; color: #2e7d32; }
        .hmf-status-indicator.inactive { background: #f5f5f5; color: #666; }
        .hmf-status-indicator.maintenance { background: #fff3e0; color: #ef6c00; }
        .hmf-status-indicator.reserved { background: #e3f2fd; color: #1565c0; }
        
        .hmf-status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
        }
        
        .hmf-status-indicator.active .hmf-status-dot { background: #4caf50; }
        .hmf-status-indicator.inactive .hmf-status-dot { background: #9e9e9e; }
        .hmf-status-indicator.maintenance .hmf-status-dot { background: #ff9800; }
        .hmf-status-indicator.reserved .hmf-status-dot { background: #2196f3; }
        
        .hmf-machinery-title {
            margin: 0 0 5px 0;
            font-size: 18px;
            font-weight: bold;
            color: #333;
        }
        
        .hmf-machinery-model {
            margin: 0 0 15px 0;
            color: #666;
            font-size: 14px;
        }
        
        .hmf-health-progress,
        .hmf-oil-change-progress {
            margin-bottom: 15px;
        }
        
        .hmf-progress-label {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 5px;
            font-size: 12px;
            color: #666;
        }
        
        .hmf-progress-bar {
            background: #f0f0f0;
            border-radius: 4px;
            overflow: hidden;
            height: 8px;
        }
        
        .hmf-progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #4CAF50, #8BC34A);
            transition: width 0.3s ease;
        }
        
        .hmf-progress-fill.oil-change {
            background: linear-gradient(90deg, #FF9800, #FFC107);
        }
        
        .hmf-card-footer {
            margin-top: 20px;
            text-align: left;
        }
        
        .hmf-view-details-btn {
            display: inline-block;
            padding: 8px 16px;
            background: #2c5aa0;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-size: 14px;
            transition: background 0.3s ease;
        }
        
        .hmf-view-details-btn:hover {
            background: #1e3d6f;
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
    
    private function get_status_label($status) {
        $labels = [
            'active' => 'فعال',
            'inactive' => 'غیرفعال',
            'maintenance' => 'در حال تعمیر',
            'reserved' => 'رزرو شده'
        ];
        
        return $labels[$status] ?? $status;
    }
}