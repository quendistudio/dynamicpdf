<?php

use Illuminate\Support\Arr;
use Winter\Storm\Support\Facades\Yaml;

describe('Code editor fields', function () {
    it('only use languages built into the Winter Monaco bundle', function (string $model) {
        $config = Yaml::parseFile(plugins_path("quendistudio/dynamicpdf/models/{$model}/fields.yaml"));
        $mix = file_get_contents(base_path('modules/backend/formwidgets/codeeditor/assets/winter.mix.js'));
        preg_match('/languages:\s*\[([^]]*)\]/', $mix, $languages);

        $modes = collect(Arr::only($config, ['fields', 'tabs', 'secondaryTabs']))
            ->flatMap(fn (array $section) => $section['fields'] ?? $section)
            ->where('type', 'codeeditor')
            ->pluck('language');

        expect($modes)->not->toBeEmpty();
        foreach ($modes as $language) {
            expect($languages[1])->toContain("'{$language}'");
        }
    })->with([['template'], ['layout']]);
});
