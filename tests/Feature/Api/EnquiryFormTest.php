<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Contracts\Mappers\CustomersMapperInterface;
use App\Contracts\Mappers\EnquiriesMapperInterface;
use App\Enums\LeadStatusType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

/**
 * The public enquiry form: works without signing in, stores the sender as a
 * customer and the enquiry as an Unallocated lead, and never returns stored
 * enquiries.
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
    public function anyoneCanSendAnEnquiryAndBecomesACustomer(): void
    {
        $kitchen = $this->homeImprovement('Kitchen');

        $this->postJson('/api/enquiries', $this->enquiry(['homeImprovementId' => $kitchen->getId()]))
            ->assertCreated()
            ->assertExactJson(['message' => "Thank you. We've received your enquiry and will be in touch soon."]);

        $this->clearIdentityMap();
        $stored = $this->enquiries()->findNewestFirst();

        self::assertCount(1, $stored);
        $customer = $stored[0]->getCustomer();
        self::assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', (string) $customer->getId());
        self::assertSame('Sam Smith', $customer->getName());
        self::assertSame('sam@example.com', $customer->getEmail());
        self::assertSame('07700 900123', $customer->getPhone());
        self::assertSame("1 Garden Way\nTown", $customer->getAddress());
        self::assertSame('AB1 2CD', $customer->getPostcode());

        self::assertSame('Kitchen', $stored[0]->getHomeImprovement()->getName());
        self::assertSame('A new kitchen, please.', $stored[0]->getDetails());
        self::assertSame(LeadStatusType::Unallocated, $stored[0]->statusType());
        // The Make An Enquiry form marks where it came from.
        self::assertSame('form/site', $stored[0]->getSource());
        self::assertNull($stored[0]->getBusiness());
        self::assertNotNull($stored[0]->getCreatedAt());
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function trappedSubmissions(): array
    {
        return [
            'valid enquiry' => [[]],
            'invalid enquiry (not even validated)' => [['email' => 'not an email', 'name' => '']],
        ];
    }

    /**
     * @param array<string, mixed> $overrides
     */
    #[Test]
    #[DataProvider('trappedSubmissions')]
    public function aFilledHoneypotGetsTheUsualAnswerButNothingIsStored(array $overrides): void
    {
        $this->postJson('/api/enquiries', $this->enquiry(['website' => 'https://spam.example', ...$overrides]))
            ->assertCreated()
            ->assertExactJson(['message' => "Thank you. We've received your enquiry and will be in touch soon."]);

        self::assertSame(0, $this->enquiries()->count());
        self::assertSame(0, $this->app->make(CustomersMapperInterface::class)->count());
    }

    #[Test]
    public function anEmptyHoneypotIsAccepted(): void
    {
        $this->postJson('/api/enquiries', $this->enquiry(['website' => '']))->assertCreated();
        $this->postJson('/api/enquiries', $this->enquiry(['website' => null]))->assertCreated();

        self::assertSame(2, $this->enquiries()->count());
    }

    #[Test]
    public function aNewEmailMakesANewCustomer(): void
    {
        $this->postJson('/api/enquiries', $this->enquiry())->assertCreated();
        $this->postJson('/api/enquiries', $this->enquiry(['email' => 'someone@example.com']))->assertCreated();

        self::assertSame(2, $this->app->make(CustomersMapperInterface::class)->count());
    }

    #[Test]
    public function aKnownEmailGoesToThatCustomerWithoutChangingTheirDetails(): void
    {
        $this->postJson('/api/enquiries', $this->enquiry())->assertCreated();
        // Same email in another case: anyone can type it, so the stored details stay.
        $this->postJson('/api/enquiries', $this->enquiry([
            'name' => 'Someone Else',
            'email' => ' SAM@example.COM ',
            'phone' => '01111 111111',
            'address' => 'Elsewhere',
            'postcode' => 'zz9 9zz',
            'details' => 'Second enquiry',
        ]))->assertCreated();

        $this->clearIdentityMap();
        $leads = $this->enquiries()->findNewestFirst();

        self::assertSame(1, $this->app->make(CustomersMapperInterface::class)->count());
        self::assertCount(2, $leads);
        self::assertSame((string) $leads[0]->getCustomer()->getId(), (string) $leads[1]->getCustomer()->getId());
        self::assertSame('Second enquiry', $leads[0]->getDetails());

        $customer = $leads[0]->getCustomer();
        self::assertSame('Sam Smith', $customer->getName());
        self::assertSame('sam@example.com', $customer->getEmail());
        self::assertSame('07700 900123', $customer->getPhone());
        self::assertSame("1 Garden Way\nTown", $customer->getAddress());
        self::assertSame('AB1 2CD', $customer->getPostcode());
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
            'no address' => [['address' => ''], 'address'],
            'no postcode' => [['postcode' => ''], 'postcode'],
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
        self::assertSame(0, $this->app->make(CustomersMapperInterface::class)->count());
    }

    #[Test]
    public function exactly2000CharactersOfDetailsIsAllowed(): void
    {
        $this->postJson('/api/enquiries', $this->enquiry(['details' => str_repeat('a', 2000)]))->assertCreated();
    }

    #[Test]
    public function anUnknownHomeImprovementIsRejectedWithoutMakingACustomer(): void
    {
        $this->postJson('/api/enquiries', $this->enquiry(['homeImprovementId' => 999]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.homeImprovementId.0', 'Choose an option from the list.');

        self::assertSame(0, $this->app->make(CustomersMapperInterface::class)->count());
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
            'address' => "1 Garden Way\nTown",
            'postcode' => 'ab1 2cd',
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
