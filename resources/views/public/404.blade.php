<!DOCTYPE html>
<html lang="vi">
<head>
    @section('title', ($title ?? 'Không tìm thấy menu') . ' - Group Order QR')
    @include('partials.head')
</head>
<body class="flex min-h-screen flex-col bg-slate-50 text-slate-900 antialiased">
    <main class="mx-auto flex w-full max-w-xl flex-1 items-center justify-center px-4 py-12 sm:px-6">
        <div class="w-full overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-indigo-100 bg-gradient-to-r from-brand-600 to-indigo-600 px-6 py-5 text-white">
                <div class="flex items-center justify-between gap-3">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold tracking-wide text-white backdrop-blur-xs">
                        404 &bull; Không tìm thấy
                    </span>
                    <span class="font-mono text-xs text-indigo-100">Group Order QR</span>
                </div>
            </div>

            <div class="p-6 text-center sm:p-8">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-indigo-50 text-brand-600 ring-1 ring-inset ring-indigo-100">
                    <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>

                <h1 class="mt-5 text-xl font-bold text-slate-900 sm:text-2xl">
                    {{ $title ?? 'Menu không tồn tại hoặc đã bị xóa' }}
                </h1>

                <p class="mx-auto mt-2.5 max-w-md text-sm leading-relaxed text-slate-600">
                    {{ $message ?? 'Đường dẫn đặt món này không còn khả dụng. Có thể chủ menu đã xóa menu, tạo đường dẫn mới hoặc link bạn mở chưa chính xác.' }}
                </p>

                <div class="mt-6 rounded-2xl border border-slate-200/80 bg-slate-50 px-4 py-3.5 text-left text-xs leading-relaxed text-slate-600">
                    <div class="font-semibold text-slate-800">Gợi ý xử lý:</div>
                    <ul class="mt-1.5 list-disc space-y-1 pl-4">
                        <li>Kiểm tra lại xem đường dẫn đặt món có bị thiếu ký tự hay không.</li>
                        <li>Liên hệ người tạo menu để nhận link đặt món mới nhất.</li>
                    </ul>
                </div>

                <div class="mt-6 flex flex-wrap items-center justify-center gap-2.5">
                    @if (! empty($menu))
                        <a href="{{ route('public.menu.show', $menu->share_token) }}"
                           class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-brand-700">
                            <span>&larr;</span>
                            <span>Quay lại menu {{ $menu->title }}</span>
                        </a>
                    @else
                        <button type="button"
                                onclick="window.location.reload()"
                                class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-brand-700">
                            Thử tải lại trang
                        </button>
                    @endif

                    <button type="button"
                            onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = '/'; }"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        Quay lại trang trước
                    </button>
                </div>
            </div>
        </div>
    </main>

    @include('partials.footer')
</body>
</html>
