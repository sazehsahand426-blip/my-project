jQuery(document).ready(function($) {
    'use strict';
    
    // مدیریت ویجت‌های HMF در المنتور
    function initHMFWidgets() {
        // بارگذاری نمودارها وقتی ویجت‌ها visible می‌شوند
        initChartsOnVisible();
        
        // مدیریت رویدادهای ویجت‌ها
        initWidgetEvents();
        
        // به‌روزرسانی داینامیک داده‌ها
        initDynamicUpdates();
    }
    
    // بارگذاری نمودارها وقتی در viewport قرار می‌گیرند
    function initChartsOnVisible() {
        if (typeof IntersectionObserver !== 'undefined') {
            const chartObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const canvas = entry.target;
                        initChart(canvas);
                        chartObserver.unobserve(canvas);
                    }
                });
            }, { threshold: 0.1 });
            
            $('canvas[data-chart-data]').each(function() {
                chartObserver.observe(this);
            });
        } else {
            // Fallback برای مرورگرهای قدیمی
            $('canvas[data-chart-data]').each(function() {
                initChart(this);
            });
        }
    }
    
    // مقداردهی اولیه نمودار
    function initChart(canvas) {
        const chartData = JSON.parse(canvas.dataset.chartData);
        const chartType = canvas.dataset.chartType || 'bar';
        
        if (window.Chart && chartData) {
            try {
                new Chart(canvas, {
                    type: chartType,
                    data: chartData,
                    options: getChartOptions(chartType)
                });
            } catch (error) {
                console.error('Error initializing chart:', error);
            }
        }
    }
    
    // تنظیمات نمودارها
    function getChartOptions(chartType) {
        const baseOptions = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    rtl: true,
                    labels: {
                        font: {
                            family: 'Tahoma, Arial, sans-serif'
                        },
                        padding: 15
                    }
                },
                tooltip: {
                    rtl: true,
                    bodyFont: {
                        family: 'Tahoma, Arial, sans-serif'
                    },
                    titleFont: {
                        family: 'Tahoma, Arial, sans-serif'
                    },
                    padding: 10,
                    backgroundColor: 'rgba(0, 0, 0, 0.8)'
                }
            },
            scales: {
                x: {
                    ticks: {
                        font: {
                            family: 'Tahoma, Arial, sans-serif'
                        }
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.1)'
                    }
                },
                y: {
                    ticks: {
                        font: {
                            family: 'Tahoma, Arial, sans-serif'
                        }
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.1)'
                    }
                }
            },
            animation: {
                duration: 1000,
                easing: 'easeOutQuart'
            }
        };
        
        // تنظیمات خاص برای انواع مختلف نمودار
        if (chartType === 'line') {
            baseOptions.elements = {
                line: {
                    tension: 0.4
                },
                point: {
                    radius: 4,
                    hoverRadius: 6
                }
            };
        }
        
        return baseOptions;
    }
    
    // مدیریت رویدادهای ویجت‌ها
    function initWidgetEvents() {
        // کلیک روی دکمه مشاهده جزئیات
        $(document).on('click', '.hmf-view-details-btn', function(e) {
            e.preventDefault();
            const url = $(this).attr('href');
            if (url) {
                window.open(url, '_blank');
            }
        });
        
        // هاور روی کارت‌ها
        $('.hmf-machinery-card-elementor').hover(
            function() {
                $(this).addClass('hmf-card-hover');
            },
            function() {
                $(this).removeClass('hmf-card-hover');
            }
        );
        
        // کلیک روی آیتم‌های لیست
        $(document).on('click', '.hmf-alert-item, .hmf-maintenance-item, .hmf-certificate-alert', function() {
            $(this).toggleClass('hmf-item-active');
        });
    }
    
    // به‌روزرسانی داینامیک داده‌ها
    function initDynamicUpdates() {
        // به‌روزرسانی وضعیت دستگاه‌ها هر 30 ثانیه
        setInterval(updateWidgetsData, 30000);
        
        // به‌روزرسانی وقتی تب عوض می‌شود
        $(document).on('click', '.elementor-tab-title', function() {
            setTimeout(updateVisibleWidgets, 500);
        });
    }
    
    // به‌روزرسانی داده‌های ویجت‌های visible
    function updateVisibleWidgets() {
        $('.elementor-widget-hmf-machinery-card:visible').each(function() {
            const machineryId = $(this).find('.hmf-machinery-card-elementor').data('machinery-id');
            if (machineryId) {
                updateMachineryCard(machineryId, $(this));
            }
        });
    }
    
    // به‌روزرسانی کارت دستگاه
    function updateMachineryCard(machineryId, $widget) {
        $.ajax({
            url: hmf_elementor.ajax_url,
            type: 'POST',
            data: {
                action: 'hmf_get_machinery_data',
                nonce: hmf_elementor.nonce,
                machinery_id: machineryId
            },
            success: function(response) {
                if (response.success) {
                    updateCardUI($widget, response.data);
                }
            },
            error: function() {
                console.error('Error updating machinery card');
            }
        });
    }
    
    // به‌روزرسانی UI کارت
    function updateCardUI($widget, data) {
        // به‌روزرسانی وضعیت
        $widget.find('.hmf-status-indicator')
               .removeClass('active inactive maintenance reserved')
               .addClass(data.status)
               .find('.hmf-status-dot')
               .attr('class', 'hmf-status-dot');
        
        // به‌روزرسانی سلامت
        $widget.find('.hmf-health-progress .hmf-progress-fill')
               .css('width', data.health_percentage + '%');
        $widget.find('.hmf-health-progress .hmf-progress-label span:last-child')
               .text(data.health_percentage + '%');
        
        // به‌روزرسانی تعویض روغن
        if (data.oil_change) {
            $widget.find('.hmf-oil-change-progress .hmf-progress-fill')
                   .css('width', data.oil_change.percentage + '%');
            $widget.find('.hmf-oil-change-progress .hmf-progress-label span:last-child')
                   .text(data.oil_change.remaining_hours + ' ساعت باقیمانده');
        }
    }
    
    // به‌روزرسانی کلی داده‌های ویجت‌ها
    function updateWidgetsData() {
        updateVisibleWidgets();
        
        // به‌روزرسانی ویجت وضعیت سریع
        $('.elementor-widget-hmf-quick-status:visible').each(function() {
            updateQuickStatusWidget($(this));
        });
    }
    
    // به‌روزرسانی ویجت وضعیت سریع
    function updateQuickStatusWidget($widget) {
        $.ajax({
            url: hmf_elementor.ajax_url,
            type: 'POST',
            data: {
                action: 'hmf_get_quick_status',
                nonce: hmf_elementor.nonce
            },
            success: function(response) {
                if (response.success) {
                    updateQuickStatusUI($widget, response.data);
                }
            }
        });
    }
    
    // به‌روزرسانی UI وضعیت سریع
    function updateQuickStatusUI($widget, data) {
        // پیاده‌سازی به‌روزرسانی رابط کاربری
        // این قسمت بستگی به ساختار داده‌های بازگشتی دارد
    }
    
    // مدیریت خطاها
    function handleWidgetErrors() {
        $(document).on('ajaxError', function(event, xhr, settings, error) {
            console.error('AJAX Error:', error);
            
            // نمایش پیام خطا به کاربر
            if (settings.url.includes('hmf_')) {
                showErrorMessage('خطا در بارگذاری داده‌ها. لطفاً صفحه را رفرش کنید.');
            }
        });
    }
    
    // نمایش پیام خطا
    function showErrorMessage(message) {
        const errorDiv = $('<div class="hmf-error-message">' + message + '</div>');
        $('body').append(errorDiv);
        
        errorDiv.fadeIn().delay(5000).fadeOut(function() {
            $(this).remove();
        });
    }
    
    // استایل پیام خطا
    $('<style>').text(`
        .hmf-error-message {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #f44336;
            color: white;
            padding: 15px 20px;
            border-radius: 4px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            z-index: 10000;
            display: none;
            max-width: 300px;
            font-family: Tahoma, Arial, sans-serif;
            font-size: 14px;
        }
        
        .hmf-card-hover {
            transform: translateY(-2px) !important;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15) !important;
        }
        
        .hmf-item-active {
            background: #e3f2fd !important;
            border-color: #2196f3 !important;
        }
    `).appendTo('head');
    
    // راه‌اندازی وقتی المنتور آماده است
    if (window.elementorFrontend) {
        elementorFrontend.hooks.addAction('frontend/element_ready/global', initHMFWidgets);
    } else {
        // Fallback برای وقتی که المنتور نیست
        $(window).on('load', initHMFWidgets);
    }
    
    // مدیریت خطاها
    handleWidgetErrors();
    
    // توابع عمومی برای استفاده در سایر بخش‌ها
    window.HMFElementor = {
        refreshCharts: function() {
            $('canvas[data-chart-data]').each(function() {
                initChart(this);
            });
        },
        
        updateMachineryWidget: function(machineryId) {
            $('.hmf-machinery-card-elementor[data-machinery-id="' + machineryId + '"]')
                .closest('.elementor-widget')
                .each(function() {
                    updateMachineryCard(machineryId, $(this));
                });
        },
        
        showLoading: function($element) {
            $element.addClass('hmf-loading');
        },
        
        hideLoading: function($element) {
            $element.removeClass('hmf-loading');
        }
    };
});