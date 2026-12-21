<?php namespace Quendistudio\DynamicPDF\Updates;

use Db;
use Schema;
use Winter\Storm\Database\Updates\Migration;

class ReplaceIsLockedWithIsCustomOnLayouts extends Migration
{
    protected const LAYOUTS = 'renatio_dynamicpdf_pdf_layouts';

    public function up(): void
    {
        $this->invertColumn('is_locked', 'is_custom');
    }

    public function down(): void
    {
        $this->invertColumn('is_custom', 'is_locked');
    }

    protected function invertColumn(string $from, string $to): void
    {
        if (! Schema::hasColumn(self::LAYOUTS, $to)) {
            Schema::table(self::LAYOUTS, function ($table) use ($to) {
                $table->boolean($to)->default(false);
            });
        }

        if (! Schema::hasColumn(self::LAYOUTS, $from)) {
            return;
        }

        Db::table(self::LAYOUTS)->where($from, true)->update([$to => false]);
        Db::table(self::LAYOUTS)->where($from, false)->update([$to => true]);

        Schema::table(self::LAYOUTS, function ($table) use ($from) {
            $table->dropColumn($from);
        });
    }
}
