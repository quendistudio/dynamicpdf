<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Quendistudio\DynamicPDF\Updates\LegacyDynamicPdfSchema;

describe('quendistudio_schema_identity', function () {
    afterEach(function () {
        dynamicPdfUpdate('20261221_0001_quendistudio_schema_identity.php')->up();
    });

    it('renames legacy layout tables and rewrites stored asset paths', function () {
        $legacyLayouts = array_key_first(LegacyDynamicPdfSchema::TABLE_MAP);

        Schema::rename('quendistudio_dynamicpdf_pdf_layouts', $legacyLayouts);

        $layoutId = DB::table($legacyLayouts)->insertGetId([
            'code' => 'identity.test::pdf.layouts.legacy',
            'name' => 'Legacy layout',
            'content_html' => '<img src="' . LegacyDynamicPdfSchema::LEGACY_ASSET_PATH_PREFIX . 'logo.png" alt="x">',
            'content_css' => null,
            'is_custom' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = dynamicPdfUpdate('20261221_0001_quendistudio_schema_identity.php');
        $migration->up();

        expect(Schema::hasTable('quendistudio_dynamicpdf_pdf_layouts'))->toBeTrue()
            ->and(Schema::hasTable($legacyLayouts))->toBeFalse()
            ->and(DB::table('quendistudio_dynamicpdf_pdf_layouts')->where('id', $layoutId)->value('content_html'))
            ->toBe('<img src="' . LegacyDynamicPdfSchema::QUENDISTUDIO_ASSET_PATH_PREFIX . 'logo.png" alt="x">');
    });

    it('rewrites json-escaped asset paths stored in revisions', function () {
        $legacyRevisions = 'renatio_dynamicpdf_revisions';

        Schema::rename('quendistudio_dynamicpdf_revisions', $legacyRevisions);

        $payload = json_encode([
            'content_html' => "url({{ '" . LegacyDynamicPdfSchema::LEGACY_ASSET_PATH_PREFIX . "fonts/OpenSans-Regular.ttf'|app }})",
        ]);

        $revisionId = DB::table($legacyRevisions)->insertGetId([
            'revisionable_type' => 'x',
            'revisionable_id' => 1,
            'data' => $payload,
            'created_at' => now(),
        ]);

        $migration = dynamicPdfUpdate('20261221_0001_quendistudio_schema_identity.php');
        $migration->up();

        expect(DB::table('quendistudio_dynamicpdf_revisions')->where('id', $revisionId)->value('data'))
            ->toBe(json_encode([
                'content_html' => "url({{ '" . LegacyDynamicPdfSchema::QUENDISTUDIO_ASSET_PATH_PREFIX . "fonts/OpenSans-Regular.ttf'|app }})",
            ]));
    });
});
