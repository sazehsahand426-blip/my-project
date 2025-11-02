<?php

class HMF_Machinery_Manager {
    
    private $post_type = 'machinery';
    private $taxonomies = array();
    
    public function __construct() {
        $this->taxonomies = array(
            'machinery_type' => array(
                'labels' => array(
                    'name' => 'انواع ماشین آلات',
                    'singular_name' => 'نوع ماشین آلات'
                ),
                'hierarchical' => true,
                'show_admin_column' => true
            ),
            'machinery_project' => array(
                'labels' => array(
                    'name' => 'پروژه‌ها',
                    'singular_name' => 'پروژه'
                ),
                'hierarchical' => true,
                'show_admin_column' => true
            ),
            'machinery_location' => array(
                'labels' => array(
                    'name' => 'موقعیت‌ها',
                    'singular_name' => 'موقعیت'
                ),
                'hierarchical' => true,
                'show_admin_column' => true
            )
        );
        
        add_action('init', array($this, 'register_machinery_post_type'));
        add_action('init', array($this, 'register_machinery_taxonomies'));
        add_action('add_meta_boxes', array($this, 'add_machinery_meta_boxes'));
        add_action('save_post', array($this, 'save_machinery_data'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_filter('manage_' . $this->post_type . '_posts_columns', array($this, 'add_custom_columns'));
        add_action('manage_' . $this->post_type . '_posts_custom_column', array($this, 'render_custom_columns'), 10, 2);
        add_action('rest_api_init', array($this, 'register_rest_fields'));
    }
    
    public function register_machinery_post_type() {
        $labels = array(
            'name' => 'ماشین آلات',
            'singular_name' => 'ماشین آلات',
            'menu_name' => 'مدیریت ناوگان',
            'name_admin_bar' => 'ماشین آلات',
            'add_new' => 'افزودن دستگاه جدید',
            'add_new_item' => 'افزودن دستگاه جدید',
            'new_item' => 'دستگاه جدید',
            'edit_item' => 'ویرایش دستگاه',
            'view_item' => 'مشاهده دستگاه',
            'all_items' => 'تمام دستگاه‌ها',
            'search_items' => 'جستجوی دستگاه‌ها',
            'parent_item_colon' => 'دستگاه مادر:',
            'not_found' => 'دستگاهی یافت نشد.',
            'not_found_in_trash' => 'دستگاهی در زباله‌دان یافت نشد.'
        );
        
        $args = array(
            'labels' => $labels,
            'public' => true,
            'publicly_queryable' => true,
            'show_ui' => true,
            'show_in_menu' => true,
            'show_in_nav_menus' => true,
            'show_in_admin_bar' => true,
            'show_in_rest' => true,
            'rest_base' => 'machinery',
            'capability_type' => 'post',
            'has_archive' => true,
            'hierarchical' => false,
            'menu_position' => 30,
            'menu_icon' => 'dashicons-hammer',
            'supports' => array('title', 'thumbnail', 'editor', 'excerpt'),
            'taxonomies' => array_keys($this->taxonomies),
            'rewrite' => array('slug' => 'machinery')
        );
        
        register_post_type($this->post_type, $args);
    }
    
    public function register_machinery_taxonomies() {
        foreach ($this->taxonomies as $taxonomy => $args) {
            register_taxonomy($taxonomy, $this->post_type, $args);
        }
    }
    
    public function add_machinery_meta_boxes() {
        add_meta_box(
            'machinery_details',
            'جزئیات فنی دستگاه',
            array($this, 'render_machinery_details_meta_box'),
            $this->post_type,
            'normal',
            'high'
        );
        
        add_meta_box(
            'machinery_status',
            'وضعیت فعلی دستگاه',
            array($this, 'render_machinery_status_meta_box'),
            $this->post_type,
            'side',
            'default'
        );
        
        add_meta_box(
            'machinery_gallery',
            'گالری تصاویر دستگاه',
            array($this, 'render_machinery_gallery_meta_box'),
            $this->post_type,
            'normal',
            'default'
        );
        
        add_meta_box(
            'machinery_quick_stats',
            'آمار سریع',
            array($this, 'render_quick_stats_meta_box'),
            $this->post_type,
            'side',
            'default'
        );
    }
    
    public function render_machinery_details_meta_box($post) {
        wp_nonce_field('save_machinery_data', 'machinery_nonce');
        
        $machinery_data = HMF_Database::get_machinery_data($post->ID);
        
        ?>
        <div class="hmf-form-grid">
            <div class="hmf-form-group">
                <label for="machinery_model">مدل دستگاه</label>
                <input type="text" id="machinery_model" name="machinery_model" 
                       value="<?php echo esc_attr($machinery_data['model'] ?? ''); ?>" 
                       class="regular-text">
            </div>
            
            <div class="hmf-form-group">
                <label for="serial_number">شماره سریال</label>
                <input type="text" id="serial_number" name="serial_number" 
                       value="<?php echo esc_attr($machinery_data['serial_number'] ?? ''); ?>" 
                       class="regular-text">
            </div>
            
            <div class="hmf-form-group">
                <label for="manufacture_year">سال ساخت</label>
                <input type="number" id="manufacture_year" name="manufacture_year" 
                       value="<?php echo esc_attr($machinery_data['manufacture_year'] ?? ''); ?>" 
                       min="1900" max="<?php echo date('Y'); ?>" class="small-text">
            </div>
            
            <div class="hmf-form-group">
                <label for="current_project">پروژه فعلی</label>
                <select id="current_project" name="current_project" class="regular-text">
                    <option value="">انتخاب پروژه</option>
                    <?php
                    $projects = get_terms(array(
                        'taxonomy' => 'machinery_project',
                        'hide_empty' => false
                    ));
                    
                    foreach ($projects as $project) {
                        $selected = ($machinery_data['current_project'] ?? '') === $project->name ? 'selected' : '';
                        echo '<option value="' . esc_attr($project->name) . '" ' . $selected . '>' . esc_html($project->name) . '</option>';
                    }
                    ?>
                </select>
            </div>
            
            <div class="hmf-form-group">
                <label for="current_operator">اپراتور فعلی</label>
                <input type="text" id="current_operator" name="current_operator" 
                       value="<?php echo esc_attr($machinery_data['current_operator'] ?? ''); ?>" 
                       class="regular-text">
            </div>
            
            <div class="hmf-form-group">
                <label for="total_working_hours">کارکرد کل (ساعت)</label>
                <input type="number" id="total_working_hours" name="total_working_hours" 
                       value="<?php echo esc_attr($machinery_data['total_working_hours'] ?? 0); ?>" 
                       min="0" step="1" class="small-text">
            </div>
            
            <div class="hmf-form-group">
                <label for="last_oil_change_date">تاریخ آخرین تعویض روغن</label>
                <input type="date" id="last_oil_change_date" name="last_oil_change_date" 
                       value="<?php echo esc_attr($machinery_data['last_oil_change_date'] ?? ''); ?>" 
                       class="regular-text">
            </div>
            
            <div class="hmf-form-group full-width">
                <label for="technical_specs">مشخصات فنی</label>
                <textarea id="technical_specs" name="technical_specs" rows="5" class="large-text"><?php 
                    echo esc_textarea(get_post_meta($post->ID, 'technical_specs', true)); 
                ?></textarea>
            </div>
        </div>
        
        <style>
        .hmf-form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .hmf-form-group {
            display: flex;
            flex-direction: column;
        }
        
        .hmf-form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .hmf-form-group label {
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .hmf-form-group input,
        .hmf-form-group select,
        .hmf-form-group textarea {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        </style>
        <?php
    }
    
    public function render_machinery_status_meta_box($post) {
        $machinery_data = HMF_Database::get_machinery_data($post->ID);
        $status = $machinery_data['status'] ?? 'active';
        $health_percentage = $machinery_data['health_percentage'] ?? 100;
        
        ?>
        <div class="hmf-status-widget">
            <div class="hmf-status-indicator">
                <label for="machinery_status">وضعیت دستگاه:</label>
                <select id="machinery_status" name="machinery_status" class="widefat">
                    <option value="active" <?php selected($status, 'active'); ?>>فعال</option>
                    <option value="inactive" <?php selected($status, 'inactive'); ?>>غیرفعال</option>
                    <option value="maintenance" <?php selected($status, 'maintenance'); ?>>در حال تعمیر</option>
                    <option value="reserved" <?php selected($status, 'reserved'); ?>>رزرو شده</option>
                </select>
            </div>
            
            <div class="hmf-health-meter">
                <label>درصد سلامت دستگاه:</label>
                <div class="hmf-health-display">
                    <input type="range" id="health_percentage" name="health_percentage" 
                           min="0" max="100" value="<?php echo esc_attr($health_percentage); ?>" 
                           class="hmf-health-slider">
                    <span class="hmf-health-value"><?php echo esc_html($health_percentage); ?>%</span>
                </div>
                <div class="hmf-health-bar">
                    <div class="hmf-health-fill" style="width: <?php echo esc_attr($health_percentage); ?>%"></div>
                </div>
            </div>
            
            <div class="hmf-quick-actions">
                <button type="button" class="button button-primary hmf-quick-btn" data-action="add_working_hours">
                    ثبت ساعت کارکرد
                </button>
                <button type="button" class="button hmf-quick-btn" data-action="log_maintenance">
                    ثبت تعمیرات
                </button>
            </div>
        </div>
        
        <style>
        .hmf-status-widget > div {
            margin-bottom: 15px;
        }
        
        .hmf-health-display {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 10px 0;
        }
        
        .hmf-health-slider {
            flex: 1;
        }
        
        .hmf-health-value {
            font-weight: bold;
            min-width: 40px;
        }
        
        .hmf-health-bar {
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
        
        .hmf-quick-actions {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .hmf-quick-btn {
            text-align: center;
        }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            $('#health_percentage').on('input', function() {
                $('.hmf-health-value').text($(this).val() + '%');
                $('.hmf-health-fill').css('width', $(this).val() + '%');
            });
            
            $('.hmf-quick-btn').on('click', function() {
                var action = $(this).data('action');
                // باز کردن مودال مربوطه
                $('#hmf-' + action + '-modal').show();
            });
        });
        </script>
        <?php
    }
    
    public function render_machinery_gallery_meta_box($post) {
        $gallery_images = get_post_meta($post->ID, 'machinery_gallery', true);
        $gallery_images = $gallery_images ? explode(',', $gallery_images) : array();
        
        ?>
        <div class="hmf-gallery-manager">
            <div class="hmf-gallery-preview">
                <?php foreach ($gallery_images as $image_id): ?>
                    <?php if ($image_url = wp_get_attachment_image_url($image_id, 'thumbnail')): ?>
                        <div class="hmf-gallery-item" data-id="<?php echo esc_attr($image_id); ?>">
                            <img src="<?php echo esc_url($image_url); ?>" alt="">
                            <button type="button" class="hmf-remove-image">×</button>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            
            <input type="hidden" id="machinery_gallery" name="machinery_gallery" 
                   value="<?php echo esc_attr(implode(',', $gallery_images)); ?>">
            
            <div class="hmf-gallery-actions">
                <button type="button" class="button hmf-add-images">
                    افزودن تصاویر
                </button>
                <button type="button" class="button hmf-remove-all-images">
                    حذف همه تصاویر
                </button>
            </div>
        </div>
        
        <style>
        .hmf-gallery-preview {
            display: grid;
            grid-template-columns: repeat(auto-fill, 100px);
            gap: 10px;
            margin-bottom: 15px;
            min-height: 100px;
            border: 1px dashed #ccc;
            padding: 10px;
            border-radius: 4px;
        }
        
        .hmf-gallery-item {
            position: relative;
            width: 100px;
            height: 100px;
            border: 1px solid #ddd;
            border-radius: 4px;
            overflow: hidden;
        }
        
        .hmf-gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .hmf-remove-image {
            position: absolute;
            top: 2px;
            right: 2px;
            background: #ff4444;
            color: white;
            border: none;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            cursor: pointer;
            font-size: 14px;
            line-height: 1;
        }
        
        .hmf-gallery-actions {
            display: flex;
            gap: 10px;
        }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            var frame;
            
            $('.hmf-add-images').on('click', function(e) {
                e.preventDefault();
                
                if (frame) {
                    frame.open();
                    return;
                }
                
                frame = wp.media({
                    title: 'انتخاب تصاویر',
                    button: {
                        text: 'استفاده از تصاویر انتخاب شده'
                    },
                    multiple: true
                });
                
                frame.on('select', function() {
                    var attachmentIds = [];
                    var attachments = frame.state().get('selection').toJSON();
                    
                    $('.hmf-gallery-preview').empty();
                    
                    attachments.forEach(function(attachment) {
                        attachmentIds.push(attachment.id);
                        $('.hmf-gallery-preview').append(
                            '<div class="hmf-gallery-item" data-id="' + attachment.id + '">' +
                            '<img src="' + attachment.sizes.thumbnail.url + '" alt="">' +
                            '<button type="button" class="hmf-remove-image">×</button>' +
                            '</div>'
                        );
                    });
                    
                    $('#machinery_gallery').val(attachmentIds.join(','));
                });
                
                frame.open();
            });
            
            $('.hmf-gallery-preview').on('click', '.hmf-remove-image', function() {
                var $item = $(this).closest('.hmf-gallery-item');
                var imageId = $item.data('id');
                var currentIds = $('#machinery_gallery').val().split(',').filter(Boolean);
                
                currentIds = currentIds.filter(function(id) {
                    return id != imageId;
                });
                
                $('#machinery_gallery').val(currentIds.join(','));
                $item.remove();
            });
            
            $('.hmf-remove-all-images').on('click', function() {
                $('.hmf-gallery-preview').empty();
                $('#machinery_gallery').val('');
            });
        });
        </script>
        <?php
    }
    
    public function render_quick_stats_meta_box($post) {
        $machinery_data = HMF_Database::get_machinery_data($post->ID);
        $maintenance_calculator = new HMF_Maintenance_Calculator();
        $oil_change_data = $maintenance_calculator->check_oil_change_alert($post->ID);
        
        ?>
        <div class="hmf-quick-stats">
            <div class="hmf-stat-item">
                <span class="hmf-stat-label">ساعت کارکرد از آخرین تعویض روغن:</span>
                <span class="hmf-stat-value"><?php echo esc_html($oil_change_data['total_hours'] ?? 0); ?> ساعت</span>
            </div>
            
            <div class="hmf-stat-item">
                <span class="hmf-stat-label">ساعت باقیمانده تا تعویض روغن:</span>
                <span class="hmf-stat-value <?php echo ($oil_change_data['remaining_hours'] ?? 0) <= 72 ? 'hmf-warning' : ''; ?>">
                    <?php echo esc_html($oil_change_data['remaining_hours'] ?? 115); ?> ساعت
                </span>
            </div>
            
            <div class="hmf-stat-item">
                <span class="hmf-stat-label">میانگین مصرف سوخت روزانه:</span>
                <span class="hmf-stat-value"><?php echo $this->get_daily_fuel_consumption($post->ID); ?> لیتر</span>
            </div>
            
            <div class="hmf-stat-item">
                <span class="hmf-stat-label">تعداد تعمیرات 30 روز گذشته:</span>
                <span class="hmf-stat-value"><?php echo $this->get_recent_maintenance_count($post->ID); ?></span>
            </div>
            
            <div class="hmf-stat-item">
                <span class="hmf-stat-label">گواهینامه‌های منقضی:</span>
                <span class="hmf-stat-value hmf-danger"><?php echo $this->get_expired_certificates_count($post->ID); ?></span>
            </div>
        </div>
        
        <style>
        .hmf-quick-stats {
            font-size: 13px;
        }
        
        .hmf-stat-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .hmf-stat-item:last-child {
            border-bottom: none;
        }
        
        .hmf-stat-label {
            color: #666;
        }
        
        .hmf-stat-value {
            font-weight: 600;
        }
        
        .hmf-stat-value.hmf-warning {
            color: #ff9800;
        }
        
        .hmf-stat-value.hmf-danger {
            color: #f44336;
        }
        </style>
        <?php
    }
    
    public function save_machinery_data($post_id) {
        // بررسی nonce
        if (!isset($_POST['machinery_nonce']) || !wp_verify_nonce($_POST['machinery_nonce'], 'save_machinery_data')) {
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
        
        // آماده‌سازی داده‌ها
        $machinery_data = array(
            'machinery_id' => $post_id,
            'model' => sanitize_text_field($_POST['machinery_model'] ?? ''),
            'serial_number' => sanitize_text_field($_POST['serial_number'] ?? ''),
            'manufacture_year' => intval($_POST['manufacture_year'] ?? 0),
            'current_project' => sanitize_text_field($_POST['current_project'] ?? ''),
            'status' => sanitize_text_field($_POST['machinery_status'] ?? 'active'),
            'health_percentage' => intval($_POST['health_percentage'] ?? 100),
            'last_oil_change_date' => sanitize_text_field($_POST['last_oil_change_date'] ?? ''),
            'total_working_hours' => intval($_POST['total_working_hours'] ?? 0),
            'current_operator' => sanitize_text_field($_POST['current_operator'] ?? '')
        );
        
        // ذخیره مشخصات فنی
        if (isset($_POST['technical_specs'])) {
            update_post_meta($post_id, 'technical_specs', sanitize_textarea_field($_POST['technical_specs']));
        }
        
        // ذخیره گالری
        if (isset($_POST['machinery_gallery'])) {
            update_post_meta($post_id, 'machinery_gallery', sanitize_text_field($_POST['machinery_gallery']));
        }
        
        // بررسی وجود رکورد قبلی
        $existing_data = HMF_Database::get_machinery_data($post_id);
        
        if ($existing_data) {
            // به‌روزرسانی رکورد موجود
            HMF_Database::update_machinery_data($post_id, $machinery_data);
        } else {
            // ایجاد رکورد جدید
            HMF_Database::insert_machinery_data($machinery_data);
        }
        
        // پاکسازی کش
        $cache_manager = new HMF_Cache_Manager();
        $cache_manager->clear_machinery_cache($post_id);
    }
    
    public function add_custom_columns($columns) {
        $new_columns = array();
        
        foreach ($columns as $key => $value) {
            if ($key === 'title') {
                $new_columns[$key] = $value;
                $new_columns['model'] = 'مدل';
                $new_columns['serial_number'] = 'شماره سریال';
                $new_columns['status'] = 'وضعیت';
                $new_columns['health'] = 'سلامت';
                $new_columns['project'] = 'پروژه';
            } else {
                $new_columns[$key] = $value;
            }
        }
        
        return $new_columns;
    }
    
    public function render_custom_columns($column, $post_id) {
        $machinery_data = HMF_Database::get_machinery_data($post_id);
        
        switch ($column) {
            case 'model':
                echo esc_html($machinery_data['model'] ?? '-');
                break;
                
            case 'serial_number':
                echo esc_html($machinery_data['serial_number'] ?? '-');
                break;
                
            case 'status':
                $status = $machinery_data['status'] ?? 'active';
                $status_labels = array(
                    'active' => 'فعال',
                    'inactive' => 'غیرفعال',
                    'maintenance' => 'در حال تعمیر',
                    'reserved' => 'رزرو شده'
                );
                echo '<span class="hmf-status-badge hmf-status-' . esc_attr($status) . '">' . 
                     esc_html($status_labels[$status] ?? $status) . '</span>';
                break;
                
            case 'health':
                $health = $machinery_data['health_percentage'] ?? 100;
                $health_class = $health >= 80 ? 'hmf-health-good' : 
                               ($health >= 60 ? 'hmf-health-warning' : 'hmf-health-bad');
                echo '<div class="hmf-health-display-small">';
                echo '<div class="hmf-health-bar-small">';
                echo '<div class="hmf-health-fill-small ' . $health_class . '" style="width: ' . esc_attr($health) . '%"></div>';
                echo '</div>';
                echo '<span>' . esc_html($health) . '%</span>';
                echo '</div>';
                break;
                
            case 'project':
                echo esc_html($machinery_data['current_project'] ?? '-');
                break;
        }
    }
    
    public function enqueue_admin_scripts($hook) {
        if ($hook === 'post.php' || $hook === 'post-new.php') {
            wp_enqueue_media();
        }
    }
    
    public function register_rest_fields() {
        register_rest_field($this->post_type, 'hmf_data', array(
            'get_callback' => array($this, 'get_rest_machinery_data'),
            'update_callback' => null,
            'schema' => null
        ));
    }
    
    public function get_rest_machinery_data($object) {
        $post_id = $object['id'];
        $machinery_data = HMF_Database::get_machinery_data($post_id);
        
        return array(
            'model' => $machinery_data['model'] ?? '',
            'serial_number' => $machinery_data['serial_number'] ?? '',
            'status' => $machinery_data['status'] ?? 'active',
            'health_percentage' => $machinery_data['health_percentage'] ?? 100,
            'current_project' => $machinery_data['current_project'] ?? ''
        );
    }
    
    // متدهای کمکی
    private function get_daily_fuel_consumption($machinery_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_working_hours';
        $query = $wpdb->prepare(
            "SELECT AVG(fuel_consumption) as avg_fuel 
             FROM $table_name 
             WHERE machinery_id = %d AND work_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)",
            $machinery_id
        );
        
        $result = $wpdb->get_var($query);
        return $result ? round($result, 2) : 0;
    }
    
    private function get_recent_maintenance_count($machinery_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_maintenance_logs';
        $query = $wpdb->prepare(
            "SELECT COUNT(*) 
             FROM $table_name 
             WHERE machinery_id = %d AND performed_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)",
            $machinery_id
        );
        
        return $wpdb->get_var($query) ?: 0;
    }
    
    private function get_expired_certificates_count($machinery_id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_certificates';
        $query = $wpdb->prepare(
            "SELECT COUNT(*) 
             FROM $table_name 
             WHERE machinery_id = %d AND expiry_date <= NOW() AND status = 'active'",
            $machinery_id
        );
        
        return $wpdb->get_var($query) ?: 0;
    }
    
    public function get_machinery_stats($machinery_id) {
        $machinery_data = HMF_Database::get_machinery_data($machinery_id);
        $maintenance_calculator = new HMF_Maintenance_Calculator();
        $oil_change_data = $maintenance_calculator->check_oil_change_alert($machinery_id);
        
        return array(
            'basic_info' => array(
                'model' => $machinery_data['model'] ?? '',
                'serial_number' => $machinery_data['serial_number'] ?? '',
                'status' => $machinery_data['status'] ?? 'active',
                'health_percentage' => $machinery_data['health_percentage'] ?? 100
            ),
            'maintenance' => $oil_change_data,
            'fuel_consumption' => $this->get_daily_fuel_consumption($machinery_id),
            'recent_maintenance' => $this->get_recent_maintenance_count($machinery_id),
            'expired_certificates' => $this->get_expired_certificates_count($machinery_id)
        );
    }
    
    public function save_machinery_data_ajax($data) {
        $post_id = intval($data['post_id']);
        
        if (!current_user_can('edit_post', $post_id)) {
            return false;
        }
        
        return $this->save_machinery_data($post_id);
    }
}