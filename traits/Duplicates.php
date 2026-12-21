<?php

namespace Quendistudio\DynamicPDF\Traits;

use Illuminate\Database\QueryException;
use Quendistudio\DynamicPDF\Models\Layout;
use Quendistudio\DynamicPDF\Models\Template;
use System\Models\File;

trait Duplicates
{
    public function duplicate(): static
    {
        $copy = $this->replicate();
        $copy->code = $this->uniqueCopyCode((string) $this->code);
        $copy->{$this->labelAttribute()} = $this->{$this->labelAttribute()} . ' ' . trans('quendistudio.dynamicpdf::lang.templates.copy_suffix');
        $copy->markAsCustomised();

        try {
            $copy->save();
        } catch (QueryException $e) {
            if ((string) $e->getCode() !== '23000' || (! str_contains($e->getMessage(), 'UNIQUE') && ! str_contains($e->getMessage(), 'Duplicate'))) {
                throw $e;
            }

            $copy->code = $this->uniqueCopyCode((string) $this->code);
            $copy->save();
        }

        $this->duplicateAttachmentsTo($copy);

        if ($this instanceof Template || $this instanceof Layout) {
            $this->copyModelTranslationsTo($copy);
        }

        return $copy;
    }

    abstract public function labelAttribute(): string;

    abstract public function markAsCustomised(): void;

    protected function uniqueCopyCode(string $code): string
    {
        $code = (string) preg_replace('#[^\w.:/-]#', '_', $code);
        $candidate = $code . '_copy';

        for ($i = 2; static::whereCode($candidate)->exists(); $i++) {
            $candidate = "{$code}_copy{$i}";
        }

        return $candidate;
    }

    /**
     * @param  Template|Layout  $copy
     */
    protected function duplicateAttachmentsTo($copy): void
    {
        if (! $this instanceof Layout) {
            return;
        }

        $image = $this->background_img()->getQuery()->first();

        if ($image instanceof File) {
            $copy->background_img()->add($image->replicate());
        }
    }
}