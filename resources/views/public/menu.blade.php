<!DOCTYPE html>
<html lang="vi">
<head>
    @section('title', $menu->title . ' - Đặt món nhóm')
    @include('partials.head')
</head>
<body class="flex min-h-screen flex-col bg-slate-50 text-slate-900 antialiased">
    <main class="mx-auto w-full max-w-2xl flex-1 px-4 py-6 sm:px-6">
        @php
            $menuCurrentlyOpen = $menu->isCurrentlyOpen();
            $menuState = $menu->availabilityState();
        @endphp

        <!-- Header -->
        <div class="mb-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $menuCurrentlyOpen ? 'bg-emerald-100 text-emerald-700' : ($menuState === 'scheduled' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
                    {{ $menu->availabilityLabel() }}
                </span>
                <span class="text-xs font-medium text-slate-500">
                    Ngày: {{ $menu->menu_date?->format('d/m/Y') }}
                    @if ($menu->created_at)
                        &bull; Tạo lúc: {{ $menu->created_at->format('d/m/Y H:i') }}
                    @endif
                    @if ($activeBill)
                        &bull; {{ $activeBill->title }}
                    @endif
                </span>
            </div>

            <h1 class="mt-2 text-xl font-bold text-slate-900">{{ $menu->title }}</h1>
            @if ($menu->description)
                <p class="mt-1 text-sm text-slate-600">{{ $menu->description }}</p>
            @endif
            @if ($menu->opens_at || $menu->closes_at)
                <div class="mt-2 flex flex-wrap gap-2 text-xs text-slate-500">
                    @if ($menu->opens_at)
                        <span class="rounded-lg bg-slate-100 px-2 py-0.5">Tự mở: {{ $menu->opens_at->format('d/m/Y H:i') }}</span>
                    @endif
                    @if ($menu->closes_at)
                        <span class="rounded-lg bg-slate-100 px-2 py-0.5">Tự khóa: {{ $menu->closes_at->format('d/m/Y H:i') }}</span>
                    @endif
                </div>
            @endif
        </div>

        @include('partials.flash')

        @if ($menuCurrentlyOpen)
            @php
                $editingQuantities = [];
                if ($editingOrder) {
                    foreach ($editingOrder->items as $orderItem) {
                        if ($orderItem->menu_item_id) {
                            $editingQuantities[$orderItem->menu_item_id] = $orderItem->quantity;
                        }
                    }
                }
            @endphp

            <form method="POST" action="{{ route('public.menu.draft', $menu->share_token) }}" id="guest-order-form" class="space-y-5">
                @csrf
                <input type="hidden" name="submission_token" id="submission_token" value="{{ $submissionToken }}">
                @if ($editingOrder)
                    <input type="hidden" name="editing_order_code" value="{{ $editingOrder->order_code }}">
                    <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                        Đang chỉnh sửa đơn tạm <span class="font-mono font-bold">{{ $editingOrder->order_code }}</span>. Bấm lưu sẽ cập nhật trực tiếp đơn này.
                    </div>
                @endif

                <!-- Customer Info & Order Note -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs space-y-4">
                    <div>
                        <label for="customer_name" class="mb-1.5 block text-sm font-semibold text-slate-800">
                            Tên của bạn <span class="text-rose-500">*</span>
                        </label>
                        <input id="customer_name"
                               name="customer_name"
                               type="text"
                               required
                               value="{{ old('customer_name', $editingOrder?->customer_name ?? $savedGuestName) }}"
                               placeholder="VD: Minh Anh (Team Dev)"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                    </div>

                    <div>
                        <label for="order_note" class="mb-1.5 block text-sm font-semibold text-slate-800">
                            Ghi chú cho đơn hàng (Notes)
                        </label>
                        <textarea id="order_note"
                                  name="note"
                                  rows="2"
                                  placeholder="VD: Ít đá, không hành, để riêng nước chấm..."
                                  class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">{{ old('note', $editingOrder?->note) }}</textarea>
                        <p class="mt-1 text-xs text-slate-400">Ghi chú sẽ đi kèm đơn của bạn để chủ menu &amp; quán làm đúng yêu cầu.</p>
                    </div>
                </div>

                <!-- Menu Items (Pure Name + VND Price) -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                    <div class="mb-3 flex items-center justify-between gap-2">
                        <h2 class="text-base font-bold text-slate-900">Chọn món</h2>
                        @if ($menu->items->isNotEmpty())
                            <span id="menu-item-search-count" class="text-xs font-medium text-slate-500">
                                {{ $menu->items->count() }} món
                            </span>
                        @endif
                    </div>

                    @if ($menu->items->isEmpty())
                        <p class="text-sm text-slate-500">Menu hiện chưa có món nào.</p>
                    @else
                        <!-- Quick Search Input -->
                        <div class="relative mb-3">
                            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
                            </svg>
                            <input id="menu-item-search"
                                   type="search"
                                   autocomplete="off"
                                   placeholder="Tìm nhanh tên món (VD: trà sữa, cơm gà...)"
                                   aria-label="Tìm nhanh tên món"
                                   oninput="filterMenuItems()"
                                   onkeydown="handleMenuSearchKeydown(event)"
                                   class="w-full rounded-xl border border-slate-300 bg-slate-50/70 py-2.5 pl-10 pr-10 text-sm text-slate-900 placeholder:text-slate-400 transition focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                            <button id="menu-item-search-clear"
                                    type="button"
                                    onclick="clearMenuItemSearch()"
                                    aria-label="Xóa từ khóa tìm kiếm"
                                    class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <div id="menu-items-list" class="divide-y divide-slate-100">
                            @foreach ($menu->items as $item)
                                @php
                                    $initQty = (int) old("quantities.{$item->id}", $editingQuantities[$item->id] ?? 0);
                                @endphp
                                <div class="menu-item-row flex items-center justify-between gap-3 py-3.5 {{ ! $item->is_available ? 'opacity-50' : '' }}"
                                     data-item-name="{{ $item->name }}">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-sm font-semibold text-slate-900">
                                            {{ $item->name }}
                                            @if (! $item->is_available)
                                                <span class="ml-1 rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700">Hết món</span>
                                            @endif
                                        </div>
                                        <div class="mt-0.5 text-sm font-bold text-brand-600">
                                            {{ number_format($item->price) }} đ
                                        </div>
                                    </div>

                                    @if ($item->is_available)
                                        <div class="flex items-center gap-2 shrink-0">
                                            <button type="button"
                                                    onclick="adjustQty({{ $item->id }}, -1)"
                                                    class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-300 bg-white text-base font-bold text-slate-700 hover:bg-slate-100">
                                                -
                                            </button>
                                            <input type="number"
                                                   id="qty-{{ $item->id }}"
                                                   name="quantities[{{ $item->id }}]"
                                                   value="{{ $initQty }}"
                                                   min="0"
                                                   max="99"
                                                   data-price="{{ $item->price }}"
                                                   oninput="recalcTotal()"
                                                   class="qty-input h-9 w-12 rounded-xl border border-slate-300 text-center text-sm font-bold text-slate-900">
                                            <button type="button"
                                                    onclick="adjustQty({{ $item->id }}, 1)"
                                                    class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-600 text-base font-bold text-white hover:bg-brand-700">
                                                +
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <div id="menu-item-search-empty" class="hidden rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-6 text-center text-xs text-slate-500">
                            <p>Không tìm thấy món nào khớp với "<span id="menu-item-search-empty-term" class="font-semibold text-slate-700"></span>".</p>
                            <button type="button"
                                    onclick="clearMenuItemSearch()"
                                    class="mt-2.5 inline-flex items-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-brand-700 transition hover:bg-slate-100">
                                Hiện tất cả món
                            </button>
                        </div>
                    @endif
                </div>

                <!-- Sticky Total & Submit -->
                <div class="sticky bottom-3 rounded-2xl border border-slate-200 bg-white/95 p-4 shadow-lg backdrop-blur-xs">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <div class="text-xs text-slate-500">Tổng tạm tính</div>
                            <div id="live-total" class="text-lg font-bold text-slate-900">0 đ</div>
                        </div>
                        <button type="submit"
                                id="guest-order-submit-btn"
                                data-default-label="{{ $editingOrder ? 'Cập nhật đơn & Thanh toán' : 'Lưu tạm & Thanh toán QR' }}"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-60">
                            <svg id="guest-order-submit-spinner" class="hidden h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                            <span id="guest-order-submit-label">{{ $editingOrder ? 'Cập nhật đơn & Thanh toán' : 'Lưu tạm & Thanh toán QR' }}</span>
                        </button>
                    </div>
                </div>
            </form>
        @else
            <div class="rounded-2xl border {{ $menuState === 'scheduled' ? 'border-amber-200 bg-amber-50 text-amber-900' : 'border-rose-200 bg-rose-50 text-rose-800' }} p-5 text-sm">
                {{ $menu->unavailableMessage() }} Bạn vẫn có thể xem lại đơn của mình trên thiết bị này hoặc tra cứu theo mã đơn bên dưới.
            </div>
        @endif

        <!-- Device Orders History -->
        @if ($deviceOrders->isNotEmpty())
            <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <h2 class="text-base font-bold text-slate-900">Đơn của bạn trên thiết bị này</h2>
                <div class="mt-3 space-y-3">
                    @foreach ($deviceOrders as $dOrder)
                        <div class="flex flex-col gap-2 rounded-xl border border-slate-200 p-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-brand-700">{{ $dOrder->order_code }}</span>
                                    <span class="text-sm font-semibold text-slate-900">{{ number_format($dOrder->total_amount) }} đ</span>
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700">{{ $dOrder->statusLabel() }}</span>
                                </div>
                                @if ($dOrder->note)
                                    <div class="mt-1 text-xs text-amber-800">Ghi chú: {{ $dOrder->note }}</div>
                                @endif
                            </div>

                            <div class="flex items-center gap-2">
                                @if ($dOrder->payment_status === 'awaiting_payment')
                                    <a href="{{ route('public.menu.orders.pay', [$menu->share_token, $dOrder->order_code]) }}"
                                       class="rounded-xl bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white">
                                        Mở QR thanh toán
                                    </a>
                                @else
                                    <a href="{{ route('public.menu.orders.show', [$menu->share_token, $dOrder->order_code]) }}"
                                       class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700">
                                        Xem chi tiết
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Lookup by Order Code -->
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <h2 class="text-sm font-bold text-slate-900">Tra cứu đơn theo mã đơn</h2>
            <form method="GET" action="{{ route('public.menu.show', $menu->share_token) }}" class="mt-2 flex gap-2">
                <input name="lookup"
                       type="text"
                       value="{{ $lookupCode }}"
                       placeholder="Nhập mã đơn (VD: QR8F3A2B)"
                       class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-sm uppercase">
                <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white">Tra cứu</button>
            </form>

            @if ($lookupCode !== '')
                @if ($lookupOrder)
                    <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs">
                        <div class="font-bold text-slate-900">{{ $lookupOrder->order_code }} — {{ $lookupOrder->customer_name }} ({{ $lookupOrder->statusLabel() }})</div>
                        @if ($lookupOrder->note)
                            <div class="mt-1 text-amber-800">Ghi chú: {{ $lookupOrder->note }}</div>
                        @endif
                        <div class="mt-1 font-semibold">{{ number_format($lookupOrder->total_amount) }} đ</div>
                    </div>
                @else
                    <p class="mt-2 text-xs text-rose-600">Không tìm thấy đơn có mã {{ $lookupCode }} trong menu này.</p>
                @endif
            @endif
        </div>
    </main>

    @include('partials.footer')

    @if ($menuCurrentlyOpen)
        <script>
            const storageKey = 'group_order_draft_{{ $menu->share_token }}';
            const guestNameKey = 'group_order_guest_name';
            const isEditing = {{ $editingOrder ? 'true' : 'false' }};
            let isSubmittingOrder = false;
            let needsFreshSubmissionTokenOnEdit = false;

            function generateSubmissionToken() {
                if (window.crypto && typeof window.crypto.randomUUID === 'function') {
                    return window.crypto.randomUUID();
                }
                return 'sub-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 12);
            }

            function refreshSubmissionTokenIfNeeded() {
                if (!needsFreshSubmissionTokenOnEdit || isEditing) return;
                const tokenEl = document.getElementById('submission_token');
                if (tokenEl) {
                    tokenEl.value = generateSubmissionToken();
                }
                needsFreshSubmissionTokenOnEdit = false;
            }

            function setOrderSubmittingState(submitting) {
                isSubmittingOrder = submitting;
                const submitBtn = document.getElementById('guest-order-submit-btn');
                const submitLabel = document.getElementById('guest-order-submit-label');
                const submitSpinner = document.getElementById('guest-order-submit-spinner');

                if (submitBtn) {
                    submitBtn.disabled = submitting;
                    submitBtn.setAttribute('aria-busy', submitting ? 'true' : 'false');
                }
                if (submitSpinner) {
                    submitSpinner.classList.toggle('hidden', !submitting);
                }
                if (submitLabel && submitBtn) {
                    submitLabel.innerText = submitting
                        ? 'Đang xử lý...'
                        : (submitBtn.dataset.defaultLabel || 'Lưu tạm & Thanh toán QR');
                }
            }

            function formatVnd(n) {
                return new Intl.NumberFormat('vi-VN').format(n) + ' đ';
            }

            function normalizeSearchText(str) {
                return String(str || '')
                    .normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '')
                    .replace(/đ/g, 'd')
                    .replace(/Đ/g, 'd')
                    .toLowerCase()
                    .trim();
            }

            function filterMenuItems() {
                const input = document.getElementById('menu-item-search');
                const clearBtn = document.getElementById('menu-item-search-clear');
                const countEl = document.getElementById('menu-item-search-count');
                const emptyEl = document.getElementById('menu-item-search-empty');
                const emptyTermEl = document.getElementById('menu-item-search-empty-term');
                const rows = document.querySelectorAll('.menu-item-row');
                if (!input || !rows.length) return;

                const rawQuery = input.value.trim();
                const normalizedQuery = normalizeSearchText(rawQuery);
                const tokens = normalizedQuery ? normalizedQuery.split(/\s+/).filter(Boolean) : [];

                if (clearBtn) {
                    clearBtn.classList.toggle('hidden', rawQuery.length === 0);
                }

                let visibleCount = 0;
                rows.forEach((row) => {
                    const normalizedName = normalizeSearchText(row.dataset.itemName || row.textContent || '');
                    const matched = tokens.length === 0 || tokens.every((token) => normalizedName.includes(token));
                    row.classList.toggle('hidden', !matched);
                    if (matched) visibleCount++;
                });

                if (countEl) {
                    countEl.textContent = tokens.length > 0
                        ? (visibleCount + ' / ' + rows.length + ' món')
                        : (rows.length + ' món');
                }

                if (emptyEl) {
                    const showEmpty = tokens.length > 0 && visibleCount === 0;
                    emptyEl.classList.toggle('hidden', !showEmpty);
                    if (emptyTermEl && showEmpty) {
                        emptyTermEl.textContent = rawQuery;
                    }
                }
            }

            function clearMenuItemSearch() {
                const input = document.getElementById('menu-item-search');
                if (!input) return;
                input.value = '';
                filterMenuItems();
                input.focus();
            }

            function handleMenuSearchKeydown(event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                } else if (event.key === 'Escape') {
                    clearMenuItemSearch();
                }
            }

            function adjustQty(itemId, delta) {
                if (isSubmittingOrder) return;
                const input = document.getElementById('qty-' + itemId);
                if (!input) return;
                const next = Math.max(0, Math.min(99, (parseInt(input.value || '0', 10) || 0) + delta));
                input.value = next;
                recalcTotal();
            }

            function recalcTotal() {
                refreshSubmissionTokenIfNeeded();
                let total = 0;
                const qtyMap = {};
                document.querySelectorAll('.qty-input').forEach((el) => {
                    const qty = Math.max(0, parseInt(el.value || '0', 10) || 0);
                    const price = parseInt(el.dataset.price || '0', 10) || 0;
                    total += qty * price;
                    qtyMap[el.id.replace('qty-', '')] = qty;
                });
                const totalEl = document.getElementById('live-total');
                if (totalEl) totalEl.innerText = formatVnd(total);

                const nameEl = document.getElementById('customer_name');
                const currentName = nameEl ? nameEl.value.trim() : '';
                if (currentName) {
                    try {
                        localStorage.setItem(guestNameKey, currentName);
                    } catch (e) {}
                }

                if (!isEditing) {
                    const noteEl = document.getElementById('order_note');
                    try {
                        localStorage.setItem(storageKey, JSON.stringify({
                            customer_name: nameEl ? nameEl.value : '',
                            note: noteEl ? noteEl.value : '',
                            quantities: qtyMap
                        }));
                    } catch (e) {}
                }
            }

            document.addEventListener('DOMContentLoaded', () => {
                const nameEl = document.getElementById('customer_name');
                const noteEl = document.getElementById('order_note');
                if (!isEditing) {
                    try {
                        const saved = JSON.parse(localStorage.getItem(storageKey) || '{}');
                        const rememberedName = localStorage.getItem(guestNameKey) || saved.customer_name || '';
                        if (rememberedName && nameEl && !nameEl.value.trim()) nameEl.value = rememberedName;
                        if (saved.note && noteEl && !noteEl.value) noteEl.value = saved.note;
                        if (saved.quantities) {
                            Object.entries(saved.quantities).forEach(([id, qty]) => {
                                const input = document.getElementById('qty-' + id);
                                if (input && parseInt(input.value || '0', 10) === 0 && qty > 0) {
                                    input.value = qty;
                                }
                            });
                        }
                    } catch (e) {}
                }
                nameEl?.addEventListener('input', recalcTotal);
                noteEl?.addEventListener('input', recalcTotal);

                const orderForm = document.getElementById('guest-order-form');
                orderForm?.addEventListener('submit', (event) => {
                    if (isSubmittingOrder) {
                        event.preventDefault();
                        return;
                    }
                    setOrderSubmittingState(true);
                });

                recalcTotal();
            });

            window.addEventListener('pageshow', (event) => {
                if (event.persisted || isSubmittingOrder) {
                    setOrderSubmittingState(false);
                    if (event.persisted && !isEditing) {
                        needsFreshSubmissionTokenOnEdit = true;
                    }
                }
            });
        </script>
    @endif
</body>
</html>
