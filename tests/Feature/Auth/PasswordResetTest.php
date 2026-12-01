<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Contracts\Mappers\CaughtEmailsMapperInterface;
use App\Contracts\Mappers\PasswordResetTokensMapperInterface;
use App\Contracts\Mappers\UsersMapperInterface;
use App\Entities\PasswordResetToken;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

final class PasswordResetTest extends DoctrineTestCase
{
    private const string NEW_PASSWORD = 'Brand-new-pass-456';

    #[Test]
    public function anUnknownEmailGetsTheSameResponseAndNoEmail(): void
    {
        $known = $this->postJson('/api/auth/forgot-password', ['email' => 'nobody@example.com'])
            ->assertOk()
            ->json('message');

        $this->createUser();
        $this->postJson('/api/auth/forgot-password', ['email' => 'user@example.com'])
            ->assertOk()
            ->assertJsonPath('message', $known);

        self::assertCount(1, $this->caughtEmails()->findAll(), 'Only the real account gets an email.');
    }

    #[Test]
    public function aDeletedUserGetsNoEmail(): void
    {
        $this->app->make(UsersMapperInterface::class)->softDelete($this->createUser());

        $this->postJson('/api/auth/forgot-password', ['email' => 'user@example.com'])->assertOk();

        self::assertCount(0, $this->caughtEmails()->findAll());
    }

    #[Test]
    public function theEmailedLinkResetsThePassword(): void
    {
        $this->createUser();

        $token = $this->requestResetToken('user@example.com');

        $this->postJson('/api/auth/reset-password', $this->resetPayload($token))
            ->assertOk()
            ->assertJsonPath('message', 'Your password has been reset. You can now sign in.');

        $this->postJson('/api/auth/login', ['email' => 'user@example.com', 'password' => self::PASSWORD])
            ->assertUnprocessable();
        $this->postJson('/api/auth/login', ['email' => 'user@example.com', 'password' => self::NEW_PASSWORD])
            ->assertOk();
    }

    #[Test]
    public function aLinkWorksOnlyOnce(): void
    {
        $this->createUser();
        $token = $this->requestResetToken('user@example.com');

        $this->postJson('/api/auth/reset-password', $this->resetPayload($token))->assertOk();

        $this->postJson('/api/auth/reset-password', $this->resetPayload($token))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['token']);
    }

    #[Test]
    public function requestingANewLinkInvalidatesTheOldOne(): void
    {
        $this->createUser();
        $first = $this->requestResetToken('user@example.com');
        $this->requestResetToken('user@example.com');

        $this->postJson('/api/auth/reset-password', $this->resetPayload($first))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['token']);
    }

    #[Test]
    public function anExpiredLinkIsRejected(): void
    {
        $user = $this->createUser();
        $plain = str_repeat('ab', 32);
        $this->app->make(PasswordResetTokensMapperInterface::class)->insert(
            new PasswordResetToken($user, hash('sha256', $plain), new DateTimeImmutable('-1 minute')),
        );

        $this->postJson('/api/auth/reset-password', $this->resetPayload($plain))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['token']);
    }

    #[Test]
    public function aLinkCannotBeUsedForAnotherAccount(): void
    {
        $this->createUser(email: 'victim@example.com');
        $this->createUser(email: 'attacker@example.com');
        $attackerToken = $this->requestResetToken('attacker@example.com');

        $this->postJson('/api/auth/reset-password', $this->resetPayload($attackerToken, 'victim@example.com'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['token']);
    }

    #[Test]
    public function theNewPasswordMustBeConfirmedAndStrongEnough(): void
    {
        $this->createUser();
        $token = $this->requestResetToken('user@example.com');

        $this->postJson('/api/auth/reset-password', [
            'token' => $token,
            'email' => 'user@example.com',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);
    }

    #[Test]
    public function onlyAHashOfTheTokenIsStored(): void
    {
        $this->createUser();
        $token = $this->requestResetToken('user@example.com');

        $tokens = $this->app->make(PasswordResetTokensMapperInterface::class);

        self::assertNull($tokens->findByTokenHash($token));
        self::assertNotNull($tokens->findByTokenHash(hash('sha256', $token)));
    }

    /**
     * Requests a reset link and pulls the token out of the caught email.
     */
    private function requestResetToken(string $email): string
    {
        $this->postJson('/api/auth/forgot-password', ['email' => $email])->assertOk();

        $latest = $this->caughtEmails()->findLatest(1)[0];
        self::assertSame('Reset your ICAAL password', $latest->getSubject());
        self::assertSame(1, preg_match('/reset-password\?token=([a-f0-9]{64})&email=/', $latest->getTextBody(), $m));

        return $m[1];
    }

    /**
     * @return array<string, string>
     */
    private function resetPayload(string $token, string $email = 'user@example.com'): array
    {
        return [
            'token' => $token,
            'email' => $email,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ];
    }

    private function caughtEmails(): CaughtEmailsMapperInterface
    {
        return $this->app->make(CaughtEmailsMapperInterface::class);
    }
}
