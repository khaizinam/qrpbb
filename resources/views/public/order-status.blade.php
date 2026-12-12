<!DOCTYPE html>
<html lang="vi">
<head>
    @section('title', 'Chi tiết đơn ' . $order->order_code)
    @include('partials.head')
</head>
<body class="flex min-h-screen flex-col bg-slate-50 text-slate-900 antialiased">
    <main class="mx-auto w-full max-w-2xl flex-1 px-4 py-8 sm:px-6 min-h-[calc(100vh-80px)] space-y-5">
        <a href="{{ route('public.menu.show', $menu->share_token) }}" class="inline-block text-xs font-semibold text-brand-600 hover:underline">
            &larr; Quay lại menu {{ $menu->title }}
        </a>

        @include('partials.flash')

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <div class="font-mono text-xs font-bold text-brand-700">{{ $order->order_code }}</div>
                    <h1 class="mt-0.5 text-xl font-bold text-slate-900">{{ $order->customer_name }}</h1>
                    <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-500">
                        <span>Menu: <span class="font-medium text-slate-700">{{ $menu->title }}</span></span>
                        @if ($menu->created_at)
                            <span>&bull; Tạo menu: {{ $menu->created_at->format('d/m/Y H:i') }}</span>
                        @endif
                        @if ($order->created_at)
                            <span>&bull; Đặt đơn: {{ $order->created_at->format('d/m/Y H:i') }}</span>
                        @endif
                    </div>
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $order->payment_status === 'confirmed' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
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
                    <li class="flex items-center justify-between py-2.5">
                        <div>
                            <div class="font-medium text-slate-900">{{ $item->item_name_snapshot }} &times; {{ $item->quantity }}</div>
                            @if ($item->note)
                                <div class="text-xs text-slate-500">{{ $item->note }}</div>
                            @endif
                        </div>
                        <span class="font-semibold">{{ number_format($item->line_total) }} đ</span>
                    </li>
                @endforeach
            </ul>

            <div class="mt-4 flex items-center justify-between border-t border-slate-200 pt-4 text-base font-bold">
                <span>Tổng cộng</span>
                <span class="text-brand-700">{{ number_format($order->total_amount) }} đ</span>
            </div>
        </div>
    </main>

    @include('partials.footer')
</body>
</html>
