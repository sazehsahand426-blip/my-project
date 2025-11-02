<?php

class HMF_Report_Generator {
    
    private $tcpdf_loaded = false;
    
    public function __construct() {
        add_action('wp_ajax_hmf_generate_report', array($this, 'ajax_generate_report'));
        add_action('wp_ajax_hmf_export_report_pdf', array($this, 'ajax_export_report_pdf'));
        add_action('wp_ajax_hmf_get_report_data', array($this, 'ajax_get_report_data'));
        
        // بررسی وجود کتابخانه TCPDF
        $this->tcpdf_loaded = $this->check_tcpdf_availability();
    }
    
    public function generate_machinery_report($machinery_id, $report_type = 'monthly', $start_date = null, $end_date = null) {
        $machinery_data = $this->get_machinery_data($machinery_id);
        $performance_data = $this->get_performance_data($machinery_id, $report_type, $start_date, $end_date);
        $maintenance_data = $this->get_maintenance_history($machinery_id, $start_date, $end_date);
        $hse_data = $this->get_hse_data($machinery_id, $start_date, $end_date);
        $financial_data = $this->get_financial_data($machinery_id, $start_date, $end_date);
        
        ob_start();
        ?>
        <!DOCTYPE html>
        <html dir="rtl" lang="fa-IR">
        <head>
            <meta charset="utf-8">
            <title>گزارش دستگاه - <?php echo esc_html($machinery_data['name']); ?></title>
            <style>
                <?php echo $this->get_report_styles(); ?>
            </style>
        </head>
        <body>
            <div class="hmf-report-container">
                <!-- هدر گزارش -->
                <div class="hmf-report-header">
                    <div class="hmf-company-info">
                        <div class="hmf-company-logo">
                            <?php echo $this->get_company_logo(); ?>
                        </div>
                        <div class="hmf-company-details">
                            <h1><?php echo esc_html(get_option('hmf_company_name', 'شرکت ما')); ?></h1>
                            <p><?php echo esc_html(get_option('hmf_company_address', 'آدرس شرکت')); ?></p>
                            <p>تلفن: <?php echo esc_html(get_option('hmf_company_phone', '0000-0000')); ?></p>
                        </div>
                    </div>
                    <div class="hmf-report-title">
                        <h2>گزارش عملکرد دستگاه</h2>
                        <p>دوره: <?php echo $this->get_persian_date_range($report_type, $start_date, $end_date); ?></p>
                        <p>تاریخ تهیه گزارش: <?php echo $this->get_current_jalali_date(); ?></p>
                    </div>
                </div>
                
                <!-- اطلاعات دستگاه -->
                <div class="hmf-section">
                    <h3 class="hmf-section-title">مشخصات دستگاه</h3>
                    <div class="hmf-machinery-info">
                        <table class="hmf-info-table">
                            <tr>
                                <td width="25%">نام دستگاه:</td>
                                <td width="25%"><strong><?php echo esc_html($machinery_data['name']); ?></strong></td>
                                <td width="25%">مدل:</td>
                                <td width="25%"><?php echo esc_html($machinery_data['model']); ?></td>
                            </tr>
                            <tr>
                                <td>شماره سریال:</td>
                                <td><?php echo esc_html($machinery_data['serial_number']); ?></td>
                                <td>سال ساخت:</td>
                                <td><?php echo esc_html($machinery_data['manufacture_year']); ?></td>
                            </tr>
                            <tr>
                                <td>پروژه فعلی:</td>
                                <td><?php echo esc_html($machinery_data['current_project']); ?></td>
                                <td>اپراتور:</td>
                                <td><?php echo esc_html($machinery_data['current_operator']); ?></td>
                            </tr>
                            <tr>
                                <td>وضعیت دستگاه:</td>
                                <td>
                                    <span class="hmf-status-badge <?php echo esc_attr($machinery_data['status']); ?>">
                                        <?php echo $this->get_status_label($machinery_data['status']); ?>
                                    </span>
                                </td>
                                <td>درصد سلامت:</td>
                                <td>
                                    <div class="hmf-health-display">
                                        <div class="hmf-health-bar">
                                            <div class="hmf-health-fill" style="width: <?php echo esc_attr($machinery_data['health_percentage']); ?>%"></div>
                                        </div>
                                        <span class="hmf-health-value"><?php echo esc_html($machinery_data['health_percentage']); ?>%</span>
                                    </div>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <!-- آمار عملکرد -->
                <div class="hmf-section">
                    <h3 class="hmf-section-title">آمار عملکرد</h3>
                    <div class="hmf-performance-stats">
                        <div class="hmf-stat-grid">
                            <div class="hmf-stat-card">
                                <div class="hmf-stat-icon">⏱️</div>
                                <div class="hmf-stat-value"><?php echo esc_html($performance_data['total_hours']); ?></div>
                                <div class="hmf-stat-label">ساعت کارکرد</div>
                            </div>
                            <div class="hmf-stat-card">
                                <div class="hmf-stat-icon">⛽</div>
                                <div class="hmf-stat-value"><?php echo esc_html($performance_data['total_fuel']); ?></div>
                                <div class="hmf-stat-label">مصرف سوخت (لیتر)</div>
                            </div>
                            <div class="hmf-stat-card">
                                <div class="hmf-stat-icon">📊</div>
                                <div class="hmf-stat-value"><?php echo esc_html($performance_data['efficiency']); ?></div>
                                <div class="hmf-stat-label">بازدهی (لیتر/ساعت)</div>
                            </div>
                            <div class="hmf-stat-card">
                                <div class="hmf-stat-icon">🔧</div>
                                <div class="hmf-stat-value"><?php echo esc_html($performance_data['maintenance_count']); ?></div>
                                <div class="hmf-stat-label">تعداد تعمیرات</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- نمودارهای عملکرد -->
                <div class="hmf-section">
                    <h3 class="hmf-section-title">نمودارهای عملکرد</h3>
                    <div class="hmf-charts-grid">
                        <div class="hmf-chart-container">
                            <h4>کارکرد ماهانه (ساعت)</h4>
                            <div class="hmf-chart-placeholder">
                                <?php echo $this->render_working_hours_chart($performance_data['monthly_hours']); ?>
                            </div>
                        </div>
                        <div class="hmf-chart-container">
                            <h4>مصرف سوخت</h4>
                            <div class="hmf-chart-placeholder">
                                <?php echo $this->render_fuel_consumption_chart($performance_data['monthly_fuel']); ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- تاریخچه تعمیرات -->
                <div class="hmf-section">
                    <h3 class="hmf-section-title">تاریخچه تعمیرات و نگهداری</h3>
                    <div class="hmf-maintenance-history">
                        <table class="hmf-data-table">
                            <thead>
                                <tr>
                                    <th>تاریخ</th>
                                    <th>نوع سرویس</th>
                                    <th>شرح</th>
                                    <th>هزینه (ریال)</th>
                                    <th>تکنسین</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($maintenance_data as $record): ?>
                                <tr>
                                    <td><?php echo $this->format_jalali_date($record['performed_date']); ?></td>
                                    <td><?php echo esc_html($this->get_maintenance_type_label($record['maintenance_type'])); ?></td>
                                    <td><?php echo esc_html($record['description']); ?></td>
                                    <td class="hmf-number"><?php echo number_format($record['cost'] ?? 0); ?></td>
                                    <td><?php echo esc_html($record['performed_by']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($maintenance_data)): ?>
                                <tr>
                                    <td colspan="5" class="hmf-no-data">هیچ رکورد تعمیراتی در این دوره یافت نشد</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                            <?php if (!empty($maintenance_data)): ?>
                            <tfoot>
                                <tr>
                                    <td colspan="3"><strong>جمع کل</strong></td>
                                    <td class="hmf-number"><strong><?php echo number_format($this->calculate_total_maintenance_cost($maintenance_data)); ?></strong></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
                
                <!-- اطلاعات HSE -->
                <div class="hmf-section">
                    <h3 class="hmf-section-title">وضعیت ایمنی و HSE</h3>
                    <div class="hmf-hse-info">
                        <div class="hmf-hse-stats">
                            <div class="hmf-stat-card">
                                <div class="hmf-stat-value"><?php echo esc_html($hse_data['total_inspections']); ?></div>
                                <div class="hmf-stat-label">بازرسی‌های انجام شده</div>
                            </div>
                            <div class="hmf-stat-card">
                                <div class="hmf-stat-value"><?php echo esc_html($hse_data['average_score']); ?>%</div>
                                <div class="hmf-stat-label">میانگین امتیاز ایمنی</div>
                            </div>
                            <div class="hmf-stat-card">
                                <div class="hmf-stat-value"><?php echo esc_html($hse_data['critical_findings']); ?></div>
                                <div class="hmf-stat-label">مشکلات بحرانی</div>
                            </div>
                        </div>
                        
                        <div class="hmf-certificates-list">
                            <h4>گواهینامه‌های فعال</h4>
                            <?php if (!empty($hse_data['certificates'])): ?>
                                <table class="hmf-data-table">
                                    <thead>
                                        <tr>
                                            <th>نوع گواهینامه</th>
                                            <th>شماره</th>
                                            <th>تاریخ صدور</th>
                                            <th>تاریخ انقضا</th>
                                            <th>وضعیت</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($hse_data['certificates'] as $certificate): ?>
                                        <tr>
                                            <td><?php echo esc_html($this->get_certificate_type_label($certificate['certificate_type'])); ?></td>
                                            <td><?php echo esc_html($certificate['certificate_number']); ?></td>
                                            <td><?php echo $this->format_jalali_date($certificate['issue_date']); ?></td>
                                            <td><?php echo $this->format_jalali_date($certificate['expiry_date']); ?></td>
                                            <td>
                                                <span class="hmf-status-badge <?php echo $this->get_certificate_status($certificate['expiry_date']); ?>">
                                                    <?php echo $this->get_certificate_status_label($certificate['expiry_date']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <p class="hmf-no-data">هیچ گواهینامه فعالی یافت نشد</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- اطلاعات مالی -->
                <?php if (!empty($financial_data)): ?>
                <div class="hmf-section">
                    <h3 class="hmf-section-title">اطلاعات مالی</h3>
                    <div class="hmf-financial-info">
                        <table class="hmf-data-table">
                            <thead>
                                <tr>
                                    <th>عنوان</th>
                                    <th>مبلغ (ریال)</th>
                                    <th>توضیحات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>درآمد ایجاد شده</td>
                                    <td class="hmf-number"><?php echo number_format($financial_data['revenue']); ?></td>
                                    <td>درآمد حاصل از کارکرد دستگاه</td>
                                </tr>
                                <tr>
                                    <td>هزینه تعمیرات</td>
                                    <td class="hmf-number"><?php echo number_format($financial_data['maintenance_cost']); ?></td>
                                    <td>جمع هزینه‌های تعمیراتی</td>
                                </tr>
                                <tr>
                                    <td>هزینه سوخت</td>
                                    <td class="hmf-number"><?php echo number_format($financial_data['fuel_cost']); ?></td>
                                    <td>بر اساس میانگین قیمت سوخت</td>
                                </tr>
                                <tr class="hmf-total-row">
                                    <td><strong>سود خالص</strong></td>
                                    <td class="hmf-number"><strong><?php echo number_format($financial_data['net_profit']); ?></strong></td>
                                    <td></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- نتیجه‌گیری و توصیه‌ها -->
                <div class="hmf-section">
                    <h3 class="hmf-section-title">نتیجه‌گیری و توصیه‌ها</h3>
                    <div class="hmf-conclusion">
                        <?php echo $this->generate_conclusion($machinery_data, $performance_data, $maintenance_data, $hse_data); ?>
                    </div>
                </div>
                
                <!-- امضا -->
                <div class="hmf-signature-section">
                    <div class="hmf-signature-line"></div>
                    <div class="hmf-signature-info">
                        <p>نام و نام خانوادگی مسئول نت: ___________________</p>
                        <p>امضای دیجیتال: ___________________</p>
                        <p>تاریخ: <?php echo $this->get_current_jalali_date(); ?></p>
                    </div>
                </div>
            </div>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }
    
    private function get_report_styles() {
        return "
        /* استایل‌های اصلی گزارش */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Tahoma', 'Arial', sans-serif;
            font-size: 12px;
            line-height: 1.6;
            color: #333;
            background: #fff;
            direction: rtl;
            text-align: right;
        }
        
        .hmf-report-container {
            max-width: 210mm;
            margin: 0 auto;
            padding: 15mm;
        }
        
        /* هدر گزارش */
        .hmf-report-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #2c5aa0;
        }
        
