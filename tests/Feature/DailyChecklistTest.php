<?php

namespace Tests\Feature;

use App\Models\DailyChecklist;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DailyChecklistTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Teacher $teacher;
    protected SchoolClass $schoolClass;
    protected Student $student1;
    protected Student $student2;

    /** @var array<int, array{learning_objective: string, context: string}> */
    protected array $thursdayObjectives = [
        [
            'learning_objective' => 'Anak mampu menyampaikan pendapat tentang tempat yang ingin dikunjungi',
            'context' => 'Bermain peran berbagi mainan atau tempat bermain bersama teman',
        ],
        [
            'learning_objective' => 'Anak percaya diri menceritakan pengalaman rekreasinya',
            'context' => 'Anak bercerita tentang bagian taman kota yang mereka sukai',
        ],
        [
            'learning_objective' => 'Anak mengenal berbagai bentuk (lingkaran, persegi, dll) dari benda di tempat rekreasi',
            'context' => 'Menggunting dan menghias “tiket masuk taman” dari kertas',
        ],
        [
            'learning_objective' => 'Anak membuat prakarya sederhana seperti topi atau tiket mainan',
            'context' => 'Berpura-pura membeli tiket taman dan bermain di dalamnya',
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        // 2026-10-15 adalah Kamis (hari kerja ISO 4)
        Carbon::setTestNow('2026-10-15 08:00:00');

        $this->schoolClass = SchoolClass::create([
            'name' => 'Kelas A',
        ]);

        $this->user = User::factory()->create([
            'role' => 'teacher',
        ]);

        $this->teacher = Teacher::create([
            'user_id' => $this->user->id,
            'school_class_id' => $this->schoolClass->id,
        ]);

        $this->student1 = Student::create([
            'name' => 'Andi',
            'school_class_id' => $this->schoolClass->id,
            'is_active' => true,
        ]);

        $this->student2 = Student::create([
            'name' => 'Budi',
            'school_class_id' => $this->schoolClass->id,
            'is_active' => true,
        ]);

        $this->actingAs($this->user);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function buildObjectivesPayload(string $status): array
    {
        return array_map(
            fn (array $item) => [
                'learning_objective' => $item['learning_objective'],
                'context' => $item['context'],
                'status' => $status,
            ],
            $this->thursdayObjectives
        );
    }

    public function test_checklist_tidak_dapat_disimpan_jika_status_siswa_kosong(): void
    {
        $student2Objectives = $this->buildObjectivesPayload('SM');
        $student2Objectives[0]['status'] = '';

        $response = $this->post(route('teacher.checklist.store'), [
            'date' => '2026-10-15',
            'checklists' => [
                [
                    'student_id' => $this->student1->id,
                    'objectives' => $this->buildObjectivesPayload('SM'),
                ],
                [
                    'student_id' => $this->student2->id,
                    'objectives' => $student2Objectives,
                ],
            ],
        ]);

        $response->assertSessionHasErrors();
        $this->assertDatabaseCount('daily_checklists', 0);
    }

    public function test_checklist_berhasil_disimpan_dengan_data_valid(): void
    {
        $response = $this->post(route('teacher.checklist.store'), [
            'date' => '2026-10-15',
            'theme' => 'REKREASI (1)',
            'notes' => 'Kegiatan berjalan dengan baik.',
            'checklists' => [
                [
                    'student_id' => $this->student1->id,
                    'objectives' => $this->buildObjectivesPayload('SM'),
                ],
                [
                    'student_id' => $this->student2->id,
                    'objectives' => $this->buildObjectivesPayload('BM'),
                ],
            ],
        ]);

        $response->assertRedirect(route('teacher.checklist.index'));
        $response->assertSessionHas('success');

        $firstObjective = $this->thursdayObjectives[0]['learning_objective'];

        $this->assertDatabaseHas('daily_checklists', [
            'teacher_id' => $this->teacher->id,
            'student_id' => $this->student1->id,
            'school_class_id' => $this->schoolClass->id,
            'date' => '2026-10-15',
            'learning_objective' => $firstObjective,
            'status' => 'SM',
            'notes' => 'Kegiatan berjalan dengan baik.',
        ]);

        $this->assertDatabaseHas('daily_checklists', [
            'teacher_id' => $this->teacher->id,
            'student_id' => $this->student2->id,
            'school_class_id' => $this->schoolClass->id,
            'date' => '2026-10-15',
            'learning_objective' => $firstObjective,
            'status' => 'BM',
        ]);
    }

    public function test_checklist_yang_disimpan_ulang_diperbarui(): void
    {
        $payload = [
            'date' => '2026-10-15',
            'theme' => 'REKREASI (1)',
            'notes' => 'Catatan pertama.',
            'checklists' => [
                [
                    'student_id' => $this->student1->id,
                    'objectives' => $this->buildObjectivesPayload('SM'),
                ],
                [
                    'student_id' => $this->student2->id,
                    'objectives' => $this->buildObjectivesPayload('SM'),
                ],
            ],
        ];

        $this->post(route('teacher.checklist.store'), $payload)
            ->assertRedirect(route('teacher.checklist.index'))
            ->assertSessionHasNoErrors();

        $payload['checklists'][0]['objectives'][0]['status'] = 'BM';
        $payload['notes'] = 'Catatan diperbarui.';

        $this->post(route('teacher.checklist.store'), $payload)
            ->assertRedirect(route('teacher.checklist.index'))
            ->assertSessionHasNoErrors();

        $expectedCount = count($this->thursdayObjectives) * 2;
        $this->assertDatabaseCount('daily_checklists', $expectedCount);

        $this->assertDatabaseHas('daily_checklists', [
            'student_id' => $this->student1->id,
            'date' => '2026-10-15',
            'learning_objective' => $this->thursdayObjectives[0]['learning_objective'],
            'status' => 'BM',
            'notes' => 'Catatan diperbarui.',
        ]);
    }

    public function test_daftar_checklist_berhasil_ditampilkan(): void
    {
        DailyChecklist::create([
            'teacher_id' => $this->teacher->id,
            'student_id' => $this->student1->id,
            'school_class_id' => $this->schoolClass->id,
            'date' => '2026-10-15',
            'theme' => 'REKREASI (1)',
            'learning_objective' => 'Anak mengenal doa sebelum bepergian',
            'context' => 'Mengajak anak membaca doa sebelum bepergian bersama-sama',
            'status' => 'SM',
            'notes' => 'Anak mampu mengikuti kegiatan.',
        ]);

        $response = $this->get(route('teacher.checklist.index'));

        $response->assertOk();
        $response->assertViewIs('teacher.checklist.index');
        $response->assertSee('Andi');
    }

    public function test_detail_checklist_berhasil_ditampilkan(): void
    {
        $checklist = DailyChecklist::create([
            'teacher_id' => $this->teacher->id,
            'student_id' => $this->student1->id,
            'school_class_id' => $this->schoolClass->id,
            'date' => '2026-10-15',
            'theme' => 'REKREASI (1)',
            'learning_objective' => 'Anak mengenal doa sebelum bepergian',
            'context' => 'Mengajak anak membaca doa sebelum bepergian bersama-sama',
            'status' => 'SM',
            'notes' => 'Anak mampu mengikuti kegiatan.',
        ]);

        $response = $this->get(route('teacher.checklist.show', $checklist->id));

        $response->assertOk();
        $response->assertViewIs('teacher.checklist.show');
        $response->assertSee('Andi');
        $response->assertSee('Anak mampu mengikuti kegiatan.');
    }

    public function test_guru_tidak_dapat_melihat_checklist_milik_guru_lain(): void
    {
        $otherUser = User::factory()->create([
            'role' => 'teacher',
        ]);

        $otherTeacher = Teacher::create([
            'user_id' => $otherUser->id,
            'school_class_id' => $this->schoolClass->id,
        ]);

        $checklist = DailyChecklist::create([
            'teacher_id' => $otherTeacher->id,
            'student_id' => $this->student1->id,
            'school_class_id' => $this->schoolClass->id,
            'date' => '2026-10-15',
            'theme' => 'REKREASI (1)',
            'learning_objective' => 'Anak mengenal doa sebelum bepergian',
            'context' => 'Mengajak anak membaca doa sebelum bepergian bersama-sama',
            'status' => 'SM',
            'notes' => 'Catatan guru lain.',
        ]);

        $response = $this->get(route('teacher.checklist.show', $checklist->id));

        $response->assertNotFound();
    }
}