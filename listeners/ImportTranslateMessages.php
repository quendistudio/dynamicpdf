<?php

namespace Quendistudio\DynamicPDF\Listeners;

use Quendistudio\DynamicPDF\Models\Layout;
use Quendistudio\DynamicPDF\Models\Template;
use Winter\Translate\Classes\ThemeScanner;

class ImportTranslateMessages
{
    public function handle(ThemeScanner $scanner): void
    {
        $messages = [];

        foreach (Layout::all() as $layout) {
            $messages = [...$messages, ...$this->messagesForModel($scanner, $layout)];
        }

        foreach (Template::all() as $template) {
            $messages = [...$messages, ...$this->messagesForModel($scanner, $template)];
        }

        $scanner->importMessages(array_values(array_unique($messages)));
    }

    /**
     * @return array<int, string>
     */
    protected function messagesForModel(ThemeScanner $scanner, Layout|Template $model): array
    {
        $messages = $scanner->parseContent((string) $model->getAttribute('content_html'));

        if (! $model->shouldTranslate() || ! $model->methodExists('getAttributeTranslated')) {
            return $messages;
        }

        $attributes = $model->methodExists('getTranslatableAttributes')
            ? $model->getTranslatableAttributes()
            : ($model->translatable ?? []);

        if (! in_array('content_html', $attributes, true)) {
            return $messages;
        }

        $default = $model->getTranslatableDefault();
        $previous = $model->methodExists('translateContext') ? $model->translateContext() : null;

        foreach (array_diff($model->getTranslatedLocales(), [$default]) as $locale) {
            if ($model->methodExists('setTranslatableUseFallback')) {
                $model->setTranslatableUseFallback(false);
            }

            $content = (string) $model->getAttributeTranslated('content_html', $locale);

            if ($model->methodExists('setTranslatableUseFallback')) {
                $model->setTranslatableUseFallback(true);
            }

            if ($content !== '') {
                $messages = [...$messages, ...$scanner->parseContent($content)];
            }
        }

        if ($previous !== null && $model->methodExists('translateContext')) {
            $model->translateContext($previous);
        }

        return $messages;
    }
}