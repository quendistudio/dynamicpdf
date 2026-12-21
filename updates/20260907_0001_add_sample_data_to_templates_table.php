<?php namespace Quendistudio\DynamicPDF\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class AddSampleDataToTemplatesTable extends Migration
{
    /**
     * Guarded because the script was on master under the untagged 8.0.4 and 8.0.5 before
     * moving to 9.0.0, so an install that ran it there runs it again.
     */
    public function up(): void
    {
        if (Schema::hasColumn('renatio_dynamicpdf_pdf_templates', 'sample_data')) {
            return;
        }

        Schema::table('renatio_dynamicpdf_pdf_templates', function ($table) {
            $table->text('sample_data')->nullable();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('renatio_dynamicpdf_pdf_templates', 'sample_data')) {
            return;
        }

        Schema::table('renatio_dynamicpdf_pdf_templates', function ($table) {
            $table->dropColumn('sample_data');
        });
    }
}
