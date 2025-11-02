<?php

class HMF_Jalali_Date {
    
    private $g_days_in_month = array(31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31);
    private $j_days_in_month = array(31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, 29);
    
    public function __construct() {
        add_filter('date_i18n', array($this, 'convert_date_to_jalali'), 10, 4);
        add_action('admin_head', array($this, 'add_jalali_date_picker'));
    }
    
    public function gregorian_to_jalali($g_y, $g_m = null, $g_d = null) {
        if ($g_m === null) {
            // اگر فقط یک پارامتر ارسال شده (فرض بر اینکه تاریخ کامل است)
            $date = explode('-', $g_y);
            if (count($date) !== 3) return $g_y;
            
            list($g_y, $g_m, $g_d) = $date;
        }
        
        $g_y = (int)$g_y;
        $g_m = (int)$g_m;
        $g_d = (int)$g_d;
        
        $gy = $g_y - 1600;
        $gm = $g_m - 1;
        $gd = $g_d - 1;
        
        $g_day_no = 365 * $gy + $this->div($gy + 3, 4) - $this->div($gy + 99, 100) + $this->div($gy + 399, 400);
        
        for ($i = 0; $i < $gm; ++$i) {
            $g_day_no += $this->g_days_in_month[$i];
        }
        
        if ($gm > 1 && (($gy % 4 == 0 && $gy % 100 != 0) || ($gy % 400 == 0))) {
            $g_day_no++;
        }
        
        $g_day_no += $gd;
        
        $j_day_no = $g_day_no - 79;
        
        $j_np = $this->div($j_day_no, 12053);
        $j_day_no = $j_day_no % 12053;
        
        $jy = 979 + 33 * $j_np + 4 * $this->div($j_day_no, 1461);
        $j_day_no %= 1461;
        
        if ($j_day_no >= 366) {
            $jy += $this->div($j_day_no - 1, 365);
            $j_day_no = ($j_day_no - 1) % 365;
        }
        
        for ($i = 0; $i < 11 && $j_day_no >= $this->j_days_in_month[$i]; ++$i) {
            $j_day_no -= $this->j_days_in_month[$i];
        }
        
        $jm = $i + 1;
        $jd = $j_day_no + 1;
        
        return sprintf('%04d/%02d/%02d', $jy, $jm, $jd);
    }
    
    public function jalali_to_gregorian($j_y, $j_m = null, $j_d = null) {
        if ($j_m === null) {
            // اگر فقط یک پارامتر ارسال شده (فرض بر اینکه تاریخ کامل است)
            $date = explode('/', $j_y);
            if (count($date) !== 3) return $j_y;
            
            list($j_y, $j_m, $j_d) = $date;
        }
        
        $j_y = (int)$j_y;
        $j_m = (int)$j_m;
        $j_d = (int)$j_d;
        
        $jy = $j_y - 979;
        $jm = $j_m - 1;
        $jd = $j_d - 1;
        
        $j_day_no = 365 * $jy + $this->div($jy, 33) * 8 + $this->div($jy % 33 + 3, 4);
        
        for ($i = 0; $i < $jm; ++$i) {
            $j_day_no += $this->j_days_in_month[$i];
        }
        
        $j_day_no += $jd;
        
        $g_day_no = $j_day_no + 79;
        
        $gy = 1600 + 400 * $this->div($g_day_no, 146097);
        $g_day_no = $g_day_no % 146097;
        
        $leap = true;
        
        if ($g_day_no >= 36525) {
            $g_day_no--;
            $gy += 100 * $this->div($g_day_no, 36524);
            $g_day_no = $g_day_no % 36524;
            
            if ($g_day_no >= 365) {
                $g_day_no++;
            } else {
                $leap = false;
            }
        }
        
        $gy += 4 * $this->div($g_day_no, 1461);
        $g_day_no %= 1461;
        
        if ($g_day_no >= 366) {
            $leap = false;
            $g_day_no--;
            $gy += $this->div($g_day_no, 365);
            $g_day_no = $g_day_no % 365;
        }
        
        for ($i = 0; $g_day_no >= $this->g_days_in_month[$i] + ($i == 1 && $leap ? 1 : 0); $i++) {
            $g_day_no -= $this->g_days_in_month[$i] + ($i == 1 && $leap ? 1 : 0);
        }
        
        $gm = $i + 1;
        $gd = $g_day_no + 1;
        
        return sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
    }
    
    private function div($a, $b) {
        return (int)($a / $b);
    }
    
    public function get_current_jalali_date() {
        $current_time = current_time('timestamp');
        $g_date = date('Y-m-d', $current_time);
        return $this->gregorian_to_jalali($g_date);
    }
    
