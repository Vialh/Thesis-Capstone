<?php
namespace App\Console\Commands;

use App\Models\User;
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
            'password' => ['required','string','min:8','max:255','confirmed','regex:/\p{Lu}/u','regex:/\p{N}/u','regex:/[^\p{L}\p{N}\s]/u'],
        ], ['password.regex' => 'Include an uppercase letter, a number, and a symbol.']);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) $this->error($message);
            return self::FAILURE;
        }
        User::create([
            'name' => $values['name'], 'email' => $values['email'], 'username' => $values['email'],
            'password' => $values['password'], 'role' => 'super_admin', 'status' => 'active',
            'must_change_password' => false,
        ]);
        $this->info('Owner account created. Sign in at /login/admin.');
        return self::SUCCESS;
    }
}
