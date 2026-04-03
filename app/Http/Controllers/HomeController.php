<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function index()
    {
        return view('home.index');
    }

    public function quickLookup(Request $request)
    {
        $validated = $request->validate([
            'student_code' => 'required|string|max:50',
        ]);

        $studentCode = mb_strtoupper(trim((string) $validated['student_code']));
        $portalStudentId = (int) $request->session()->get('portal_student_id', 0);
        $hasPortalParentLogin = Auth::guard('parent')->check();

        if (!Auth::guard('web')->check() && !$hasPortalParentLogin && $portalStudentId <= 0) {
            return redirect()->route('login', ['student_code' => $studentCode])
                ->with('info', 'Đã điền sẵn mã học sinh. Vui lòng nhập ngày sinh để tiếp tục.');
        }

        if ($hasPortalParentLogin || $portalStudentId > 0) {
            return redirect()->route('tuition.lookup');
        }

        $student = Student::query()
            ->where('student_code', $studentCode)
            ->first();

        if (!$student) {
            return redirect()->route('home')
                ->with('error', 'Không tìm thấy học sinh với mã đã nhập.');
        }

        return redirect()->route('tuition.lookup', [
            'student_id' => $student->student_code,
            'fullname' => $student->fullname,
        ]);
    }
}
