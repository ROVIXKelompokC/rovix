<!-- Modal Pop-up Konfirmasi Hapus / Batalkan Laporan Warga (SCRUM-58) -->
<div id="cancelReportModal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-[2px] p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="cancelModalTitle">
    <div id="cancelReportModalCard" class="rovix-dialog-bounce w-full max-w-md rounded-[20px] bg-white shadow-2xl ring-1 ring-slate-900/10 overflow-hidden">
        <!-- Header Modal -->
        <div class="px-5 py-4 bg-[#0F172A] text-white flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <div id="cancelReportModalBadge" class="rovix-vec-badge-error w-8 h-8 rounded-full bg-red-500/20 border border-red-400/40 text-red-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                </div>
                <h3 id="cancelModalTitle" class="font-medium text-[15px] text-white truncate tracking-[-0.01em]">
                    Konfirmasi Pembatalan Laporan
                </h3>
            </div>
            <button type="button" onclick="closeCancelReportModal()" aria-label="Tutup Modal"
                class="p-1.5 rounded-full text-slate-400 hover:text-white hover:bg-white/10 transition">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <!-- Isi Konfirmasi -->
        <div class="p-5 space-y-3.5 text-[13px] leading-5 text-[#101010]">
            <p class="leading-relaxed">
                Apakah Anda yakin ingin membatalkan dan menghapus laporan aduan berikut?
            </p>

            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/70 space-y-1.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[12px] font-medium text-slate-500">Nomor Tiket</span>
                    <span id="cancelModalTicketCode" class="px-2.5 py-0.5 rounded-full bg-[#0F172A] text-white font-mono-tech font-medium text-[12px]">-</span>
                </div>
                <p id="cancelModalDescription" class="text-[13px] text-[#101010] font-medium break-words line-clamp-3 pt-0.5"></p>
            </div>

            <div class="p-3 rounded-2xl bg-red-50 border border-red-200 text-red-900 text-[12px] flex items-start gap-2">
                <svg class="w-4 h-4 text-red-600 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <span>Laporan yang dibatalkan tidak akan diproses oleh Dinas PU dan akan dihapus dari daftar riwayat aktif Anda.</span>
            </div>

            <form id="cancelReportForm" method="POST" action="" class="pt-2 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2">
                @csrf
                @method('DELETE')
                <button type="button" onclick="closeCancelReportModal()"
                    class="px-4 py-2 rounded-full text-[12px] font-medium bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 transition">
                    Tidak, Kembali
                </button>
                <button type="submit" id="btnConfirmCancelReport"
                    class="px-4 py-2 rounded-full text-[12px] font-medium bg-red-600 hover:bg-red-700 text-white transition flex items-center justify-center gap-1.5 shadow-sm">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                    <span id="btnConfirmCancelText">Ya, Hapus Laporan</span>
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    function openCancelReportModal(reportId, ticketCode, description) {
        const modal = document.getElementById('cancelReportModal');
        const form = document.getElementById('cancelReportForm');
        const ticketEl = document.getElementById('cancelModalTicketCode');
        const descEl = document.getElementById('cancelModalDescription');

        if (!modal || !form) return;

        form.action = `{{ url('/warga/reports') }}/${reportId}`;
        if (ticketEl) ticketEl.textContent = ticketCode || '-';
        if (descEl) descEl.textContent = description || '-';

        modal.classList.remove('hidden');
        modal.classList.add('flex');

        const card = document.getElementById('cancelReportModalCard');
        if (card) {
            card.classList.remove('rovix-dialog-bounce');
            void card.offsetWidth;
            card.classList.add('rovix-dialog-bounce');
        }
        const badge = document.getElementById('cancelReportModalBadge');
        if (badge) {
            badge.classList.remove('rovix-vec-badge-error');
            void badge.offsetWidth;
            badge.classList.add('rovix-vec-badge-error');
        }
    }

    function closeCancelReportModal() {
        const modal = document.getElementById('cancelReportModal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('cancelReportModal');
        const form = document.getElementById('cancelReportForm');
        const btnConfirm = document.getElementById('btnConfirmCancelReport');
        const btnText = document.getElementById('btnConfirmCancelText');

        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) {
                    closeCancelReportModal();
                }
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeCancelReportModal();
            }
        });

        if (form && btnConfirm) {
            form.addEventListener('submit', function () {
                btnConfirm.disabled = true;
                btnConfirm.classList.add('opacity-75', 'cursor-not-allowed');
                if (btnText) btnText.textContent = 'Membatalkan...';
            });
        }
    });
</script>
