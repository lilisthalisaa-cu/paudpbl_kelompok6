<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentAttendanceApiAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_receives_401_and_parent_receives_403_before_validation(): void
    {
        $this->getJson('/api/student/attendance')->assertStatus(401);
        $this->postJson('/api/student/attendance', [])->assertStatus(401);

        /** @var User $parent */
        $parent = User::factory()->create(['role' => 'parent']);
        Sanctum::actingAs($parent);

        $this->getJson('/api/student/attendance')->assertStatus(403);
        $this->postJson('/api/student/attendance', [])->assertStatus(403);
        $this->assertDatabaseCount('student_attendances', 0);
    }

    public function test_teacher_scope_is_restricted_to_assigned_class_and_admin_can_access_all(): void
    {
        $classA = SchoolClass::create(['name' => 'Kelas A']);
        $classB = SchoolClass::create(['name' => 'Kelas B']);

        $studentA = Student::create([
            'name' => 'Siswa A',
            'nisn' => '1111111111',
            'school_class_id' => $classA->id,
        ]);

        $studentB = Student::create([
            'name' => 'Siswa B',
            'nisn' => '2222222222',
            'school_class_id' => $classB->id,
        ]);

        StudentAttendance::create([
            'student_id' => $studentA->id,
            'date' => '2026-12-19',
            'status' => 'hadir',
        ]);

        StudentAttendance::create([
            'student_id' => $studentB->id,
            'date' => '2026-12-19',
            'status' => 'hadir',
        ]);

        /** @var User $teacherUser */
        $teacherUser = User::factory()->create(['role' => 'teacher']);
        Teacher::create([
            'user_id' => $teacherUser->id,
            'school_class_id' => $classA->id,
        ]);

        Sanctum::actingAs($teacherUser);

        $this->getJson('/api/student/attendance')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->postJson('/api/student/attendance', [
            'student_id' => $studentB->id,
            'date' => '2026-12-20',
            'status' => 'hadir',
        ])->assertStatus(403);

        $this->postJson('/api/student/attendance', [
            'student_id' => $studentA->id,
            'date' => '2026-12-20',
            'status' => 'hadir',
        ])->assertStatus(201);

        /** @var User $adminUser */
        $adminUser = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($adminUser);

        $this->getJson('/api/student/attendance')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }
}