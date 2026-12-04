<!-- Dialog Pop-up Konfirmasi Hapus / Nonaktifkan Akun Pengguna -->
<div id="deleteUserModal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="deleteUserModalTitle"
    aria-describedby="deleteUserModalDesc">
    <div class="w-full max-w-md rounded-lg bg-[#F4F1EA] border border-[#263B36]/20 shadow-xl overflow-hidden">
        <!-- Header Dialog -->
        <div class="px-4 sm:px-5 py-3.5 bg-[#263B36] text-[#E9E5DA] flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-7 h-7 rounded bg-[#C76B45]/25 border border-[#C76B45]/50 text-[#E9E5DA] flex items-center justify-center shrink-0" aria-hidden="true">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 6h18"/>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/>
                        <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                        <line x1="10" y1="11" x2="10" y2="17"/>
                        <line x1="14" y1="11" x2="14" y2="17"/>
                    </svg>
                </div>
                <h3 id="deleteUserModalTitle" class="font-bold text-xs sm:text-sm text-white truncate">
                    Konfirmasi Hapus Akun Pengguna
                </h3>
            </div>
            <button type="button" id="closeDeleteUserModalBtn" aria-label="Tutup dialog konfirmasi"
                class="p-1.5 rounded text-[#A7B5A0] hover:text-white hover:bg-white/10 transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-[#A7B5A0]/50">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        <!-- Isi Dialog -->
        <div class="p-4 sm:p-5 space-y-3.5 text-xs text-[#353A37]">
            <p id="deleteUserModalDesc" class="leading-relaxed">
                Apakah Anda yakin ingin menghapus dan menonaktifkan akun pengguna berikut dari sistem ROVIX?
            </p>

            <!-- Ringkasan Akun Target -->
            <div class="p-3.5 rounded-lg bg-white border border-[#263B36]/15 space-y-1.5">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p id="deleteUserModalName" class="font-bold text-sm text-[#263B36] break-words">-</p>
                        <p id="deleteUserModalEmail" class="font-mono-tech text-[11px] text-[#353A37]/75 break-all">-</p>
                    </div>
                    <span id="deleteUserModalRole"
                        class="px-2 py-0.5 rounded bg-[#263B36] text-[#E9E5DA] font-mono-tech font-semibold text-[10px] uppercase shrink-0">
                        -
                    </span>
                </div>
                <p class="text-[11px] text-[#353A37]/80 pt-1 border-t border-[#263B36]/10">
                    Wilayah Tugas: <span id="deleteUserModalDistrict" class="font-semibold text-[#263B36]">-</span>
                </p>
            </div>

            <!-- Peringatan Khusus SPK Aktif (ditampilkan jika petugas memiliki SPK aktif) -->
            <div id="deleteUserActiveSpkWarning" class="hidden p-3 rounded bg-[#C76B45]/15 border-l-2 border-[#C76B45] text-[#263B36] text-[11px] leading-relaxed">
                <p class="font-bold">Perhatian: Akun masih memiliki <span id="deleteUserActiveSpkCount" class="font-mono-tech">0</span> SPK aktif.</p>
                <p class="mt-0.5 text-[#353A37]/85">Sistem akan menolak penghapusan akun petugas yang masih memegang SPK aktif (assigned atau in_progress).</p>
            </div>

            <!-- Catatan Dampak Soft Delete -->
            <div class="p-3 rounded bg-[#E9E5DA] border border-[#263B36]/15 text-[11px] text-[#353A37]/90 leading-relaxed">
                Akun yang dihapus (soft delete) akan hilang dari daftar pengguna aktif dan tidak dapat lagi digunakan untuk login, sementara riwayat laporan dan SPK sebelumnya tetap tersimpan.
            </div>

            <!-- Form Konfirmasi DELETE -->
            <form id="deleteUserForm" method="POST" action="" class="pt-1 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2">
                @csrf
                @method('DELETE')
                <button type="button" id="cancelDeleteUserBtn"
                    class="px-4 py-2.5 rounded text-xs font-semibold bg-white hover:bg-[#263B36]/10 text-[#263B36] border border-[#263B36]/25 transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-[#263B36]/30">
                    Batal
                </button>
                <button type="submit" id="confirmDeleteUserBtn"
                    class="px-4 py-2.5 rounded text-xs font-bold bg-[#C76B45] hover:bg-[#b25c39] text-white transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-[#C76B45]/40">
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
