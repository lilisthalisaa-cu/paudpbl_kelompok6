<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Teacher;
use App\Models\Student;
use App\Models\SchoolClass;
use App\Models\DailyChecklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

class DailyChecklistTest extends TestCase
{
    use RefreshDatabase;
    
    protected User $user;
    protected Teacher $teacher;
    protected SchoolClass $schoolClass;
    protected Student $student1;
    protected Student $student2;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-10-15 08:00:00');

        // Membuat data kelas
        $this->schoolClass = SchoolClass::create([
            'name' => 'Kelas A',
        ]);

        // Membuat akun guru
        $this->user = User::factory()->create();

        // Menghubungkan akun dengan data guru
        $this->teacher = Teacher::create([
            'user_id' => $this->user->id,
            'school_class_id' => $this->schoolClass->id,
        ]);

        // Membuat data siswa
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

        // Login sebagai guru
        $this->actingAs($this->user);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * TC-CHK-046
     * Menguji apakah sistem menolak penyimpanan checklist
     * jika status salah satu siswa masih kosong.
     */
    public function test_checklist_tidak_dapat_disimpan_jika_status_siswa_kosong(): void
    {
        // Mengirim data checklist melalui request POST ke route penyimpanan.
        $response = $this->post(route('teacher.checklist.store'), [

            // Data checklist yang akan dikirim ke controller.
            'checklists' => [
                0 => [
                    'students' => [

                        // Siswa pertama dikirim dengan status SM (valid).
                        $this->student1->id => [
                            'status' => 'SM',
                        ],

                        // Siswa kedua dikirim dengan status kosong untuk menguji validasi.
                        $this->student2->id => [
                            'status' => '',
                        ],
                    ],
                ],
            ],
        ]);

        // Memastikan sistem mengembalikan error karena ada status siswa yang kosong.
        $response->assertSessionHasErrors();

        // Memastikan tidak ada data checklist yang berhasil disimpan ke database.
        $this->assertDatabaseCount('daily_checklists', 0);
    }

    /**
     * TC-CHK-047
     * Memastikan checklist berhasil disimpan dengan data valid.
     */
    public function test_checklist_berhasil_disimpan_dengan_data_valid(): void
    {
        $response = $this->post(route('teacher.checklist.store'), [
            'checklists' => [
                0 => [
                    'students' => [
                        $this->student1->id => [
                            'status' => 'SM',
                        ],
                        $this->student2->id => [
                            'status' => 'BM',
                        ],
                    ],
                ],
            ],
            'notes' => 'Kegiatan berjalan dengan baik.',
        ]);

        $response->assertRedirect(route('teacher.checklist.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('daily_checklists', [
            'teacher_id' => $this->teacher->id,
            'student_id' => $this->student1->id,
            'school_class_id' => $this->schoolClass->id,
            'date' => '2026-10-15',
            'status' => 'SM',
            'notes' => 'Kegiatan berjalan dengan baik.',
        ]);

        $this->assertDatabaseHas('daily_checklists', [
            'teacher_id' => $this->teacher->id,
            'student_id' => $this->student2->id,
            'school_class_id' => $this->schoolClass->id,
            'date' => '2026-10-15',
            'status' => 'BM',
        ]);
    }

    /**
     * TC-CHK-047
     * Memastikan data checklist yang disimpan ulang diperbarui,
     * bukan membuat data duplikat.
     */
    public function test_checklist_yang_disimpan_ulang_diperbarui(): void
    {
        $payload = [
            'checklists' => [
                0 => [
                    'students' => [
                        $this->student1->id => [
                            'status' => 'SM',
                        ],
                    ],
                ],
            ],
            'notes' => 'Catatan pertama.',
        ];

        $this->post(route('teacher.checklist.store'), $payload);

        $payload['checklists'][0]['students'][$this->student1->id]['status'] = 'BM';
        $payload['notes'] = 'Catatan diperbarui.';

        $this->post(route('teacher.checklist.store'), $payload);

        $this->assertDatabaseCount('daily_checklists', 1);

        $this->assertDatabaseHas('daily_checklists', [
            'student_id' => $this->student1->id,
            'status' => 'BM',
            'notes' => 'Catatan diperbarui.',
        ]);
    }

    /**
     * TC-CHK-048
     * Memastikan daftar checklist yang sudah disimpan dapat ditampilkan.
     */
    public function test_daftar_checklist_berhasil_ditampilkan(): void
    {
        DailyChecklist::create([
            'teacher_id' => $this->teacher->id,
            'student_id' => $this->student1->id,
            'school_class_id' => $this->schoolClass->id,
            'date' => '2026-10-15',
            'theme' => 'Rekreasi',
            'learning_objective' => 'Mengenal lingkungan rekreasi',
            'context' => 'Kegiatan pengamatan',
            'status' => 'SM',
            'notes' => 'Anak mampu mengikuti kegiatan.',
        ]);

        $response = $this->get(route('teacher.checklist.index'));

        $response->assertOk();
        $response->assertViewIs('teacher.checklist.index');
        $response->assertSee('Andi');
    }

    /**
     * TC-CHK-048
     * Memastikan detail checklist dapat ditampilkan.
     */
    public function test_detail_checklist_berhasil_ditampilkan(): void
    {
        $checklist = DailyChecklist::create([
            'teacher_id' => $this->teacher->id,
            'student_id' => $this->student1->id,
            'school_class_id' => $this->schoolClass->id,
            'date' => '2026-10-15',
            'theme' => 'Rekreasi',
            'learning_objective' => 'Mengenal lingkungan rekreasi',
            'context' => 'Kegiatan pengamatan',
            'status' => 'SM',
            'notes' => 'Anak mampu mengikuti kegiatan.',
        ]);

        $response = $this->get(
            route('teacher.checklist.show', $checklist->id)
        );

        $response->assertOk();
        $response->assertViewIs('teacher.checklist.show');
        $response->assertSee('Andi');
        $response->assertSee('Anak mampu mengikuti kegiatan.');
    }

    /**
     * Pengujian tambahan:
     * Memastikan guru tidak dapat melihat checklist milik guru lain.
     */
    public function test_guru_tidak_dapat_melihat_checklist_milik_guru_lain(): void
    {
        $otherUser = User::factory()->create();

        $otherTeacher = Teacher::create([
            'user_id' => $otherUser->id,
            'school_class_id' => $this->schoolClass->id,
        ]);

        $checklist = DailyChecklist::create([
            'teacher_id' => $otherTeacher->id,
            'student_id' => $this->student1->id,
            'school_class_id' => $this->schoolClass->id,
            'date' => '2026-10-15',
            'theme' => 'Rekreasi',
            'learning_objective' => 'Mengenal lingkungan rekreasi',
            'context' => 'Kegiatan pengamatan',
            'status' => 'SM',
            'notes' => 'Catatan guru lain.',
        ]);

        $response = $this->get(
            route('teacher.checklist.show', $checklist->id)
        );

        $response->assertNotFound();
    }
}
