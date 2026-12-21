<?php

use Backend\Facades\BackendAuth;
use Backend\Models\User;
use Illuminate\Support\Facades\Schema;
use Quendistudio\DynamicPDF\Tests\TestCase;

uses(TestCase::class)
    ->beforeEach(fn () => $this->setUpPlugin())
    ->afterEach(function () {
        try {
            BackendAuth::logout();
        } finally {
            $this->tearDownPlugin();
        }
    })
    ->in(__DIR__);

/**
 * @param  array<int, string>  $permissions  codes without the plugin prefix
 */
function actingAsPdfUserWith(array $permissions): User
{
    $granted = ['general.backend' => 1];

    foreach ($permissions as $permission) {
        $granted['quendistudio.dynamicpdf.' . $permission] = 1;
    }

    /** @var User $user */
    $user = User::create([
        'login' => 'permissions-' . uniqid(),
        'email' => uniqid() . '@example.com',
        'password' => 'Password!123456',
        'password_confirmation' => 'Password!123456',
        'first_name' => 'Permission',
        'last_name' => 'Tests',
        'permissions' => $granted,
    ]);

    BackendAuth::login($user);

    return $user;
}

function useLegacyDynamicPdfTables(): void
{
    (new Quendistudio\DynamicPDF\Updates\LegacyDynamicPdfSchema())->renameTablesToLegacy();
}

function applyQuendistudioDynamicPdfSchema(): void
{
    dynamicPdfUpdate('20261221_0001_quendistudio_schema_identity.php')->up();
}

function dynamicPdfUpdate(string $script): object
{
    return (new \Winter\Storm\Database\Updater)->resolve(
        plugins_path('quendistudio/dynamicpdf/updates/' . $script)
    );
}

/**
 * Laravel 9 has no Schema::getIndexes().
 *
 * @return array<int, array{name: string, columns: array<int, string>, unique: bool}>
 */
function schemaIndexes(string $table): array
{
    $connection = Schema::getConnection();
    $prefixed = $connection->getTablePrefix() . $table;
    $grouped = [];

    if ($connection->getDriverName() === 'sqlite') {
        $quotedTable = $connection->getPdo()->quote($prefixed);

        foreach ($connection->select("PRAGMA index_list({$quotedTable})") as $index) {
            $columns = [];

            foreach ($connection->select('PRAGMA index_info(' . $connection->getPdo()->quote($index->name) . ')') as $column) {
                $columns[(int) $column->seqno] = $column->name;
            }

            ksort($columns);
            $grouped[] = [
                'name' => $index->name,
                'columns' => array_values($columns),
                'unique' => (bool) $index->unique,
            ];
        }

        return $grouped;
    }

    foreach ($connection->select('SHOW INDEX FROM `' . str_replace('`', '``', $prefixed) . '`') as $row) {
        $grouped[$row->Key_name]['unique'] = ! (int) $row->Non_unique;
        $grouped[$row->Key_name]['columns'][(int) $row->Seq_in_index] = $row->Column_name;
    }

    $indexes = [];

    foreach ($grouped as $name => $index) {
        ksort($index['columns']);
        $indexes[] = [
            'name' => $name,
            'columns' => array_values($index['columns']),
            'unique' => $index['unique'],
        ];
    }

    return $indexes;
}

function schemaHasIndex(string $table, array $columns, ?string $type = null): bool
{
    foreach (schemaIndexes($table) as $index) {
        if ($index['columns'] !== $columns) {
            continue;
        }

        if ($type === 'unique' && ! $index['unique']) {
            continue;
        }

        return true;
    }

    return false;
}

/**
 * @param  array<int, string>  $except  codes without the plugin prefix
 */
function actingAsPdfManager(array $except = []): User
{
    return actingAsPdfUserWith(array_diff([
        'manage_templates',
        'manage_templates.create',
        'manage_templates.update',
        'manage_templates.delete',
        'manage_templates.preview',
        'manage_layouts',
        'manage_layouts.create',
        'manage_layouts.update',
        'manage_layouts.delete',
        'manage_layouts.preview',
    ], $except));
}
