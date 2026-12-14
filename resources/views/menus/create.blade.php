@extends('layouts.app')

@section('title', 'Tạo Menu Đặt Món - Group Order QR')
@section('page_title', 'Tạo Menu Đặt Món Mới')

@section('content')
    @php
        $initialBankItems = $bankTemplates->getCollection()->map(fn ($tpl) => [
            'id' => $tpl->id,
            'title' => $tpl->title,
            'creator_username' => $tpl->user?->username ?: ($tpl->user?->name ?? 'unknown'),
            'is_own' => $tpl->user_id === auth()->id(),
            'items_count' => (int) $tpl->items_count,
            'created_at' => $tpl->created_at?->format('d/m/Y'),
        ])->values();

        $initialSelectedTemplate = $selectedTemplate ? [
            'id' => $selectedTemplate->id,
            'title' => $selectedTemplate->title,
            'creator_username' => $selectedTemplate->user?->username ?: ($selectedTemplate->user?->name ?? 'unknown'),
            'items_count' => (int) $selectedTemplate->items_count,
        ] : null;
    @endphp

    <form method="POST" action="{{ route('menus.store') }}" class="space-y-6">
        @csrf
        <input type="hidden" id="template_menu_id" name="template_menu_id" value="{{ old('template_menu_id', $selectedTemplate?->id) }}">

        <!-- Menu Bank (Collapsible Starred Templates) -->
        <div class="rounded-2xl border border-amber-200/90 bg-gradient-to-br from-amber-50/60 via-white to-white p-4 shadow-2xs sm:p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <button type="button"
                        onclick="toggleMenuBank()"
                        class="flex flex-1 items-center gap-3 text-left">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-600">
                        <svg class="h-5 w-5 fill-amber-500 text-amber-500" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-bold text-slate-900">Ngân hàng Menu mẫu</h2>
                            <span id="menu-bank-total-badge" class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                {{ number_format($bankTemplates->total()) }} mẫu có sẵn
                            </span>
                        </div>
                        <p class="mt-0.5 text-xs text-slate-600">
                            Chọn nhanh các menu đã được đánh dấu sao (VD: Ngô Gia, Highlands...) để clone toàn bộ danh sách món chỉ trong 1 bước.
                        </p>
                    </div>
                </button>

                <button type="button"
                        id="menu-bank-toggle-btn"
                        aria-expanded="false"
                        aria-controls="menu-bank-body"
                        onclick="toggleMenuBank()"
                        class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl border border-amber-300 bg-white px-3.5 py-2 text-xs font-semibold text-amber-800 shadow-2xs transition hover:bg-amber-50">
                    <span id="menu-bank-toggle-label">Mở ngân hàng menu</span>
                    <svg id="menu-bank-toggle-chevron" class="h-4 w-4 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
            </div>

            <!-- Selected Template Banner (stays visible even when bank is collapsed) -->
            <div id="selected-template-banner"
                 class="{{ $initialSelectedTemplate ? '' : 'hidden' }} mt-4 flex flex-col gap-3 rounded-xl border border-emerald-200 bg-emerald-50/90 p-3.5 sm:flex-row sm:items-center sm:justify-between">
                <div class="text-xs text-emerald-900">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="rounded-full bg-emerald-600 px-2 py-0.5 text-[11px] font-semibold text-white">Đã chọn mẫu</span>
                        <span id="selected-template-title" class="text-sm font-bold text-slate-900">{{ $initialSelectedTemplate['title'] ?? '' }}</span>
                        <span class="text-slate-600">&bull; Tạo bởi <span id="selected-template-creator" class="font-semibold text-slate-800">{{ isset($initialSelectedTemplate['creator_username']) ? '@' . $initialSelectedTemplate['creator_username'] : '' }}</span></span>
                        <span class="text-slate-600">&bull; <span id="selected-template-count" class="font-semibold text-emerald-700">{{ $initialSelectedTemplate['items_count'] ?? 0 }} món</span></span>
                    </div>
                    <p class="mt-1 text-xs text-emerald-800">
                        Toàn bộ danh sách món của mẫu này sẽ được tự động clone sang menu mới khi bạn bấm <strong>Lưu &amp; Tạo Menu</strong>. Nếu bạn tìm kiếm menu khác mà chưa bấm "Chọn mẫu", lựa chọn hiện tại vẫn được giữ nguyên.
                    </p>
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <button type="button"
                            onclick="setMenuBankExpanded(true, true)"
                            class="rounded-lg border border-amber-300 bg-white px-3 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-50">
                        Đổi mẫu
                    </button>
                    <button type="button"
                            onclick="previewSelectedTemplate()"
                            class="rounded-lg border border-emerald-300 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-100">
                        Xem món
                    </button>
                    <button type="button"
                            onclick="clearSelectedTemplate()"
                            class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">
                        Bỏ chọn
                    </button>
                </div>
            </div>

            <!-- Collapsible Body (collapsed by default) -->
            <div id="menu-bank-body" class="mt-4 hidden border-t border-amber-200/70 pt-4">
                <div class="flex w-full items-center gap-2 sm:max-w-md">
                    <div class="relative flex-1">
                        <input id="menu-bank-search"
                               type="text"
                               placeholder="Tìm theo tên menu mẫu..."
                               autocomplete="off"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs text-slate-900 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/20">
                    </div>
                    <button type="button"
                            id="menu-bank-search-btn"
                            onclick="searchMenuBank(1)"
                            class="shrink-0 rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                        Tìm
                    </button>
                </div>

                <!-- Menu Bank Cards -->
                <div id="menu-bank-list" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @forelse ($initialBankItems as $tpl)
                        @php
                            $isSelectedTpl = ($initialSelectedTemplate['id'] ?? null) === $tpl['id'];
                        @endphp
                        <div class="menu-bank-card flex flex-col justify-between gap-3 rounded-xl border p-3.5 transition {{ $isSelectedTpl ? 'border-emerald-400 bg-emerald-50/50 ring-2 ring-emerald-500/20' : 'border-slate-200 bg-white hover:border-amber-300 hover:shadow-2xs' }}"
                             data-template-id="{{ $tpl['id'] }}">
                            <div class="min-w-0 space-y-1">
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="truncate text-sm font-bold text-slate-900" title="{{ $tpl['title'] }}">{{ $tpl['title'] }}</h3>
                                    <span class="shrink-0 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800">
                                        {{ number_format($tpl['items_count']) }} món
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500">
                                    Tạo bởi: <span class="font-semibold text-slate-700">{{ '@' . $tpl['creator_username'] }}</span>
                                    @if ($tpl['is_own'])
                                        <span class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">Của bạn</span>
                                    @endif
                                </p>
                            </div>
                            <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-2.5">
                                <button type="button"
                                        onclick='previewBankTemplate({{ $tpl["id"] }})'
                                        class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                    Xem món
                                </button>
                                <button type="button"
                                        onclick='selectBankTemplate(@json($tpl))'
                                        class="rounded-lg px-3 py-1.5 text-xs font-semibold text-white {{ $isSelectedTpl ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-amber-500 hover:bg-amber-600' }}">
                                    {{ $isSelectedTpl ? 'Đã chọn' : 'Chọn mẫu' }}
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full rounded-xl border border-dashed border-slate-200 bg-white/80 p-5 text-center text-xs text-slate-500">
                            Chưa có menu mẫu nào được đánh dấu sao. Bạn có thể tự tạo menu bên dưới và gắn sao để chia sẻ vào ngân hàng menu!
                        </div>
                    @endforelse
                </div>

                <!-- Menu Bank Pagination -->
                <div id="menu-bank-pagination"
                     class="{{ $bankTemplates->lastPage() > 1 ? '' : 'hidden' }} mt-4 flex items-center justify-between border-t border-slate-200/70 pt-3 text-xs text-slate-600">
                    <button type="button"
                            id="menu-bank-prev"
                            onclick="searchMenuBank(bankState.currentPage - 1)"
                            class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                            {{ $bankTemplates->currentPage() <= 1 ? 'disabled' : '' }}>
                        &larr; Trang trước
                    </button>
                    <span id="menu-bank-page-info">
                        Trang {{ $bankTemplates->currentPage() }} / {{ $bankTemplates->lastPage() }}
                    </span>
                    <button type="button"
                            id="menu-bank-next"
                            onclick="searchMenuBank(bankState.currentPage + 1)"
                            class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                            {{ $bankTemplates->currentPage() >= $bankTemplates->lastPage() ? 'disabled' : '' }}>
                        Trang sau &rarr;
                    </button>
                </div>
            </div>
        </div>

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
                           value="{{ old('title', $selectedTemplate?->title) }}"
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

            <label class="mt-4 flex cursor-pointer items-start gap-2.5 rounded-xl border border-amber-200/80 bg-amber-50/50 p-3.5 text-sm text-slate-800">
                <input type="checkbox"
                       name="is_starred"
                       value="1"
                       {{ old('is_starred') ? 'checked' : '' }}
                       class="mt-0.5 h-4 w-4 rounded border-slate-300 text-amber-500 focus:ring-amber-500">
                <span>
                    <span class="font-semibold text-slate-900">Đánh dấu sao (Chia sẻ vào Ngân hàng Menu mẫu)</span>
                    <span class="mt-0.5 block text-xs text-slate-600">Cho phép người dùng khác nhìn thấy và clone danh sách món của menu này để tiết kiệm thời gian.</span>
                </span>
            </label>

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
                    <p class="mt-0.5 text-xs text-slate-500">Chỉ cần nhập Tên món và Giá tiền (VND). Nếu đã chọn menu mẫu ở trên, phần này là tùy chọn để thêm món bổ sung.</p>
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

    <!-- Menu Bank Preview Modal -->
    <div id="bank-preview-modal"
         role="dialog"
         aria-modal="true"
         aria-labelledby="bank-preview-title"
         onclick="if (event.target === this) closeBankPreviewModal()"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
        <div class="flex max-h-[85vh] w-full max-w-2xl flex-col rounded-2xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-start justify-between gap-3 border-b border-slate-200 p-5">
                <div class="min-w-0">
                    <h3 id="bank-preview-title" class="truncate text-lg font-bold text-slate-900">Xem trước Menu mẫu</h3>
                    <p id="bank-preview-meta" class="mt-0.5 text-xs text-slate-500"></p>
                </div>
                <button type="button"
                        onclick="closeBankPreviewModal()"
                        aria-label="Đóng"
                        class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-5">
                <div id="bank-preview-body" class="space-y-1.5 text-sm text-slate-700"></div>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-slate-200 p-4">
                <button type="button"
                        onclick="closeBankPreviewModal()"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Đóng
                </button>
                <button type="button"
                        id="bank-preview-select-btn"
                        onclick="selectPreviewedTemplate()"
                        class="rounded-xl bg-amber-500 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-amber-600">
                    Chọn mẫu này
                </button>
            </div>
        </div>
    </div>

    <script>
        const bankSearchUrl = @json(route('menus.bank'));
        const bankItemsBaseUrl = @json(url('/menus/bank'));

        const bankState = {
            currentPage: {{ $bankTemplates->currentPage() }},
            lastPage: {{ $bankTemplates->lastPage() }},
            selected: @json($initialSelectedTemplate),
            previewed: null,
            lastAutoTitle: @json(old('title') ? '' : ($initialSelectedTemplate['title'] ?? '')),
            debounceTimer: null,
        };

        function setMenuBankExpanded(expanded, focusSearch = false) {
            const body = document.getElementById('menu-bank-body');
            const toggleBtn = document.getElementById('menu-bank-toggle-btn');
            const toggleLabel = document.getElementById('menu-bank-toggle-label');
            const chevron = document.getElementById('menu-bank-toggle-chevron');
            if (!body) return;

            if (expanded) {
                body.classList.remove('hidden');
                toggleBtn?.setAttribute('aria-expanded', 'true');
                if (toggleLabel) toggleLabel.textContent = 'Thu gọn';
                chevron?.classList.add('rotate-180');
                if (focusSearch) {
                    document.getElementById('menu-bank-search')?.focus();
                }
            } else {
                body.classList.add('hidden');
                toggleBtn?.setAttribute('aria-expanded', 'false');
                if (toggleLabel) toggleLabel.textContent = 'Mở ngân hàng menu';
                chevron?.classList.remove('rotate-180');
            }
        }

        function toggleMenuBank() {
            const body = document.getElementById('menu-bank-body');
            const isHidden = body ? body.classList.contains('hidden') : true;
            setMenuBankExpanded(isHidden, true);
        }

        function formatVnd(amount) {
            return new Intl.NumberFormat('vi-VN').format(Number(amount || 0)) + ' đ';
        }

        function renderBankCards(items) {
            const listEl = document.getElementById('menu-bank-list');
            listEl.innerHTML = '';

            if (!items || items.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'col-span-full rounded-xl border border-dashed border-slate-200 bg-white/80 p-5 text-center text-xs text-slate-500';
                const q = (document.getElementById('menu-bank-search')?.value || '').trim();
                empty.textContent = q
                    ? 'Không tìm thấy menu mẫu nào khớp với "' + q + '".'
                    : 'Chưa có menu mẫu nào được người dùng khác đánh dấu sao.';
                listEl.appendChild(empty);
                return;
            }

            items.forEach((tpl) => {
                const isSelected = bankState.selected && Number(bankState.selected.id) === Number(tpl.id);

                const card = document.createElement('div');
                card.className = 'menu-bank-card flex flex-col justify-between gap-3 rounded-xl border p-3.5 transition '
                    + (isSelected
                        ? 'border-emerald-400 bg-emerald-50/50 ring-2 ring-emerald-500/20'
                        : 'border-slate-200 bg-white hover:border-amber-300 hover:shadow-2xs');
                card.dataset.templateId = tpl.id;

                const top = document.createElement('div');
                top.className = 'min-w-0 space-y-1';

                const header = document.createElement('div');
                header.className = 'flex items-start justify-between gap-2';

                const titleEl = document.createElement('h3');
                titleEl.className = 'truncate text-sm font-bold text-slate-900';
                titleEl.title = tpl.title;
                titleEl.textContent = tpl.title;

                const countBadge = document.createElement('span');
                countBadge.className = 'shrink-0 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800';
                countBadge.textContent = new Intl.NumberFormat('vi-VN').format(tpl.items_count) + ' món';

                header.appendChild(titleEl);
                header.appendChild(countBadge);

                const creatorP = document.createElement('p');
                creatorP.className = 'text-xs text-slate-500';
                creatorP.appendChild(document.createTextNode('Tạo bởi: '));
                const creatorSpan = document.createElement('span');
                creatorSpan.className = 'font-semibold text-slate-700';
                creatorSpan.textContent = '@' + tpl.creator_username;
                creatorP.appendChild(creatorSpan);
                if (tpl.is_own) {
                    const ownBadge = document.createElement('span');
                    ownBadge.className = 'ml-1 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600';
                    ownBadge.textContent = 'Của bạn';
                    creatorP.appendChild(ownBadge);
                }

                top.appendChild(header);
                top.appendChild(creatorP);

                const actions = document.createElement('div');
                actions.className = 'flex items-center justify-end gap-2 border-t border-slate-100 pt-2.5';

                const previewBtn = document.createElement('button');
                previewBtn.type = 'button';
                previewBtn.className = 'rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50';
                previewBtn.textContent = 'Xem món';
                previewBtn.addEventListener('click', () => previewBankTemplate(tpl.id));

                const selectBtn = document.createElement('button');
                selectBtn.type = 'button';
                selectBtn.className = isSelected
                    ? 'rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700'
                    : 'rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-600';
                selectBtn.textContent = isSelected ? 'Đã chọn' : 'Chọn mẫu';
                selectBtn.addEventListener('click', () => selectBankTemplate(tpl));

                actions.appendChild(previewBtn);
                actions.appendChild(selectBtn);

                card.appendChild(top);
                card.appendChild(actions);
                listEl.appendChild(card);
            });
        }

        function updateCardHighlight() {
            const selectedId = bankState.selected ? Number(bankState.selected.id) : null;
            document.querySelectorAll('#menu-bank-list .menu-bank-card').forEach((card) => {
                const isSelected = selectedId !== null && Number(card.dataset.templateId) === selectedId;
                card.className = 'menu-bank-card flex flex-col justify-between gap-3 rounded-xl border p-3.5 transition '
                    + (isSelected
                        ? 'border-emerald-400 bg-emerald-50/50 ring-2 ring-emerald-500/20'
                        : 'border-slate-200 bg-white hover:border-amber-300 hover:shadow-2xs');
                const buttons = card.querySelectorAll('button');
                const selectBtn = buttons[buttons.length - 1];
                if (selectBtn) {
                    selectBtn.className = isSelected
                        ? 'rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700'
                        : 'rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-600';
                    selectBtn.textContent = isSelected ? 'Đã chọn' : 'Chọn mẫu';
                }
            });
        }

        async function searchMenuBank(page = 1) {
            const searchInput = document.getElementById('menu-bank-search');
            const q = (searchInput?.value || '').trim();
            const targetPage = Math.max(1, page);

            const params = new URLSearchParams();
            if (q) params.set('q', q);
            params.set('page', String(targetPage));

            const listEl = document.getElementById('menu-bank-list');
            listEl.innerHTML = '<div class="col-span-full py-6 text-center text-xs text-slate-500">Đang tìm kiếm ngân hàng menu...</div>';

            try {
                const res = await fetch(bankSearchUrl + '?' + params.toString(), {
                    headers: { 'Accept': 'application/json' },
                });
                if (!res.ok) throw new Error('Request failed');
                const payload = await res.json();

                bankState.currentPage = payload.meta.current_page;
                bankState.lastPage = payload.meta.last_page;

                const totalBadge = document.getElementById('menu-bank-total-badge');
                if (totalBadge) {
                    totalBadge.textContent = new Intl.NumberFormat('vi-VN').format(payload.meta.total) + ' mẫu phù hợp';
                }

                renderBankCards(payload.data);

                const paginationEl = document.getElementById('menu-bank-pagination');
                const pageInfoEl = document.getElementById('menu-bank-page-info');
                const prevBtn = document.getElementById('menu-bank-prev');
                const nextBtn = document.getElementById('menu-bank-next');

                if (payload.meta.last_page > 1) {
                    paginationEl.classList.remove('hidden');
                    pageInfoEl.textContent = 'Trang ' + payload.meta.current_page + ' / ' + payload.meta.last_page;
                    prevBtn.disabled = payload.meta.current_page <= 1;
                    nextBtn.disabled = payload.meta.current_page >= payload.meta.last_page;
                } else {
                    paginationEl.classList.add('hidden');
                }
            } catch (e) {
                listEl.innerHTML = '<div class="col-span-full py-6 text-center text-xs text-rose-600">Không thể tải ngân hàng menu. Vui lòng thử lại.</div>';
            }
        }

        function selectBankTemplate(tpl) {
            bankState.selected = {
                id: tpl.id,
                title: tpl.title,
                creator_username: tpl.creator_username,
                items_count: tpl.items_count,
            };

            document.getElementById('template_menu_id').value = tpl.id;
            document.getElementById('selected-template-title').textContent = tpl.title;
            document.getElementById('selected-template-creator').textContent = '@' + tpl.creator_username;
            document.getElementById('selected-template-count').textContent = new Intl.NumberFormat('vi-VN').format(tpl.items_count) + ' món';
            document.getElementById('selected-template-banner').classList.remove('hidden');

            const titleInput = document.getElementById('title');
            if (titleInput && (!titleInput.value.trim() || titleInput.value.trim() === bankState.lastAutoTitle)) {
                titleInput.value = tpl.title;
                bankState.lastAutoTitle = tpl.title;
            }

            updateCardHighlight();
            setMenuBankExpanded(false);
        }

        function clearSelectedTemplate() {
            const titleInput = document.getElementById('title');
            if (titleInput && bankState.lastAutoTitle && titleInput.value.trim() === bankState.lastAutoTitle) {
                titleInput.value = '';
            }
            bankState.lastAutoTitle = '';
            bankState.selected = null;

            document.getElementById('template_menu_id').value = '';
            document.getElementById('selected-template-banner').classList.add('hidden');
            updateCardHighlight();
        }

        function previewSelectedTemplate() {
            if (bankState.selected && bankState.selected.id) {
                previewBankTemplate(bankState.selected.id);
            }
        }

        async function previewBankTemplate(menuId) {
            const modal = document.getElementById('bank-preview-modal');
            const titleEl = document.getElementById('bank-preview-title');
            const metaEl = document.getElementById('bank-preview-meta');
            const bodyEl = document.getElementById('bank-preview-body');

            bankState.previewed = null;
            titleEl.textContent = 'Đang tải danh sách món...';
            metaEl.textContent = '';
            bodyEl.innerHTML = '<p class="py-6 text-center text-xs text-slate-500">Đang tải dữ liệu...</p>';

            modal.classList.remove('hidden');
            modal.classList.add('flex');

            try {
                const res = await fetch(bankItemsBaseUrl + '/' + menuId + '/items', {
                    headers: { 'Accept': 'application/json' },
                });
                if (!res.ok) throw new Error('Request failed');
                const data = await res.json();

                bankState.previewed = data;
                titleEl.textContent = data.title;
                metaEl.textContent = 'Tạo bởi @' + data.creator_username + ' • ' + new Intl.NumberFormat('vi-VN').format(data.items_count) + ' món';

                bodyEl.innerHTML = '';
                if (!data.items || data.items.length === 0) {
                    const empty = document.createElement('p');
                    empty.className = 'py-6 text-center text-xs text-slate-500';
                    empty.textContent = 'Menu mẫu này hiện chưa có món nào.';
                    bodyEl.appendChild(empty);
                    return;
                }

                data.items.forEach((item, index) => {
                    const row = document.createElement('div');
                    row.className = 'flex items-center justify-between gap-3 rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2 text-xs';

                    const left = document.createElement('div');
                    left.className = 'min-w-0 font-medium text-slate-800';
                    left.textContent = (index + 1) + '. ' + item.name;

                    const right = document.createElement('div');
                    right.className = 'shrink-0 font-semibold text-brand-700';
                    right.textContent = formatVnd(item.price);

                    row.appendChild(left);
                    row.appendChild(right);
                    bodyEl.appendChild(row);
                });
            } catch (e) {
                titleEl.textContent = 'Không thể tải menu mẫu';
                bodyEl.innerHTML = '<p class="py-6 text-center text-xs text-rose-600">Menu mẫu không tồn tại hoặc không còn được chia sẻ.</p>';
            }
        }

        function closeBankPreviewModal() {
            const modal = document.getElementById('bank-preview-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function selectPreviewedTemplate() {
            if (bankState.previewed) {
                selectBankTemplate(bankState.previewed);
                closeBankPreviewModal();
            }
        }

        const bankSearchInput = document.getElementById('menu-bank-search');
        if (bankSearchInput) {
            bankSearchInput.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    clearTimeout(bankState.debounceTimer);
                    searchMenuBank(1);
                }
            });
            bankSearchInput.addEventListener('input', () => {
                clearTimeout(bankState.debounceTimer);
                bankState.debounceTimer = setTimeout(() => searchMenuBank(1), 300);
            });
        }

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                const modal = document.getElementById('bank-preview-modal');
                if (modal && !modal.classList.contains('hidden')) {
                    closeBankPreviewModal();
                }
            }
        });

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
