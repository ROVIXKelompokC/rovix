<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReportCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReportCategoryController extends Controller
{
    public function index()
    {
        $categories = ReportCategory::orderBy('category_name')->get();

        return view('categories.index', compact('categories'));
    }

    public function create()
    {
        return view('categories.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_name' => ['required', 'string', 'max:100', 'unique:report_categories,category_name'],
            'severity_level' => ['required', 'integer', 'between:1,5'],
        ], [
            'category_name.required' => 'Nama kategori wajib diisi.',
            'category_name.unique' => 'Nama kategori sudah ada.',
            'severity_level.required' => 'Tingkat keparahan wajib dipilih.',
            'severity_level.between' => 'Tingkat keparahan harus antara 1 sampai 5.',
        ]);

        ReportCategory::create($validated);

        return redirect()->route('admin.categories.index')
            ->with('success', 'Kategori kerusakan berhasil ditambahkan.');
    }

    public function edit(ReportCategory $category)
    {
        return view('categories.edit', compact('category'));
    }

    public function update(Request $request, ReportCategory $category)
    {
        $validated = $request->validate([
            'category_name' => [
                'required', 'string', 'max:100',
                Rule::unique('report_categories', 'category_name')->ignore($category->getKey(), $category->getKeyName()),
            ],
            'severity_level' => ['required', 'integer', 'between:1,5'],
        ], [
            'category_name.required' => 'Nama kategori wajib diisi.',
            'category_name.unique' => 'Nama kategori sudah ada.',
            'severity_level.required' => 'Tingkat keparahan wajib dipilih.',
            'severity_level.between' => 'Tingkat keparahan harus antara 1 sampai 5.',
        ]);

        $category->update($validated);

        return redirect()->route('admin.categories.index')
            ->with('success', 'Kategori kerusakan berhasil diperbarui.');
    }

    public function destroy(ReportCategory $category)
    {
        $used = DB::table('reports')
            ->where('category_id', $category->getKey())
            ->count();

        if ($used > 0) {
            return redirect()->route('admin.categories.index')
                ->with('error', "Kategori \"{$category->category_name}\" masih dipakai oleh {$used} laporan sehingga tidak dapat dihapus.");
        }

        $category->delete();

        return redirect()->route('admin.categories.index')
            ->with('success', 'Kategori kerusakan berhasil dihapus.');
    }
}