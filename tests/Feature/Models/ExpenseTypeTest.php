<?php

namespace Tests\Feature\Models;

use App\Models\ExpenseType;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ExpenseTypeTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function codes(): array
    {
        return [
            'fuel' => ['fuel', 'fuel'],
            'lodging' => ['lodging', 'bed-double'],
            'taxi' => ['taxi', 'car-taxi-front'],
            'unknown code' => ['new_concept', 'receipt'],
        ];
    }

    #[DataProvider('codes')]
    public function test_icon_is_a_lucide_icon_that_renders(string $code, string $icon): void
    {
        $expenseType = new ExpenseType(['code' => $code]);

        $this->assertSame($icon, $expenseType->icon());
        $this->assertStringContainsString('<svg', Blade::render(
            '<x-dynamic-component :component="$component" />',
            ['component' => 'lucide-'.$expenseType->icon()],
        ));
    }
}
