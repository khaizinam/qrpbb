<!DOCTYPE html>
<html lang="vi">
<head>
    @section('title', 'Thanh toán đơn ' . $order->order_code)
    @include('partials.head')
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <main class="mx-auto max-w-2xl px-4 py-6 sm:px-6 space-y-5">
        <div class="flex items-center justify-between">
            <a href="{{ route('public.menu.show', $menu->share_token) }}" class="text-xs font-semibold text-brand-600 hover:underline">
                &larr; Quay lại menu {{ $menu->title }}
            </a>
            <span class="font-mono text-xs font-bold text-slate-600">{{ $order->order_code }}</span>
        </div>

        @include('partials.flash')

        <!-- Status / Order Summary -->
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <div class="text-xs text-slate-500">Khách đặt: <span class="font-semibold text-slate-800">{{ $order->customer_name }}</span></div>
                    <h1 class="mt-0.5 text-xl font-bold text-slate-900">Số tiền: {{ number_format($order->total_amount) }} đ</h1>
                </div>
                <span id="status-badge" class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
                    {{ $order->statusLabel() }}
                </span>
            </div>

            @if ($order->note)
                <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2 text-xs text-amber-900">
                    <span class="font-semibold">Ghi chú đơn hàng:</span> {{ $order->note }}
                </div>
            @endif

            <ul class="mt-4 divide-y divide-slate-100 text-sm">
                @foreach ($order->items as $item)
                    <li class="flex items-center justify-between py-2">
                        <span>{{ $item->item_name_snapshot }} &times; {{ $item->quantity }}</span>
                        <span class="font-semibold">{{ number_format($item->line_total) }} đ</span>
                    </li>
                @endforeach
            </ul>

            @if ($isOwnerGuest && $order->payment_status === 'awaiting_payment')
                <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                    @if ($menu->isCurrentlyOpen())
                        <a href="{{ route('public.menu.show', ['shareToken' => $menu->share_token, 'edit' => $order->order_code]) }}"
                           class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            Sửa lại món / ghi chú
                        </a>
                    @endif
                    <form method="POST" action="{{ route('public.menu.orders.cancel', [$menu->share_token, $order->order_code]) }}">
                        @csrf
                        <button type="submit"
                                onclick="return confirm('Hủy đơn tạm {{ $order->order_code }}?')"
                                class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                            Hủy đơn tạm
                        </button>
                    </form>
                </div>
            @endif
        </div>

        <!-- VietQR Payment Box -->
        @if ($vietQrUrl)
            <div class="rounded-2xl border border-indigo-200 bg-white p-5 text-center shadow-2xs">
                <h2 class="text-base font-bold text-slate-900">Cách 1: Quét mã VietQR</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Mở app ngân hàng quét mã bên dưới (giữ nguyên nội dung CK <span class="font-mono font-bold text-brand-700">{{ $order->order_code }}</span>).
                </p>

                <div class="my-4 flex justify-center">
                    <img src="{{ $vietQrUrl }}" alt="VietQR {{ $order->order_code }}" class="h-64 w-64 rounded-xl border border-slate-200 object-contain">
                </div>

                <div class="mx-auto max-w-sm space-y-1.5 rounded-xl bg-slate-50 p-3 text-left text-xs">
                    <div><span class="text-slate-500">Ngân hàng:</span> <span class="font-semibold">{{ $bankCode }}</span></div>
                    <div><span class="text-slate-500">Số tài khoản:</span> <span class="font-mono font-semibold">{{ $bankAccount }}</span></div>
                    @if ($bankOwner)
                        <div><span class="text-slate-500">Chủ TK:</span> <span class="font-semibold">{{ $bankOwner }}</span></div>
                    @endif
                    <div><span class="text-slate-500">Nội dung CK:</span> <span class="font-mono font-bold text-brand-700">{{ $order->order_code }}</span></div>
                </div>

                @if ($sepayEnabled)
                    <p id="polling-hint" class="mt-3 text-xs text-emerald-700">
                        Hệ thống đang tự động kiểm tra giao dịch mỗi 3 giây...
                    </p>
                @endif
            </div>
        @else
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900">
                Chủ menu chưa hoàn tất cài đặt SePay (Secret Key, Ngân hàng, STK, Chủ TK, Prefix) nên chưa hiển thị mã VietQR.
            </div>
        @endif

        <!-- Manual Transfer Confirmation (No file upload) -->
        @if ($isOwnerGuest && $order->payment_status === 'awaiting_payment' && $menu->isCurrentlyOpen())
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <h2 class="text-base font-bold text-slate-900">Cách 2: Xác nhận đã chuyển khoản thủ công</h2>
                <p class="mt-1 text-xs text-slate-500">Dùng khi bạn tự chuyển khoản và muốn báo cho chủ menu kiểm tra đối soát.</p>

                <form method="POST" action="{{ route('public.menu.orders.manual', [$menu->share_token, $order->order_code]) }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-700">Mã giao dịch / ghi chú CK (tùy chọn)</label>
                        <input name="transfer_reference" type="text" placeholder="VD: Đã CK Vietcombank lúc 11:30" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    </div>
                    <button type="submit" class="w-full rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
                        Tôi đã chuyển khoản
                    </button>
                </form>
            </div>
        @endif
    </main>

    @include('partials.footer')

    <script>
        const statusUrl = @json(route('public.menu.orders.status', [$menu->share_token, $order->order_code]));
        const completeUrl = @json(route('public.menu.orders.show', [$menu->share_token, $order->order_code]));
        const storageKey = 'group_order_draft_{{ $menu->share_token }}';

        let pollTimer = setInterval(async () => {
            try {
                const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                if (data.payment_status === 'confirmed') {
                    clearInterval(pollTimer);
                    localStorage.removeItem(storageKey);
                    window.location.href = completeUrl;
                } else if (data.payment_status && data.payment_status !== 'awaiting_payment') {
                    const badge = document.getElementById('status-badge');
                    if (badge && data.status_label) badge.innerText = data.status_label;
                }
            } catch (e) {}
        }, 3000);
    </script>
</body>
</html>
