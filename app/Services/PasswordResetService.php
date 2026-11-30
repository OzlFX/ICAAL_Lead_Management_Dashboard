<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Mail\MailerInterface;
use App\Contracts\Mappers\PasswordResetTokensMapperInterface;
use App\Contracts\Mappers\UsersMapperInterface;
use App\Entities\PasswordResetToken;
use App\Exceptions\InvalidPasswordResetTokenException;
use App\Mail\Messages\PasswordResetEmail;
use DateTimeImmutable;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Contracts\Routing\UrlGenerator;
use SensitiveParameter;

/**
 * "Forgot password" flow.
 *
 * Tokens are random, single-use, expire after $expiryMinutes and are stored
 * only as a SHA-256 hash. Requesting a link never reveals whether an account
 * exists.
 */
final readonly class PasswordResetService
{
    private const int TOKEN_BYTES = 32;

    public function __construct(
        private UsersMapperInterface $users,
        private PasswordResetTokensMapperInterface $tokens,
        private MailerInterface $mailer,
        private Hasher $hasher,
        private UrlGenerator $urls,
        private int $expiryMinutes,
    ) {
    }

    /**
     * Emails a reset link if the address belongs to a user; does nothing
     * otherwise.
     */
    public function sendResetLink(string $email): void
    {
        $user = $this->users->findByEmail($email);

        if ($user === null) {
            return;
        }

        $this->tokens->deleteForUser($user);

        $plainToken = bin2hex(random_bytes(self::TOKEN_BYTES));

        $this->tokens->insert(new PasswordResetToken(
            user: $user,
            tokenHash: self::hashToken($plainToken),
            expiresAt: new DateTimeImmutable("+{$this->expiryMinutes} minutes"),
        ));

        $this->mailer->send(PasswordResetEmail::for(
            $user,
            $this->resetUrl($plainToken, $user->getEmail()),
            $this->expiryMinutes,
        ));
    }

    /**
     * @throws InvalidPasswordResetTokenException
     */
    public function resetPassword(
        string $email,
        #[SensitiveParameter] string $plainToken,
        #[SensitiveParameter] string $newPassword,
    ): void {
        $user = $this->users->findByEmail($email);
        $token = $this->tokens->findByTokenHash(self::hashToken($plainToken));

        if (
            $user === null
            || $token === null
            || ! $token->belongsTo($user)
            || $token->isExpired(new DateTimeImmutable())
        ) {
            throw InvalidPasswordResetTokenException::create();
        }

        $user->changePasswordHash($this->hasher->make($newPassword));
        $this->users->update($user);

        $this->tokens->deleteForUser($user);
    }

    private static function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    private function resetUrl(string $plainToken, string $email): string
    {
        return $this->urls->to('/reset-password') . '?' . http_build_query([
            'token' => $plainToken,
            'email' => $email,
        ]);
    }
}
