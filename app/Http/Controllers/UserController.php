<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * SCRUM-110 (PBI 2 - READ): Daftar & filter akun pengguna serta regu petugas (RBAC)
     */
    public function index(Request $request)
    {
        $query = User::with('district')->withCount([
            'reports',
            'workOrders',
            'workOrders as active_work_orders_count' => function ($q) {
                $q->whereIn('work_status', ['assigned', 'in_progress']);
            },
        ]);

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->string('role')->toString());
        }

        if ($request->filled('district_id')) {
            $query->where('district_id', $request->integer('district_id'));
        }

        $users = $query
            ->orderByRaw("CASE role WHEN 'admin' THEN 1 WHEN 'petugas' THEN 2 WHEN 'warga' THEN 3 ELSE 4 END ASC")
            ->orderBy('id', 'asc')
            ->paginate(8)
            ->withQueryString();
        $districts = District::orderBy('name')->get();

        $roleCounts = [
            'all' => User::count(),
            'admin' => User::where('role', 'admin')->count(),
            'petugas' => User::where('role', 'petugas')->count(),
            'warga' => User::where('role', 'warga')->count(),
        ];

        return view('users.index', compact('users', 'districts', 'roleCounts'));
    }

    /**
     * SCRUM-106 (PBI 1 - CREATE): Halaman form tambah akun pengguna baru & RBAC
     */
    public function create()
    {
        $districts = District::orderBy('name')->get();
        return view('users.create', compact('districts'));
    }

    /**
     * SCRUM-106 (PBI 1 - CREATE): Endpoint POST simpan akun pengguna baru & validasi email unik
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'phone_number' => ['required', 'string', 'max:20'],
            'role' => ['required', Rule::in(['warga', 'petugas', 'admin'])],
            'district_id' => ['nullable', 'exists:districts,id'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap pengguna wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Email tersebut sudah terdaftar pada akun lain. Gunakan email berbeda.',
            'phone_number.required' => 'Nomor telepon wajib diisi.',
            'role.required' => 'Peran hak akses (RBAC) wajib dipilih.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sesuai.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone_number' => $validated['phone_number'],
            'role' => $validated['role'],
            'district_id' => $validated['district_id'] ?? null,
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', "Akun pengguna {$user->name} dengan peran " . strtoupper($user->role) . " berhasil ditambahkan!");
    }

    /**
     * SCRUM-110 (PBI 2 - READ): Halaman detail profil pengguna & riwayat aktivitasnya
     */
    public function show(User $user)
    {
        $user->load(['district', 'reports.category', 'workOrders.report']);
        return view('users.show', compact('user'));
    }

    /**
     * SCRUM-114 (Sprint 2 - UPDATE): Halaman form edit data profil, peran RBAC, dan zona wilayah pengguna
     */
    public function edit(User $user)
    {
        $user->load('district');
        $districts = District::orderBy('name')->get();

        return view('users.edit', compact('user', 'districts'));
    }

    /**
     * SCRUM-114 (Sprint 2 - UPDATE): Endpoint PUT/PATCH perbarui data pengguna, peran RBAC, & zona wilayah
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user->id)],
            'phone_number' => ['required', 'string', 'max:20'],
            'role' => ['required', Rule::in(['warga', 'petugas', 'admin'])],
            'district_id' => ['nullable', 'exists:districts,id'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap pengguna wajib diisi.',
            'name.max' => 'Nama lengkap pengguna maksimal 150 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.max' => 'Alamat email maksimal 100 karakter.',
            'email.unique' => 'Email tersebut sudah terdaftar pada akun lain. Gunakan email berbeda.',
            'phone_number.required' => 'Nomor telepon wajib diisi.',
            'phone_number.max' => 'Nomor telepon maksimal 20 karakter.',
            'role.required' => 'Peran hak akses (RBAC) wajib dipilih.',
            'role.in' => 'Peran hak akses (RBAC) tidak valid.',
            'district_id.exists' => 'Zona wilayah kecamatan yang dipilih tidak valid.',
            'password.min' => 'Kata sandi baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak sesuai.',
        ]);

        $data = [
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
            'phone_number' => trim($validated['phone_number']),
            'role' => $validated['role'],
            'district_id' => $validated['district_id'] ?: null,
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->fill($data);
        $user->updated_at = now();
        $user->save();

        return redirect()->route('admin.users.index')
            ->with('success', "Perubahan data profil, peran (" . strtoupper($user->role) . "), dan wilayah tugas akun {$user->name} berhasil disimpan.");
    }

    /**
     * Sprint 2 (DELETE): Nonaktifkan / soft delete akun pengguna dengan validasi akun sendiri & SPK aktif
     */
    public function destroy(User $user)
    {
        if (auth()->id() === $user->id) {
            return redirect()->route('admin.users.index')
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang digunakan untuk login.');
        }

        $activeSpkCount = $user->workOrders()
            ->whereIn('work_status', ['assigned', 'in_progress'])
            ->count();

        if ($activeSpkCount > 0) {
            return redirect()->route('admin.users.index')
                ->with('error', "Akun petugas {$user->name} tidak dapat dihapus karena masih memiliki {$activeSpkCount} SPK aktif yang sedang berjalan.");
        }

        $name = $user->name;
        $roleLabel = strtoupper($user->role);

        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', "Akun pengguna {$name} ({$roleLabel}) berhasil dinonaktifkan dan dihapus dari daftar pengguna aktif.");
    }
}
