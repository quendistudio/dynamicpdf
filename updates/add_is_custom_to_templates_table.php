<?php namespace Quendistudio\DynamicPDF\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class AddIsCustomToTemplatesTable extends Migration
{
    public function up(): void
    {
        Schema::table('renatio_dynamicpdf_pdf_templates', function ($table) {
            $table->boolean('is_custom')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('renatio_dynamicpdf_pdf_templates', function ($table) {
            $table->dropColumn('is_custom');
        });
    }
}
