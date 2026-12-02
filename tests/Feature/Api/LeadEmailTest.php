<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Auth\AuthenticatedUser;
use App\Contracts\Mappers\BusinessesMapperInterface;
use App\Contracts\Mappers\CaughtEmailsMapperInterface;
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
 * caller's LeadScope (for installers: assigned to their business) can be
 * emailed; any other id is "not found".
 */
final class LeadEmailTest extends DoctrineTestCase
{
    private Enquiry $solarLead;

    private Enquiry $boilerLead;

    private Business $sunny;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sunny = $this->createBusiness('Sunny Panels', 'Solar');
        // Assigned to Sunny Panels; the boiler lead isn't assigned to anyone.
        $this->solarLead = $this->createEnquiry('Sam Solar', 'sam@client.example', 'Solar', $this->sunny);
        $this->boilerLead = $this->createEnquiry('Bo Boiler', 'bo@client.example', 'Boiler');
    }

    #[Test]
    public function installersEmailTheirLeadsFromTheBusinesssSenderEmail(): void
    {
        $this->actAs($this->createUser('fitter@sunny.example', PortalType::Installer, RoleType::Staff, business: $this->sunny));

        $this->getJson('/api/installer/leads')
            ->assertJsonPath('meta.sender', ['email' => 'pat@sunnypanels.example', 'name' => 'Sunny Panels']);

        $this->postJson("/api/installer/leads/{$this->solarLead->getId()}/email", ['message' => "Hi there,\nWe can help."])
            ->assertOk()
            ->assertJsonPath('message', 'Your email was sent to Sam Solar.');

        $email = $this->lastEmail();
        self::assertSame([['email' => 'sam@client.example', 'name' => 'Sam Solar']], $email->getRecipients());
        self::assertSame('Your Solar enquiry', $email->getSubject());
        self::assertStringContainsString("Hi there,\nWe can help.", $email->getTextBody());
        // Sent from the business's sender email: the primary contact email by default.
        self::assertSame('pat@sunnypanels.example', $email->getFromAddress());
        self::assertSame('Sunny Panels', $email->getFromName());
        // Replies go back to the sender, so no separate Reply-To.
        self::assertNull($email->getReplyToAddress());
    }

    #[Test]
    public function aCustomSenderEmailIsUsed(): void
    {
        $this->sunny->changeLeadEmail('leads@sunny.example');
        $this->app->make(BusinessesMapperInterface::class)->update($this->sunny);
        $this->actAs($this->createUser('fitter@sunny.example', PortalType::Installer, RoleType::Staff, business: $this->sunny));

        $this->postJson("/api/installer/leads/{$this->solarLead->getId()}/email", ['message' => 'Hello'])->assertOk();

        self::assertSame('leads@sunny.example', $this->lastEmail()->getFromAddress());
    }

    #[Test]
    public function installersCantEmailLeadsNotAssignedToThemOrUnknownLeads(): void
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
    public function managementEmailsAnyLeadFromTheirOwnAddress(): void
    {
        $manager = $this->createUser('manager@icaal.example', PortalType::Management, RoleType::Staff);
        $this->actAs($manager);

        $this->postJson("/api/management/leads/{$this->boilerLead->getId()}/email", ['message' => 'Hello'])->assertOk();

        self::assertSame('bo@client.example', $this->lastEmail()->getRecipients()[0]['email']);
        self::assertSame('manager@icaal.example', $this->lastEmail()->getFromAddress());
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

    private function lastEmail(): CaughtEmail
    {
        return $this->app->make(CaughtEmailsMapperInterface::class)->findLatest(1)[0];
    }
}
