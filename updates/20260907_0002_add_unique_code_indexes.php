<?php namespace Quendistudio\DynamicPDF\Updates;

use Db;
use Log;
use Schema;
use Winter\Storm\Database\Updates\Migration;

class AddUniqueCodeIndexes extends Migration
{
    protected const TEMPLATES = 'renatio_dynamicpdf_pdf_templates';

    protected const LAYOUTS = 'renatio_dynamicpdf_pdf_layouts';

    /**
     * Only the deduplication is transactional: MySQL commits implicitly on ALTER TABLE.
     */
    public function up(): void
    {
        Db::transaction(function () {
            $this->deduplicateTemplates();
            $this->deduplicateLayouts();
        });

        foreach ([self::TEMPLATES, self::LAYOUTS] as $name) {
            $indexes = $this->codeIndexes($name);

            Schema::table($name, function ($table) use ($indexes) {
                if (! isset($indexes['unique'])) {
                    $table->unique('code');
                }

                if (isset($indexes['plain'])) {
                    $table->dropIndex($indexes['plain']);
                }
            });
        }
    }

    public function down(): void
    {
        foreach ([self::TEMPLATES, self::LAYOUTS] as $name) {
            $indexes = $this->codeIndexes($name);

            Schema::table($name, function ($table) use ($indexes) {
                if (isset($indexes['unique'])) {
                    $table->dropUnique($indexes['unique']);
                }

                if (! isset($indexes['plain'])) {
                    $table->index('code');
                }
            });
        }
    }

    /**
     * Looked up by column, not by name: a table prefix with prefix_indexes renames the indexes.
     *
     * @return array{unique?: string, plain?: string}
     */
    protected function codeIndexes(string $table): array
    {
        $connection = Schema::getConnection();
        $prefixed = $connection->getTablePrefix() . $table;
        $grouped = [];

        if ($connection->getDriverName() === 'sqlite') {
            $quotedTable = $connection->getPdo()->quote($prefixed);

            foreach ($connection->select("PRAGMA index_list({$quotedTable})") as $index) {
                $grouped[$index->name]['unique'] = (bool) $index->unique;

                foreach ($connection->select('PRAGMA index_info(' . $connection->getPdo()->quote($index->name) . ')') as $column) {
                    $grouped[$index->name]['columns'][(int) $column->seqno] = $column->name;
                }
            }
        } else {
            foreach ($connection->select('SHOW INDEX FROM `' . str_replace('`', '``', $prefixed) . '`') as $row) {
                $grouped[$row->Key_name]['unique'] = ! (int) $row->Non_unique;
                $grouped[$row->Key_name]['columns'][(int) $row->Seq_in_index] = $row->Column_name;
            }
        }

        $found = [];

        foreach ($grouped as $name => $index) {
            ksort($index['columns']);

            if (array_values($index['columns']) === ['code']) {
                $found[$index['unique'] ? 'unique' : 'plain'] = $name;
            }
        }

        return $found;
    }

    /**
     * Concurrent syncs could insert the same code twice. The customised row wins, then the oldest.
     */
    protected function deduplicateTemplates(): void
    {
        foreach ($this->duplicateCodes(self::TEMPLATES) as $code) {
            [$keep, $losers] = $this->splitDuplicates(self::TEMPLATES, $code, 'is_custom');

            Db::table(self::TEMPLATES)->whereIn('id', $losers)->delete();

            $this->logRemoval('template', $code, $keep, $losers);
        }
    }

    /**
     * The locked row wins, then the oldest; templates using a removed copy follow the kept one.
     * Query builder, not Layout: this script runs before 9.0.2, while the model already uses the new table name.
     */
    protected function deduplicateLayouts(): void
    {
        foreach ($this->duplicateCodes(self::LAYOUTS) as $code) {
            [$keep, $losers] = $this->splitDuplicates(self::LAYOUTS, $code, 'is_locked');

            Db::table(self::TEMPLATES)->whereIn('layout_id', $losers)->update(['layout_id' => $keep]);

            Db::table(self::LAYOUTS)->whereIn('id', $losers)->delete();

            $this->logRemoval('layout', $code, $keep, $losers);
        }
    }

    /**
     * @return array{0: int, 1: array<int, int>}
     */
    protected function splitDuplicates(string $table, string $code, string $priorityColumn): array
    {
        $keep = (int) Db::table($table)->where('code', $code)->orderByDesc($priorityColumn)->orderBy('id')->value('id');
        $losers = Db::table($table)->where('code', $code)->where('id', '<>', $keep)->pluck('id')->all();

        return [$keep, array_map(intval(...), $losers)];
    }

    /**
     * @param  array<int, int>  $losers
     */
    protected function logRemoval(string $type, string $code, int $keep, array $losers): void
    {
        Log::warning(sprintf(
            'Quendistudio.DynamicPDF removed duplicate %s rows for code "%s". Kept id %d, deleted ids %s.',
            $type,
            $code,
            $keep,
            implode(', ', $losers),
        ));
    }

    /**
     * @return array<int, string>
     */
    protected function duplicateCodes(string $table): array
    {
        return Db::table($table)->groupBy('code')->havingRaw('COUNT(*) > 1')->pluck('code')->all();
    }
}
