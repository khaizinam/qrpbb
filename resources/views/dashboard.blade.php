@extends('layouts.app')

@section('title', 'Dashboard - Group Order QR')
@section('page_title', 'Dashboard của tôi')

@section('content')
    <!-- Welcome Card + Quick Actions -->
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-brand-600 text-base font-bold text-white uppercase shadow-sm">
                    {{ mb_substr($user->username ?? $user->name, 0, 2) }}
                </div>
                <div>
                    <h2 class="text-lg font-bold text-slate-900 sm:text-xl">
                        Xin chào, {{ $user->username ?? $user->name }}!
                    </h2>
                    <p class="text-sm text-slate-500">
                        Quản lý menu đặt món, các đợt bill theo ngày và đối soát thanh toán VietQR.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('menus.create') }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700">
                    <span>+ Tạo menu mới</span>
                </a>
                <a href="{{ route('settings.edit') }}"
                   class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    <span>Cài đặt SePay</span>
                </a>
                <form method="POST" action="{{ route('logout') }}" class="sm:shrink-0">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700">
                        <span>Đăng xuất</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- SePay setup reminder if incomplete -->
    @if (! $setting || ! $setting->isSepayConfigured())
        <div class="mb-6 flex flex-col gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="text-sm text-amber-900">
                <span class="font-bold">Chưa hoàn tất cài đặt SePay:</span>
                Bạn cần nhập đủ Secret Key, Mã ngân hàng, Số tài khoản, Tên chủ sở hữu và Prefix trước khi tạo Menu đặt món.
            </div>
            <a href="{{ route('settings.edit') }}"
               class="shrink-0 rounded-xl bg-amber-600 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-700">
                Cài đặt SePay ngay
            </a>
        </div>
    @endif

    <!-- Stats Grid -->
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tổng số Menu</div>
            <div class="mt-2 text-2xl font-bold text-slate-900">{{ $totalMenus }}</div>
            <div class="mt-1 text-xs text-slate-500">Đang mở: <span class="font-semibold text-emerald-600">{{ $openMenusCount }}</span></div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tổng số đợt Bill</div>
            <div class="mt-2 text-2xl font-bold text-slate-900">{{ $totalBillsCount }}</div>
            <div class="mt-1 text-xs text-slate-500">1 menu có thể dùng lại nhiều bill</div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Đơn chính thức</div>
            <div class="mt-2 text-2xl font-bold text-slate-900">{{ $totalOfficialOrders }}</div>
            <div class="mt-1 text-xs text-slate-500">Không tính đơn tạm chờ QR</div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tiền đã xác nhận</div>
            <div class="mt-2 text-2xl font-bold text-emerald-600">{{ number_format($totalConfirmedAmount) }} đ</div>
            <div class="mt-1 text-xs text-slate-500">SePay: {{ $setting?->sepay_enabled ? 'Đang bật' : 'Chưa bật' }}</div>
        </div>
    </div>

    <!-- Menus List -->
    <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs">
        <div class="flex flex-col gap-2 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h3 class="text-base font-bold text-slate-900">Danh sách Menu đặt món</h3>
                <p class="text-xs text-slate-500">Các menu đã đóng hoặc đã xuất bill có thể Clone nhanh sang ngày/tiêu đề mới hoặc Mở bill mới để tái sử dụng.</p>
            </div>
        </div>

        @if ($menus->isEmpty())
            <div class="p-8 text-center">
                <p class="text-sm text-slate-500">Bạn chưa có menu nào. Hãy tạo menu đầu tiên với danh sách món và giá VND!</p>
                <a href="{{ route('menus.create') }}"
                   class="mt-4 inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">
                    + Tạo menu ngay
                </a>
            </div>
        @else
            <div class="divide-y divide-slate-200">
                @foreach ($menus as $menu)
                    @php
                        $latestBill = $menu->groupBills->first();
                        $hasClosedBill = $menu->groupBills->contains(fn ($b) => $b->status === 'closed');
                        $shareUrl = route('public.menu.show', ['shareToken' => $menu->share_token]);
                        $today = now()->toDateString();
                        $suggestedCloneTitle = $menu->title;
                        $nextBillNum = $menu->group_bills_count + 1;
                        $menuCurrentlyOpen = $menu->isCurrentlyOpen();
                        $menuState = $menu->availabilityState();
                    @endphp
                    <div class="p-5 transition hover:bg-slate-50/70">
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $menuCurrentlyOpen ? 'bg-emerald-100 text-emerald-700' : ($menuState === 'scheduled' ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-700') }}">
                                        {{ $menu->availabilityLabel() }}
                                    </span>
                                    <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700">
                                        Ngày: {{ $menu->menu_date?->format('d/m/Y') }}
                                    </span>
                                    <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700">
                                        {{ $menu->items_count }} món &bull; {{ $menu->group_bills_count }} bill
                                    </span>
                                    @if ($menu->opens_at)
                                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs text-slate-600">
                                            Mở: {{ $menu->opens_at->format('d/m H:i') }}
                                        </span>
                                    @endif
                                    @if ($menu->closes_at)
                                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs text-slate-600">
                                            Khóa: {{ $menu->closes_at->format('d/m H:i') }}
                                        </span>
                                    @endif
                                    @if ($latestBill && $latestBill->status === 'closed')
                                        <span class="rounded-full bg-purple-50 px-2.5 py-0.5 text-xs font-semibold text-purple-700">
                                            Bill gần nhất đã xuất
                                        </span>
                                    @endif
                                </div>

                                <h4 class="text-base font-bold text-slate-900">
                                    <a href="{{ route('menus.edit', $menu) }}" class="hover:text-brand-600">{{ $menu->title }}</a>
                                </h4>

                                @if ($menu->description)
                                    <p class="text-xs text-slate-500">{{ $menu->description }}</p>
                                @endif

                                <div class="flex flex-wrap items-center gap-2 pt-1 text-xs text-slate-600">
                                    <span>Link đặt món:</span>
                                    <a href="{{ $shareUrl }}" target="_blank" class="truncate font-mono text-brand-600 hover:underline">{{ $shareUrl }}</a>
                                    <button type="button"
                                            onclick="copyText('{{ $shareUrl }}', this)"
                                            class="rounded-lg border border-slate-200 bg-white px-2 py-0.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                        Copy link
                                    </button>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('menus.edit', $menu) }}"
                                   class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                    Quản lý món
                                </a>

                                <a href="{{ route('menus.reconcile', $menu) }}"
                                   class="rounded-xl border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                                    Đối soát &amp; Bill
                                </a>

                                @if (! $menuCurrentlyOpen || $hasClosedBill)
                                    <button type="button"
                                            onclick='openCloneModal(@json(route("menus.clone", $menu)), @json($suggestedCloneTitle), @json($today))'
                                            class="rounded-xl bg-brand-600 px-3 py-2 text-xs font-semibold text-white shadow-sm hover:bg-brand-700">
                                        Clone Menu
                                    </button>
                                @else
                                    <button type="button"
                                            onclick='openCloneModal(@json(route("menus.clone", $menu)), @json($suggestedCloneTitle), @json($today))'
                                            class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                        Clone
                                    </button>
                                @endif

                                <button type="button"
                                        onclick='openNewBillModal(@json(route("menus.new-bill", $menu)), @json($menu->title . " (Đợt " . $nextBillNum . ")"), @json($today))'
                                        class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">
                                    + Bill mới
                                </button>

                                <form method="POST" action="{{ route('menus.toggle-status', $menu) }}">
                                    @csrf
                                    <button type="submit"
                                            class="rounded-xl border {{ $menuCurrentlyOpen ? 'border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100' : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }} px-3 py-2 text-xs font-semibold">
                                        {{ $menuCurrentlyOpen ? 'Đóng menu' : ($menuState === 'scheduled' ? 'Mở ngay' : 'Mở lại') }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    @include('partials.clone-modal')
@endsection
