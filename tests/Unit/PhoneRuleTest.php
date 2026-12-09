<?php

namespace Tests\Unit;

use App\Rules\Phone;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PhoneRuleTest extends TestCase
{
    private function passes(?string $input): bool
    {
        return Validator::make(['phone' => Phone::normalize($input)], ['phone' => ['nullable', new Phone]])->passes();
    }

    public function test_normalize_keeps_plus_and_digits_only()
    {
        $this->assertSame('+5511999999999', Phone::normalize('+55 (11) 99999-9999'));
        $this->assertSame('+14155550123', Phone::normalize('+1 415 555 0123'));
    }

    public function test_empty_or_untouched_prefix_means_no_phone()
    {
        $this->assertNull(Phone::normalize(null));
        $this->assertNull(Phone::normalize(''));
        $this->assertNull(Phone::normalize('+55'));
        $this->assertNull(Phone::normalize(' + '));
    }

    /** @return array<string, array{string, bool}> */
    public static function numbers(): array
    {
        return [
            'BR mobile' => ['+55 (11) 99999-9999', true],
            'BR landline' => ['+55 (11) 3333-4444', true],
            'BR with 9 digits' => ['+55 (11) 9999-999', false],
            'BR with 12 digits' => ['+55 11 999999-99999', false],
            'BR area code starting with 0' => ['+55 (01) 99999-9999', false],
            'US' => ['+1 415 555 0123', true],
            'without plus' => ['11 99999-9999', false],
            'too short' => ['+1234567', false],
            'too long' => ['+1234567890123456', false],
            'letters' => ['+55 11 abcde', false],
        ];
    }

    #[DataProvider('numbers')]
    public function test_validation(string $input, bool $valid)
    {
        $this->assertSame($valid, $this->passes($input), $input);
    }
}
