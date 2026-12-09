<?php

use App\Models\Department;
use App\Models\OjtAttendance;
use App\Models\User;
use Spatie\Permission\Models\Role;

function createOjtRoleUser(string $role, ?int $departmentId = null): User
{
    Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);

    $user = User::factory()->create([
        'department_id' => $departmentId,
        'is_ojt' => $role === 'ojt',
    ]);
    $user->assignRole($role);

    return $user;
}

test('supervisors cannot submit attendance logs', function () {
    $department = Department::create(['name' => 'ICT']);
    $supervisor = createOjtRoleUser('ojt_supervisor', $department->id);

    $this->actingAs($supervisor)
        ->post(route('ojt.store-log'))
        ->assertForbidden();
});

test('an OJT login records the AM check-in once and displays it on the dashboard', function () {
    \Carbon\Carbon::setTestNow(\Carbon\Carbon::parse('2026-12-09 09:15:30', 'Asia/Manila'));

    try {
        $intern = createOjtRoleUser('ojt');

        $this->post('/login', [
            'email' => $intern->email,
            'password' => 'password',
        ])->assertRedirect(route('ojt.dashboard', absolute: false));

        $attendance = OjtAttendance::where('user_id', $intern->id)->firstOrFail();
        expect($attendance->date->toDateString())->toBe('2026-12-09')
            ->and($attendance->am_in)->toBe('09:15:30')
            ->and($attendance->status)->toBe('AM Checked In');

        \Carbon\Carbon::setTestNow(\Carbon\Carbon::parse('2026-12-09 10:45:00', 'Asia/Manila'));
        $this->post('/login', [
            'email' => $intern->email,
            'password' => 'password',
        ]);

        $this->assertDatabaseHas('ojt_attendances', [
            'id' => $attendance->id,
            'am_in' => '09:15:30',
            'status' => 'AM Checked In',
        ]);

        $this->get(route('ojt.dashboard'))
            ->assertOk()
            ->assertSee('AM Checked In');
    } finally {
        \Carbon\Carbon::setTestNow();
    }
});

test('an OJT login after noon records PM IN without replacing an existing AM IN', function () {
    \Carbon\Carbon::setTestNow(\Carbon\Carbon::parse('2026-12-09 13:15:30', 'Asia/Manila'));

    try {
        $intern = createOjtRoleUser('ojt');

        $this->post('/login', [
            'email' => $intern->email,
            'password' => 'password',
        ])->assertRedirect(route('ojt.dashboard', absolute: false));

        expect(OjtAttendance::where('user_id', $intern->id)
            ->whereDate('date', '2026-12-09')
            ->where('pm_in', '13:15:30')
            ->where('status', 'PM Checked In')
            ->exists())->toBeTrue();
    } finally {
        \Carbon\Carbon::setTestNow();
    }
});

test('supervisor login does not create OJT attendance', function () {
    $supervisor = createOjtRoleUser('ojt_supervisor');

    $this->post('/login', [
        'email' => $supervisor->email,
        'password' => 'password',
    ])->assertRedirect(route('supervisor.dashboard', absolute: false));

    $this->assertDatabaseCount('ojt_attendances', 0);
});

test('supervisors only see their department and have no self check-in controls', function () {
    $ownDepartment = Department::create(['name' => 'ICT']);
    $otherDepartment = Department::create(['name' => 'Finance']);
    $supervisor = createOjtRoleUser('supervisor', $ownDepartment->id);
    $ownIntern = createOjtRoleUser('ojt', $ownDepartment->id);
    $otherIntern = createOjtRoleUser('ojt', $otherDepartment->id);

    $this->actingAs($supervisor)
        ->get(route('supervisor.dashboard', ['department_id' => 'all']))
        ->assertOk()
        ->assertSee($ownIntern->name)
        ->assertDontSee($otherIntern->name);

    $this->get(route('ojt.dashboard'))
        ->assertOk()
        ->assertDontSee('Clock In / Attendance');
});

