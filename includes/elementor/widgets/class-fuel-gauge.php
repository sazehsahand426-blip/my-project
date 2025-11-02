<?php

class Elementor_Fuel_Gauge_Widget extends \Elementor\Widget_Base {
    
    public function get_name() {
        return 'hmf_fuel_gauge';
    }
    
    public function get_title() {
        return 'گیج سوخت';
    }
    
    public function get_icon() {
        return 'eicon-counter-circle';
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
            'current_consumption',
            [
                'label' => 'مصرف فعلی (لیتر/ساعت)',
                'type' => \Elementor\Controls_Manager::NUMBER,
                'min' => 0,
                'step' => 0.1,
                'default' => 8.5,
            ]
        );
        
        $this->add_control(
            'average_consumption',
            [
                'label' => 'میانگین مصرف (لیتر/ساعت)',
                'type' => \Elementor\Controls_Manager::NUMBER,
                'min' => 0,
                'step' => 0.1,
                'default' => 7.2,
            ]
        );
        
        $this->add_control(
            'daily_consumption',
            [
                'label' => 'مصرف روزانه (لیتر)',
                'type' => \Elementor\Controls_Manager::NUMBER,
                'min' => 0,
                'step' => 1,
                'default' => 58,
            ]
        );
        
        $this->add_control(
            'monthly_consumption',
            [
                'label' => 'مصرف ماهانه (لیتر)',
                'type' => \Elementor\Controls_Manager::NUMBER,
                'min' => 0,
                'step' => 1,
                'default' => 1200,
            ]
        );
        
        $this->end_controls_section();
        
        // استایل گیج
        $this->start_controls_section(
            'gauge_style_section',
            [
                'label' => 'استایل گیج',
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );
        
        $this->add_control(
            'gauge_size',
            [
                'label' => 'اندازه گیج',
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range' => [
                    'px' => [
                        'min' => 100,
                        'max' => 300,
                    ],
                ],
                'default' => [
                    'unit' => 'px',
                    'size' => 200,
                ],
                'selectors' => [
                    '{{WRAPPER}} .hmf-gauge-container' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
                ],
            ]
        );
        
        $this->end_controls_section();
    }
    
    protected function render() {
        $settings = $this->get_settings_for_display();
        $needle_angle = $this->calculate_needle_angle($settings['current_consumption']);
        ?>
        
        <div class="hmf-fuel-gauge">
            <div class="hmf-gauge-container">
                <div class="hmf-gauge-background">
                    <div class="hmf-gauge-arc"></div>
                    <div class="hmf-gauge-needle" style="transform: rotate(<?php echo esc_attr($needle_angle); ?>deg);"></div>
                    <div class="hmf-gauge-center"></div>
                </div>
                
                <div class="hmf-gauge-info">
                    <div class="hmf-current-consumption">
                        <span class="hmf-value"><?php echo esc_html($settings['current_consumption']); ?></span>
                        <span class="hmf-unit">لیتر/ساعت</span>
                    </div>
                    
                    <div class="hmf-average-consumption">
                        میانگین: <?php echo esc_html($settings['average_consumption']); ?> لیتر/ساعت
                    </div>
                </div>
            </div>
            
            <div class="hmf-consumption-stats">
                <div class="hmf-stat-item">
                    <span class="hmf-stat-label">مصرف روزانه</span>
                    <span class="hmf-stat-value"><?php echo esc_html($settings['daily_consumption']); ?> لیتر</span>
                </div>
                <div class="hmf-stat-item">
                    <span class="hmf-stat-label">مصرف ماهانه</span>
                    <span class="hmf-stat-value"><?php echo esc_html($settings['monthly_consumption']); ?> لیتر</span>
                </div>
            </div>
        </div>
        
        <style>
        .hmf-fuel-gauge {
            text-align: center;
            padding: 20px;
            direction: rtl;
            font-family: Tahoma, Arial, sans-serif;
        }
        
        .hmf-gauge-container {
            position: relative;
            margin: 0 auto 20px;
        }
        
        .hmf-gauge-background {
            position: relative;
            width: 100%;
            height: 100%;
        }
        
        .hmf-gauge-arc {
            width: 100%;
            height: 100%;
            border: 20px solid transparent;
            border-top: 20px solid #4CAF50;
            border-right: 20px solid #FFC107;
            border-bottom: 20px solid #FF9800;
            border-left: 20px solid #F44336;
            border-radius: 50%;
            transform: rotate(-135deg);
            position: absolute;
            top: 0;
            left: 0;
        }
        
        .hmf-gauge-needle {
            position: absolute;
            bottom: 50%;
            left: 50%;
            width: 4px;
            height: 45%;
            background: #333;
            transform-origin: bottom center;
            transform: translateX(-50%) rotate(0deg);
            transition: transform 0.5s ease;
            z-index: 2;
        }
        
        .hmf-gauge-center {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            background: #333;
            border-radius: 50%;
            transform: translate(-50%, -50%);
            z-index: 3;
        }
        
        .hmf-gauge-info {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
            z-index: 1;
        }
        
        .hmf-current-consumption {
            margin-bottom: 5px;
        }
        
        .hmf-value {
            font-size: 24px;
            font-weight: bold;
            color: #333;
            display: block;
        }
        
        .hmf-unit {
            font-size: 12px;
            color: #666;
        }
        
        .hmf-average-consumption {
            font-size: 12px;
            color: #666;
        }
        
        .hmf-consumption-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            max-width: 300px;
            margin: 0 auto;
        }
        
        .hmf-stat-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }
        
        .hmf-stat-label {
            display: block;
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .hmf-stat-value {
            display: block;
            font-size: 16px;
            font-weight: bold;
            color: #2c5aa0;
        }
        
        @media (max-width: 480px) {
            .hmf-consumption-stats {
                grid-template-columns: 1fr;
            }
        }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            // انیمیشن حرکت عقربه
            $('.hmf-gauge-needle').css('transition', 'transform 1.5s ease-out');
        });
        </script>
        <?php
    }
    
    private function calculate_needle_angle($consumption) {
        // محدوده مصرف: 0 تا 20 لیتر/ساعت
        $min_consumption = 0;
        $max_consumption = 20;
        
        // محدوده زاویه: -135 تا 135 درجه
        $min_angle = -135;
        $max_angle = 135;
        
        // محاسبه زاویه
        $consumption = max($min_consumption, min($max_consumption, $consumption));
        $percentage = ($consumption - $min_consumption) / ($max_consumption - $min_consumption);
        $angle = $min_angle + ($max_angle - $min_angle) * $percentage;
        
        return $angle;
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