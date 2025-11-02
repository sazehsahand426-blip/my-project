<?php

class HMF_Cache_Manager {
    
    private $cache_group = 'hmf_cache';
    private $default_expiration = 3600; // 1 ساعت
    private $enabled = true;
    
    public function __construct() {
        $this->enabled = get_option('hmf_enable_caching', true);
        
        add_action('hmf_clear_cache', array($this, 'clear_all_cache'));
        add_action('save_post', array($this, 'clear_machinery_cache_on_save'), 10, 2);
        add_action('wp_ajax_hmf_clear_cache', array($this, 'ajax_clear_cache'));
    }
    
    public function get($key, $group = 'default') {
        if (!$this->enabled) {
            return false;
        }
        
        $full_key = $this->get_full_key($key, $group);
        $cached_data = wp_cache_get($full_key, $this->cache_group);
        
        if ($cached_data === false) {
            $this->log_cache_miss($key, $group);
            return false;
        }
        
        // بررسی انقضا
        if (isset($cached_data['expires']) && $cached_data['expires'] < time()) {
            $this->delete($key, $group);
            $this->log_cache_expiry($key, $group);
            return false;
        }
        
        $this->log_cache_hit($key, $group);
        return $cached_data['data'];
    }
    
    public function set($key, $data, $group = 'default', $expiration = null) {
        if (!$this->enabled) {
            return false;
        }
        
        if ($expiration === null) {
            $expiration = $this->default_expiration;
        }
        
        $cache_data = array(
            'data' => $data,
            'expires' => time() + $expiration,
            'created' => time(),
            'group' => $group,
            'key' => $key
        );
        
        $full_key = $this->get_full_key($key, $group);
        $result = wp_cache_set($full_key, $cache_data, $this->cache_group, $expiration);
        
        if ($result) {
            $this->log_cache_set($key, $group);
            $this->update_cache_index($key, $group);
        }
        
        return $result;
    }
    
    public function delete($key, $group = 'default') {
        $full_key = $this->get_full_key($key, $group);
        $result = wp_cache_delete($full_key, $this->cache_group);
        
        if ($result) {
            $this->log_cache_delete($key, $group);
            $this->remove_from_cache_index($key, $group);
        }
        
        return $result;
    }
    
    public function clear_group($group) {
        $index = $this->get_cache_index($group);
        
        foreach ($index as $key) {
            $this->delete($key, $group);
        }
        
        $this->clear_cache_index($group);
        $this->log_cache_clear_group($group);
        
        return true;
    }
    
    public function clear_all_cache() {
        $groups = $this->get_all_groups();
        
        foreach ($groups as $group) {
            $this->clear_group($group);
        }
        
        wp_cache_flush();
        $this->log_cache_clear_all();
        
        return true;
    }
    
    public function get_machinery_data($machinery_id) {
        $cache_key = "machinery_data_{$machinery_id}";
        $cached_data = $this->get($cache_key, 'machinery');
        
        if ($cached_data !== false) {
            return $cached_data;
        }
        
        // دریافت داده از دیتابیس
        $data = HMF_Database::get_machinery_data($machinery_id);
        
        if ($data) {
            $this->set($cache_key, $data, 'machinery', 1800); // 30 دقیقه
        }
        
        return $data;
    }
    
    public function get_machinery_list($filters = array()) {
        $cache_key = 'machinery_list_' . md5(serialize($filters));
        $cached_data = $this->get($cache_key, 'machinery_list');
        
        if ($cached_data !== false) {
            return $cached_data;
        }
        
        // دریافت لیست از دیتابیس
        global $wpdb;
        $table_name = $wpdb->prefix . 'hmf_machinery_data';
        
        $query = "SELECT m.*, p.post_title as name 
                 FROM $table_name m 
                 LEFT JOIN {$wpdb->posts} p ON m.machinery_id = p.ID 
                 WHERE p.post_status = 'publish'";
        
        $params = array();
        
        if (!empty($filters['status'])) {
            $query .= " AND m.status = %s";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['project'])) {
            $query .= " AND m.current_project = %s";
            $params[] = $filters['project'];
        }
        
