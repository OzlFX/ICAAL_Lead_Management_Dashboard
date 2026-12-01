<?php

declare(strict_types=1);

namespace Tests\Unit\Doctrine;

use App\Doctrine\Migrations\MigrationOrder;
use Doctrine\Migrations\Version\Version;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class MigrationOrderTest extends TestCase
{
    #[Test]
    public function listedMigrationsFollowTheListNotTheAlphabet(): void
    {
        $order = new MigrationOrder(['Db\\Zebra', 'Db\\Apple']);

        self::assertLessThan(0, $order->compare(new Version('Db\\Zebra'), new Version('Db\\Apple')));
        self::assertGreaterThan(0, $order->compare(new Version('Db\\Apple'), new Version('Db\\Zebra')));
        self::assertSame(0, $order->compare(new Version('Db\\Apple'), new Version('Db\\Apple')));
    }

    #[Test]
    public function unlistedMigrationsSortAfterListedOnes(): void
    {
        $order = new MigrationOrder(['Db\\Zebra']);

        self::assertLessThan(0, $order->compare(new Version('Db\\Zebra'), new Version('Db\\Apple')));
        self::assertFalse($order->contains('Db\\Apple'));
    }

    /**
     * Guards config/doctrine.php → migration_order against drifting from the
     * files in database/migrations (missing entry, typo, deleted file).
     */
    #[Test]
    public function theConfiguredOrderListsExactlyTheMigrationFiles(): void
    {
        $listed = config('doctrine.migration_order');

        $files = array_map(
            static fn (string $path): string => 'Database\\Migrations\\' . basename($path, '.php'),
            glob(database_path('migrations') . DIRECTORY_SEPARATOR . '*.php') ?: [],
        );

        sort($files);
        $sortedListed = $listed;
        sort($sortedListed);

        self::assertSame($files, $sortedListed, 'Every migration file must appear once in migration_order.');
        self::assertSame(array_unique($listed), $listed, 'migration_order must not contain duplicates.');

        foreach ($listed as $class) {
            self::assertTrue(class_exists($class), "{$class} must exist and match its file name.");
        }
    }
}
