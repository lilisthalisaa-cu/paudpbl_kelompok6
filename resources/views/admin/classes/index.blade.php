@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Kelola Kelas</h4>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <form action="{{ route('admin.classes.store') }}" method="POST" class="card card-body mb-4">
        @csrf
        <div class="row g-2">
            <div class="col-md-4">
                <input
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    class="form-control"
                    placeholder="Nama kelas (mis. Kelas A)"
                    required
                >
            </div>
            <div class="col-md-3">
                <input
                    type="text"
                    name="level"
                    value="{{ old('level', 'PAUD') }}"
                    class="form-control"
                    placeholder="Jenjang (mis. PAUD)"
                >
            </div>
            <div class="col-md-3">
                <input
                    type="text"
                    name="description"
                    value="{{ old('description') }}"
                    class="form-control"
                    placeholder="Deskripsi (opsional)"
                >
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-primary">Tambah Kelas</button>
            </div>
        </div>
        @error('name')
            <div class="text-danger small mt-2">{{ $message }}</div>
        @enderror
    </form>

    <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead>
                <tr>
                    <th>Nama Kelas</th>
                    <th>Jenjang</th>
                    <th>Deskripsi</th>
                    <th>Jumlah Guru</th>
                    <th>Jumlah Siswa</th>
                    <th style="width: 110px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($classes as $class)
                    <tr>
                        <td>{{ $class->name }}</td>
                        <td>{{ $class->level ?? '-' }}</td>
                        <td>{{ $class->description ?? '-' }}</td>
                        <td>{{ $class->teachers_count }}</td>
                        <td>{{ $class->students_count }}</td>
                        <td>
                            <form
                                action="{{ route('admin.classes.destroy', $class) }}"
                                method="POST"
                                onsubmit="return confirm('Hapus kelas ini?')"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center">Belum ada data kelas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection