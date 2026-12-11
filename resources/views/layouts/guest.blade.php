<!DOCTYPE html>
<html lang="vi">
<head>
    @include('partials.head')
</head>
<body class="flex min-h-screen flex-col bg-gradient-to-br from-slate-50 via-indigo-50/40 to-slate-100 text-slate-900 antialiased">
    <main class="flex flex-1 items-center justify-center px-4 py-8 sm:px-6">
        <div class="w-full max-w-md">
            <div class="mb-6 text-center">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5">
                    <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-brand-600 text-base font-bold text-white shadow-md">
                        QR
                    </span>
                    <div class="text-left">
                        <div class="text-lg font-bold text-slate-900 leading-tight">Group Order QR</div>
                        <div class="text-xs text-slate-500">Đặt món &amp; Đối soát hóa đơn nhóm</div>
                    </div>
                </a>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-8">
                @include('partials.flash')
                @yield('content')
            </div>
        </div>
    </main>

    @include('partials.footer')
</body>
</html>