test('supervisors cannot view attendance reports for another department', function () {
    $ownDepartment = Department::create(['name' => 'ICT']);
    $otherDepartment = Department::create(['name' => 'Finance']);
    $supervisor = createOjtRoleUser('ojt_supervisor', $ownDepartment->id);
    $otherIntern = createOjtRoleUser('ojt', $otherDepartment->id);

    $this->actingAs($supervisor)
        ->get(route('ojt.print-daily', $otherIntern))
        ->assertForbidden();
});

test('OJT interns cannot edit attendance records', function () {
    $department = Department::create(['name' => 'ICT']);
    $intern = createOjtRoleUser('ojt', $department->id);
    $attendance = OjtAttendance::create([
        'user_id' => $intern->id,
        'department_id' => $department->id,
        'date' => now('Asia/Manila')->toDateString(),
        'status' => 'AM Checked In',
    ]);

    $this->actingAs($intern)
        ->put("/ojt/attendance/{$attendance->id}", [
            'status' => 'Completed Today',
        ])
        ->assertForbidden();
});

test('only admins can edit attendance records from the dashboard', function () {
    $department = Department::create(['name' => 'ICT']);
    $intern = createOjtRoleUser('ojt', $department->id);
    $attendance = OjtAttendance::create([
        'user_id' => $intern->id,
        'department_id' => $department->id,
        'date' => now('Asia/Manila')->toDateString(),
        'status' => 'AM Checked In',
    ]);

    foreach (['admin', 'it_staff'] as $role) {
        $staff = createOjtRoleUser($role, $department->id);

        $this->actingAs($staff)
            ->get(route('ojt.dashboard'))
            ->assertOk()
            ->assertSee('Edit');

        $editResponse = $this->put(route('ojt.update-log', $attendance), [
            'am_in' => '08:15:00',
            'am_out' => '11:45:00',
            'pm_in' => '13:00:00',
            'pm_out' => '17:00:00',
            'status' => 'Completed Today',
        ]);

        if ($role === 'admin') {
            $editResponse->assertRedirect();
            $this->assertDatabaseHas('ojt_attendances', [
                'id' => $attendance->id,
                'am_in' => '08:15:00',
                'status' => 'Completed Today',
            ]);
        } else {
            $editResponse->assertForbidden();
        }

        $this->patch(route('ojt.update-required-hours', $intern), [
            'required_hours' => 600,
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $intern->id,
            'required_hours' => 600,
        ]);
    }
});

test('admins can select and edit attendance dates using month and day', function () {
    $department = Department::create(['name' => 'ICT']);
    $admin = createOjtRoleUser('admin');
    $intern = createOjtRoleUser('ojt', $department->id);
    $yesterdayDate = \Carbon\Carbon::now('Asia/Manila')->subDay();
    $yesterday = $yesterdayDate->toDateString();
    $olderDate = \Carbon\Carbon::now('Asia/Manila')->subDays(2)->toDateString();

    $this->actingAs($admin)
        ->get(route('ojt.dashboard', [
            'attendance_month' => $yesterdayDate->format('Y-m'),
            'attendance_day' => $yesterdayDate->day,
        ]))
        ->assertOk()
        ->assertViewHas('attendanceDate', $yesterday)
        ->assertSee('Add Attendance');

    $this->post(route('ojt.create-log', $intern), [
        'attendance_date' => $yesterday,
        'am_in' => '08:10:00',
        'am_out' => '12:00:00',
        'pm_in' => '13:00:00',
        'pm_out' => '16:30:00',
        'status' => 'Completed Today',
    ])->assertRedirect();

    $attendance = OjtAttendance::where('user_id', $intern->id)
        ->whereDate('date', $yesterday)
        ->firstOrFail();
    expect($attendance->am_in)->toBe('08:10:00');

    $this->put(route('ojt.update-log', $attendance), [
        'am_in' => '08:20:00',
        'am_out' => '12:00:00',
        'pm_in' => '13:00:00',
        'pm_out' => '16:30:00',
        'status' => 'Completed Today',
    ])->assertRedirect();

    $this->assertDatabaseHas('ojt_attendances', [
        'id' => $attendance->id,
        'am_in' => '08:20:00',
    ]);

    $oldAttendance = OjtAttendance::create([
        'user_id' => $intern->id,
        'department_id' => $department->id,
        'date' => $olderDate,
        'status' => 'AM Checked In',
    ]);

    $this->put(route('ojt.update-log', $oldAttendance), [
        'am_in' => '08:20:00',
        'status' => 'AM Checked In',
    ])->assertRedirect();

    $this->assertDatabaseHas('ojt_attendances', [
        'id' => $oldAttendance->id,
        'am_in' => '08:20:00',
    ]);

    $olderDateValue = \Carbon\Carbon::parse($olderDate, 'Asia/Manila');
    $this->get(route('ojt.dashboard', [
        'attendance_month' => $olderDateValue->format('Y-m'),
        'attendance_day' => $olderDateValue->day,
    ]))
        ->assertOk()
        ->assertViewHas('attendanceDate', $olderDate);

    $this->get(route('ojt.dashboard', [
        'attendance_month' => $olderDateValue->format('Y-m'),
        'attendance_day' => $olderDateValue->day,
        'edit_user_id' => $intern->id,
    ]))
        ->assertOk()
        ->assertSee('edit_attendance_month')
        ->assertSee('edit_attendance_day')
        ->assertSee('openEditModal(');
});

