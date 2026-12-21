<?php

namespace Quendistudio\DynamicPDF\Traits;

use Illuminate\Support\Facades\App;

/**
 * Helpers for Winter.Translate that the behavior does not provide, plus safe fallbacks when translation is inactive.
 *
 * @mixin \Winter\Storm\Database\Model
 */
trait SupportsModelTranslation
{
    public function shouldTranslate(): bool
    {
        if (! class_exists('Winter\Translate\Classes\Translator') || ! class_exists('Winter\Translate\Models\Locale')) {
            return false;
        }

        $translator = call_user_func(['Winter\Translate\Classes\Translator', 'instance']);

        return $this->hasTranslatableBehavior()
            && $translator->isConfigured()
            && call_user_func(['Winter\Translate\Models\Locale', 'isAvailable']);
    }

    public function getTranslatableDefault(): string
    {
        if (class_exists('Winter\Translate\Classes\Translator')) {
            $translator = call_user_func(['Winter\Translate\Classes\Translator', 'instance']);

            if ($translator->isConfigured()) {
                return $translator->getDefaultLocale();
            }
        }

        return (string) App::getLocale();
    }

    /**
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function inDefaultLocale(callable $callback): mixed
    {
        if (! $this->shouldTranslate() || ! $this->methodExists('translateContext')) {
            return $callback();
        }

        $previous = $this->translateContext();
        $this->translateContext($this->getTranslatableDefault());

        try {
            return $callback();
        } finally {
            $this->translateContext($previous);
        }
    }

    public function getTranslatableBaseValue(string $key): mixed
    {
        if (! $this->shouldTranslate() || ! $this->methodExists('getAttributeTranslated')) {
            return $this->getAttribute($key);
        }

        $default = $this->getTranslatableDefault();

        if ($this->methodExists('setTranslatableUseFallback')) {
            $this->setTranslatableUseFallback(false);
        }

        try {
            return $this->getAttributeTranslated($key, $default);
        } finally {
            if ($this->methodExists('setTranslatableUseFallback')) {
                $this->setTranslatableUseFallback(true);
            }
        }
    }

    public function forgetTranslations(string $attribute): void
    {
        if (! $this->shouldTranslate() || ! $this->methodExists('setAttributeTranslated')) {
            return;
        }

        $default = $this->getTranslatableDefault();

        foreach ($this->getTranslatedLocales() as $locale) {
            if ($locale === $default) {
                continue;
            }

            if ($this->methodExists('hasTranslation') && $this->hasTranslation($attribute, $locale)) {
                $this->setAttributeTranslated($attribute, null, $locale);
            }
        }
    }

    /**
     * @return array<int, string>
     */
    public function getTranslatedLocales(): array
    {
        if (! $this->shouldTranslate()) {
            return [];
        }

        return $this->translations()->pluck('locale')->unique()->values()->all();
    }

    protected function hasTranslatableBehavior(): bool
    {
        return $this->isClassExtendedWith('Winter.Translate.Behaviors.TranslatableModel');
    }

    /**
     * @param  \Winter\Storm\Database\Model  $copy
     */
    protected function copyModelTranslationsTo($copy): void
    {
        if (! $this->shouldTranslate() || ! $this->methodExists('setAttributeTranslated')) {
            return;
        }

        $default = $this->getTranslatableDefault();
        $attributes = $this->methodExists('getTranslatableAttributes')
            ? $this->getTranslatableAttributes()
            : ($this->translatable ?? []);

        foreach ($this->getTranslatedLocales() as $locale) {
            if ($locale === $default) {
                continue;
            }

            foreach ($attributes as $attribute) {
                if ($this->methodExists('hasTranslation') && ! $this->hasTranslation($attribute, $locale)) {
                    continue;
                }

                if ($this->methodExists('setTranslatableUseFallback')) {
                    $this->setTranslatableUseFallback(false);
                }

                $value = $this->getAttributeTranslated($attribute, $locale);

                if ($this->methodExists('setTranslatableUseFallback')) {
                    $this->setTranslatableUseFallback(true);
                }

                $copy->setAttributeTranslated($attribute, $value, $locale);
            }
        }

        $copy->save();
    }
}