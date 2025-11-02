jQuery(document).ready(function($) {
    'use strict';
    
    // مدیریت تاریخ‌های شمسی
    function initJalaliDatePickers() {
        $('.hmf-jalali-datepicker').each(function() {
            $(this).datepicker({
                dateFormat: 'yy/mm/dd',
                changeMonth: true,
                changeYear: true,
                yearRange: '1400:1500'
            });
        });
    }
    
    // آپلود مدیا
    function initMediaUploaders() {
        $('.hmf-media-upload-btn').on('click', function(e) {
            e.preventDefault();
            
            var $button = $(this);
            var $target = $('#' + $button.data('target'));
            var frame = wp.media({
                title: 'انتخاب فایل',
                button: { text: 'استفاده از این فایل' },
                multiple: false
            });
            
            frame.on('select', function() {
                var attachment = frame.state().get('selection').first().toJSON();
                $target.val(attachment.url);
                
                // نمایش پیش‌نمایش
                var $preview = $button.siblings('.hmf-media-preview');
                if (attachment.type === 'image') {
                    $preview.html('<img src="' + attachment.url + '" style="max-width: 200px; margin-top: 10px;">');
                }
            });
            
            frame.open();
        });
    }
    
    // مدیریت اسلایدر سلامت
    function initHealthSliders() {
        $('.hmf-health-slider').on('input', function() {
            var $slider = $(this);
            var value = $slider.val();
            var $display = $slider.siblings('.hmf-health-value');
            var $fill = $slider.closest('.hmf-health-meter').find('.hmf-health-fill');
            
            $display.text(value + '%');
            $fill.css('width', value + '%');
        });
    }
    
    // AJAX مدیریت دستگاه‌ها
    function initMachineryAJAX() {
        $('.hmf-ajax-action').on('click', function(e) {
            e.preventDefault();
            
            var $button = $(this);
            var action = $button.data('action');
            var machineryId = $button.data('machinery-id');
            
            $button.prop('disabled', true).text('در حال پردازش...');
            
            $.ajax({
                url: hmf_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'hmf_' + action,
                    nonce: hmf_ajax.nonce,
                    machinery_id: machineryId
                },
                success: function(response) {
                    if (response.success) {
                        showNotification(response.data, 'success');
                    } else {
                        showNotification(response.data, 'error');
                    }
                },
                error: function() {
                    showNotification('خطا در ارتباط با سرور', 'error');
                },
                complete: function() {
                    $button.prop('disabled', false).text($button.data('original-text'));
                }
            });
        });
    }
    
    // نمایش نوتیفیکیشن
    function showNotification(message, type) {
        var $notification = $('<div class="hmf-notification hmf-notification-' + type + '">' + message + '</div>');
        
        $('body').append($notification);
        
        $notification.fadeIn().delay(3000).fadeOut(function() {
            $(this).remove();
        });
    }
    
    // فیلترهای پیشرفته
    function initAdvancedFilters() {
        $('.hmf-filter-toggle').on('click', function() {
            $(this).siblings('.hmf-filter-options').slideToggle();
        });
        
        $('.hmf-apply-filters').on('click', function() {
            var filters = {};
            
            $(this).closest('.hmf-filter-options').find('select, input').each(function() {
                var $field = $(this);
                var name = $field.attr('name');
                var value = $field.val();
                
                if (value) {
                    filters[name] = value;
                }
            });
            
            // اعمال فیلترها (می‌تواند AJAX باشد)
            console.log('Applied filters:', filters);
        });
    }
    
    // نمودارهای داینامیک
    function initDynamicCharts() {
        if (typeof Chart === 'undefined') {
            return;
        }
        
        $('.hmf-chart-container').each(function() {
            var $container = $(this);
            var chartType = $container.data('chart-type');
            var chartData = $container.data('chart-data');
            
            if (chartData) {
                renderChart($container, chartType, chartData);
            }
        });
    }
    
    function renderChart($container, type, data) {
        var ctx = $container.find('canvas')[0].getContext('2d');
        
        new Chart(ctx, {
            type: type,
            data: data,
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                        rtl: true
                    },
                    title: {
                        display: true,
                        text: $container.data('chart-title')
                    }
                }
            }
        });
    }
    
    // مقداردهی اولیه
    initJalaliDatePickers();
    initMediaUploaders();
    initHealthSliders();
    initMachineryAJAX();
    initAdvancedFilters();
    initDynamicCharts();
    
    // استایل نوتیفیکیشن
    $('<style>').text(`
        .hmf-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 4px;
            color: white;
            z-index: 10000;
            display: none;
            min-width: 300px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        
        .hmf-notification-success { background: #4caf50; }
        .hmf-notification-error { background: #f44336; }
        .hmf-notification-warning { background: #ff9800; }
    `).appendTo('head');
});