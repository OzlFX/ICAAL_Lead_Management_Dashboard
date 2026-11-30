<?php

declare(strict_types=1);

namespace Tests\Unit\Mappers;

use App\Contracts\Mappers\CaughtEmailsMapperInterface;
use App\Entities\CaughtEmail;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

final class CaughtEmailsMapperTest extends DoctrineTestCase
{
    private CaughtEmailsMapperInterface $emails;

    protected function setUp(): void
    {
        parent::setUp();

        $this->emails = $this->app->make(CaughtEmailsMapperInterface::class);
    }

    #[Test]
    public function findLatestReturnsNewestFirstWithinTheLimit(): void
    {
        foreach (['One', 'Two', 'Three'] as $subject) {
            $this->emails->insert($this->email($subject));
        }

        $subjects = array_map(
            static fn (CaughtEmail $e): string => $e->getSubject(),
            $this->emails->findLatest(2),
        );

        self::assertSame(['Three', 'Two'], $subjects);
    }

    #[Test]
    public function deleteAllEmptiesTheTableAndReportsTheCount(): void
    {
        $first = $this->emails->insert($this->email('One'));
        $this->emails->insert($this->email('Two'));

        self::assertSame(2, $this->emails->deleteAll());
        self::assertSame(0, $this->emails->count());
        self::assertNull($this->emails->find($first->getId()));
    }

    #[Test]
    public function deleteRemovesASingleEmail(): void
    {
        $keep = $this->emails->insert($this->email('Keep'));
        $this->emails->delete($this->emails->insert($this->email('Remove')));

        self::assertSame(1, $this->emails->count());
        self::assertSame($keep->getId(), $this->emails->findAll()[0]->getId());
    }

    private function email(string $subject): CaughtEmail
    {
        return new CaughtEmail(
            fromAddress: 'from@example.com',
            fromName: null,
            recipients: [['email' => 'to@example.com', 'name' => null]],
            subject: $subject,
            textBody: 'Body',
        );
    }
}
