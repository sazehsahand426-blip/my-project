<?php

class Elementor_Performance_Charts_Widget extends \Elementor\Widget_Base {
    
    public function get_name() {
        return 'hmf_performance_charts';
    }
    
    public function get_title() {
        return 'نمودارهای عملکرد';
    }
    
    public function get_icon() {
        return 'eicon-barcode';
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
            'chart_type',
            [
                'label' => 'نوع نمودار',
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => [
                    'working_hours' => 'ساعت کارکرد',
                    'fuel_consumption' => 'مصرف سوخت',
                    'maintenance' => 'تاریخچه تعمیرات',
                    'efficiency' => 'بازدهی'
                ],
                'default' => 'working_hours',
            ]
        );
        
        $this->add_control(
            'period',
            [
                'label' => 'بازه زمانی',
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => [
                    'week' => 'هفته گذشته',
                    'month' => 'ماه گذشته',
                    'quarter' => 'سه ماهه',
                    'year' => 'سال گذشته'
                ],
                'default' => 'month',
            ]
        );
        
        $this->add_control(
            'chart_height',
            [
                'label' => 'ارتفاع نمودار',
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range' => [
                    'px' => [
                        'min' => 200,
                        'max' => 600,
                    ],
                ],
                'default' => [
                    'unit' => 'px',
                    'size' => 300,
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
        
        $chart_data = $this->get_chart_data($machinery_id, $settings['chart_type'], $settings['period']);
        $chart_id = 'hmf-chart-' . uniqid();
        ?>
        
        <div class="hmf-performance-charts-widget">
            <div class="hmf-chart-header">
                <h4 class="hmf-chart-title"><?php echo $this->get_chart_title($settings['chart_type']); ?></h4>
                <div class="hmf-chart-period"><?php echo $this->get_period_label($settings['period']); ?></div>
            </div>
            
            <div class="hmf-chart-container">
                <canvas id="<?php echo esc_attr($chart_id); ?>" 
                        height="<?php echo esc_attr($settings['chart_height']['size']); ?>"
                        data-chart-data='<?php echo json_encode($chart_data); ?>'
                        data-chart-type="<?php echo esc_attr($this->get_chart_js_type($settings['chart_type'])); ?>">
                </canvas>
            </div>
            
            <div class="hmf-chart-stats">
                <?php echo $this->render_chart_stats($chart_data); ?>
            </div>
        </div>
        
        <style>
        .hmf-performance-charts-widget {
            direction: rtl;
            text-align: right;
            font-family: Tahoma, Arial, sans-serif;
            padding: 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .hmf-chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .hmf-chart-title {
            margin: 0;
            font-size: 16px;
            color: #333;
        }
        
        .hmf-chart-period {
            font-size: 12px;
            color: #666;
            background: #f8f9fa;
            padding: 4px 8px;
            border-radius: 12px;
        }
        
        .hmf-chart-container {
            margin-bottom: 20px;
        }
        
        .hmf-chart-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 10px;
        }
        
        .hmf-stat-card {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 6px;
            text-align: center;
        }
        
        .hmf-stat-value {
            display: block;
            font-size: 18px;
            font-weight: bold;
            color: #2c5aa0;
            margin-bottom: 5px;
        }
        
        .hmf-stat-label {
            display: block;
            font-size: 11px;
            color: #666;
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
        
        <script>
        jQuery(document).ready(function($) {
            var chartId = '<?php echo $chart_id; ?>';
            var canvas = document.getElementById(chartId);
            var chartData = JSON.parse(canvas.dataset.chartData);
            var chartType = canvas.dataset.chartType;
            
            if (window.Chart && chartData) {
                new Chart(canvas, {
                    type: chartType,
                    data: chartData,
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'top',
                                rtl: true,
                                labels: {
                                    font: {
                                        family: 'Tahoma'
                                    }
                                }
                            },
                            tooltip: {
                                rtl: true,
                                bodyFont: {
                                    family: 'Tahoma'
                                },
                                titleFont: {
                                    family: 'Tahoma'
                                }
                            }
                        },
                        scales: {
                            x: {
                                ticks: {
                                    font: {
                                        family: 'Tahoma'
                                    }
                                }
                            },
                            y: {
                                ticks: {
                                    font: {
                                        family: 'Tahoma'
                                    }
                                }
                            }
                        }
                    }
                });
            }
        });
        </script>
        <?php
    }
    
    private function get_chart_data($machinery_id, $chart_type, $period) {
        // داده‌های نمونه - در پیاده‌سازی واقعی از دیتابیس گرفته می‌شود
        switch ($chart_type) {
            case 'working_hours':
                return $this->get_working_hours_chart_data();
            case 'fuel_consumption':
                return $this->get_fuel_consumption_chart_data();
            case 'maintenance':
                return $this->get_maintenance_chart_data();
            case 'efficiency':
                return $this->get_efficiency_chart_data();
            default:
                return $this->get_working_hours_chart_data();
        }
    }
    
    private function get_working_hours_chart_data() {
        return [
            'labels' => ['هفته ۱', 'هفته ۲', 'هفته ۳', 'هفته ۴'],
            'datasets' => [
                [
                    'label' => 'ساعت کارکرد',
                    'data' => [42, 38, 45, 40],
                    'backgroundColor' => 'rgba(76, 175, 80, 0.2)',
                    'borderColor' => 'rgba(76, 175, 80, 1)',
                    'borderWidth' => 2,
                    'fill' => true
                ]
            ]
        ];
    }
    
    private function get_fuel_consumption_chart_data() {
        return [
            'labels' => ['هفته ۱', 'هفته ۲', 'هفته ۳', 'هفته ۴'],
            'datasets' => [
                [
                    'label' => 'مصرف سوخت (لیتر)',
                    'data' => [320, 280, 350, 310],
                    'backgroundColor' => 'rgba(255, 152, 0, 0.2)',
                    'borderColor' => 'rgba(255, 152, 0, 1)',
                    'borderWidth' => 2,
                    'fill' => true
                ]
            ]
        ];
    }
    
    private function get_maintenance_chart_data() {
        return [
            'labels' => ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور'],
            'datasets' => [
                [
                    'label' => 'تعداد تعمیرات',
                    'data' => [2, 1, 3, 2, 1, 4],
                    'backgroundColor' => 'rgba(244, 67, 54, 0.2)',
                    'borderColor' => 'rgba(244, 67, 54, 1)',
                    'borderWidth' => 2,
                    'fill' => true
                ]
            ]
        ];
    }
    
    private function get_efficiency_chart_data() {
        return [
            'labels' => ['هفته ۱', 'هفته ۲', 'هفته ۳', 'هفته ۴'],
            'datasets' => [
                [
                    'label' => 'بازدهی (لیتر/ساعت)',
                    'data' => [7.6, 7.4, 7.8, 7.7],
                    'backgroundColor' => 'rgba(33, 150, 243, 0.2)',
                    'borderColor' => 'rgba(33, 150, 243, 1)',
                    'borderWidth' => 2,
                    'fill' => true
                ]
            ]
        ];
    }
    
    private function get_chart_title($chart_type) {
        $titles = [
            'working_hours' => 'ساعت کارکرد هفتگی',
            'fuel_consumption' => 'مصرف سوخت هفتگی',
            'maintenance' => 'تعداد تعمیرات ماهانه',
            'efficiency' => 'بازدهی سوخت'
        ];
        
        return $titles[$chart_type] ?? 'نمودار عملکرد';
    }
    
    private function get_chart_js_type($chart_type) {
        // همه نمودارها خطی هستند جز maintenance که میله‌ای است
        return $chart_type === 'maintenance' ? 'bar' : 'line';
    }
    
    private function get_period_label($period) {
        $labels = [
            'week' => 'هفته گذشته',
            'month' => 'ماه گذشته',
            'quarter' => 'سه ماهه',
            'year' => 'سال گذشته'
        ];
        
        return $labels[$period] ?? 'ماه گذشته';
    }
    
    private function render_chart_stats($chart_data) {
        if (empty($chart_data['datasets'][0]['data'])) {
            return '';
        }
        
        $data = $chart_data['datasets'][0]['data'];
        $total = array_sum($data);
        $average = $total / count($data);
        $max = max($data);
        $min = min($data);
        
        return '
            <div class="hmf-stat-card">
                <span class="hmf-stat-value">' . round($total, 1) . '</span>
                <span class="hmf-stat-label">جمع کل</span>
            </div>
            <div class="hmf-stat-card">
                <span class="hmf-stat-value">' . round($average, 1) . '</span>
                <span class="hmf-stat-label">میانگین</span>
            </div>
            <div class="hmf-stat-card">
                <span class="hmf-stat-value">' . round($max, 1) . '</span>
                <span class="hmf-stat-label">بیشترین</span>
            </div>
            <div class="hmf-stat-card">
                <span class="hmf-stat-value">' . round($min, 1) . '</span>
                <span class="hmf-stat-label">کمترین</span>
            </div>
        ';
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