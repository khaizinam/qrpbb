@extends('layouts.app')

@section('title', 'Quản lý toàn bộ Menu (Superadmin) - Group Order QR')
@section('page_title', 'Quản lý toàn bộ Menu hệ thống')

@section('content')
    <div class="space-y-6">
        <!-- Summary Stats -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tổng số Menu</div>
                <div class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($totalMenus) }}</div>
                <div class="mt-1 text-xs text-slate-500">Trên toàn bộ tài khoản</div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Menu đang mở</div>
                <div class="mt-2 text-2xl font-bold text-emerald-600">{{ number_format($openMenusCount) }}</div>
                <div class="mt-1 text-xs text-slate-500">Đang nhận đơn đặt món</div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Menu gắn sao (Ngân hàng)</div>
                <div class="mt-2 text-2xl font-bold text-amber-600">{{ number_format($starredMenusCount) }}</div>
                <div class="mt-1 text-xs text-slate-500">Đang chia sẻ trong Ngân hàng Menu</div>
            </div>
        </div>

        <!-- Menus Table Card -->
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xs">
            <div class="border-b border-slate-200 px-5 py-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Danh sách toàn bộ Menu</h2>
                        <p class="text-xs text-slate-500">Xem tổng quan mọi menu của tất cả người dùng trong hệ thống.</p>
                    </div>

                    <form method="GET" action="{{ route('admin.menus.index') }}" class="flex flex-wrap items-center gap-2">
                        <input name="q"
                               type="text"
                               value="{{ $search }}"
                               placeholder="Tìm theo tên menu hoặc username..."
                               class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                        <select name="status"
                                class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-brand-500 focus:outline-none">
                            <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Tất cả trạng thái</option>
                            <option value="open" {{ $statusFilter === 'open' ? 'selected' : '' }}>Đang mở</option>
                            <option value="closed" {{ $statusFilter === 'closed' ? 'selected' : '' }}>Đã đóng</option>
                            <option value="starred" {{ $statusFilter === 'starred' ? 'selected' : '' }}>Đã gắn sao</option>
                        </select>
                        <button type="submit"
                                class="rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                            Lọc
                        </button>
                        @if ($search !== '' || $statusFilter !== 'all')
                            <a href="{{ route('admin.menus.index') }}"
                               class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                                Xóa lọc
                            </a>
                        @endif
                    </form>
                </div>
            </div>

            @if ($menus->isEmpty())
                <div class="p-8 text-center text-sm text-slate-500">
                    Không tìm thấy menu nào phù hợp.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3">ID</th>
                                <th class="px-5 py-3">Tên menu &amp; Link đặt món</th>
                                <th class="px-5 py-3">Chủ sở hữu</th>
                                <th class="px-5 py-3">Trạng thái</th>
                                <th class="px-5 py-3 text-center">Món / Bill / Đơn</th>
                                <th class="px-5 py-3 text-right">Ngày tạo</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($menus as $menu)
                                @php
                                    $ownerUsername = $menu->user?->username ?: ($menu->user?->name ?? 'unknown');
                                    $menuOpen = $menu->isCurrentlyOpen();
                                    $menuState = $menu->availabilityState();
                                    $shareUrl = route('public.menu.show', ['shareToken' => $menu->share_token]);
                                @endphp
                                <tr class="transition hover:bg-slate-50/70">
                                    <td class="px-5 py-3.5 font-mono text-xs text-slate-500">#{{ $menu->id }}</td>
                                    <td class="px-5 py-3.5">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="font-bold text-slate-900">{{ $menu->title }}</span>
                                            @if ($menu->is_starred)
                                                <span class="inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800">
                                                    ★ Mẫu
                                                </span>
                                            @endif
                                        </div>
                                        <div class="mt-0.5 text-xs">
                                            <a href="{{ $shareUrl }}" target="_blank" class="font-mono text-brand-600 hover:underline">{{ $shareUrl }}</a>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <span class="font-mono text-xs font-semibold text-slate-700">{{ '@' . $ownerUsername }}</span>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $menuOpen ? 'bg-emerald-100 text-emerald-700' : ($menuState === 'scheduled' ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-700') }}">
                                            {{ $menu->availabilityLabel() }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-center text-xs whitespace-nowrap">
                                        <span class="font-semibold text-slate-900">{{ number_format($menu->items_count) }}</span> món
                                        &bull; <span class="font-semibold text-slate-700">{{ number_format($menu->group_bills_count) }}</span> bill
                                        &bull; <span class="font-semibold text-indigo-700">{{ number_format($menu->official_orders_count) }}</span> đơn
                                    </td>
                                    <td class="px-5 py-3.5 text-right text-xs text-slate-500 whitespace-nowrap">
                                        <div>{{ $menu->created_at?->format('d/m/Y H:i') }}</div>
                                        <div class="text-[11px] text-slate-400">Ngày menu: {{ $menu->menu_date?->format('d/m/Y') }}</div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($menus->hasPages())
                    <div class="border-t border-slate-200 px-5 py-4">
                        {{ $menus->onEachSide(1)->links('partials.pagination') }}
                    </div>
                @endif
            @endif
        </div>
    </div>
@endsection
