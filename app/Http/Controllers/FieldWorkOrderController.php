<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\WorkOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class FieldWorkOrderController extends Controller
{
    /**
     * SCRUM-86 (Update): daftar SPK aktif milik petugas yang perlu diperbarui progresnya.
     */
    public function index()
    {
        $user = Auth::user();

        $workOrders = WorkOrder::with(['report.district', 'report.category'])
            ->when($user->role === 'petugas', fn ($query) => $query->where('officer_id', $user->id))
            ->whereIn('work_status', ['assigned', 'in_progress'])
            ->orderBy('target_sla')
            ->get();

        return view('petugas.work-orders.index', compact('workOrders'));
    }

    /**
     * SCRUM-42 (Field View): halaman detail SPK untuk petugas.
     * SCRUM-86: di halaman ini juga ada form update progres.
     */
    public function show(WorkOrder $workOrder)
    {
        $this->authorizeOfficer($workOrder);

        $workOrder->load(['report.district', 'report.category']);

        return view('petugas.work-orders.show', compact('workOrder'));
    }

    /**
     * SCRUM-86 (PBI Update):
     * Status maju berurutan: assigned -> in_progress -> completed.
     * Saat completed: catatan & foto After wajib, resolved_at terisi, laporan induk menjadi
     * 'resolved', dan kejadian dicatat ke audit_logs.
     */
    public function update(Request $request, WorkOrder $workOrder)
    {
        $this->authorizeOfficer($workOrder);

        if ($workOrder->work_status === 'completed') {
            return redirect()->route('petugas.work-orders.show', $workOrder)
                ->with('error', "SPK {$workOrder->spk_number} sudah selesai dan tidak dapat diubah lagi.");
        }

        // Status hanya boleh maju satu langkah.
        $nextStatus = $workOrder->work_status === 'assigned' ? 'in_progress' : 'completed';
        $isCompleting = $nextStatus === 'completed';

        $validated = $request->validate([
            'work_status' => ['required', Rule::in([$nextStatus])],
            'repair_notes' => [Rule::requiredIf($isCompleting), 'nullable', 'string', 'min:10', 'max:1000'],
            'after_photo' => [Rule::requiredIf($isCompleting), 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'work_status.in' => 'Status harus berurutan. Langkah berikutnya untuk SPK ini adalah ' . strtoupper($nextStatus) . '.',
            'repair_notes.required' => 'Catatan pengerjaan dan material wajib diisi saat menyelesaikan SPK.',
            'repair_notes.min' => 'Catatan pengerjaan dan material minimal 10 karakter.',
            'repair_notes.max' => 'Catatan pengerjaan dan material maksimal 1000 karakter.',
            'after_photo.required' => 'Foto bukti setelah perbaikan (After) wajib diunggah saat menyelesaikan SPK.',
            'after_photo.image' => 'File harus berupa gambar.',
            'after_photo.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'after_photo.max' => 'Ukuran foto maksimal 2 MB.',
            'after_photo.uploaded' => 'Foto gagal diunggah. Pastikan ukurannya maksimal 2 MB.',
        ]);

        $storedPhoto = null;

        try {
            DB::transaction(function () use ($request, $workOrder, $validated, $nextStatus, $isCompleting, &$storedPhoto) {
                $data = ['work_status' => $nextStatus];

                // Catatan petugas ditambahkan di bawah instruksi admin, tidak menimpanya.
                if (filled($validated['repair_notes'] ?? null)) {
                    $existing = trim((string) $workOrder->repair_notes);
                    $note = '[Catatan Petugas ' . now()->format('d/m/Y H:i') . '] ' . trim($validated['repair_notes']);
                    $data['repair_notes'] = $existing !== '' ? $existing . "\n\n" . $note : $note;
                }

                if ($isCompleting) {
                    $storedPhoto = $request->file('after_photo')->store('work_orders', 'public');
                    $data['after_photo_url'] = $storedPhoto;
                    $data['resolved_at'] = now();
                }

                $workOrder->update($data);

                if ($isCompleting) {
                    $report = $workOrder->report;
                    $previousStatus = $report->status;
                    $report->update(['status' => 'resolved']);

                    AuditLog::create([
                        'report_id' => $report->id,
                        'user_id' => Auth::id(),
                        'action_name' => 'SPK_COMPLETED',
                        'previous_status' => $previousStatus,
                        'new_status' => 'resolved',
                        'created_at' => now(),
                    ]);
                }
            });
        } catch (\Throwable $e) {
            // Jangan tinggalkan file yatim kalau penyimpanan database gagal.
            if ($storedPhoto) {
                Storage::disk('public')->delete($storedPhoto);
            }
            throw $e;
        }

        $message = $isCompleting
            ? "SPK {$workOrder->spk_number} selesai. Laporan {$workOrder->report->ticket_code} kini berstatus RESOLVED."
            : "SPK {$workOrder->spk_number} kini berstatus IN PROGRESS. Selamat bekerja!";

        return redirect()->route('petugas.work-orders.show', $workOrder)->with('success', $message);
    }

    /** Petugas hanya boleh membuka/mengubah SPK miliknya sendiri (admin boleh semua). */
    private function authorizeOfficer(WorkOrder $workOrder): void
    {
        $user = Auth::user();

        abort_if(
            $user->role === 'petugas' && (int) $workOrder->officer_id !== (int) $user->id,
            403,
            'Anda tidak memiliki akses ke SPK ini.'
        );
    }
}
