<?php

namespace Quendistudio\DynamicPDF\Traits;

use Quendistudio\DynamicPDF\Classes\TwigRenderer;
use Twig\Error\Error as TwigError;

/**
 * @mixin \Winter\Storm\Database\Model
 */
trait ValidatesContent
{
    public const CODE_FORMAT = 'regex:#^[\w.:/-]+$#';

    protected bool $validatingForcedSave = false;

    public function saveFromView(): bool
    {
        $this->validatingForcedSave = true;
        try {
            return $this->forceSave();
        } finally {
            $this->validatingForcedSave = false;
        }
    }

    /**
     * A code stored before the format rule existed is exempt: the form offers the field only on
     * create, so rejecting it later would block every edit of that row.
     */
    protected function exemptStoredCodeFromFormat(): void
    {
        if ($this->exists && ! $this->isDirty('code')) {
            $codeRules = $this->rules['code'] ?? [];

            if (! is_array($codeRules)) {
                $codeRules = explode('|', (string) $codeRules);
            }

            $this->rules['code'] = array_values(array_filter(
                $codeRules,
                fn ($rule): bool => $rule !== 'regex' && ! (is_string($rule) && str_starts_with($rule, 'regex:')),
            ));
        }
    }

    /**
     * Storm runs beforeValidate even on forceSave() when syncing trusted view files.
     *
     * @return array<string, string>
     */
    protected function twigSyntaxErrors(): array
    {
        if ($this->validatingForcedSave || ! $this->content_html || ! $this->isDirty('content_html')) {
            return [];
        }

        try {
            (new TwigRenderer)->checkSyntax($this->content_html, (string) $this->code);
        } catch (TwigError $e) {
            return ['content_html' => trans('quendistudio.dynamicpdf::lang.templates.twig_invalid', [
                'line' => $e->getTemplateLine(),
                'message' => $e->getRawMessage(),
            ])];
        }

        return [];
    }
}
