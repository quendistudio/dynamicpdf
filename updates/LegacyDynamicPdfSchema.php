<?php

namespace Quendistudio\DynamicPDF\Updates;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Winter\Storm\Database\Schema\Blueprint;
use Quendistudio\DynamicPDF\Models\Layout;
use Quendistudio\DynamicPDF\Models\Template;

/**
 * Table/index renames from the upstream schema and stored-string rewrites for the Quendistudio fork.
 * Historical migrations keep the renatio_* table names. This class is the 9.0.2 rename.
 */
class LegacyDynamicPdfSchema
{
    /** @var array<string, string> */
    public const TABLE_MAP = [
        'renatio_dynamicpdf_pdf_layouts' => 'quendistudio_dynamicpdf_pdf_layouts',
        'renatio_dynamicpdf_pdf_templates' => 'quendistudio_dynamicpdf_pdf_templates',
        'renatio_dynamicpdf_revisions' => 'quendistudio_dynamicpdf_revisions',
    ];

    private const LEGACY_INDEX_PREFIX = 'renatio_';

    private const QUENDISTUDIO_INDEX_PREFIX = 'quendistudio_';

    public const LEGACY_ASSET_PATH_PREFIX = 'plugins/renatio/dynamicpdf/assets/';

    public const QUENDISTUDIO_ASSET_PATH_PREFIX = 'plugins/quendistudio/dynamicpdf/assets/';

    public const LEGACY_DEMO_CODE_PREFIX = 'renatio.demo';

    public const QUENDISTUDIO_DEMO_CODE_PREFIX = 'quendistudio.demo';

    /** @var array<string, string> */
    private const REWRITE_UP = [
        self::LEGACY_ASSET_PATH_PREFIX => self::QUENDISTUDIO_ASSET_PATH_PREFIX,
        self::LEGACY_DEMO_CODE_PREFIX => self::QUENDISTUDIO_DEMO_CODE_PREFIX,
    ];

    public function renameTablesToQuendistudio(): void
    {
        foreach (self::TABLE_MAP as $from => $to) {
            $hasFrom = Schema::hasTable($from);
            $hasTo = Schema::hasTable($to);

            if ($hasFrom && $hasTo) {
                continue;
            }

            if ($hasFrom && ! $hasTo) {
                Schema::rename($from, $to);
            }
        }

        foreach (self::TABLE_MAP as $to) {
            if (Schema::hasTable($to)) {
                $this->renameIndexesOnTable($to, self::LEGACY_INDEX_PREFIX, self::QUENDISTUDIO_INDEX_PREFIX);
            }
        }
    }

    public function renameTablesToLegacy(): void
    {
        foreach (array_reverse(self::TABLE_MAP, true) as $from => $to) {
            if (! Schema::hasTable($to)) {
                continue;
            }

            $this->renameIndexesOnTable($to, self::QUENDISTUDIO_INDEX_PREFIX, self::LEGACY_INDEX_PREFIX);

            if (Schema::hasTable($from)) {
                continue;
            }

            Schema::rename($to, $from);
        }
    }

    public function rewriteStoredStringsToQuendistudio(): void
    {
        $this->rewriteStoredStrings(self::REWRITE_UP);
    }

    public function rewriteStoredStringsToLegacy(): void
    {
        $this->rewriteStoredStrings(array_flip(self::REWRITE_UP));
    }

    /**
     * @param  array<string, string>  $replacements
     */
    protected function rewriteStoredStrings(array $replacements): void
    {
        $this->rewriteTableColumns('quendistudio_dynamicpdf_pdf_layouts', [
            'code', 'name', 'content_html', 'content_css', 'page_numbers_text',
        ], $replacements);

        $this->rewriteTableColumns('quendistudio_dynamicpdf_pdf_templates', [
            'code', 'title', 'description', 'content_html', 'sample_data',
        ], $replacements);

        $this->rewriteTableColumns('quendistudio_dynamicpdf_revisions', ['data'], $replacements);

        $this->rewriteTranslateAttributes($replacements);
    }

