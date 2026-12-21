<?php namespace Quendistudio\DynamicPDF\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class AddIsLockedToLayoutsTable extends Migration
{
    public function up(): void
    {
        Schema::table('renatio_dynamicpdf_pdf_layouts', function ($table) {
            $table->boolean('is_locked')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('renatio_dynamicpdf_pdf_layouts', function ($table) {
            $table->dropColumn('is_locked');
        });
    }
}
