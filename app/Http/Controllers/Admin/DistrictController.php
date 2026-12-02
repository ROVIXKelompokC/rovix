<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\District;
use Illuminate\Http\Request;

class DistrictController extends Controller
{
    // READ (SCRUM-34): Menampilkan daftar & pencarian wilayah kecamatan
    public function index(Request $request)
    {
        $query = District::withCount(['users', 'reports']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('city_code', 'like', "%{$search}%");
            });
        }

        $districts = $query->latest()->paginate(10);
        $totalDistricts = District::count();

        return view('districts.index', compact('districts', 'totalDistricts'));
    }

    // CREATE (SCRUM-30): Form tambah data wilayah baru
    public function create()
    {
        return view('districts.create');
    }

    // CREATE (SCRUM-30): Simpan data wilayah ke database
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'city_code' => 'required|string|max:50|unique:districts,city_code',
        ]);

        District::create([
            'name' => $request->name,
            'city_code' => strtoupper($request->city_code),
        ]);

        return redirect()->route('admin.districts.index')
            ->with('success', 'Data wilayah kecamatan berhasil ditambahkan!');
    }

    // READ (SCRUM-34): Detail wilayah kecamatan
    public function show($id)
    {
        $district = District::withCount(['users', 'reports'])->findOrFail($id);
        return view('districts.show', compact('district'));
    }

    // UPDATE (SCRUM-78 / SCRUM-79): Form edit data wilayah kecamatan
    public function edit($id)
    {
        $district = District::findOrFail($id);
        return view('districts.edit', compact('district'));
    }

    // UPDATE (SCRUM-78 / SCRUM-80 / SCRUM-81): Simpan perubahan data wilayah
    public function update(Request $request, $id)
    {
        $district = District::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'city_code' => 'required|string|max:50|unique:districts,city_code,' . $district->id,
        ]);

        $district->update([
            'name' => $request->name,
            'city_code' => strtoupper($request->city_code),
        ]);

        return redirect()->route('admin.districts.index')
            ->with('success', 'Data wilayah kecamatan berhasil diperbarui!');
    }

    // DELETE (SCRUM-82 / SCRUM-84 / SCRUM-85): Hapus data wilayah dengan cek relasi aktif
    public function destroy($id)
    {
        $district = District::withCount(['users', 'reports'])->findOrFail($id);

        if ($district->users_count > 0 || $district->reports_count > 0) {
            return redirect()->route('admin.districts.index')
                ->with('error', 'Wilayah tidak dapat dihapus karena masih memiliki data petugas atau laporan aktif!');
        }

        $district->delete();

        return redirect()->route('admin.districts.index')
            ->with('success', 'Data wilayah kecamatan berhasil dihapus!');
    }
}