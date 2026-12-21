<?php namespace Quendistudio\DynamicPDF\Updates;

use Winter\Storm\Database\Updates\Migration;

class QuendistudioSchemaIdentity extends Migration
{
    public function up(): void
    {
        $schema = new LegacyDynamicPdfSchema();
        $schema->renameTablesToQuendistudio();
        $schema->rewriteStoredStringsToQuendistudio();
    }

    public function down(): void
    {
        $schema = new LegacyDynamicPdfSchema();
        $schema->rewriteStoredStringsToLegacy();
        $schema->renameTablesToLegacy();
    }
}
