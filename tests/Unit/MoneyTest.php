<?php

namespace Tests\Unit;

use App\Domain\Pricing\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_it_adds_and_multiplies_in_cents(): void
    {
        $m = Money::fromUnits(1400)->multiply(3)->add(Money::mad(50));
        $this->assertSame(420050, $m->cents);
    }

    public function test_it_formats_like_the_theme(): void
    {
        $this->assertSame("2\u{202F}600 MAD", Money::fromUnits(2600)->format());
        $this->assertSame("1\u{202F}400,50 MAD", Money::mad(140050)->format());
    }

    public function test_negative_amount_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::mad(-1);
    }

    public function test_multiplying_by_a_negative_factor_is_rejected_even_for_zero(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::mad(0)->multiply(-1);
    }

    public function test_currencies_cannot_be_mixed(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::mad(100)->add(new Money(100, 'EUR'));
    }
}
