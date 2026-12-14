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

                                <div class="my-5 flex flex-col items-center gap-3 w-full">
                                    <div class="rounded-2xl border border-slate-200 bg-white p-3 shadow-xs">
                                        <img id="vietqr-image"
                                             src="{{ $vietQrUrl }}"
                                             alt="VietQR {{ $order->order_code }}"
                                             style="-webkit-touch-callout: default;"
                                             class="h-60 w-60 rounded-xl object-contain sm:h-64 sm:w-64">
                                    </div>
                                    <a id="download-qr-btn"
                                       href="{{ $qrDownloadUrl }}"
                                       download="VietQR-{{ $order->order_code }}.png"
                                       onclick="return handleQrDownload(event)"
                                       class="inline-flex items-center justify-center gap-2 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4" />
                                        </svg>
                                        <span id="download-qr-btn-label">Tải ảnh mã QR</span>
                                    </a>
                                    <div id="qr-download-inline-feedback" class="hidden max-w-sm rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-center text-[11px] text-indigo-800"></div>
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

    @if ($vietQrUrl)
        <!-- Dedicated Mobile / iPhone Safari QR Save Bottom-Sheet Modal -->
        <div id="mobile-qr-modal"
             role="dialog"
             aria-modal="true"
             aria-labelledby="mobile-qr-modal-title"
             onclick="if (event.target === this) closeMobileQrModal()"
             class="fixed inset-0 z-50 hidden items-end justify-center bg-slate-900/70 p-0 backdrop-blur-xs sm:items-center sm:p-4">
            <div class="w-full max-w-md max-h-[92vh] overflow-y-auto rounded-t-3xl bg-white p-5 shadow-2xl sm:rounded-2xl sm:p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand-700">
                            Dành riêng cho Điện thoại &amp; iPhone Safari
                        </span>
                        <h3 id="mobile-qr-modal-title" class="mt-1.5 text-base font-bold text-slate-900">
                            Lưu mã VietQR vào Thư viện ảnh
                        </h3>
                    </div>
                    <button type="button"
                            onclick="closeMobileQrModal()"
                            aria-label="Đóng"
                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-slate-50 text-slate-500 transition hover:bg-slate-100 hover:text-slate-800">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- High-contrast QR frame optimized for long-press Save to Photos & screenshots -->
                <div class="mt-4 flex flex-col items-center rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                    <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-2xs">
                        <img id="mobile-qr-modal-img"
                             data-src="{{ $qrInlineUrl }}"
                             alt="VietQR {{ $order->order_code }}"
                             style="-webkit-touch-callout: default; user-select: none;"
                             onerror="handleModalQrError(this)"
                             class="h-64 w-64 rounded-xl object-contain">
                    </div>

                    <div class="mt-3 flex flex-wrap items-center justify-center gap-x-3 gap-y-1 text-xs">
                        <span class="font-bold text-slate-900">{{ number_format($order->total_amount) }} đ</span>
                        <span class="text-slate-300">&bull;</span>
                        <span class="font-mono font-bold text-brand-700">{{ $order->order_code }}</span>
                    </div>

                    <p id="mobile-qr-instructions" class="mt-2.5 text-center text-xs leading-relaxed text-slate-600">
                        Nhấn giữ trực tiếp vào mã QR ở trên rồi chọn <strong class="text-slate-900">Lưu vào Ảnh</strong> (iPhone) hoặc <strong class="text-slate-900">Tải hình ảnh xuống</strong> (Android), hoặc dùng các nút bên dưới.
                    </p>
                </div>

                <div id="mobile-qr-feedback" class="mt-3 hidden rounded-xl border px-3.5 py-2.5 text-xs leading-relaxed"></div>

                <div class="mt-4 space-y-2.5">
                    <button id="mobile-qr-share-btn"
                            type="button"
                            onclick="shareOrSaveQrOnPhone()"
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-brand-600 px-4 py-3 text-sm font-bold text-white shadow-xs transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500/30 disabled:cursor-not-allowed disabled:opacity-60">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 4v11m0-11l-4 4m4-4l4 4" />
                        </svg>
                        <span id="mobile-qr-share-btn-label">Lưu vào Ảnh / Chia sẻ QR</span>
                    </button>

                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <a id="mobile-qr-open-tab-btn"
                           href="{{ $qrInlineUrl }}"
                           target="_blank"
                           rel="noopener"
                           class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-indigo-200 bg-indigo-50 px-3.5 py-2.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100">
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                            </svg>
                            <span>Mở ảnh QR riêng</span>
                        </a>

                        <a id="mobile-qr-direct-download-btn"
                           href="{{ $qrDownloadUrl }}"
                           download="VietQR-{{ $order->order_code }}.png"
                           onclick="return handleDirectPngDownload(event)"
                           class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4" />
                            </svg>
                            <span>Tải file PNG về máy</span>
                        </a>
                    </div>
                </div>

                <p class="mt-3 text-center text-[11px] text-slate-400">
                    Mẹo: Bạn cũng có thể chụp màn hình khung mã QR này để mở trong ứng dụng ngân hàng.
                </p>
            </div>
        </div>
    @endif

    @include('partials.footer')

    <script>
        const statusUrl = @json(route('public.menu.orders.status', [$menu->share_token, $order->order_code]));
        const storageKey = 'group_order_draft_{{ $menu->share_token }}';
        const orderCode = @json($order->order_code);
        const qrDownloadUrl = @json($qrDownloadUrl);
        const qrInlineUrl = @json($qrInlineUrl);
        const vietQrUrl = @json($vietQrUrl);
        const hasVietQr = @json((bool) $vietQrUrl);
        let isCheckingPayment = false;

        function handleModalQrError(img) {
            if (!img || img.dataset.fallbackApplied || !vietQrUrl) return;
            img.dataset.fallbackApplied = '1';
            img.src = vietQrUrl;
        }

        let cachedQrBlob = null;
        let cachedQrFile = null;
        let cachedQrFilename = 'VietQR-' + orderCode + '.png';
        let qrPrefetchPromise = null;

        function detectDeviceProfile() {
            const ua = navigator.userAgent || '';
            const platform = navigator.platform || '';
            const maxTouchPoints = navigator.maxTouchPoints || 0;

            const isIPhoneOrIPod = /iPhone|iPod/i.test(ua);
            const isIPad = /iPad/i.test(ua) || (platform === 'MacIntel' && maxTouchPoints > 1);
            const isIOS = isIPhoneOrIPod || isIPad;
            const isAndroid = /Android/i.test(ua);
            const isMobile = isIOS || isAndroid || /Mobile|webOS|BlackBerry|IEMobile|Opera Mini/i.test(ua);
            const isInAppBrowser = /Zalo|FBAN|FBAV|Messenger|Instagram|Line\/|TikTok|BytedanceWebview|\bwv\b/i.test(ua)
                || (isIOS && !/Safari/i.test(ua) && /AppleWebKit/i.test(ua));
            const isIOSSafari = isIOS && /Safari/i.test(ua) && !/CriOS|FxiOS|EdgiOS|OPiOS/i.test(ua) && !isInAppBrowser;

            return { isIOS, isIOSSafari, isAndroid, isMobile, isInAppBrowser };
        }

        const deviceProfile = detectDeviceProfile();

        function mimeToExtension(mime) {
            if (mime === 'image/jpeg' || mime === 'image/jpg') return 'jpg';
            if (mime === 'image/webp') return 'webp';
            if (mime === 'image/svg+xml') return 'svg';
            return 'png';
        }

        function buildQrFile(blob, mime) {
            const ext = mimeToExtension(mime);
            cachedQrFilename = 'VietQR-' + orderCode + '.' + ext;
            if (typeof File === 'function') {
                try {
                    return new File([blob], cachedQrFilename, { type: mime });
                } catch (e) {}
            }
            return null;
        }

        function canShareQrFile(file) {
            if (!file || typeof navigator.share !== 'function' || typeof navigator.canShare !== 'function') {
                return false;
            }
            try {
                return navigator.canShare({ files: [file] });
            } catch (e) {
                return false;
            }
        }

        function prefetchQrAsset() {
            if (!hasVietQr || !qrInlineUrl) {
                return Promise.reject(new Error('QR unavailable'));
            }
            if (cachedQrBlob) {
                return Promise.resolve({ blob: cachedQrBlob, file: cachedQrFile, filename: cachedQrFilename });
            }
            if (qrPrefetchPromise) {
                return qrPrefetchPromise;
            }

            qrPrefetchPromise = fetch(qrInlineUrl, {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            })
                .then(async (res) => {
                    if (!res.ok) {
                        throw new Error('HTTP ' + res.status);
                    }
                    const rawType = (res.headers.get('Content-Type') || 'image/png').split(';')[0].trim().toLowerCase();
                    if (!rawType.startsWith('image/')) {
                        throw new Error('Invalid image type');
                    }
                    const blob = await res.blob();
                    if (!blob || blob.size === 0) {
                        throw new Error('Empty image');
                    }
                    cachedQrBlob = blob;
                    cachedQrFile = buildQrFile(blob, rawType);
                    return { blob: cachedQrBlob, file: cachedQrFile, filename: cachedQrFilename };
                })
                .catch((err) => {
                    qrPrefetchPromise = null;
                    throw err;
                });

            return qrPrefetchPromise;
        }

        function triggerBlobDownload(blob, filename) {
            const blobUrl = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = blobUrl;
            link.download = filename;
            link.rel = 'noopener';
            link.style.display = 'none';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            setTimeout(() => URL.revokeObjectURL(blobUrl), 60000);
        }

        function showInlineQrHint(html) {
            const box = document.getElementById('qr-download-inline-feedback');
            if (!box) return;
            box.innerHTML = html;
            box.classList.remove('hidden');
        }

        function showMobileModalFeedback(variant, message) {
            const box = document.getElementById('mobile-qr-feedback');
            if (!box) return;

            box.className = 'mt-3 rounded-xl border px-3.5 py-2.5 text-xs leading-relaxed ';
            if (variant === 'success') {
                box.className += 'border-emerald-200 bg-emerald-50 text-emerald-800';
            } else if (variant === 'error') {
                box.className += 'border-rose-200 bg-rose-50 text-rose-800';
            } else {
                box.className += 'border-indigo-200 bg-indigo-50 text-indigo-900';
            }
            box.textContent = message;
            box.classList.remove('hidden');
        }

        function openMobileQrModal(initialMessage) {
            const modal = document.getElementById('mobile-qr-modal');
            if (!modal) return;

            const modalImg = document.getElementById('mobile-qr-modal-img');
            if (modalImg && !modalImg.getAttribute('src')) {
                modalImg.src = modalImg.dataset.src || qrInlineUrl;
            }

            const instructions = document.getElementById('mobile-qr-instructions');
            if (instructions) {
                if (deviceProfile.isIOS) {
                    instructions.innerHTML = 'Bấm <strong class="text-slate-900">Lưu vào Ảnh / Chia sẻ QR</strong> bên dưới rồi chọn <strong class="text-slate-900">Lưu hình ảnh</strong>, hoặc nhấn giữ trực tiếp vào mã QR ở trên &rarr; <strong class="text-slate-900">Lưu vào Ảnh</strong>.';
                } else if (deviceProfile.isAndroid || deviceProfile.isMobile) {
                    instructions.innerHTML = 'Bấm <strong class="text-slate-900">Lưu vào Ảnh / Chia sẻ QR</strong> hoặc <strong class="text-slate-900">Tải file PNG về máy</strong>, hoặc nhấn giữ trực tiếp vào mã QR ở trên &rarr; <strong class="text-slate-900">Tải hình ảnh xuống</strong>.';
                }
            }

            const feedbackBox = document.getElementById('mobile-qr-feedback');
            if (feedbackBox) {
                if (initialMessage) {
                    showMobileModalFeedback('info', initialMessage);
                } else {
                    feedbackBox.classList.add('hidden');
                }
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');

            prefetchQrAsset().catch(() => {});
        }

        function closeMobileQrModal() {
            const modal = document.getElementById('mobile-qr-modal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
        }

        async function shareOrSaveQrOnPhone() {
            const btn = document.getElementById('mobile-qr-share-btn');
            const label = document.getElementById('mobile-qr-share-btn-label');

            // Fast synchronous path when pre-fetched File is already in memory (preserves Safari iOS user activation)
            if (cachedQrFile && canShareQrFile(cachedQrFile)) {
                try {
                    await navigator.share({ files: [cachedQrFile] });
                    showMobileModalFeedback('success', 'Đã mở hộp thoại lưu/chia sẻ ảnh QR. Bạn có thể chọn "Lưu hình ảnh" để lưu vào Thư viện ảnh.');
                    return;
                } catch (err) {
                    if (err && err.name === 'AbortError') {
                        return;
                    }
                }
            }

            if (btn) btn.disabled = true;
            if (label) label.textContent = 'Đang chuẩn bị ảnh QR...';

            try {
                const asset = await prefetchQrAsset();
                if (asset.file && canShareQrFile(asset.file)) {
                    try {
                        await navigator.share({ files: [asset.file] });
                        showMobileModalFeedback('success', 'Đã mở hộp thoại lưu/chia sẻ ảnh QR.');
                        return;
                    } catch (err) {
                        if (err && err.name === 'AbortError') {
                            return;
                        }
                        if (err && err.name === 'NotAllowedError') {
                            showMobileModalFeedback('info', 'Ảnh QR đã tải xong! Hãy bấm lại nút "Lưu vào Ảnh / Chia sẻ QR" thêm 1 lần nữa, hoặc nhấn giữ vào ảnh QR ở trên → Lưu vào Ảnh.');
                            return;
                        }
                    }
                }

                // Fallback when Web Share API with files is unsupported (older iOS, some Android WebViews, Desktop)
                if (deviceProfile.isIOS || deviceProfile.isInAppBrowser) {
                    showMobileModalFeedback('info', 'Trình duyệt này không hỗ trợ nút chia sẻ ảnh tự động. Hãy nhấn giữ trực tiếp vào mã QR ở trên rồi chọn "Lưu vào Ảnh", hoặc bấm "Mở ảnh QR riêng".');
                } else {
                    triggerBlobDownload(asset.blob, asset.filename);
                    showMobileModalFeedback('success', 'Đã bắt đầu tải ảnh ' + asset.filename + '. Nếu máy chưa thấy ảnh, hãy bấm "Mở ảnh QR riêng" hoặc nhấn giữ vào mã QR ở trên để lưu.');
                }
            } catch (e) {
                showMobileModalFeedback('error', 'Không thể tải sẵn ảnh QR tự động. Bạn vẫn có thể nhấn giữ trực tiếp vào mã QR ở trên để lưu hoặc bấm "Mở ảnh QR riêng".');
            } finally {
                if (btn) btn.disabled = false;
                if (label) label.textContent = deviceProfile.isIOS ? 'Lưu vào Ảnh / Chia sẻ QR (iPhone)' : 'Lưu vào Ảnh / Chia sẻ QR';
            }
        }

        function handleDirectPngDownload(event) {
            if (deviceProfile.isInAppBrowser) {
                event.preventDefault();
                showMobileModalFeedback('info', 'Trình duyệt trong ứng dụng (Zalo/Messenger/Facebook) thường chặn tải file. Hãy nhấn giữ trực tiếp vào mã QR ở trên hoặc bấm "Mở ảnh QR riêng" để lưu ảnh.');
                return false;
            }

            if (deviceProfile.isIOS) {
                showMobileModalFeedback('info', 'Đang tải file PNG (trên iPhone file sẽ nằm trong ứng dụng Tệp / Tải về). Để lưu thẳng vào Thư viện ảnh, hãy bấm "Lưu vào Ảnh / Chia sẻ QR" hoặc nhấn giữ vào mã QR ở trên.');
                return true;
            }

            if (cachedQrBlob) {
                event.preventDefault();
                triggerBlobDownload(cachedQrBlob, cachedQrFilename);
                showMobileModalFeedback('success', 'Đã bắt đầu tải ' + cachedQrFilename + ' về máy.');
                return false;
            }

            return true;
        }

        function handleQrDownload(event) {
            // On iPhone/iPad (Safari & iOS WebKit): use native Share Sheet ("Save Image" -> Photos) or mobile QR save modal
            if (deviceProfile.isIOS) {
                event.preventDefault();
                if (cachedQrFile && canShareQrFile(cachedQrFile)) {
                    navigator.share({ files: [cachedQrFile] }).catch((err) => {
                        if (err && err.name === 'AbortError') return;
                        openMobileQrModal('Hãy bấm "Lưu vào Ảnh / Chia sẻ QR" hoặc nhấn giữ trực tiếp vào mã QR ở trên → "Lưu vào Ảnh".');
                    });
                    return false;
                }
                openMobileQrModal('Chọn "Lưu vào Ảnh / Chia sẻ QR" bên dưới hoặc nhấn giữ vào mã QR ở trên → "Lưu vào Ảnh" để lưu thẳng vào Thư viện ảnh iPhone.');
                return false;
            }

            // On mobile in-app browsers (Zalo, Messenger, Facebook, TikTok, etc.): attachment downloads are frequently blocked
            if (deviceProfile.isInAppBrowser) {
                event.preventDefault();
                if (cachedQrFile && canShareQrFile(cachedQrFile)) {
                    navigator.share({ files: [cachedQrFile] }).catch((err) => {
                        if (err && err.name === 'AbortError') return;
                        openMobileQrModal('Trình duyệt trong ứng dụng có thể chặn tải trực tiếp. Hãy nhấn giữ vào mã QR ở trên hoặc bấm "Mở ảnh QR riêng" để lưu.');
                    });
                    return false;
                }
                openMobileQrModal('Trình duyệt trong ứng dụng có thể chặn tải trực tiếp. Hãy nhấn giữ vào mã QR ở trên hoặc bấm "Mở ảnh QR riêng" để lưu.');
                return false;
            }

            // On Android mobile browsers: prefer client-side Blob download (bypasses DownloadManager cookie issues) + fallback link to mobile modal
            if (deviceProfile.isAndroid || deviceProfile.isMobile) {
                const fallbackHtml = 'Đã bắt đầu tải mã QR. Nếu máy chưa lưu được ảnh, <button type="button" onclick="openMobileQrModal()" class="font-semibold underline text-brand-700">bấm vào đây để lưu thủ công</button>.';
                if (cachedQrBlob) {
                    event.preventDefault();
                    triggerBlobDownload(cachedQrBlob, cachedQrFilename);
                    showInlineQrHint(fallbackHtml);
                    return false;
                }
                showInlineQrHint(fallbackHtml);
                return true;
            }

            return true;
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeMobileQrModal();
            }
        });

        // Warm up QR image blob on load for instant iOS Safari Share Sheet and mobile Blob download
        (function initMobileQrHelpers() {
            if (!hasVietQr) return;

            const shareBtnLabel = document.getElementById('mobile-qr-share-btn-label');
            if (deviceProfile.isIOS && shareBtnLabel) {
                shareBtnLabel.textContent = 'Lưu vào Ảnh / Chia sẻ QR (iPhone)';
            }

            prefetchQrAsset().catch(() => {});
        })();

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
