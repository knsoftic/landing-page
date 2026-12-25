<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Create an admin account, or make an existing account an admin';

    public function handle(): int
    {
        $email = Str::lower(trim(text('Email', validate: ['email' => 'required|email|max:255'])));

        if ($user = User::firstWhere('email', $email)) {
            if (! confirm("{$user->name} already has an account with this email. Make it an admin?")) {
                return self::FAILURE;
            }
        } else {
            $user = new User([
                'email' => $email,
                'name' => text('Name', validate: ['name' => 'required|max:100']),
                'password' => password('Password', hint: 'At least 8 characters', validate: ['password' => 'required|min:8|max:72']),
            ]);
        }

        $user->forceFill(['is_admin' => true])->save();
        $this->info("{$email} is now an admin. Log in at ".route('login'));

        return self::SUCCESS;
    }
}
