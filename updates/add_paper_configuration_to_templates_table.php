<?php namespace Quendistudio\DynamicPDF\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class AddPaperConfigurationToTemplatesTable extends Migration
{
    public function up(): void
    {
        Schema::table('renatio_dynamicpdf_pdf_templates', function ($table) {
            $table->string('size')->nullable();
            $table->string('orientation')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('renatio_dynamicpdf_pdf_templates', function ($table) {
            $table->dropColumn(['size', 'orientation']);
        });
    }
}
