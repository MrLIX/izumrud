<?php

namespace Tests\Unit;

use App\Support\Phone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneTest extends TestCase
{
    public static function numbers(): array
    {
        return [
            ['+998 90 143 47 74', '+998901434774'],
            ['998901434774', '+998901434774'],
            ['90 143 47 74', '+998901434774'],
            ['(90) 143-47-74', '+998901434774'],
            ['0090 1434774', '+901434774'],
            ['+7 916 123 45 67', '+79161234567'],
            ['+44 20 7946 0958', '+442079460958'],
            ['12345', null],
            ['+998 00 143 47 74', null],
            ['abc', null],
            ['', null],
        ];
    }

    #[DataProvider('numbers')]
    public function test_normalize(string $input, ?string $expected): void
    {
        $this->assertSame($expected, Phone::normalize($input));
    }

    public function test_mask_and_format(): void
    {
        $this->assertSame('+998 90 *** ** 74', Phone::mask('+998901434774'));
        $this->assertSame('+998 90 143 47 74', Phone::format('+998901434774'));
        $this->assertStringNotContainsString('1234', Phone::mask('+79161234567'));
    }
}
