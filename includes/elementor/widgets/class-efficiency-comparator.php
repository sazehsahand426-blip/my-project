<?php

class Elementor_Efficiency_Comparator_Widget extends \Elementor\Widget_Base {
    
    public function get_name() {
        return 'hmf_efficiency_comparator';
    }
    
    public function get_title() {
        return 'مقایسه بازدهی';
    }
    
    public function get_icon() {
        return 'eicon-insert-image';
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
            'machinery_ids',
            [
                'label' => 'انتخاب دستگاه‌ها',
                'type' => \Elementor\Controls_Manager::SELECT2,
                'options' => $this->get_machinery_options(),
                'default' => '',
                'multiple' => true,
                'label_block' => true,
            ]
        );
        
        $this->add_control(
            'comparison_type',
            [
                'label' => 'نوع مقایسه',
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => [
                    'fuel_efficiency' => 'بازدهی سوخت',
                    'working_hours' => 'ساعت کارکرد',
                    'maintenance_cost' => 'هزینه تعمیرات',
                    'health_score' => 'امتیاز سلامت'
                ],
                'default' => 'fuel_efficiency',
            ]
        );
        
        $this->add_control(
            'period',
            [
                'label' => 'بازه زمانی',
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => [
                    'month' => 'ماه جاری',
                    'quarter' => 'سه ماهه',
                    'year' => 'سال جاری'
                ],
                'default' => 'month',
            ]
        );
        
