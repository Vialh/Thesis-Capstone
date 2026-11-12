<?php
namespace App\Console\Commands;

use App\Models\User;
use App\Support\PasswordPolicy;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateOwner extends Command
{
    protected $signature = 'app:create-owner {--name= : Owner name} {--email= : Owner email} {--from-env : Read initial owner details from environment variables}';
    protected $description = 'Create the initial owner account without demo credentials or displaying passwords';

    public function handle(): int
    {
        $fromEnv = (bool) $this->option('from-env');

        if (User::where('role', 'super_admin')->exists()) {
            if ($fromEnv) {
                $this->info('Owner account already exists.');
                return self::SUCCESS;
            }
            $this->error('An owner account already exists. This command does not replace accounts.');
            return self::FAILURE;
        }
        $values = [
            'name' => $fromEnv ? env('INITIAL_OWNER_NAME') : ($this->option('name') ?: $this->ask('Owner name')),
            'email' => $fromEnv ? env('INITIAL_OWNER_EMAIL') : ($this->option('email') ?: $this->ask('Owner email')),
            'password' => $fromEnv ? env('INITIAL_OWNER_PASSWORD') : $this->secret('Choose a password (8+ characters, uppercase, number and symbol)'),
            'password_confirmation' => $fromEnv ? env('INITIAL_OWNER_PASSWORD') : $this->secret('Confirm password'),
        ];
        $validator = Validator::make($values, [
            'name' => ['required','string','max:255'],
            'email' => ['required','email','max:254','unique:users,email','unique:users,username'],
            'password' => PasswordPolicy::rules(),
        ], ['password.regex' => PasswordPolicy::MESSAGE]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) $this->error($message);
            return self::FAILURE;
        }
        $created = \Illuminate\Support\Facades\Cache::lock('initial-super-admin', 30)->block(5, function () use ($values) {
            if (User::where('role', 'super_admin')->exists()) return false;
            User::create([
                'name' => $values['name'], 'email' => $values['email'], 'username' => $values['email'],
                'password' => $values['password'], 'role' => 'super_admin', 'status' => 'active',
                'must_change_password' => false,
            ]);
            return true;
        });
        if (!$created) {
            $this->error('An owner account already exists. Only one Super Admin is allowed.');
            return self::FAILURE;
        }
        $this->info('Owner account created. Sign in at /login/admin.');
        return self::SUCCESS;
    }
}
