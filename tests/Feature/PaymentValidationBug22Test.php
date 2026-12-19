<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentValidationBug22Test extends TestCase
{
    use RefreshDatabase;

    private function makeStudent(): Student
    {
        $schoolClass = SchoolClass::create(['name' => 'Kelas A']);

        return Student::create([
            'name' => 'Siswa SPP Uji',
            'nisn' => '1122334455',
            'school_class_id' => $schoolClass->id,
            'is_active' => true,
        ]);
    }

    public function test_prevents_duplicate_negative_invalid_month_and_empty_amount(): void
    {
        /** @var User $admin */
        $admin = User::factory()->create(['role' => 'admin']);
        $student = $this->makeStudent();

        $this->actingAs($admin);

        $basePayload = [
            'student_id' => $student->id,
            'bulan' => 'Desember',
            'jumlah' => 30000,
            'tanggal_bayar' => '2026-12-19',
        ];

        $this->post('/admin/payment/store', $basePayload)
            ->assertRedirect();

        $this->assertDatabaseCount('payments', 1);

        $this->post('/admin/payment/store', $basePayload)
            ->assertSessionHasErrors('bulan');

        $this->assertDatabaseCount('payments', 1);

        $this->post('/admin/payment/store', array_merge($basePayload, [
            'bulan' => 'November',
            'jumlah' => -500,
        ]))->assertSessionHasErrors('jumlah');

        $this->post('/admin/payment/store', array_merge($basePayload, [
            'bulan' => 'Bulan Uji',
            'jumlah' => 30000,
        ]))->assertSessionHasErrors('bulan');

        $this->post('/admin/payment/store', array_merge($basePayload, [
            'bulan' => 'Oktober',
            'jumlah' => null,
        ]))->assertSessionHasErrors('jumlah');

        $this->assertSame(0, Payment::where('bulan', 'Bulan Uji')->count());
        $this->assertSame(0, Payment::where('bulan', 'November')->count());
        $this->assertSame(0, Payment::where('bulan', 'Oktober')->count());
        $this->assertDatabaseCount('payments', 1);
    }
}