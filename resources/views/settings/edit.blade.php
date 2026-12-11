@extends('layouts.app')

@section('title', 'Cài đặt SePay - Group Order QR')
@section('page_title', 'Cài đặt SePay & Tài khoản nhận tiền')

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <!-- Callback URL Card -->
        <div class="rounded-2xl border border-indigo-200 bg-indigo-50/70 p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-semibold uppercase tracking-wider text-indigo-700">Link Callback (Webhook URL dán lên SePay)</div>
                    <div class="mt-1 break-all font-mono text-sm font-semibold text-slate-900">{{ $callbackUrl }}</div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button"
                            onclick="navigator.clipboard?.writeText('{{ $callbackUrl }}')"
                            class="rounded-xl bg-white px-3 py-2 text-xs font-semibold text-indigo-700 shadow-2xs hover:bg-indigo-100">
                        Copy Link
                    </button>
                    <form method="POST" action="{{ route('settings.rotate-webhook') }}">
                        @csrf
                        <button type="submit"
                                class="rounded-xl border border-indigo-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            Đổi Link mới
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- 5 Required SePay Fields -->
        <form method="POST" action="{{ route('settings.update') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6 space-y-5">
            @csrf
            @method('PUT')

            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Thông tin kết nối SePay</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Cần điền đủ cả 5 thông tin bên dưới để có thể tạo Menu và hiển thị mã QR thanh toán.</p>
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $setting->isSepayConfigured() ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                    {{ $setting->isSepayConfigured() ? 'Đã hoàn tất cài đặt' : 'Chưa hoàn tất' }}
                </span>
            </div>

            <div>
                <label for="sepay_api_key" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Secret Key (SePay API Key) <span class="text-rose-500">*</span>
                    @if ($setting->sepay_api_key)
                        <span class="ml-1 text-xs font-normal text-emerald-600">(đã lưu — bỏ trống nếu giữ nguyên)</span>
                    @endif
                </label>
                <input id="sepay_api_key"
                       name="sepay_api_key"
                       type="password"
                       autocomplete="new-password"
                       {{ $setting->sepay_api_key ? '' : 'required' }}
                       placeholder="Nhập Secret Key / API Key từ SePay"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="default_bank_code" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Mã ngân hàng <span class="text-rose-500">*</span>
                    </label>
                    <input id="default_bank_code"
                           name="default_bank_code"
                           type="text"
                           required
                           value="{{ old('default_bank_code', $setting->default_bank_code) }}"
                           placeholder="VD: MB, VCB, TCB, ACB..."
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                </div>

                <div>
                    <label for="default_bank_account_number" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Số tài khoản <span class="text-rose-500">*</span>
                    </label>
                    <input id="default_bank_account_number"
                           name="default_bank_account_number"
                           type="text"
                           required
                           value="{{ old('default_bank_account_number', $setting->default_bank_account_number) }}"
                           placeholder="Nhập số tài khoản nhận tiền"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="default_bank_account_name" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Tên chủ sở hữu <span class="text-rose-500">*</span>
                    </label>
                    <input id="default_bank_account_name"
                           name="default_bank_account_name"
                           type="text"
                           required
                           value="{{ old('default_bank_account_name', $setting->default_bank_account_name) }}"
                           placeholder="VD: NGUYEN VAN A"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm uppercase focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                    <p class="mt-1 text-xs text-slate-500">Tự động chuyển sang viết hoa không dấu (VD: NGUYEN VAN A).</p>
                </div>

                <div>
                    <label for="sepay_payment_prefix" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Prefix (Tiền tố nội dung CK) <span class="text-rose-500">*</span>
                    </label>
                    <input id="sepay_payment_prefix"
                           name="sepay_payment_prefix"
                           type="text"
                           required
                           value="{{ old('sepay_payment_prefix', $setting->sepay_payment_prefix ?? 'QR') }}"
                           placeholder="VD: QR"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm uppercase focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit"
                        class="rounded-xl bg-brand-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-700">
                    Lưu cài đặt SePay
                </button>
            </div>
        </form>
    </div>

    <script>
        (function () {
            const accountNameInput = document.getElementById('default_bank_account_name');
            if (!accountNameInput) return;

            function normalizeAccountName(value) {
                return value
                    .normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '')
                    .replace(/[đĐ]/g, 'D')
                    .toUpperCase();
            }

            function formatAccountNameInput() {
                const raw = accountNameInput.value;
                const formatted = normalizeAccountName(raw);
                if (formatted === raw) return;

                const start = accountNameInput.selectionStart;
                const end = accountNameInput.selectionEnd;

                accountNameInput.value = formatted;

                if (start !== null && end !== null) {
                    const newStart = normalizeAccountName(raw.slice(0, start)).length;
                    const newEnd = normalizeAccountName(raw.slice(0, end)).length;
                    accountNameInput.setSelectionRange(newStart, newEnd);
                }
            }

            accountNameInput.addEventListener('keyup', function (e) {
                if (e.isComposing) return;
                formatAccountNameInput();
            });

            accountNameInput.addEventListener('compositionend', formatAccountNameInput);
            accountNameInput.addEventListener('change', formatAccountNameInput);
            accountNameInput.addEventListener('blur', formatAccountNameInput);
            accountNameInput.addEventListener('paste', function () {
                setTimeout(formatAccountNameInput, 0);
            });
        })();
    </script>
@endsection
