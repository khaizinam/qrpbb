<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CreateUserCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'createuser
                            {username : Tên đăng nhập (3-50 ký tự, không dấu, chữ/số/-/_)}
                            {password? : Mật khẩu (tối thiểu 6 ký tự; bỏ trống để nhập ẩn)}
                            {--name= : Tên hiển thị (mặc định dùng username)}
                            {--superadmin : Tạo tài khoản với quyền Superadmin (role = 0)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tạo tài khoản người dùng mới qua CLI (thay cho đăng ký công khai)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->resolveDockerHostFallback();

        $username = trim((string) $this->argument('username'));
        $password = $this->argument('password');
        $displayName = trim((string) ($this->option('name') ?: $username));

        if ($password === null || $password === '') {
            if (! $this->input->isInteractive()) {
                $this->error('Không nhận được mật khẩu ở chế độ non-interactive.');
                $this->line('Hãy truyền trực tiếp mật khẩu: php artisan createuser ' . $username . ' <password>');
                $this->line('Hoặc thêm cờ -it khi chạy Docker: docker exec -it qr-app-php php artisan createuser ' . $username);

                return self::FAILURE;
            }

            $password = (string) $this->secret('Nhập mật khẩu (tối thiểu 6 ký tự)');
            $confirmation = (string) $this->secret('Nhập lại mật khẩu');

            if ($password === '') {
                $this->error('Vui lòng nhập mật khẩu. (Nếu dùng Docker cần thêm cờ -it hoặc truyền mật khẩu trực tiếp trên dòng lệnh)');

                return self::FAILURE;
            }

            if ($password !== $confirmation) {
                $this->error('Mật khẩu nhập lại không khớp.');

                return self::FAILURE;
            }
        }

        $validator = Validator::make([
            'username' => $username,
            'password' => (string) $password,
            'name' => $displayName,
        ], [
            'username' => ['required', 'string', 'min:3', 'max:50', 'alpha_dash:ascii', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6'],
            'name' => ['required', 'string', 'max:255'],
        ], [
            'username.required' => 'Vui lòng nhập tên đăng nhập.',
            'username.min' => 'Tên đăng nhập phải có ít nhất 3 ký tự.',
            'username.max' => 'Tên đăng nhập tối đa 50 ký tự.',
            'username.alpha_dash' => 'Tên đăng nhập chỉ được chứa chữ cái không dấu, số, dấu gạch ngang (-) hoặc gạch dưới (_).',
            'username.unique' => 'Tên đăng nhập "' . $username . '" đã tồn tại.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu phải có ít nhất 6 ký tự.',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $role = $this->option('superadmin') ? User::ROLE_SUPERADMIN : User::ROLE_USER;

        $user = DB::transaction(function () use ($username, $password, $displayName, $role) {
            $user = User::create([
                'name' => $displayName,
                'username' => $username,
                'password' => (string) $password,
                'role' => $role,
            ]);

            UserSetting::create([
                'user_id' => $user->id,
                'sepay_webhook_token' => UserSetting::generateUniqueWebhookToken(),
                'sepay_payment_prefix' => 'QR',
            ]);

            return $user;
        });

        $this->info("Đã tạo tài khoản thành công! ID: {$user->id} | Username: {$user->username} | Role: {$user->roleLabel()} ({$user->role})");

        return self::SUCCESS;
    }

    /**
     * When running directly on the host machine (outside Docker), fall back from Docker service
     * hostname "db" to 127.0.0.1 if "db" cannot be resolved via DNS.
     */
    protected function resolveDockerHostFallback(): void
    {
        $defaultConnection = (string) Config::get('database.default');
        $host = Config::get("database.connections.{$defaultConnection}.host");

        if (is_string($host) && $host === 'db' && gethostbyname('db') === 'db') {
            Config::set("database.connections.{$defaultConnection}.host", '127.0.0.1');
            DB::purge($defaultConnection);
        }
    }
}
