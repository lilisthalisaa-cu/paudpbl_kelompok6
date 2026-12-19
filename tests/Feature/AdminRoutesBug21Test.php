<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminRoutesBug21Test extends TestCase
{
    use RefreshDatabase;

    public function test_retired_and_unsupported_admin_routes_do_not_return_500(): void
    {
        /** @var User $admin */
        $admin = User::factory()->create(['role' => 'admin']);

        $schoolClass = SchoolClass::create(['name' => 'Kelas A']);
        $teacherUser = User::factory()->create(['role' => 'teacher']);
        $teacher = Teacher::create(['user_id' => $teacherUser->id]);
        $student = Student::create([
            'name' => 'Siswa Uji',
            'nisn' => '9988776655',
            'school_class_id' => $schoolClass->id,
            'is_active' => true,
        ]);

        $profileId = 1;
        if (class_exists(Profile::class)) {
            $profileTable = (new Profile())->getTable();
            $payload = [];

            foreach (['name', 'title', 'school_name'] as $column) {
                if (Schema::hasColumn($profileTable, $column)) {
                    $payload[$column] = 'PAUD Roudlotul Ilmi';
                    break;
                }
            }

            foreach (['description', 'content', 'body', 'address'] as $column) {
                if (Schema::hasColumn($profileTable, $column)) {
                    $payload[$column] = 'Profil singkat PAUD Roudlotul Ilmi.';
                }
            }

            $profile = Profile::create($payload);
            $profileId = $profile->id;
        }

        $this->actingAs($admin);

        foreach ([
            '/admin/konten',
            '/admin/konten/create',
            '/admin/konten/edit',
            '/admin/contact/create',
            '/admin/students/' . $student->id,
            '/admin/teachers/' . $teacher->id,
            '/admin/profile/' . $profileId,
        ] as $uri) {
            $response = $this->get($uri);
            $this->assertContains(
                $response->status(),
                [404, 405],
                "Expected 404/405 for {$uri}, got {$response->status()}"
            );
        }
    }
}