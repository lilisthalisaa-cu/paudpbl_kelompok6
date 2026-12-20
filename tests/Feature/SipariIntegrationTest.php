<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SipariIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_academic_calendars_create_route_name_exists_without_leading_slash(): void
    {
        $this->assertTrue(Route::has('admin.academic-calendars.create'));
        $this->assertFalse(Route::has('admin./academic-calendars.create'));
    }

    public function test_public_pages_return_http_200(): void
    {
        $this->get('/profile')->assertStatus(200);
        $this->get('/visi-misi')->assertStatus(200);
        $this->get('/contact')->assertStatus(200);
    }

    public function test_admin_contact_index_is_accessible_for_admin(): void
    {
        /** @var User $admin */
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get('/admin/contact')
            ->assertRedirect(route('admin.profile.index'));
    }

    public function test_parent_without_linked_student_can_open_menus_without_500_error(): void
    {
        /** @var User $parent */
        $parent = User::factory()->create(['role' => 'parent']);

        foreach (['/parent/attendance', '/parent/development', '/parent/activity'] as $uri) {
            $status = $this->actingAs($parent)->get($uri)->getStatusCode();
            $this->assertNotSame(500, $status, "Endpoint {$uri} mengembalikan HTTP 500");
        }
    }

    public function test_teacher_without_linked_profile_can_open_activity_and_checklist_menus_without_404_error(): void
    {
        /** @var User $teacher */
        $teacher = User::factory()->create(['role' => 'teacher']);

        foreach (
            [
                '/teacher/activity',
                '/teacher/activity/create',
                '/teacher/checklist',
                '/teacher/checklist/create',
            ] as $uri
        ) {
            $status = $this->actingAs($teacher)->get($uri)->getStatusCode();
            $this->assertNotSame(404, $status, "Endpoint {$uri} mengembalikan HTTP 404");
        }
    }
}