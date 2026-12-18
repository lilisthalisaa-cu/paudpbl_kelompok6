<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SipariIntegrationTest extends TestCase
{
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

    public function test_admin_contact_redirects_to_admin_profile(): void
    {
        /** @var User $admin */
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get('/admin/contact')
            ->assertRedirect('/admin/profile');
    }

    public function test_parent_without_linked_student_can_open_menus_without_500_error(): void
    {
        /** @var User $parent */
        $parent = User::factory()->create(['role' => 'parent']);

        $this->actingAs($parent)->get('/parent/attendance')->assertStatus(200);
        $this->actingAs($parent)->get('/parent/development')->assertStatus(200);
        $this->actingAs($parent)->get('/parent/activity')->assertStatus(200);
    }

    public function test_teacher_without_linked_profile_can_open_activity_and_checklist_menus_without_404_error(): void
    {
        /** @var User $teacher */
        $teacher = User::factory()->create(['role' => 'teacher']);

        $this->actingAs($teacher)->get('/teacher/activity')->assertStatus(200);
        $this->actingAs($teacher)->get('/teacher/activity/create')->assertStatus(200);
        $this->actingAs($teacher)->get('/teacher/checklist')->assertStatus(200);
        $this->actingAs($teacher)->get('/teacher/checklist/create')->assertStatus(200);
    }
}