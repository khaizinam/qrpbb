@extends('layouts.app')

@section('title', 'Tạo Menu Đặt Món - Group Order QR')
@section('page_title', 'Tạo Menu Đặt Món Mới')

@section('content')
    <form method="POST" action="{{ route('menus.store') }}" class="space-y-6">
        @csrf

        <!-- Menu Info -->
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
            <h2 class="text-base font-bold text-slate-900">Thông tin Menu</h2>
            <p class="mt-1 text-xs text-slate-500">Bạn có thể tái sử dụng menu này nhiều ngày (mỗi ngày tạo 1 bill mới) hoặc clone nhanh sang menu mới.</p>

            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label for="title" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Tiêu đề Menu <span class="text-rose-500">*</span>
                    </label>
                    <input id="title"
                           name="title"
                           type="text"
                           required
                           value="{{ old('title') }}"
                           placeholder="VD: Cơm trưa Văn phòng - Quán Cô Ba"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                </div>

                <div>
                    <label for="menu_date" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Ngày đặt <span class="text-rose-500">*</span>
                    </label>
                    <input id="menu_date"
                           name="menu_date"
                           type="date"
                           required
                           value="{{ old('menu_date', $defaultDate) }}"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                </div>
            </div>

            <div class="mt-4">
                <label for="description" class="mb-1.5 block text-sm font-medium text-slate-700">Ghi chú chung cho nhóm (tùy chọn)</label>
                <textarea id="description"
                          name="description"
                          rows="2"
                          placeholder="VD: Chốt đơn lúc 11:15, ship chia đều hoặc miễn phí..."
                          class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">{{ old('description') }}</textarea>
            </div>

            <!-- Auto Open / Close Schedule -->
            <div class="mt-4 grid grid-cols-1 gap-4 border-t border-slate-100 pt-4 sm:grid-cols-2">
                <div>
                    <label for="opens_at" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Tự động mở đặt món (tùy chọn)
                    </label>
                    <input id="opens_at"
                           name="opens_at"
                           type="datetime-local"
                           value="{{ old('opens_at') }}"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                    <p class="mt-1 text-xs text-slate-400">Để trống nếu muốn mở ngay sau khi tạo.</p>
                </div>

                <div>
                    <label for="closes_at" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Tự động khóa không cho đặt (tùy chọn)
                    </label>
                    <input id="closes_at"
                           name="closes_at"
                           type="datetime-local"
                           value="{{ old('closes_at') }}"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                    <p class="mt-1 text-xs text-slate-400">Đến giờ này menu sẽ tự khóa đơn mới.</p>
                </div>
            </div>
        </div>

        <!-- Quick Initial Items (Name + VND Price only) -->
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Danh sách món ăn / đồ uống</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Chỉ cần nhập Tên món và Giá tiền (VND). Không cần hình ảnh hay giảm giá.</p>
                </div>
                <button type="button"
                        onclick="addItemRow()"
                        class="rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-xs font-semibold text-brand-700 hover:bg-brand-100">
                    + Thêm dòng món
                </button>
            </div>

            <div id="initial-items-container" class="mt-4 space-y-3">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-12 item-row">
                    <div class="sm:col-span-7">
                        <input name="items[0][name]"
                               type="text"
                               placeholder="Tên món (VD: Cơm sườn bì chả)"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none">
                    </div>
                    <div class="sm:col-span-4">
                        <input name="items[0][price]"
                               type="number"
                               min="0"
                               step="1000"
                               placeholder="Giá tiền VND (VD: 45000)"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none">
                    </div>
                    <div class="sm:col-span-1 flex items-center">
                        <button type="button"
                                onclick="this.closest('.item-row').remove()"
                                class="w-full rounded-xl border border-slate-200 py-2.5 text-xs font-medium text-slate-500 hover:bg-rose-50 hover:text-rose-600">
                            Xóa
                        </button>
                    </div>
                </div>
            </div>

            <!-- Bulk Text Input (Split by line & |) -->
            <div class="mt-6 border-t border-slate-200 pt-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <label for="bulk_items" class="block text-sm font-bold text-slate-800">
                            Hoặc nhập nhanh nhiều món dạng text (tự cắt theo dòng &amp; dấu <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">|</code>)
                        </label>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Mỗi món 1 dòng theo mẫu <code class="rounded bg-slate-100 px-1 py-0.5">Tên món | Giá VND</code>. Có thể bấm "Tách thành dòng form" để chỉnh sửa từng món hoặc bấm thẳng "Lưu &amp; Tạo Menu".
                        </p>
                    </div>
                    <button type="button"
                            onclick="splitBulkToRows()"
                            class="rounded-xl border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                        Tách thành dòng form
                    </button>
                </div>

                <textarea id="bulk_items"
                          name="bulk_items"
                          rows="5"
                          placeholder="Cơm tấm | 30000&#10;Cơm sườn trứng | 35000&#10;Trà đá | 5000"
                          class="mt-3 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-mono text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">{{ old('bulk_items') }}</textarea>
                <p id="bulk-split-feedback" class="mt-1 hidden text-xs font-medium"></p>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-slate-500">
                Thông tin tài khoản ngân hàng VietQR được lấy tự động từ <a href="{{ route('settings.edit') }}" class="font-semibold text-brand-600 hover:underline">Cài đặt &amp; SePay</a>.
            </p>
            <div class="flex items-center gap-3">
                <a href="{{ route('dashboard') }}"
                   class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Quay lại
                </a>
                <button type="submit"
                        class="rounded-xl bg-brand-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-700">
                    Lưu &amp; Tạo Menu
                </button>
            </div>
        </div>
    </form>

    <script>
        let itemIndex = 1;
        function addItemRow(nameVal = '', priceVal = '') {
            const container = document.getElementById('initial-items-container');
            const idx = itemIndex++;
            const row = document.createElement('div');
            row.className = 'grid grid-cols-1 gap-3 sm:grid-cols-12 item-row';
            row.innerHTML = `
                <div class="sm:col-span-7">
                    <input name="items[${idx}][name]" type="text" placeholder="Tên món"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none">
                </div>
                <div class="sm:col-span-4">
                    <input name="items[${idx}][price]" type="number" min="0" step="1000" placeholder="Giá tiền VND"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none">
                </div>
                <div class="sm:col-span-1 flex items-center">
                    <button type="button" onclick="this.closest('.item-row').remove()"
                            class="w-full rounded-xl border border-slate-200 py-2.5 text-xs font-medium text-slate-500 hover:bg-rose-50 hover:text-rose-600">
                        Xóa
                    </button>
                </div>
            `;
            row.querySelector(`input[name="items[${idx}][name]"]`).value = nameVal;
            row.querySelector(`input[name="items[${idx}][price]"]`).value = priceVal;
            container.appendChild(row);
        }

        function splitBulkToRows() {
            const textarea = document.getElementById('bulk_items');
            const feedback = document.getElementById('bulk-split-feedback');
            const raw = (textarea?.value || '').trim();
            if (!raw) return;

            const lines = raw.split(/\r?\n/).map(l => l.trim()).filter(Boolean);
            const parsed = [];
            for (let i = 0; i < lines.length; i++) {
                const pipeIdx = lines[i].indexOf('|');
                if (pipeIdx === -1) {
                    feedback.className = 'mt-1 text-xs font-medium text-rose-600';
                    feedback.innerText = `Dòng ${i + 1} chưa có dấu "|": ${lines[i]}`;
                    return;
                }
                const name = lines[i].slice(0, pipeIdx).trim();
                const priceDigits = lines[i].slice(pipeIdx + 1).replace(/[^\d]/g, '');
                if (!name || !priceDigits) {
                    feedback.className = 'mt-1 text-xs font-medium text-rose-600';
                    feedback.innerText = `Dòng ${i + 1} thiếu tên món hoặc giá hợp lệ: ${lines[i]}`;
                    return;
                }
                parsed.push({ name, price: priceDigits });
            }

            // Remove empty first placeholder row if untouched
            const existingRows = document.querySelectorAll('#initial-items-container .item-row');
            existingRows.forEach((row) => {
                const n = row.querySelector('input[type="text"]')?.value.trim();
                const p = row.querySelector('input[type="number"]')?.value.trim();
                if (!n && !p) row.remove();
            });

            parsed.forEach(item => addItemRow(item.name, item.price));
            textarea.value = '';
            feedback.className = 'mt-1 text-xs font-medium text-emerald-600';
            feedback.innerText = `Đã tách ${parsed.length} món thành các dòng form ở trên.`;
        }
    </script>
@endsection
