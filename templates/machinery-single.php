<?php
/**
 * Template Name: صفحه دستگاه
 */

get_header(); ?>

<div class="hmf-machinery-single">
    <?php while (have_posts()) : the_post(); ?>
        
        <!-- هدر دستگاه -->
        <div class="hmf-machinery-hero">
            <div class="hmf-hero-background">
                <?php if (has_post_thumbnail()) : ?>
                    <?php the_post_thumbnail('full', array('class' => 'hmf-hero-image')); ?>
                <?php else : ?>
                    <div class="hmf-hero-placeholder"></div>
                <?php endif; ?>
                <div class="hmf-hero-overlay"></div>
            </div>
            
            <div class="hmf-hero-content">
                <?php
                $machinery_data = HMF_Database::get_machinery_data(get_the_ID());
                $status = $machinery_data['status'] ?? 'active';
                $health_percentage = $machinery_data['health_percentage'] ?? 100;
                ?>
                
                <div class="hmf-status-badge hmf-status-<?php echo esc_attr($status); ?>">
                    <?php echo $this->get_status_label($status); ?>
                </div>
                
                <h1><?php the_title(); ?></h1>
                <p class="hmf-machinery-model"><?php echo esc_html($machinery_data['model'] ?? ''); ?></p>
                
                <div class="hmf-health-display">
                    <div class="hmf-health-circle">
                        <div class="hmf-circle-progress" style="--percentage: <?php echo $health_percentage; ?>%">
                            <span class="hmf-percentage"><?php echo $health_percentage; ?>%</span>
                            <span class="hmf-label">سلامت کلی</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- نوار تب‌ها -->
        <div class="hmf-tabs-navigation">
            <button class="hmf-tab-button active" data-target="overview">نمای کلی</button>
            <button class="hmf-tab-button" data-target="performance">عملکرد</button>
            <button class="hmf-tab-button" data-target="maintenance">تعمیرات</button>
            <button class="hmf-tab-button" data-target="hse">ایمنی</button>
            <button class="hmf-tab-button" data-target="gallery">گالری</button>
        </div>
        
        <!-- محتوای تب‌ها -->
        <div class="hmf-tabs-content">
            
            <!-- تب نمای کلی -->
            <div id="overview" class="hmf-tab-content active">
                <div class="hmf-section">
                    <h2 class="hmf-section-title">آمار سریع</h2>
                    <?php echo do_shortcode('[hmf_quick_stats machinery_id="' . get_the_ID() . '"]'); ?>
                </div>
                
                <div class="hmf-section">
                    <h2 class="hmf-section-title">مشخصات فنی</h2>
                    <div class="hmf-specs-grid">
                        <?php $this->render_technical_specs(get_the_ID()); ?>
                    </div>
                </div>
                
                <div class="hmf-section">
                    <h2 class="hmf-section-title">بارکد دستگاه</h2>
                    <?php
                    $barcode_generator = new HMF_Barcode_Generator();
                    $barcode_generator->display_barcode_on_machinery_page(get_the_ID());
                    ?>
                </div>
            </div>
            
            <!-- تب عملکرد -->
            <div id="performance" class="hmf-tab-content">
                <div class="hmf-section">
                    <h2 class="hmf-section-title">نمودارهای عملکرد</h2>
                    <?php echo do_shortcode('[hmf_performance_charts machinery_id="' . get_the_ID() . '"]'); ?>
                </div>
                
                <div class="hmf-section">
                    <h2 class="hmf-section-title">آمار کارکرد</h2>
                    <?php echo do_shortcode('[hmf_working_hours machinery_id="' . get_the_ID() . '"]'); ?>
                </div>
            </div>
            
            <!-- تب تعمیرات -->
            <div id="maintenance" class="hmf-tab-content">
                <div class="hmf-section">
                    <h2 class="hmf-section-title">تاریخچه تعمیرات</h2>
                    <?php echo do_shortcode('[hmf_maintenance_history machinery_id="' . get_the_ID() . '"]'); ?>
                </div>
                
                <div class="hmf-section">
                    <h2 class="hmf-section-title">برنامه نگهداری</h2>
                    <?php echo do_shortcode('[hmf_maintenance_schedule machinery_id="' . get_the_ID() . '"]'); ?>
                </div>
            </div>
            
            <!-- تب ایمنی -->
            <div id="hse" class="hmf-tab-content">
                <div class="hmf-section">
                    <h2 class="hmf-section-title">گواهینامه‌ها</h2>
                    <?php echo do_shortcode('[hmf_certificates machinery_id="' . get_the_ID() . '"]'); ?>
                </div>
                
                <div class="hmf-section">
                    <h2 class="hmf-section-title">چک‌لیست ایمنی</h2>
                    <?php echo do_shortcode('[hmf_safety_checklist machinery_id="' . get_the_ID() . '"]'); ?>
                </div>
            </div>
            
            <!-- تب گالری -->
            <div id="gallery" class="hmf-tab-content">
                <div class="hmf-section">
                    <h2 class="hmf-section-title">گالری تصاویر</h2>
                    <?php $this->render_machinery_gallery(get_the_ID()); ?>
                </div>
            </div>
            
        </div>
        
    <?php endwhile; ?>
</div>

<style>
.hmf-tabs-navigation {
    display: flex;
    border-bottom: 2px solid #e0e0e0;
    margin-bottom: 30px;
    flex-wrap: wrap;
}

.hmf-tab-button {
    background: none;
    border: none;
    padding: 15px 25px;
    cursor: pointer;
    border-bottom: 3px solid transparent;
    font-size: 16px;
    transition: all 0.3s ease;
}

.hmf-tab-button:hover {
    background: #f5f5f5;
}

.hmf-tab-button.active {
    border-bottom-color: #2c5aa0;
    color: #2c5aa0;
    font-weight: bold;
}

.hmf-tabs-content {
    min-height: 400px;
}

.hmf-tab-content {
    display: none;
}

.hmf-tab-content.active {
    display: block;
}

.hmf-specs-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
}

.hmf-spec-item {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid #f0f0f0;
}

.hmf-spec-label {
    font-weight: 600;
    color: #666;
}

.hmf-spec-value {
    color: #333;
}

@media (max-width: 768px) {
    .hmf-tabs-navigation {
        flex-direction: column;
    }
    
    .hmf-tab-button {
        text-align: right;
        border-bottom: 1px solid #e0e0e0;
        border-left: 3px solid transparent;
    }
    
    .hmf-tab-button.active {
        border-left-color: #2c5aa0;
        border-bottom-color: #e0e0e0;
    }
    
    .hmf-specs-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    $('.hmf-tab-button').on('click', function() {
        var target = $(this).data('target');
        
        $('.hmf-tab-button').removeClass('active');
        $('.hmf-tab-content').removeClass('active');
        
        $(this).addClass('active');
        $('#' + target).addClass('active');
    });
});
</script>

<?php get_footer(); ?>