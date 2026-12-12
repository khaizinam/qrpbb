<!DOCTYPE html>
<html lang="vi">
<head>
    @section('title', 'Thanh toán đơn ' . $order->order_code)
    @include('partials.head')
</head>
<body class="flex min-h-screen flex-col bg-slate-50 text-slate-900 antialiased">
    @php
        $statusBadgeClasses = match ($order->payment_status) {
            'confirmed' => 'bg-emerald-100 text-emerald-700 ring-emerald-200',
            'mismatch' => 'bg-rose-100 text-rose-700 ring-rose-200',
            'pending_confirmation' => 'bg-indigo-100 text-indigo-700 ring-indigo-200',
            'cancelled' => 'bg-slate-200 text-slate-700 ring-slate-300',
            default => 'bg-amber-100 text-amber-800 ring-amber-200',
        };
    @endphp

    <main class="mx-auto w-full max-w-4xl flex-1 px-4 py-8 sm:px-6 min-h-[calc(100vh-80px)] space-y-6">
        <!-- Top Navigation Bar -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('public.menu.show', $menu->share_token) }}"
               class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-2xs transition hover:border-brand-200 hover:text-brand-600">
                <span>&larr;</span>
                <span>Quay lại menu {{ $menu->title }}</span>
            </a>

            <div class="flex items-center gap-2">
                <span class="rounded-lg bg-slate-200/70 px-2.5 py-1 font-mono text-xs font-bold text-slate-700">
                    {{ $order->order_code }}
                </span>
                <span id="status-badge"
                      class="rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusBadgeClasses }}">
                    {{ $order->statusLabel() }}
                </span>
            </div>
        </div>

        @include('partials.flash')

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
            <!-- Left / Main Column: Transfer UI & Manual Verification -->
            <div class="lg:col-span-7 space-y-5">
                <!-- Confirmed State Card (shown dynamically after manual check confirms payment) -->
                <div id="payment-confirmed-card"
                     class="hidden rounded-2xl border border-emerald-200 bg-white p-6 text-center shadow-sm sm:p-8">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                        <svg class="h-9 w-9" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <h2 class="mt-4 text-xl font-bold text-slate-900">Thanh toán thành công!</h2>
                    <p class="mt-1.5 text-sm text-slate-600">
                        Hệ thống đã ghi nhận chuyển khoản cho đơn <span class="font-mono font-bold text-emerald-700">{{ $order->order_code }}</span>.
                    </p>

                    <div class="mx-auto mt-5 max-w-sm rounded-xl border border-emerald-100 bg-emerald-50/70 p-4 text-left text-xs space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-600">Khách đặt</span>
                            <span class="font-semibold text-slate-900">{{ $order->customer_name }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-600">Số tiền đã nhận</span>
                            <span id="confirmed-paid-amount" class="font-bold text-emerald-700">{{ number_format($order->total_amount) }} đ</span>
                        </div>
                        <div id="confirmed-time-row" class="hidden flex items-center justify-between gap-2">
                            <span class="text-slate-600">Xác nhận lúc</span>
                            <span id="confirmed-at-text" class="font-medium text-slate-700"></span>
                        </div>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                        <a href="{{ route('public.menu.orders.show', [$menu->share_token, $order->order_code]) }}"
                           class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                            Xem chi tiết đơn hàng
                        </a>
                        <a href="{{ route('public.menu.show', $menu->share_token) }}"
                           class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                            Quay lại menu
                        </a>
                    </div>
                </div>

                <!-- Cancelled State Card (shown dynamically if order was cancelled/deleted) -->
                <div id="payment-cancelled-card"
                     class="hidden rounded-2xl border border-rose-200 bg-white p-6 text-center shadow-sm sm:p-8">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-rose-100 text-rose-600">
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </div>
                    <h2 class="mt-4 text-lg font-bold text-slate-900">Đơn hàng đã bị hủy</h2>
                    <p id="cancelled-reason-text" class="mt-1.5 text-sm text-slate-600">
                        Đơn {{ $order->order_code }} không còn hiệu lực thanh toán.
                    </p>
                    <div class="mt-5">
                        <a href="{{ route('public.menu.show', $menu->share_token) }}"
                           class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
                            Quay lại menu
                        </a>
                    </div>
                </div>

                <!-- Active Transfer Box -->
                <div id="payment-transfer-card" class="overflow-hidden rounded-2xl border border-indigo-200/90 bg-white shadow-sm">
                    <div class="border-b border-indigo-100 bg-gradient-to-r from-brand-600 to-indigo-600 px-5 py-4 text-white sm:px-6">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-100">Thanh toán VietQR</p>
                                <h2 class="mt-0.5 text-lg font-bold">Chuyển khoản để hoàn tất đơn</h2>
                            </div>
                            <div class="text-right">
                                <div class="text-[11px] text-indigo-100">Số tiền cần chuyển</div>
                                <div class="text-lg font-extrabold tracking-tight">{{ number_format($order->total_amount) }} đ</div>
                            </div>
                        </div>
                    </div>

                    <div class="p-5 sm:p-6">
                        @if ($vietQrUrl)
                            <div class="flex flex-col items-center">
                                <p class="text-center text-xs text-slate-500">
                                    Mở ứng dụng ngân hàng quét mã QR bên dưới và giữ nguyên nội dung chuyển khoản
                                    <span class="font-mono font-bold text-brand-700">{{ $order->order_code }}</span>.
                                </p>

                                <div class="my-5 flex flex-col items-center gap-3">
                                    <div class="rounded-2xl border border-slate-200 bg-white p-3 shadow-xs">
                                        <img src="{{ $vietQrUrl }}"
                                             alt="VietQR {{ $order->order_code }}"
                                             class="h-60 w-60 rounded-xl object-contain sm:h-64 sm:w-64">
                                    </div>
                                    <a id="download-qr-btn"
                                       href="{{ $qrDownloadUrl }}"
                                       download="VietQR-{{ $order->order_code }}.png"
                                       class="inline-flex items-center justify-center gap-2 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4" />
                                        </svg>
                                        Tải ảnh mã QR
                                    </a>
                                </div>

                                <!-- Structured Bank Details with Copy Buttons -->
                                <div class="w-full divide-y divide-slate-200/80 rounded-xl border border-slate-200 bg-slate-50/80 text-xs">
                                    <div class="flex items-center justify-between gap-3 px-4 py-2.5">
                                        <span class="text-slate-500">Ngân hàng</span>
                                        <span class="text-right font-semibold text-slate-900">
                                            {{ $bankCode }}
                                            @if ($bankDisplayName && $bankDisplayName !== $bankCode)
                                                <span class="hidden text-[11px] font-normal text-slate-500 sm:inline">({{ $bankDisplayName }})</span>
                                            @endif
                                        </span>
                                    </div>

                                    <div class="flex items-center justify-between gap-3 px-4 py-2.5">
                                        <span class="text-slate-500">Số tài khoản</span>
                                        <div class="flex items-center gap-2">
                                            <span class="font-mono text-sm font-bold text-slate-900">{{ $bankAccount }}</span>
                                            <button type="button"
                                                    onclick='copyPaymentField(@json($bankAccount), this)'
                                                    class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-100">
                                                Copy
                                            </button>
                                        </div>
                                    </div>

                                    @if ($bankOwner)
                                        <div class="flex items-center justify-between gap-3 px-4 py-2.5">
                                            <span class="text-slate-500">Chủ tài khoản</span>
                                            <span class="text-right font-semibold uppercase text-slate-900">{{ $bankOwner }}</span>
                                        </div>
                                    @endif

                                    <div class="flex items-center justify-between gap-3 px-4 py-2.5">
                                        <span class="text-slate-500">Số tiền</span>
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-slate-900">{{ number_format($order->total_amount) }} đ</span>
                                            <button type="button"
                                                    onclick='copyPaymentField(@json((string) $order->total_amount), this)'
                                                    class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-100">
                                                Copy
                                            </button>
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-between gap-3 bg-indigo-50/60 px-4 py-3">
                                        <span class="font-medium text-indigo-900">Nội dung CK</span>
                                        <div class="flex items-center gap-2">
                                            <span class="font-mono text-sm font-extrabold text-brand-700">{{ $order->order_code }}</span>
                                            <button type="button"
                                                    onclick='copyPaymentField(@json($order->order_code), this)'
                                                    class="rounded-lg border border-indigo-200 bg-white px-2 py-1 text-[11px] font-semibold text-brand-700 transition hover:bg-indigo-50">
                                                Copy
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900">
                                Chủ menu chưa hoàn tất cài đặt SePay (Secret Key, Ngân hàng, STK, Chủ TK, Prefix) nên chưa hiển thị mã VietQR.
                            </div>
                        @endif

                        <!-- Manual Payment Verification Section (No Auto-Refresh) -->
                        <div class="mt-6 border-t border-slate-200 pt-5">
                            <button id="check-payment-btn"
                                    type="button"
                                    onclick="checkPaymentStatus()"
                                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 disabled:cursor-not-allowed disabled:opacity-60">
                                <svg id="check-payment-icon" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                <svg id="check-payment-spinner" class="hidden h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                </svg>
                                <span id="check-payment-btn-label">Tôi đã chuyển khoản</span>
                            </button>

                            <p class="mt-2.5 text-center text-xs text-slate-500">
                                Sau khi chuyển khoản thành công, bấm nút trên để kiểm tra trạng thái giao dịch.
                            </p>

                            <div id="check-payment-feedback" class="mt-3 hidden rounded-xl border px-4 py-3 text-xs leading-relaxed"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right / Side Column: Order Summary -->
            <div class="lg:col-span-5 space-y-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
                    <div class="flex items-start justify-between gap-2 border-b border-slate-100 pb-4">
                        <div>
                            <div class="text-xs text-slate-500">Khách đặt</div>
                            <h1 class="mt-0.5 text-lg font-bold text-slate-900">{{ $order->customer_name }}</h1>
                            <div class="mt-0.5 text-xs text-slate-500">Menu: {{ $menu->title }}</div>
                            @if ($menu->created_at)
                                <div class="mt-0.5 text-[11px] text-slate-500">Tạo menu lúc: {{ $menu->created_at->format('d/m/Y H:i') }}</div>
                            @endif
                            @if ($order->created_at)
                                <div class="mt-0.5 text-[11px] text-slate-500">Đặt đơn lúc: {{ $order->created_at->format('d/m/Y H:i') }}</div>
                            @endif
                        </div>
                        <div class="text-right">
                            <div class="text-xs text-slate-500">Tổng cộng</div>
                            <div class="mt-0.5 text-lg font-extrabold text-brand-700">{{ number_format($order->total_amount) }} đ</div>
                        </div>
                    </div>

                    @if ($order->note)
                        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900">
                            <span class="font-semibold">Ghi chú đơn hàng:</span> {{ $order->note }}
                        </div>
                    @endif

                    <div class="mt-4">
                        <div class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-400">
                            Chi tiết món ({{ $order->items->sum('quantity') }})
                        </div>
                        <ul class="divide-y divide-slate-100 text-sm">
                            @foreach ($order->items as $item)
                                <li class="flex items-start justify-between gap-3 py-2.5">
                                    <div class="min-w-0">
                                        <div class="font-medium text-slate-800">
                                            {{ $item->item_name_snapshot }}
                                            <span class="text-slate-500">&times; {{ $item->quantity }}</span>
                                        </div>
                                        @if ($item->note)
                                            <div class="mt-0.5 text-xs text-slate-500 italic">{{ $item->note }}</div>
                                        @endif
                                    </div>
                                    <span class="shrink-0 font-semibold text-slate-900">{{ number_format($item->line_total) }} đ</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    @if ($isOwnerGuest && $order->payment_status === 'awaiting_payment')
                        <div id="draft-owner-actions" class="mt-5 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                            @if ($menu->isCurrentlyOpen())
                                <a href="{{ route('public.menu.show', ['shareToken' => $menu->share_token, 'edit' => $order->order_code]) }}"
                                   class="flex-1 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-center text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                    Sửa lại món / ghi chú
                                </a>
                            @endif
                            <form method="POST" action="{{ route('public.menu.orders.cancel', [$menu->share_token, $order->order_code]) }}" class="flex-1">
                                @csrf
                                <button type="submit"
                                        onclick="return confirm('Hủy đơn tạm {{ $order->order_code }}?')"
                                        class="w-full rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-100">
                                    Hủy đơn tạm
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </main>

    @include('partials.footer')

    <script>
        const statusUrl = @json(route('public.menu.orders.status', [$menu->share_token, $order->order_code]));
        const storageKey = 'group_order_draft_{{ $menu->share_token }}';
        const orderCode = @json($order->order_code);
        let isCheckingPayment = false;

        function formatVnd(amount) {
            return new Intl.NumberFormat('vi-VN').format(Number(amount || 0)) + ' đ';
        }

        function formatNowTime() {
            return new Date().toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        }

        function copyPaymentField(value, btn) {
            const onCopied = () => {
                if (!btn) return;
                const original = btn.innerText;
                btn.innerText = 'Đã copy';
                setTimeout(() => { btn.innerText = original; }, 1600);
            };

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(value).then(onCopied).catch(() => fallbackCopy(value, onCopied));
            } else {
                fallbackCopy(value, onCopied);
            }
        }

        function fallbackCopy(value, callback) {
            const ta = document.createElement('textarea');
            ta.value = value;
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

        function updateStatusBadge(status, label) {
            const badge = document.getElementById('status-badge');
            if (!badge) return;

            badge.className = 'rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset ';
            if (status === 'confirmed') {
                badge.className += 'bg-emerald-100 text-emerald-700 ring-emerald-200';
            } else if (status === 'mismatch') {
                badge.className += 'bg-rose-100 text-rose-700 ring-rose-200';
            } else if (status === 'pending_confirmation') {
                badge.className += 'bg-indigo-100 text-indigo-700 ring-indigo-200';
            } else if (status === 'cancelled') {
                badge.className += 'bg-slate-200 text-slate-700 ring-slate-300';
            } else {
                badge.className += 'bg-amber-100 text-amber-800 ring-amber-200';
            }

            if (label) {
                badge.innerText = label;
            }
        }

        function showFeedback(variant, html) {
            const box = document.getElementById('check-payment-feedback');
            if (!box) return;

            box.className = 'mt-3 rounded-xl border px-4 py-3 text-xs leading-relaxed ';
            if (variant === 'error') {
                box.className += 'border-rose-200 bg-rose-50 text-rose-800';
            } else if (variant === 'info') {
                box.className += 'border-indigo-200 bg-indigo-50 text-indigo-900';
            } else {
                box.className += 'border-amber-200 bg-amber-50 text-amber-900';
            }

            box.innerHTML = html;
            box.classList.remove('hidden');
        }

        function switchButtonToRecheck() {
            const btn = document.getElementById('check-payment-btn');
            const labelEl = document.getElementById('check-payment-btn-label');
            const iconEl = document.getElementById('check-payment-icon');

            if (btn) {
                btn.classList.remove('bg-emerald-600', 'hover:bg-emerald-700', 'focus:ring-emerald-500/30');
                btn.classList.add('bg-brand-600', 'hover:bg-brand-700', 'focus:ring-brand-500/30');
            }
            if (labelEl) {
                labelEl.innerText = 'Kiểm tra lại chuyển khoản';
            }
            if (iconEl) {
                iconEl.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />';
            }
        }

        async function checkPaymentStatus() {
            if (isCheckingPayment) return;
            isCheckingPayment = true;

            const btn = document.getElementById('check-payment-btn');
            const labelEl = document.getElementById('check-payment-btn-label');
            const iconEl = document.getElementById('check-payment-icon');
            const spinnerEl = document.getElementById('check-payment-spinner');

            if (btn) btn.disabled = true;
            if (iconEl) iconEl.classList.add('hidden');
            if (spinnerEl) spinnerEl.classList.remove('hidden');
            if (labelEl) labelEl.innerText = 'Đang kiểm tra giao dịch...';

            try {
                const res = await fetch(statusUrl, {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store',
                });

                if (res.status === 404) {
                    updateStatusBadge('cancelled', 'Đã xóa');
                    document.getElementById('payment-transfer-card')?.classList.add('hidden');
                    document.getElementById('draft-owner-actions')?.classList.add('hidden');
                    const reasonEl = document.getElementById('cancelled-reason-text');
                    if (reasonEl) reasonEl.innerText = 'Đơn nháp ' + orderCode + ' đã được xóa bởi chủ menu.';
                    document.getElementById('payment-cancelled-card')?.classList.remove('hidden');
                    return;
                }

                if (!res.ok) {
                    throw new Error('HTTP ' + res.status);
                }

                const data = await res.json();
                updateStatusBadge(data.payment_status, data.status_label);

                if (data.payment_status === 'confirmed') {
                    try { localStorage.removeItem(storageKey); } catch (e) {}
                    document.getElementById('payment-transfer-card')?.classList.add('hidden');
                    document.getElementById('draft-owner-actions')?.classList.add('hidden');

                    const paidEl = document.getElementById('confirmed-paid-amount');
                    if (paidEl) {
                        paidEl.innerText = formatVnd(data.paid_amount ?? data.total_amount);
                    }
                    if (data.confirmed_at) {
                        const dt = new Date(data.confirmed_at);
                        const timeEl = document.getElementById('confirmed-at-text');
                        const rowEl = document.getElementById('confirmed-time-row');
                        if (timeEl && !isNaN(dt.getTime())) {
                            timeEl.innerText = dt.toLocaleString('vi-VN');
                            rowEl?.classList.remove('hidden');
                        }
                    }

                    document.getElementById('payment-confirmed-card')?.classList.remove('hidden');
                    return;
                }

                if (data.payment_status === 'cancelled') {
                    document.getElementById('payment-transfer-card')?.classList.add('hidden');
                    document.getElementById('draft-owner-actions')?.classList.add('hidden');
                    document.getElementById('payment-cancelled-card')?.classList.remove('hidden');
                    return;
                }

                const checkedAt = formatNowTime();
                if (data.payment_status === 'mismatch') {
                    const paid = Number(data.paid_amount || 0);
                    const total = Number(data.total_amount || 0);
                    const remaining = Math.max(0, total - paid);
                    showFeedback(
                        'error',
                        '<div class="font-bold">Giao dịch bị lệch số tiền (kiểm tra lúc ' + checkedAt + ')</div>' +
                        '<div class="mt-1">Đã nhận <strong>' + formatVnd(paid) + '</strong> / Tổng đơn <strong>' + formatVnd(total) + '</strong>.' +
                        (remaining > 0 ? ' Còn thiếu <strong>' + formatVnd(remaining) + '</strong> — vui lòng chuyển bổ sung cùng nội dung <span class="font-mono font-bold">' + orderCode + '</span> rồi bấm kiểm tra lại.' : '') +
                        '</div>'
                    );
                } else if (data.payment_status === 'pending_confirmation') {
                    showFeedback(
                        'info',
                        '<div class="font-bold">Đơn đang chờ chủ menu duyệt chuyển khoản (kiểm tra lúc ' + checkedAt + ')</div>' +
                        '<div class="mt-1">Bạn có thể bấm kiểm tra lại sau khi chủ menu xác nhận.</div>'
                    );
                } else {
                    showFeedback(
                        'warning',
                        '<div class="font-bold">Chưa ghi nhận chuyển khoản cho mã ' + orderCode + ' (kiểm tra lúc ' + checkedAt + ')</div>' +
                        '<div class="mt-1">Nếu bạn vừa chuyển tiền, ngân hàng có thể mất 5–15 giây để gửi thông báo. Vui lòng kiểm tra đúng nội dung <span class="font-mono font-bold">' + orderCode + '</span> rồi bấm <strong>Kiểm tra lại chuyển khoản</strong>.</div>'
                    );
                }

                switchButtonToRecheck();
            } catch (e) {
                showFeedback(
                    'error',
                    '<div class="font-bold">Không thể kết nối kiểm tra giao dịch</div>' +
                    '<div class="mt-1">Vui lòng kiểm tra kết nối mạng và bấm <strong>Kiểm tra lại chuyển khoản</strong>.</div>'
                );
                switchButtonToRecheck();
            } finally {
                isCheckingPayment = false;
                if (btn) btn.disabled = false;
                if (spinnerEl) spinnerEl.classList.add('hidden');
                if (iconEl) iconEl.classList.remove('hidden');
            }
        }
    </script>
</body>
</html>
