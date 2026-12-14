@extends('layouts.app')

@section('title', 'Quản lý Menu: ' . $menu->title)
@section('page_title', 'Quản lý Menu & Danh sách món')

@section('content')
    @php
        $hasClosedBill = $menu->groupBills->contains(fn ($b) => $b->status === 'closed');
        $nextBillNum = $menu->groupBills->count() + 1;
        $menuCurrentlyOpen = $menu->isCurrentlyOpen();
        $menuState = $menu->availabilityState();
    @endphp

    <div class="space-y-6">
        <!-- Header Status + Share + Clone / Reuse Actions -->
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $menuCurrentlyOpen ? 'bg-emerald-100 text-emerald-700' : ($menuState === 'scheduled' ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-700') }}">
                            {{ $menu->availabilityLabel() }}
                        </span>
                        <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700">
                            Ngày menu: {{ $menu->menu_date?->format('d/m/Y') }}
                        </span>
                        @if ($menu->created_at)
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
                                Tạo lúc: {{ $menu->created_at->format('d/m/Y H:i') }}
                            </span>
                        @endif
                        <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700">
                            {{ $menu->groupBills->count() }} đợt bill
                        </span>
                        @if ($menu->opens_at)
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs text-slate-600">
                                Tự mở: {{ $menu->opens_at->format('d/m H:i') }}
                            </span>
                        @endif
                        @if ($menu->closes_at)
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs text-slate-600">
                                Tự khóa: {{ $menu->closes_at->format('d/m H:i') }}
                            </span>
                        @endif
                        @if ($menu->is_starred)
                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                <svg class="h-3.5 w-3.5 fill-amber-500 text-amber-500" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                </svg>
                                Ngân hàng mẫu
                            </span>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                        <span>Link cho khách đặt món:</span>
                        <a href="{{ $shareUrl }}" target="_blank" class="font-mono font-semibold text-brand-600 hover:underline">{{ $shareUrl }}</a>
                        <button type="button"
                                onclick="copyText('{{ $shareUrl }}', this)"
                                class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                            Copy link
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('menus.toggle-star', $menu) }}">
                        @csrf
                        <button type="submit"
                                title="{{ $menu->is_starred ? 'Đang chia sẻ trong Ngân hàng Menu mẫu — bấm để bỏ dấu sao' : 'Đánh dấu sao để chia sẻ vào Ngân hàng Menu mẫu' }}"
                                class="inline-flex items-center gap-1 rounded-xl border px-3.5 py-2 text-xs font-semibold transition {{ $menu->is_starred ? 'border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100' : 'border-slate-200 bg-white text-slate-700 hover:border-amber-300 hover:bg-amber-50/50 hover:text-amber-700' }}">
                            @if ($menu->is_starred)
                                <svg class="h-3.5 w-3.5 fill-amber-500 text-amber-500" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                </svg>
                                <span>Đã gắn sao</span>
                            @else
                                <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
                                </svg>
                                <span>Gắn sao (Chia sẻ mẫu)</span>
                            @endif
                        </button>
                    </form>

                    <a href="{{ route('menus.reconcile', $menu) }}"
                       class="rounded-xl border border-indigo-200 bg-indigo-50 px-3.5 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                        Tổng hợp &amp; Đối soát Bill
                    </a>

                    <button type="button"
                            onclick='openCloneModal(@json(route("menus.clone", $menu)), @json($menu->title), @json($todayDate))'
                            class="rounded-xl {{ (! $menuCurrentlyOpen || $hasClosedBill) ? 'bg-brand-600 text-white shadow-sm hover:bg-brand-700' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }} px-3.5 py-2 text-xs font-semibold">
                        Clone Menu (Đổi ngày/tiêu đề)
                    </button>

                    <button type="button"
                            onclick='openNewBillModal(@json(route("menus.new-bill", $menu)), @json($menu->title . " (Đợt " . $nextBillNum . ")"), @json($todayDate))'
                            class="rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">
                        + Mở bill mới (Dùng lại menu)
                    </button>

                    <form method="POST" action="{{ route('menus.toggle-status', $menu) }}">
                        @csrf
                        <button type="submit"
                                class="rounded-xl border {{ $menuCurrentlyOpen ? 'border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100' : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }} px-3.5 py-2 text-xs font-semibold">
                            {{ $menuCurrentlyOpen ? 'Đóng menu' : ($menuState === 'scheduled' ? 'Mở ngay' : 'Mở lại menu') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Add Item Form (Pure Name + VND Price) -->
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
            <h2 class="text-base font-bold text-slate-900">Thêm món mới vào Menu</h2>
            <p class="mt-0.5 text-xs text-slate-500">Chỉ nhập Tên món và Giá tiền VND (không cần hình ảnh, không cần giảm giá).</p>

            <form method="POST" action="{{ route('menus.items.store', $menu) }}" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-12">
                @csrf
                <div class="sm:col-span-6">
                    <label for="new-item-name" class="mb-1 block text-xs font-medium text-slate-600">Tên món</label>
                    <input id="new-item-name"
                           name="name"
                           type="text"
                           required
                           placeholder="VD: Trà sữa truyền thống size L"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none">
                </div>
                <div class="sm:col-span-4">
                    <label for="new-item-price" class="mb-1 block text-xs font-medium text-slate-600">Giá tiền (VND)</label>
                    <input id="new-item-price"
                           name="price"
                           type="number"
                           min="0"
                           step="1000"
                           required
                           placeholder="VD: 35000"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none">
                </div>
                <div class="sm:col-span-2 flex items-end">
                    <button type="submit"
                            class="w-full rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-700">
                        + Thêm món
                    </button>
                </div>
            </form>

            <!-- Bulk Paste Add Items (Split by newline & |) -->
            <form method="POST" action="{{ route('menus.items.bulk', $menu) }}" class="mt-5 border-t border-slate-200 pt-5">
                @csrf
                <label for="bulk_items_edit" class="block text-sm font-bold text-slate-800">
                    Hoặc thêm nhanh nhiều món dạng text (tự cắt theo dòng &amp; dấu <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">|</code>)
                </label>
                <p class="mt-0.5 text-xs text-slate-500">
                    Mỗi dòng 1 món theo mẫu <code class="rounded bg-slate-100 px-1 py-0.5">Cơm tấm | 30000</code>
                </p>
                <div class="mt-2.5 flex flex-col gap-3 sm:flex-row sm:items-end">
                    <textarea id="bulk_items_edit"
                              name="bulk_items"
                              rows="3"
                              required
                              placeholder="Cơm tấm | 30000&#10;Cơm sườn trứng | 35000"
                              class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2.5 font-mono text-sm focus:border-brand-500 focus:outline-none">{{ old('bulk_items') }}</textarea>
                    <button type="submit"
                            class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 sm:shrink-0">
                        + Thêm hàng loạt
                    </button>
                </div>
            </form>

            <!-- Items List -->
            <div class="mt-6">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">Danh sách món hiện tại ({{ $menu->items->count() }})</h3>
                        @if ($menu->items->isNotEmpty())
                            <p class="mt-0.5 text-xs text-slate-500">Chỉnh sửa trực tiếp nhiều món cùng lúc rồi bấm nút cập nhật 1 lần để lưu tất cả.</p>
                        @endif
                    </div>
                    @if ($menu->items->isNotEmpty())
                        <button type="submit"
                                form="menu-update-form"
                                class="rounded-xl bg-brand-600 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-brand-700">
                            Cập nhật Menu &amp; Tất cả món
                        </button>
                    @endif
                </div>

                @if ($menu->items->isEmpty())
                    <p class="rounded-xl border border-dashed border-slate-200 p-4 text-center text-sm text-slate-500">
                        Chưa có món nào trong menu. Hãy thêm món ở form phía trên.
                    </p>
                @else
                    <div class="space-y-2.5">
                        @foreach ($menu->items as $item)
                            <div class="flex flex-col gap-2 rounded-xl border border-slate-200 p-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex flex-1 flex-wrap items-center gap-2">
                                    <input form="menu-update-form"
                                           name="items[{{ $item->id }}][name]"
                                           type="text"
                                           value="{{ old("items.{$item->id}.name", $item->name) }}"
                                           required
                                           class="min-w-[180px] flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-brand-500 focus:outline-none">
                                    <input form="menu-update-form"
                                           name="items[{{ $item->id }}][price]"
                                           type="number"
                                           min="0"
                                           value="{{ old("items.{$item->id}.price", $item->price) }}"
                                           required
                                           class="w-32 rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-brand-500 focus:outline-none">
                                    <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700">
                                        <input form="menu-update-form"
                                               type="hidden"
                                               name="items[{{ $item->id }}][is_available]"
                                               value="0">
                                        <input form="menu-update-form"
                                               type="checkbox"
                                               name="items[{{ $item->id }}][is_available]"
                                               value="1"
                                               {{ old("items.{$item->id}.is_available", $item->is_available) ? 'checked' : '' }}
                                               class="h-4 w-4 rounded border-slate-300 text-brand-600">
                                        <span>Còn món</span>
                                    </label>
                                </div>

                                <form method="POST" action="{{ route('menus.items.destroy', [$menu, $item]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            onclick='return confirm(@json("Xóa món {$item->name} khỏi menu?"))'
                                            class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                        Xóa
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4 flex justify-end">
                        <button type="submit"
                                form="menu-update-form"
                                class="rounded-xl bg-brand-600 px-5 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-brand-700">
                            Cập nhật Menu &amp; Tất cả món
                        </button>
                    </div>
                @endif
            </div>
        </div>

        <!-- Multi-Bill History for this Menu -->
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Các đợt Bill của Menu này ({{ $menu->groupBills->count() }})</h2>
                    <p class="mt-0.5 text-xs text-slate-500">1 menu có thể dùng lại qua nhiều ngày với nhiều bill độc lập, hoặc bạn có thể Clone sang menu mới.</p>
                </div>
                <button type="button"
                        onclick='openNewBillModal(@json(route("menus.new-bill", $menu)), @json($menu->title . " (Đợt " . $nextBillNum . ")"), @json($todayDate))'
                        class="rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700">
                    + Mở đợt bill mới
                </button>
            </div>

            <div class="mt-4 divide-y divide-slate-200 rounded-xl border border-slate-200">
                @foreach ($menu->groupBills as $bill)
                    <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $bill->status === 'open' ? 'bg-emerald-100 text-emerald-700' : 'bg-purple-100 text-purple-700' }}">
                                    {{ $bill->status === 'open' ? 'Bill đang mở' : 'Đã đóng & xuất bill' }}
                                </span>
                                <span class="text-xs font-medium text-slate-500">{{ $bill->bill_date?->format('d/m/Y') }}</span>
                                <span class="text-xs text-slate-500">&bull; {{ $bill->official_orders_count }} đơn</span>
                            </div>
                            <div class="mt-1 text-sm font-bold text-slate-900">{{ $bill->title }}</div>
                            <div class="mt-0.5 text-xs text-slate-500">
                                Đã xác nhận: <span class="font-semibold text-emerald-600">{{ number_format($bill->total_confirmed_amount) }} đ</span>
                                &bull; Bill thực tế: <span class="font-semibold text-slate-700">{{ number_format($bill->final_bill_amount) }} đ</span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('menus.reconcile', ['menu' => $menu, 'bill_id' => $bill->id]) }}"
                               class="rounded-xl border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                                Xem &amp; Đối soát Bill
                            </a>

                            @if ($bill->status === 'closed' || ! $menu->is_open)
                                <button type="button"
                                        onclick='openCloneModal(@json(route("menus.clone", $menu)), @json($menu->title), @json($todayDate))'
                                        class="rounded-xl bg-brand-600 px-3 py-2 text-xs font-semibold text-white hover:bg-brand-700">
                                    Clone Menu
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Edit Menu Metadata & Schedule -->
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
            <h2 class="text-base font-bold text-slate-900">Cập nhật thông tin &amp; Lịch tự động đóng/mở Menu</h2>
            <p class="mt-0.5 text-xs text-slate-500">
                Thông tin tài khoản ngân hàng VietQR sử dụng theo <a href="{{ route('settings.edit') }}" class="font-semibold text-brand-600 hover:underline">Cài đặt SePay</a>.
            </p>
            <form id="menu-update-form" method="POST" action="{{ route('menus.update', $menu) }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Tiêu đề Menu</label>
                        <input name="title" type="text" required value="{{ old('title', $menu->title) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Ngày</label>
                        <input name="menu_date" type="date" required value="{{ old('menu_date', $menu->menu_date?->toDateString()) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Tự động mở lúc (tùy chọn)</label>
                        <input name="opens_at"
                               type="datetime-local"
                               value="{{ old('opens_at', $menu->opens_at?->format('Y-m-d\TH:i')) }}"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Tự động khóa lúc (tùy chọn)</label>
                        <input name="closes_at"
                               type="datetime-local"
                               value="{{ old('closes_at', $menu->closes_at?->format('Y-m-d\TH:i')) }}"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Mô tả</label>
                    <textarea name="description" rows="2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">{{ old('description', $menu->description) }}</textarea>
                </div>

                <label class="flex items-start gap-2.5 rounded-xl border border-amber-200/80 bg-amber-50/60 p-3.5 text-sm text-slate-800 cursor-pointer">
                    <input type="hidden" name="is_starred" value="0">
                    <input type="checkbox"
                           name="is_starred"
                           value="1"
                           {{ old('is_starred', $menu->is_starred) ? 'checked' : '' }}
                           class="mt-0.5 h-4 w-4 rounded border-slate-300 text-amber-500 focus:ring-amber-500">
                    <span>
                        <span class="font-semibold text-slate-900">Đánh dấu sao (Chia sẻ vào Ngân hàng Menu mẫu)</span>
                        <span class="mt-0.5 block text-xs text-slate-600">Cho phép người dùng khác tìm thấy và clone nhanh danh sách món của menu này khi tạo menu mới (không chia sẻ đơn hàng hay thông tin ngân hàng).</span>
                    </span>
                </label>

                <div class="flex justify-end">
                    <button type="submit" class="rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-brand-700">
                        Cập nhật Menu &amp; Tất cả món
                    </button>
                </div>
            </form>
        </div>
    </div>

    @include('partials.clone-modal')
@endsection
