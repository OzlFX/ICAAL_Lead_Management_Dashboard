<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Contracts\Mappers\EnquiriesMapperInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

/**
 * The public enquiry form: works without signing in, stores the enquiry,
 * and never returns stored enquiries.
 */
final class EnquiryFormTest extends DoctrineTestCase
{
    #[Test]
    public function theDropdownOptionsArePublic(): void
    {
        $this->getJson('/api/enquiries/options')
            ->assertOk()
            ->assertJsonPath('data.*.name', self::HOME_IMPROVEMENTS);
    }

    #[Test]
    public function anyoneCanSendAnEnquiry(): void
    {
        $kitchen = $this->homeImprovement('Kitchen');

        $this->postJson('/api/enquiries', $this->enquiry(['homeImprovementId' => $kitchen->getId()]))
            ->assertCreated()
            ->assertExactJson(['message' => "Thank you. We've received your enquiry and will be in touch soon."]);

        $this->clearIdentityMap();
        $stored = $this->enquiries()->findNewestFirst();

        self::assertCount(1, $stored);
        self::assertSame('Sam Smith', $stored[0]->getName());
        self::assertSame('sam@example.com', $stored[0]->getEmail());
        self::assertSame('07700 900123', $stored[0]->getPhone());
        self::assertSame('Kitchen', $stored[0]->getHomeImprovement()->getName());
        self::assertSame('A new kitchen, please.', $stored[0]->getDetails());
        self::assertNotNull($stored[0]->getCreatedAt());
    }

    #[Test]
    public function detailsAreOptional(): void
    {
        $this->postJson('/api/enquiries', $this->enquiry(['details' => null]))->assertCreated();

        self::assertNull($this->enquiries()->findNewestFirst()[0]->getDetails());
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidEnquiries(): array
    {
        return [
            'no name' => [['name' => ''], 'name'],
            'bad email' => [['email' => 'not-an-email'], 'email'],
            'bad phone' => [['phone' => 'call me'], 'phone'],
            'no home improvement' => [['homeImprovementId' => null], 'homeImprovementId'],
            'details over 2000 characters' => [['details' => str_repeat('a', 2001)], 'details'],
        ];
    }

    /**
     * @param array<string, mixed> $overrides
     */
    #[Test]
    #[DataProvider('invalidEnquiries')]
    public function invalidEnquiriesAreRejected(array $overrides, string $field): void
    {
        $this->postJson('/api/enquiries', $this->enquiry($overrides))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field]);

        self::assertSame(0, $this->enquiries()->count());
    }

    #[Test]
    public function exactly2000CharactersOfDetailsIsAllowed(): void
    {
        $this->postJson('/api/enquiries', $this->enquiry(['details' => str_repeat('a', 2000)]))->assertCreated();
    }

    #[Test]
    public function anUnknownHomeImprovementIsRejected(): void
    {
        $this->postJson('/api/enquiries', $this->enquiry(['homeImprovementId' => 999]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.homeImprovementId.0', 'Choose an option from the list.');
    }

    #[Test]
    public function submissionsAreRateLimitedPerIpAddress(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/enquiries', $this->enquiry())->assertCreated();
        }

        $this->postJson('/api/enquiries', $this->enquiry())->assertTooManyRequests();
        self::assertSame(5, $this->enquiries()->count());
    }

    #[Test]
    public function storedEnquiriesCantBeReadWithoutSigningIn(): void
    {
        $this->postJson('/api/enquiries', $this->enquiry())->assertCreated();

        $this->getJson('/api/enquiries')->assertStatus(405);
        $this->getJson('/api/management/leads')->assertUnauthorized();
        $this->getJson('/api/installer/leads')->assertUnauthorized();
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function enquiry(array $overrides = []): array
    {
        return [
            'name' => 'Sam Smith',
            'email' => 'Sam@Example.com',
            'phone' => '07700 900123',
            'homeImprovementId' => $this->homeImprovement('Solar')->getId(),
            'details' => 'A new kitchen, please.',
            ...$overrides,
        ];
    }

    private function enquiries(): EnquiriesMapperInterface
    {
        return $this->app->make(EnquiriesMapperInterface::class);
    }
}
