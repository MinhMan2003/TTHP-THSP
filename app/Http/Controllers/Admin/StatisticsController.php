<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class StatisticsController extends Controller
{
    public function index(Request $request)
    {
        $period = $request->get('period', 'month'); // week, month, quarter
        
        // Get enrollment statistics
        $enrollmentStats = $this->getEnrollmentStats($period);
        
        // Get revenue statistics
        $revenueStats = $this->getRevenueStats($period);
        
        // Get top courses
        $topCourses = $this->getTopCourses();
        
        // Get recent enrollments trend
        $enrollmentTrend = $this->getEnrollmentTrend($period);
        
        // Get course completion statistics
        $completionStats = $this->getCourseCompletionStats();
        
        // Get user growth
        $userGrowth = $this->getUserGrowth($period);
        
        // Format data for charts
        $enrollmentChartData = $this->formatChartData($enrollmentStats, $period);
        $revenueChartData = $this->formatRevenueChartData($revenueStats, $period);
        $userGrowthChartData = $this->formatChartData($userGrowth, $period);
        
        return view('admin.statistics.index', compact(
            'enrollmentStats',
            'revenueStats', 
            'topCourses',
            'enrollmentTrend',
            'completionStats',
            'userGrowth',
            'period',
            'enrollmentChartData',
            'revenueChartData', 
            'userGrowthChartData'
        ));
    }
    
    private function formatChartData($data, $period)
    {
        $labels = [];
        $values = [];
        
        foreach ($data as $item) {
            switch ($period) {
                case 'week':
                    $labels[] = "Tuần {$item->period}/{$item->year}";
                    break;
                case 'quarter':
                    $labels[] = "Q{$item->period}/{$item->year}";
                    break;
                default: // month
                    $labels[] = "T{$item->period}/{$item->year}";
                    break;
            }
            
            // Handle different data types
            if (isset($item->count)) {
                $values[] = $item->count;
            } elseif (isset($item->revenue)) {
                $values[] = $item->revenue;
            } else {
                $values[] = 0;
            }
        }
        
        return [
            'labels' => $labels,
            'values' => $values
        ];
    }
    
    private function formatRevenueChartData($data, $period)
    {
        $labels = [];
        $values = [];
        
        foreach ($data as $item) {
            switch ($period) {
                case 'week':
                    $labels[] = "Tuần {$item->period}/{$item->year}";
                    break;
                case 'quarter':
                    $labels[] = "Q{$item->period}/{$item->year}";
                    break;
                default: // month
                    $labels[] = "T{$item->period}/{$item->year}";
                    break;
            }
            $values[] = $item->revenue ?? 0;
        }
        
        return [
            'labels' => $labels,
            'values' => $values
        ];
    }
    
    private function getEnrollmentStats($period)
    {
        return CourseEnrollment::getEnrollmentStatsByPeriod($period);
    }
    
    private function getRevenueStats($period)
    {
        return CourseEnrollment::getRevenueStatsByPeriod($period);
    }
    
    private function getTopCourses()
    {
        return CourseEnrollment::getTopCourses();
    }
    
    private function getEnrollmentTrend($period)
    {
        return CourseEnrollment::getEnrollmentTrend($period);
    }
    
    private function getCourseCompletionStats()
    {
        return DB::table('courses')
            ->leftJoin('course_enrollments', 'courses.id', '=', 'course_enrollments.course_id')
            ->leftJoin('sections', 'courses.id', '=', 'sections.course_id')
            ->leftJoin('lessons', 'sections.id', '=', 'lessons.section_id')
            ->leftJoin('user_progress', function($join) {
                $join->on('lessons.id', '=', 'user_progress.lesson_id')
                     ->on('course_enrollments.user_id', '=', 'user_progress.user_id');
            })
            ->select(
                'courses.title',
                DB::raw('COUNT(DISTINCT course_enrollments.user_id) as total_enrollments'),
                DB::raw('COUNT(DISTINCT lessons.id) as total_lessons'),
                DB::raw('COUNT(DISTINCT CASE WHEN user_progress.is_completed = 1 THEN user_progress.id END) as completed_lessons'),
                DB::raw('ROUND(
                    COUNT(DISTINCT CASE WHEN user_progress.is_completed = 1 THEN user_progress.id END) * 100.0 / 
                    NULLIF(COUNT(DISTINCT lessons.id) * COUNT(DISTINCT course_enrollments.user_id), 0), 2
                ) as completion_rate')
            )
            ->groupBy('courses.id', 'courses.title')
            ->having('total_enrollments', '>', 0)
            ->orderBy('completion_rate', 'desc')
            ->limit(10)
            ->get();
    }
    
    private function getUserGrowth($period)
    {
        $query = DB::table('users');
            
        switch ($period) {
            case 'week':
                $query->select(
                    DB::raw('WEEK(created_at) as period'),
                    DB::raw('YEAR(created_at) as year'),
                    DB::raw('COUNT(*) as count')
                )
                ->where('created_at', '>=', Carbon::now()->subWeeks(4))
                ->groupBy(DB::raw('WEEK(created_at), YEAR(created_at)'));
                break;
            case 'quarter':
                $query->select(
                    DB::raw('QUARTER(created_at) as period'),
                    DB::raw('YEAR(created_at) as year'),
                    DB::raw('COUNT(*) as count')
                )
                ->where('created_at', '>=', Carbon::now()->subMonths(12))
                ->groupBy(DB::raw('QUARTER(created_at), YEAR(created_at)'));
                break;
            default: // month
                $query->select(
                    DB::raw('MONTH(created_at) as period'),
                    DB::raw('YEAR(created_at) as year'),
                    DB::raw('COUNT(*) as count')
                )
                ->where('created_at', '>=', Carbon::now()->subMonths(12))
                ->groupBy(DB::raw('YEAR(created_at), MONTH(created_at)'));
                break;
        }
        
        return $query->orderBy('year')->orderBy('period')->get();
    }
}
