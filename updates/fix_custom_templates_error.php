<?php namespace Quendistudio\DynamicPDF\Updates;

use Db;
use Winter\Storm\Database\Updates\Migration;

class FixCustomTemplatesError extends Migration
{
    public function up(): void
    {
        Db::table('renatio_dynamicpdf_pdf_templates')
            ->update(['is_custom' => 1]);
    }

    public function down(): void
    {
        //
    }
}
