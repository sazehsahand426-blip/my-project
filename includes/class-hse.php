<?php

class HMF_HSE_Manager {
    
    private $checklist_post_type = 'safety_checklist';
    private $certificate_post_type = 'certificate';
    
    public function __construct() {
        add_action('init', array($this, 'register_hse_post_types'));
        add_action('add_meta_boxes', array($this, 'add_hse_meta_boxes'));
        add_action('save_post', array($this, 'save_hse_data'));
        add_action('wp_ajax_hmf_save_safety_checklist', array($this, 'ajax_save_safety_checklist'));
        add_action('wp_ajax_hmf_get_certificate_data', array($this, 'ajax_get_certificate_data'));
    }
    
    public function register_hse_post_types() {
        // پست تایپ چک‌لیست ایمنی
        $checklist_labels = array(
            'name' => 'چک‌لیست‌های ایمنی',
            'singular_name' => 'چک‌لیست ایمنی',
            'menu_name' => 'چک‌لیست‌های ایمنی',
            'add_new' => 'افزودن چک‌لیست جدید'
        );
        
        $checklist_args = array(
            'labels' => $checklist_labels,
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => 'edit.php?post_type=machinery',
            'capability_type' => 'post',
            'supports' => array('title'),
            'menu_icon' => 'dashicons-clipboard'
        );
        
        register_post_type($this->checklist_post_type, $checklist_args);
        
        // پست تایپ گواهینامه‌ها
        $certificate_labels = array(
            'name' => 'گواهینامه‌ها',
            'singular_name' => 'گواهینامه',
            'menu_name' => 'گواهینامه‌ها',
            'add_new' => 'افزودن گواهینامه جدید'
        );
        
        $certificate_args = array(
            'labels' => $certificate_labels,
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => 'edit.php?post_type=machinery',
            'capability_type' => 'post',
            'supports' => array('title'),
            'menu_icon' => 'dashicons-awards'
        );
        
        register_post_type($this->certificate_post_type, $certificate_args);
    }
    
    public function add_hse_meta_boxes() {
        // متا باکس‌های چک‌لیست ایمنی
        add_meta_box(
            'checklist_details',
            'جزئیات چک‌لیست ایمنی',
            array($this, 'render_checklist_details_meta_box'),
            $this->checklist_post_type,
            'normal',
            'high'
        );
        
        add_meta_box(
            'checklist_items',
            'موارد چک‌لیست',
            array($this, 'render_checklist_items_meta_box'),
            $this->checklist_post_type,
            'normal',
            'default'
        );
        
        // متا باکس‌های گواهینامه
        add_meta_box(
            'certificate_details',
            'جزئیات گواهینامه',
            array($this, 'render_certificate_details_meta_box'),
            $this->certificate_post_type,
            'normal',
            'high'
        );
        
        add_meta_box(
            'certificate_status',
            'وضعیت گواهینامه',
            array($this, 'render_certificate_status_meta_box'),
            $this->certificate_post_type,
            'side',
            'default'
        );
    }
    
    public function render_checklist_details_meta_box($post) {
        wp_nonce_field('save_hse_data', 'hse_nonce');
        
        $machinery_id = get_post_meta($post->ID, 'machinery_id', true);
        $inspection_date = get_post_meta($post->ID, 'inspection_date', true);
        $inspector_name = get_post_meta($post->ID, 'inspector_name', true);
        $overall_score = get_post_meta($post->ID, 'overall_score', true);
        
        ?>
        <div class="hmf-form-grid">
            <div class="hmf-form-group">
                <label for="checklist_machinery">دستگاه مربوطه</label>
                <select id="checklist_machinery" name="machinery_id" class="regular-text" required>
                    <option value="">انتخاب دستگاه</option>
                    <?php
                    $machineries = get_posts(array(
                        'post_type' => 'machinery',
                        'numberposts' => -1,
                        'post_status' => 'publish'
                    ));
                    
                    foreach ($machineries as $machinery) {
                        $selected = selected($machinery_id, $machinery->ID, false);
                        echo '<option value="' . esc_attr($machinery->ID) . '" ' . $selected . '>' . esc_html($machinery->post_title) . '</option>';
                    }
                    ?>
                </select>
            </div>
            
            <div class="hmf-form-group">
                <label for="inspection_date">تاریخ بازرسی</label>
                <input type="date" id="inspection_date" name="inspection_date" 
                       value="<?php echo esc_attr($inspection_date); ?>" 
                       class="regular-text" required>
            </div>
            
            <div class="hmf-form-group">
                <label for="inspector_name">نام بازرس</label>
                <input type="text" id="inspector_name" name="inspector_name" 
                       value="<?php echo esc_attr($inspector_name); ?>" 
                       class="regular-text" required>
            </div>
            
            <div class="hmf-form-group">
                <label for="overall_score">امتیاز کلی</label>
                <input type="number" id="overall_score" name="overall_score" 
                       value="<?php echo esc_attr($overall_score); ?>" 
                       min="0" max="100" class="small-text">
                <span>از 100</span>
            </div>
        </div>
        <?php
    }
    
