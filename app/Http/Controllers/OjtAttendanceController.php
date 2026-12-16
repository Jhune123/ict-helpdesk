<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\OjtAttendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;

class OjtAttendanceController extends Controller
{
    /**
     * Set explicit timezone to Philippine Standard Time for reliable clock-ins
     */
    private string $timezone = 'Asia/Manila';

    public function dashboard(Request $request)
    {
        $currentUser = Auth::user();

        // 1. If user has no OJT role assigned yet (and is not Admin/IT Staff), direct them to role selection
        $hasRole = $currentUser->hasAnyRole(['ojt', 'supervisor', 'ojt_supervisor', 'admin', 'it_staff']);
        if (! $hasRole) {
            $departments = Department::orderBy('name')->get();

            return view('ojt.select-role', compact('departments'));
        }

        // 2. Reliable Server Date & Time
        $now = Carbon::now($this->timezone);
        $today = $now->toDateString();
        $yesterday = $now->copy()->subDay()->toDateString();
        $attendanceDate = $today;
        $firstAttendanceDate = OjtAttendance::min('date');

        if ($currentUser->hasRole('admin')) {
            if ($request->has('attendance_month') || $request->has('attendance_day')) {
                $validatedDate = $request->validate([
                    'attendance_month' => ['required', 'date_format:Y-m'],
                    'attendance_day' => ['required', 'integer', 'min:1', 'max:31'],
                ]);
                $year = (int) substr($validatedDate['attendance_month'], 0, 4);
                $month = (int) substr($validatedDate['attendance_month'], 5, 2);
                $day = (int) $validatedDate['attendance_day'];

                if (! checkdate($month, $day, $year)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'attendance_day' => 'Select a valid day for the chosen month.',
                    ]);
                }

                $attendanceDate = sprintf('%04d-%02d-%02d', $year, $month, $day);
            } elseif ($request->has('attendance_date')) {
                $request->validate([
                    'attendance_date' => ['required', 'date_format:Y-m-d'],
                ]);
                $attendanceDate = $request->input('attendance_date');
            }