        if (!empty($filters['type'])) {
            $query .= " AND p.ID IN (
                SELECT object_id FROM {$wpdb->term_relationships} 
                WHERE term_taxonomy_id IN (
                    SELECT term_id FROM {$wpdb->terms} 
                    WHERE slug = %s
                )
            )";
            $params[] = $filters['type'];
        }
        
        $query .= " ORDER BY p.post_title ASC";
        
        if (!empty($params)) {
            $query = $wpdb->prepare($query, $params);
        }
        
        $results = $wpdb->get_results($query, ARRAY_A);
        
        if ($results) {
            $this->set($cache_key, $results, 'machinery_list', 900); // 15 دقیقه
        }
        
        return $results;
    }
    
    public function get_maintenance_stats($machinery_id = null, $period = 'month') {
        $cache_key = 'maintenance_stats_' . ($machinery_id ?: 'all') . '_' . $period;
        $cached_data = $this->get($cache_key, 'statistics');
        
        if ($cached_data !== false) {
            return $cached_data;
        }
        
        // محاسبه آمار از دیتابیس
        $stats = $this->calculate_maintenance_stats($machinery_id, $period);
        
        $this->set($cache_key, $stats, 'statistics', 1800); // 30 دقیقه
        
        return $stats;
    }
    
    public function get_hse_stats($machinery_id = null, $period = 'month') {
        $cache_key = 'hse_stats_' . ($machinery_id ?: 'all') . '_' . $period;
        $cached_data = $this->get($cache_key, 'statistics');
        
        if ($cached_data !== false) {
            return $cached_data;
        }
        
        // محاسبه آمار HSE از دیتابیس
        $stats = $this->calculate_hse_stats($machinery_id, $period);
        
        $this->set($cache_key, $stats, 'statistics', 1800); // 30 دقیقه
        
        return $stats;
    }
    
    public function clear_machinery_cache($machinery_id) {
        $this->delete("machinery_data_{$machinery_id}", 'machinery');
        $this->clear_group('machinery_list');
        $this->clear_group('statistics');
        
        $this->log_cache_clear_machinery($machinery_id);
    }
    
    public function clear_machinery_cache_on_save($post_id, $post) {
        if ($post->post_type === 'machinery') {
            $this->clear_machinery_cache($post_id);
        }
    }
    
    private function get_full_key($key, $group) {
        return $group . '_' . $key;
    }
    
    private function get_cache_index($group) {
        $index_key = "index_{$group}";
        $index = wp_cache_get($index_key, $this->cache_group);
        
        return $index ?: array();
    }
    
    private function update_cache_index($key, $group) {
        $index = $this->get_cache_index($group);
        
        if (!in_array($key, $index)) {
            $index[] = $key;
            wp_cache_set("index_{$group}", $index, $this->cache_group, 0);
        }
    }
    
    private function remove_from_cache_index($key, $group) {
        $index = $this->get_cache_index($group);
        $new_index = array_diff($index, array($key));
        
        wp_cache_set("index_{$group}", $new_index, $this->cache_group, 0);
    }
    
    private function clear_cache_index($group) {
        wp_cache_delete("index_{$group}", $this->cache_group);
    }
    
    private function get_all_groups() {
        $groups = array(
            'machinery',
            'machinery_list',
            'statistics',
            'reports',
            'telegram',
            'hse'
        );
        
        return apply_filters('hmf_cache_groups', $groups);
    }
    
    private function calculate_maintenance_stats($machinery_id, $period) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_maintenance_logs';
        $date_condition = $this->get_date_condition($period);
        
        $query = "SELECT 
                    COUNT(*) as total_maintenance,
                    SUM(cost) as total_cost,
                    AVG(cost) as avg_cost,
                    maintenance_type,
                    COUNT(*) as count_by_type
                 FROM $table_name 
                 WHERE 1=1";
        
        $params = array();
        
        if ($machinery_id) {
            $query .= " AND machinery_id = %d";
            $params[] = $machinery_id;
        }
        
        if ($date_condition) {
            $query .= " AND performed_date >= %s";
            $params[] = $date_condition;
        }
        
        $query .= " GROUP BY maintenance_type";
        
        if (!empty($params)) {
            $query = $wpdb->prepare($query, $params);
        }
        
        $results = $wpdb->get_results($query, ARRAY_A);
        
        return array(
            'total_maintenance' => array_sum(array_column($results, 'count_by_type')),
            'total_cost' => array_sum(array_column($results, 'total_cost')),
            'average_cost' => array_sum(array_column($results, 'total_cost')) / max(1, array_sum(array_column($results, 'count_by_type'))),
            'by_type' => $results
        );
    }
    
    private function calculate_hse_stats($machinery_id, $period) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'hmf_hse_checklists';
        $date_condition = $this->get_date_condition($period);
        
        $query = "SELECT 
                    COUNT(*) as total_inspections,
                    AVG(overall_score) as avg_score,
                    SUM(JSON_LENGTH(JSON_EXTRACT(checklist_data, '$[*]?(@.status == \"critical\")'))) as critical_findings,
                    SUM(JSON_LENGTH(JSON_EXTRACT(checklist_data, '$[*]?(@.status == \"needs_attention\")'))) as attention_findings
                 FROM $table_name 
                 WHERE 1=1";
        
        $params = array();
        
        if ($machinery_id) {
            $query .= " AND machinery_id = %d";
            $params[] = $machinery_id;
        }
        
        if ($date_condition) {
            $query .= " AND checklist_date >= %s";
            $params[] = $date_condition;
        }
        
        if (!empty($params)) {
            $query = $wpdb->prepare($query, $params);
        }
        
        $result = $wpdb->get_row($query, ARRAY_A);
        
        return array(
            'total_inspections' => $result['total_inspections'] ?? 0,
            'average_score' => round($result['avg_score'] ?? 0, 1),
            'critical_findings' => $result['critical_findings'] ?? 0,
            'attention_findings' => $result['attention_findings'] ?? 0
        );
    }
    
    private function get_date_condition($period) {
        $today = date('Y-m-d');
        
        switch ($period) {
            case 'week':
                return date('Y-m-d', strtotime('-7 days'));
            case 'month':
                return date('Y-m-d', strtotime('-30 days'));
            case 'year':
                return date('Y-m-d', strtotime('-365 days'));
            default:
                return date('Y-m-d', strtotime('-30 days'));
        }
    }
    
    public function get_cache_stats() {
        $stats = array(
            'enabled' => $this->enabled,
            'hits' => $this->get_cache_hits(),
            'misses' => $this->get_cache_misses(),
            'size' => $this->estimate_cache_size(),
            'groups' => array()
        );
        
        foreach ($this->get_all_groups() as $group) {
            $index = $this->get_cache_index($group);
            $stats['groups'][$group] = count($index);
        }
        
        return $stats;
    }
    
    private function get_cache_hits() {
        return (int) get_option('hmf_cache_hits', 0);
    }
    
    private function get_cache_misses() {
        return (int) get_option('hmf_cache_misses', 0);
    }
    
    private function estimate_cache_size() {
        // این یک تخمین ساده است
        $total_size = 0;
        
        foreach ($this->get_all_groups() as $group) {
            $index = $this->get_cache_index($group);
            $total_size += count($index) * 1024; // فرض 1KB برای هر آیتم
        }
        
        return $total_size;
    }
    
    private function log_cache_hit($key, $group) {
        $hits = $this->get_cache_hits();
        update_option('hmf_cache_hits', $hits + 1);
    }
    
    private function log_cache_miss($key, $group) {
        $misses = $this->get_cache_misses();
        update_option('hmf_cache_misses', $misses + 1);
    }
    
    private function log_cache_set($key, $group) {
        // لاگ برای دیباگ
        if (WP_DEBUG) {
            error_log("HMF Cache SET: {$group}/{$key}");
        }
    }
    
    private function log_cache_delete($key, $group) {
        // لاگ برای دیباگ
        if (WP_DEBUG) {
            error_log("HMF Cache DELETE: {$group}/{$key}");
        }
    }
    
    private function log_cache_expiry($key, $group) {
        // لاگ برای دیباگ
        if (WP_DEBUG) {
            error_log("HMF Cache EXPIRY: {$group}/{$key}");
        }
    }
    
    private function log_cache_clear_group($group) {
        // لاگ برای دیباگ
        if (WP_DEBUG) {
            error_log("HMF Cache CLEAR GROUP: {$group}");
        }
    }
    
    private function log_cache_clear_all() {
        // لاگ برای دیباگ
        if (WP_DEBUG) {
            error_log("HMF Cache CLEAR ALL");
        }
    }
    
    private function log_cache_clear_machinery($machinery_id) {
        // لاگ برای دیباگ
        if (WP_DEBUG) {
            error_log("HMF Cache CLEAR MACHINERY: {$machinery_id}");
        }
    }
    
    public function ajax_clear_cache() {
        if (!wp_verify_nonce($_POST['nonce'], 'hmf_ajax_nonce') || !current_user_can('manage_options')) {
            wp_send_json_error('دسترسی غیرمجاز');
        }
        
        $result = $this->clear_all_cache();
        
        if ($result) {
            wp_send_json_success('کش با موفقیت پاکسازی شد');
        } else {
            wp_send_json_error('خطا در پاکسازی کش');
        }
    }
    
    public function enable_caching() {
        $this->enabled = true;
        update_option('hmf_enable_caching', true);
    }
    
    public function disable_caching() {
        $this->enabled = false;
        update_option('hmf_enable_caching', false);
        $this->clear_all_cache();
    }
    
    public function is_enabled() {
        return $this->enabled;
    }
}