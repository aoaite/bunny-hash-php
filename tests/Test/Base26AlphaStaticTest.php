<?php

namespace Tests\Unit;

use Aoaite\BaseEncoders\Encoders\Base26AlphaEncoder;
use Aoaite\BaseEncoders\Symbol;
use Aoaite\BunnyHash\BunnyHash;
use Aoaite\BunnyHash\Exceptions\InvalidHashException;
use ArithmeticError;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class Base26AlphaStaticTest extends TestCase
{
    private BunnyHash $bunny;

    protected function prepareBunny(string $prime, int $length, ?string $offset): void
    {
        $this->bunny = new BunnyHash($prime, new Base26AlphaEncoder($length), $offset);
    }

    public function test_bunny_hash_init(): void
    {
        $this->prepareBunny('57885161', 6, '0');

        $this->assertTrue($this->bunny->hash(26) == 'WRKYJA');

        $this->assertTrue($this->bunny->reverse('WRKYJA') == 26);
    }

    public function test_bunny_regression(): void
    {
        $this->prepareBunny('57885161', 3, '0');
        for ($i = 0; $i < $this->bunny->getCapacity(); $i++) {
            $hash = $this->bunny->hash($i);
            $this->assertEquals($this->bunny->reverse($hash), $i);
        }
    }

    /**
     * The inverse of the multiplier comes out negative first for some multipliers only, so one or two would not do.
     */
    public function test_every_multiplier_leads_back(): void
    {
        foreach ([1, 3, 5, 7, 9, 11, 15, 17, 19, 21, 23, 25] as $multiplier) {
            $this->prepareBunny((string) $multiplier, 1, '5');

            for ($i = 0; $i < 26; $i++) {
                $this->assertSame((string) $i, $this->bunny->reverse($this->bunny->hash($i)), "Multiplier $multiplier");
            }
        }
    }

    public function test_auto_offset(): void
    {
        $this->prepareBunny('57885161', 4, null);
        $this->assertEquals($this->bunny->getOffset(), "228488");
    }

    public function test_too_big_exceptions(): void
    {
        $this->prepareBunny('961748941', 1, '1');
        $this->expectException(ArithmeticError::class);
        $this->bunny->hash(26);
    }

    public function test_negative_exceptions(): void
    {
        $this->prepareBunny('961748941', 10, '3');
        $this->expectException(ArithmeticError::class);
        $this->bunny->hash(-100);
    }

    public function test_big_offset_exceptions(): void
    {
        $this->expectException(ArithmeticError::class);
        $this->prepareBunny('961748941', 2, '373953475843534');
    }

    public function test_negative_offset_exceptions(): void
    {
        $this->expectException(ArithmeticError::class);
        $this->prepareBunny('961748941', 2, '-1');
    }

    public function test_constructor_rejects_an_offset_equal_to_the_capacity(): void
    {
        $this->expectException(ArithmeticError::class);
        $this->expectExceptionMessage('Offset is bigger than or equal to the capacity');
        $this->prepareBunny('961748941', 2, '676');
    }

    public function test_constructor_rejects_an_empty_offset_instead_of_choosing_one(): void
    {
        $this->expectException(ArithmeticError::class);
        $this->expectExceptionMessage('Offset is not an integer');
        $this->prepareBunny('961748941', 2, '');
    }

    public function test_constructor_rejects_a_negative_multiplier(): void
    {
        $this->expectException(ArithmeticError::class);
        $this->expectExceptionMessage('Multiplier is negative');
        $this->prepareBunny('-961748941', 2, '0');
    }

    /**
     * The message matters: without the check the constructor ends in a DivisionByZeroError, an ArithmeticError as well.
     */
    #[DataProvider('multipliersSharingADivisorWithTheCapacity')]
    public function test_constructor_rejects_a_multiplier_sharing_a_divisor_with_the_capacity(string $multiplier): void
    {
        $this->expectException(ArithmeticError::class);
        $this->expectExceptionMessage('Multiplier must be coprime to the capacity');
        $this->prepareBunny($multiplier, 2, null);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function multipliersSharingADivisorWithTheCapacity(): array
    {
        return [
            'divisible by 2' => ['4'],
            'divisible by 13' => ['39'],
            'the capacity itself' => ['676'],
            'zero' => ['0'],
        ];
    }

    #[DataProvider('fractionalArguments')]
    public function test_constructor_rejects_fractional_arguments(string $multiplicator, string $offset): void
    {
        $this->expectException(ArithmeticError::class);
        $this->prepareBunny($multiplicator, 3, $offset);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function fractionalArguments(): array
    {
        return [
            'multiplicator' => ['57885161.5', '0'],
            'offset' => ['57885161', '0.5'],
        ];
    }

    public function test_hash_rejects_fractional_input(): void
    {
        $this->prepareBunny('57885161', 6, '0');
        $this->expectException(ArithmeticError::class);
        $this->bunny->hash('26.9');
    }

    public function test_reverse_rejects_hash_the_encoder_cannot_decode(): void
    {
        $this->prepareBunny('57885161', 6, '0');
        $this->expectException(InvalidHashException::class);
        $this->bunny->reverse('wrkyja');
    }

    public function test_reverse_errors_stay_catchable_as_arithmetic_errors(): void
    {
        $this->prepareBunny('57885161', 6, '0');
        $this->expectException(ArithmeticError::class);
        $this->bunny->reverse('WRKYJ');
    }

    public function test_ignores_global_bcmath_scale(): void
    {
        $previousScale = bcscale(4);

        try {
            $this->prepareBunny('57885161', 6, '0');
            $hash = $this->bunny->hash(26);
            $id = $this->bunny->reverse('WRKYJA');
        } finally {
            bcscale($previousScale);
        }

        $this->assertSame('WRKYJA', $hash);
        $this->assertSame('26', $id);
    }

    public function test_hashes_to_symbols_spelling_out_the_hash(): void
    {
        $this->prepareBunny('57885161', 6, '0');

        $this->assertEquals([
            new Symbol('W', 'Whiskey'),
            new Symbol('R', 'Romeo'),
            new Symbol('K', 'Kilo'),
            new Symbol('Y', 'Yankee'),
            new Symbol('J', 'Juliett'),
            new Symbol('A', 'Alfa'),
        ], $this->bunny->hashToSymbols(26));
    }
}
