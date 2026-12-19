<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ParentProfileApiAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_scope_prevents_accessing_other_family_student_profile(): void
    {
        $schoolClass = SchoolClass::create(['name' => 'Kelas A']);

        /** @var User $parentA */
        $parentA = User::factory()->create(['role' => 'parent']);

        /** @var User $parentB */
        $parentB = User::factory()->create(['role' => 'parent']);

        $studentA = Student::create([
            'name' => 'Anak Keluarga A',
            'nisn' => '5556667771',
            'school_class_id' => $schoolClass->id,
            'parent_id' => $parentA->id,
            'is_active' => true,
        ]);

        Sanctum::actingAs($parentA);

        $this->getJson('/api/parent/profile?nisn=' . $studentA->nisn)
            ->assertOk()
            ->assertJsonPath('data.id', $studentA->id)
            ->assertJsonPath('data.name', 'Anak Keluarga A');

        Sanctum::actingAs($parentB);

        $this->getJson('/api/parent/profile?nisn=' . $studentA->nisn)
            ->assertStatus(404)
            ->assertJsonPath('data', null);

        $this->getJson('/api/parent/profile?student_id=' . $studentA->id)
            ->assertStatus(404)
            ->assertJsonPath('data', null);
    }
}