            $this->ensureEditableAttendanceDate($attendanceDate);
        }

        $attendanceMonth = Carbon::parse($attendanceDate, $this->timezone)->format('Y-m');
        $attendanceDay = (int) Carbon::parse($attendanceDate, $this->timezone)->format('d');
        $pickerStartDate = min($firstAttendanceDate ?: $yesterday, $yesterday, $attendanceDate);
        $firstMonth = Carbon::parse($pickerStartDate, $this->timezone)->startOfMonth();
        $currentMonthStart = $now->copy()->startOfMonth();
        $attendanceMonths = [];
        while ($firstMonth->lte($currentMonthStart)) {
            $attendanceMonths[] = [
                'value' => $firstMonth->format('Y-m'),
                'label' => $firstMonth->format('F Y'),
                'max_day' => $firstMonth->isSameMonth($now) ? (int) $now->format('d') : $firstMonth->daysInMonth,
            ];
            $firstMonth->addMonth();
        }
        $attendanceMaxDay = collect($attendanceMonths)->firstWhere('value', $attendanceMonth)['max_day'];

        $currentMonth = $now->month;
        $currentYear = $now->year;

        $departments = Department::orderBy('name')->get();

        // 3. Base Query for OJT Interns
        $studentsQuery = User::where('ojt_removed', false)
            ->where(function ($q) use ($attendanceDate) {
                $q->where('is_ojt', true)
                    ->orWhereHas('roles', function ($r) {
                        $r->where('name', 'ojt');
                    })
                    ->orWhereHas('ojtAttendances', function ($a) use ($attendanceDate) {
                        $a->whereDate('date', $attendanceDate);
                    });
            })
            ->with(['department', 'ojtAttendances' => function ($q) use ($attendanceDate) {
                $q->whereDate('date', $attendanceDate);
            }]);

        if (
            ! $currentUser->hasAnyRole(['supervisor', 'ojt_supervisor', 'admin', 'it_staff']) &&
            ($currentUser->hasRole('ojt') || $currentUser->is_ojt)
        ) {
            $studentsQuery->whereKey($currentUser->id);
        }

        // 🔒 DEPARTMENT SCOPING FOR SUPERVISOR
        if ($currentUser->hasAnyRole(['supervisor', 'ojt_supervisor'])) {
            $selectedDept = $currentUser->department_id;

            if ($selectedDept) {
                $studentsQuery->where('department_id', $selectedDept);
            } else {
                $studentsQuery->whereRaw('1 = 0');
            }
        } else {
            // Admin & IT Staff can filter by department
            $selectedDept = $request->get('department_id');
            if (! empty($selectedDept) && $selectedDept !== 'all') {
                $studentsQuery->where('department_id', $selectedDept);
            }
        }

        $students = $studentsQuery->get()->map(function ($student) use ($currentMonth, $currentYear, $attendanceDate) {
            $todayLog = $student->ojtAttendances->first();
            $attendanceLogs = OjtAttendance::where('user_id', $student->id)->get();

            $todaysMinutes = $todayLog?->calculateRenderedMinutes() ?? 0;
            $renderedMinutes = $attendanceLogs->sum(
                fn ($log) => $log->calculateRenderedMinutes()
            );
            $monthlyMinutes = $attendanceLogs
                ->filter(fn ($log) => $log->date?->month === $currentMonth && $log->date?->year === $currentYear)
                ->sum(fn ($log) => $log->calculateRenderedMinutes());
            $loginTimes = collect([
                $todayLog?->am_in,
                $todayLog?->pm_in,
                $todayLog?->ot_in,
            ])
                ->filter()
                ->map(fn ($time) => Carbon::parse($time)->format('H:i:s'))
                ->sort();
            $earliestLoginSort = $loginTimes->first() ?? '999999';

            return (object) [
                'id' => $student->id,
                'name' => $student->name,
                'department' => $student->department->name ?? 'Unassigned',
                'department_id' => $student->department_id,
                'proof_photo' => $todayLog?->proof_photo,
                'status' => $todayLog?->status ?? 'Not Checked In',
                'is_present' => $todayLog?->isPresent() ?? false,
                'earliest_login_sort' => $earliestLoginSort,
                'raw_am_in' => $todayLog?->am_in,
                'raw_am_out' => $todayLog?->am_out,
                'raw_pm_in' => $todayLog?->pm_in,
                'raw_pm_out' => $todayLog?->pm_out,
                'raw_ot_in' => $todayLog?->ot_in,
                'raw_ot_out' => $todayLog?->ot_out,
                'am_in' => $todayLog?->am_in ? Carbon::parse($todayLog->am_in)->format('h:i A') : '--:--',
                'am_out' => $todayLog?->am_out ? Carbon::parse($todayLog->am_out)->format('h:i A') : '--:--',
                'pm_in' => $todayLog?->pm_in ? Carbon::parse($todayLog->pm_in)->format('h:i A') : '--:--',
                'pm_out' => $todayLog?->pm_out ? Carbon::parse($todayLog->pm_out)->format('h:i A') : '--:--',
                'ot_in' => $todayLog?->ot_in ? Carbon::parse($todayLog->ot_in)->format('h:i A') : '--:--',
                'ot_out' => $todayLog?->ot_out ? Carbon::parse($todayLog->ot_out)->format('h:i A') : '--:--',
                'ot_in_photo' => $todayLog?->ot_in_photo,
                'ot_out_photo' => $todayLog?->ot_out_photo,
                'todays_hrs' => OjtAttendance::formatDuration($todaysMinutes),
                'attendance_date' => $attendanceDate,
                'monthly_total' => OjtAttendance::formatDuration($monthlyMinutes),
                'rendered_total' => OjtAttendance::formatDuration($renderedMinutes),
                'required_hours' => $student->required_hours ?? 486,
                'log_id' => $todayLog?->id,
            ];
        })->sortBy([
            ['earliest_login_sort', 'asc'],
            ['name', 'asc'],
        ]);

        $isOjtIntern = ! $currentUser->hasAnyRole(['supervisor', 'ojt_supervisor', 'admin', 'it_staff'])
            && ($currentUser->hasRole('ojt') || $currentUser->is_ojt);
        $myRenderedMinutes = $isOjtIntern
            ? $currentUser->ojtAttendances()->get()->sum(fn ($log) => $log->calculateRenderedMinutes())
            : 0;
        $myRequiredHours = $currentUser->required_hours ?? 486;

        $presentToday = $students->where('is_present', true)->count();
        $absentToday = max(0, $students->count() - $presentToday);
        $totalLogsToday = OjtAttendance::whereDate('date', $attendanceDate)->count();
        $departmentsCount = $departments->count();
        $serverTime = $now->format('F d, Y - h:i:s A').' (PST)';
        $editingStudent = null;

        if ($currentUser->hasRole('admin') && $request->filled('edit_user_id')) {
            $validated = $request->validate([
                'edit_user_id' => ['required', 'integer', 'exists:users,id'],
            ]);
            $editingStudent = $students->firstWhere('id', (int) $validated['edit_user_id']);
        }

        return view('ojt.dashboard', compact(
            'students',
            'departments',
            'selectedDept',
            'totalLogsToday',
            'departmentsCount',
            'serverTime',
            'isOjtIntern',
            'myRenderedMinutes',
            'myRequiredHours',
            'presentToday',
            'absentToday',
            'attendanceDate',
            'attendanceMonth',
            'attendanceDay',
            'attendanceMonths',
            'attendanceMaxDay',
            'editingStudent',
            'today',
            'yesterday'
        ));
    }

    /**
     * Assign Role (OJT Intern, Supervisor, or OJT Supervisor)
     */
    public function selectRole(Request $request)
    {
        $request->validate([
            'role' => 'required|in:ojt,supervisor,ojt_supervisor',
            'department_id' => 'required|exists:departments,id',
        ]);

        $user = Auth::user();
        $roleName = $request->role;

        // 🛡️ Auto-create role if it doesn't exist in DB to prevent RoleDoesNotExist exceptions
        Role::firstOrCreate([
            'name' => $roleName,
            'guard_name' => 'web',
        ]);

        // Assign Spatie Role
        $user->syncRoles([$roleName]);

        // Update user record
        $user->update([
            'department_id' => $request->department_id,
            'is_ojt' => ($roleName === 'ojt'),
            'required_hours' => ($roleName === 'ojt') ? ($user->required_hours ?? 486) : 0,
        ]);

        return redirect()->route('ojt.dashboard')->with('success', 'Role assigned successfully as '.strtoupper(str_replace('_', ' ', $roleName)).'! 🎉');
    }

    /**
     * Store Time Log (Reliable Server Date-Time)
     */
    public function storeLog(Request $request)
    {
        $user = Auth::user();

        if (
            $user->hasAnyRole(['supervisor', 'ojt_supervisor']) ||
            (! $user->hasAnyRole(['ojt', 'admin', 'it_staff']) && ! $user->is_ojt)
        ) {
            abort(403, 'Only OJT interns and authorized staff can submit attendance logs.');
        }

        $request->validate([
            'department_id' => 'required|exists:departments,id',
            'action_type' => 'required|in:am_in,am_out,pm_in,pm_out,ot_in,ot_out',
            'proof_photo' => 'required|image|mimes:jpeg,jpg,png|max:10240',
        ]);

        // Strict Server Time
        $now = Carbon::now($this->timezone);
        $today = $now->toDateString();
        $timeNow = $now->toTimeString();

        $attendance = OjtAttendance::where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first() ?? new OjtAttendance(['user_id' => $user->id, 'date' => $today]);
        if (in_array($request->action_type, ['ot_in', 'ot_out'], true)) {
            $this->ensureValidOvertimePunch($attendance, $request->action_type, $now);
        }

        $user->update([
            'department_id' => $request->department_id,
            'is_ojt' => true,
        ]);

        $attendance->department_id = $request->department_id;

        $path = $request->file('proof_photo')->store('ojt_proofs', 'public');
        $attendance->proof_photo = $path;

        switch ($request->action_type) {
            case 'am_in':
                $attendance->am_in = $timeNow;
                $attendance->status = 'AM Checked In';
                break;
            case 'am_out':
                $attendance->am_out = $timeNow;
                $attendance->status = 'AM Checked Out';
                break;
            case 'pm_in':
                $attendance->pm_in = $timeNow;
                $attendance->status = 'PM Checked In';
                break;
            case 'pm_out':
                $attendance->pm_out = $timeNow;
                $attendance->status = 'Completed Today';
                break;
            case 'ot_in':
                $attendance->ot_in = $timeNow;
                $attendance->ot_in_photo = $path;
                $attendance->status = 'OT Checked In';
                break;
            case 'ot_out':
                $attendance->ot_out = $timeNow;
                $attendance->ot_out_photo = $path;
                $attendance->status = 'Overtime Completed';
                break;
        }

        $attendance->hours_rendered = $attendance->calculateDailyHours();
        $attendance->save();

        return back()->with('success', 'Attendance record updated successfully at '.$now->format('h:i A').'.');
    }

    /**
     * Admin-only attendance time editing.
     */
    public function updateLog(Request $request, OjtAttendance $attendance)
    {
        if (! Auth::user()->hasRole('admin')) {
            abort(403, 'Unauthorized. Only Admins can edit attendance records.');
        }

        $this->ensureEditableAttendanceDate(Carbon::parse($attendance->date, $this->timezone)->toDateString());

        $validated = $request->validate($this->attendanceTimeRules() + [
            'status' => 'required|string|max:255',
            'ot_in_photo' => 'nullable|image|mimes:jpeg,jpg,png|max:10240',
            'ot_out_photo' => 'nullable|image|mimes:jpeg,jpg,png|max:10240',
        ]);
        $this->ensureValidOvertimeTimes($validated);

        $attendance->fill($validated);
        $this->storeOvertimePhotos($request, $attendance);

        // Recalculate rendered hours accurately
        $attendance->hours_rendered = $attendance->calculateDailyHours();
        $attendance->save();

        return back()->with('success', 'Attendance log updated successfully by Administrator! ✏️');
    }

    public function createAttendanceLog(Request $request, User $user)
    {
        if (! Auth::user()->hasRole('admin')) {
            abort(403, 'Unauthorized. Only Admins can create attendance records.');
        }

        $this->ensureOjtIntern($user);

        $validated = $request->validate([
            'attendance_date' => ['required', 'date_format:Y-m-d'],
        ] + $this->attendanceTimeRules() + [
            'status' => 'required|string|max:255',
            'ot_in_photo' => 'nullable|image|mimes:jpeg,jpg,png|max:10240',
            'ot_out_photo' => 'nullable|image|mimes:jpeg,jpg,png|max:10240',
        ]);
        $this->ensureValidOvertimeTimes($validated);
        $this->ensureEditableAttendanceDate($validated['attendance_date']);

        $attendance = OjtAttendance::where('user_id', $user->id)
            ->whereDate('date', $validated['attendance_date'])
            ->first() ?? new OjtAttendance([
                'user_id' => $user->id,
                'date' => $validated['attendance_date'],
            ]);
        $attendance->department_id = $user->department_id;
        $attendance->fill($validated);
        $this->storeOvertimePhotos($request, $attendance);
        $attendance->hours_rendered = $attendance->calculateDailyHours();
        $attendance->save();

        return back()->with('success', 'Attendance record saved successfully by Administrator.');
    }

    private function ensureEditableAttendanceDate(string $date): void
    {
        $today = Carbon::now($this->timezone)->toDateString();

        abort_unless($date <= $today, 403, 'Future attendance records cannot be edited.');
    }

    private function ensureValidOvertimePunch(OjtAttendance $attendance, string $action, Carbon $now): void
    {
        $start = $now->copy()->setTime(17, 0);
        $end = $now->copy()->setTime(22, 0);

        if ($now->lt($start) || $now->gt($end)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'action_type' => 'Overtime punches are only allowed from 5:00 PM through 10:00 PM.',
            ]);
        }

        if ($action === 'ot_in' && $now->gte($end)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'action_type' => 'OT IN must be recorded before 10:00 PM.',
            ]);
        }

        if ($action === 'ot_in' && $attendance->ot_in) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'action_type' => 'Your OT IN punch has already been recorded.',
            ]);
        }

        if ($action === 'ot_out') {
            if (! $attendance->ot_in) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'action_type' => 'Record OT IN before recording OT OUT.',
                ]);
            }

            if ($attendance->ot_out) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'action_type' => 'Your OT OUT punch has already been recorded.',
                ]);
            }

            if ($now->lte(Carbon::parse($attendance->ot_in, $this->timezone))) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'action_type' => 'OT OUT must be later than OT IN.',
                ]);
            }
        }
    }

    private function attendanceTimeRules(): array
    {
        return [
            'am_in' => 'nullable|date_format:H:i,H:i:s',
            'am_out' => 'nullable|date_format:H:i,H:i:s',
            'pm_in' => 'nullable|date_format:H:i,H:i:s',
            'pm_out' => 'nullable|date_format:H:i,H:i:s',
            'ot_in' => 'nullable|date_format:H:i,H:i:s',
            'ot_out' => 'nullable|date_format:H:i,H:i:s',
        ];
    }

    private function ensureValidOvertimeTimes(array $validated): void
    {
        $timeIn = $validated['ot_in'] ?? null;
        $timeOut = $validated['ot_out'] ?? null;
        $startSeconds = (17 * 60 * 60);
        $endSeconds = (22 * 60 * 60);

        foreach (['ot_in' => $timeIn, 'ot_out' => $timeOut] as $field => $time) {
            if ($time === null) {
                continue;
            }

            $parts = array_map('intval', explode(':', $time));
            $seconds = ($parts[0] * 3600) + ($parts[1] * 60) + ($parts[2] ?? 0);
            if ($seconds < $startSeconds || $seconds > $endSeconds) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    $field => 'Overtime attendance must be between 5:00 PM and 10:00 PM.',
                ]);
            }
        }

        if ($timeIn !== null && $timeOut !== null) {
            $inParts = array_map('intval', explode(':', $timeIn));
            $outParts = array_map('intval', explode(':', $timeOut));
            $inSeconds = ($inParts[0] * 3600) + ($inParts[1] * 60) + ($inParts[2] ?? 0);
            $outSeconds = ($outParts[0] * 3600) + ($outParts[1] * 60) + ($outParts[2] ?? 0);

            if ($outSeconds <= $inSeconds) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'ot_out' => 'OT OUT must be later than OT IN.',
                ]);
            }
        }
    }

    private function storeOvertimePhotos(Request $request, OjtAttendance $attendance): void
    {
        foreach (['ot_in_photo', 'ot_out_photo'] as $field) {
            if ($request->hasFile($field)) {
                $attendance->{$field} = $request->file($field)->store('ojt_proofs', 'public');
            }
        }
    }

    public function updateRequiredHours(Request $request, User $user)
    {
        if (! Auth::user()->hasAnyRole(['admin', 'it_staff'])) {
            abort(403, 'Unauthorized. Only Admins and IT Staff can update OJT required hours.');
        }

        $request->validate([
            'required_hours' => 'required|integer|min:0',
        ]);

        if (! $user->is_ojt && ! $user->hasRole('ojt')) {
            abort(404, 'OJT intern not found.');
        }

        $user->update(['required_hours' => $request->integer('required_hours')]);

        return back()->with('success', 'OJT required hours updated successfully.');
    }

    public function editIntern(User $user)
    {
        $this->authorizeOjtManagement();
        $this->ensureOjtIntern($user);

        $departments = Department::orderBy('name')->get();

        return view('ojt.edit-intern', compact('user', 'departments'));
    }

    public function updateIntern(Request $request, User $user)
    {
        $this->authorizeOjtManagement();
        $this->ensureOjtIntern($user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'student_id' => ['nullable', 'string', 'max:255', 'unique:users,student_id,'.$user->id],
            'department_id' => ['nullable', 'exists:departments,id'],
            'required_hours' => ['required', 'integer', 'min:0'],
        ]);

        $user->update($validated + ['is_ojt' => true]);

        if (! $user->hasRole('ojt')) {
            Role::firstOrCreate(['name' => 'ojt', 'guard_name' => 'web']);
            $user->assignRole('ojt');
        }

        return redirect()->route('ojt.dashboard')->with('success', 'OJT intern details updated successfully.');
    }

    public function removeIntern(User $user)
    {
        $this->authorizeOjtManagement();
        $this->ensureOjtIntern($user);

        if (Auth::id() === $user->id) {
            return back()->with('error', 'You cannot remove your own OJT account.');
        }

        if ($user->hasRole('ojt')) {
            $user->removeRole('ojt');
        }
        $user->update([
            'is_ojt' => false,
            'ojt_removed' => true,
            'role' => $user->role === 'ojt' ? 'user' : $user->role,
        ]);

        return redirect()->route('ojt.dashboard')->with('success', 'Intern removed from the OJT roster. Account and historical records were preserved.');
    }

    private function authorizeOjtManagement(): void
    {
        $user = Auth::user();

        if (! $user->hasAnyRole(['admin', 'it_staff']) && ! in_array($user->role, ['admin', 'it_staff'], true)) {
            abort(403, 'Only Admins and IT Staff can manage OJT interns.');
        }
    }

    private function ensureOjtIntern(User $user): void
    {
        if (! $user->is_ojt && ! $user->hasRole('ojt')) {
            abort(404);
        }
    }

    /**
     * Generate Printable Daily Hours Report for Intern
     */
    public function printDaily(Request $request, User $user)
    {
        $this->authorizeSupervisorReportAccess($user);

        $today = Carbon::now($this->timezone)->toDateString();

        $attendance = OjtAttendance::where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        $renderedMinutes = $attendance?->calculateRenderedMinutes() ?? 0;

        return view('ojt.print-daily', compact('user', 'attendance', 'today', 'renderedMinutes'));
    }

    /**
     * Generate Printable Monthly Total Hours Report for Intern
     */
    public function printMonthly(Request $request, User $user)
    {
        $this->authorizeSupervisorReportAccess($user);

        $now = Carbon::now($this->timezone);
        $month = $request->get('month', $now->month);
        $year = $request->get('year', $now->year);

        $attendances = OjtAttendance::where('user_id', $user->id)
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->orderBy('date', 'asc')
            ->get();

        $monthlyTotalMinutes = $attendances->sum(fn ($log) => $log->calculateRenderedMinutes());

        return view('ojt.print-monthly', compact('user', 'attendances', 'month', 'year', 'monthlyTotalMinutes'));
    }

    private function authorizeSupervisorReportAccess(User $user): void
    {
        $viewer = Auth::user();

        if (
            $viewer->hasAnyRole(['supervisor', 'ojt_supervisor']) &&
            $viewer->department_id !== $user->department_id
        ) {
            abort(403, 'Supervisors can only view reports for interns in their department.');
        }
    }
}
