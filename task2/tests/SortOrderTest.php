<?php

declare(strict_types=1);

namespace App\Tests;

use App\SortOrder;
use PHPUnit\Framework\TestCase;

class SortOrderTest extends TestCase
{
    public function test_values_returns_asc_and_desc(): void
    {
        $this->assertSame(['asc', 'desc'], SortOrder::values());
    }

    public function test_values_contains_exactly_two_entries(): void
    {
        $this->assertCount(2, SortOrder::values());
    }

    public function test_asc_case_value_is_asc_string(): void
    {
        $this->assertSame('asc', SortOrder::Asc->value);
    }

    public function test_desc_case_value_is_desc_string(): void
    {
        $this->assertSame('desc', SortOrder::Desc->value);
    }

    public function test_from_asc_string_returns_asc_case(): void
    {
        $this->assertSame(SortOrder::Asc, SortOrder::from('asc'));
    }

    public function test_from_desc_string_returns_desc_case(): void
    {
        $this->assertSame(SortOrder::Desc, SortOrder::from('desc'));
    }

    public function test_values_can_be_used_for_in_array_validation(): void
    {
        $this->assertTrue(in_array('asc', SortOrder::values(), true));
        $this->assertTrue(in_array('desc', SortOrder::values(), true));
        $this->assertFalse(in_array('ASC', SortOrder::values(), true));
        $this->assertFalse(in_array('random', SortOrder::values(), true));
    }
}
