<?php

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Mockery\MockInterface;
use Winter\Translate\Classes\ThemeScanner;

/**
 * @param  array<int, string>  $expected
 * @param  array<int, string>  $unexpected
 */
function expectImportedMessages(array $expected, array $unexpected = []): MockInterface
{
    $scanner = Mockery::mock(ThemeScanner::class)->makePartial();
    $scanner->shouldReceive('importMessages')->once()->with(Mockery::on(function (array $messages) use ($expected, $unexpected): bool {
        expect($messages)->toContain(...$expected);

        foreach ($unexpected as $message) {
            expect($messages)->not->toContain($message);
        }

        return true;
    }));

    return $scanner;
}

describe('Winter.Translate theme scan', function () {
    beforeEach(function () {
        if (! class_exists(ThemeScanner::class)) {
            $this->markTestSkipped('Winter.Translate is not installed');
        }
    });

    afterEach(function () {
        if (isset($this->views)) {
            File::deleteDirectory($this->views);
        }
    });

    it('imports the messages of layouts, custom templates and the current view of view-driven templates', function () {
        $this->views = $this->registerViewTemplates('scanviews', ['a' => "title = \"A\"\n==\n<p>{{ 'From view'|_ }}</p>"]);
        $this->createTemplate(['code' => 'scanviews::pdf.a', 'is_custom' => false, 'content_html' => "<p>{{ 'Stale column'|_ }}</p>"]);
        $this->createTemplate(['content_html' => "<p>{{ 'Custom template'|_ }}</p>"]);
        $this->createLayout(['content_html' => "<footer>{{ 'Layout footer'|_ }}</footer>{{ content_html }}"]);

        Event::fire('winter.translate.themeScanner.afterScan', [expectImportedMessages(['From view', 'Custom template', 'Layout footer'], ['Stale column'])]);
    });

    it('imports layouts and templates in each stored translation locale', function () {
        $this->enableTranslation('de');

        $layout = $this->createLayout(['content_html' => "<footer>{{ 'Layout EN'|_ }}</footer>{{ content_html }}"]);
        $this->setTranslatedAttribute($layout, 'content_html', 'de', "<footer>{{ 'Layout DE'|_ }}</footer>{{ content_html }}");

        $template = $this->createTemplate(['content_html' => "<p>{{ 'Template EN'|_ }}</p>"]);
        $this->setTranslatedAttribute($template, 'content_html', 'de', "<p>{{ 'Template DE'|_ }}</p>");

        $scanner = expectImportedMessages(['Layout DE', 'Template DE']);

        $this->withTranslateLocale('de', fn () => Event::fire('winter.translate.themeScanner.afterScan', [$scanner]));
    });
});