        .hmf-company-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .hmf-company-logo {
            width: 80px;
            height: 80px;
            border: 1px solid #ddd;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f9fa;
        }
        
        .hmf-company-logo img {
            max-width: 100%;
            max-height: 100%;
        }
        
        .hmf-company-details h1 {
            font-size: 18px;
            color: #2c5aa0;
            margin-bottom: 5px;
        }
        
        .hmf-company-details p {
            font-size: 11px;
            color: #666;
            margin-bottom: 2px;
        }
        
        .hmf-report-title h2 {
            font-size: 16px;
            color: #333;
            margin-bottom: 5px;
            text-align: center;
        }
        
        .hmf-report-title p {
            font-size: 11px;
            color: #666;
            text-align: center;
        }
        
        /* بخش‌ها */
        .hmf-section {
            margin-bottom: 25px;
            page-break-inside: avoid;
        }
        
        .hmf-section-title {
            font-size: 14px;
            color: #2c5aa0;
            margin-bottom: 15px;
            padding-bottom: 8px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        /* جداول */
        .hmf-info-table, .hmf-data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        
        .hmf-info-table td, .hmf-data-table th, .hmf-data-table td {
            padding: 8px 12px;
            border: 1px solid #ddd;
            text-align: right;
        }
        
        .hmf-data-table th {
            background: #f8f9fa;
            font-weight: bold;
            color: #2c5aa0;
        }
        
        .hmf-data-table tr:nth-child(even) {
            background: #f9f9f9;
        }
        
        .hmf-number {
            text-align: left;
            font-family: 'Courier New', monospace;
        }
        
        .hmf-total-row {
            background: #e3f2fd !important;
            font-weight: bold;
        }
        
        .hmf-no-data {
            text-align: center;
            color: #999;
            font-style: italic;
            padding: 20px;
        }
        
        /* کارت‌های آمار */
        .hmf-stat-grid, .hmf-performance-stats .hmf-stat-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .hmf-stat-card {
            background: #f8f9fa;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
        }
        
        .hmf-stat-icon {
            font-size: 24px;
            margin-bottom: 8px;
        }
        
        .hmf-stat-value {
            font-size: 20px;
            font-weight: bold;
            color: #2c5aa0;
            margin-bottom: 5px;
        }
        
        .hmf-stat-label {
            font-size: 11px;
            color: #666;
        }
        
        /* نمودارها */
        .hmf-charts-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .hmf-chart-container {
            background: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 15px;
        }
        
        .hmf-chart-container h4 {
            font-size: 13px;
            margin-bottom: 15px;
            color: #333;
            text-align: center;
        }
        
        .hmf-chart-placeholder {
            height: 200px;
            background: #f9f9f9;
            border: 1px dashed #ccc;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #999;
            font-style: italic;
        }
        
        /* نشانگر وضعیت */
        .hmf-status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: bold;
            text-align: center;
        }
        
