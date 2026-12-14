@extends('layouts.app')

@section('title', 'Ngân hàng Menu - Group Order QR')
@section('page_title', 'Ngân hàng Menu mẫu')

@section('content')
    <div class="space-y-6">
        <!-- Header & Search Card -->
        <div class="rounded-2xl border border-amber-200/90 bg-gradient-to-br from-amber-50/60 via-white to-white p-5 shadow-2xs sm:p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-start gap-3">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-amber-100 text-amber-600 shadow-2xs">
                        <svg class="h-6 w-6 fill-amber-500 text-amber-500" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                        </svg>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-bold text-slate-900">Ngân hàng Menu mẫu</h2>
                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                {{ number_format($totalStarredCount) }} menu mẫu
                            </span>
                        </div>
                        <p class="mt-0.5 text-xs text-slate-600">
                            Danh sách các menu đã được gắn sao chia sẻ. Bấm <strong>Clone menu</strong> để mang toàn bộ danh sách món sang trang tạo menu mới ngay lập tức.
                        </p>
                    </div>
                </div>

                <form method="GET" action="{{ route('menu-bank.index') }}" class="flex w-full flex-wrap items-center gap-2 lg:w-auto">
                    <input name="q"
                           type="text"
                           value="{{ $search }}"
                           placeholder="Tìm theo tên menu (VD: Ngô Gia, Highlands...)"
                           class="min-w-[220px] flex-1 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/20 lg:w-72">
                    <button type="submit"
                            class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800">
                        Tìm kiếm
                    </button>
                    @if ($search !== '')
                        <a href="{{ route('menu-bank.index') }}"
                           class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                            Xóa lọc
                        </a>
                    @endif
                </form>
            </div>
        </div>

        <!-- Menu Bank Table / List -->
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xs">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-3.5">
                <div class="text-sm font-bold text-slate-900">
                    Danh sách Menu mẫu
                    @if ($search !== '')
                        <span class="font-normal text-slate-500">— kết quả cho "{{ $search }}"</span>
                    @endif
                </div>
                <div class="text-xs font-medium text-slate-500">
                    @if ($menus->total() > 0)
                        Hiển thị <span class="font-semibold text-slate-900">{{ number_format($menus->firstItem()) }}–{{ number_format($menus->lastItem()) }}</span>
                        / <span class="font-semibold text-slate-900">{{ number_format($menus->total()) }}</span> menu
                    @else
                        0 menu
                    @endif
                </div>
            </div>

            @if ($menus->isEmpty())
                <div class="p-8 text-center">
                    @if ($search !== '')
                        <p class="text-sm text-slate-500">Không tìm thấy menu mẫu nào khớp với từ khóa "<strong>{{ $search }}</strong>".</p>
                        <a href="{{ route('menu-bank.index') }}"
                           class="mt-4 inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            Xem tất cả menu mẫu
                        </a>
                    @else
                        <p class="text-sm text-slate-500">Chưa có menu nào được gắn sao trong Ngân hàng Menu.</p>
                        <a href="{{ route('menus.create') }}"
                           class="mt-4 inline-flex items-center rounded-xl bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700">
                            + Tạo menu mới &amp; gắn sao
                        </a>
                    @endif
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5">Tên menu</th>
                                <th class="px-5 py-3.5">Người tạo (Username)</th>
                                <th class="px-5 py-3.5 text-center">Số món (Items)</th>
                                <th class="px-5 py-3.5 text-right">Hành động</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($menus as $menu)
                                @php
                                    $creatorUsername = $menu->user?->username ?: ($menu->user?->name ?? 'unknown');
                                    $isOwn = $menu->user_id === $user->id;
                                    $cloneUrl = route('menus.create', ['template_menu_id' => $menu->id]);
                                @endphp
                                <tr class="transition hover:bg-slate-50/70">
                                    <td class="px-5 py-4">
                                        <div class="font-bold text-slate-900">{{ $menu->title }}</div>
                                        @if ($menu->description)
                                            <div class="mt-0.5 line-clamp-1 text-xs text-slate-500">{{ $menu->description }}</div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <span class="font-mono text-xs font-semibold text-slate-700">{{ '@' . $creatorUsername }}</span>
                                        @if ($isOwn)
                                            <span class="ml-1.5 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">Của bạn</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-800">
                                            {{ number_format($menu->items_count) }} món
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <button type="button"
                                                    onclick="previewBankPageTemplate({{ $menu->id }}, @js($cloneUrl))"
                                                    class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                                Xem món
                                            </button>
                                            <a href="{{ $cloneUrl }}"
                                               class="inline-flex items-center gap-1 rounded-xl bg-brand-600 px-3.5 py-1.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-brand-700">
                                                Clone menu
                                            </a>
                                        </div>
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

    <!-- Preview Items Modal -->
    <div id="bank-page-preview-modal"
         role="dialog"
         aria-modal="true"
         aria-labelledby="bank-page-preview-title"
         onclick="if (event.target === this) closeBankPagePreviewModal()"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
        <div class="flex max-h-[85vh] w-full max-w-2xl flex-col rounded-2xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-start justify-between gap-3 border-b border-slate-200 p-5">
                <div class="min-w-0">
                    <h3 id="bank-page-preview-title" class="truncate text-lg font-bold text-slate-900">Xem trước Menu mẫu</h3>
                    <p id="bank-page-preview-meta" class="mt-0.5 text-xs text-slate-500"></p>
                </div>
                <button type="button"
                        onclick="closeBankPagePreviewModal()"
                        aria-label="Đóng"
                        class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-5">
                <div id="bank-page-preview-body" class="space-y-1.5 text-sm text-slate-700"></div>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-slate-200 p-4">
                <button type="button"
                        onclick="closeBankPagePreviewModal()"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Đóng
                </button>
                <a id="bank-page-preview-clone-link"
                   href="#"
                   class="rounded-xl bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-700">
                    Clone menu này
                </a>
            </div>
        </div>
    </div>

    <script>
        const bankPageItemsBaseUrl = @json(url('/menus/bank'));

        function formatBankPageVnd(amount) {
            return new Intl.NumberFormat('vi-VN').format(Number(amount || 0)) + ' đ';
        }

        async function previewBankPageTemplate(menuId, cloneUrl) {
            const modal = document.getElementById('bank-page-preview-modal');
            const titleEl = document.getElementById('bank-page-preview-title');
            const metaEl = document.getElementById('bank-page-preview-meta');
            const bodyEl = document.getElementById('bank-page-preview-body');
            const cloneLink = document.getElementById('bank-page-preview-clone-link');

            titleEl.textContent = 'Đang tải danh sách món...';
            metaEl.textContent = '';
            bodyEl.innerHTML = '<p class="py-6 text-center text-xs text-slate-500">Đang tải dữ liệu...</p>';
            cloneLink.href = cloneUrl || '#';

            modal.classList.remove('hidden');
            modal.classList.add('flex');

            try {
                const res = await fetch(bankPageItemsBaseUrl + '/' + menuId + '/items', {
                    headers: { 'Accept': 'application/json' },
                });
                if (!res.ok) throw new Error('Request failed');
                const data = await res.json();

                titleEl.textContent = data.title;
                metaEl.textContent = 'Tạo bởi @' + data.creator_username + ' • ' + new Intl.NumberFormat('vi-VN').format(data.items_count) + ' món';

                bodyEl.innerHTML = '';
                if (!data.items || data.items.length === 0) {
                    const empty = document.createElement('p');
                    empty.className = 'py-6 text-center text-xs text-slate-500';
                    empty.textContent = 'Menu mẫu này hiện chưa có món nào.';
                    bodyEl.appendChild(empty);
                    return;
                }

                data.items.forEach((item, index) => {
                    const row = document.createElement('div');
                    row.className = 'flex items-center justify-between gap-3 rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2 text-xs';

                    const left = document.createElement('div');
                    left.className = 'min-w-0 font-medium text-slate-800';
                    left.textContent = (index + 1) + '. ' + item.name;

                    const right = document.createElement('div');
                    right.className = 'shrink-0 font-semibold text-brand-700';
                    right.textContent = formatBankPageVnd(item.price);

                    row.appendChild(left);
                    row.appendChild(right);
                    bodyEl.appendChild(row);
                });
            } catch (e) {
                titleEl.textContent = 'Không thể tải menu mẫu';
                bodyEl.innerHTML = '<p class="py-6 text-center text-xs text-rose-600">Menu mẫu không tồn tại hoặc không còn được chia sẻ.</p>';
            }
        }

        function closeBankPagePreviewModal() {
            const modal = document.getElementById('bank-page-preview-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                const modal = document.getElementById('bank-page-preview-modal');
                if (modal && !modal.classList.contains('hidden')) {
                    closeBankPagePreviewModal();
                }
            }
        });
    </script>
@endsection