    /**
     * @param  array<int, string>  $columns
     * @param  array<string, string>  $replacements
     */
    protected function rewriteTableColumns(string $table, array $columns, array $replacements): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $columns = array_values(array_filter($columns, fn (string $column): bool => Schema::hasColumn($table, $column)));

        if ($columns === []) {
            return;
        }

        $select = array_merge(['id'], $columns);

        DB::table($table)->select($select)->orderBy('id')->chunkById(200, function ($rows) use ($table, $columns, $replacements): void {
            foreach ($rows as $row) {
                $updates = [];

                foreach ($columns as $column) {
                    $value = $row->{$column};

                    if ($value === null || $value === '') {
                        continue;
                    }

                    $replaced = $this->replaceStoredStrings($value, $replacements);

                    if ($replaced !== $value) {
                        $updates[$column] = $replaced;
                    }
                }

                if ($updates !== []) {
                    DB::table($table)->where('id', $row->id)->update($updates);
                }
            }
        });
    }

    /**
     * @param  array<string, string>  $replacements
     */
    protected function rewriteTranslateAttributes(array $replacements): void
    {
        foreach (['rainlab_translate_attributes', 'winter_translate_attributes', 'system_translate_attributes'] as $table) {
            if (
                ! Schema::hasTable($table)
                || ! Schema::hasColumn($table, 'attribute_data')
                || ! Schema::hasColumn($table, 'model_type')
            ) {
                continue;
            }

            DB::table($table)
                ->whereIn('model_type', [
                    Template::class,
                    Layout::class,
                    'Renatio\\DynamicPDF\\Models\\Template',
                    'Renatio\\DynamicPDF\\Models\\Layout',
                ])
                ->select(['id', 'attribute_data'])
                ->orderBy('id')
                ->chunkById(200, function ($rows) use ($table, $replacements): void {
                    foreach ($rows as $row) {
                        $value = $row->attribute_data;

                        if ($value === null || $value === '') {
                            continue;
                        }

                        $replaced = $this->replaceStoredStrings($value, $replacements);

                        if ($replaced !== $value) {
                            DB::table($table)->where('id', $row->id)->update(['attribute_data' => $replaced]);
                        }
                    }
                });
        }
    }

    /**
     * json_encode() stores slashes as \/, so revision and translation payloads keep the escaped path.
     *
     * @param  array<string, string>  $replacements
     */
    protected function replaceStoredStrings(string $value, array $replacements): string
    {
        $value = str_replace(array_keys($replacements), array_values($replacements), $value);

        $escaped = [];

        foreach ($replacements as $from => $to) {
            $escaped[str_replace('/', '\\/', $from)] = str_replace('/', '\\/', $to);
        }

        return str_replace(array_keys($escaped), array_values($escaped), $value);
    }

    protected function renameIndexesOnTable(string $table, string $fromPrefix, string $toPrefix): void
    {
        foreach ($this->indexNames($table) as $name) {
            if ($name === 'PRIMARY' || ! str_starts_with($name, $fromPrefix)) {
                continue;
            }

            $newName = $toPrefix . substr($name, strlen($fromPrefix));

            if ($newName === $name || in_array($newName, $this->indexNames($table), true)) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($name, $newName): void {
                $blueprint->renameIndex($name, $newName);
            });
        }
    }

    /**
     * @return array<int, string>
     */
    protected function indexNames(string $table): array
    {
        $connection = Schema::getConnection();
        $driver = $connection->getDriverName();

        if ($driver === 'sqlite') {
            $quoted = $connection->getPdo()->quote($table);

            return array_map(
                fn ($row): string => $row->name,
                $connection->select("PRAGMA index_list({$quoted})"),
            );
        }

        $prefixed = $connection->getTablePrefix() . $table;
        $rows = $connection->select('SHOW INDEX FROM `' . str_replace('`', '``', $prefixed) . '`');

        return array_values(array_unique(array_map(fn ($row): string => $row->Key_name, $rows)));
    }
}
