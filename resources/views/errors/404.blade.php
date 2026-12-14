@if (request()->is('m') || request()->is('m/*'))
    @include('public.404')
@else
<!DOCTYPE html>
<html lang="vi">
<head>
    @section('title', '404 - Không tìm thấy trang')
    @include('partials.head')
</head>
<body class="flex min-h-screen flex-col bg-slate-50 text-slate-900 antialiased">
    <main class="mx-auto flex w-full max-w-lg flex-1 items-center justify-center px-4 py-12 sm:px-6">
        <div class="w-full rounded-3xl border border-slate-200 bg-white p-8 text-center shadow-sm">
            <span class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-brand-700 ring-1 ring-inset ring-indigo-100">
                404 &bull; Không tìm thấy trang
            </span>
            <h1 class="mt-4 text-2xl font-bold text-slate-900">Trang bạn tìm không tồn tại</h1>
            <p class="mt-2 text-sm text-slate-600">
                Đường dẫn có thể đã thay đổi, bị xóa hoặc bạn nhập chưa đúng địa chỉ.
            </p>
            <div class="mt-6 flex flex-wrap items-center justify-center gap-2.5">
                <a href="{{ url('/') }}"
                   class="inline-flex items-center justify-center rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-brand-700">
                    Về trang chủ
                </a>
                <button type="button"
                        onclick="window.history.back()"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    Quay lại
                </button>
            </div>
        </div>
    </main>

    @include('partials.footer')
</body>
</html>
@endif
