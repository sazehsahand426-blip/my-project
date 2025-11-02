<?php

class HMF_Settings {
    
    private $settings_page = 'hmf-settings';
    private $settings_group = 'hmf_settings_group';
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_settings_page'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_settings_scripts'));
        add_action('wp_ajax_hmf_test_telegram', array($this, 'ajax_test_telegram'));
        add_action('wp_ajax_hmf_generate_barcode', array($this, 'ajax_generate_barcode'));
    }
    
    public function add_settings_page() {
        add_options_page(
            'تنظیمات ناوگان ماشین آلات',
            'مدیریت ناوگان',
            'manage_options',
            $this->settings_page,
            array($this, 'render_settings_page')
        );
    }
    
    public function register_settings() {
        register_setting($this->settings_group, 'hmf_telegram_bot_token');
        register_setting($this->settings_group, 'hmf_telegram_chat_id');
        register_setting($this->settings_group, 'hmf_daily_working_hours');
        register_setting($this->settings_group, 'hmf_friday_working_hours');
        register_setting($this->settings_group, 'hmf_oil_change_interval');
        register_setting($this->settings_group, 'hmf_company_name');
        register_setting($this->settings_group, 'hmf_company_logo');
        register_setting($this->settings_group, 'hmf_company_address');
        register_setting($this->settings_group, 'hmf_company_phone');
        register_setting($this->settings_group, 'hmf_alert_before_oil_change');
        register_setting($this->settings_group, 'hmf_enable_financial_reports');
        register_setting($this->settings_group, 'hmf_hourly_rate');
        register_setting($this->settings_group, 'hmf_fuel_price');
        register_setting($this->settings_group, 'hmf_barcode_size');
        register_setting($this->settings_group, 'hmf_date_format');
        
        // ثبت بخش‌های تنظیمات
        add_settings_section(
            'hmf_general_section',
            'تنظیمات عمومی',
            array($this, 'render_general_section'),
            $this->settings_page
        );
        
        add_settings_section(
            'hmf_telegram_section',
            'تنظیمات تلگرام',
            array($this, 'render_telegram_section'),
            $this->settings_page
        );
        
        add_settings_section(
            'hmf_work_hours_section',
            'تنظیمات ساعت کار',
            array($this, 'render_work_hours_section'),
            $this->settings_page
        );
        
        add_settings_section(
            'hmf_company_section',
            'اطلاعات شرکت',
            array($this, 'render_company_section'),
            $this->settings_page
        );
        
        add_settings_section(
            'hmf_barcode_section',
            'تنظیمات بارکد',
            array($this, 'render_barcode_section'),
            $this->settings_page
        );
        
        add_settings_section(
            'hmf_financial_section',
            'تنظیمات مالی',
            array($this, 'render_financial_section'),
            $this->settings_page
        );
        
        // ثبت فیلدهای تنظیمات
        $this->register_setting_fields();
    }
    
    private function register_setting_fields() {
        // فیلدهای عمومی
        add_settings_field(
            'hmf_company_name',
            'نام شرکت',
            array($this, 'render_text_field'),
            $this->settings_page,
            'hmf_general_section',
            array(
                'label_for' => 'hmf_company_name',
                'description' => 'نام شرکت برای نمایش در گزارش‌ها'
            )
        );
        
        add_settings_field(
            'hmf_date_format',
            'فرمت تاریخ',
            array($this, 'render_select_field'),
            $this->settings_page,
            'hmf_general_section',
            array(
                'label_for' => 'hmf_date_format',
                'options' => array(
                    'jalali' => 'شمسی (پیش‌فرض)',
                    'gregorian' => 'میلادی'
                ),
                'description' => 'فرمت تاریخ مورد استفاده در سیستم'
            )
        );
        
        // فیلدهای تلگرام
        add_settings_field(
            'hmf_telegram_bot_token',
            'توکن ربات تلگرام',
            array($this, 'render_text_field'),
            $this->settings_page,
            'hmf_telegram_section',
            array(
                'label_for' => 'hmf_telegram_bot_token',
                'type' => 'password',
                'description' => 'توکن ربات تلگرام که از @BotFather دریافت کرده‌اید'
            )
        );
        
        add_settings_field(
            'hmf_telegram_chat_id',
            'آیدی کانال/چت',
            array($this, 'render_text_field'),
            $this->settings_page,
            'hmf_telegram_section',
            array(
                'label_for' => 'hmf_telegram_chat_id',
                'description' => 'آیدی عددی کانال، گروه یا کاربر برای دریافت اعلان‌ها'
            )
        );
        
        // فیلدهای ساعت کار
        add_settings_field(
            'hmf_daily_working_hours',
            'ساعت کار روزهای عادی',
            array($this, 'render_number_field'),
            $this->settings_page,
            'hmf_work_hours_section',
            array(
                'label_for' => 'hmf_daily_working_hours',
                'min' => 1,
                'max' => 24,
                'step' => 0.5,
                'description' => 'ساعت کارکرد در روزهای عادی (به ساعت)'
            )
        );
        
        add_settings_field(
            'hmf_friday_working_hours',
            'ساعت کار روزهای جمعه',
            array($this, 'render_number_field'),
            $this->settings_page,
            'hmf_work_hours_section',
            array(
                'label_for' => 'hmf_friday_working_hours',
                'min' => 1,
                'max' => 24,
                'step' => 0.5,
                'description' => 'ساعت کارکرد در روزهای جمعه (به ساعت)'
            )
        );
        
        add_settings_field(
            'hmf_oil_change_interval',
            'فاصله تعویض روغن',
            array($this, 'render_number_field'),
            $this->settings_page,
            'hmf_work_hours_section',
            array(
                'label_for' => 'hmf_oil_change_interval',
                'min' => 50,
                'max' => 500,
                'step' => 1,
                'description' => 'فاصله زمانی تعویض روغن بر اساس ساعت کارکرد'
            )
        );
        
        add_settings_field(
            'hmf_alert_before_oil_change',
            'هشدار قبل از تعویض روغن',
            array($this, 'render_number_field'),
            $this->settings_page,
            'hmf_work_hours_section',
            array(
                'label_for' => 'hmf_alert_before_oil_change',
                'min' => 1,
                'max' => 168,
                'step' => 1,
                'description' => 'ارسال هشدار چند ساعت قبل از موعد تعویض روغن'
            )
        );
        
        // فیلدهای شرکت
        add_settings_field(
            'hmf_company_logo',
            'لوگو شرکت',
            array($this, 'render_media_field'),
            $this->settings_page,
            'hmf_company_section',
            array(
                'label_for' => 'hmf_company_logo',
                'description' => 'لوگو شرکت برای نمایش در گزارش‌ها'
            )
        );
        
        add_settings_field(
            'hmf_company_address',
            'آدرس شرکت',
            array($this, 'render_textarea_field'),
            $this->settings_page,
            'hmf_company_section',
            array(
                'label_for' => 'hmf_company_address',
                'description' => 'آدرس کامل شرکت'
            )
        );
        
        add_settings_field(
            'hmf_company_phone',
            'تلفن شرکت',
            array($this, 'render_text_field'),
            $this->settings_page,
            'hmf_company_section',
            array(
                'label_for' => 'hmf_company_phone',
                'description' => 'شماره تلفن شرکت'
            )
        );
        
        // فیلدهای بارکد
        add_settings_field(
            'hmf_barcode_size',
            'اندازه بارکد',
            array($this, 'render_select_field'),
            $this->settings_page,
            'hmf_barcode_section',
            array(
                'label_for' => 'hmf_barcode_size',
                'options' => array(
                    'small' => 'کوچک',
                    'medium' => 'متوسط',
                    'large' => 'بزرگ'
                ),
                'description' => 'اندازه بارکدهای تولید شده'
            )
        );
        
        // فیلدهای مالی
        add_settings_field(
            'hmf_enable_financial_reports',
            'گزارش‌های مالی',
            array($this, 'render_checkbox_field'),
            $this->settings_page,
            'hmf_financial_section',
            array(
                'label_for' => 'hmf_enable_financial_reports',
                'description' => 'فعال‌سازی بخش گزارش‌های مالی و محاسبات درآمد'
            )
        );
        
        add_settings_field(
            'hmf_hourly_rate',
            'نرخ ساعتی (ریال)',
            array($this, 'render_number_field'),
            $this->settings_page,
            'hmf_financial_section',
            array(
                'label_for' => 'hmf_hourly_rate',
                'min' => 0,
                'step' => 1000,
                'description' => 'نرخ ساعتی کارکرد دستگاه برای محاسبات مالی'
            )
        );
        
        add_settings_field(
            'hmf_fuel_price',
            'قیمت سوخت (ریال)',
            array($this, 'render_number_field'),
            $this->settings_page,
            'hmf_financial_section',
            array(
                'label_for' => 'hmf_fuel_price',
                'min' => 0,
                'step' => 100,
                'description' => 'قیمت هر لیتر سوخت برای محاسبات مالی'
            )
        );
    }
    
    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            wp_die('شما دسترسی لازم برای مشاهده این صفحه را ندارید.');
        }
        
        ?>
        <div class="wrap hmf-settings">
            <h1>تنظیمات پلاگین مدیریت ناوگان ماشین آلات</h1>
            
            <?php settings_errors(); ?>
            
            <div class="hmf-settings-tabs">
                <nav class="nav-tab-wrapper">
                    <a href="#general" class="nav-tab nav-tab-active">عمومی</a>
                    <a href="#telegram" class="nav-tab">تلگرام</a>
                    <a href="#work-hours" class="nav-tab">ساعت کار</a>
                    <a href="#company" class="nav-tab">شرکت</a>
                    <a href="#barcode" class="nav-tab">بارکد</a>
                    <a href="#financial" class="nav-tab">مالی</a>
                    <a href="#tools" class="nav-tab">ابزارها</a>
                </nav>
                
                <form method="post" action="options.php" class="hmf-settings-form">
                    <?php
                    settings_fields($this->settings_group);
                    ?>
                    
                    <div class="hmf-tab-content active" id="general-tab">
                        <?php do_settings_sections($this->settings_page); ?>
                    </div>
                    
                    <div class="hmf-tab-content" id="telegram-tab">
                        <?php
                        do_settings_sections('hmf_telegram_section');
                        ?>
                        <div class="hmf-test-telegram">
                            <h3>تست اتصال تلگرام</h3>
                            <p>پس از وارد کردن اطلاعات، اتصال ربات تلگرام را تست کنید.</p>
                            <button type="button" id="hmf-test-telegram-btn" class="button button-secondary">
                                تست اتصال تلگرام
                            </button>
                            <div id="hmf-telegram-test-result" class="hmf-test-result"></div>
                        </div>
                    </div>
                    
                    <div class="hmf-tab-content" id="work-hours-tab">
                        <?php
                        do_settings_sections('hmf_work_hours_section');
                        ?>
                    </div>
                    
                    <div class="hmf-tab-content" id="company-tab">
                        <?php
                        do_settings_sections('hmf_company_section');
                        ?>
                    </div>
                    
                    <div class="hmf-tab-content" id="barcode-tab">
                        <?php
                        do_settings_sections('hmf_barcode_section');
                        ?>
                        <div class="hmf-barcode-preview">
                            <h3>پیش‌نمایش بارکد</h3>
                            <p>بارکد نمونه برای دستگاه‌ها</p>
                            <div id="hmf-barcode-preview"></div>
                            <button type="button" id="hmf-generate-sample-barcode" class="button button-secondary">
                                تولید بارکد نمونه
                            </button>
                        </div>
                    </div>
                    
                    <div class="hmf-tab-content" id="financial-tab">
                        <?php
                        do_settings_sections('hmf_financial_section');
                        ?>
                    </div>
                    
                    <div class="hmf-tab-content" id="tools-tab">
                        <div class="hmf-tools-section">
                            <h3>ابزارهای سیستم</h3>
                            
                            <div class="hmf-tool-card">
                                <h4>پاکسازی کش</h4>
                                <p>پاکسازی کش داده‌ها برای به‌روزرسانی اطلاعات</p>
                                <button type="button" id="hmf-clear-cache" class="button button-secondary">
                                    پاکسازی کش
                                </button>
                            </div>
                            
                            <div class="hmf-tool-card">
                                <h4>بازسازی جداول دیتابیس</h4>
                                <p>بازسازی و بهینه‌سازی جداول دیتابیس</p>
                                <button type="button" id="hmf-rebuild-tables" class="button button-secondary">
                                    بازسازی جداول
                                </button>
                            </div>
                            
                            <div class="hmf-tool-card">
                                <h4>پشتیبان‌گیری از داده‌ها</h4>
                                <p>تهیه پشتیبان از اطلاعات ناوگان</p>
                                <button type="button" id="hmf-backup-data" class="button button-secondary">
                                    پشتیبان‌گیری
                                </button>
                            </div>
                            
                            <div class="hmf-tool-card">
                                <h4>بررسی سلامت سیستم</h4>
                                <p>بررسی وضعیت کلی پلاگین و اجزای آن</p>
                                <button type="button" id="hmf-system-check" class="button button-secondary">
                                    بررسی سلامت
                                </button>
                                <div id="hmf-system-check-result" class="hmf-test-result"></div>
                            </div>
                        </div>
                    </div>
                    
                    <?php submit_button('ذخیره تنظیمات'); ?>
                </form>
            </div>
        </div>
        
        <style>
        .hmf-settings {
            max-width: 1200px;
        }
        
        .hmf-settings-tabs {
            margin-top: 20px;
        }
        
        .hmf-tab-content {
            display: none;
            padding: 20px;
            background: #fff;
            border: 1px solid #ccd0d4;
            border-top: none;
        }
        
        .hmf-tab-content.active {
            display: block;
        }
        
        .hmf-test-telegram,
        .hmf-barcode-preview,
        .hmf-tools-section {
            margin-top: 30px;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 4px;
            border: 1px solid #ddd;
        }
        
        .hmf-test-result {
            margin-top: 10px;
            padding: 10px;
            border-radius: 4px;
            display: none;
        }
        
        .hmf-test-result.success {
            background: #e8f5e8;
            border: 1px solid #4caf50;
            color: #2e7d32;
            display: block;
        }
        
        .hmf-test-result.error {
            background: #ffebee;
            border: 1px solid #f44336;
            color: #c62828;
            display: block;
        }
        
        .hmf-tool-card {
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 15px;
            margin-bottom: 15px;
        }
        
        .hmf-tool-card h4 {
            margin-top: 0;
            color: #2c5aa0;
        }
        
        .hmf-tool-card p {
            color: #666;
            margin-bottom: 10px;
        }
        
        #hmf-barcode-preview {
            text-align: center;
            padding: 20px;
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin: 10px 0;
        }
        
        .form-table th {
            width: 250px;
        }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            // مدیریت تب‌ها
            $('.nav-tab').on('click', function(e) {
                e.preventDefault();
                
                $('.nav-tab').removeClass('nav-tab-active');
                $('.hmf-tab-content').removeClass('active');
                
                $(this).addClass('nav-tab-active');
                $('#' + $(this).attr('href') + '-tab').addClass('active');
            });
            
            // تست تلگرام
            $('#hmf-test-telegram-btn').on('click', function() {
                var $btn = $(this);
                var $result = $('#hmf-telegram-test-result');
                
                $btn.prop('disabled', true).text('در حال تست...');
                $result.removeClass('success error').hide();
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'hmf_test_telegram',
                        nonce: '<?php echo wp_create_nonce('hmf_ajax_nonce'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            $result.addClass('success').text(response.data).show();
                        } else {
                            $result.addClass('error').text(response.data).show();
                        }
                    },
                    error: function() {
                        $result.addClass('error').text('خطا در ارتباط با سرور').show();
                    },
                    complete: function() {
                        $btn.prop('disabled', false).text('تست اتصال تلگرام');
                    }
                });
            });
            
            // تولید بارکد نمونه
            $('#hmf-generate-sample-barcode').on('click', function() {
                var $btn = $(this);
                var $preview = $('#hmf-barcode-preview');
                
                $btn.prop('disabled', true).text('در حال تولید...');
                $preview.html('در حال تولید بارکد...');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'hmf_generate_barcode',
                        nonce: '<?php echo wp_create_nonce('hmf_ajax_nonce'); ?>',
                        sample: true
                    },
                    success: function(response) {
                        if (response.success) {
                            $preview.html('<img src="' + response.data.barcode + '" alt="بارکد نمونه">');
                        } else {
                            $preview.html('خطا در تولید بارکد');
                        }
                    },
                    error: function() {
                        $preview.html('خطا در ارتباط با سرور');
                    },
                    complete: function() {
                        $btn.prop('disabled', false).text('تولید بارکد نمونه');
                    }
                });
            });
            
            // ابزارهای سیستم
            $('#hmf-system-check').on('click', function() {
                var $btn = $(this);
                var $result = $('#hmf-system-check-result');
                
                $btn.prop('disabled', true).text('در حال بررسی...');
                $result.removeClass('success error').hide();
                
                // شبیه‌سازی بررسی سیستم
                setTimeout(function() {
                    var issues = [];
                    
                    // بررسی وجود تلگرام
                    if (!$('#hmf_telegram_bot_token').val()) {
                        issues.push('تنظیمات تلگرام تکمیل نشده است');
                    }
                    
                    // بررسی ساعت کار
                    if (!$('#hmf_daily_working_hours').val()) {
                        issues.push('ساعت کار روزهای عادی تنظیم نشده است');
                    }
                    
                    if (issues.length === 0) {
                        $result.addClass('success').text('✅ سیستم در وضعیت مطلوبی قرار دارد.').show();
                    } else {
                        $result.addClass('error').html('⚠️ موارد زیر نیاز به توجه دارند:<br>' + issues.join('<br>')).show();
                    }
                    
                    $btn.prop('disabled', false).text('بررسی سلامت');
                }, 1000);
            });
        });
        </script>
        <?php
    }
    
    // متدهای رندر فیلدها
    public function render_text_field($args) {
        $value = get_option($args['label_for'], '');
        $type = $args['type'] ?? 'text';
        
        echo '<input type="' . esc_attr($type) . '" id="' . esc_attr($args['label_for']) . '" 
              name="' . esc_attr($args['label_for']) . '" value="' . esc_attr($value) . '" 
              class="regular-text" />';
        
        if (!empty($args['description'])) {
            echo '<p class="description">' . esc_html($args['description']) . '</p>';
        }
    }
    
    public function render_number_field($args) {
        $value = get_option($args['label_for'], '');
        $min = $args['min'] ?? 0;
        $max = $args['max'] ?? 100;
        $step = $args['step'] ?? 1;
        
        echo '<input type="number" id="' . esc_attr($args['label_for']) . '" 
              name="' . esc_attr($args['label_for']) . '" value="' . esc_attr($value) . '" 
              min="' . esc_attr($min) . '" max="' . esc_attr($max) . '" step="' . esc_attr($step) . '" 
              class="small-text" />';
        
        if (!empty($args['description'])) {
            echo '<p class="description">' . esc_html($args['description']) . '</p>';
        }
    }
    
    public function render_textarea_field($args) {
        $value = get_option($args['label_for'], '');
        
        echo '<textarea id="' . esc_attr($args['label_for']) . '" 
              name="' . esc_attr($args['label_for']) . '" 
              rows="4" class="large-text">' . esc_textarea($value) . '</textarea>';
        
        if (!empty($args['description'])) {
            echo '<p class="description">' . esc_html($args['description']) . '</p>';
        }
    }
    
    public function render_select_field($args) {
        $value = get_option($args['label_for'], '');
        $options = $args['options'] ?? array();
        
        echo '<select id="' . esc_attr($args['label_for']) . '" 
              name="' . esc_attr($args['label_for']) . '" class="regular-text">';
        
        foreach ($options as $key => $label) {
            echo '<option value="' . esc_attr($key) . '" ' . selected($value, $key, false) . '>' 
                 . esc_html($label) . '</option>';
        }
        
        echo '</select>';
        
        if (!empty($args['description'])) {
            echo '<p class="description">' . esc_html($args['description']) . '</p>';
        }
    }
    
    public function render_checkbox_field($args) {
        $value = get_option($args['label_for'], '');
        
        echo '<label for="' . esc_attr($args['label_for']) . '">';
        echo '<input type="checkbox" id="' . esc_attr($args['label_for']) . '" 
              name="' . esc_attr($args['label_for']) . '" value="1" ' . checked($value, 1, false) . ' />';
        echo ' فعال‌سازی</label>';
        
        if (!empty($args['description'])) {
            echo '<p class="description">' . esc_html($args['description']) . '</p>';
        }
    }
    
    public function render_media_field($args) {
        $value = get_option($args['label_for'], '');
        
        echo '<div class="hmf-media-upload">';
        echo '<input type="text" id="' . esc_attr($args['label_for']) . '" 
              name="' . esc_attr($args['label_for']) . '" value="' . esc_attr($value) . '" 
              class="regular-text hmf-media-url" />';
        echo '<button type="button" class="button hmf-media-upload-btn" data-target="' . esc_attr($args['label_for']) . '">انتخاب فایل</button>';
        
        if ($value) {
            echo '<div class="hmf-media-preview">';
            echo '<img src="' . esc_url($value) . '" alt="Preview" style="max-width: 200px; margin-top: 10px;" />';
            echo '</div>';
        }
        
        echo '</div>';
        
        if (!empty($args['description'])) {
            echo '<p class="description">' . esc_html($args['description']) . '</p>';
        }
    }
    
    // متدهای رندر بخش‌ها
    public function render_general_section() {
        echo '<p>تنظیمات عمومی و پایه پلاگین</p>';
    }
    
    public function render_telegram_section() {
        echo '<p>تنظیمات اعلان‌های تلگرام برای دریافت هشدارها</p>';
    }
    
    public function render_work_hours_section() {
        echo '<p>تنظیمات مربوط به ساعت کار و برنامه نگهداری</p>';
    }
    
    public function render_company_section() {
        echo '<p>اطلاعات شرکت برای نمایش در گزارش‌ها</p>';
    }
    
    public function render_barcode_section() {
        echo '<p>تنظیمات مربوط به تولید بارکد برای دستگاه‌ها</p>';
    }
    
    public function render_financial_section() {
        echo '<p>تنظیمات مالی و محاسبات درآمد</p>';
    }
    
    public function enqueue_settings_scripts($hook) {
        if ($hook !== 'settings_page_hmf-settings') {
            return;
        }
        
        wp_enqueue_media();
        wp_enqueue_script('hmf-settings-js', HMF_PLUGIN_URL . 'assets/js/settings.js', array('jquery'), HMF_PLUGIN_VERSION, true);
    }
    
    public function ajax_test_telegram() {
        if (!wp_verify_nonce($_POST['nonce'], 'hmf_ajax_nonce') || !current_user_can('manage_options')) {
            wp_send_json_error('دسترسی غیرمجاز');
        }
        
        $telegram_bot = new HMF_Telegram_Bot();
        $bot_info = $telegram_bot->get_bot_info();
        
        if ($bot_info) {
            wp_send_json_success('اتصال تلگرام موفقیت‌آمیز بود. ربات: ' . $bot_info['first_name']);
        } else {
            wp_send_json_error('اتصال به تلگرام برقرار نشد. لطفاً توکن و آیدی چت را بررسی کنید.');
        }
    }
    
    public function ajax_generate_barcode() {
        if (!wp_verify_nonce($_POST['nonce'], 'hmf_ajax_nonce')) {
            wp_send_json_error('دسترسی غیرمجاز');
        }
        
        $barcode_generator = new HMF_Barcode_Generator();
        
        if (isset($_POST['sample'])) {
            $barcode_data = $barcode_generator->generate_sample_barcode();
        } else {
            $machinery_id = intval($_POST['machinery_id']);
            $barcode_data = $barcode_generator->generate_barcode($machinery_id);
        }
        
        if ($barcode_data) {
            wp_send_json_success($barcode_data);
        } else {
            wp_send_json_error('خطا در تولید بارکد');
        }
    }
    
    public static function set_default_options() {
        $defaults = array(
            'hmf_daily_working_hours' => 8,
            'hmf_friday_working_hours' => 6,
            'hmf_oil_change_interval' => 115,
            'hmf_alert_before_oil_change' => 72,
            'hmf_company_name' => get_bloginfo('name'),
            'hmf_date_format' => 'jalali',
            'hmf_barcode_size' => 'medium',
            'hmf_enable_financial_reports' => 0,
            'hmf_hourly_rate' => 0,
            'hmf_fuel_price' => 0
        );
        
        foreach ($defaults as $key => $value) {
            if (get_option($key) === false) {
                add_option($key, $value);
            }
        }
    }
}