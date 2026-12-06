<?php

namespace App\Services;

/**
 * Evaluates condition nodes: {field, operator, value}.
 * The field is a dot path resolved from the run context.
 * Missing field resolves to null (== null is true, empty is true).
 * Pure and unit-testable.
 */
class ConditionEvaluator
{
    public function __construct(protected TemplateEngine $templates = new TemplateEngine)
    {
    }

    public function evaluate(array $condition, array $context): bool
    {
        $field = $condition['field'] ?? '';
        $operator = strtolower((string) ($condition['operator'] ?? '=='));
        $expected = $condition['value'] ?? null;

        $actual = $field === '' ? null : $this->templates->resolve($field, $context);

        return match ($operator) {
            '==' => $this->equals($actual, $expected),
            '!=' => ! $this->equals($actual, $expected),
            '>' => $this->compare($actual, $expected) > 0,
            '<' => $this->compare($actual, $expected) < 0,
            '>=' => $this->compare($actual, $expected) >= 0,
            '<=' => $this->compare($actual, $expected) <= 0,
            'contains' => $this->contains($actual, $expected),
            'empty' => $this->isEmpty($actual),
            'not_empty' => ! $this->isEmpty($actual),
            default => false,
        };
    }

    /** Loose equality: numeric when both sides numeric, otherwise string comparison. */
    protected function equals(mixed $actual, mixed $expected): bool
    {
        if ($actual === null && $expected === null) {
            return true;
        }

        if (is_numeric($actual) && is_numeric($expected)) {
            return (float) $actual == (float) $expected;
        }

        return (string) $actual === (string) $expected;
    }

    /**
     * Numeric comparison when both sides numeric, otherwise string comparison.
     * Returns -1, 0 or 1. Null compares as less than any non-null value.
     */
    protected function compare(mixed $actual, mixed $expected): int
    {
        if ($actual === null && $expected === null) {
            return 0;
        }

        if ($actual === null) {
            return -1;
        }

        if ($expected === null) {
            return 1;
        }

        if (is_numeric($actual) && is_numeric($expected)) {
            return (float) $actual <=> (float) $expected;
        }

        return strcmp((string) $actual, (string) $expected);
    }

    protected function contains(mixed $actual, mixed $expected): bool
    {
        if ($actual === null || $expected === null) {
            return false;
        }

        return str_contains(mb_strtolower((string) $actual), mb_strtolower((string) $expected));
    }

    protected function isEmpty(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }

        if (is_string($value)) {
            return trim($value) === '';
        }

        if (is_array($value)) {
            return count($value) === 0;
        }

        return $value === false || $value === 0 || $value === 0.0;
    }
}