    public function render_checklist_items_meta_box($post) {
        $checklist_items = get_post_meta($post->ID, 'checklist_items', true);
        $checklist_items = $checklist_items ? json_decode($checklist_items, true) : array();
        
        if (empty($checklist_items)) {
            $checklist_items = $this->get_default_checklist_items();
        }
        
        ?>
        <div class="hmf-checklist-container">
            <div class="hmf-checklist-header">
                <h3>چک‌لیست ایمنی روزانه دستگاه</h3>
                <button type="button" class="button hmf-add-checklist-item">افزودن مورد جدید</button>
            </div>
            
            <div class="hmf-checklist-items">
                <?php foreach ($checklist_items as $index => $item): ?>
                <div class="hmf-checklist-item" data-index="<?php echo esc_attr($index); ?>">
                    <div class="hmf-item-header">
                        <span class="hmf-item-number"><?php echo $index + 1; ?></span>
                        <button type="button" class="button-link hmf-remove-item">حذف</button>
                    </div>
                    
                    <div class="hmf-item-content">
                        <div class="hmf-form-group">
                            <label>عنوان مورد</label>
                            <input type="text" name="checklist_items[<?php echo $index; ?>][title]" 
                                   value="<?php echo esc_attr($item['title']); ?>" 
                                   class="regular-text" placeholder="عنوان مورد بازرسی">
                        </div>
                        
                        <div class="hmf-form-group">
                            <label>توضیحات</label>
                            <textarea name="checklist_items[<?php echo $index; ?>][description]" 
                                      rows="2" class="large-text" placeholder="توضیحات تکمیلی"><?php echo esc_textarea($item['description']); ?></textarea>
                        </div>
                        
                        <div class="hmf-item-status">
                            <label>وضعیت:</label>
                            <label class="hmf-status-option">
                                <input type="radio" name="checklist_items[<?php echo $index; ?>][status]" 
                                       value="ok" <?php checked($item['status'], 'ok'); ?>>
                                <span class="hmf-status-badge ok">✅ قابل قبول</span>
                            </label>
                            <label class="hmf-status-option">
                                <input type="radio" name="checklist_items[<?php echo $index; ?>][status]" 
                                       value="needs_attention" <?php checked($item['status'], 'needs_attention'); ?>>
                                <span class="hmf-status-badge needs_attention">⚠️ نیاز به توجه</span>
                            </label>
                            <label class="hmf-status-option">
                                <input type="radio" name="checklist_items[<?php echo $index; ?>][status]" 
                                       value="critical" <?php checked($item['status'], 'critical'); ?>>
                                <span class="hmf-status-badge critical">🚨 بحرانی</span>
                            </label>
                            <label class="hmf-status-option">
                                <input type="radio" name="checklist_items[<?php echo $index; ?>][status]" 
                                       value="not_applicable" <?php checked($item['status'], 'not_applicable'); ?>>
                                <span class="hmf-status-badge not_applicable">➖ قابل اجرا نیست</span>
                            </label>
                        </div>
                        
                        <div class="hmf-form-group">
                            <label>توضیحات بازرس</label>
                            <textarea name="checklist_items[<?php echo $index; ?>][inspector_notes]" 
                                      rows="2" class="large-text" placeholder="ملاحظات بازرس"><?php echo esc_textarea($item['inspector_notes']); ?></textarea>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <style>
        .hmf-checklist-container {
            margin: 20px 0;
        }
        
        .hmf-checklist-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #007cba;
        }
        
