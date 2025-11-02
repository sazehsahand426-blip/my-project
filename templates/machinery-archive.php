<?php
/**
 * Template Name: آرشیو دستگاه‌ها
 */

get_header(); ?>

<div class="hmf-machinery-archive">
    <div class="hmf-archive-header">
        <h1 class="hmf-archive-title">مدیریت ناوگان ماشین آلات</h1>
        <p class="hmf-archive-description">مدیریت جامع و هوشمند تمام دستگاه‌های سنگین پروژه</p>
    </div>
    
    <div class="hmf-archive-filters">
        <div class="hmf-filter-section">
            <h3>فیلترهای جستجو</h3>
            <div class="hmf-filter-grid">
                <div class="hmf-filter-group">
                    <label for="hmf-status-filter">وضعیت دستگاه:</label>
                    <select id="hmf-status-filter" class="hmf-filter-select">
                        <option value="">همه وضعیت‌ها</option>
                        <option value="active">فعال</option>
                        <option value="inactive">غیرفعال</option>
                        <option value="maintenance">در حال تعمیر</option>
                        <option value="reserved">رزرو شده</option>
                    </select>
                </div>
                
                <div class="hmf-filter-group">
                    <label for="hmf-project-filter">پروژه:</label>
                    <select id="hmf-project-filter" class="hmf-filter-select">
                        <option value="">همه پروژه‌ها</option>
                        <?php
                        $projects = get_terms([
                            'taxonomy' => 'machinery_project',
                            'hide_empty' => true
                        ]);
                        
                        foreach ($projects as $project) {
                            echo '<option value="' . esc_attr($project->slug) . '">' . esc_html($project->name) . '</option>';
                        }
                        ?>
                    </select>
                </div>
                
                <div class="hmf-filter-group">
                    <label for="hmf-type-filter">نوع دستگاه:</label>
                    <select id="hmf-type-filter" class="hmf-filter-select">
                        <option value="">همه انواع</option>
                        <?php
                        $types = get_terms([
                            'taxonomy' => 'machinery_type',
                            'hide_empty' => true
                        ]);
                        
                        foreach ($types as $type) {
                            echo '<option value="' . esc_attr($type->slug) . '">' . esc_html($type->name) . '</option>';
                        }
                        ?>
                    </select>
                </div>
                
                <div class="hmf-filter-group">
                    <label for="hmf-health-filter">سلامت دستگاه:</label>
                    <select id="hmf-health-filter" class="hmf-filter-select">
                        <option value="">همه سطوح</option>
                        <option value="excellent">عالی (80-100%)</option>
                        <option value="good">خوب (60-79%)</option>
                        <option value="average">متوسط (40-59%)</option>
                        <option value="poor">ضعیف (0-39%)</option>
                    </select>
                </div>
            </div>
            
            <div class="hmf-filter-actions">
                <button id="hmf-apply-filters" class="hmf-filter-btn hmf-btn-primary">اعمال فیلترها</button>
                <button id="hmf-reset-filters" class="hmf-filter-btn hmf-btn-secondary">بازنشانی فیلترها</button>
            </div>
        </div>
    </div>
    
    <div class="hmf-archive-stats">
        <div class="hmf-stats-grid">
            <div class="hmf-stat-card">
                <div class="hmf-stat-icon">🚜</div>
                <div class="hmf-stat-content">
                    <div class="hmf-stat-value" id="hmf-total-machineries">0</div>
                    <div class="hmf-stat-label">کل دستگاه‌ها</div>
                </div>
            </div>
            
            <div class="hmf-stat-card">
                <div class="hmf-stat-icon">✅</div>
                <div class="hmf-stat-content">
                    <div class="hmf-stat-value" id="hmf-active-machineries">0</div>
                    <div class="hmf-stat-label">دستگاه‌های فعال</div>
                </div>
            </div>
            
            <div class="hmf-stat-card">
                <div class="hmf-stat-icon">🔧</div>
                <div class="hmf-stat-content">
                    <div class="hmf-stat-value" id="hmf-maintenance-machineries">0</div>
                    <div class="hmf-stat-label">در حال تعمیر</div>
                </div>
            </div>
            
            <div class="hmf-stat-card">
                <div class="hmf-stat-icon">📊</div>
                <div class="hmf-stat-content">
                    <div class="hmf-stat-value" id="hmf-avg-health">0%</div>
                    <div class="hmf-stat-label">میانگین سلامت</div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="hmf-archive-content">
        <div class="hmf-content-header">
            <h2 class="hmf-content-title">لیست دستگاه‌ها</h2>
            <div class="hmf-content-actions">
                <button id="hmf-toggle-view" class="hmf-view-toggle" data-view="grid">
                    <span class="hmf-view-icon grid-view">◼️</span>
                    <span class="hmf-view-icon list-view">📋</span>
                </button>
                <button id="hmf-export-data" class="hmf-export-btn">📥 خروجی Excel</button>
            </div>
        </div>
        
        <div id="hmf-machinery-grid" class="hmf-machinery-grid view-active">
            <!-- محتوای دستگاه‌ها اینجا بارگذاری می‌شود -->
            <div class="hmf-loading-state">
                <div class="hmf-loading-spinner"></div>
                <p>در حال بارگذاری دستگاه‌ها...</p>
            </div>
        </div>
        
        <div id="hmf-machinery-list" class="hmf-machinery-list">
            <!-- نمای لیست -->
        </div>
        
        <div class="hmf-pagination" id="hmf-pagination">
            <!-- pagination here -->
        </div>
    </div>
