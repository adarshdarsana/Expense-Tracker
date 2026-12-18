<?php

namespace Tests\Unit;

use App\Support\Currency;
use PHPUnit\Framework\TestCase;

class CurrencyTest extends TestCase
{
    public function test_formats_inr_with_indian_number_grouping(): void
    {
        $this->assertSame('₹0.00', Currency::formatInr(0));
        $this->assertSame('₹999.50', Currency::formatInr(999.5));
        $this->assertSame('₹1,234.56', Currency::formatInr(1234.56));
        $this->assertSame('₹1,23,456.78', Currency::formatInr('123456.78'));
        $this->assertSame('₹1,23,45,678.90', Currency::formatInr('12345678.90'));
        $this->assertSame('-₹45,000.50', Currency::formatInr(-45000.5));
        $this->assertSame('1,23,456.00', Currency::formatInr(123456, false));
    }
}
