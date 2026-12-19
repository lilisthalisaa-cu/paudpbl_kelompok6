<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class DailyChecklistGroupingTest extends TestCase
{
    public function test_grouping_key_memisahkan_tanggal_dan_siswa_berbeda(): void
    {
        $records = collect([
            (object) ['date' => '2026-10-15', 'student_id' => 1, 'status' => 'SM'],
            (object) ['date' => '2026-10-15', 'student_id' => 1, 'status' => 'BM'],
            (object) ['date' => '2026-10-15', 'student_id' => 2, 'status' => 'SM'],
            (object) ['date' => '2026-10-16', 'student_id' => 1, 'status' => 'BM'],
        ]);

        $grouped = $records->groupBy(fn ($item) => $item->date . '_' . $item->student_id);

        $this->assertCount(3, $grouped);
        $this->assertCount(2, $grouped['2026-10-15_1']);
        $this->assertCount(1, $grouped['2026-10-15_2']);
        $this->assertCount(1, $grouped['2026-10-16_1']);
    }
}