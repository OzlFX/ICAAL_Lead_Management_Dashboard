<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Auth\AuthenticatedUser;
use App\Contracts\Mappers\BusinessesMapperInterface;
use App\Contracts\Mappers\CaughtEmailsMapperInterface;
use App\Contracts\Mappers\EnquiriesMapperInterface;
use App\Entities\Business;
use App\Entities\CaughtEmail;
use App\Entities\Enquiry;
use App\Entities\User;
use App\Enums\PortalType;
use App\Enums\RoleType;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

/**
 * Emailing a lead's client from the Leads page. Only leads inside the
 * caller's LeadScope can be emailed; any other id is "not found".
 */
final class LeadEmailTest extends DoctrineTestCase
{
    private Enquiry $solarLead;

    private Enquiry $boilerLead;

    private Business $sunny;

    protected function setUp(): void
    {
        parent::setUp();

        $this->solarLead = $this->enquiry('Sam Solar', 'sam@client.example', 'Solar');
        $this->boilerLead = $this->enquiry('Bo Boiler', 'bo@client.example', 'Boiler');
        $this->sunny = $this->createBusiness('Sunny Panels', 'Solar');
    }

    #[Test]
    public function installersEmailTheirLeadsAndRepliesGoToTheBusiness(): void
    {
        $this->actAs($this->createUser('fitter@sunny.example', PortalType::Installer, RoleType::Staff, business: $this->sunny));

        $this->getJson('/api/installer/leads')
            ->assertJsonPath('meta.replyTo', ['email' => 'pat@sunnypanels.example', 'name' => 'Sunny Panels']);

        $this->postJson("/api/installer/leads/{$this->solarLead->getId()}/email", ['message' => "Hi there,\nWe can help."])
            ->assertOk()
            ->assertJsonPath('message', 'Your email was sent to Sam Solar.');

        $email = $this->lastEmail();
        self::assertSame([['email' => 'sam@client.example', 'name' => 'Sam Solar']], $email->getRecipients());
        self::assertSame('Your Solar enquiry', $email->getSubject());
        self::assertStringContainsString("Hi there,\nWe can help.", $email->getTextBody());
        // Sent from the site; replies go to the business's primary contact by default.
        self::assertSame('no-reply@icaal.local', $email->getFromAddress());
        self::assertSame('pat@sunnypanels.example', $email->getReplyToAddress());
        self::assertSame('Sunny Panels', $email->getReplyToName());
    }

    #[Test]
    public function aCustomLeadEmailIsUsedForReplies(): void
    {
        $this->sunny->changeLeadEmail('leads@sunny.example');
        $this->app->make(BusinessesMapperInterface::class)->update($this->sunny);
        $this->actAs($this->createUser('fitter@sunny.example', PortalType::Installer, RoleType::Staff, business: $this->sunny));

        $this->postJson("/api/installer/leads/{$this->solarLead->getId()}/email", ['message' => 'Hello'])->assertOk();

        self::assertSame('leads@sunny.example', $this->lastEmail()->getReplyToAddress());
    }

    #[Test]
    public function installersCantEmailLeadsOfAnotherTypeOrUnknownLeads(): void
    {
        $this->actAs($this->createUser('fitter@sunny.example', PortalType::Installer, RoleType::Admin, business: $this->sunny));

        $this->postJson("/api/installer/leads/{$this->boilerLead->getId()}/email", ['message' => 'Hello'])->assertNotFound();
        $this->postJson('/api/installer/leads/999999/email', ['message' => 'Hello'])->assertNotFound();

        self::assertSame(0, $this->app->make(CaughtEmailsMapperInterface::class)->count());
    }

    #[Test]
    public function installersWithoutABusinessCantEmailAnyLead(): void
    {
        $this->actAs($this->createUser('fitter@example.com', PortalType::Installer, RoleType::Staff));

        $this->postJson("/api/installer/leads/{$this->solarLead->getId()}/email", ['message' => 'Hello'])->assertNotFound();
    }

    #[Test]
    public function managementEmailsAnyLeadWithRepliesToThemselves(): void
    {
        $manager = $this->createUser('manager@icaal.example', PortalType::Management, RoleType::Staff);
        $this->actAs($manager);

        $this->postJson("/api/management/leads/{$this->boilerLead->getId()}/email", ['message' => 'Hello'])->assertOk();

        self::assertSame('bo@client.example', $this->lastEmail()->getRecipients()[0]['email']);
        self::assertSame('manager@icaal.example', $this->lastEmail()->getReplyToAddress());
    }

    #[Test]
    public function aMessageIsRequiredAndLimited(): void
    {
        $this->actAs($this->createUser('manager@icaal.example', PortalType::Management, RoleType::Staff));

        $this->postJson("/api/management/leads/{$this->solarLead->getId()}/email", ['message' => ''])
            ->assertUnprocessable()
            ->assertJsonPath('errors.message.0', 'Write a message to send.');
        $this->postJson("/api/management/leads/{$this->solarLead->getId()}/email", ['message' => str_repeat('a', 5001)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['message']);
    }

    #[Test]
    public function messagesAreEscapedInTheHtmlEmail(): void
    {
        $this->actAs($this->createUser('manager@icaal.example', PortalType::Management, RoleType::Staff));

        $this->postJson("/api/management/leads/{$this->solarLead->getId()}/email", ['message' => '<script>alert(1)</script>'])
            ->assertOk();

        self::assertStringNotContainsString('<script>', (string) $this->lastEmail()->getHtmlBody());
    }

    #[Test]
    public function guestsCantEmailLeads(): void
    {
        $this->postJson("/api/management/leads/{$this->solarLead->getId()}/email", ['message' => 'Hello'])->assertUnauthorized();
    }

    private function actAs(User $user): void
    {
        $this->actingAs(new AuthenticatedUser($user));
    }

    private function enquiry(string $name, string $email, string $improvement): Enquiry
    {
        return $this->app->make(EnquiriesMapperInterface::class)->insert(
            new Enquiry($name, $email, '01234 567890', $this->homeImprovement($improvement)),
        );
    }

    private function lastEmail(): CaughtEmail
    {
        return $this->app->make(CaughtEmailsMapperInterface::class)->findLatest(1)[0];
    }
}
