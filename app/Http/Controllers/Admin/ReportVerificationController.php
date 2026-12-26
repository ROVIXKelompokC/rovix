<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\District;
use App\Models\Report;
use App\Models\ReportCategory;
use App\Services\HaversineService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReportVerificationController extends Controller
{
    /**
     * SCRUM-9 (PBI Read):
     * Menampilkan antrean verifikasi laporan masuk, peta sebaran titik kerusakan jalan
     * berbasis Web GIS (Leaflet.js), deteksi kedekatan duplikasi (Haversine < 30m),
     * serta riwayat aktivitas Audit Log.
     */
    public function index(Request $request, HaversineService $haversineService)
    {
        $supportsArchiving = Report::supportsArchiving();
        $activeScope = fn () => Report::query()->when($supportsArchiving, fn ($q) => $q->whereNull('archived_at'));

        $viewingArchived = $request->input('status') === 'archived' || $request->boolean('archived');
        $viewingDeleted = $request->input('status') === 'deleted';

        $stats = [
            'total' => $activeScope()->count(),
            'submitted' => $activeScope()->where('status', 'submitted')->count(),
            'verified' => $activeScope()->where('status', 'verified')->count(),
            'in_progress' => $activeScope()->where('status', 'in_progress')->count(),
            'resolved' => $activeScope()->where('status', 'resolved')->count(),
            'rejected' => $activeScope()->where('status', 'rejected')->count(),
            'ai_valid' => $activeScope()->where('ai_validation', true)->count(),
            'archived' => $supportsArchiving
                ? Report::query()->whereNotNull('archived_at')->count()
                : 0,
            'deleted' => Report::onlyTrashed()->count(),
        ];

        $baseQuery = ($viewingDeleted ? Report::onlyTrashed() : Report::query())
            ->with(['user', 'district', 'category', 'workOrder.officer', 'parentReport'])
            ->when($viewingArchived && ! $viewingDeleted, function ($query) use ($supportsArchiving) {
                return $supportsArchiving
                    ? $query->whereNotNull('archived_at')
                    : $query->whereRaw('1 = 0');
            })
            ->when(! $viewingArchived && ! $viewingDeleted, function ($query) use ($supportsArchiving) {
                return $query->when($supportsArchiving, fn ($q) => $q->whereNull('archived_at'));
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($sub) use ($search) {
                    $sub->where('ticket_code', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            ->when(
                $request->filled('status') && ! in_array($request->input('status'), ['all', 'archived', 'deleted'], true),
                function ($query) use ($request) {
                    $query->where('status', $request->input('status'));
                }
            )
            ->when($request->filled('district_id'), function ($query) use ($request) {
                $query->where('district_id', $request->input('district_id'));
            })
            ->when($request->filled('category_id'), function ($query) use ($request) {
                $query->where('category_id', $request->input('category_id'));
            });

        // Data ringan untuk marker Peta Interaktif Leaflet.js (FR-06)
        $mapReports = (clone $baseQuery)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->latest()
            ->get()
            ->map(function (Report $report) {
                return [
                    'id' => $report->id,
                    'ticket_code' => $report->ticket_code,
                    'description' => Str::limit($report->description, 110),
                    'photo_url' => $report->photo_url,
                    'latitude' => (float) $report->latitude,
                    'longitude' => (float) $report->longitude,
                    'ai_validation' => (bool) $report->ai_validation,
                    'ai_confidence' => (float) $report->ai_confidence,
                    'status' => $report->status,
                    'district_name' => $report->district->name ?? '-',
                    'city_code' => $report->district->city_code ?? '-',
                    'category_name' => $report->category->category_name ?? 'Kerusakan Jalan',
                    'severity_level' => (int) ($report->category->severity_level ?? 1),
                    'reporter_name' => $report->user->name ?? 'Warga Pelapor',
                    'created_at_formatted' => $report->created_at?->format('d/m/Y H:i') ?? '-',
                    'show_url' => route('admin.verification.show', $report->id),
                ];
            })
            ->values();

        // Urutkan agar laporan berstatus 'submitted' (menunggu verifikasi) tampil paling atas di antrean
        $reports = $baseQuery
            ->orderByRaw("CASE
                WHEN status = 'submitted' THEN 0
                WHEN status = 'verified' THEN 1
                WHEN status = 'in_progress' THEN 2
                WHEN status = 'resolved' THEN 3
                ELSE 4
            END")
            ->latest()
            ->paginate(8)
            ->withQueryString();

        // Hitung indikasi duplikasi spasial radius < 30 meter menggunakan HaversineService
        $reports->getCollection()->transform(function (Report $report) use ($haversineService) {
            if (! $report->is_archived && $report->latitude && $report->longitude) {
                $nearby = $haversineService->findNearbyActiveReports(
                    (float) $report->latitude,
                    (float) $report->longitude,
                    HaversineService::DEFAULT_RADIUS_METERS,
                    $report->id
                );
                $report->setAttribute('nearby_duplicates', $nearby);
            } else {
                $report->setAttribute('nearby_duplicates', collect());
            }

            return $report;
        });

        // 10 Riwayat Audit Log terbaru untuk panel Audit Trail (SCRUM-8 & SCRUM-9)
        $auditLogs = AuditLog::with(['user', 'report.district'])
            ->latest('created_at')
            ->take(10)
            ->get();

        $districts = District::orderBy('name')->get();
        $categories = ReportCategory::orderByDesc('severity_level')->get();

        // Kandidat tiket induk aktif untuk Modal Merge Laporan Duplikat (SCRUM-63 & SCRUM-64)
        $parentCandidates = Report::with('district')
            ->whereIn('status', ['submitted', 'verified', 'in_progress'])
            ->when($supportsArchiving, fn ($q) => $q->whereNull('archived_at'))
            ->latest()
            ->get();

        return view('admin.verification.index', compact(
            'stats',
            'reports',
            'mapReports',
            'auditLogs',
            'districts',
            'categories',
            'parentCandidates'
        ));
    }

    /**
     * SCRUM-9 (PBI Read Detail):
     * Menampilkan halaman detail tinjauan satu laporan kerusakan jalan,
     * pratinjau foto & skor AI Vision, radius duplikasi Haversine 30m, dan riwayat Audit Log tiket.
     */
    public function show($id, HaversineService $haversineService)
    {
        $report = Report::withTrashed()->with([
            'user',
            'district',
            'category',
            'workOrder.officer',
            'rating',
            'auditLogs.user',
            'parentReport',
            'duplicateReports',
        ])->findOrFail($id);

        $nearbyReports = collect();
        if (! $report->is_archived && $report->latitude && $report->longitude) {
            $nearbyReports = $haversineService->findNearbyActiveReports(
                (float) $report->latitude,
                (float) $report->longitude,
                HaversineService::DEFAULT_RADIUS_METERS,
                $report->id
            );
        }

        $parentCandidates = Report::with('district')
            ->where('id', '!=', $report->id)
            ->whereIn('status', ['submitted', 'verified', 'in_progress'])
            ->when(Report::supportsArchiving(), fn ($q) => $q->whereNull('archived_at'))
            ->latest()
            ->get();

        return view('admin.verification.show', compact('report', 'nearbyReports', 'parentCandidates'));
    }

    /**
     * SCRUM-8 (PBI Create Verification & Audit Log):
     * Menyetujui / memverifikasi laporan kerusakan jalan warga ('submitted' -> 'verified')
     * dan otomatis mencatat rekam jejak ke tabel audit_logs dalam satu transaksi database.
     */
    public function approve(Request $request, $id)
    {
        if (! Auth::check() || Auth::user()->role !== 'admin') {
            abort(403, 'Hanya Admin Dinas PU yang berwenang memverifikasi laporan.');
        }

        $validated = $request->validate([
            'notes' => 'nullable|string|max:255',
        ]);

        $report = Report::withTrashed()->with('workOrder')->findOrFail($id);

        if ($report->is_archived) {
            return back()->with('error', "Tiket {$report->ticket_code} sedang berada di Arsip / Sampah. Pulihkan terlebih dahulu sebelum menyetujui.");
        }

        if ($report->status === 'verified') {
            return back()->with('error', "Tiket {$report->ticket_code} sudah berstatus Terverifikasi (VERIFIED).");
        }

        if (in_array($report->status, ['in_progress', 'resolved'], true) || $report->workOrder !== null) {
            return back()->with('error', "Tiket {$report->ticket_code} sudah dalam tahap pengerjaan/selesai dan tidak dapat diverifikasi ulang.");
        }

        $previousStatus = $report->status;
        $notes = trim((string) ($validated['notes'] ?? ''));
        $actionName = $notes !== ''
            ? Str::limit("VERIFIKASI_LAPORAN: {$notes}", 100, '')
            : 'VERIFIKASI_LAPORAN';

        DB::transaction(function () use ($report, $previousStatus, $actionName) {
            $report->update([
                'status' => 'verified',
            ]);

            AuditLog::create([
                'report_id' => $report->id,
                'user_id' => Auth::id(),
                'action_name' => $actionName,
                'previous_status' => $previousStatus,
                'new_status' => 'verified',
                'created_at' => now(),
            ]);
        });

        return back()->with(
            'success',
            "Tiket laporan {$report->ticket_code} berhasil diverifikasi (VERIFIED) dan telah dicatat ke dalam Audit Log."
        );
    }

    /**
     * SCRUM-8 (PBI Create Rejection & Audit Log):
     * Menolak laporan indikasi spam / tidak valid / duplikat ('submitted' -> 'rejected')
     * dan otomatis mencatat rekam jejak beserta alasan penolakan ke tabel audit_logs.
     */
    public function reject(Request $request, $id)
    {
        if (! Auth::check() || Auth::user()->role !== 'admin') {
            abort(403, 'Hanya Admin Dinas PU yang berwenang menolak laporan.');
        }

        $validated = $request->validate([
            'reason' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:255',
        ]);

        $reason = trim((string) ($validated['reason'] ?? $validated['notes'] ?? ''));
        if ($reason === '') {
            return back()
                ->withErrors(['reason' => 'Alasan penolakan laporan wajib diisi.'])
                ->with('error', 'Mohon cantumkan alasan penolakan laporan (contoh: foto spam, tidak relevan, atau duplikat).');
        }

        $report = Report::withTrashed()->with('workOrder')->findOrFail($id);

        if ($report->is_archived) {
            return back()->with('error', "Tiket {$report->ticket_code} sedang berada di Arsip / Sampah. Pulihkan terlebih dahulu sebelum menolak.");
        }

        if ($report->status === 'rejected') {
            return back()->with('error', "Tiket {$report->ticket_code} sudah berstatus Ditolak (REJECTED).");
        }

        if (in_array($report->status, ['in_progress', 'resolved'], true) || $report->workOrder !== null) {
            return back()->with('error', "Tiket {$report->ticket_code} sudah dalam tahap pengerjaan/selesai dan tidak dapat ditolak.");
        }

        $previousStatus = $report->status;
        $actionName = Str::limit("TOLAK_LAPORAN_SPAM: {$reason}", 100, '');

        DB::transaction(function () use ($report, $previousStatus, $actionName) {
            $report->update([
                'status' => 'rejected',
            ]);

            AuditLog::create([
                'report_id' => $report->id,
                'user_id' => Auth::id(),
                'action_name' => $actionName,
                'previous_status' => $previousStatus,
                'new_status' => 'rejected',
                'created_at' => now(),
            ]);
        });

        return back()->with(
            'success',
            "Tiket laporan {$report->ticket_code} telah ditolak (REJECTED) dengan alasan: \"{$reason}\" dan tercatat di Audit Log."
        );
    }

    /**
     * SCRUM-62 (PBI Update - Form Edit Triage & Verifikasi):
     * Menampilkan halaman koreksi status verifikasi/triage laporan, klasifikasi kategori/wilayah,
     * penggabungan tiket duplikat (< 30m), serta pembaruan catatan audit.
     */
    public function edit($id, HaversineService $haversineService)
    {
        if (! Auth::check() || Auth::user()->role !== 'admin') {
            abort(403, 'Hanya Admin Dinas PU yang berwenang mengubah verifikasi laporan.');
        }

        $report = Report::withTrashed()->with([
            'user',
            'district',
            'category',
            'workOrder.officer',
            'auditLogs.user',
        ])->findOrFail($id);

        if ($report->is_archived) {
            return redirect()
                ->route('admin.verification.show', $report->id)
                ->with('error', "Tiket {$report->ticket_code} sedang berada di Arsip / Sampah. Pulihkan terlebih dahulu sebelum mengubah status.");
        }

        if (in_array($report->status, ['in_progress', 'resolved'], true) || $report->workOrder()->exists()) {
            return redirect()
                ->route('admin.verification.show', $report->id)
                ->with('error', "Tiket {$report->ticket_code} sudah memiliki penugasan SPK / selesai dikerjakan dan status verifikasinya tidak dapat diubah lagi.");
        }

        $nearbyReports = collect();
        if (! $report->is_archived && $report->latitude && $report->longitude) {
            $nearbyReports = $haversineService->findNearbyActiveReports(
                (float) $report->latitude,
                (float) $report->longitude,
                HaversineService::DEFAULT_RADIUS_METERS,
                $report->id
            );
        }

        $districts = District::orderBy('name')->get();
        $categories = ReportCategory::orderByDesc('severity_level')->get();
        $parentCandidates = Report::with('district')
            ->where('id', '!=', $report->id)
            ->whereIn('status', ['submitted', 'verified', 'in_progress'])
            ->when(Report::supportsArchiving(), fn ($q) => $q->whereNull('archived_at'))
            ->latest()
            ->get();

        return view('admin.verification.edit', compact('report', 'nearbyReports', 'districts', 'categories', 'parentCandidates'));
    }

    /**
     * SCRUM-62 & SCRUM-64 (PBI Update - Endpoint PUT/PATCH Update Status Validasi & Pengaitan parent_report_id):
     * Memperbarui status verifikasi laporan ('submitted' <-> 'verified' <-> 'rejected'),
     * mengaitkan parent_report_id apabila laporan digabung (merge) sebagai duplikat,
     * penyesuaian kategori/kecamatan hasil triage, serta mencatat perubahan ke audit_logs.
     */
    public function update(Request $request, $id)
    {
        if (! Auth::check() || Auth::user()->role !== 'admin') {
            abort(403, 'Hanya Admin Dinas PU yang berwenang memperbarui status verifikasi laporan.');
        }

        $report = Report::withTrashed()->with('workOrder')->findOrFail($id);

        if ($report->is_archived) {
            return back()->with('error', "Tiket {$report->ticket_code} sedang berada di Arsip / Sampah. Pulihkan terlebih dahulu sebelum mengubah status.");
        }

        if (in_array($report->status, ['in_progress', 'resolved'], true) || $report->workOrder !== null) {
            return back()->with('error', "Tiket {$report->ticket_code} sudah berada pada tahap operasional SPK dan tidak dapat diubah status verifikasinya.");
        }

        $validated = $request->validate([
            'status' => 'required|in:submitted,verified,rejected',
            'parent_report_id' => 'nullable|integer|exists:reports,id',
            'category_id' => 'nullable|exists:report_categories,id',
            'district_id' => 'nullable|exists:districts,id',
            'notes' => 'nullable|string|max:255',
        ], [
            'status.required' => 'Status verifikasi baru wajib dipilih.',
            'status.in' => 'Pilihan status verifikasi tidak valid.',
            'parent_report_id.exists' => 'Tiket induk yang dipilih tidak ditemukan.',
        ]);

        $parentReport = null;
        if (! empty($validated['parent_report_id'])) {
            $parentReport = Report::findOrFail((int) $validated['parent_report_id']);
            if ($parentReport->id === $report->id) {
                return back()
                    ->withErrors(['parent_report_id' => 'Tidak dapat mengaitkan tiket laporan ke dirinya sendiri.'])
                    ->with('error', 'Tiket induk tidak boleh sama dengan tiket yang sedang diubah.');
            }
            if ($parentReport->status === 'rejected' || $parentReport->is_archived) {
                return back()
                    ->withErrors(['parent_report_id' => 'Tiket yang ditolak atau diarsipkan tidak dapat dijadikan tiket induk.'])
                    ->with('error', "Tiket acuan {$parentReport->ticket_code} tidak aktif dan tidak dapat dijadikan tiket induk.");
            }
        }

        $notes = trim((string) ($validated['notes'] ?? ''));
        if ($notes === '' && $parentReport === null) {
            return back()
                ->withErrors(['notes' => 'Catatan audit / alasan perubahan verifikasi wajib diisi (minimal 3 karakter).'])
                ->withInput();
        }
        if ($parentReport === null && mb_strlen($notes) < 3) {
            return back()
                ->withErrors(['notes' => 'Catatan audit minimal 3 karakter.'])
                ->withInput();
        }

        $previousStatus = $report->status;
        $newStatus = $parentReport !== null ? 'rejected' : $validated['status'];

        $updatePayload = ['status' => $newStatus];
        if (! empty($validated['category_id'])) {
            $updatePayload['category_id'] = (int) $validated['category_id'];
        }
        if (! empty($validated['district_id'])) {
            $updatePayload['district_id'] = (int) $validated['district_id'];
        }

        if (Report::supportsParentReport()) {
            if ($parentReport !== null) {
                $updatePayload['parent_report_id'] = $parentReport->id;
            } elseif ($newStatus !== 'rejected') {
                $updatePayload['parent_report_id'] = null;
            }
        }

        if ($parentReport !== null) {
            $actionName = $notes !== ''
                ? Str::limit("MERGE_DUPLIKAT_KE_{$parentReport->ticket_code}: {$notes}", 100, '')
                : Str::limit("MERGE_DUPLIKAT_KE_{$parentReport->ticket_code}", 100, '');
        } else {
            $prefix = $previousStatus !== $newStatus
                ? 'UBAH_STATUS_VERIFIKASI'
                : 'PERBARUI_CATATAN_AUDIT';
            $actionName = Str::limit("{$prefix}: {$notes}", 100, '');
        }

        DB::transaction(function () use ($report, $parentReport, $updatePayload, $previousStatus, $newStatus, $actionName) {
            $report->update($updatePayload);

            AuditLog::create([
                'report_id' => $report->id,
                'user_id' => Auth::id(),
                'action_name' => $actionName,
                'previous_status' => $previousStatus,
                'new_status' => $newStatus,
                'created_at' => now(),
            ]);

            if ($parentReport !== null) {
                AuditLog::create([
                    'report_id' => $parentReport->id,
                    'user_id' => Auth::id(),
                    'action_name' => Str::limit("TERIMA_MERGE_DUPLIKAT_DARI_{$report->ticket_code}", 100, ''),
                    'previous_status' => $parentReport->status,
                    'new_status' => $parentReport->status,
                    'created_at' => now(),
                ]);
            }
        });

        $redirectTo = $request->input('redirect_to') === 'index'
            ? route('admin.verification.index')
            : route('admin.verification.show', $report->id);

        $message = $parentReport !== null
            ? "Tiket duplikat {$report->ticket_code} berhasil digabungkan (MERGE) ke tiket induk {$parentReport->ticket_code} (parent_report_id terkait) dan tercatat di Audit Log."
            : "Status verifikasi tiket {$report->ticket_code} berhasil diperbarui (" . strtoupper($previousStatus) . ' -> ' . strtoupper($newStatus) . ') beserta catatan Audit Log.';

        return redirect($redirectTo)->with('success', $message);
    }

    /**
     * SCRUM-62 / SCRUM-63 / SCRUM-64 (FR-07 Merge Duplikat & Pengaitan parent_report_id):
     * Menggabungkan laporan yang terdeteksi duplikat spasial (< 30m) ke tiket induk aktif,
     * menyimpan parent_report_id, mengubah status tiket duplikat menjadi 'rejected', dan mencatat log di kedua tiket.
     */
    public function mergeDuplicate(Request $request, $id)
    {
        if (! Auth::check() || Auth::user()->role !== 'admin') {
            abort(403, 'Hanya Admin Dinas PU yang berwenang menggabungkan laporan duplikat.');
        }

        if (! $request->filled('parent_report_id') && $request->filled('target_report_id')) {
            $request->merge(['parent_report_id' => $request->input('target_report_id')]);
        }

        $validated = $request->validate([
            'parent_report_id' => 'required|integer|exists:reports,id',
            'notes' => 'nullable|string|max:255',
        ]);

        $duplicateReport = Report::with('workOrder')->findOrFail($id);
        $primaryReport = Report::findOrFail((int) $validated['parent_report_id']);

        if ($duplicateReport->id === $primaryReport->id) {
            return back()->with('error', 'Tidak dapat menggabungkan tiket laporan ke dirinya sendiri.');
        }

        if (in_array($duplicateReport->status, ['in_progress', 'resolved'], true) || $duplicateReport->workOrder !== null) {
            return back()->with('error', "Tiket {$duplicateReport->ticket_code} sudah memiliki SPK aktif/selesai sehingga tidak dapat digabungkan sebagai duplikat.");
        }

        if ($primaryReport->status === 'rejected' || $primaryReport->is_archived) {
            return back()->with('error', "Tiket acuan {$primaryReport->ticket_code} tidak aktif dan tidak dapat dijadikan tiket utama.");
        }

        $previousStatus = $duplicateReport->status;
        $extraNote = trim((string) ($validated['notes'] ?? ''));
        $dupAction = $extraNote !== ''
            ? Str::limit("MERGE_DUPLIKAT_KE_{$primaryReport->ticket_code}: {$extraNote}", 100, '')
            : Str::limit("MERGE_DUPLIKAT_KE_{$primaryReport->ticket_code}", 100, '');
        $primaryAction = Str::limit("TERIMA_MERGE_DUPLIKAT_DARI_{$duplicateReport->ticket_code}", 100, '');

        DB::transaction(function () use ($duplicateReport, $primaryReport, $previousStatus, $dupAction, $primaryAction) {
            $payload = ['status' => 'rejected'];
            if (Report::supportsParentReport()) {
                $payload['parent_report_id'] = $primaryReport->id;
            }
            $duplicateReport->update($payload);

            AuditLog::create([
                'report_id' => $duplicateReport->id,
                'user_id' => Auth::id(),
                'action_name' => $dupAction,
                'previous_status' => $previousStatus,
                'new_status' => 'rejected',
                'created_at' => now(),
            ]);

            AuditLog::create([
                'report_id' => $primaryReport->id,
                'user_id' => Auth::id(),
                'action_name' => $primaryAction,
                'previous_status' => $primaryReport->status,
                'new_status' => $primaryReport->status,
                'created_at' => now(),
            ]);
        });

        return back()->with(
            'success',
            "Tiket duplikat {$duplicateReport->ticket_code} berhasil digabungkan (MERGE) ke tiket utama {$primaryReport->ticket_code} dan tercatat pada Audit Log."
        );
    }

    /**
     * SCRUM-62 (Pembaruan Catatan Audit Verifikasi):
     * Memperbarui teks keterangan/catatan pada entri Audit Log verifikasi Admin tanpa mengubah
     * histori transisi status (previous_status -> new_status tetap terjaga).
     */
    public function updateAuditNote(Request $request, $id, $logId)
    {
        if (! Auth::check() || Auth::user()->role !== 'admin') {
            abort(403, 'Hanya Admin Dinas PU yang berwenang memperbarui catatan audit.');
        }

        $report = Report::findOrFail($id);
        $auditLog = AuditLog::where('report_id', $report->id)->findOrFail($logId);

        $validated = $request->validate([
            'notes' => 'required|string|min:3|max:80',
        ], [
            'notes.required' => 'Catatan audit tidak boleh kosong.',
            'notes.min' => 'Catatan audit minimal 3 karakter.',
            'notes.max' => 'Catatan audit maksimal 80 karakter.',
        ]);

        $baseAction = str_contains((string) $auditLog->action_name, ':')
            ? trim(Str::before((string) $auditLog->action_name, ':'))
            : trim((string) $auditLog->action_name);

        $notes = trim((string) $validated['notes']);
        $auditLog->update([
            'action_name' => Str::limit("{$baseAction}: {$notes}", 100, ''),
        ]);

        return back()->with(
            'success',
            "Catatan audit pada tiket {$report->ticket_code} berhasil diperbarui."
        );
    }

    /**
     * SCRUM-66 (PBI Delete/Archive - Arsipkan Laporan Tidak Valid atau Duplikat):
     * Mengarsipkan laporan spam / tidak valid / duplikat agar keluar dari antrean
     * operasional utama dan peta aktif namun tetap menyimpan histori Audit Log.
     */
    public function archive(Request $request, $id)
    {
        if (! Auth::check() || Auth::user()->role !== 'admin') {
            abort(403, 'Hanya Admin Dinas PU yang berwenang mengarsipkan laporan.');
        }

        $report = Report::with('workOrder')->findOrFail($id);

        if (in_array($report->status, ['verified', 'in_progress', 'resolved'], true) || $report->workOrder !== null) {
            return back()->with(
                'error',
                "Tiket {$report->ticket_code} berstatus aktif/operasional (" . strtoupper($report->status) . ') sehingga tidak boleh diarsipkan.'
            );
        }

        $validated = $request->validate([
            'reason' => 'nullable|string|max:255',
        ]);

        $reason = trim((string) ($validated['reason'] ?? ''));
        if ($reason === '') {
            $reason = 'Laporan tidak valid atau duplikat diarsipkan dari antrean operasional';
        }

        $previousStatus = $report->status;
        $actionName = Str::limit("ARSIP_LAPORAN_INVALID: {$reason}", 100, '');

        DB::transaction(function () use ($report, $previousStatus, $reason, $actionName) {
            $payload = ['status' => 'rejected'];
            if (Report::supportsArchiving()) {
                $payload['archived_at'] = now();
                $payload['archive_reason'] = $reason;
            }

            $report->update($payload);

            AuditLog::create([
                'report_id' => $report->id,
                'user_id' => Auth::id(),
                'action_name' => $actionName,
                'previous_status' => $previousStatus,
                'new_status' => 'rejected',
                'created_at' => now(),
            ]);
        });

        return redirect()
            ->route('admin.verification.index')
            ->with('success', "Tiket laporan {$report->ticket_code} berhasil diarsipkan sebagai laporan tidak valid/duplikat.");
    }

    /**
     * SCRUM-66 (Pulihkan Laporan dari Arsip / Soft Delete):
     * Mengembalikan laporan yang diarsipkan atau ter-soft-delete ke daftar antrean verifikasi.
     */
    public function restore($id)
    {
        if (! Auth::check() || Auth::user()->role !== 'admin') {
            abort(403, 'Hanya Admin Dinas PU yang berwenang memulihkan arsip laporan.');
        }

        $report = Report::withTrashed()->findOrFail($id);

        if (! $report->trashed() && ! $report->is_archived) {
            return back()->with('error', "Tiket {$report->ticket_code} tidak sedang berada di dalam arsip / soft delete.");
        }

        DB::transaction(function () use ($report) {
            if ($report->trashed()) {
                $report->restore();
            }

            $payload = [];
            if (Report::supportsArchiving()) {
                $payload['archived_at'] = null;
                $payload['archive_reason'] = null;
            }
            if (! empty($payload)) {
                $report->update($payload);
            }

            AuditLog::create([
                'report_id' => $report->id,
                'user_id' => Auth::id(),
                'action_name' => 'PULIHKAN_ARSIP_LAPORAN',
                'previous_status' => $report->status,
                'new_status' => $report->status,
                'created_at' => now(),
            ]);
        });

        return back()->with(
            'success',
            "Tiket laporan {$report->ticket_code} berhasil dipulihkan ke daftar antrean."
        );
    }

    /**
     * SCRUM-66 & SCRUM-68 (Endpoint DELETE Soft Delete Tiket Aduan Spam & Validasi Server):
     * Menghapus tiket aduan spam / tidak valid dari daftar aktif menggunakan mekanisme Soft Delete
     * (kolom deleted_at terisi) agar histori Audit Log tetap terjaga, dengan validasi server penuh.
     */
    public function destroy(Request $request, $id)
    {
        if (! Auth::check() || Auth::user()->role !== 'admin') {
            abort(403, 'Hanya Admin Dinas PU yang berwenang menghapus laporan.');
        }

        $report = Report::withTrashed()->with(['workOrder', 'rating'])->findOrFail($id);

        if ($report->trashed()) {
            return back()->with('error', "Tiket {$report->ticket_code} sudah berada di Sampah (Soft Deleted).");
        }

        if (
            in_array($report->status, ['verified', 'in_progress', 'resolved'], true)
            || $report->workOrder !== null
            || $report->rating !== null
        ) {
            return back()->with(
                'error',
                "Proteksi Integritas Data: Tiket {$report->ticket_code} sudah terverifikasi atau memiliki relasi SPK/rating sehingga tidak dapat dihapus."
            );
        }

        $validated = $request->validate([
            'reason' => 'nullable|string|max:255',
        ]);

        $reason = trim((string) ($validated['reason'] ?? ''));
        if ($reason === '') {
            $reason = 'Tiket aduan spam / duplikat dihapus (soft delete) dari daftar aktif';
        }

        $ticketCode = $report->ticket_code;
        $previousStatus = $report->status;
        $actionName = Str::limit("HAPUS_SPAM_SOFT_DELETE: {$reason}", 100, '');

        DB::transaction(function () use ($report, $previousStatus, $reason, $actionName) {
            $payload = ['status' => 'rejected'];
            if (Report::supportsArchiving()) {
                $payload['archive_reason'] = $reason;
            }
            $report->update($payload);

            AuditLog::create([
                'report_id' => $report->id,
                'user_id' => Auth::id(),
                'action_name' => $actionName,
                'previous_status' => $previousStatus,
                'new_status' => 'rejected',
                'created_at' => now(),
            ]);

            if (! $report->trashed()) {
                $report->delete();
            }
        });

        return redirect()
            ->route('admin.verification.index')
            ->with('success', "Tiket aduan spam {$ticketCode} berhasil dihapus (Soft Delete) dari daftar aktif dan tercatat pada Audit Log.");
    }
}

