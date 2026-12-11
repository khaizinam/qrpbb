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
                        Ngày bill: {{ $selectedBill->bill_date?->format('d/m/Y') }} &bull; Menu hiện có {{ $bills->count() }} bill.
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
                <div class="mt-1 text-xs text-slate-500">Đơn tạm đang chờ QR: {{ $draftOrders->count() }}</div>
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

        <!-- Part 2: Customer Orders & Notes -->
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
            <h3 class="text-base font-bold text-slate-900">2. Danh sách đơn theo từng khách ({{ $officialOrders->count() }})</h3>

            @if ($officialOrders->isEmpty())
                <p class="mt-4 text-sm text-slate-500">Chưa có đơn hàng chính thức nào trong bill này.</p>
            @else
                <div class="mt-4 space-y-4">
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
                                        <span class="text-xs text-slate-500">({{ $order->payment_method }})</span>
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
                                        @if ($order->transfer_reference)
                                            &bull; Mã CK: <span class="font-mono">{{ $order->transfer_reference }}</span>
                                        @endif
                                    </div>
                                </div>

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
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Part 3: Group Bill Export / Reconciliation Form -->
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
            <h3 class="text-base font-bold text-slate-900">3. Đối soát &amp; Xuất Bill nhóm</h3>
            <p class="mt-0.5 text-xs text-slate-500">Nhập hóa đơn tổng từ quán. Khi bấm "Đóng menu &amp; Xuất bill", bill được chốt lại và bạn có thể Clone sang menu mới hoặc Mở bill mới.</p>

            <form method="POST" action="{{ route('menus.group-bill.update', $menu) }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="bill_id" value="{{ $selectedBill->id }}">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Tên đợt Bill</label>
                        <input name="title" type="text" required value="{{ old('title', $selectedBill->title) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Ngày của Bill</label>
                        <input name="bill_date" type="date" required value="{{ old('bill_date', $selectedBill->bill_date?->toDateString()) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Tổng bill quán gốc (VND)</label>
                        <input name="actual_bill_amount" type="number" min="0" required value="{{ old('actual_bill_amount', $selectedBill->actual_bill_amount) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Phí ship / phụ phí (VND)</label>
                        <input name="extra_fee" type="number" min="0" value="{{ old('extra_fee', $selectedBill->extra_fee) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Giảm giá / Voucher (VND)</label>
                        <input name="discount_amount" type="number" min="0" value="{{ old('discount_amount', $selectedBill->discount_amount) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Mã hóa đơn quán / Grab / ShopeeFood</label>
                    <input name="bill_reference" type="text" value="{{ old('bill_reference', $selectedBill->bill_reference) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Ghi chú đối soát</label>
                    <textarea name="note" rows="2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">{{ old('note', $selectedBill->note) }}</textarea>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2">
                    <button type="submit" name="action" value="save"
                            class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 hover:bg-slate-50">
                        Lưu đối soát
                    </button>
                    <button type="submit" name="action" value="export_close"
                            class="rounded-xl bg-purple-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-purple-700">
                        Đóng menu &amp; Xuất bill
                    </button>
                </div>
            </form>
        </div>

        @if ($unmatchedTransactions->isNotEmpty())
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
                <h3 class="text-base font-bold text-slate-900">4. Giao dịch SePay chưa khớp ({{ $unmatchedTransactions->count() }})</h3>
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
