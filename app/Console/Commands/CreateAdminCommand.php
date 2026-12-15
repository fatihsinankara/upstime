<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password as PasswordRule;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('upstime:admin {--name= : Display name} {--email= : E-mail address used to sign in} {--password= : Password (min. 8 characters)}')]
#[Description('Create an admin user, or update the password of an existing one')]
class CreateAdminCommand extends Command
{
    public function handle(): int
    {
        $name = $this->option('name') ?: text(
            label: 'Name',
            default: 'Admin',
            required: true,
        );

        $email = $this->option('email') ?: text(
            label: 'E-mail',
            required: true,
            validate: fn (string $value) => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'Enter a valid e-mail address.',
        );

        $password = $this->option('password') ?: password(
            label: 'Password',
            required: true,
            validate: fn (string $value) => strlen($value) >= 8 ? null : 'The password must be at least 8 characters.',
        );

        $validator = Validator::make(
            compact('name', 'email', 'password'),
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'password' => ['required', 'string', PasswordRule::min(8)],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $user = User::firstOrNew(['email' => $email]);
        $existed = $user->exists;

        $user->forceFill(['name' => $name, 'password' => $password])->save();

        $this->components->info($existed ? "Admin [{$email}] updated." : "Admin [{$email}] created.");

        return self::SUCCESS;
    }
}