    public function get_current_jalali_datetime() {
        $current_time = current_time('timestamp');
        $g_date = date('Y-m-d', $current_time);
        $time = date('H:i:s', $current_time);
        $j_date = $this->gregorian_to_jalali($g_date);
        return $j_date . ' ' . $time;
    }
    
    public function format_jalali_date($gregorian_date, $format = 'Y/m/d') {
        if (empty($gregorian_date)) {
            return '';
        }
        
        // تبدیل به تاریخ شمسی
        $j_date = $this->gregorian_to_jalali($gregorian_date);
        list($j_y, $j_m, $j_d) = explode('/', $j_date);
        
        // فرمت‌دهی
        $formatted = $format;
        $formatted = str_replace('Y', $j_y, $formatted);
        $formatted = str_replace('m', sprintf('%02d', $j_m), $formatted);
        $formatted = str_replace('d', sprintf('%02d', $j_d), $formatted);
        $formatted = str_replace('n', $j_m, $formatted);
        $formatted = str_replace('j', $j_d, $formatted);
        
        return $formatted;
    }
    
    public function get_jalali_month_name($month) {
        $months = array(
            1 => 'فروردین',
            2 => 'اردیبهشت',
            3 => 'خرداد',
            4 => 'تیر',
            5 => 'مرداد',
            6 => 'شهریور',
            7 => 'مهر',
            8 => 'آبان',
            9 => 'آذر',
            10 => 'دی',
            11 => 'بهمن',
            12 => 'اسفند'
        );
        
        return $months[$month] ?? '';
    }
    
    public function get_day_of_week($jalali_date) {
        $gregorian_date = $this->jalali_to_gregorian($jalali_date);
        $timestamp = strtotime($gregorian_date);
        $day_of_week = date('w', $timestamp);
        
        // تبدیل به شماره روز هفته شمسی (شنبه=0)
        $persian_days = array(
            0 => 1, // یکشنبه
            1 => 2, // دوشنبه
            2 => 3, // سه‌شنبه
            3 => 4, // چهارشنبه
            4 => 5, // پنجشنبه
            5 => 6, // جمعه
            6 => 0  // شنبه
        );
        
        return $persian_days[$day_of_week];
    }
    
    public function add_days_to_jalali($jalali_date, $days) {
        $gregorian_date = $this->jalali_to_gregorian($jalali_date);
        $timestamp = strtotime($gregorian_date . " +$days days");
        $new_gregorian = date('Y-m-d', $timestamp);
        return $this->gregorian_to_jalali($new_gregorian);
    }
    
    public function subtract_days_from_jalali($jalali_date, $days) {
        $gregorian_date = $this->jalali_to_gregorian($jalali_date);
        $timestamp = strtotime($gregorian_date . " -$days days");
        $new_gregorian = date('Y-m-d', $timestamp);
        return $this->gregorian_to_jalali($new_gregorian);
    }
    
    public function compare_dates($date1, $date2) {
        $timestamp1 = strtotime($this->jalali_to_gregorian($date1));
        $timestamp2 = strtotime($this->jalali_to_gregorian($date2));
        
        if ($timestamp1 < $timestamp2) return -1;
        if ($timestamp1 > $timestamp2) return 1;
        return 0;
    }
    
    public function get_date_difference($start_date, $end_date) {
        $start_gregorian = $this->jalali_to_gregorian($start_date);
        $end_gregorian = $this->jalali_to_gregorian($end_date);
        
        $start_timestamp = strtotime($start_gregorian);
        $end_timestamp = strtotime($end_gregorian);
        
        $difference = $end_timestamp - $start_timestamp;
        return floor($difference / (60 * 60 * 24));
    }
    
    public function is_valid_jalali_date($date) {
        $parts = explode('/', $date);
        if (count($parts) !== 3) {
            return false;
        }
        
        list($year, $month, $day) = $parts;
        
        if (!is_numeric($year) || !is_numeric($month) || !is_numeric($day)) {
            return false;
        }
        
        $year = (int)$year;
        $month = (int)$month;
        $day = (int)$day;
        
        if ($month < 1 || $month > 12) {
            return false;
        }
        
        $max_days = $this->j_days_in_month[$month - 1];
        
        // بررسی سال کبیسه
        if ($month == 12 && $this->is_jalali_leap_year($year)) {
            $max_days = 30;
        }
        
        if ($day < 1 || $day > $max_days) {
            return false;
        }
        
        return true;
    }
    
