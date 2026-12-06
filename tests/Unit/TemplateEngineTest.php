<?php

namespace Tests\Unit;

use App\Services\TemplateEngine;
use PHPUnit\Framework\TestCase;

class TemplateEngineTest extends TestCase
{
    protected TemplateEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engine = new TemplateEngine;
    }

    public function test_replaces_top_level_placeholder(): void
    {
        $this->assertSame('Hello Ahmed', $this->engine->render('Hello {{name}}', ['name' => 'Ahmed']));
    }

    public function test_replaces_nested_dot_path(): void
    {
        $this->assertSame(
            'Total: 250',
            $this->engine->render('Total: {{order.total}}', ['order' => ['total' => 250]])
        );
    }

    public function test_missing_variable_renders_empty_string(): void
    {
        $this->assertSame('Hello ', $this->engine->render('Hello {{missing}}', []));
        $this->assertSame('x=', $this->engine->render('x={{order.nope}}', ['order' => ['total' => 1]]));
    }

    public function test_deeply_nested_and_numeric_values(): void
    {
        $context = ['a' => ['b' => ['c' => 'deep']], 'n' => 0];

        $this->assertSame('deep', $this->engine->render('{{a.b.c}}', $context));
        $this->assertSame('0', $this->engine->render('{{n}}', $context));
    }

    public function test_render_array_recurses_into_nested_arrays(): void
    {
        $data = [
            'url' => 'https://example.com/{{order.id}}',
            'headers' => ['X-Total' => '{{order.total}}', 'X-Static' => 'yes'],
            'body' => ['note' => 'Order {{order.id}} for {{customer.name}}'],
            'count' => 3,
        ];

        $rendered = $this->engine->renderArray($data, [
            'order' => ['id' => 42, 'total' => 250],
            'customer' => ['name' => 'Sara'],
        ]);

        $this->assertSame('https://example.com/42', $rendered['url']);
        $this->assertSame('250', $rendered['headers']['X-Total']);
        $this->assertSame('yes', $rendered['headers']['X-Static']);
        $this->assertSame('Order 42 for Sara', $rendered['body']['note']);
        $this->assertSame(3, $rendered['count']);
    }
}
