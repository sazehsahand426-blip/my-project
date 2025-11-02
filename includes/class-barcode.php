<?php

class HMF_Barcode_Generator {
    
    private $barcode_size;
    private $barcode_type;
    
    public function __construct() {
        $this->barcode_size = get_option('hmf_barcode_size', 'medium');
        $this->barcode_type = 'QRCODE'; // یا 'CODE128' برای بارکد خطی
        
        add_action('wp_ajax_hmf_generate_barcode', array($this, 'ajax_generate_barcode'));
        add_action('wp_ajax_nopriv_hmf_get_barcode_data', array($this, 'ajax_get_barcode_data'));
    }
    
    public function generate_barcode($machinery_id, $size = null) {
        if (!$size) {
            $size = $this->barcode_size;
        }
        
        $machinery_data = $this->get_machinery_data($machinery_id);
        $barcode_data = $this->prepare_barcode_data($machinery_data);
        $barcode_content = $this->format_barcode_content($barcode_data);
        
        // تولید بارکد تصویری
        $barcode_image = $this->generate_barcode_image($barcode_content, $size);
        
        if ($barcode_image) {
            $this->save_barcode($machinery_id, $barcode_image, $barcode_content);
        }
        
        return array(
            'barcode_url' => $barcode_image,
            'barcode_content' => $barcode_content,
            'machinery_data' => $machinery_data
        );
    }
    
    public function generate_sample_barcode() {
        $sample_data = array(
            'id' => 'SAMPLE001',
            'name' => 'دستگاه نمونه',
            'model' => 'مدل نمونه',
            'serial' => 'SN-2024-001',
            'type' => 'لودر',
            'url' => home_url()
        );
        
        $barcode_content = $this->format_barcode_content($sample_data);
        $barcode_image = $this->generate_barcode_image($barcode_content, $this->barcode_size);
        
        return array(
            'barcode_url' => $barcode_image,
            'barcode_content' => $barcode_content,
            'sample' => true
        );
    }
    
    private function get_machinery_data($machinery_id) {
        $machinery_data = HMF_Database::get_machinery_data($machinery_id);
        $post_data = get_post($machinery_id);
        
        return array(
            'id' => $machinery_id,
            'name' => $post_data->post_title,
            'model' => $machinery_data['model'] ?? 'نامشخص',
            'serial' => $machinery_data['serial_number'] ?? 'نامشخص',
            'type' => $this->get_machinery_type($machinery_id),
            'project' => $machinery_data['current_project'] ?? 'نامشخص',
            'health' => $machinery_data['health_percentage'] ?? 100,
            'status' => $machinery_data['status'] ?? 'active',
            'url' => get_permalink($machinery_id),
            'qr_url' => home_url('/machinery-qr/' . $machinery_id)
        );
    }
    
    private function prepare_barcode_data($machinery_data) {
        return array(
            'version' => '1.0',
            'timestamp' => time(),
            'data' => $machinery_data
        );
    }
    
    private function format_barcode_content($barcode_data) {
        return json_encode($barcode_data, JSON_UNESCAPED_UNICODE);
    }
    
    private function generate_barcode_image($content, $size) {
        // اندازه‌ها بر اساس تنظیمات
        $sizes = array(
            'small' => array(100, 100),
            'medium' => array(200, 200),
            'large' => array(300, 300)
        );
        
        $dimensions = $sizes[$size] ?? $sizes['medium'];
        
        // استفاده از کتابخانه PHP QR Code اگر موجود باشد
        if ($this->is_qrcode_library_available()) {
            return $this->generate_qrcode_with_library($content, $dimensions);
        }
        
        // استفاده از سرویس آنلاین به عنوان fallback
        return $this->generate_qrcode_online($content, $dimensions);
    }
    
    private function is_qrcode_library_available() {
        return file_exists(HMF_PLUGIN_DIR . 'vendor/endroid/qr-code/src/Builder/Builder.php') ||
               class_exists('Endroid\QrCode\Builder\Builder');
    }
    
    private function generate_qrcode_with_library($content, $dimensions) {
        try {
            $builder = \Endroid\QrCode\Builder\Builder::create()
                ->data($content)
                ->size($dimensions[0])
                ->margin(10)
                ->encoding(new \Endroid\QrCode\Encoding\Encoding('UTF-8'))
                ->errorCorrectionLevel(\Endroid\QrCode\ErrorCorrectionLevel::High)
                ->build();
            
            // ذخیره تصویر
            $filename = 'barcode_' . md5($content) . '.png';
            $upload_dir = wp_upload_dir();
            $file_path = $upload_dir['path'] . '/' . $filename;
            $file_url = $upload_dir['url'] . '/' . $filename;
            
            $builder->saveToFile($file_path);
            
            return $file_url;
            
        } catch (Exception $e) {
            error_log('QR Code generation error: ' . $e->getMessage());
            return $this->generate_qrcode_online($content, $dimensions);
        }
    }
    
