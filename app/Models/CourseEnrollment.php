<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CourseEnrollment extends Model
{
    use HasFactory;

    protected $table = 'course_enrollments';

    /**
     * Bảng này không có cột updated_at.
     */
    const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'course_id',
        'enrolled_at',
    ];

    protected $casts = [
        'enrolled_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public static function isEnrolled($userId, $courseId): bool
    {
        return self::where('user_id', $userId)
            ->where('course_id', $courseId)
            ->exists();
    }

    public static function createEnrollment($userId, $courseId, $coursePrice = null): self
    {
        return self::firstOrCreate(
            [
                'user_id' => $userId,
                'course_id' => $courseId,
            ],
            [
                'enrolled_at' => now(),
            ]
        );
    }

    public static function getTotalEnrollments(): int
    {
        return self::count();
    }

    public static function getTotalRevenue(): float
    {
        return self::join('courses', 'course_enrollments.course_id', '=', 'courses.id')
            ->sum('courses.price');
    }

    public static function getUniqueStudents(): int
    {
        return self::distinct()->count('user_id');
    }

    public static function getTodayEnrollments(): int
    {
        return self::whereDate('enrolled_at', today())->count();
    }

    public static function getEnrollmentsByPeriod($startDate, $endDate)
    {
        return self::whereBetween('enrolled_at', [$startDate, $endDate])
            ->selectRaw('DATE(enrolled_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get();
    }

    public static function getRevenueByPeriod($startDate, $endDate)
    {
        return self::join('courses', 'course_enrollments.course_id', '=', 'courses.id')
            ->whereBetween('course_enrollments.enrolled_at', [$startDate, $endDate])
            ->selectRaw('DATE(course_enrollments.enrolled_at) as date, SUM(courses.price) as revenue')
            ->groupBy('date')
            ->orderBy('date')
            ->get();
    }

    public static function getEnrollmentStatsByPeriod($period)
    {
        $query = self::query();
            
        switch ($period) {
            case 'week':
                return $query->select(
                    DB::raw('WEEK(enrolled_at) as period'),
                    DB::raw('YEAR(enrolled_at) as year'),
                    DB::raw('COUNT(*) as count')
                )
                ->where('enrolled_at', '>=', Carbon::now()->subWeeks(4))
                ->groupBy(DB::raw('WEEK(enrolled_at), YEAR(enrolled_at)'))
                ->orderBy('year')->orderBy('period')
                ->get();
            case 'quarter':
                return $query->select(
                    DB::raw('QUARTER(enrolled_at) as period'),
                    DB::raw('YEAR(enrolled_at) as year'),
                    DB::raw('COUNT(*) as count')
                )
                ->where('enrolled_at', '>=', Carbon::now()->subMonths(12))
                ->groupBy(DB::raw('QUARTER(enrolled_at), YEAR(enrolled_at)'))
                ->orderBy('year')->orderBy('period')
                ->get();
            default:
                return $query->select(
                    DB::raw('MONTH(enrolled_at) as period'),
                    DB::raw('YEAR(enrolled_at) as year'),
                    DB::raw('COUNT(*) as count')
                )
                ->where('enrolled_at', '>=', Carbon::now()->subMonths(12))
                ->groupBy(DB::raw('YEAR(enrolled_at), MONTH(enrolled_at)'))
                ->orderBy('year')->orderBy('period')
                ->get();
        }
    }

    public static function getRevenueStatsByPeriod($period)
    {
        $query = self::join('courses', 'course_enrollments.course_id', '=', 'courses.id');
            
        switch ($period) {
            case 'week':
                return $query->select(
                    DB::raw('WEEK(course_enrollments.enrolled_at) as period'),
                    DB::raw('YEAR(course_enrollments.enrolled_at) as year'),
                    DB::raw('SUM(courses.price) as revenue')
                )
                ->where('course_enrollments.enrolled_at', '>=', Carbon::now()->subWeeks(4))
                ->groupBy(DB::raw('WEEK(course_enrollments.enrolled_at), YEAR(course_enrollments.enrolled_at)'))
                ->orderBy('year')->orderBy('period')
                ->get();
            case 'quarter':
                return $query->select(
                    DB::raw('QUARTER(course_enrollments.enrolled_at) as period'),
                    DB::raw('YEAR(course_enrollments.enrolled_at) as year'),
                    DB::raw('SUM(courses.price) as revenue')
                )
                ->where('course_enrollments.enrolled_at', '>=', Carbon::now()->subMonths(12))
                ->groupBy(DB::raw('QUARTER(course_enrollments.enrolled_at), YEAR(course_enrollments.enrolled_at)'))
                ->orderBy('year')->orderBy('period')
                ->get();
            default:
                return $query->select(
                    DB::raw('MONTH(course_enrollments.enrolled_at) as period'),
                    DB::raw('YEAR(course_enrollments.enrolled_at) as year'),
                    DB::raw('SUM(courses.price) as revenue')
                )
                ->where('course_enrollments.enrolled_at', '>=', Carbon::now()->subMonths(12))
                ->groupBy(DB::raw('YEAR(course_enrollments.enrolled_at), MONTH(course_enrollments.enrolled_at)'))
                ->orderBy('year')->orderBy('period')
                ->get();
        }
    }

    public static function getEnrollmentTrend($period)
    {
        $days = 30;
        if ($period === 'week') $days = 7;
        if ($period === 'quarter') $days = 90;
        
        return self::select(
            DB::raw('DATE(enrolled_at) as date'),
            DB::raw('COUNT(*) as count')
        )
        ->where('enrolled_at', '>=', Carbon::now()->subDays($days))
        ->groupBy(DB::raw('DATE(enrolled_at)'))
        ->orderBy('date')
        ->get();
    }

    public static function getTopCourses()
    {
        return self::join('courses', 'course_enrollments.course_id', '=', 'courses.id')
            ->join('users', 'courses.instructor_id', '=', 'users.id')
            ->select(
                'courses.id',
                'courses.title',
                'courses.price',
                'users.name as instructor_name',
                DB::raw('COUNT(course_enrollments.id) as enrollment_count'),
                DB::raw('SUM(courses.price) as total_revenue')
            )
            ->groupBy('courses.id', 'courses.title', 'courses.price', 'users.name')
            ->orderBy('enrollment_count', 'desc')
            ->limit(10)
            ->get();
    }
}
