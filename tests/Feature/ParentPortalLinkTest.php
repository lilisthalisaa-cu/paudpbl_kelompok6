<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParentPortalLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_sees_linked_student_even_when_username_differs_from_nisn(): void
    {
        $classA = SchoolClass::create(['name' => 'Kelas A']);

        /** @var User $parent */
        $parent = User::factory()->create([
            'role' => 'parent',
            'username' => 'ortu_beda_nisn',
        ]);

        /** @var User $otherParent */
        $otherParent = User::factory()->create([
            'role' => 'parent',
            'username' => 'ortu_lain',
        ]);

        $child1 = Student::create([
            'name' => 'Siswa Uji Alfa',
            'nisn' => '9998887771',
            'school_class_id' => $classA->id,
            'parent_id' => $parent->id,
            'is_active' => true,
        ]);

        $child2 = Student::create([
            'name' => 'Siswa Uji Beta',
            'nisn' => '9998887772',
            'school_class_id' => $classA->id,
            'parent_id' => $parent->id,
            'is_active' => true,
        ]);

        $foreignChild = Student::create([
            'name' => 'Siswa Orang Lain',
            'nisn' => '9998887779',
            'school_class_id' => $classA->id,
            'parent_id' => $otherParent->id,
            'is_active' => true,
        ]);

        $this->actingAs($parent)
            ->get('/parent/student')
            ->assertOk()
            ->assertSee('Siswa Uji Alfa');

        $this->actingAs($parent)
            ->get('/parent/student?student_id=' . $child2->id)
            ->assertOk()
            ->assertSee('Siswa Uji Beta');

        $this->actingAs($parent)
            ->get('/parent/student?student_id=' . $foreignChild->id)
            ->assertOk()
            ->assertDontSee('Siswa Orang Lain');

        $this->actingAs($parent)->get('/parent/activity')->assertOk();
        $this->actingAs($parent)->get('/parent/attendance')->assertOk();
        $this->actingAs($parent)->get('/parent/development')->assertOk();
        $this->actingAs($parent)->get('/parent/payment')->assertOk();

        $this->assertNotNull($child1->id);
    }
}