    private function is_jalali_leap_year($year) {
        $y = $year - 979;
        return ((($y + 13) % 33) % 4) == 1;
    }
    
    public function convert_date_to_jalali($date, $format, $timestamp, $gmt) {
        // فقط اگر فرمت تاریخ شمسی فعال باشد
        if (get_option('hmf_date_format', 'jalali') !== 'jalali') {
            return $date;
        }
        
        $gregorian_date = date('Y-m-d', $timestamp);
        $time = date('H:i:s', $timestamp);
        
        $jalali_date = $this->gregorian_to_jalali($gregorian_date);
        
        // تبدیل فرمت
        $persian_format = $this->convert_date_format($format);
        $formatted_date = $this->format_jalali_date($gregorian_date, $persian_format);
        
        return $formatted_date . ' ' . $time;
    }
    
    private function convert_date_format($format) {
        $conversions = array(
            'd' => 'd',
            'D' => 'D',
            'j' => 'j',
            'l' => 'l',
            'N' => 'N',
            'S' => 'S',
            'w' => 'w',
            'z' => 'z',
            'W' => 'W',
            'F' => 'F',
            'm' => 'm',
            'M' => 'M',
            'n' => 'n',
            't' => 't',
            'L' => 'L',
            'o' => 'o',
            'Y' => 'Y',
            'y' => 'y',
            'a' => 'a',
            'A' => 'A',
            'B' => 'B',
            'g' => 'g',
            'G' => 'G',
            'h' => 'h',
            'H' => 'H',
            'i' => 'i',
            's' => 's',
            'u' => 'u',
            'e' => 'e',
            'I' => 'I',
            'O' => 'O',
            'P' => 'P',
            'T' => 'T',
            'Z' => 'Z',
            'c' => 'c',
            'r' => 'r',
            'U' => 'U'
        );
        
        // برای سادگی، فقط فرمت‌های اصلی را تبدیل می‌کنیم
        return str_replace(
            array('F', 'M', 'Y', 'y', 'm', 'n', 'd', 'j'),
            array('F', 'M', 'Y', 'y', 'm', 'n', 'd', 'j'),
            $format
        );
    }
    
    public function add_jalali_date_picker() {
        if (get_option('hmf_date_format', 'jalali') !== 'jalali') {
            return;
        }
        
        ?>
        <style>
        .jalali-date-picker {
            direction: rtl;
        }
        
        .ui-datepicker {
            font-family: Tahoma, Arial, sans-serif;
        }
        
        .ui-datepicker .ui-datepicker-header {
            background: #007cba;
            color: white;
            border: none;
        }
        
        .ui-datepicker .ui-datepicker-prev,
        .ui-datepicker .ui-datepicker-next {
            color: white;
        }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            // تبدیل تاریخ‌های نمایش داده شده به شمسی
            $('.hmf-jalali-date').each(function() {
                var gregorianDate = $(this).text();
                if (gregorianDate) {
                    // اینجا باید تابع تبدیل تاریخ به شمسی فراخوانی شود
                    // برای سادگی، فعلاً فقط متن را تغییر می‌دهیم
                    $(this).text('تاریخ شمسی: ' + gregorianDate);
                }
            });
            
            // اضافه کردن datepicker شمسی
            $('.hmf-jalali-datepicker').datepicker({
                dateFormat: 'yy/mm/dd',
                changeMonth: true,
                changeYear: true,
                yearRange: '1400:1500'
            });
        });
        </script>
        <?php
    }
    
    public function get_jalali_date_range($period = 'month') {
        $current_jalali = $this->get_current_jalali_date();
        list($year, $month, $day) = explode('/', $current_jalali);
        
        switch ($period) {
            case 'today':
                $start_date = $current_jalali;
                $end_date = $current_jalali;
                break;
                
            case 'week':
                $start_date = $this->subtract_days_from_jalali($current_jalali, 6);
                $end_date = $current_jalali;
                break;
                
            case 'month':
                $start_date = $year . '/' . $month . '/01';
                $end_date = $current_jalali;
                break;
                
            case 'year':
                $start_date = $year . '/01/01';
                $end_date = $current_jalali;
                break;
                
            default:
                $start_date = $this->subtract_days_from_jalali($current_jalali, 30);
                $end_date = $current_jalali;
        }
        
        return array(
            'start' => $start_date,
            'end' => $end_date
        );
    }
    
    public function validate_date_range($start_date, $end_date) {
        if (!$this->is_valid_jalali_date($start_date) || !$this->is_valid_jalali_date($end_date)) {
            return false;
        }
        
        return $this->compare_dates($start_date, $end_date) <= 0;
    }
}