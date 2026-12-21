<?php namespace Quendistudio\DynamicPDF\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class CreateLayoutsTable extends Migration
{
    public function up(): void
    {
        Schema::create('renatio_dynamicpdf_pdf_layouts', function ($table) {
            $table->increments('id');
            $table->string('code')->index();
            $table->string('name');
            $table->text('content_html')->nullable();
            $table->text('content_css')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('renatio_dynamicpdf_pdf_layouts');
    }
}
