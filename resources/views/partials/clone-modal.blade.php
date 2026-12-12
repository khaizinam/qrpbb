<!-- Clone Menu Modal -->
<div id="clone-menu-modal"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
    <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
        <div class="mb-4 flex items-start justify-between gap-3">
            <div>
                <h3 class="text-lg font-bold text-slate-900">Clone Menu Đặt Món</h3>
                <p class="mt-0.5 text-xs text-slate-500">
                    Copy toàn bộ danh sách món sang menu mới (giữ nguyên tên &amp; giá VND, không copy đơn cũ).
                </p>
            </div>
            <button type="button"
                    onclick="closeCloneModal()"
                    class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form id="clone-menu-form" method="POST" action="" class="space-y-4">
            @csrf
            <div>
                <label for="clone-title" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Tiêu đề menu mới <span class="text-rose-500">*</span>
                </label>
                <input id="clone-title"
                       name="title"
                       type="text"
                       required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
            </div>

            <div>
                <label for="clone-date" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Ngày đặt món <span class="text-rose-500">*</span>
                </label>
                <input id="clone-date"
                       name="menu_date"
                       type="date"
                       required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="clone-opens-at" class="mb-1 block text-xs font-medium text-slate-700">Tự động mở (tùy chọn)</label>
                    <input id="clone-opens-at" name="opens_at" type="datetime-local" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-900">
                </div>
                <div>
                    <label for="clone-closes-at" class="mb-1 block text-xs font-medium text-slate-700">Tự động khóa (tùy chọn)</label>
                    <input id="clone-closes-at" name="closes_at" type="datetime-local" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-900">
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button"
                        onclick="closeCloneModal()"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Hủy
                </button>
                <button type="submit"
                        class="rounded-xl bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-700">
                    Clone toàn bộ món
                </button>
            </div>
        </form>
    </div>
</div>

<!-- New Bill (Reuse Same Menu) Modal -->
<div id="new-bill-modal"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
    <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
        <div class="mb-4 flex items-start justify-between gap-3">
            <div>
                <h3 class="text-lg font-bold text-slate-900">Mở Đợt Bill Mới (Tái sử dụng Menu)</h3>
                <p class="mt-0.5 text-xs text-slate-500">
                    Giữ nguyên link chia sẻ và toàn bộ món của menu này; các đơn mới sẽ tách sang bill mới.
                </p>
            </div>
            <button type="button"
                    onclick="closeNewBillModal()"
                    class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form id="new-bill-form" method="POST" action="" class="space-y-4">
            @csrf
            <div>
                <label for="new-bill-title" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Tên / Đợt Bill mới <span class="text-rose-500">*</span>
                </label>
                <input id="new-bill-title"
                       name="title"
                       type="text"
                       required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
            </div>

            <div>
                <label for="new-bill-date" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Ngày của Bill <span class="text-rose-500">*</span>
                </label>
                <input id="new-bill-date"
                       name="bill_date"
                       type="date"
                       required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="new-bill-opens-at" class="mb-1 block text-xs font-medium text-slate-700">Tự động mở (tùy chọn)</label>
                    <input id="new-bill-opens-at" name="opens_at" type="datetime-local" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-900">
                </div>
                <div>
                    <label for="new-bill-closes-at" class="mb-1 block text-xs font-medium text-slate-700">Tự động khóa (tùy chọn)</label>
                    <input id="new-bill-closes-at" name="closes_at" type="datetime-local" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-900">
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button"
                        onclick="closeNewBillModal()"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Hủy
                </button>
                <button type="submit"
                        class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700">
                    Tạo Bill &amp; Mở Menu
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openCloneModal(actionUrl, defaultTitle, defaultDate) {
        const modal = document.getElementById('clone-menu-modal');
        document.getElementById('clone-menu-form').action = actionUrl;
        document.getElementById('clone-title').value = defaultTitle;
        document.getElementById('clone-date').value = defaultDate;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeCloneModal() {
        const modal = document.getElementById('clone-menu-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function openNewBillModal(actionUrl, defaultTitle, defaultDate) {
        const modal = document.getElementById('new-bill-modal');
        document.getElementById('new-bill-form').action = actionUrl;
        document.getElementById('new-bill-title').value = defaultTitle;
        document.getElementById('new-bill-date').value = defaultDate;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeNewBillModal() {
        const modal = document.getElementById('new-bill-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function copyText(text, btn) {
        const markCopied = () => {
            if (!btn) return;
            const original = btn.innerHTML;
            btn.innerText = 'Đã copy!';
            setTimeout(() => { btn.innerHTML = original; }, 1800);
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(markCopied).catch(() => fallbackCopyText(text, markCopied));
        } else {
            fallbackCopyText(text, markCopied);
        }
    }

    function fallbackCopyText(text, callback) {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try {
            document.execCommand('copy');
            callback();
        } catch (e) {}
        document.body.removeChild(ta);
    }
</script>
