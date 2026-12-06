<?php

namespace App\Services;

/**
 * Template engine — replaces {{dot.path}} placeholders with values
 * resolved from a context array. Missing variables render as "".
 * Pure and unit-testable (no framework dependencies).
 */
class TemplateEngine
{
    public function render(string $template, array $context): string
    {
        return preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_.]+)\s*\}\}/',
            function (array $matches) use ($context): string {
                $value = $this->resolve($matches[1], $context);

                if ($value === null) {
                    return '';
                }

                if (is_array($value) || is_object($value)) {
                    return json_encode($value, JSON_UNESCAPED_UNICODE) ?: '';
                }

                if (is_bool($value)) {
                    return $value ? 'true' : 'false';
                }

                return (string) $value;
            },
            $template
        );
    }

    /** Recursively render every string inside an array (headers, JSON bodies). */
    public function renderArray(array $data, array $context): array
    {
        $out = [];

        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $out[$key] = $this->render($value, $context);
            } elseif (is_array($value)) {
                $out[$key] = $this->renderArray($value, $context);
            } else {
                $out[$key] = $value;
            }
        }

        return $out;
    }

    /** Resolve a dot path (e.g. order.total) from a nested array. Returns null when missing. */
    public function resolve(string $path, array $context): mixed
    {
        $parts = explode('.', $path);
        $current = $context;

        foreach ($parts as $part) {
            if (is_array($current) && array_key_exists($part, $current)) {
                $current = $current[$part];
            } else {
                return null;
            }
        }

        return $current;
    }
}
