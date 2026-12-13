<?php

namespace Tests\Unit;

use App\Models\Customer;
use PHPUnit\Framework\TestCase;

class CustomerFormatTest extends TestCase
{
    public function test_format_uptime_adds_spaces(): void
    {
        $this->assertSame('3h 26m 39s', Customer::formatUptime('3h26m39s'));
        $this->assertSame('1d 9h 31m 9s', Customer::formatUptime('1d9h31m9s'));
        $this->assertSame('45m', Customer::formatUptime('45m'));
        $this->assertSame('30s', Customer::formatUptime('30s'));
        $this->assertSame('2w 1d 3h', Customer::formatUptime('2w1d3h'));
        $this->assertNull(Customer::formatUptime(null));
        $this->assertNull(Customer::formatUptime(''));
    }
}
