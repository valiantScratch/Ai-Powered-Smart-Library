<?php

namespace App\Services;

/**
 * Implements the graduated (bracketed) late-fee formula from the business
 * rules: 1-3 days late = 5 Tk/day, 4-10 days late = 10 Tk/day, 11+ days
 * late = 20 Tk/day. "Graduated" means each bracket's rate only applies to
 * the days that fall within it (like a tax bracket), so the fine is a
 * running total across brackets rather than "look up the current bracket
 * and multiply the whole count by that one rate" (which would create a
 * harsh jump right as a loan crosses a threshold).
 *
 * Example: 12 days late = (3 days x 5) + (7 days x 10) + (2 days x 20)
 *                        = 15 + 70 + 40 = 125 Tk.
 */
class FineCalculator
{
    private const TIER_1_DAYS = 3;   // days 1-3
    private const TIER_2_DAYS = 10;  // days 4-10 (7 more days after tier 1)

    private const TIER_1_RATE = 5;   // Tk/day
    private const TIER_2_RATE = 10;  // Tk/day
    private const TIER_3_RATE = 20;  // Tk/day, day 11 onward

    public function calculate(int $daysLate): float
    {
        if ($daysLate <= 0) {
            return 0.0;
        }

        $tier1Days = min($daysLate, self::TIER_1_DAYS);
        $tier2Days = max(0, min($daysLate, self::TIER_2_DAYS) - self::TIER_1_DAYS);
        $tier3Days = max(0, $daysLate - self::TIER_2_DAYS);

        return ($tier1Days * self::TIER_1_RATE)
            + ($tier2Days * self::TIER_2_RATE)
            + ($tier3Days * self::TIER_3_RATE);
    }
}
