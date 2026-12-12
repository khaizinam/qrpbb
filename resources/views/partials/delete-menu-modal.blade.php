<!-- Delete Menu Confirmation Modal -->
<div id="delete-menu-modal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="delete-menu-modal-title"
     onclick="if (event.target === this) closeDeleteMenuModal()"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
    <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
        <div class="mb-4 flex items-start justify-between gap-3">
            <div class="flex items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                    </svg>
                </div>
                <div>
                    <h3 id="delete-menu-modal-title" class="text-lg font-bold text-slate-900">Xác nhận xóa menu</h3>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Hành động này sẽ xóa vĩnh viễn dữ liệu khỏi database và không thể hoàn tác.
                    </p>
                </div>
            </div>
            <button type="button"
                    onclick="closeDeleteMenuModal()"
                    aria-label="Đóng"
                    class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50/70 p-3.5 text-sm text-rose-900">
            <p>
                Bạn có chắc chắn muốn xóa menu
                <span id="delete-menu-name" class="font-bold"></span>?
            </p>
            <p id="delete-menu-summary" class="mt-1.5 text-xs text-rose-700"></p>
        </div>

        <form id="delete-menu-form" method="POST" action="" class="flex items-center justify-end gap-2">
            @csrf
            @method('DELETE')
            <button type="button"
                    id="delete-menu-cancel-btn"
                    onclick="closeDeleteMenuModal()"
                    class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Hủy
            </button>
            <button type="submit"
                    class="rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-rose-700">
                Xóa vĩnh viễn
            </button>
        </form>
    </div>
</div>

<script>
    function openDeleteMenuModal(trigger) {
        const modal = document.getElementById('delete-menu-modal');
        const form = document.getElementById('delete-menu-form');
        const nameEl = document.getElementById('delete-menu-name');
        const summaryEl = document.getElementById('delete-menu-summary');

        const actionUrl = trigger.dataset.deleteUrl || '';
        const menuTitle = trigger.dataset.menuTitle || '';
        const itemsCount = Number(trigger.dataset.itemsCount || 0);
        const billsCount = Number(trigger.dataset.billsCount || 0);
        const ordersCount = Number(trigger.dataset.ordersCount || 0);

        form.action = actionUrl;
        nameEl.textContent = '"' + menuTitle + '"';
        summaryEl.textContent = 'Toàn bộ dữ liệu liên quan (' + itemsCount + ' món, ' + billsCount + ' bill, ' + ordersCount + ' đơn chính thức và các đơn nháp nếu có) sẽ bị xóa khỏi hệ thống.';

        modal.classList.remove('hidden');
        modal.classList.add('flex');

        const cancelBtn = document.getElementById('delete-menu-cancel-btn');
        if (cancelBtn) {
            cancelBtn.focus();
        }
    }

    function closeDeleteMenuModal() {
        const modal = document.getElementById('delete-menu-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            const modal = document.getElementById('delete-menu-modal');
            if (modal && !modal.classList.contains('hidden')) {
                closeDeleteMenuModal();
            }
        }
    });
</script>