test('non-admin users cannot view or create attendance for yesterday', function () {
    $department = Department::create(['name' => 'ICT']);
    $itStaff = createOjtRoleUser('it_staff', $department->id);
    $intern = createOjtRoleUser('ojt', $department->id);
    $yesterday = \Carbon\Carbon::now('Asia/Manila')->subDay()->toDateString();

    $this->actingAs($itStaff)
        ->get(route('ojt.dashboard', [
            'attendance_month' => substr($yesterday, 0, 7),
            'attendance_day' => (int) substr($yesterday, 8, 2),
        ]))
        ->assertOk()
        ->assertViewHas('attendanceDate', \Carbon\Carbon::now('Asia/Manila')->toDateString())
        ->assertDontSee('Add Attendance');

    $this->post(route('ojt.create-log', $intern), [
        'attendance_date' => $yesterday,
        'status' => 'AM Checked In',
    ])->assertForbidden();
});

test('admins and IT staff can edit OJT intern details', function () {
    $department = Department::create(['name' => 'ICT']);
    $newDepartment = Department::create(['name' => 'Finance']);
    $admin = createOjtRoleUser('admin');
    $intern = createOjtRoleUser('ojt', $department->id);

    $this->actingAs($admin)
        ->get(route('ojt.edit-intern', $intern))
        ->assertOk()
        ->assertSee('Edit OJT Intern')
        ->assertSee($intern->email);

    $this->put(route('ojt.update-intern', $intern), [
        'name' => 'Updated Intern',
        'email' => 'updated-intern@example.com',
        'student_id' => 'STU-123',
        'department_id' => $newDepartment->id,
        'required_hours' => 500,
    ])->assertRedirect(route('ojt.dashboard'));

    $this->assertDatabaseHas('users', [
        'id' => $intern->id,
        'name' => 'Updated Intern',
        'email' => 'updated-intern@example.com',
        'student_id' => 'STU-123',
        'department_id' => $newDepartment->id,
        'required_hours' => 500,
        'is_ojt' => true,
    ]);
    expect($intern->fresh()->hasRole('ojt'))->toBeTrue();
});

test('removing an OJT intern preserves their account and attendance history', function () {
    $department = Department::create(['name' => 'ICT']);
    $admin = createOjtRoleUser('admin');
    $intern = createOjtRoleUser('ojt', $department->id);
    $attendance = OjtAttendance::create([
        'user_id' => $intern->id,
        'department_id' => $department->id,
        'date' => now('Asia/Manila')->toDateString(),
        'status' => 'AM Checked In',
    ]);

    $this->actingAs($admin)
        ->delete(route('ojt.remove-intern', $intern))
        ->assertRedirect(route('ojt.dashboard'));

    $this->assertDatabaseHas('users', [
        'id' => $intern->id,
        'is_ojt' => false,
        'ojt_removed' => true,
    ]);
    $this->assertDatabaseHas('ojt_attendances', ['id' => $attendance->id, 'user_id' => $intern->id]);
    expect($intern->fresh()->hasRole('ojt'))->toBeFalse();

    $this->get(route('ojt.dashboard'))->assertDontSee($intern->name);
});

