@extends('layouts.app')

@section('title', 'Master Data Kategori Kerusakan — ROVIX')
@section('header', 'Master Data Kategori Kerusakan Jalan')
@section('subheader', 'Daftar jenis kerusakan jalan dan tingkat keparahannya')

@section('content')
@if(session('success'))
    <div class="mb-4 px-3 py-2 rounded bg-[#A7B5A0]/40 text-[#263B36] text-xs font-medium">
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="mb-4 px-3 py-2 rounded bg-[#C76B45]/20 text-[#C76B45] text-xs font-medium">
        {{ session('error') }}
    </div>
@endif

<div class="mb-4">
    <a href="{{ route('admin.categories.create') }}"
        class="px-4 py-2 bg-[#C76B45] text-white font-semibold rounded text-xs">
        + Tambah Kategori Baru
    </a>
</div>

<div class="bg-[#F4F1EA] rounded-lg border border-[#263B36]/15 overflow-hidden">
    <table class="w-full text-left text-xs">
        <thead class="bg-[#263B36] text-[#E9E5DA] text-[10px] uppercase">
            <tr>
                <th class="px-4 py-2.5">Nama Kategori</th>
                <th class="px-4 py-2.5">Tingkat Keparahan</th>
                <th class="px-4 py-2.5 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[#263B36]/10">
            @foreach($categories as $c)
            <tr>
                <td class="px-4 py-2.5 font-bold text-[#263B36]">{{ $c->category_name }}</td>
                <td class="px-4 py-2.5">Level {{ $c->severity_level }}</td>
                <td class="px-4 py-2.5 text-right">
                    <a href="{{ route('admin.categories.edit', $c) }}"
                        class="px-2.5 py-1 bg-[#263B36] hover:bg-[#1d2e2a] text-white rounded font-medium">
                        Edit
                    </a>
                    <button type="button"
                        onclick="openDeleteModal('{{ route('admin.categories.destroy', $c) }}', @js($c->category_name))"
                        class="ml-1 px-2.5 py-1 bg-[#C76B45] hover:bg-[#b25c39] text-white rounded font-medium">
                        Hapus
                    </button>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div id="deleteModal" class="hidden fixed inset-0 z-50 items-center justify-center bg-black/40">
    <div class="bg-[#F4F1EA] rounded-lg border border-[#263B36]/15 p-6 w-full max-w-sm mx-4">
        <h3 class="text-sm font-bold text-[#263B36] mb-2">Hapus Kategori?</h3>
        <p class="text-xs text-[#353A37] mb-4">
            Yakin ingin menghapus kategori <span id="deleteName" class="font-bold"></span>?
            Tindakan ini tidak dapat dibatalkan.
        </p>
        <form id="deleteForm" method="POST" class="flex justify-end gap-2">
            @csrf
            @method('DELETE')
            <button type="button" onclick="closeDeleteModal()"
                class="px-3 py-2 bg-[#A7B5A0]/30 text-[#263B36] rounded text-xs font-medium hover:bg-[#A7B5A0]/50">
                Batal
            </button>
            <button type="submit"
                class="px-4 py-2 bg-[#C76B45] hover:bg-[#b25c39] text-white font-semibold rounded text-xs">
                Ya, Hapus
            </button>
        </form>
    </div>
</div>

<script>
    function openDeleteModal(url, name) {
        document.getElementById('deleteForm').action = url;
        document.getElementById('deleteName').textContent = name;
        const m = document.getElementById('deleteModal');
        m.classList.remove('hidden');
        m.classList.add('flex');
    }
    function closeDeleteModal() {
        const m = document.getElementById('deleteModal');
        m.classList.add('hidden');
        m.classList.remove('flex');
    }

    </script>
@endsection