<?php

declare(strict_types=1);

$migrationsTable = 'doctrine_migration_versions';

return [

    /*
    |--------------------------------------------------------------------------
    | Connection
    |--------------------------------------------------------------------------
    |
    | DBAL connection parameters. The default is a local SQLite file inside the
    | project. A relative "path" is resolved from the project root; ":memory:"
    | gives an in-memory database (used by the test suite).
    |
    */

    'connection' => [
        'driver' => env('DOCTRINE_DRIVER', 'pdo_sqlite'),
        'path' => env('DOCTRINE_DATABASE_PATH', 'database/database.sqlite'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Entity mapping
    |--------------------------------------------------------------------------
    |
    | Directories scanned for classes carrying Doctrine mapping attributes.
    |
    */

    'entity_paths' => [
        app_path('Entities'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Development mode
    |--------------------------------------------------------------------------
    |
    | In dev mode metadata is cached in memory only, so entity changes are
    | picked up immediately. Outside dev mode metadata is cached on disk.
    |
    */

    'dev_mode' => (bool) env('DOCTRINE_DEV_MODE', env('APP_DEBUG', false)),

    'cache_dir' => storage_path('framework/cache/doctrine'),

    /*
    |--------------------------------------------------------------------------
    | Ignored tables
    |--------------------------------------------------------------------------
    |
    | Tables that exist in the database but have no entity, so schema tools
    | (orm:validate-schema, migrations:diff) must not try to drop them.
    |
    */

    'ignored_tables' => [
        $migrationsTable,
    ],

    /*
    |--------------------------------------------------------------------------
    | Migrations
    |--------------------------------------------------------------------------
    |
    | Passed straight to Doctrine Migrations' ConfigurationArray.
    |
    */

    'migrations' => [
        'table_storage' => [
            'table_name' => $migrationsTable,
        ],
        'migrations_paths' => [
            'Database\\Migrations' => database_path('migrations'),
        ],
        'all_or_nothing' => true,
        'transactional' => true,
        // Off: migrations are database-agnostic (SchemaMigration + TableBlueprint),
        // so generated files must not be pinned to the platform they were
        // generated on.
        'check_database_platform' => false,
        'organize_migrations' => 'none',
    ],

    /*
    |--------------------------------------------------------------------------
    | Migration order
    |--------------------------------------------------------------------------
    |
    | Migrations have plain descriptive names, so this list (first to last)
    | decides the order they run in. Every class in database/migrations must
    | be listed. Always ADD new migrations to the END; never reorder or remove
    | entries that have already run anywhere.
    |
    */

    'migration_order' => [
        Database\Migrations\CreateUsersAndCaughtEmailsTables::class,
        Database\Migrations\AddUserAuthentication::class,
        Database\Migrations\CreatePortalsAndRolesTables::class,
        Database\Migrations\CreateManagementPermissionsTable::class,
        Database\Migrations\RecreateUsersTableWithUuids::class,
        Database\Migrations\CreateUserPermissionsTable::class,
        Database\Migrations\CreateHomeImprovementsTable::class,
        Database\Migrations\CreateBusinessesTable::class,
        Database\Migrations\AddBusinessToUserPermissions::class,
        Database\Migrations\CreateEnquiriesTable::class,
        Database\Migrations\AddAvatarPathToUsers::class,
        Database\Migrations\AddLeadEmailToBusinesses::class,
        Database\Migrations\AddReplyToToCaughtEmails::class,
        Database\Migrations\CreateProfilesTable::class,
        Database\Migrations\CreateCustomersTable::class,
        Database\Migrations\CreateLeadStatusesTable::class,
        Database\Migrations\MoveEnquiryContactsToCustomers::class,
        Database\Migrations\CreateLeadStatusChangesTable::class,
        Database\Migrations\DropManagementPermissionsTable::class,
        Database\Migrations\CreateLeadNotesTable::class,
        Database\Migrations\AddUpdatedAtToLeadNotes::class,
        Database\Migrations\CreateLeadEmailsTable::class,
        Database\Migrations\AddSourceToEnquiries::class,
        Database\Migrations\AddArchivedToBusinesses::class,
        Database\Migrations\MergeCustomersByEmail::class,
    ],

];
