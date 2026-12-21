<?php

/**
 * Pest 1 has no describe() and allows only one beforeEach/afterEach per file.
 * These wrappers restore Pest 2 scoping so the existing suite can run on PHPUnit 9.
 */

error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

$GLOBALS['_dynamicpdf_pest'] = [
    'stack' => [],
    'fileBefore' => [],
    'fileAfter' => [],
];

function dynamicPdfPestCallerFile(): string
{
    $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2);

    return $trace[1]['file'] ?? $trace[0]['file'];
}

function dynamicPdfPestCurrentHooks(string $filename): array
{
    $before = $GLOBALS['_dynamicpdf_pest']['fileBefore'][$filename] ?? [];
    $after = $GLOBALS['_dynamicpdf_pest']['fileAfter'][$filename] ?? [];

    foreach ($GLOBALS['_dynamicpdf_pest']['stack'] as $frame) {
        $before = array_merge($before, $frame['before']);
        $after = array_merge($frame['after'], $after);
    }

    return [$before, $after];
}

function dynamicPdfPestWrap(?Closure $closure): ?Closure
{
    if (! $closure instanceof Closure) {
        return $closure;
    }

    [$before, $after] = dynamicPdfPestCurrentHooks(dynamicPdfPestCallerFile());
    $arity = (new \ReflectionFunction($closure))->getNumberOfParameters();

    $run = function (array $arguments) use ($closure, $before, $after) {
        foreach ($before as $hook) {
            $hook->call($this);
        }

        try {
            return $closure->call($this, ...$arguments);
        } finally {
            foreach ($after as $hook) {
                $hook->call($this);
            }
        }
    };

    return match ($arity) {
        0 => function () use ($run) {
            return $run->call($this, []);
        },
        1 => function ($a) use ($run) {
            return $run->call($this, [$a]);
        },
        2 => function ($a, $b) use ($run) {
            return $run->call($this, [$a, $b]);
        },
        3 => function ($a, $b, $c) use ($run) {
            return $run->call($this, [$a, $b, $c]);
        },
        4 => function ($a, $b, $c, $d) use ($run) {
            return $run->call($this, [$a, $b, $c, $d]);
        },
        default => throw new \RuntimeException("Pest compat supports at most 4 test arguments, got {$arity}."),
    };
}

function describe(string $description, Closure $tests): void
{
    $GLOBALS['_dynamicpdf_pest']['stack'][] = ['before' => [], 'after' => []];

    try {
        $tests();
    } finally {
        array_pop($GLOBALS['_dynamicpdf_pest']['stack']);
    }
}

function beforeEach(Closure $closure): void
{
    $filename = dynamicPdfPestCallerFile();
    $depth = count($GLOBALS['_dynamicpdf_pest']['stack']);

    if ($depth === 0) {
        $GLOBALS['_dynamicpdf_pest']['fileBefore'][$filename][] = $closure;

        return;
    }

    $GLOBALS['_dynamicpdf_pest']['stack'][$depth - 1]['before'][] = $closure;
}

function afterEach(Closure $closure): void
{
    $filename = dynamicPdfPestCallerFile();
    $depth = count($GLOBALS['_dynamicpdf_pest']['stack']);

    if ($depth === 0) {
        array_unshift($GLOBALS['_dynamicpdf_pest']['fileAfter'][$filename], $closure);

        return;
    }

    array_unshift($GLOBALS['_dynamicpdf_pest']['stack'][$depth - 1]['after'], $closure);
}

function it(string $description, ?Closure $closure = null): Pest\PendingObjects\TestCall
{
    return test('it ' . $description, dynamicPdfPestWrap($closure));
}
