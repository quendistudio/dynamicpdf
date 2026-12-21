<?php

namespace Quendistudio\DynamicPDF\Classes;

use Quendistudio\DynamicPDF\Models\Layout;
use Quendistudio\DynamicPDF\Models\Template;

class LocaleScope
{
    public function __construct(protected ?string $locale)
    {
        if ($this->locale === '') {
            $this->locale = null;
        }
    }

    /**
     * @param  array<int, Template|Layout|null>  $models
     * @param  array<string, mixed>  $data
     * @param  callable(array<string, mixed>): string  $render
     */
    public function render(array $models, array $data, callable $render): string
    {
        foreach ($models as $model) {
            $this->applyTranslateContext($model);
        }

        $data = array_merge(['locale' => $this->locale ?? app()->getLocale()], $data);

        if ($this->locale === null) {
            return $render($data);
        }

        $previous = app()->getLocale();
        app()->setLocale($this->locale);

        try {
            return $render($data);
        } finally {
            app()->setLocale($previous);
        }
    }

    protected function applyTranslateContext(Template|Layout|null $model): void
    {
        if ($this->locale === null || $model === null || ! $model->exists || ! $model->shouldTranslate() || ! $model->methodExists('translateContext')) {
            return;
        }

        $attributes = $model->methodExists('getTranslatableAttributes')
            ? $model->getTranslatableAttributes()
            : ($model->translatable ?? []);

        foreach (self::localeKeyChain($this->locale) as $localeKey) {
            foreach ($attributes as $attribute) {
                if ($model->hasTranslation($attribute, $localeKey)) {
                    $model->translateContext($localeKey);

                    return;
                }
            }
        }

        $model->translateContext($this->locale);
    }

    /**
     * @return array<int, string>
     */
    public static function localeKeyChain(string $locale): array
    {
        $keys = [$locale];

        if (str_contains($locale, '-')) {
            $keys[] = explode('-', $locale, 2)[0];
        } elseif (str_contains($locale, '_')) {
            $keys[] = explode('_', $locale, 2)[0];
        }

        return array_values(array_unique($keys));
    }
}