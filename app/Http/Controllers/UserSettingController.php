<?php

namespace App\Http\Controllers;

use App\Models\UserSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserSettingController extends Controller
{
    /**
     * Ensure the user has a UserSetting record.
     */
    protected function resolveSetting(Request $request): UserSetting
    {
        $user = $request->user();

        return $user->setting()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'sepay_webhook_token' => Str::random(40),
                'sepay_payment_prefix' => 'QR',
            ]
        );
    }

    /**
     * Show SePay settings form (Callback URL + 5 required fields).
     */
    public function edit(Request $request): View
    {
        $setting = $this->resolveSetting($request);

        return view('settings.edit', [
            'setting' => $setting,
            'callbackUrl' => route('webhooks.sepay', ['webhookToken' => $setting->sepay_webhook_token]),
        ]);
    }

    /**
     * Save the 5 required SePay settings (Secret Key, Bank Code, Account Number, Account Name, Prefix).
     */
    public function update(Request $request): RedirectResponse
    {
        $setting = $this->resolveSetting($request);

        $validated = $request->validate([
            'sepay_api_key' => [
                Rule::requiredIf(fn () => empty($setting->sepay_api_key)),
                'nullable',
                'string',
                'max:255',
            ],
            'default_bank_code' => ['required', 'string', 'max:50'],
            'default_bank_account_number' => ['required', 'string', 'max:50'],
            'default_bank_account_name' => ['required', 'string', 'max:150'],
            'sepay_payment_prefix' => ['required', 'string', 'min:1', 'max:10', 'regex:/^[A-Za-z0-9]+$/'],
        ], [
            'sepay_api_key.required' => 'Vui lòng nhập Secret Key của SePay.',
            'default_bank_code.required' => 'Vui lòng nhập mã ngân hàng (VD: MB, VCB, TCB).',
            'default_bank_account_number.required' => 'Vui lòng nhập số tài khoản ngân hàng.',
            'default_bank_account_name.required' => 'Vui lòng nhập tên chủ sở hữu tài khoản.',
            'sepay_payment_prefix.required' => 'Vui lòng nhập Prefix mã thanh toán.',
            'sepay_payment_prefix.regex' => 'Prefix chỉ gồm chữ cái không dấu và số viết liền.',
        ]);

        $updateData = [
            'default_bank_code' => trim($validated['default_bank_code']),
            'default_bank_account_number' => trim($validated['default_bank_account_number']),
            'default_bank_account_name' => strtoupper(Str::ascii(trim($validated['default_bank_account_name']), 'vi')),
            'sepay_payment_prefix' => strtoupper(trim($validated['sepay_payment_prefix'])),
            'sepay_enabled' => true,
            'sepay_auto_confirm' => true,
            'sepay_account_number' => null,
            'sepay_sub_account' => null,
        ];

        if (! empty($validated['sepay_api_key'])) {
            $updateData['sepay_api_key'] = trim($validated['sepay_api_key']);
        }

        $setting->update($updateData);

        return redirect()->route('settings.edit')
            ->with('success', 'Đã lưu cài đặt SePay! Bạn có thể tạo menu và nhận thanh toán VietQR ngay.');
    }

    /**
     * Rotate the SePay callback webhook token.
     */
    public function rotateWebhookToken(Request $request): RedirectResponse
    {
        $setting = $this->resolveSetting($request);
        $setting->update([
            'sepay_webhook_token' => Str::random(40),
        ]);

        return redirect()->route('settings.edit')
            ->with('success', 'Đã tạo mới link Callback SePay!');
    }

    /**
     * Show the Access Password challenge screen.
     */
    public function showAccessChallenge(): View
    {
        return view('auth.access-challenge');
    }

    /**
     * Verify the Access Password and unlock sensitive routes for this session.
     */
    public function verifyAccessPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'access_password' => ['required', 'string'],
        ], [
            'access_password.required' => 'Vui lòng nhập mật khẩu truy cập.',
        ]);

        $user = $request->user();
        $setting = $user->setting;

        if (! $setting || ! $setting->access_password_hash || ! Hash::check($validated['access_password'], $setting->access_password_hash)) {
            return back()->withErrors([
                'access_password' => 'Mật khẩu truy cập không đúng.',
            ]);
        }

        $request->session()->put('access_password_verified_for', $user->id);

        $intended = $request->session()->pull('url.intended_access', route('dashboard'));

        return redirect()->to($intended)
            ->with('success', 'Đã mở khóa khu vực quản trị & đối soát.');
    }
}