        .hmf-status-badge.active { background: #e8f5e8; color: #2e7d32; }
        .hmf-status-badge.inactive { background: #f5f5f5; color: #666; }
        .hmf-status-badge.maintenance { background: #fff3e0; color: #ef6c00; }
        .hmf-status-badge.valid { background: #e8f5e8; color: #2e7d32; }
        .hmf-status-badge.warning { background: #fff3e0; color: #ef6c00; }
        .hmf-status-badge.expired { background: #ffebee; color: #c62828; }
        
        /* نوار سلامت */
        .hmf-health-display {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .hmf-health-bar {
            flex: 1;
            height: 8px;
            background: #f0f0f0;
            border-radius: 4px;
            overflow: hidden;
        }
        
        .hmf-health-fill {
            height: 100%;
            background: linear-gradient(90deg, #4CAF50, #8BC34A);
            transition: width 0.3s ease;
        }
        
        .hmf-health-value {
            font-weight: bold;
            min-width: 40px;
        }
        
        /* بخش امضا */
        .hmf-signature-section {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #2c5aa0;
        }
        
        .hmf-signature-line {
            width: 300px;
            height: 1px;
            background: #333;
            margin: 40px 0 10px;
        }
        
        .hmf-signature-info {
            text-align: left;
        }
        
        .hmf-signature-info p {
            margin-bottom: 8px;
        }
        
        /* چاپ */
        @media print {
            body {
                font-size: 10px;
            }
            
            .hmf-report-container {
                padding: 10mm;
            }
            
            .hmf-stat-grid {
                grid-template-columns: repeat(4, 1fr);
            }
            
            .hmf-charts-grid {
                grid-template-columns: 1fr 1fr;
            }
            
            .hmf-section {
                page-break-inside: avoid;
            }
        }
        ";
    }
    
    public function export_pdf($html_content, $filename = 'report.pdf') {
        if (!$this->tcpdf_loaded) {
            return false;
        }
        
        try {
            // ایجاد PDF
            $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
            
            // تنظیمات سند
            $pdf->SetCreator('Heavy Machinery Fleet Plugin');
            $pdf->SetAuthor(get_bloginfo('name'));
            $pdf->SetTitle('گزارش دستگاه');
            $pdf->SetSubject('گزارش عملکرد دستگاه');
            
            // حذف هدر و فوتر پیش‌فرض
            $pdf->setPrintHeader(false);
            $pdf->setPrintFooter(false);
            
            // تنظیم فونت فارسی
            $pdf->SetFont('dejavusans', '', 10);
            
            // اضافه کردن صفحه
            $pdf->AddPage();
            
            // نوشتن HTML در PDF
            $pdf->writeHTML($html_content, true, false, true, false, '');
            
            // خروجی PDF
            return $pdf->Output($filename, 'S');
            
        } catch (Exception $e) {
            error_log('PDF Generation Error: ' . $e->getMessage());
            return false;
        }
    }
    
    public function generate_fleet_report($report_type = 'comprehensive', $filters = array()) {
        $machinery_ids = $this->get_filtered_machinery_ids($filters);
        $report_data = array();
        
        foreach ($machinery_ids as $machinery_id) {
            $report_data[] = $this->get_machinery_report_data($machinery_id, $report_type, $filters);
        }
        
        ob_start();
        ?>
        <!DOCTYPE html>
        <html dir="rtl" lang="fa-IR">
        <head>
            <meta charset="utf-8">
            <title>گزارش جامع ناوگان</title>
            <style><?php echo $this->get_fleet_report_styles(); ?></style>
        </head>
        <body>
            <div class="hmf-fleet-report">
                <div class="hmf-report-header">
                    <div class="hmf-company-info">
                        <div class="hmf-company-logo">
                            <?php echo $this->get_company_logo(); ?>
                        </div>
                        <div class="hmf-company-details">
                            <h1>گزارش جامع ناوگان ماشین آلات</h1>
                            <p>تاریخ تهیه: <?php echo $this->get_current_jalali_date(); ?></p>
                            <p>تعداد دستگاه‌ها: <?php echo count($machinery_ids); ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="hmf-executive-summary">
                    <h2>خلاصه مدیریتی</h2>
                    <?php echo $this->generate_executive_summary($report_data); ?>
                </div>
                
                <div class="hmf-comparison-charts">
                    <h2>مقایسه عملکرد دستگاه‌ها</h2>
                    <?php echo $this->generate_comparison_charts($report_data); ?>
                </div>
                
                <div class="hmf-detailed-breakdown">
                    <h2>بررسی جزئی دستگاه‌ها</h2>
                    <?php echo $this->generate_detailed_breakdown($report_data); ?>
                </div>
            </div>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }
    
    private function get_machinery_data($machinery_id) {
        $machinery_data = HMF_Database::get_machinery_data($machinery_id);
        $post_data = get_post($machinery_id);
        
        return array(
            'name' => $post_data->post_title,
            'model' => $machinery_data['model'] ?? 'نامشخص',
            'serial_number' => $machinery_data['serial_number'] ?? 'نامشخص',
            'manufacture_year' => $machinery_data['manufacture_year'] ?? 'نامشخص',
            'current_project' => $machinery_data['current_project'] ?? 'نامشخص',
            'current_operator' => $machinery_data['current_operator'] ?? 'نامشخص',
            'status' => $machinery_data['status'] ?? 'active',
            'health_percentage' => $machinery_data['health_percentage'] ?? 100,
            'total_working_hours' => $machinery_data['total_working_hours'] ?? 0
        );
    }
    
    private function get_performance_data($machinery_id, $report_type, $start_date = null, $end_date = null) {
        $maintenance_calculator = new HMF_Maintenance_Calculator();
        
        if (!$start_date || !$end_date) {
            list($start_date, $end_date) = $this->get_date_range($report_type);
        }
        
        $working_hours = $maintenance_calculator->calculate_working_hours($machinery_id, $start_date, $end_date);
        $fuel_data = $maintenance_calculator->calculate_fuel_efficiency_by_date($machinery_id, $start_date, $end_date);
        $maintenance_count = $this->get_maintenance_count($machinery_id, $start_date, $end_date);
        
        return array(
            'total_hours' => $working_hours,
            'total_fuel' => $fuel_data['total_fuel'] ?? 0,
            'efficiency' => $fuel_data['efficiency'] ?? 0,
            'maintenance_count' => $maintenance_count,
            'monthly_hours' => $this->get_monthly_hours($machinery_id, $start_date, $end_date),
            'monthly_fuel' => $this->get_monthly_fuel($machinery_id, $start_date, $end_date)
        );
    }
    
    private function get_maintenance_history($machinery_id, $start_date = null, $end_date = null) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_maintenance_logs';
        $query = "SELECT * FROM $table_name WHERE machinery_id = %d";
        $params = array($machinery_id);
        
        if ($start_date && $end_date) {
            $query .= " AND performed_date BETWEEN %s AND %s";
            $params[] = $start_date;
            $params[] = $end_date;
        }
        
        $query .= " ORDER BY performed_date DESC LIMIT 20";
        
        return $wpdb->get_results($wpdb->prepare($query, $params), ARRAY_A);
    }
    
    private function get_hse_data($machinery_id, $start_date = null, $end_date = null) {
        $hse_manager = new HMF_HSE_Manager();
        
        return array(
            'total_inspections' => $this->get_inspection_count($machinery_id, $start_date, $end_date),
            'average_score' => $this->get_average_inspection_score($machinery_id, $start_date, $end_date),
            'critical_findings' => $this->get_critical_findings_count($machinery_id, $start_date, $end_date),
            'certificates' => $hse_manager->get_machinery_certificates($machinery_id)
        );
    }
    
    private function get_financial_data($machinery_id, $start_date = null, $end_date = null) {
        if (!get_option('hmf_enable_financial_reports', false)) {
            return array();
        }
        
        $hourly_rate = get_option('hmf_hourly_rate', 0);
        $fuel_price = get_option('hmf_fuel_price', 0);
        
        $performance_data = $this->get_performance_data($machinery_id, 'custom', $start_date, $end_date);
        $maintenance_data = $this->get_maintenance_history($machinery_id, $start_date, $end_date);
        
        $revenue = $performance_data['total_hours'] * $hourly_rate;
        $maintenance_cost = $this->calculate_total_maintenance_cost($maintenance_data);
        $fuel_cost = $performance_data['total_fuel'] * $fuel_price;
        $net_profit = $revenue - $maintenance_cost - $fuel_cost;
        
        return array(
            'revenue' => $revenue,
            'maintenance_cost' => $maintenance_cost,
            'fuel_cost' => $fuel_cost,
            'net_profit' => $net_profit
        );
    }
    
    // متدهای کمکی
    private function get_current_jalali_date() {
        $jalali_date = new HMF_Jalali_Date();
        return $jalali_date->get_current_jalali_date();
    }
    
    private function format_jalali_date($gregorian_date) {
        $jalali_date = new HMF_Jalali_Date();
        return $jalali_date->gregorian_to_jalali($gregorian_date);
    }
    
    private function get_persian_date_range($report_type, $start_date = null, $end_date = null) {
        if ($start_date && $end_date) {
            return $this->format_jalali_date($start_date) . ' تا ' . $this->format_jalali_date($end_date);
        }
        
        $jalali_date = new HMF_Jalali_Date();
        $today = $jalali_date->get_current_jalali_date();
        
        switch ($report_type) {
            case 'daily':
                return $today;
            case 'weekly':
                $week_start = $jalali_date->add_days($today, -6);
                return $week_start . ' تا ' . $today;
            case 'monthly':
                $month_start = substr($today, 0, 7) . '/01';
                return $month_start . ' تا ' . $today;
            case 'yearly':
                $year_start = substr($today, 0, 4) . '/01/01';
                return $year_start . ' تا ' . $today;
            default:
                return $today;
        }
    }
    
    private function get_date_range($report_type) {
        $end_date = date('Y-m-d');
        
        switch ($report_type) {
            case 'daily':
                $start_date = $end_date;
                break;
            case 'weekly':
                $start_date = date('Y-m-d', strtotime('-6 days'));
                break;
            case 'monthly':
                $start_date = date('Y-m-d', strtotime('-30 days'));
                break;
            case 'yearly':
                $start_date = date('Y-m-d', strtotime('-365 days'));
                break;
            default:
                $start_date = date('Y-m-d', strtotime('-30 days'));
        }
        
        return array($start_date, $end_date);
    }
    
    private function get_status_label($status) {
        $labels = array(
            'active' => 'فعال',
            'inactive' => 'غیرفعال',
            'maintenance' => 'در حال تعمیر',
            'reserved' => 'رزرو شده'
        );
        
        return $labels[$status] ?? $status;
    }
    
    private function get_maintenance_type_label($type) {
        $labels = array(
            'oil_change' => 'تعویض روغن',
            'regular_maintenance' => 'نگهداری دوره‌ای',
            'repair' => 'تعمیرات',
            'inspection' => 'بازرسی'
        );
        
        return $labels[$type] ?? $type;
    }
    
    private function get_certificate_type_label($type) {
        $labels = array(
            'safety_certificate' => 'گواهینامه ایمنی',
            'technical_inspection' => 'معاینه فنی',
            'operator_license' => 'گواهینامه اپراتور',
            'insurance' => 'بیمه نامه',
            'environmental' => 'گواهینامه زیست محیطی'
        );
        
        return $labels[$type] ?? $type;
    }
    
    private function get_certificate_status($expiry_date) {
        if (empty($expiry_date)) {
            return 'unknown';
        }
        
        $today = new DateTime();
        $expiry = new DateTime($expiry_date);
        $interval = $today->diff($expiry);
        
        if ($interval->invert) {
            return 'expired';
        } elseif ($interval->days <= 30) {
            return 'warning';
        } else {
            return 'valid';
        }
    }
    
    private function get_certificate_status_label($expiry_date) {
        $status = $this->get_certificate_status($expiry_date);
        
        $labels = array(
            'valid' => 'معتبر',
            'warning' => 'نزدیک انقضا',
            'expired' => 'منقضی',
            'unknown' => 'نامشخص'
        );
        
        return $labels[$status] ?? 'نامشخص';
    }
    
    private function calculate_total_maintenance_cost($maintenance_data) {
        $total = 0;
        foreach ($maintenance_data as $record) {
            $total += $record['cost'] ?? 0;
        }
        return $total;
    }
    
    private function get_company_logo() {
        $logo_url = get_option('hmf_company_logo');
        if ($logo_url) {
            return '<img src="' . esc_url($logo_url) . '" alt="Company Logo">';
        }
        return '<div style="text-align: center; color: #666;">لوگو شرکت</div>';
    }
    
    private function render_working_hours_chart($monthly_data) {
        return '<div class="hmf-chart-note">نمودار کارکرد ماهانه - نیاز به پیاده‌سازی نمودار</div>';
    }
    
    private function render_fuel_consumption_chart($monthly_data) {
        return '<div class="hmf-chart-note">نمودار مصرف سوخت - نیاز به پیاده‌سازی نمودار</div>';
    }
    
    private function generate_conclusion($machinery_data, $performance_data, $maintenance_data, $hse_data) {
        $conclusion = '';
        
        // تحلیل سلامت دستگاه
        if ($machinery_data['health_percentage'] >= 80) {
            $conclusion .= '<p>✅ دستگاه در وضعیت سلامت مطلوبی قرار دارد.</p>';
        } elseif ($machinery_data['health_percentage'] >= 60) {
            $conclusion .= '<p>⚠️ دستگاه نیاز به توجه و بررسی دارد.</p>';
        } else {
            $conclusion .= '<p>🚨 دستگاه در وضعیت بحرانی قرار دارد و نیاز به تعمیرات اساسی دارد.</p>';
        }
        
        // تحلیل عملکرد
        if ($performance_data['total_hours'] > 0) {
            $conclusion .= '<p>📊 میزان کارکرد دستگاه در این دوره: ' . $performance_data['total_hours'] . ' ساعت</p>';
            
            if ($performance_data['efficiency'] > 0) {
                $conclusion .= '<p>⛽ بازدهی سوخت: ' . $performance_data['efficiency'] . ' لیتر/ساعت</p>';
            }
        }
        
        // تحلیل تعمیرات
        if ($performance_data['maintenance_count'] > 3) {
            $conclusion .= '<p>🔧 تعداد تعمیرات بالا است. نیاز به بررسی علل خرابی‌های مکرر دارید.</p>';
        }
        
        // تحلیل HSE
        if ($hse_data['critical_findings'] > 0) {
            $conclusion .= '<p>🚨 ' . $hse_data['critical_findings'] . ' مورد ایمنی بحرانی نیاز به رسیدگی فوری دارد.</p>';
        }
        
        if ($hse_data['average_score'] < 70) {
            $conclusion .= '<p>⚠️ امتیاز ایمنی پایین است. نیاز به بهبود فرآیندهای ایمنی دارید.</p>';
        }
        
        // توصیه‌ها
        $conclusion .= '<h4>توصیه‌ها:</h4><ul>';
        
        if ($machinery_data['health_percentage'] < 70) {
            $conclusion .= '<li>برنامه‌ریزی برای تعمیرات پیشگیرانه</li>';
        }
        
        if ($performance_data['efficiency'] > 15) {
            $conclusion .= '<li>بررسی مصرف سوخت و بهینه‌سازی</li>';
        }
        
        if ($hse_data['critical_findings'] > 0) {
            $conclusion .= '<li>رسیدگی فوری به موارد ایمنی بحرانی</li>';
        }
        
        $conclusion .= '<li>انجام بازرسی‌های دوره‌ای منظم</li>';
        $conclusion .= '<li>ثبت دقیق اطلاعات کارکرد و تعمیرات</li>';
        $conclusion .= '</ul>';
        
        return $conclusion;
    }
    
    private function check_tcpdf_availability() {
        if (file_exists(HMF_PLUGIN_DIR . 'vendor/tecnickcom/tcpdf/tcpdf.php')) {
            require_once HMF_PLUGIN_DIR . 'vendor/tecnickcom/tcpdf/tcpdf.php';
            return true;
        }
        
        if (class_exists('TCPDF')) {
            return true;
        }
        
        return false;
    }
    
    // متدهای AJAX
    public function ajax_generate_report() {
        if (!wp_verify_nonce($_POST['nonce'], 'hmf_ajax_nonce')) {
            wp_send_json_error('دسترسی غیرمجاز');
        }
        
        $machinery_id = intval($_POST['machinery_id']);
        $report_type = sanitize_text_field($_POST['report_type']);
        $start_date = sanitize_text_field($_POST['start_date'] ?? '');
        $end_date = sanitize_text_field($_POST['end_date'] ?? '');
        
        $report_html = $this->generate_machinery_report($machinery_id, $report_type, $start_date, $end_date);
        
        wp_send_json_success(array(
            'html' => $report_html,
            'machinery_name' => get_the_title($machinery_id)
        ));
    }
    
    public function ajax_export_report_pdf() {
        if (!wp_verify_nonce($_POST['nonce'], 'hmf_ajax_nonce')) {
            wp_send_json_error('دسترسی غیرمجاز');
        }
        
        $machinery_id = intval($_POST['machinery_id']);
        $report_type = sanitize_text_field($_POST['report_type']);
        $start_date = sanitize_text_field($_POST['start_date'] ?? '');
        $end_date = sanitize_text_field($_POST['end_date'] ?? '');
        
        $report_html = $this->generate_machinery_report($machinery_id, $report_type, $start_date, $end_date);
        $pdf_content = $this->export_pdf($report_html);
        
        if ($pdf_content) {
            wp_send_json_success(array(
                'pdf' => base64_encode($pdf_content),
                'filename' => 'report_' . $machinery_id . '_' . date('Y-m-d') . '.pdf'
            ));
        } else {
            wp_send_json_error('خطا در تولید PDF');
        }
    }
    
    public function ajax_get_report_data() {
        if (!wp_verify_nonce($_POST['nonce'], 'hmf_ajax_nonce')) {
            wp_send_json_error('دسترسی غیرمجاز');
        }
        
        $machinery_id = intval($_POST['machinery_id']);
        $report_type = sanitize_text_field($_POST['report_type']);
        
        $data = array(
            'basic_info' => $this->get_machinery_data($machinery_id),
            'performance' => $this->get_performance_data($machinery_id, $report_type),
            'maintenance' => $this->get_maintenance_history($machinery_id),
            'hse' => $this->get_hse_data($machinery_id)
        );
        
        wp_send_json_success($data);
    }
    
    // متدهای کمکی آماری
    private function get_maintenance_count($machinery_id, $start_date, $end_date) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_maintenance_logs';
        $query = $wpdb->prepare(
            "SELECT COUNT(*) FROM $table_name WHERE machinery_id = %d AND performed_date BETWEEN %s AND %s",
            $machinery_id, $start_date, $end_date
        );
        
        return $wpdb->get_var($query) ?: 0;
    }
    
    private function get_inspection_count($machinery_id, $start_date, $end_date) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_hse_checklists';
        $query = "SELECT COUNT(*) FROM $table_name WHERE machinery_id = %d";
        $params = array($machinery_id);
        
        if ($start_date && $end_date) {
            $query .= " AND checklist_date BETWEEN %s AND %s";
            $params[] = $start_date;
            $params[] = $end_date;
        }
        
        return $wpdb->get_var($wpdb->prepare($query, $params)) ?: 0;
    }
    
    private function get_average_inspection_score($machinery_id, $start_date, $end_date) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_hse_checklists';
        $query = "SELECT AVG(overall_score) FROM $table_name WHERE machinery_id = %d";
        $params = array($machinery_id);
        
        if ($start_date && $end_date) {
            $query .= " AND checklist_date BETWEEN %s AND %s";
            $params[] = $start_date;
            $params[] = $end_date;
        }
        
        $score = $wpdb->get_var($wpdb->prepare($query, $params));
        return $score ? round($score, 1) : 0;
    }
    
    private function get_critical_findings_count($machinery_id, $start_date, $end_date) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_hse_checklists';
        $query = "SELECT COUNT(*) FROM $table_name WHERE machinery_id = %d AND overall_score < 70";
        $params = array($machinery_id);
        
        if ($start_date && $end_date) {
            $query .= " AND checklist_date BETWEEN %s AND %s";
            $params[] = $start_date;
            $params[] = $end_date;
        }
        
        return $wpdb->get_var($wpdb->prepare($query, $params)) ?: 0;
    }
    
    private function get_monthly_hours($machinery_id, $start_date, $end_date) {
        // پیاده‌سازی محاسبه ساعت کارکرد ماهانه
        return array();
    }
    
    private function get_monthly_fuel($machinery_id, $start_date, $end_date) {
        // پیاده‌سازی محاسبه مصرف سوخت ماهانه
        return array();
    }
}