        .hmf-checklist-items {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .hmf-checklist-item {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            background: #f9f9f9;
        }
        
        .hmf-item-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .hmf-item-number {
            background: #007cba;
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-weight: bold;
        }
        
        .hmf-remove-item {
            color: #dc3232;
            text-decoration: none;
        }
        
        .hmf-item-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        .hmf-item-status {
            grid-column: 1 / -1;
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: center;
            padding: 15px;
            background: white;
            border-radius: 6px;
            border: 1px solid #ddd;
        }
        
        .hmf-status-option {
            display: flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
        }
        
        .hmf-status-badge {
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .hmf-status-badge.ok { background: #e8f5e8; color: #2e7d32; }
        .hmf-status-badge.needs_attention { background: #fff3e0; color: #ef6c00; }
        .hmf-status-badge.critical { background: #ffebee; color: #c62828; }
        .hmf-status-badge.not_applicable { background: #f5f5f5; color: #666; }
        
        .hmf-item-content .hmf-form-group.full-width {
            grid-column: 1 / -1;
        }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            var itemCount = <?php echo count($checklist_items); ?>;
            
            $('.hmf-add-checklist-item').on('click', function() {
                var newIndex = itemCount++;
                var newItem = `
                    <div class="hmf-checklist-item" data-index="${newIndex}">
                        <div class="hmf-item-header">
                            <span class="hmf-item-number">${newIndex + 1}</span>
                            <button type="button" class="button-link hmf-remove-item">حذف</button>
                        </div>
                        <div class="hmf-item-content">
                            <div class="hmf-form-group">
                                <label>عنوان مورد</label>
                                <input type="text" name="checklist_items[${newIndex}][title]" 
                                       class="regular-text" placeholder="عنوان مورد بازرسی">
                            </div>
                            <div class="hmf-form-group">
                                <label>توضیحات</label>
                                <textarea name="checklist_items[${newIndex}][description]" 
                                          rows="2" class="large-text" placeholder="توضیحات تکمیلی"></textarea>
                            </div>
                            <div class="hmf-item-status">
                                <label>وضعیت:</label>
                                <label class="hmf-status-option">
                                    <input type="radio" name="checklist_items[${newIndex}][status]" value="ok">
                                    <span class="hmf-status-badge ok">✅ قابل قبول</span>
                                </label>
                                <label class="hmf-status-option">
                                    <input type="radio" name="checklist_items[${newIndex}][status]" value="needs_attention">
                                    <span class="hmf-status-badge needs_attention">⚠️ نیاز به توجه</span>
                                </label>
                                <label class="hmf-status-option">
                                    <input type="radio" name="checklist_items[${newIndex}][status]" value="critical">
                                    <span class="hmf-status-badge critical">🚨 بحرانی</span>
                                </label>
                                <label class="hmf-status-option">
                                    <input type="radio" name="checklist_items[${newIndex}][status]" value="not_applicable">
                                    <span class="hmf-status-badge not_applicable">➖ قابل اجرا نیست</span>
                                </label>
                            </div>
                            <div class="hmf-form-group full-width">
                                <label>توضیحات بازرس</label>
                                <textarea name="checklist_items[${newIndex}][inspector_notes]" 
                                          rows="2" class="large-text" placeholder="ملاحظات بازرس"></textarea>
                            </div>
                        </div>
                    </div>
                `;
                
                $('.hmf-checklist-items').append(newItem);
            });
            
            $('.hmf-checklist-items').on('click', '.hmf-remove-item', function() {
                if ($('.hmf-checklist-item').length > 1) {
                    $(this).closest('.hmf-checklist-item').remove();
                    // به‌روزرسانی شماره‌ها
                    $('.hmf-checklist-item').each(function(index) {
                        $(this).find('.hmf-item-number').text(index + 1);
                        $(this).attr('data-index', index);
                        // به‌روزرسانی نام فیلدها
                        $(this).find('[name]').each(function() {
                            var name = $(this).attr('name');
                            name = name.replace(/checklist_items\[\d+\]/, 'checklist_items[' + index + ']');
                            $(this).attr('name', name);
                        });
                    });
                    itemCount = $('.hmf-checklist-item').length;
                } else {
                    alert('چک‌لیست باید حداقل یک مورد داشته باشد');
                }
            });
        });
        </script>
        <?php
    }
    
    public function render_certificate_details_meta_box($post) {
        wp_nonce_field('save_hse_data', 'hse_nonce');
        
        $machinery_id = get_post_meta($post->ID, 'machinery_id', true);
        $certificate_type = get_post_meta($post->ID, 'certificate_type', true);
        $certificate_number = get_post_meta($post->ID, 'certificate_number', true);
        $issue_date = get_post_meta($post->ID, 'issue_date', true);
        $expiry_date = get_post_meta($post->ID, 'expiry_date', true);
        $issuing_authority = get_post_meta($post->ID, 'issuing_authority', true);
        $document_file = get_post_meta($post->ID, 'document_file', true);
        
        ?>
        <div class="hmf-form-grid">
            <div class="hmf-form-group">
                <label for="certificate_machinery">دستگاه مربوطه</label>
                <select id="certificate_machinery" name="machinery_id" class="regular-text" required>
                    <option value="">انتخاب دستگاه</option>
                    <?php
                    $machineries = get_posts(array(
                        'post_type' => 'machinery',
                        'numberposts' => -1,
                        'post_status' => 'publish'
                    ));
                    
                    foreach ($machineries as $machinery) {
                        $selected = selected($machinery_id, $machinery->ID, false);
                        echo '<option value="' . esc_attr($machinery->ID) . '" ' . $selected . '>' . esc_html($machinery->post_title) . '</option>';
                    }
                    ?>
                </select>
            </div>
            
            <div class="hmf-form-group">
                <label for="certificate_type">نوع گواهینامه</label>
                <select id="certificate_type" name="certificate_type" class="regular-text" required>
                    <option value="">انتخاب نوع گواهینامه</option>
                    <option value="safety_certificate" <?php selected($certificate_type, 'safety_certificate'); ?>>گواهینامه ایمنی</option>
                    <option value="technical_inspection" <?php selected($certificate_type, 'technical_inspection'); ?>>معاینه فنی</option>
                    <option value="operator_license" <?php selected($certificate_type, 'operator_license'); ?>>گواهینامه اپراتور</option>
                    <option value="insurance" <?php selected($certificate_type, 'insurance'); ?>>بیمه نامه</option>
                    <option value="environmental" <?php selected($certificate_type, 'environmental'); ?>>گواهینامه زیست محیطی</option>
                    <option value="other" <?php selected($certificate_type, 'other'); ?>>سایر</option>
                </select>
            </div>
            
            <div class="hmf-form-group">
                <label for="certificate_number">شماره گواهینامه</label>
                <input type="text" id="certificate_number" name="certificate_number" 
                       value="<?php echo esc_attr($certificate_number); ?>" 
                       class="regular-text" required>
            </div>
            
            <div class="hmf-form-group">
                <label for="issue_date">تاریخ صدور</label>
                <input type="date" id="issue_date" name="issue_date" 
                       value="<?php echo esc_attr($issue_date); ?>" 
                       class="regular-text" required>
            </div>
            
            <div class="hmf-form-group">
                <label for="expiry_date">تاریخ انقضا</label>
                <input type="date" id="expiry_date" name="expiry_date" 
                       value="<?php echo esc_attr($expiry_date); ?>" 
                       class="regular-text" required>
            </div>
            
            <div class="hmf-form-group">
                <label for="issuing_authority">مرجع صدور</label>
                <input type="text" id="issuing_authority" name="issuing_authority" 
                       value="<?php echo esc_attr($issuing_authority); ?>" 
                       class="regular-text">
            </div>
            
            <div class="hmf-form-group full-width">
                <label for="document_file">فایل گواهینامه</label>
                <div class="hmf-file-upload">
                    <input type="text" id="document_file" name="document_file" 
                           value="<?php echo esc_attr($document_file); ?>" 
                           class="regular-text hmf-file-url">
                    <button type="button" class="button hmf-upload-button">آپلود فایل</button>
                </div>
                <?php if ($document_file): ?>
                <div class="hmf-file-preview">
                    <a href="<?php echo esc_url($document_file); ?>" target="_blank" class="button">
                        مشاهده فایل
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            $('.hmf-upload-button').on('click', function(e) {
                e.preventDefault();
                
                var fileFrame = wp.media({
                    title: 'انتخاب فایل گواهینامه',
                    button: { text: 'استفاده از این فایل' },
                    multiple: false
                });
                
                fileFrame.on('select', function() {
                    var attachment = fileFrame.state().get('selection').first().toJSON();
                    $('.hmf-file-url').val(attachment.url);
                });
                
                fileFrame.open();
            });
        });
        </script>
        <?php
    }
    
    public function render_certificate_status_meta_box($post) {
        $expiry_date = get_post_meta($post->ID, 'expiry_date', true);
        $status = $this->get_certificate_status($expiry_date);
        $days_remaining = $this->get_days_until_expiry($expiry_date);
        
        ?>
        <div class="hmf-certificate-status">
            <div class="hmf-status-indicator <?php echo esc_attr($status); ?>">
                <strong>وضعیت: </strong>
                <span><?php echo $this->get_status_label($status); ?></span>
            </div>
            
            <?php if ($status !== 'expired'): ?>
            <div class="hmf-days-remaining">
                <strong>روزهای باقیمانده: </strong>
                <span><?php echo esc_html($days_remaining); ?> روز</span>
            </div>
            <?php endif; ?>
            
            <div class="hmf-reminder-info">
                <p>هشدارهای خودکار 30، 15 و 7 روز قبل از انقضا ارسال می‌شوند.</p>
            </div>
        </div>
        
        <style>
        .hmf-certificate-status > div {
            margin-bottom: 15px;
            padding: 10px;
            border-radius: 4px;
        }
        
        .hmf-status-indicator.valid { background: #e8f5e8; border: 1px solid #4caf50; }
        .hmf-status-indicator.warning { background: #fff3e0; border: 1px solid #ff9800; }
        .hmf-status-indicator.expired { background: #ffebee; border: 1px solid #f44336; }
        
        .hmf-days-remaining { background: #e3f2fd; border: 1px solid #2196f3; }
        .hmf-reminder-info { background: #f5f5f5; border: 1px solid #ddd; font-size: 12px; }
        </style>
        <?php
    }
    
    public function save_hse_data($post_id) {
        // بررسی nonce
        if (!isset($_POST['hse_nonce']) || !wp_verify_nonce($_POST['hse_nonce'], 'save_hse_data')) {
            return;
        }
        
        // بررسی خودذخیره‌سازی
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        // بررسی دسترسی
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        $post_type = get_post_type($post_id);
        
        if ($post_type === $this->checklist_post_type) {
            $this->save_checklist_data($post_id);
        } elseif ($post_type === $this->certificate_post_type) {
            $this->save_certificate_data($post_id);
        }
    }
    
    private function save_checklist_data($post_id) {
        // ذخیره داده‌های اصلی
        $fields = array('machinery_id', 'inspection_date', 'inspector_name', 'overall_score');
        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                update_post_meta($post_id, $field, sanitize_text_field($_POST[$field]));
            }
        }
        
        // ذخیره موارد چک‌لیست
        if (isset($_POST['checklist_items'])) {
            $checklist_items = $this->sanitize_checklist_items($_POST['checklist_items']);
            update_post_meta($post_id, 'checklist_items', json_encode($checklist_items));
            
            // محاسبه امتیاز کلی
            $overall_score = $this->calculate_overall_score($checklist_items);
            update_post_meta($post_id, 'overall_score', $overall_score);
        }
        
        // ثبت در دیتابیس
        $this->save_checklist_to_database($post_id);
    }
    
    private function save_certificate_data($post_id) {
        $fields = array(
            'machinery_id',
            'certificate_type', 
            'certificate_number',
            'issue_date',
            'expiry_date',
            'issuing_authority',
            'document_file'
        );
        
        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                update_post_meta($post_id, $field, sanitize_text_field($_POST[$field]));
            }
        }
        
        // ثبت در دیتابیس
        $this->save_certificate_to_database($post_id);
    }
    
    private function sanitize_checklist_items($items) {
        $sanitized = array();
        
        foreach ($items as $item) {
            $sanitized[] = array(
                'title' => sanitize_text_field($item['title']),
                'description' => sanitize_textarea_field($item['description']),
                'status' => sanitize_text_field($item['status']),
                'inspector_notes' => sanitize_textarea_field($item['inspector_notes'])
            );
        }
        
        return $sanitized;
    }
    
    private function calculate_overall_score($checklist_items) {
        $total_items = 0;
        $approved_items = 0;
        
        foreach ($checklist_items as $item) {
            if ($item['status'] !== 'not_applicable') {
                $total_items++;
                if ($item['status'] === 'ok') {
                    $approved_items++;
                }
            }
        }
        
        if ($total_items === 0) {
            return 100;
        }
        
        return round(($approved_items / $total_items) * 100);
    }
    
    private function save_checklist_to_database($post_id) {
        global $wpdb;
        
        $machinery_id = get_post_meta($post_id, 'machinery_id', true);
        $inspection_date = get_post_meta($post_id, 'inspection_date', true);
        $inspector_name = get_post_meta($post_id, 'inspector_name', true);
        $overall_score = get_post_meta($post_id, 'overall_score', true);
        $checklist_items = get_post_meta($post_id, 'checklist_items', true);
        
        $data = array(
            'machinery_id' => $machinery_id,
            'checklist_date' => $inspection_date,
            'inspector_name' => $inspector_name,
            'checklist_data' => $checklist_items,
            'overall_score' => $overall_score,
            'status' => 'completed'
        );
        
        HMF_Database::log_safety_checklist($data);
    }
    
    private function save_certificate_to_database($post_id) {
        global $wpdb;
        
        $machinery_id = get_post_meta($post_id, 'machinery_id', true);
        $certificate_type = get_post_meta($post_id, 'certificate_type', true);
        $certificate_number = get_post_meta($post_id, 'certificate_number', true);
        $issue_date = get_post_meta($post_id, 'issue_date', true);
        $expiry_date = get_post_meta($post_id, 'expiry_date', true);
        $issuing_authority = get_post_meta($post_id, 'issuing_authority', true);
        $document_file = get_post_meta($post_id, 'document_file', true);
        
        $data = array(
            'machinery_id' => $machinery_id,
            'certificate_type' => $certificate_type,
            'certificate_number' => $certificate_number,
            'issue_date' => $issue_date,
            'expiry_date' => $expiry_date,
            'issuing_authority' => $issuing_authority,
            'document_path' => $document_file,
            'status' => 'active'
        );
        
        // بررسی وجود رکورد قبلی
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}hmf_certificates 
             WHERE machinery_id = %d AND certificate_type = %s AND certificate_number = %s",
            $machinery_id, $certificate_type, $certificate_number
        ));
        
