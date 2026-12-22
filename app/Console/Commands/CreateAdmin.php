<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'portfolio:admin {email?} {--name=Joshua Firme}';

    protected $description = 'Create the initial administrator with a hidden password prompt';

    public function handle(): int
    {
        $email = $this->argument('email') ?: $this->ask('Administrator email');
        if (User::where('is_admin', true)->exists()) {
            $this->error('An administrator already exists. Use the account screen to change its password.');

            return self::FAILURE;
        }
        $password = $this->secret('Password (12+ characters, mixed case, numbers)');
        $confirmation = $this->secret('Confirm password');
        $validator = Validator::make(['email' => $email, 'password' => $password, 'password_confirmation' => $confirmation], [
            'email' => 'required|email|unique:users,email',
            'password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }
        $user = new User(['name' => $this->option('name'), 'email' => $email, 'password' => $password]);
        $user->is_admin = true;
        $user->save();
        $this->info('Administrator created. Sign in at /admin.');

        return self::SUCCESS;
    }
}
