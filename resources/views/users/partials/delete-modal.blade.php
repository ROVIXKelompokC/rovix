<!-- Dialog Pop-up Konfirmasi Hapus / Nonaktifkan Akun Pengguna -->
<div id="deleteUserModal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-[2px] p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="deleteUserModalTitle"
    aria-describedby="deleteUserModalDesc">
    <div class="w-full max-w-md rounded-[20px] bg-white ring-1 ring-slate-900/10 shadow-2xl overflow-hidden">
        <!-- Header Dialog -->
        <div class="px-5 py-4 bg-[#0F172A] text-white flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-full bg-red-500/20 border border-red-400/40 text-red-300 flex items-center justify-center shrink-0" aria-hidden="true">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 6h18"/>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/>
                        <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                        <line x1="10" y1="11" x2="10" y2="17"/>
                        <line x1="14" y1="11" x2="14" y2="17"/>
                    </svg>
                </div>
                <h3 id="deleteUserModalTitle" class="font-medium text-[15px] text-white truncate">
                    Konfirmasi Hapus Akun Pengguna
                </h3>
            </div>
            <button type="button" id="closeDeleteUserModalBtn" aria-label="Tutup dialog konfirmasi"
                class="p-1.5 rounded-full text-slate-400 hover:text-white hover:bg-white/10 transition cursor-pointer focus:outline-none">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        <!-- Isi Dialog -->
        <div class="p-5 space-y-4 text-[13px] leading-5 text-[#101010]">
            <p id="deleteUserModalDesc" class="text-slate-600">
                Apakah Anda yakin ingin menghapus dan menonaktifkan akun pengguna berikut dari sistem ROVIX?
            </p>

            <!-- Ringkasan Akun Target -->
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 space-y-1.5">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p id="deleteUserModalName" class="font-medium text-[14px] text-[#101010] break-words">-</p>
                        <p id="deleteUserModalEmail" class="font-mono-tech text-[12px] text-slate-500 break-all">-</p>
                    </div>
                    <span id="deleteUserModalRole"
                        class="px-2.5 py-0.5 rounded-full bg-[#0F172A] text-white font-medium text-[11px] uppercase shrink-0">
                        -
                    </span>
                </div>
                <p class="text-[12px] text-slate-600 pt-1.5 border-t border-slate-200/70">
                    Wilayah Tugas: <span id="deleteUserModalDistrict" class="font-medium text-[#101010]">-</span>
                </p>
            </div>

            <!-- Peringatan Khusus SPK Aktif -->
            <div id="deleteUserActiveSpkWarning" class="hidden p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-amber-950 text-[12px] leading-relaxed">
                <p class="font-medium">Perhatian: Akun masih memiliki <span id="deleteUserActiveSpkCount" class="font-mono-tech">0</span> SPK aktif.</p>
                <p class="mt-0.5 text-amber-800">Sistem akan menolak penghapusan akun petugas yang masih memegang SPK aktif (assigned atau in_progress).</p>
            </div>

            <!-- Catatan Dampak Soft Delete -->
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/70 text-[12px] text-slate-600 leading-relaxed">
                Akun yang dihapus (soft delete) akan hilang dari daftar pengguna aktif dan tidak dapat lagi digunakan untuk login, sementara riwayat laporan dan SPK sebelumnya tetap tersimpan.
            </div>

            <!-- Form Konfirmasi DELETE -->
            <form id="deleteUserForm" method="POST" action="" class="pt-1 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2">
                @csrf
                @method('DELETE')
                <button type="button" id="cancelDeleteUserBtn"
                    class="px-4 py-2 rounded-full text-[12px] font-medium bg-white hover:bg-slate-50 text-[#101010] border border-slate-200 transition cursor-pointer">
                    Batal
                </button>
                <button type="submit" id="confirmDeleteUserBtn"
                    class="px-4 py-2 rounded-full text-[12px] font-medium bg-red-600 hover:bg-red-700 text-white transition cursor-pointer">
                    <span id="confirmDeleteUserText">Ya, Hapus Akun</span>
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('deleteUserModal');
        const form = document.getElementById('deleteUserForm');
        const nameEl = document.getElementById('deleteUserModalName');
        const emailEl = document.getElementById('deleteUserModalEmail');
        const roleEl = document.getElementById('deleteUserModalRole');
        const districtEl = document.getElementById('deleteUserModalDistrict');
        const spkWarnEl = document.getElementById('deleteUserActiveSpkWarning');
        const spkCountEl = document.getElementById('deleteUserActiveSpkCount');
        const closeBtn = document.getElementById('closeDeleteUserModalBtn');
        const cancelBtn = document.getElementById('cancelDeleteUserBtn');
        const confirmBtn = document.getElementById('confirmDeleteUserBtn');
        const confirmText = document.getElementById('confirmDeleteUserText');

        let lastTriggerEl = null;

        function openModal(trigger) {
            if (!modal || !form) return;

            lastTriggerEl = trigger;
            const deleteUrl = trigger.getAttribute('data-delete-url') || '';
            const userName = trigger.getAttribute('data-user-name') || '-';
            const userEmail = trigger.getAttribute('data-user-email') || '-';
            const userRole = trigger.getAttribute('data-user-role') || '-';
            const userDistrict = trigger.getAttribute('data-user-district') || 'Lintas Wilayah / Umum';
            const activeSpk = parseInt(trigger.getAttribute('data-active-spk') || '0', 10);

            form.action = deleteUrl;
            if (nameEl) nameEl.textContent = userName;
            if (emailEl) emailEl.textContent = userEmail;
            if (roleEl) roleEl.textContent = userRole.toUpperCase();
            if (districtEl) districtEl.textContent = userDistrict;

            if (spkWarnEl && spkCountEl) {
                if (activeSpk > 0) {
                    spkCountEl.textContent = String(activeSpk);
                    spkWarnEl.classList.remove('hidden');
                } else {
                    spkWarnEl.classList.add('hidden');
                }
            }

            if (confirmBtn) {
                confirmBtn.disabled = false;
                confirmBtn.classList.remove('opacity-75', 'cursor-not-allowed');
            }
            if (confirmText) {
                confirmText.textContent = 'Ya, Hapus Akun';
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            if (cancelBtn) cancelBtn.focus();
        }

        function closeModal() {
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            if (lastTriggerEl && typeof lastTriggerEl.focus === 'function') {
                lastTriggerEl.focus();
            }
        }

        document.querySelectorAll('[data-delete-user-trigger]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openModal(btn);
            });
        });

        if (closeBtn) closeBtn.addEventListener('click', closeModal);
        if (cancelBtn) cancelBtn.addEventListener('click', closeModal);

        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) {
                    closeModal();
                }
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                closeModal();
            }
        });

        if (form && confirmBtn) {
            form.addEventListener('submit', function () {
                confirmBtn.disabled = true;
                confirmBtn.classList.add('opacity-75', 'cursor-not-allowed');
                if (confirmText) confirmText.textContent = 'Menghapus...';
            });
        }
    });
</script>
