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

    <!-- Menus List -->
    @php
        $activeFilterCount = collect([
            $filters['q'] !== '',
            $filters['created_from'] !== '',
            $filters['created_to'] !== '',
            $filters['status'] !== 'all',
            $filters['sort'] !== 'created_desc',
            $filters['per_page'] !== 20,
        ])->filter()->count();
    @endphp
    <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs">
        <div class="border-b border-slate-200 px-5 py-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Danh sách Menu đặt món</h3>
                    <p class="text-xs text-slate-500">Các menu đã đóng hoặc đã xuất bill có thể Clone nhanh sang ngày/tiêu đề mới hoặc Mở bill mới để tái sử dụng.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
                    <div class="text-xs font-medium text-slate-500">
                        @if ($menus->total() > 0)
                            Hiển thị <span class="font-semibold text-slate-900">{{ number_format($menus->firstItem()) }}–{{ number_format($menus->lastItem()) }}</span>
                            / <span class="font-semibold text-slate-900">{{ number_format($menus->total()) }}</span> menu
                        @else
                            0 menu
                        @endif
                    </div>

                    <button type="button"
                            id="dashboard-menu-filter-toggle"
                            aria-expanded="false"
                            aria-controls="dashboard-menu-filter-panel"
                            onclick="toggleDashboardMenuFilters()"
                            class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-1.5 text-xs font-semibold transition {{ $activeFilterCount > 0 ? 'border-brand-200 bg-brand-50 text-brand-700 hover:bg-brand-100' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        <span>Bộ lọc</span>
                        @if ($activeFilterCount > 0)
                            <span class="inline-flex h-4 min-w-[1rem] items-center justify-center rounded-full bg-brand-600 px-1 text-[10px] font-bold text-white">
                                {{ $activeFilterCount }}
                            </span>
                        @endif
                        <svg id="dashboard-menu-filter-chevron" class="h-3.5 w-3.5 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    @if ($activeFilterCount > 0)
                        <a href="{{ route('dashboard') }}"
                           title="Đặt lại bộ lọc"
                           class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                            Xóa lọc
                        </a>
                    @endif
                </div>
            </div>

            <!-- Collapsible Search, Filter, Sort & Page Size Form -->
            <div id="dashboard-menu-filter-panel" class="hidden mt-4 border-t border-slate-100 pt-4">
                <form method="GET" action="{{ route('dashboard') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12">
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label for="filter-q" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Tên menu</label>
                        <input id="filter-q"
                               name="q"
                               type="text"
                               value="{{ $filters['q'] }}"
                               placeholder="Tìm theo tên menu..."
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                    </div>

                    <div class="lg:col-span-2">
                        <label for="filter-created-from" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Ngày tạo từ</label>
                        <input id="filter-created-from"
                               name="created_from"
                               type="date"
                               value="{{ $filters['created_from'] }}"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                    </div>

                    <div class="lg:col-span-2">
                        <label for="filter-created-to" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Ngày tạo đến</label>
                        <input id="filter-created-to"
                               name="created_to"
                               type="date"
                               value="{{ $filters['created_to'] }}"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                    </div>

                    <div class="lg:col-span-2">
                        <label for="filter-sort" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Sắp xếp</label>
                        <select id="filter-sort"
                                name="sort"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                            @foreach ($sortOptions as $sortValue => $sortLabel)
                                <option value="{{ $sortValue }}" {{ $filters['sort'] === $sortValue ? 'selected' : '' }}>
                                    {{ $sortLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-1">
                        <label for="filter-status" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Trạng thái</label>
                        <select id="filter-status"
                                name="status"
                                class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-2 text-xs text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                            <option value="all" {{ $filters['status'] === 'all' ? 'selected' : '' }}>Tất cả</option>
                            <option value="open" {{ $filters['status'] === 'open' ? 'selected' : '' }}>Đang mở</option>
                            <option value="scheduled" {{ $filters['status'] === 'scheduled' ? 'selected' : '' }}>Chờ mở</option>
                            <option value="closed" {{ $filters['status'] === 'closed' ? 'selected' : '' }}>Đã đóng</option>
                        </select>
                    </div>

                    <div class="lg:col-span-2 flex items-end gap-2">
                        <div class="w-20 shrink-0">
                            <label for="filter-per-page" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">/ trang</label>
                            <select id="filter-per-page"
                                    name="per_page"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-2 py-2 text-xs text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                                @foreach ($perPageOptions as $size)
                                    <option value="{{ $size }}" {{ $filters['per_page'] === $size ? 'selected' : '' }}>{{ $size }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit"
                                class="flex-1 rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
                            Lọc
                        </button>
                        @if ($activeFilterCount > 0)
                            <a href="{{ route('dashboard') }}"
                               title="Đặt lại bộ lọc"
                               class="rounded-xl border border-slate-200 bg-white px-2.5 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                                Xóa
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        @if ($menus->isEmpty())
            <div class="p-8 text-center">
                @if ($hasActiveFilters)
                    <p class="text-sm text-slate-500">Không tìm thấy menu nào phù hợp với điều kiện tìm kiếm hiện tại.</p>
                    <a href="{{ route('dashboard') }}"
                       class="mt-4 inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        Xóa bộ lọc
                    </a>
                @else
                    <p class="text-sm text-slate-500">Bạn chưa có menu nào. Hãy tạo menu đầu tiên với danh sách món và giá VND!</p>
                    <a href="{{ route('menus.create') }}"
                       class="mt-4 inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">
                        + Tạo menu ngay
                    </a>
                @endif
            </div>
        @else
            <div class="divide-y divide-slate-200">
                @foreach ($menus as $menu)
                    @php
                        $latestBill = $menu->latestGroupBill;
                        $hasClosedBill = (bool) $menu->has_closed_bill;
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
                                        Ngày menu: {{ $menu->menu_date?->format('d/m/Y') }}
                                    </span>
                                    @if ($menu->created_at)
                                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
                                            Tạo lúc: {{ $menu->created_at->format('d/m/Y H:i') }}
                                        </span>
                                    @endif
                                    <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700">
                                        {{ $menu->items_count }} món &bull; {{ $menu->group_bills_count }} bill &bull; {{ $menu->official_orders_count }} đơn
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
                                    @if ($menu->is_starred)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                            <svg class="h-3.5 w-3.5 fill-amber-500 text-amber-500" viewBox="0 0 20 20" fill="currentColor">
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                            </svg>
                                            Ngân hàng mẫu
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
                                <form method="POST" action="{{ route('menus.toggle-star', $menu) }}">
                                    @csrf
                                    <button type="submit"
                                            title="{{ $menu->is_starred ? 'Đang chia sẻ trong Ngân hàng Menu mẫu — bấm để bỏ dấu sao' : 'Đánh dấu sao để chia sẻ vào Ngân hàng Menu mẫu' }}"
                                            class="inline-flex items-center gap-1 rounded-xl border px-3 py-2 text-xs font-semibold transition {{ $menu->is_starred ? 'border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100' : 'border-slate-200 bg-white text-slate-600 hover:border-amber-300 hover:bg-amber-50/50 hover:text-amber-700' }}">
                                        @if ($menu->is_starred)
                                            <svg class="h-3.5 w-3.5 fill-amber-500 text-amber-500" viewBox="0 0 20 20" fill="currentColor">
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                            </svg>
                                            <span>Đã gắn sao</span>
                                        @else
                                            <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
                                            </svg>
                                            <span>Gắn sao</span>
                                        @endif
                                    </button>
                                </form>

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

                                @if ($menu->is_starred)
                                    <button type="button"
                                            disabled
                                            aria-disabled="true"
                                            title="Menu đang gắn sao — vui lòng tắt gắn sao trước khi xóa vĩnh viễn"
                                            class="cursor-not-allowed rounded-xl border border-slate-200 bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-400">
                                        Xóa menu
                                    </button>
                                @else
                                    <button type="button"
                                            data-delete-url="{{ route('menus.destroy', $menu) }}"
                                            data-menu-title="{{ $menu->title }}"
                                            data-items-count="{{ $menu->items_count }}"
                                            data-bills-count="{{ $menu->group_bills_count }}"
                                            data-orders-count="{{ $menu->official_orders_count }}"
                                            onclick="openDeleteMenuModal(this)"
                                            class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                        Xóa menu
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($menus->hasPages())
                <div class="border-t border-slate-200 px-5 py-4">
                    {{ $menus->onEachSide(1)->links('partials.pagination') }}
                </div>
            @endif
        @endif
    </div>

    @include('partials.clone-modal')
    @include('partials.delete-menu-modal')

    <script>
        function toggleDashboardMenuFilters() {
            const panel = document.getElementById('dashboard-menu-filter-panel');
            const toggle = document.getElementById('dashboard-menu-filter-toggle');
            const chevron = document.getElementById('dashboard-menu-filter-chevron');
            if (!panel || !toggle) return;

            const isHidden = panel.classList.toggle('hidden');
            toggle.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
            if (chevron) {
                chevron.classList.toggle('rotate-180', !isHidden);
            }
        }
    </script>
@endsection
