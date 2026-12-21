<?php namespace Quendistudio\DynamicPDF\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class WidenContentColumns extends Migration
{
    public function up(): void
    {
        Schema::table('renatio_dynamicpdf_pdf_templates', function ($table) {
            $table->mediumText('description')->nullable()->change();
            $table->mediumText('content_html')->nullable()->change();
            $table->mediumText('sample_data')->nullable()->change();
        });

        Schema::table('renatio_dynamicpdf_pdf_layouts', function ($table) {
            $table->mediumText('content_html')->nullable()->change();
            $table->mediumText('content_css')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('renatio_dynamicpdf_pdf_templates', function ($table) {
            $table->text('description')->nullable()->change();
            $table->text('content_html')->nullable()->change();
            $table->text('sample_data')->nullable()->change();
        });

        Schema::table('renatio_dynamicpdf_pdf_layouts', function ($table) {
            $table->text('content_html')->nullable()->change();
            $table->text('content_css')->nullable()->change();
        });
    }
}