        $this->end_controls_section();
    }
    
    protected function render() {
        $settings = $this->get_settings_for_display();
        $machinery_ids = $settings['machinery_ids'];
        
        if (empty($machinery_ids)) {
            echo '<div class="hmf-widget-alert">لطفاً حداقل یک دستگاه انتخاب کنید</div>';
            return;
        }
        
        $comparison_data = $this->get_comparison_data($machinery_ids, $settings['comparison_type'], $settings['period']);
        $chart_id = 'hmf-comparison-chart-' . uniqid();
        ?>
        
        <div class="hmf-efficiency-comparator-widget">
            <div class="hmf-comparator-header">
                <h4 class="hmf-comparator-title"><?php echo $this->get_comparison_title($settings['comparison_type']); ?></h4>
                <div class="hmf-comparator-period"><?php echo $this->get_period_label($settings['period']); ?></div>
            </div>
            
            <div class="hmf-comparison-chart">
                <canvas id="<?php echo esc_attr($chart_id); ?>" 
                        data-chart-data='<?php echo json_encode($comparison_data); ?>'>
                </canvas>
            </div>
            
            <div class="hmf-comparison-table">
                <table>
                    <thead>
                        <tr>
                            <th>دستگاه</th>
                            <th>مقدار</th>
                            <th>رتبه</th>
                            <th>وضعیت</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php echo $this->render_comparison_table($comparison_data); ?>
                    </tbody>
                </table>
            </div>
            
            <div class="hmf-comparison-summary">
                <?php echo $this->render_comparison_summary($comparison_data); ?>
            </div>
        </div>
        
        <style>
        .hmf-efficiency-comparator-widget {
            direction: rtl;
            text-align: right;
            font-family: Tahoma, Arial, sans-serif;
            padding: 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .hmf-comparator-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .hmf-comparator-title {
            margin: 0;
            font-size: 16px;
            color: #333;
        }
        
        .hmf-comparator-period {
            font-size: 12px;
            color: #666;
            background: #f8f9fa;
            padding: 4px 8px;
            border-radius: 12px;
        }
        
        .hmf-comparison-chart {
            height: 250px;
            margin-bottom: 20px;
        }
        
        .hmf-comparison-table {
            margin-bottom: 20px;
            overflow-x: auto;
        }
        
        .hmf-comparison-table table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }
        
        .hmf-comparison-table th {
            background: #f8f9fa;
            padding: 10px;
            text-align: right;
            border-bottom: 2px solid #e0e0e0;
            color: #333;
            font-weight: bold;
        }
        
        .hmf-comparison-table td {
            padding: 10px;
            border-bottom: 1px solid #f0f0f0;
            text-align: right;
        }
        
        .hmf-comparison-table tr:hover {
            background: #f8f9fa;
        }
        
        .hmf-rank-badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: bold;
            color: white;
        }
        
        .hmf-rank-1 { background: #4caf50; }
        .hmf-rank-2 { background: #8bc34a; }
        .hmf-rank-3 { background: #cddc39; }
        .hmf-rank-4 { background: #ffc107; }
        .hmf-rank-5 { background: #ff9800; }
        
        .hmf-status-excellent { color: #4caf50; font-weight: bold; }
        .hmf-status-good { color: #8bc34a; }
        .hmf-status-average { color: #ff9800; }
        .hmf-status-poor { color: #f44336; font-weight: bold; }
        
        .hmf-comparison-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            padding-top: 15px;
            border-top: 1px solid #e0e0e0;
        }
        
        .hmf-summary-card {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
            text-align: center;
        }
        
        .hmf-summary-value {
            display: block;
            font-size: 20px;
            font-weight: bold;
            color: #2c5aa0;
            margin-bottom: 5px;
        }
        
        .hmf-summary-label {
            display: block;
            font-size: 12px;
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
            
            if (window.Chart && chartData) {
                new Chart(canvas, {
                    type: 'bar',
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
    
    private function get_comparison_data($machinery_ids, $comparison_type, $period) {
        $labels = [];
        $data = [];
        $backgroundColors = [
            'rgba(76, 175, 80, 0.7)',
            'rgba(33, 150, 243, 0.7)',
            'rgba(255, 152, 0, 0.7)',
            'rgba(156, 39, 176, 0.7)',
            'rgba(244, 67, 54, 0.7)'
        ];
        
        foreach ($machinery_ids as $index => $machinery_id) {
            $machinery_data = $this->get_machinery_comparison_data($machinery_id, $comparison_type, $period);
            $labels[] = $machinery_data['name'];
            $data[] = $machinery_data['value'];
        }
        
        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => $this->get_comparison_unit($comparison_type),
                    'data' => $data,
                    'backgroundColor' => array_slice($backgroundColors, 0, count($machinery_ids)),
                    'borderColor' => 'rgba(255, 255, 255, 0.8)',
                    'borderWidth' => 1
                ]
            ]
        ];
    }
    
    private function get_machinery_comparison_data($machinery_id, $comparison_type, $period) {
        // داده‌های نمونه - در پیاده‌سازی واقعی از دیتابیس گرفته می‌شود
        $sample_data = [
            'fuel_efficiency' => [7.2, 8.1, 6.8, 7.9, 7.5],
            'working_hours' => [160, 145, 180, 155, 170],
            'maintenance_cost' => [2500000, 1800000, 3200000, 2100000, 2900000],
            'health_score' => [85, 92, 78, 88, 82]
        ];
        
        $name = get_the_title($machinery_id);
        $random_index = array_rand($sample_data[$comparison_type]);
        $value = $sample_data[$comparison_type][$random_index];
        
        return [
            'name' => $name,
            'value' => $value
        ];
    }
    
    private function get_comparison_title($comparison_type) {
        $titles = [
            'fuel_efficiency' => 'مقایسه بازدهی سوخت',
            'working_hours' => 'مقایسه ساعت کارکرد',
            'maintenance_cost' => 'مقایسه هزینه تعمیرات',
            'health_score' => 'مقایسه امتیاز سلامت'
        ];
        
        return $titles[$comparison_type] ?? 'مقایسه عملکرد';
    }
    
    private function get_comparison_unit($comparison_type) {
        $units = [
            'fuel_efficiency' => 'لیتر/ساعت',
            'working_hours' => 'ساعت',
            'maintenance_cost' => 'ریال',
            'health_score' => 'امتیاز'
        ];
        
        return $units[$comparison_type] ?? '';
    }
    
    private function get_period_label($period) {
        $labels = [
            'month' => 'ماه جاری',
            'quarter' => 'سه ماهه',
            'year' => 'سال جاری'
        ];
        
        return $labels[$period] ?? 'ماه جاری';
    }
    
    private function render_comparison_table($comparison_data) {
        $rows = '';
        $data = $comparison_data['datasets'][0]['data'];
        $labels = $comparison_data['labels'];
        
        // مرتب‌سازی داده‌ها بر اساس مقدار
        $sorted_data = [];
        foreach ($data as $index => $value) {
            $sorted_data[] = [
                'label' => $labels[$index],
                'value' => $value,
                'index' => $index
            ];
        }
        
        usort($sorted_data, function($a, $b) {
            return $b['value'] - $a['value'];
        });
        
        foreach ($sorted_data as $rank => $item) {
            $status_class = $this->get_status_class($item['value'], $data);
            $status_text = $this->get_status_text($item['value'], $data);
            
            $rows .= '
                <tr>
                    <td>' . esc_html($item['label']) . '</td>
                    <td>' . number_format($item['value']) . ' ' . $this->get_comparison_unit('fuel_efficiency') . '</td>
                    <td><span class="hmf-rank-badge hmf-rank-' . ($rank + 1) . '">' . ($rank + 1) . '</span></td>
                    <td class="' . $status_class . '">' . $status_text . '</td>
                </tr>
            ';
        }
        
        return $rows;
    }
    
    private function render_comparison_summary($comparison_data) {
        $data = $comparison_data['datasets'][0]['data'];
        
        $average = array_sum($data) / count($data);
        $max = max($data);
        $min = min($data);
        $best = $comparison_data['labels'][array_search($max, $data)];
        $worst = $comparison_data['labels'][array_search($min, $data)];
        
        return '
            <div class="hmf-summary-card">
                <span class="hmf-summary-value">' . round($average, 1) . '</span>
                <span class="hmf-summary-label">میانگین</span>
            </div>
            <div class="hmf-summary-card">
                <span class="hmf-summary-value">' . round($max, 1) . '</span>
                <span class="hmf-summary-label">بهترین عملکرد</span>
            </div>
            <div class="hmf-summary-card">
                <span class="hmf-summary-value">' . round($min, 1) . '</span>
                <span class="hmf-summary-label">کمترین عملکرد</span>
            </div>
            <div class="hmf-summary-card">
                <span class="hmf-summary-value">' . esc_html($best) . '</span>
                <span class="hmf-summary-label">دستگاه برتر</span>
            </div>
        ';
    }
    
    private function get_status_class($value, $all_data) {
        $max = max($all_data);
        $min = min($all_data);
        $range = $max - $min;
        
        if ($value >= $max - ($range * 0.25)) {
            return 'hmf-status-excellent';
        } elseif ($value >= $max - ($range * 0.5)) {
            return 'hmf-status-good';
        } elseif ($value >= $max - ($range * 0.75)) {
            return 'hmf-status-average';
        } else {
            return 'hmf-status-poor';
        }
    }
    
    private function get_status_text($value, $all_data) {
        $max = max($all_data);
        
        if ($value == $max) {
            return 'عالی';
        } elseif ($value >= $max * 0.9) {
            return 'خیلی خوب';
        } elseif ($value >= $max * 0.7) {
            return 'خوب';
        } elseif ($value >= $max * 0.5) {
            return 'متوسط';
        } else {
            return 'نیاز بهبود';
        }
    }
    
    private function get_machinery_options() {
        $options = [];
        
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