<?php

use Illuminate\Support\Facades\Auth;

if (!function_exists('format_price')) {
    function format_price($value)
    {
        return number_format($value, 0, ',', '.') . ' đ';
    }
}

if (!function_exists('is_enrolled')) {
    function is_enrolled($courseId)
    {
        if (!Auth::check()) {
            return false;
        }
        
        return \App\Models\CourseEnrollment::where('user_id', Auth::id())
            ->where('course_id', $courseId)
            ->exists();
    }
}

if (!function_exists('is_paid_order')) {
    function is_paid_order($status)
    {
        return in_array($status, ['paid', 'completed']);
    }
}

if (!function_exists('generate_order_code')) {
    function generate_order_code()
    {
        return intval(substr(strval(microtime(true) * 10000), -6));
    }
}
