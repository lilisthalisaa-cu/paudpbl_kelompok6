<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use Illuminate\Http\Request;

class SchoolClassController extends Controller
{
    public function index()
    {
        $classes = SchoolClass::withCount(['teachers', 'students'])
            ->orderBy('name')
            ->get();

        return view('admin.classes.index', compact('classes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:school_classes,name'],
        ]);

        SchoolClass::firstOrCreate(['name' => trim($validated['name'])]);

        return redirect()
            ->route('admin.classes.index')
            ->with('success', 'Kelas berhasil ditambahkan.');
    }

    public function destroy(SchoolClass $schoolClass)
    {
        if ($schoolClass->teachers()->exists() || $schoolClass->students()->exists()) {
            return redirect()
                ->route('admin.classes.index')
                ->with('error', 'Kelas tidak dapat dihapus karena masih digunakan guru atau siswa.');
        }

        $schoolClass->delete();

        return redirect()
            ->route('admin.classes.index')
            ->with('success', 'Kelas berhasil dihapus.');
    }
}