    private function generate_qrcode_online($content, $dimensions) {
        $api_url = 'https://api.qrserver.com/v1/create-qr-code/';
        
        $params = array(
            'data' => $content,
            'size' => $dimensions[0] . 'x' . $dimensions[1],
            'charset-source' => 'UTF-8',
            'charset-target' => 'UTF-8',
            'ecc' => 'H', // Error Correction Level High
            'color' => '000000',
            'bgcolor' => 'FFFFFF',
            'margin' => 10,
            'qzone' => 1,
            'format' => 'png'
        );
        
        $url = $api_url . '?' . http_build_query($params);
        
        // دانلود و ذخیره تصویر
        $response = wp_remote_get($url);
        
        if (is_wp_error($response)) {
            return false;
        }
        
        $image_data = wp_remote_retrieve_body($response);
        
        if (empty($image_data)) {
            return false;
        }
        
        $filename = 'barcode_' . md5($content) . '.png';
        $upload_dir = wp_upload_dir();
        $file_path = $upload_dir['path'] . '/' . $filename;
        $file_url = $upload_dir['url'] . '/' . $filename;
        
        file_put_contents($file_path, $image_data);
        
        return $file_url;
    }
    
    private function save_barcode($machinery_id, $barcode_url, $barcode_content) {
        update_post_meta($machinery_id, 'hmf_barcode_url', $barcode_url);
        update_post_meta($machinery_id, 'hmf_barcode_content', $barcode_content);
        update_post_meta($machinery_id, 'hmf_barcode_generated', current_time('mysql'));
    }
    
    private function get_machinery_type($machinery_id) {
        $terms = wp_get_post_terms($machinery_id, 'machinery_type');
        
        if (!is_wp_error($terms) && !empty($terms)) {
            return $terms[0]->name;
        }
        
        return 'عمومی';
    }
    
    public function get_barcode_data($machinery_id) {
        $barcode_url = get_post_meta($machinery_id, 'hmf_barcode_url', true);
        $barcode_content = get_post_meta($machinery_id, 'hmf_barcode_content', true);
        
        if (!$barcode_url || !$barcode_content) {
            return $this->generate_barcode($machinery_id);
        }
        
        return array(
            'barcode_url' => $barcode_url,
            'barcode_content' => $barcode_content
        );
    }
    
    public function download_barcode($machinery_id, $format = 'png') {
        $barcode_data = $this->get_barcode_data($machinery_id);
        
        if (empty($barcode_data['barcode_url'])) {
            return false;
        }
        
        $machinery_name = get_the_title($machinery_id);
        $filename = sanitize_title($machinery_name) . '_barcode.' . $format;
        
        header('Content-Type: image/' . $format);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        readfile($barcode_data['barcode_url']);
        exit;
    }
    
    public function generate_barcode_page() {
        if (!isset($_GET['machinery_qr']) || empty($_GET['machinery_qr'])) {
            return;
        }
        
        $machinery_id = intval($_GET['machinery_qr']);
        $barcode_data = $this->get_barcode_data($machinery_id);
        
        if (empty($barcode_data)) {
            wp_die('دستگاه یافت نشد');
        }
        
        $this->display_barcode_page($machinery_id, $barcode_data);
    }
    