test('clients cannot edit or remove OJT interns', function () {
    $department = Department::create(['name' => 'ICT']);
    $client = createOjtRoleUser('client');
    $intern = createOjtRoleUser('ojt', $department->id);

    $this->actingAs($client)
        ->get(route('ojt.edit-intern', $intern))
        ->assertForbidden();

    $this->delete(route('ojt.remove-intern', $intern))->assertForbidden();
});

test('OJT interns see their exact rendered hours and required target on their dashboard', function () {
    $department = Department::create(['name' => 'ICT']);
    $intern = createOjtRoleUser('ojt', $department->id);
    $otherIntern = createOjtRoleUser('ojt', $department->id);
    $intern->update(['required_hours' => 300]);

    OjtAttendance::create([
        'user_id' => $intern->id,
        'department_id' => $department->id,
        'date' => now('Asia/Manila')->toDateString(),
        'am_in' => '08:00:00',
        'am_out' => '10:15:00',
        'status' => 'AM Checked Out',
    ]);

    $this->actingAs($intern)
        ->get(route('ojt.dashboard'))
        ->assertOk()
        ->assertSee('Your Total Rendered OJT Hours')
        ->assertSee('2 hrs 15 mins')
        ->assertSee('Requirement: 300 hrs')
        ->assertSee('297 hrs 45 mins remaining')
        ->assertSee('Hours rendered today')
        ->assertSee('Clock In / Out')
        ->assertDontSee($otherIntern->name);
});

test('OJT dashboard shows present and absent totals for its selected intern roster', function () {
    $department = Department::create(['name' => 'ICT']);
    $otherDepartment = Department::create(['name' => 'Finance']);
    $admin = createOjtRoleUser('admin');
    $presentIntern = createOjtRoleUser('ojt', $department->id);
    $absentIntern = createOjtRoleUser('ojt', $department->id);
    createOjtRoleUser('ojt', $otherDepartment->id);

    OjtAttendance::create([
        'user_id' => $presentIntern->id,
        'department_id' => $department->id,
        'date' => now('Asia/Manila')->toDateString(),
        'am_in' => '08:00:00',
        'status' => 'AM Checked In',
    ]);

    $this->actingAs($admin)
        ->get(route('ojt.dashboard', ['department_id' => $department->id]))
        ->assertOk()
        ->assertViewHas('presentToday', 1)
        ->assertViewHas('absentToday', 1)
        ->assertSee('Total OJT Interns')
        ->assertSee('Present Today')
        ->assertSee('Absent Today')
        ->assertSee('View list')
        ->assertSee('Present OJT Interns (1)')
        ->assertSee('Absent OJT Interns (1)')
        ->assertSee($presentIntern->name)
        ->assertSee($absentIntern->name);
});

test('supervisor department dashboard counts present and absent interns per department', function () {
    $department = Department::create(['name' => 'ICT']);
    $supervisor = createOjtRoleUser('ojt_supervisor', $department->id);
    $presentIntern = createOjtRoleUser('ojt', $department->id);
    createOjtRoleUser('ojt', $department->id);

    OjtAttendance::create([
        'user_id' => $presentIntern->id,
        'department_id' => $department->id,
        'date' => now('Asia/Manila')->toDateString(),
        'pm_in' => '13:00:00',
        'status' => 'PM Checked In',
    ]);

    $this->actingAs($supervisor)
        ->get(route('supervisor.dashboard'))
        ->assertOk()
        ->assertViewHas('totalInterns', 2)
        ->assertViewHas('activeToday', 1)
        ->assertViewHas('departmentStats', function ($stats) use ($department) {
            $departmentStat = $stats->firstWhere('id', $department->id);

            return $departmentStat->total_interns === 2
                && $departmentStat->present_today === 1
                && $departmentStat->absent_today === 1;
        })
        ->assertSee('1 Present · 1 Absent');
});
