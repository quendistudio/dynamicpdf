<?php namespace Quendistudio\DynamicPDF\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class CreateTemplatesTable extends Migration
{
    public function up(): void
    {
        Schema::create('renatio_dynamicpdf_pdf_templates', function ($table) {
            $table->increments('id');
            $table->unsignedInteger('layout_id')->index()->nullable();
            $table->string('code')->index();
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('content_html')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('renatio_dynamicpdf_pdf_templates');
    }
}
