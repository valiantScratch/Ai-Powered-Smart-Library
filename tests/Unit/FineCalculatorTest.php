<?php

namespace Tests\Unit;

use App\Services\FineCalculator;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the graduated (bracketed) late-fee formula from the business
 * rules against the worked examples from the project plan.
 */
class FineCalculatorTest extends TestCase
{
    private FineCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new FineCalculator;
    }

    public function test_no_fine_when_not_late(): void
    {
        $this->assertSame(0.0, $this->calculator->calculate(0));
    }

    public function test_tier_one_rate_for_days_one_to_three(): void
    {
        $this->assertSame(5.0, $this->calculator->calculate(1));
        $this->assertSame(10.0, $this->calculator->calculate(2));
        $this->assertSame(15.0, $this->calculator->calculate(3));
    }

    public function test_tier_two_rate_kicks_in_from_day_four(): void
    {
        // 3 days at 5 Tk + 2 days at 10 Tk = 15 + 20 = 35
        $this->assertSame(35.0, $this->calculator->calculate(5));
    }

    public function test_tier_two_rate_up_to_day_ten(): void
    {
        // 3 days at 5 Tk + 7 days at 10 Tk = 15 + 70 = 85
        $this->assertSame(85.0, $this->calculator->calculate(10));
    }

    public function test_tier_three_rate_from_day_eleven(): void
    {
        // 3 days at 5 Tk + 7 days at 10 Tk + 2 days at 20 Tk = 15 + 70 + 40 = 125
        $this->assertSame(125.0, $this->calculator->calculate(12));
    }
}
