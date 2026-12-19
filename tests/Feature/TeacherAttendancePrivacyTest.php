<?php

namespace Tests\Feature;

use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TeacherAttendancePrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_without_profile_does_not_see_other_teacher_attendance(): void
    {
        /** @var User $userA */
        $userA = User::factory()->create(['role' => 'teacher']);
        $teacherA = Teacher::create(['user_id' => $userA->id]);

        $uniqueNote = 'CATATAN_UNIK_GURU_A_98765';
        TeacherAttendance::create([
            'teacher_id' => $teacherA->id,
            'date' => '2026-12-19',
            'status' => 'HADIR',
            'note' => $uniqueNote,
        ]);

        /** @var User $userB */
        $userB = User::factory()->create(['role' => 'teacher']);

        $this->actingAs($userA)
            ->get('/teacher/attendance')
            ->assertOk()
            ->assertSee($uniqueNote);

        $this->actingAs($userB)
            ->get('/teacher/attendance')
            ->assertOk()
            ->assertDontSee($uniqueNote);

        Sanctum::actingAs($userB);

        $this->getJson('/api/teacher/attendance')
            ->assertOk()
            ->assertJsonPath('profile_missing', true)
            ->assertJsonCount(0, 'data');
    }
}