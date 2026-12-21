<?php

namespace Quendistudio\DynamicPDF\Traits;

use Illuminate\Support\Facades\App;

/**
 * Winter CMS 1.2 has no Translatable trait unless a Translate plugin is installed.
 * ponytail: translations stay off until RainLab/Winter Translate is present and this trait is swapped.
 */
trait TranslatableFallback
{
    public function shouldTranslate(): bool
    {
        return false;
    }

    public function getLocale()
    {
        return App::getLocale();
    }

    public function setLocale($locale)
    {
        return $this;
    }

    public function getTranslatableDefault()
    {
        return App::getLocale();
    }

    public function hasTranslations($locale = null): bool
    {
        return false;
    }

    public function getTranslatableBaseValue($key)
    {
        return $this->getAttribute($key);
    }

    /**
     * @return array<int, string>
     */
    public function getTranslatableAttributes(): array
    {
        return $this->translatable ?? [];
    }

    /**
     * @return array<int, string>
     */
    public function getTranslatedLocales(): array
    {
        return [];
    }

    public function getTranslation($key, $locale, $fallback = true)
    {
        return $this->getAttribute($key);
    }

    public function setTranslation($key, $locale, $value)
    {
        return $this;
    }

    public function forgetTranslations($key)
    {
        return $this;
    }
}
