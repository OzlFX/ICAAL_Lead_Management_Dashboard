<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Contracts\Mappers\CaughtEmailsMapperInterface;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

final class UsersApiTest extends DoctrineTestCase
{
    #[Test]
    public function creatingAUserReturns201AndSendsAWelcomeEmail(): void
    {
        $this->postJson('/api/users', ['name' => 'Grace Hopper', 'email' => 'grace@example.com'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Grace Hopper')
            ->assertJsonPath('data.email', 'grace@example.com')
            ->assertJsonStructure(['data' => ['id', 'name', 'email', 'createdAt', 'updatedAt']]);

        $caught = $this->app->make(CaughtEmailsMapperInterface::class)->findAll();

        self::assertCount(1, $caught);
        self::assertSame('grace@example.com', $caught[0]->getRecipients()[0]['email']);
    }

    #[Test]
    public function aDuplicateEmailIsRejectedLikeAValidationError(): void
    {
        $this->postJson('/api/users', ['name' => 'Grace', 'email' => 'grace@example.com'])->assertCreated();

        $this->postJson('/api/users', ['name' => 'Other', 'email' => 'GRACE@example.com'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    #[Test]
    public function invalidInputIsRejected(): void
    {
        $this->postJson('/api/users', ['name' => '', 'email' => 'nope'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email']);
    }

    #[Test]
    public function usersCanBeListedAndFetched(): void
    {
        $id = $this->postJson('/api/users', ['name' => 'Grace', 'email' => 'grace@example.com'])
            ->json('data.id');

        $this->getJson('/api/users')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/users/{$id}")->assertOk()->assertJsonPath('data.id', $id);
    }

    #[Test]
    public function aMissingUserReturns404(): void
    {
        $this->getJson('/api/users/12345')
            ->assertNotFound()
            ->assertJsonPath('message', 'User #12345 was not found.');
    }
}