</div>

<style>
/* استایل‌های آرشیو */
.hmf-machinery-archive {
    max-width: 1400px;
    margin: 0 auto;
    padding: 20px;
    direction: rtl;
    font-family: Tahoma, Arial, sans-serif;
}

.hmf-archive-header {
    text-align: center;
    margin-bottom: 40px;
    padding: 40px 20px;
    background: linear-gradient(135deg, #2c5aa0 0%, #1e3d6f 100%);
    color: white;
    border-radius: 12px;
}

.hmf-archive-title {
    margin: 0 0 15px 0;
    font-size: 2.5em;
    font-weight: bold;
}

.hmf-archive-description {
    margin: 0;
    font-size: 1.2em;
    opacity: 0.9;
}

.hmf-archive-filters {
    background: white;
    padding: 25px;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin-bottom: 30px;
}

.hmf-filter-section h3 {
    margin: 0 0 20px 0;
    color: #333;
    font-size: 1.3em;
    border-bottom: 2px solid #2c5aa0;
    padding-bottom: 10px;
}

.hmf-filter-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.hmf-filter-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.hmf-filter-group label {
    font-weight: bold;
    color: #333;
    font-size: 14px;
}

.hmf-filter-select {
    padding: 10px 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    background: white;
    font-size: 14px;
    transition: border-color 0.3s ease;
}

.hmf-filter-select:focus {
    outline: none;
    border-color: #2c5aa0;
    box-shadow: 0 0 0 2px rgba(44, 90, 160, 0.1);
}

.hmf-filter-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
}

.hmf-filter-btn {
    padding: 10px 20px;
    border: none;
    border-radius: 6px;
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
    transition: all 0.3s ease;
}

.hmf-btn-primary {
    background: #2c5aa0;
    color: white;
}

.hmf-btn-primary:hover {
    background: #1e3d6f;
    transform: translateY(-1px);
}

.hmf-btn-secondary {
    background: #f8f9fa;
    color: #333;
    border: 1px solid #ddd;
}

.hmf-btn-secondary:hover {
    background: #e9ecef;
}

.hmf-archive-stats {
    margin-bottom: 30px;
}

.hmf-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
}