        if ($existing) {
            $wpdb->update(
                "{$wpdb->prefix}hmf_certificates",
                $data,
                array('id' => $existing)
            );
        } else {
            $wpdb->insert(
                "{$wpdb->prefix}hmf_certificates",
                $data
            );
        }
    }
    
    private function get_default_checklist_items() {
        return array(
            array(
                'title' => 'بررسی سیستم ترمز',
                'description' => 'کنترل عملکرد صحیح ترمزهای اصلی و فرعی',
                'status' => 'ok',
                'inspector_notes' => ''
            ),
            array(
                'title' => 'بررسی سیستم هیدرولیک',
                'description' => 'کنترل نشتی و فشار سیستم هیدرولیک',
                'status' => 'ok',
                'inspector_notes' => ''
            ),
            array(
                'title' => 'بررسی لاستیک‌ها',
                'description' => 'کنترل آج، فشار باد و وضعیت کلی لاستیک‌ها',
                'status' => 'ok',
                'inspector_notes' => ''
            ),
            array(
                'title' => 'بررسی سیستم روشنایی',
                'description' => 'کنترل چراغ‌های جلو، عقب، راهنما و خطر',
                'status' => 'ok',
                'inspector_notes' => ''
            ),
            array(
                'title' => 'بررسی سطح مایعات',
                'description' => 'کنترل سطح روغن موتور، هیدرولیک، خنک‌کننده و سوخت',
                'status' => 'ok',
                'inspector_notes' => ''
            )
        );
    }
    
    private function get_certificate_status($expiry_date) {
        if (empty($expiry_date)) {
            return 'unknown';
        }
        
        $today = new DateTime();
        $expiry = new DateTime($expiry_date);
        $interval = $today->diff($expiry);
        $days_remaining = $interval->days;
        
        if ($interval->invert) {
            return 'expired';
        } elseif ($days_remaining <= 30) {
            return 'warning';
        } else {
            return 'valid';
        }
    }
    
    private function get_days_until_expiry($expiry_date) {
        if (empty($expiry_date)) {
            return 0;
        }
        
        $today = new DateTime();
        $expiry = new DateTime($expiry_date);
        $interval = $today->diff($expiry);
        
        return $interval->invert ? 0 : $interval->days;
    }
    
    private function get_status_label($status) {
        $labels = array(
            'valid' => 'معتبر',
            'warning' => 'نزدیک به انقضا',
            'expired' => 'منقضی شده',
            'unknown' => 'نامشخص'
        );
        
        return $labels[$status] ?? 'نامشخص';
    }
    
    public function ajax_save_safety_checklist() {
        // بررسی nonce و دسترسی
        if (!wp_verify_nonce($_POST['nonce'], 'hmf_ajax_nonce') || !current_user_can('edit_posts')) {
            wp_send_json_error('دسترسی غیرمجاز');
        }
        
        $data = $_POST['data'];
        $post_id = wp_insert_post(array(
            'post_type' => $this->checklist_post_type,
            'post_title' => 'چک‌لیست ایمنی - ' . date('Y-m-d H:i:s'),
            'post_status' => 'publish'
        ));
        
        if ($post_id) {
            $this->save_checklist_data($post_id);
            wp_send_json_success(array('post_id' => $post_id));
        } else {
            wp_send_json_error('خطا در ذخیره چک‌لیست');
        }
    }
    
    public function ajax_get_certificate_data() {
        if (!wp_verify_nonce($_POST['nonce'], 'hmf_ajax_nonce')) {
            wp_send_json_error('دسترسی غیرمجاز');
        }
        
        $machinery_id = intval($_POST['machinery_id']);
        $certificates = $this->get_machinery_certificates($machinery_id);
        
        wp_send_json_success($certificates);
    }
    
    public function get_machinery_certificates($machinery_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_certificates';
        $query = $wpdb->prepare(
            "SELECT * FROM $table_name WHERE machinery_id = %d AND status = 'active' ORDER BY expiry_date ASC",
            $machinery_id
        );
        
        return $wpdb->get_results($query, ARRAY_A);
    }
    
    public function get_expiring_certificates($machinery_id = null, $days_before = 30) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_certificates';
        $future_date = date('Y-m-d', strtotime("+$days_before days"));
        
        $query = "SELECT c.*, p.post_title as machinery_name 
                 FROM $table_name c
                 LEFT JOIN {$wpdb->posts} p ON c.machinery_id = p.ID
                 WHERE c.expiry_date BETWEEN %s AND %s AND c.status = 'active'";
        
        $params = array(date('Y-m-d'), $future_date);
        
        if ($machinery_id) {
            $query .= " AND c.machinery_id = %d";
            $params[] = $machinery_id;
        }
        
        $query .= " ORDER BY c.expiry_date ASC";
        
        return $wpdb->get_results($wpdb->prepare($query, $params), ARRAY_A);
    }
    
    public function check_certificate_expiry() {
        $expiring_certificates = $this->get_expiring_certificates(null, 30);
        
        foreach ($expiring_certificates as $certificate) {
            $days_remaining = $this->get_days_until_expiry($certificate['expiry_date']);
            
            // ارسال هشدار بر اساس روزهای باقیمانده
            if (in_array($days_remaining, array(30, 15, 7, 3, 1))) {
                $this->send_certificate_expiry_alert($certificate, $days_remaining);
            }
        }
    }
    
    private function send_certificate_expiry_alert($certificate, $days_remaining) {
        $telegram_bot = new HMF_Telegram_Bot();
        
        $message = "📄 هشدار انقضای گواهینامه\n\n";
        $message .= "دستگاه: {$certificate['machinery_name']}\n";
        $message .= "نوع گواهینامه: {$this->get_certificate_type_label($certificate['certificate_type'])}\n";
        $message .= "شماره گواهینامه: {$certificate['certificate_number']}\n";
        $message .= "تاریخ انقضا: " . $this->format_jalali_date($certificate['expiry_date']) . "\n";
        $message .= "روزهای باقیمانده: {$days_remaining} روز\n\n";
        $message .= "لطفاً برای تمدید اقدام نمایید.";
        
        $telegram_bot->send_alert($certificate['machinery_id'], 'certificate_expiry', array(
            'message' => $message,
            'certificate_type' => $certificate['certificate_type'],
            'expiry_date' => $certificate['expiry_date'],
            'remaining_days' => $days_remaining
        ));
    }
    
    private function get_certificate_type_label($type) {
        $labels = array(
            'safety_certificate' => 'گواهینامه ایمنی',
            'technical_inspection' => 'معاینه فنی',
            'operator_license' => 'گواهینامه اپراتور',
            'insurance' => 'بیمه نامه',
            'environmental' => 'گواهینامه زیست محیطی',
            'other' => 'سایر'
        );
        
        return $labels[$type] ?? $type;
    }
    
    private function format_jalali_date($gregorian_date) {
        $jalali_date = new HMF_Jalali_Date();
        return $jalali_date->gregorian_to_jalali($gregorian_date);
    }
    
    public function get_safety_statistics($machinery_id = null, $period_days = 30) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_hse_checklists';
        $start_date = date('Y-m-d', strtotime("-$period_days days"));
        
        $query = "SELECT 
                    COUNT(*) as total_inspections,
                    AVG(overall_score) as avg_score,
                    SUM(JSON_LENGTH(checklist_data)) as total_items_checked,
                    SUM(JSON_LENGTH(JSON_EXTRACT(checklist_data, '$[*]?(@.status == \"critical\")'))) as critical_items
                 FROM $table_name 
                 WHERE checklist_date >= %s";
        
        $params = array($start_date);
        
        if ($machinery_id) {
            $query .= " AND machinery_id = %d";
            $params[] = $machinery_id;
        }
        
        $stats = $wpdb->get_row($wpdb->prepare($query, $params), ARRAY_A);
        
        return array(
            'total_inspections' => $stats['total_inspections'] ?? 0,
            'average_score' => round($stats['avg_score'] ?? 0, 1),
            'total_items_checked' => $stats['total_items_checked'] ?? 0,
            'critical_findings' => $stats['critical_items'] ?? 0,
            'compliance_rate' => $stats['avg_score'] ? round($stats['avg_score'], 1) : 100
        );
    }
}

// اضافه کردن تابع کمکی به کلاس دیتابیس
if (!method_exists('HMF_Database', 'log_safety_checklist')) {
    function HMF_Database_log_safety_checklist($data) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_hse_checklists';
        
        return $wpdb->insert(
            $table_name,
            $data,
            array(
                '%d', // machinery_id
                '%s', // checklist_date
                '%s', // inspector_name
                '%s', // checklist_data
                '%d', // overall_score
                '%s'  // status
            )
        );
    }
}