<?php

declare(strict_types=1);

namespace App\Mail;

use InvalidArgumentException;

/**
 * An email address with an optional display name.
 */
final readonly class MailAddress
{
    public function __construct(
        public string $email,
        public ?string $name = null,
    ) {
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException(sprintf('"%s" is not a valid email address.', $email));
        }
    }

    /**
     * @return array{email: string, name: string|null}
     */
    public function toArray(): array
    {
        return ['email' => $this->email, 'name' => $this->name];
    }
}
