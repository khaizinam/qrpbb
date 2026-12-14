@extends('layouts.app')

@section('title', 'Đối soát & Xuất Bill: ' . $menu->title)
@section('page_title', 'Tổng hợp Món & Đối soát Bill')

@section('content')
    @php
        $nextBillNum = $bills->count() + 1;
        $menuCurrentlyOpen = $menu->isCurrentlyOpen();
        $isClosedOrExported = ! $menuCurrentlyOpen || $selectedBill->isClosed();
    @endphp

    <div class="space-y-6">
        <!-- Bill Selector & Clone / Reuse Banner -->
        <div class="rounded-2xl border {{ $isClosedOrExported ? 'border-purple-200 bg-purple-50/50' : 'border-slate-200 bg-white' }} p-5 shadow-2xs">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $menuCurrentlyOpen ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700' }}">
                            Menu: {{ $menu->availabilityLabel() }}
                        </span>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $selectedBill->isClosed() ? 'bg-purple-100 text-purple-700' : 'bg-indigo-100 text-indigo-700' }}">
                            {{ $selectedBill->isClosed() ? 'Bill đã đóng & xuất' : 'Bill đang mở' }}
                        </span>
                    </div>
                    <h2 class="mt-1.5 text-lg font-bold text-slate-900">{{ $menu->title }} — {{ $selectedBill->title }}</h2>
                    <p class="text-xs text-slate-500">
                        Ngày bill: {{ $selectedBill->bill_date?->format('d/m/Y') }}
                        @if ($menu->created_at)
                            &bull; Tạo menu lúc: <span class="font-medium text-slate-700">{{ $menu->created_at->format('d/m/Y H:i') }}</span>
                        @endif
                        &bull; Menu hiện có {{ $bills->count() }} bill.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button"
                            onclick='openCloneModal(@json(route("menus.clone", $menu)), @json($menu->title), @json($todayDate))'
                            class="rounded-xl {{ $isClosedOrExported ? 'bg-brand-600 text-white shadow-sm hover:bg-brand-700' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }} px-4 py-2 text-xs font-semibold">
                        Clone Menu (Copy toàn bộ món)
                    </button>

                    <button type="button"
                            onclick='openNewBillModal(@json(route("menus.new-bill", $menu)), @json($menu->title . " (Đợt " . $nextBillNum . ")"), @json($todayDate))'
                            class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">
                        + Mở bill mới (Tái sử dụng menu)
                    </button>

                    <a href="{{ route('menus.edit', $menu) }}"
                       class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Quản lý món
                    </a>
                </div>
            </div>

            @if ($bills->count() > 1)
                <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-200/80 pt-3">
                    <span class="text-xs font-semibold text-slate-600">Chọn đợt bill:</span>
                    @foreach ($bills as $b)
                        <a href="{{ route('menus.reconcile', ['menu' => $menu, 'bill_id' => $b->id]) }}"
                           class="rounded-xl px-3 py-1.5 text-xs font-semibold transition {{ $b->id === $selectedBill->id ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                            {{ $b->bill_date?->format('d/m') }} — {{ $b->title }}
                            ({{ $b->isClosed() ? 'Đã xuất' : 'Đang mở' }})
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Summary Stats for Selected Bill -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tổng tiền khách đặt</div>
                <div class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($selectedBill->total_ordered_amount) }} đ</div>
                <div class="mt-1 text-xs text-slate-500">{{ $officialOrders->count() }} đơn chính thức</div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tiền đã thu xác nhận</div>
                <div class="mt-2 text-2xl font-bold text-emerald-600">{{ number_format($selectedBill->total_confirmed_amount) }} đ</div>
                <div class="mt-1 text-xs text-slate-500">Đơn nháp chưa thanh toán: {{ $draftOrders->count() }}</div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Bill quán sau phụ phí/giảm</div>
                <div class="mt-2 text-2xl font-bold text-indigo-600">{{ number_format($selectedBill->final_bill_amount) }} đ</div>
                <div class="mt-1 text-xs text-slate-500">Gốc: {{ number_format($selectedBill->actual_bill_amount) }} đ</div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Chênh lệch (Đã thu - Bill)</div>
                <div class="mt-2 text-2xl font-bold {{ $selectedBill->discrepancy_amount >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                    {{ $selectedBill->discrepancy_amount >= 0 ? '+' : '' }}{{ number_format($selectedBill->discrepancy_amount) }} đ
                </div>
                <div class="mt-1 text-xs text-slate-500">{{ $selectedBill->discrepancy_amount >= 0 ? 'Đủ / dư' : 'Còn thiếu' }}</div>
            </div>
        </div>

        <!-- Part 1: Aggregated Items -->
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
            <h3 class="text-base font-bold text-slate-900">1. Tổng hợp món cần đặt quán</h3>
            <p class="mt-0.5 text-xs text-slate-500">Chỉ tính đơn chính thức (đã thanh toán / chờ duyệt), không tính đơn tạm chưa trả tiền.</p>

            @if (empty($itemSummary))
                <p class="mt-4 text-sm text-slate-500">Chưa có món nào được đặt chính thức trong bill này.</p>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Tên món</th>
                                <th class="px-4 py-3 text-right">Đơn giá</th>
                                <th class="px-4 py-3 text-center">Tổng SL</th>
                                <th class="px-4 py-3 text-center">Đã trả</th>
                                <th class="px-4 py-3 text-center">Chưa trả</th>
                                <th class="px-4 py-3 text-right">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($itemSummary as $row)
                                <tr>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $row['name'] }}</td>
                                    <td class="px-4 py-3 text-right text-slate-600">{{ number_format($row['unit_price']) }} đ</td>
                                    <td class="px-4 py-3 text-center font-bold text-slate-900">{{ $row['total_qty'] }}</td>
                                    <td class="px-4 py-3 text-center text-emerald-600 font-semibold">{{ $row['paid_qty'] }}</td>
                                    <td class="px-4 py-3 text-center text-amber-600 font-semibold">{{ $row['unpaid_qty'] }}</td>
                                    <td class="px-4 py-3 text-right font-semibold text-slate-900">{{ number_format($row['total_amount']) }} đ</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Part 2: Customer Orders & Notes (Official + Unpaid Drafts) -->
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-base font-bold text-slate-900">
                    2. Danh sách đơn theo từng khách ({{ $officialOrders->count() + $draftOrders->count() }})
                </h3>
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 font-semibold text-emerald-700">
                        {{ $officialOrders->count() }} đơn chính thức
                    </span>
                    <span class="rounded-full bg-amber-50 px-2.5 py-0.5 font-semibold text-amber-800">
                        {{ $draftOrders->count() }} đơn nháp chưa thanh toán
                    </span>
                    @if ($cancelledOrders->isNotEmpty())
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-semibold text-slate-600">
                            {{ $cancelledOrders->count() }} đơn đã hủy
                        </span>
                    @endif
                </div>
            </div>

            @if ($officialOrders->isEmpty() && $draftOrders->isEmpty() && $cancelledOrders->isEmpty())
                <p class="text-sm text-slate-500">Chưa có đơn hàng nào trong bill này.</p>
            @endif

            @if ($officialOrders->isNotEmpty())
                <div class="space-y-4">
                    @foreach ($officialOrders as $order)
                        <div class="rounded-xl border border-slate-200 p-4">
                            <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                                <div class="space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-xs font-bold text-brand-700 bg-brand-50 px-2 py-0.5 rounded-md">{{ $order->order_code }}</span>
                                        <span class="text-sm font-bold text-slate-900">{{ $order->customer_name }}</span>
                                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $order->payment_status === 'confirmed' ? 'bg-emerald-100 text-emerald-700' : ($order->payment_status === 'mismatch' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">
                                            {{ $order->statusLabel() }}
                                        </span>
                                        @if ($order->created_at)
                                            <span class="text-xs text-slate-500">
                                                &bull; Đặt lúc {{ $order->created_at->format('d/m/Y H:i') }}
                                            </span>
                                        @endif
                                        @if ($order->confirmed_at)
                                            <span class="text-xs text-emerald-600">
                                                &bull; Xác nhận {{ $order->confirmed_at->format('d/m/Y H:i') }}
                                            </span>
                                        @endif
                                    </div>

                                    @if ($order->note)
                                        <div class="rounded-lg border border-amber-200 bg-amber-50/80 px-3 py-1.5 text-xs text-amber-900">
                                            <span class="font-semibold">Ghi chú của khách:</span> {{ $order->note }}
                                        </div>
                                    @endif

                                    <ul class="space-y-0.5 text-xs text-slate-700">
                                        @foreach ($order->items as $item)
                                            <li>
                                                &bull; {{ $item->item_name_snapshot }} &times; {{ $item->quantity }} = {{ number_format($item->line_total) }} đ
                                                @if ($item->note)
                                                    <span class="text-slate-500 italic">({{ $item->note }})</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>

                                    <div class="text-xs text-slate-600">
                                        Tổng đơn: <span class="font-bold text-slate-900">{{ number_format($order->total_amount) }} đ</span>
                                        @if ($order->paid_amount !== null)
                                            &bull; Thực nhận: <span class="font-bold text-emerald-600">{{ number_format($order->paid_amount) }} đ</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex flex-col items-start gap-2 lg:items-end">
                                    <form method="POST" action="{{ route('menus.orders.payment', [$menu, $order]) }}" class="flex flex-wrap items-center gap-2 lg:max-w-md">
                                        @csrf
                                        @method('PATCH')
                                        <select name="payment_status" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                            <option value="confirmed" {{ $order->payment_status === 'confirmed' ? 'selected' : '' }}>Đã thanh toán</option>
                                            <option value="pending_confirmation" {{ $order->payment_status === 'pending_confirmation' ? 'selected' : '' }}>Chờ duyệt CK</option>
                                            <option value="mismatch" {{ $order->payment_status === 'mismatch' ? 'selected' : '' }}>Lệch số tiền</option>
                                            <option value="unpaid" {{ $order->payment_status === 'unpaid' ? 'selected' : '' }}>Chưa thanh toán</option>
                                            <option value="cancelled" {{ $order->payment_status === 'cancelled' ? 'selected' : '' }}>Hủy đơn</option>
                                        </select>
                                        <input name="paid_amount"
                                               type="number"
                                               min="0"
                                               value="{{ $order->paid_amount ?? $order->total_amount }}"
                                               placeholder="Thực nhận"
                                               class="w-28 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                        <button type="submit"
                                                class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">
                                            Cập nhật
                                        </button>
                                    </form>

                                    @if ($order->payment_status !== 'confirmed')
                                        <button type="button"
                                                onclick='copyText(@json($order->checkoutShareUrl($menu)), this)'
                                                class="rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                                            Copy link checkout
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($draftOrders->isNotEmpty())
                <div class="{{ $officialOrders->isNotEmpty() ? 'border-t border-slate-200 pt-5' : '' }}">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h4 class="text-sm font-bold text-amber-900">
                                Đơn nháp chưa thanh toán ({{ $draftOrders->count() }})
                            </h4>
                            <p class="text-xs text-slate-500">
                                Khách đã chọn món nhưng chưa hoàn tất chuyển khoản. Bạn có thể gửi lại link checkout để khách thanh toán.
                            </p>
                        </div>
                        <span class="rounded-lg bg-amber-100/80 px-2.5 py-1 text-xs font-semibold text-amber-900">
                            Tổng tạm tính: {{ number_format($draftOrders->sum('total_amount')) }} đ
                        </span>
                    </div>

                    <div class="space-y-3">
                        @foreach ($draftOrders as $draft)
                            @php
                                $draftCheckoutUrl = $draft->checkoutShareUrl($menu);
                            @endphp
                            <div class="rounded-xl border border-dashed border-amber-300 bg-amber-50/40 p-4">
                                <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                                    <div class="space-y-1.5">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="rounded-md bg-amber-100 px-2 py-0.5 font-mono text-xs font-bold text-amber-900">{{ $draft->order_code }}</span>
                                            <span class="text-sm font-bold text-slate-900">{{ $draft->customer_name }}</span>
                                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                                Đơn nháp chưa thanh toán
                                            </span>
                                            @if ($draft->created_at)
                                                <span class="text-xs text-slate-500">
                                                    &bull; Tạo lúc {{ $draft->created_at->format('d/m/Y H:i') }}
                                                </span>
                                            @endif
                                        </div>

                                        @if ($draft->note)
                                            <div class="rounded-lg border border-amber-200 bg-white/80 px-3 py-1.5 text-xs text-amber-900">
                                                <span class="font-semibold">Ghi chú của khách:</span> {{ $draft->note }}
                                            </div>
                                        @endif

                                        <ul class="space-y-0.5 text-xs text-slate-700">
                                            @foreach ($draft->items as $item)
                                                <li>
                                                    &bull; {{ $item->item_name_snapshot }} &times; {{ $item->quantity }} = {{ number_format($item->line_total) }} đ
                                                    @if ($item->note)
                                                        <span class="text-slate-500 italic">({{ $item->note }})</span>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>

                                        <div class="text-xs text-slate-600">
                                            Tổng đơn nháp: <span class="font-bold text-slate-900">{{ number_format($draft->total_amount) }} đ</span>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="button"
                                                onclick='copyText(@json($draftCheckoutUrl), this)'
                                                class="inline-flex items-center gap-1.5 rounded-xl bg-brand-600 px-3 py-2 text-xs font-semibold text-white shadow-2xs transition hover:bg-brand-700">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                                            </svg>
                                            Copy link checkout
                                        </button>

                                        <a href="{{ $draftCheckoutUrl }}"
                                           target="_blank"
                                           rel="noopener"
                                           class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                            Mở checkout
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($cancelledOrders->isNotEmpty())
                <div class="{{ ($officialOrders->isNotEmpty() || $draftOrders->isNotEmpty()) ? 'border-t border-slate-200 pt-5' : '' }}">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h4 class="text-sm font-bold text-slate-700">
                                Đơn đã hủy ({{ $cancelledOrders->count() }})
                            </h4>
                            <p class="text-xs text-slate-500">
                                Các đơn đã hủy được lưu giữ để tra cứu đối soát và không tính vào tổng bill. Bạn có thể đổi lại trạng thái nếu cần khôi phục.
                            </p>
                        </div>
                    </div>

                    <div class="space-y-3">
                        @foreach ($cancelledOrders as $cancelled)
                            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                                <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                                    <div class="space-y-1.5">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="rounded-md bg-slate-200 px-2 py-0.5 font-mono text-xs font-bold text-slate-700">{{ $cancelled->order_code }}</span>
                                            <span class="text-sm font-bold text-slate-800">{{ $cancelled->customer_name }}</span>
                                            <span class="rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                                                {{ $cancelled->statusLabel() }}
                                            </span>
                                            @if ($cancelled->created_at)
                                                <span class="text-xs text-slate-500">
                                                    &bull; Tạo lúc {{ $cancelled->created_at->format('d/m/Y H:i') }}
                                                </span>
                                            @endif
                                        </div>

                                        @if ($cancelled->note)
                                            <div class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-700">
                                                <span class="font-semibold">Ghi chú của khách:</span> {{ $cancelled->note }}
                                            </div>
                                        @endif

                                        <ul class="space-y-0.5 text-xs text-slate-600">
                                            @foreach ($cancelled->items as $item)
                                                <li>
                                                    &bull; {{ $item->item_name_snapshot }} &times; {{ $item->quantity }} = {{ number_format($item->line_total) }} đ
                                                    @if ($item->note)
                                                        <span class="text-slate-500 italic">({{ $item->note }})</span>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>

                                        <div class="text-xs text-slate-600">
                                            Tổng đơn: <span class="font-bold text-slate-800">{{ number_format($cancelled->total_amount) }} đ</span>
                                        </div>
                                    </div>

                                    <div class="flex flex-col items-start gap-2 lg:items-end">
                                        <form method="POST" action="{{ route('menus.orders.payment', [$menu, $cancelled]) }}" class="flex flex-wrap items-center gap-2 lg:max-w-md">
                                            @csrf
                                            @method('PATCH')
                                            <select name="payment_status" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                                <option value="cancelled" selected>Hủy đơn</option>
                                                <option value="confirmed">Khôi phục: Đã thanh toán</option>
                                                <option value="pending_confirmation">Khôi phục: Chờ duyệt CK</option>
                                                <option value="mismatch">Khôi phục: Lệch số tiền</option>
                                                <option value="unpaid">Khôi phục: Chưa thanh toán</option>
                                            </select>
                                            <input name="paid_amount"
                                                   type="number"
                                                   min="0"
                                                   value="{{ $cancelled->paid_amount ?? $cancelled->total_amount }}"
                                                   placeholder="Thực nhận"
                                                   class="w-28 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                            <button type="submit"
                                                    class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">
                                                Cập nhật
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        @if ($unmatchedTransactions->isNotEmpty())
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
                <h3 class="text-base font-bold text-slate-900">3. Giao dịch SePay chưa khớp ({{ $unmatchedTransactions->count() }})</h3>
                <div class="mt-3 space-y-3">
                    @foreach ($unmatchedTransactions as $tx)
                        <div class="flex flex-col gap-2 rounded-xl border border-slate-200 p-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="text-xs">
                                <span class="font-bold text-emerald-700">+{{ number_format($tx->transfer_amount) }} đ</span>
                                &bull; {{ $tx->gateway }} &bull; <span class="font-mono">{{ $tx->content }}</span>
                            </div>
                            <form method="POST" action="{{ route('menus.transactions.match', [$menu, $tx]) }}" class="flex items-center gap-2">
                                @csrf
                                <select name="order_id" required class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                    <option value="">Chọn đơn cần ghép...</option>
                                    @foreach ($matchableOrders as $mo)
                                        <option value="{{ $mo->id }}">{{ $mo->order_code }} - {{ $mo->customer_name }} ({{ number_format($mo->total_amount) }} đ)</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white">Ghép đơn</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    @include('partials.clone-modal')
@endsection
