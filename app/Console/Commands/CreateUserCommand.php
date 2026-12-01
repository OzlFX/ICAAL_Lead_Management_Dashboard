<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Auth\PortalAccess;
use App\Enums\PortalType;
use App\Enums\RoleType;
use App\Exceptions\DuplicateEntityException;
use App\Http\Requests\Concerns\PasswordRules;
use App\Services\UserService;
use Illuminate\Console\Command;
use Illuminate\Contracts\Validation\Factory as ValidatorFactory;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/**
 * Creates a user account with access to one portal (there is no public sign-up).
 *
 *   php artisan users:create
 *   php artisan users:create --email=jane@example.com --portal=management --role=admin
 *
 * The password is always prompted for (hidden) so it never lands in shell history.
 */
final class CreateUserCommand extends Command
{
    protected $signature = 'users:create
        {--email= : Email address (used to sign in)}
        {--portal= : Portal the user may use: management or installer}
        {--role= : Role in that portal: super-admin, admin or staff}';

    protected $description = 'Create a user who can sign in to the Management or Installer portal';

    public function handle(UserService $users, ValidatorFactory $validator): int
    {
        $input = [
            'email' => $this->option('email') ?: text('Email', required: true),
            'portal' => $this->option('portal')
                ?: select('Portal', $this->choices(PortalType::cases()), PortalType::Management->slug()),
            'role' => $this->option('role')
                ?: select('Role', $this->choices(RoleType::cases()), RoleType::Staff->slug()),
            'password' => password('Password', required: true, hint: $this->passwordHint()),
            'password_confirmation' => password('Confirm password', required: true),
        ];

        $validation = $validator->make($input, [
            'email' => ['required', 'string', 'email', 'max:255'],
            'portal' => ['required', 'in:' . implode(',', PortalType::slugs())],
            'role' => ['required', 'in:' . implode(',', RoleType::slugs())],
            'password' => PasswordRules::forNewPassword(),
        ]);

        if ($validation->fails()) {
            foreach ($validation->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        $portal = PortalType::fromSlug($input['portal']);
        $role = RoleType::fromSlug($input['role']);
        assert($portal !== null && $role !== null);

        try {
            $account = $users->createUser($input['email'], $input['password'], [new PortalAccess($portal, $role)]);
        } catch (DuplicateEntityException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->components->info(sprintf(
            'Created %s (%s) with %s access to the %s portal. They sign in at /login and land on %s.',
            $account->user->getEmail(),
            $account->user->getId(),
            $role->label(),
            $portal->label(),
            $portal->homePath(),
        ));

        return self::SUCCESS;
    }

    /**
     * @param list<PortalType|RoleType> $cases
     *
     * @return array<string, string> slug => label
     */
    private function choices(array $cases): array
    {
        $choices = [];

        foreach ($cases as $case) {
            $choices[$case->slug()] = $case->label();
        }

        return $choices;
    }

    private function passwordHint(): string
    {
        return sprintf('At least %d characters, with letters and numbers.', PasswordRules::MIN_LENGTH);
    }
}