    private function display_barcode_page($machinery_id, $barcode_data) {
        ?>
        <!DOCTYPE html>
        <html dir="rtl" lang="fa-IR">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>بارکد دستگاه</title>
            <style>
                body {
                    font-family: Tahoma, Arial, sans-serif;
                    text-align: center;
                    padding: 20px;
                    background: #f5f5f5;
                }
                
                .barcode-container {
                    max-width: 400px;
                    margin: 0 auto;
                    background: white;
                    padding: 30px;
                    border-radius: 10px;
                    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                }
                
                .barcode-image {
                    max-width: 100%;
                    height: auto;
                    margin: 20px 0;
                }
                
                .machinery-info {
                    text-align: right;
                    margin: 20px 0;
                }
                
                .machinery-info h2 {
                    color: #2c5aa0;
                    margin-bottom: 10px;
                }
                
                .machinery-info p {
                    margin: 5px 0;
                    color: #666;
                }
                
                .print-button {
                    background: #2c5aa0;
                    color: white;
                    border: none;
                    padding: 10px 20px;
                    border-radius: 5px;
                    cursor: pointer;
                    font-size: 16px;
                }
                
                .print-button:hover {
                    background: #1e3d6f;
                }
                
                @media print {
                    body {
                        background: white;
                    }
                    
                    .barcode-container {
                        box-shadow: none;
                        border: 1px solid #ddd;
                    }
                    
                    .print-button {
                        display: none;
                    }
                }
            </style>
        </head>
        <body>
            <div class="barcode-container">
                <div class="machinery-info">
                    <h2><?php echo esc_html(get_the_title($machinery_id)); ?></h2>
                    <?php
                    $machinery_data = $this->get_machinery_data($machinery_id);
                    ?>
                    <p><strong>مدل:</strong> <?php echo esc_html($machinery_data['model']); ?></p>
                    <p><strong>شماره سریال:</strong> <?php echo esc_html($machinery_data['serial']); ?></p>
                    <p><strong>نوع:</strong> <?php echo esc_html($machinery_data['type']); ?></p>
                    <p><strong>وضعیت:</strong> 
                        <span style="color: <?php echo $this->get_status_color($machinery_data['status']); ?>">
                            <?php echo $this->get_status_label($machinery_data['status']); ?>
                        </span>
                    </p>
                </div>
                
                <div class="barcode-image">
                    <img src="<?php echo esc_url($barcode_data['barcode_url']); ?>" 
                         alt="بارکد دستگاه <?php echo esc_attr(get_the_title($machinery_id)); ?>">
                </div>
                
                <p style="color: #666; font-size: 14px;">
                    برای مشاهده اطلاعات کامل، بارکد را اسکن کنید
                </p>
                
                <button class="print-button" onclick="window.print()">چاپ بارکد</button>
            </div>
            
            <script>
            // اتوماتیک چاپ در صورت نیاز
            if (window.location.search.includes('print=true')) {
                window.print();
            }
            </script>
        </body>
        </html>
        <?php
        exit;
    }
    
    private function get_status_color($status) {
        $colors = array(
            'active' => '#4caf50',
            'inactive' => '#f44336',
            'maintenance' => '#ff9800',
            'reserved' => '#2196f3'
        );
        
        return $colors[$status] ?? '#666';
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
    
    public function ajax_generate_barcode() {
        if (!wp_verify_nonce($_POST['nonce'], 'hmf_ajax_nonce')) {
            wp_send_json_error('دسترسی غیرمجاز');
        }
        
        $machinery_id = intval($_POST['machinery_id']);
        
        if (isset($_POST['sample'])) {
            $barcode_data = $this->generate_sample_barcode();
        } else {
            $barcode_data = $this->generate_barcode($machinery_id);
        }
        
        if ($barcode_data) {
            wp_send_json_success($barcode_data);
        } else {
            wp_send_json_error('خطا در تولید بارکد');
        }
    }
    
    public function ajax_get_barcode_data() {
        $machinery_id = intval($_POST['machinery_id']);
        $barcode_data = $this->get_barcode_data($machinery_id);
        
        if ($barcode_data) {
            wp_send_json_success($barcode_data);
        } else {
            wp_send_json_error('بارکد یافت نشد');
        }
    }
    
    public function register_barcode_route() {
        add_rewrite_rule(
            '^machinery-qr/([0-9]+)/?$',
            'index.php?machinery_qr=$matches[1]',
            'top'
        );
        
        add_filter('query_vars', function($vars) {
            $vars[] = 'machinery_qr';
            return $vars;
        });
        
        add_action('template_redirect', array($this, 'generate_barcode_page'));
    }
    
    public function display_barcode_on_machinery_page($machinery_id) {
        $barcode_data = $this->get_barcode_data($machinery_id);
        
        if (empty($barcode_data['barcode_url'])) {
            return;
        }
        
        ?>
        <div class="hmf-barcode-widget">
            <h3>بارکد دستگاه</h3>
            <div class="barcode-image">
                <img src="<?php echo esc_url($barcode_data['barcode_url']); ?>" 
                     alt="بارکد دستگاه" style="max-width: 200px;">
            </div>
            <div class="barcode-actions">
                <a href="<?php echo esc_url($barcode_data['barcode_url']); ?>" 
                   download="<?php echo sanitize_title(get_the_title($machinery_id)); ?>_barcode.png"
                   class="button">
                   دانلود بارکد
                </a>
                <a href="<?php echo home_url('/machinery-qr/' . $machinery_id . '?print=true'); ?>" 
                   target="_blank" class="button">
                   چاپ بارکد
                </a>
            </div>
        </div>
        
        <style>
        .hmf-barcode-widget {
            text-align: center;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .hmf-barcode-widget h3 {
            margin-top: 0;
            color: #2c5aa0;
        }
        
        .barcode-actions {
            margin-top: 15px;
        }
        
        .barcode-actions .button {
            margin: 0 5px;
        }
        </style>
        <?php
    }
}