.hmf-stat-card {
    background: white;
    padding: 25px;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    gap: 15px;
    transition: transform 0.3s ease;
}

.hmf-stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
}

.hmf-stat-icon {
    font-size: 2.5em;
    opacity: 0.8;
}

.hmf-stat-content {
    flex: 1;
}

.hmf-stat-value {
    font-size: 2em;
    font-weight: bold;
    color: #2c5aa0;
    margin-bottom: 5px;
}

.hmf-stat-label {
    color: #666;
    font-size: 14px;
}

.hmf-archive-content {
    background: white;
    padding: 25px;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.hmf-content-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
}

.hmf-content-title {
    margin: 0;
    color: #333;
    font-size: 1.5em;
}

.hmf-content-actions {
    display: flex;
    gap: 10px;
    align-items: center;
}

.hmf-view-toggle {
    background: #f8f9fa;
    border: 1px solid #ddd;
    padding: 8px 12px;
    border-radius: 6px;
    cursor: pointer;
    display: flex;
    gap: 5px;
    transition: all 0.3s ease;
}

.hmf-view-toggle:hover {
    background: #e9ecef;
}

.hmf-view-icon {
    opacity: 0.5;
    transition: opacity 0.3s ease;
}

.hmf-view-toggle[data-view="grid"] .grid-view,
.hmf-view-toggle[data-view="list"] .list-view {
    opacity: 1;
}

.hmf-export-btn {
    background: #4caf50;
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
    transition: all 0.3s ease;
}

.hmf-export-btn:hover {
    background: #45a049;
    transform: translateY(-1px);
}

.hmf-machinery-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 25px;
}

.hmf-machinery-list {
    display: none;
}

.view-active {
    display: block;
}

.hmf-loading-state {
    grid-column: 1 / -1;
    text-align: center;
    padding: 60px 20px;
    color: #666;
}

.hmf-loading-spinner {
    width: 40px;
    height: 40px;
    border: 4px solid #f3f3f3;
    border-top: 4px solid #2c5aa0;
    border-radius: 50%;
    animation: hmf-spin 1s linear infinite;
    margin: 0 auto 20px;
}

@keyframes hmf-spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.hmf-pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 10px;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #f0f0f0;
}

