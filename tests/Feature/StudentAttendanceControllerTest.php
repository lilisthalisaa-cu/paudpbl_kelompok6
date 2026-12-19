<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Teacher;
use App\Models\Student;
use App\Models\SchoolClass;
use Illuminate\Foundation\Testing\RefreshDatabase;

class StudentAttendanceControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $teacher;
    protected $schoolClass;

    protected function setUp(): void
    {
        parent::setUp();

        // Membuat kelas
        $this->schoolClass = SchoolClass::create([
            'name' => 'Kelas A',
        ]);

        // Membuat akun guru
        $user = User::factory()->create([
            'role' => 'teacher',
        ]);

        // Menghubungkan akun guru dengan kelas
        $this->teacher = Teacher::create([
            'user_id' => $user->id,
            'school_class_id' => $this->schoolClass->id,
        ]);

        // Simulasi guru login
        $this->actingAs($user);
    }

    // TC-ATS-025: Guru Mengisi Presensi Siswa per Bulan
    public function test_teacher_can_save_monthly_student_attendance(): void
    {
        // Data status presensi bulan Mei 2026
        $statuses = [
            'HADIR' => '2026-05-15',
            'IZIN'  => '2026-05-16',
            'SAKIT' => '2026-05-17',
            'ALPA'  => '2026-05-18',
        ];

        $attendances = [];
        $students = [];

        // Membuat siswa dan data presensi
        foreach ($statuses as $status => $date) {
            $student = Student::create([
                'name' => 'Siswa ' . $status,
                'school_class_id' => $this->schoolClass->id,
            ]);

            $students[$status] = $student;

            $attendances[$student->id][$date] = [
                'status' => $status,
                'note' => null,
            ];
        }

        // Langkah 1: Guru membuka halaman presensi
        $pageResponse = $this->get(
            route('teacher.student_attendance.bulk_create')
        );

        $pageResponse->assertStatus(200);

        // Langkah 2-4: Guru mengisi dan menyimpan presensi
        $response = $this->post(
            route('teacher.student_attendance.bulk_store'),
            [
                'attendances' => $attendances,
            ]
        );

        $response->assertRedirect();

        // Langkah 5: Memeriksa data presensi yang tersimpan
        foreach ($statuses as $status => $date) {
            $this->assertDatabaseHas('student_attendances', [
                'student_id' => $students[$status]->id,
                'date' => $date,
                'status' => $status,
            ]);
        }
    }

    // TC-ATS-026: Guru Menyimpan Presensi Siswa yang Belum Lengkap
    public function test_system_rejects_incomplete_student_attendance(): void
    {
        // Membuat siswa untuk pengujian
        $student = Student::create([
            'name' => 'Alya Putri',
            'school_class_id' => $this->schoolClass->id,
        ]);

        // Mengirim data presensi dengan status kosong
        $response = $this->from(
            route('teacher.student_attendance.bulk_create')
        )->post(
            route('teacher.student_attendance.bulk_store'),
            [
                'attendances' => [
                    $student->id => [
                        '2026-05-15' => [
                            'status' => '',
                            'note' => null,
                        ],
                    ],
                ],
            ]
        );

        // Memastikan sistem mengembalikan guru ke halaman sebelumnya
        $response->assertRedirect();

        // Memastikan validasi status muncul
        $response->assertSessionHasErrors();

        // Memastikan presensi tidak tersimpan
        $this->assertDatabaseMissing('student_attendances', [
            'student_id' => $student->id,
            'date' => '2026-05-15',
        ]);
    }
}
