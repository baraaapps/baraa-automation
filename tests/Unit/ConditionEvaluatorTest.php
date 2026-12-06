<?php

namespace Tests\Unit;

use App\Services\ConditionEvaluator;
use PHPUnit\Framework\TestCase;

class ConditionEvaluatorTest extends TestCase
{
    protected ConditionEvaluator $evaluator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->evaluator = new ConditionEvaluator;
    }

    public function test_equality_and_inequality(): void
    {
        $context = ['order' => ['status' => 'paid', 'total' => 250]];

        $this->assertTrue($this->evaluator->evaluate(['field' => 'order.status', 'operator' => '==', 'value' => 'paid'], $context));
        $this->assertFalse($this->evaluator->evaluate(['field' => 'order.status', 'operator' => '==', 'value' => 'pending'], $context));
        $this->assertTrue($this->evaluator->evaluate(['field' => 'order.status', 'operator' => '!=', 'value' => 'pending'], $context));
        $this->assertTrue($this->evaluator->evaluate(['field' => 'order.total', 'operator' => '==', 'value' => 250], $context));
        $this->assertTrue($this->evaluator->evaluate(['field' => 'order.total', 'operator' => '==', 'value' => '250'], $context));
    }

    public function test_numeric_comparisons(): void
    {
        $context = ['order' => ['total' => 250]];

        $this->assertTrue($this->evaluator->evaluate(['field' => 'order.total', 'operator' => '>', 'value' => 100], $context));
        $this->assertFalse($this->evaluator->evaluate(['field' => 'order.total', 'operator' => '<', 'value' => 100], $context));
        $this->assertTrue($this->evaluator->evaluate(['field' => 'order.total', 'operator' => '>=', 'value' => 250], $context));
        $this->assertTrue($this->evaluator->evaluate(['field' => 'order.total', 'operator' => '<=', 'value' => 250], $context));
    }

    public function test_string_comparisons(): void
    {
        $context = ['order' => ['status' => 'paid']];

        $this->assertTrue($this->evaluator->evaluate(['field' => 'order.status', 'operator' => '>', 'value' => 'aaa'], $context));
        $this->assertTrue($this->evaluator->evaluate(['field' => 'order.status', 'operator' => '<', 'value' => 'zzz'], $context));
    }

    public function test_contains_is_case_insensitive(): void
    {
        $context = ['customer' => ['name' => 'Ahmed Al-Saud']];

        $this->assertTrue($this->evaluator->evaluate(['field' => 'customer.name', 'operator' => 'contains', 'value' => 'al-saud'], $context));
        $this->assertFalse($this->evaluator->evaluate(['field' => 'customer.name', 'operator' => 'contains', 'value' => 'Khalid'], $context));
    }

    public function test_empty_and_not_empty(): void
    {
        $context = ['a' => '', 'b' => 'x', 'c' => [], 'd' => [1]];

        $this->assertTrue($this->evaluator->evaluate(['field' => 'a', 'operator' => 'empty'], $context));
        $this->assertFalse($this->evaluator->evaluate(['field' => 'b', 'operator' => 'empty'], $context));
        $this->assertTrue($this->evaluator->evaluate(['field' => 'c', 'operator' => 'empty'], $context));
        $this->assertFalse($this->evaluator->evaluate(['field' => 'd', 'operator' => 'empty'], $context));
        $this->assertTrue($this->evaluator->evaluate(['field' => 'b', 'operator' => 'not_empty'], $context));
    }

    public function test_missing_field_resolves_to_null(): void
    {
        $context = ['order' => ['total' => 250]];

        $this->assertTrue($this->evaluator->evaluate(['field' => 'order.missing', 'operator' => '==', 'value' => null], $context));
        $this->assertTrue($this->evaluator->evaluate(['field' => 'order.missing', 'operator' => 'empty'], $context));
        $this->assertFalse($this->evaluator->evaluate(['field' => 'order.missing', 'operator' => 'not_empty'], $context));
        $this->assertFalse($this->evaluator->evaluate(['field' => 'order.missing', 'operator' => '==', 'value' => 'x'], $context));
    }

    public function test_unknown_operator_is_false(): void
    {
        $this->assertFalse($this->evaluator->evaluate(['field' => 'a', 'operator' => '~~~', 'value' => 1], ['a' => 1]));
    }
}