.hmf-pagination button {
    padding: 8px 12px;
    border: 1px solid #ddd;
    background: white;
    border-radius: 4px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.hmf-pagination button:hover {
    background: #f8f9fa;
}

.hmf-pagination button.active {
    background: #2c5aa0;
    color: white;
    border-color: #2c5aa0;
}

/* واکنش‌گرایی */
@media (max-width: 768px) {
    .hmf-machinery-archive {
        padding: 10px;
    }
    
    .hmf-archive-title {
        font-size: 2em;
    }
    
    .hmf-filter-grid {
        grid-template-columns: 1fr;
    }
    
    .hmf-stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .hmf-machinery-grid {
        grid-template-columns: 1fr;
    }
    
    .hmf-content-header {
        flex-direction: column;
        gap: 15px;
        align-items: flex-start;
    }
    
    .hmf-filter-actions {
        justify-content: stretch;
    }
    
    .hmf-filter-btn {
        flex: 1;
    }
}

@media (max-width: 480px) {
    .hmf-stats-grid {
        grid-template-columns: 1fr;
    }
    
    .hmf-stat-card {
        padding: 20px;
    }
    
    .hmf-stat-icon {
        font-size: 2em;
    }
    
    .hmf-stat-value {
        font-size: 1.5em;
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    'use strict';
    
    let currentPage = 1;
    let currentFilters = {};
    let currentView = 'grid';
    
    // بارگذاری اولیه
    loadMachineries();
    loadArchiveStats();
    
    // رویدادهای فیلترها
    $('#hmf-apply-filters').on('click', function() {
        currentFilters = {
            status: $('#hmf-status-filter').val(),
            project: $('#hmf-project-filter').val(),
            type: $('#hmf-type-filter').val(),
            health: $('#hmf-health-filter').val()
        };
        currentPage = 1;
        loadMachineries();
    });
    
    $('#hmf-reset-filters').on('click', function() {
        $('.hmf-filter-select').val('');
        currentFilters = {};
        currentPage = 1;
        loadMachineries();
    });
    
    // تغییر نمای
    $('#hmf-toggle-view').on('click', function() {
        currentView = currentView === 'grid' ? 'list' : 'grid';
        $(this).attr('data-view', currentView);
        toggleView();
    });
    
    // خروجی اکسل
    $('#hmf-export-data').on('click', function() {
        exportToExcel();
    });
    
    // بارگذاری دستگاه‌ها
    function loadMachineries() {
        showLoading();
        
        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            data: {
                action: 'hmf_get_machineries_archive',
                nonce: '<?php echo wp_create_nonce('hmf_ajax_nonce'); ?>',
                filters: currentFilters,
                page: currentPage,
                view: currentView
            },
            success: function(response) {
                if (response.success) {
                    updateMachineriesView(response.data);
                    updatePagination(response.data.pagination);
                } else {
                    showError('خطا در بارگذاری دستگاه‌ها');
                }
            },
            error: function() {
                showError('خطا در ارتباط با سرور');
            },
            complete: function() {
                hideLoading();
            }
        });
    }
    
    // بارگذاری آمار
    function loadArchiveStats() {
        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            data: {
                action: 'hmf_get_archive_stats',
                nonce: '<?php echo wp_create_nonce('hmf_ajax_nonce'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    updateStats(response.data);
                }
            }
        });
    }
    
    // به‌روزرسانی نمای دستگاه‌ها
    function updateMachineriesView(data) {
        const container = currentView === 'grid' ? '#hmf-machinery-grid' : '#hmf-machinery-list';
        
        if (data.machineries.length === 0) {
            $(container).html(`
                <div class="hmf-no-results">
                    <div class="hmf-no-results-icon">🔍</div>
                    <h3>دستگاهی یافت نشد</h3>
                    <p>هیچ دستگاهی با فیلترهای انتخاب شده مطابقت ندارد.</p>
                    <button onclick="resetFilters()" class="hmf-btn-primary">نمایش همه دستگاه‌ها</button>
                </div>
            `);
            return;
        }
        
        let html = '';
        
        if (currentView === 'grid') {
            data.machineries.forEach(machinery => {
                html += `
                    <div class="hmf-machinery-card-archive">
                        <div class="hmf-card-header">
                            ${machinery.image ? `<div class="hmf-card-image"><img src="${machinery.image}" alt="${machinery.title}"></div>` : ''}
                            <div class="hmf-card-status ${machinery.status}">
                                <span class="hmf-status-dot"></span>
                                ${machinery.status_label}
                            </div>
                        </div>
                        <div class="hmf-card-body">
                            <h3 class="hmf-card-title">${machinery.title}</h3>
                            <p class="hmf-card-model">${machinery.model}</p>
                            <div class="hmf-card-meta">
                                <span class="hmf-meta-item">📊 ${machinery.health}% سلامت</span>
                                <span class="hmf-meta-item">⏱️ ${machinery.working_hours} ساعت</span>
                            </div>
                            <div class="hmf-card-progress">
                                <div class="hmf-progress-label">
                                    <span>تعویض روغن</span>
                                    <span>${machinery.oil_remaining} ساعت</span>
                                </div>
                                <div class="hmf-progress-bar">
                                    <div class="hmf-progress-fill" style="width: ${machinery.oil_percentage}%"></div>
                                </div>
                            </div>
                        </div>
                        <div class="hmf-card-footer">
                            <a href="${machinery.link}" class="hmf-view-btn">مشاهده جزئیات</a>
                            <button class="hmf-quick-actions-btn" data-id="${machinery.id}">⚡</button>
                        </div>
                    </div>
                `;
            });
        } else {
            // نمای لیست
            html = `
                <table class="hmf-machinery-table">
                    <thead>
                        <tr>
                            <th>دستگاه</th>
                            <th>وضعیت</th>
                            <th>سلامت</th>
                            <th>ساعت کارکرد</th>
                            <th>تعویض روغن</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
            `;
            
            data.machineries.forEach(machinery => {
                html += `
                    <tr>
                        <td>
                            <div class="hmf-table-machine">
                                ${machinery.image ? `<img src="${machinery.image}" alt="${machinery.title}">` : ''}
                                <div>
                                    <strong>${machinery.title}</strong>
                                    <span>${machinery.model}</span>
                                </div>
                            </div>
                        </td>
                        <td><span class="hmf-status-badge ${machinery.status}">${machinery.status_label}</span></td>
                        <td>
                            <div class="hmf-health-display">
                                <div class="hmf-health-bar">
                                    <div class="hmf-health-fill" style="width: ${machinery.health}%"></div>
                                </div>
                                <span>${machinery.health}%</span>
                            </div>
                        </td>
                        <td>${machinery.working_hours} ساعت</td>
                        <td>
                            <div class="hmf-oil-display">
                                <div class="hmf-oil-progress">
                                    <div class="hmf-oil-fill" style="width: ${machinery.oil_percentage}%"></div>
                                </div>
                                <span>${machinery.oil_remaining} ساعت</span>
                            </div>
                        </td>
                        <td>
                            <div class="hmf-table-actions">
                                <a href="${machinery.link}" class="hmf-action-btn">👁️</a>
                                <button class="hmf-action-btn" onclick="showQuickActions(${machinery.id})">⚡</button>
                            </div>
                        </td>
                    </tr>
                `;
            });
            
            html += '</tbody></table>';
        }
        
        $(container).html(html);
    }
    
    // تغییر نمای
    function toggleView() {
        $('#hmf-machinery-grid, #hmf-machinery-list').removeClass('view-active');
        $(`#hmf-machinery-${currentView}`).addClass('view-active');
        loadMachineries();
    }
    
    // به‌روزرسانی آمار
    function updateStats(stats) {
        $('#hmf-total-machineries').text(stats.total);
        $('#hmf-active-machineries').text(stats.active);
        $('#hmf-maintenance-machineries').text(stats.maintenance);
        $('#hmf-avg-health').text(stats.avg_health + '%');
    }
    
    // توابع utility
    function showLoading() {
        $('.hmf-machinery-grid, .hmf-machinery-list').html(`
            <div class="hmf-loading-state">
                <div class="hmf-loading-spinner"></div>
                <p>در حال بارگذاری دستگاه‌ها...</p>
            </div>
        `);
    }
    
    function hideLoading() {
        // در loadMachineries مدیریت می‌شود
    }
    
    function showError(message) {
        $('.hmf-machinery-grid, .hmf-machinery-list').html(`
            <div class="hmf-error-state">
                <div class="hmf-error-icon">❌</div>
                <h3>خطا در بارگذاری</h3>
                <p>${message}</p>
                <button onclick="loadMachineries()" class="hmf-btn-primary">تلاش مجدد</button>
            </div>
        `);
    }
    
    function resetFilters() {
        $('.hmf-filter-select').val('');
        currentFilters = {};
        currentPage = 1;
        loadMachineries();
    }
    
    function exportToExcel() {
        // پیاده‌سازی خروجی اکسل
        alert('قابلیت خروجی اکسل به زودی اضافه خواهد شد');
    }
    
    // توابع عمومی برای استفاده در HTML
    window.showQuickActions = function(machineryId) {
        // نمایش منوی عملیات سریع
        alert(`عملیات سریع برای دستگاه ${machineryId}`);
    };
    
    window.resetFilters = resetFilters;
});
</script>

<?php get_footer(); ?>