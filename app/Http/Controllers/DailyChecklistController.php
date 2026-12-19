<?php

namespace App\Http\Controllers;

use App\Models\DailyChecklist;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DailyChecklistController extends Controller
{
    private function teacherData()
    {
        return Teacher::where(
            'user_id',
            Auth::id()
        )->first();
    }

    private function resolveChecklistData($schoolClassId, string $date): array
    {
        $carbonDate = Carbon::parse($date);

        // Tolak akhir pekan (Sabtu = 6, Minggu = 7)
        if ($carbonDate->isWeekend()) {
            return [
                'data' => null,
                'dayNumber' => null,
                'error' => 'Checklist harian hanya dapat diisi pada hari kerja (Senin–Jumat).',
            ];
        }

        // Ambil nomor hari ISO: Senin = 1 ... Jumat = 5
        $dayNumber = $carbonDate->dayOfWeekIso;

        // Ambil nama kelas dari tabel school_classes (bukan hardcode ID 1/2)
        $schoolClass = SchoolClass::find($schoolClassId);

        if (!$schoolClass) {
            return [
                'data' => null,
                'dayNumber' => $dayNumber,
                'error' => 'Kelas guru tidak ditemukan.',
            ];
        }

        $className = strtoupper($schoolClass->name);

        if (str_contains($className, 'B')) {
            $data = $this->checklistKelasB()[$dayNumber] ?? null;
        } else {
            // Default ke materi Kelas A untuk Kelas A atau kelas valid lainnya
            $data = $this->checklistKelasA()[$dayNumber] ?? null;
        }

        if (!$data) {
            return [
                'data' => null,
                'dayNumber' => $dayNumber,
                'error' => 'Materi checklist untuk hari tersebut tidak tersedia.',
            ];
        }

        return [
            'data' => $data,
            'dayNumber' => $dayNumber,
            'error' => null,
        ];
    }

    // Data checklist statis Kelas A berdasarkan Day 1 - Day 5
    private function checklistKelasA()
    {
        return [
            1 => [
                'theme' => 'REKREASI (1)',
                'learning_objectives' => [
                    'Anak mengenal doa sebelum bepergian',
                    'Anak berhitung sederhana jumlah benda/objek di tempat rekreasi (jumlah pohon, hewan).',
                    'Anak percaya diri menceritakan pengalaman rekreasinya',
                    'Anak mencoba aktivitas seni seperti menggambar atau mewarnai tempat rekreasi',
                ],
                'contexts' => [
                    'Mengajak anak membaca doa sebelum bepergian bersama-sama',
                    'Menunjukkan gambar atau mainan hewan dan menyebutkan namanya',
                    'Membacakan buku cerita “Pergi ke Kebun Binatang” dengan gambar menarik',
                    'Anak mewarnai gambar hewan favorit mereka, seperti gajah atau singa',
                ],
            ],

            2 => [
                'theme' => 'REKREASI (1)',
                'learning_objectives' => [
                    'Anak memahami pentingnya menjaga kebersihan di tempat rekreasi',
                    'Anak belajar berbagi kebahagiaan dengan teman',
                    'Anak mengenal berbagai bentuk (lingkaran, persegi, dll) dari benda di tempat rekreasi',
                    'Anak mencoba aktivitas seni seperti menggambar atau mewarnai tempat rekreasi',
                ],
                'contexts' => [
                    'Tanya jawab “Bagaimana cara menjaga taman bermain tetap bersih?”',
                    'Menyanyikan lagu anak-anak tentang bermain, seperti “Naik-naik ke Puncak Gunung”.',
                    'Bermain pura-pura di taman bermain (ayunan, perosotan dari kardus atau kursi).',
                    'Membuat miniatur taman bermain menggunakan kertas atau balok mainan',
                ],
            ],

            3 => [
                'theme' => 'REKREASI (1)',
                'learning_objectives' => [
                    'Anak mampu mengenal tempat rekreasi favoritnya',
                    'Anak mengenal berbagai bentuk (lingkaran, persegi, dll) dari benda di tempat rekreasi',
                    'Anak berhitung sederhana jumlah benda/objek di tempat rekreasi (jumlah pohon, hewan).',
                    'Anak mencoba aktivitas seni seperti menggambar atau mewarnai tempat rekreasi',
                ],
                'contexts' => [
                    'Membacakan cerita “Bermain Pasir di Pantai” sambil menunjuk gambar',
                    'Bermain pasir kering dan basah dalam wadah kecil untuk mengenali teksturnya',
                    'Berhitung benda dalam gambar pantai, seperti jumlah kerang atau pohon kelapa',
                    'Anak mewarnai gambar pemandangan pantai',
                ],
            ],

            4 => [
                'theme' => 'REKREASI (1)',
                'learning_objectives' => [
                    'Anak mampu menyampaikan pendapat tentang tempat yang ingin dikunjungi',
                    'Anak percaya diri menceritakan pengalaman rekreasinya',
                    'Anak mengenal berbagai bentuk (lingkaran, persegi, dll) dari benda di tempat rekreasi',
                    'Anak membuat prakarya sederhana seperti topi atau tiket mainan',
                ],
                'contexts' => [
                    'Bermain peran berbagi mainan atau tempat bermain bersama teman',
                    'Anak bercerita tentang bagian taman kota yang mereka sukai',
                    'Menggunting dan menghias “tiket masuk taman” dari kertas',
                    'Berpura-pura membeli tiket taman dan bermain di dalamnya',
                ],
            ],

            5 => [
                'theme' => 'REKREASI (1)',
                'learning_objectives' => [
                    'Anak belajar berbagi kebahagiaan dengan teman',
                    'Anak mengenal berbagai bentuk (lingkaran, persegi, dll) dari benda di tempat rekreasi',
                    'Anak berhitung sederhana jumlah benda/objek di tempat rekreasi (jumlah pohon, hewan).',
                    'Anak mencoba aktivitas seni seperti menggambar atau mewarnai tempat rekreasi',
                ],
                'contexts' => [
                    'Mengajarkan aturan bermain di playground, seperti tidak berebut mainan',
                    'Mengenali bentuk-bentuk (lingkaran, kotak) dari mainan di playground',
                    'Anak menyusun kalimat sederhana, contohnya “Aku suka bermain perosotan.”',
                    'Bermain pura” playground menggunakan benda di sekitar (kursi untuk perosotan/terowongan).',
                ],
            ],
        ];
    }

    private function checklistKelasB()
    {
        return [
            1 => [
                'theme' => 'REKREASI (1)',
                'learning_objectives' => [
                    'Anak mengenal doa sebelum bepergian',
                    'Anak berhitung sederhana jumlah benda/objek di tempat rekreasi (jumlah pohon, hewan).',
                    'Anak percaya diri menceritakan pengalaman rekreasinya',
                    'Anak mencoba aktivitas seni seperti menggambar atau mewarnai tempat rekreasi',
                ],
                'contexts' => [
                    'Mengajak anak membaca doa sebelum bepergian bersama-sama',
                    'Menunjukkan gambar atau mainan hewan dan menyebutkan namanya',
                    'Membacakan buku cerita “Pergi ke Kebun Binatang” dengan gambar menarik',
                    'Anak mewarnai gambar hewan favorit mereka, seperti gajah atau singa',
                ],
            ],

            2 => [
                'theme' => 'REKREASI (1)',
                'learning_objectives' => [
                    'Anak memahami pentingnya menjaga kebersihan di tempat rekreasi',
                    'Anak belajar berbagi kebahagiaan dengan teman',
                    'Anak mengenal berbagai bentuk (lingkaran, persegi, dll) dari benda di tempat rekreasi',
                    'Anak mencoba aktivitas seni seperti menggambar atau mewarnai tempat rekreasi',
                ],
                'contexts' => [
                    'Tanya jawab “Bagaimana cara menjaga taman bermain tetap bersih?”',
                    'Menyanyikan lagu anak-anak tentang bermain, seperti “Naik-naik ke Puncak Gunung”.',
                    'Bermain pura-pura di taman bermain (ayunan, perosotan dari kardus atau kursi).',
                    'Membuat miniatur taman bermain menggunakan kertas atau balok mainan',
                ],
            ],

            3 => [
                'theme' => 'REKREASI (1)',
                'learning_objectives' => [
                    'Anak mampu mengenal tempat rekreasi favoritnya',
                    'Anak mengenal berbagai bentuk (lingkaran, persegi, dll) dari benda di tempat rekreasi',
                    'Anak berhitung sederhana jumlah benda/objek di tempat rekreasi (jumlah pohon, hewan).',
                    'Anak mencoba aktivitas seni seperti menggambar atau mewarnai tempat rekreasi',
                ],
                'contexts' => [
                    'Membacakan cerita “Bermain Pasir di Pantai” sambil menunjuk gambar',
                    'Bermain pasir kering dan basah dalam wadah kecil untuk mengenali teksturnya',
                    'Berhitung benda dalam gambar pantai, seperti jumlah kerang atau pohon kelapa',
                    'Anak mewarnai gambar pemandangan pantai',
                ],
            ],

            4 => [
                'theme' => 'REKREASI (1)',
                'learning_objectives' => [
                    'Anak mampu menyampaikan pendapat tentang tempat yang ingin dikunjungi',
                    'Anak percaya diri menceritakan pengalaman rekreasinya',
                    'Anak mengenal berbagai bentuk (lingkaran, persegi, dll) dari benda di tempat rekreasi',
                    'Anak membuat prakarya sederhana seperti topi atau tiket mainan',
                ],
                'contexts' => [
                    'Bermain peran berbagi mainan atau tempat bermain bersama teman',
                    'Anak bercerita tentang bagian taman kota yang mereka sukai',
                    'Menggunting dan menghias “tiket masuk taman” dari kertas',
                    'Berpura-pura membeli tiket taman dan bermain di dalamnya',
                ],
            ],

            5 => [
                'theme' => 'REKREASI (1)',
                'learning_objectives' => [
                    'Anak belajar berbagi kebahagiaan dengan teman',
                    'Anak mengenal berbagai bentuk (lingkaran, persegi, dll) dari benda di tempat rekreasi',
                    'Anak berhitung sederhana jumlah benda/objek di tempat rekreasi (jumlah pohon, hewan).',
                    'Anak mencoba aktivitas seni seperti menggambar atau mewarnai tempat rekreasi',
                ],
                'contexts' => [
                    'Mengajarkan aturan bermain di playground, seperti tidak berebut mainan',
                    'Mengenali bentuk-bentuk (lingkaran, kotak) dari mainan di playground',
                    'Anak menyusun kalimat sederhana, contohnya “Aku suka bermain perosotan.”',
                    'Bermain pura” playground menggunakan benda di sekitar (kursi untuk perosotan/terowongan).',
                ],
            ],
        ];
    }

    public function index(Request $request)
    {
        $teacher = $this->teacherData();

        if (!$teacher) {
            return view('teacher.checklist.index', [
                'teacher' => null,
                'students' => collect(),
                'checklists' => collect(),
            ]);
        }

        $students = Student::where('school_class_id', $teacher->school_class_id)
            ->orderBy('name')
            ->get();

        $rawChecklists = DailyChecklist::with('student')
            ->where('teacher_id', $teacher->id)
            ->when($request->date, function ($query) use ($request) {
                $query->whereDate('date', $request->date);
            })
            ->when($request->theme, function ($query) use ($request) {
                $query->where('theme', 'like', '%' . $request->theme . '%');
            })
            ->when($request->student, function ($query) use ($request) {
                $query->whereHas('student', function ($studentQuery) use ($request) {
                    $studentQuery->where('name', 'like', '%' . $request->student . '%');
                });
            })
            ->orderByDesc('date')
            ->orderBy('student_id')
            ->orderBy('id')
            ->get();

        // Kelompokkan per tanggal + siswa agar 1 siswa = 1 baris
        $checklists = $rawChecklists
            ->groupBy(function ($item) {
                return $item->date . '_' . $item->student_id;
            })
            ->values();

        return view(
            'teacher.checklist.index',
            compact('teacher', 'students', 'checklists')
        );
    }

    public function create(Request $request)
    {
        $teacher = $this->teacherData();
        $today = $request->input('date', now()->toDateString());

        if (!$teacher) {
            return view('teacher.checklist.create', [
                'teacher' => null,
                'students' => collect(),
                'checklistData' => null,
                'today' => $today,
                'scheduleError' => 'Data profil guru belum tertaut pada akun ini.',
            ]);
        }

        $students = Student::where(
            'school_class_id',
            $teacher->school_class_id
        )
            ->orderBy('name')
            ->get();

        $resolved = $this->resolveChecklistData($teacher->school_class_id, $today);
        $checklistData = $resolved['data'];
        $scheduleError = $resolved['error'];

        return view(
            'teacher.checklist.create',
            compact(
                'teacher',
                'students',
                'checklistData',
                'today',
                'scheduleError'
            )
        );
    }

    public function store(Request $request)
    {
        $teacher = $this->teacherData();

        if (!$teacher) {
            return redirect()
                ->route('teacher.dashboard')
                ->with('error', 'Data profil guru belum tertaut pada akun ini.');
        }

        // Ambil tanggal dari input form atau hari ini
        $today = $request->input('date', now()->toDateString());

        $resolved = $this->resolveChecklistData($teacher->school_class_id, $today);

        if ($resolved['error'] !== null) {
            return back()
                ->withInput()
                ->with('error', $resolved['error']);
        }

        $checklistData = $resolved['data'];
        $expectedObjectives = $checklistData['learning_objectives'];
        $expectedStudents = Student::where('school_class_id', $teacher->school_class_id)
            ->orderBy('name')
            ->get();

        if ($expectedStudents->isEmpty()) {
            return back()
                ->withInput()
                ->with('error', 'Tidak ada siswa aktif di kelas ini.');
        }

        $request->validate([
            'checklists' => ['required', 'array'],
            'checklists.*.student_id' => ['required', 'integer'],
            'checklists.*.objectives' => ['required', 'array'],
            'checklists.*.objectives.*.learning_objective' => ['required', 'string'],
            'checklists.*.objectives.*.context' => ['nullable', 'string'],
            'checklists.*.objectives.*.status' => ['required', 'in:SM,BM'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        // Validasi kelengkapan seluruh kombinasi siswa & tujuan pembelajaran
        $submittedByStudent = collect($request->input('checklists'))
            ->keyBy(fn ($item) => (int) ($item['student_id'] ?? 0));

        $missingErrors = [];

        foreach ($expectedStudents as $student) {
            $studentPayload = $submittedByStudent->get($student->id);

            if (!$studentPayload || empty($studentPayload['objectives'])) {
                $missingErrors[] = "Checklist untuk siswa {$student->name} belum lengkap.";
                continue;
            }

            $submittedObjectives = collect($studentPayload['objectives'])
                ->keyBy('learning_objective');

            foreach ($expectedObjectives as $objectiveText) {
                $obj = $submittedObjectives->get($objectiveText);

                if (!$obj || empty($obj['status']) || !in_array($obj['status'], ['SM', 'BM'], true)) {
                    $missingErrors[] = "Status perkembangan untuk siswa {$student->name} pada tujuan \"{$objectiveText}\" wajib diisi (SM/BM).";
                }
            }
        }

        if (!empty($missingErrors)) {
            throw ValidationException::withMessages([
                'checklists' => $missingErrors,
            ]);
        }

        $theme = $checklistData['theme'];
        $notes = $request->input('notes');

        DB::transaction(function () use (
            $expectedStudents,
            $submittedByStudent,
            $expectedObjectives,
            $checklistData,
            $teacher,
            $today,
            $theme,
            $notes
        ) {
            foreach ($expectedStudents as $student) {
                $studentPayload = $submittedByStudent->get($student->id);
                $submittedObjectives = collect($studentPayload['objectives'])
                    ->keyBy('learning_objective');

                foreach ($expectedObjectives as $index => $objectiveText) {
                    $objectiveData = $submittedObjectives->get($objectiveText);
                    $context = $checklistData['contexts'][$index] ?? ($objectiveData['context'] ?? null);

                    DailyChecklist::updateOrCreate(
                        [
                            'teacher_id' => $teacher->id,
                            'student_id' => $student->id,
                            'school_class_id' => $teacher->school_class_id,
                            'date' => $today,
                            'learning_objective' => $objectiveText,
                        ],
                        [
                            'theme' => $theme,
                            'context' => $context,
                            'observation' => null,
                            'status' => $objectiveData['status'],
                            'notes' => $notes,
                        ]
                    );
                }
            }
        });

        return redirect()
            ->route('teacher.checklist.index')
            ->with(
                'success',
                'Checklist harian berhasil disimpan.'
            );
    }


    public function show($id)
    {
        $teacher = $this->teacherData();

        if (!$teacher) {
            return redirect()
                ->route('teacher.dashboard')
                ->with('error', 'Data profil guru belum tertaut pada akun ini.');
        }

        // Ambil satu data sebagai acuan tanggal dan kelas
        $firstChecklist = DailyChecklist::where(
            'teacher_id',
            $teacher->id
        )->findOrFail($id);

        // Ambil seluruh checklist pada tanggal dan kelas yang sama
        $checklists = DailyChecklist::with([
            'student',
            'teacher',
            'schoolClass'
        ])
            ->where(
                'teacher_id',
                $teacher->id
            )
            ->whereDate(
                'date',
                $firstChecklist->date
            )
            ->where(
                'school_class_id',
                $firstChecklist->school_class_id
            )
            ->orderBy('id')
            ->get();

        // Ambil seluruh siswa pada kelas tersebut
        $students = Student::where(
            'school_class_id',
            $firstChecklist->school_class_id
        )
            ->orderBy('name')
            ->get();

        // Kelompokkan berdasarkan tujuan pembelajaran
        $objectives = $checklists->groupBy('learning_objective');

        return view(
            'teacher.checklist.show',
            compact(
                'teacher',
                'firstChecklist',
                'checklists',
                'students',
                'objectives'
            )
        )->with('checklist', $firstChecklist);
    }
}