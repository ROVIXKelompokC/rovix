@extends('layouts.app')

@section('title', 'Master Data Kategori Kerusakan — ROVIX')
@section('header', 'Kategori Kerusakan Jalan')
@section('subheader', 'Daftar jenis kerusakan jalan beserta tingkat keparahannya')

@section('content')
<div class="rovix-card overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <h3 class="font-medium text-[#101010] text-[15px] tracking-[-0.01em]">Daftar Kategori</h3>
            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[12px] font-mono-tech font-medium">
                {{ $categories->count() }}
            </span>
        </div>

        <a href="{{ route('admin.categories.create') }}"
            class="px-4 py-2 bg-[#1E3A8A] hover:bg-[#172554] text-white font-medium rounded-full text-[12px] transition inline-flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            <span>Tambah Kategori</span>
        </a>
    </div>

    <div>
        <table class="w-full text-left block sm:table">
            <thead class="hidden sm:table-header-group bg-[#F7F7F7] text-[#4A4A4A] text-[12px] font-medium border-b border-slate-100">
                <tr>
                    <th class="px-5 py-3 font-medium">Nama Kategori</th>
                    <th class="px-5 py-3 font-medium">Tingkat Keparahan</th>
                    <th class="px-5 py-3 font-medium text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="block sm:table-row-group divide-y divide-slate-100 text-[13px] leading-5">
                @forelse($categories as $c)
                <tr class="block sm:table-row p-4 sm:p-0 space-y-2 sm:space-y-0 hover:bg-slate-50/70 transition-colors">
                    <td class="block sm:table-cell sm:px-5 sm:py-4 font-medium text-[#101010]">{{ $c->category_name }}</td>
                    <td class="inline-block sm:table-cell sm:px-5 sm:py-4">
                        <span class="px-2.5 py-0.5 rounded-full font-mono-tech text-[12px] font-medium {{ $c->severity_level >= 4 ? 'bg-amber-50 text-amber-800' : 'bg-slate-100 text-slate-700' }}">
                            Level {{ $c->severity_level }}
                        </span>
                    </td>
                    <td class="block sm:table-cell sm:px-5 sm:py-4 text-left sm:text-right whitespace-nowrap pt-2 sm:pt-4 border-t sm:border-t-0 border-slate-100">
                        <div class="inline-flex items-center sm:justify-end gap-1.5">
                            <a href="{{ route('admin.categories.edit', $c) }}"
                                class="px-3.5 py-1.5 bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 rounded-full text-[12px] font-medium transition">
                                Edit
                            </a>
                            <form action="{{ route('admin.categories.destroy', $c) }}" method="POST" class="inline"
                                data-confirm="Yakin ingin menghapus kategori {{ $c->category_name }}? Tindakan ini tidak dapat dibatalkan."
                                data-confirm-title="Hapus Kategori"
                                data-confirm-label="Ya, Hapus">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="px-3.5 py-1.5 text-red-600 hover:bg-red-600 hover:text-white rounded-full text-[12px] font-medium transition cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="3" class="px-5 py-10 text-center text-slate-500">
                        Belum ada kategori kerusakan jalan terdaftar.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
