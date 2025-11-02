jQuery(document).ready(function($) {
    'use strict';
    
    // مدیریت تب‌های صفحه دستگاه
    function initMachineryTabs() {
        $('.hmf-tab-button').on('click', function(e) {
            e.preventDefault();
            
            var $button = $(this);
            var target = $button.data('target');
            
            // غیرفعال کردن همه تب‌ها
            $('.hmf-tab-button').removeClass('active');
            $('.hmf-tab-content').removeClass('active');
            
            // فعال کردن تب انتخاب شده
            $button.addClass('active');
            $('#' + target).addClass('active');
        });
    }
    
    // بارگذاری داینامیک نمودارها
    function initDynamicCharts() {
        if (typeof Chart === 'undefined') {
            return;
        }
        
        $('.hmf-performance-chart').each(function() {
            var $chart = $(this);
            var machineryId = $chart.data('machinery-id');
            var chartType = $chart.data('chart-type');
            
            loadChartData(machineryId, chartType, $chart);
        });
    }
    
    function loadChartData(machineryId, chartType, $container) {
        $.ajax({
            url: hmf_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'hmf_get_chart_data',
                nonce: hmf_ajax.nonce,
                machinery_id: machineryId,
                chart_type: chartType
            },
            success: function(response) {
                if (response.success) {
                    renderFrontendChart($container, chartType, response.data);
                }
            }
        });
    }
    
    function renderFrontendChart($container, type, data) {
        var ctx = $container.find('canvas')[0].getContext('2d');
        
        new Chart(ctx, {
            type: type,
            data: data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        rtl: true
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
    
    // بزرگنمایی تصاویر گالری
    function initImageZoom() {
        $('.hmf-gallery-image').on('click', function() {
            var $image = $(this);
            var src = $image.data('large') || $image.attr('src');
            
            // ایجاد مودال بزرگنمایی
            var $modal = $(
                '<div class="hmf-image-modal">' +
                '<div class="hmf-modal-content">' +
                '<span class="hmf-close-modal">&times;</span>' +
                '<img src="' + src + '" alt="' + $image.attr('alt') + '">' +
                '</div>' +
                '</div>'
            );
            
            $('body').append($modal);
            $modal.fadeIn();
            
            // بستن مودال
            $modal.on('click', function(e) {
                if (e.target === this || $(e.target).hasClass('hmf-close-modal')) {
                    $modal.fadeOut(function() {
                        $(this).remove();
                    });
                }
            });
        });
    }
    
    // محاسبه‌گر سرویس
    function initServiceCalculator() {
        $('.hmf-service-calculator').on('submit', function(e) {
            e.preventDefault();
            
            var $form = $(this);
            var formData = $form.serialize();
            
            $.ajax({
                url: hmf_ajax.ajax_url,
                type: 'POST',
                data: formData + '&action=hmf_calculate_service&nonce=' + hmf_ajax.nonce,
                success: function(response) {
                    if (response.success) {
                        $('.hmf-calculation-result').html(response.data);
                    }
                }
            });
        });
    }
    
    // اسکرول اسموت به بخش‌ها
    function initSmoothScroll() {
        $('a[href^="#"]').on('click', function(e) {
            e.preventDefault();
            
            var target = $(this.getAttribute('href'));
            if (target.length) {
                $('html, body').stop().animate({
                    scrollTop: target.offset().top - 100
                }, 1000);
            }
        });
    }
    
    // بارگذاری تنبل تصاویر
    function initLazyLoading() {
        if ('IntersectionObserver' in window) {
            var lazyImageObserver = new IntersectionObserver(function(entries, observer) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) {
                        var lazyImage = entry.target;
                        lazyImage.src = lazyImage.dataset.src;
                        lazyImage.classList.remove('lazy');
                        lazyImageObserver.unobserve(lazyImage);
                    }
                });
            });
            
            $('img.lazy').each(function() {
                lazyImageObserver.observe(this);
            });
        }
    }
    
    // مقداردهی اولیه
    initMachineryTabs();
    initDynamicCharts();
    initImageZoom();
    initServiceCalculator();
    initSmoothScroll();
    initLazyLoading();
    
    // استایل‌های داینامیک
    $('<style>').text(`
        .hmf-image-modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.9);
        }
        
        .hmf-modal-content {
            position: relative;
            margin: auto;
            padding: 20px;
            max-width: 90%;
            max-height: 90%;
            top: 50%;
            transform: translateY(-50%);
        }
        
        .hmf-modal-content img {
            width: 100%;
            height: auto;
            border-radius: 8px;
        }
        
        .hmf-close-modal {
            position: absolute;
            top: 10px;
            right: 25px;
            color: white;
            font-size: 35px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .hmf-close-modal:hover {
            color: #ccc;
        }
        
        .lazy {
            opacity: 0;
            transition: opacity 0.3s;
        }
        
        .lazy.loaded {
            opacity: 1;
        }
    `).appendTo('head');
});