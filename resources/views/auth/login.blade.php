@extends('layouts.guest')

@section('title', 'Đăng nhập - Group Order QR')

@section('content')
    <div class="mb-6">
        <h2 class="text-xl font-bold text-slate-900">Đăng nhập</h2>
        <p class="mt-1 text-sm text-slate-500">Nhập tên đăng nhập và mật khẩu để vào Dashboard quản trị.</p>
    </div>

    @if (($blockedRemainingMinutes ?? 0) > 0 && ! $errors->has('username'))
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
            IP của bạn đã bị khóa tạm thời do đăng nhập sai quá 3 lần. Vui lòng thử lại sau {{ $blockedRemainingMinutes }} phút.
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
        @csrf

        <div>
            <label for="username" class="mb-1.5 block text-sm font-medium text-slate-700">
                Tên đăng nhập (Username)
            </label>
            <input id="username"
                   name="username"
                   type="text"
                   value="{{ old('username') }}"
                   required
                   autofocus
                   autocomplete="username"
                   placeholder="vd: khaizinam"
                   class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 transition focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
        </div>

        <div>
            <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">
                Mật khẩu
            </label>
            <input id="password"
                   name="password"
                   type="password"
                   required
                   autocomplete="current-password"
                   placeholder="••••••••"
                   class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 transition focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
        </div>

        <div class="flex items-center justify-between pt-1">
            <label class="inline-flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                <input type="checkbox"
                       name="remember"
                       value="1"
                       class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                <span>Ghi nhớ đăng nhập</span>
            </label>
        </div>

        <button type="submit"
                {{ ($blockedRemainingMinutes ?? 0) > 0 ? 'disabled' : '' }}
                class="mt-2 flex w-full items-center justify-center rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500/40 disabled:cursor-not-allowed disabled:opacity-50">
            Đăng nhập
        </button>
    </form>

    <div class="mt-6 border-t border-slate-100 pt-5 text-center text-sm text-slate-600">
        Chưa có tài khoản?
        <button type="button"
                onclick="openRegisterContactModal()"
                class="font-semibold text-brand-600 hover:text-brand-700 cursor-pointer">
            Đăng ký ngay
        </button>
    </div>

    <!-- Register Contact Modal -->
    <div id="register-contact-modal"
         role="dialog"
         aria-modal="true"
         aria-labelledby="register-contact-title"
         onclick="if (event.target === this) closeRegisterContactModal()"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
        <div class="w-full max-w-sm rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-xl">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                </svg>
            </div>
            <h3 id="register-contact-title" class="text-base font-bold text-slate-900">Yêu cầu đăng ký tài khoản</h3>
            <p class="mt-2 text-sm text-slate-700">
                Liên hệ zalo <span class="font-bold text-brand-600">0846141788</span> để yêu cầu đăng ký
            </p>
            <div class="mt-5 flex items-center justify-center gap-2">
                <button type="button"
                        onclick="copyZaloNumber(this)"
                        class="rounded-xl border border-brand-200 bg-brand-50 px-4 py-2 text-xs font-semibold text-brand-700 transition hover:bg-brand-100">
                    Copy số Zalo
                </button>
                <button type="button"
                        onclick="closeRegisterContactModal()"
                        class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
                    Đóng
                </button>
            </div>
        </div>
    </div>

    <script>
        function openRegisterContactModal() {
            const modal = document.getElementById('register-contact-modal');
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeRegisterContactModal() {
            const modal = document.getElementById('register-contact-modal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function copyZaloNumber(btn) {
            const number = '0846141788';
            const markCopied = () => {
                const original = btn.textContent;
                btn.textContent = 'Đã copy!';
                setTimeout(() => { btn.textContent = original; }, 1800);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(number).then(markCopied).catch(() => {});
            }
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeRegisterContactModal();
            }
        });
    </script>
@endsection
