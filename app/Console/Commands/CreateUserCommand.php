<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\UserType;
use App\Exceptions\DuplicateEntityException;
use App\Http\Requests\Concerns\PasswordRules;
use App\Services\UserService;
use Illuminate\Console\Command;
use Illuminate\Contracts\Validation\Factory as ValidatorFactory;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/**
 * Creates a user account (there is no public sign-up).
 *
 *   php artisan users:create
 *   php artisan users:create --name="Jane Doe" --email=jane@example.com --type=admin
 *
 * The password is always prompted for (hidden) so it never lands in shell history.
 */
final class CreateUserCommand extends Command
{
    protected $signature = 'users:create
        {--name= : Full name}
        {--email= : Email address (used to sign in)}
        {--type= : User type / portal: admin or client}';

    protected $description = 'Create a user who can sign in to the Admin or Client portal';

    public function handle(UserService $users, ValidatorFactory $validator): int
    {
        $input = [
            'name' => $this->option('name') ?: text('Name', required: true),
            'email' => $this->option('email') ?: text('Email', required: true),
            'type' => $this->option('type') ?: select('User type', $this->typeOptions(), UserType::Admin->value),
            'password' => password('Password', required: true, hint: $this->passwordHint()),
            'password_confirmation' => password('Confirm password', required: true),
        ];

        $validation = $validator->make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'type' => ['required', 'in:' . implode(',', UserType::values())],
            'password' => PasswordRules::forNewPassword(),
        ]);

        if ($validation->fails()) {
            foreach ($validation->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        try {
            $user = $users->createUser(
                $input['name'],
                $input['email'],
                $input['password'],
                UserType::from($input['type']),
            );
        } catch (DuplicateEntityException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->components->info(sprintf(
            'Created %s user %s (#%d). They sign in at /login and land on %s.',
            $user->getType()->label(),
            $user->getEmail(),
            $user->getId(),
            $user->getType()->homePath(),
        ));

        return self::SUCCESS;
    }

    /**
     * @return array<string, string>
     */
    private function typeOptions(): array
    {
        $options = [];

        foreach (UserType::cases() as $type) {
            $options[$type->value] = $type->label();
        }

        return $options;
    }

    private function passwordHint(): string
    {
        return sprintf('At least %d characters, with letters and numbers.', PasswordRules::MIN_LENGTH);
    }
}
