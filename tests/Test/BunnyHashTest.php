<?php

namespace Tests\Unit;

use Aoaite\BaseEncoders\FixedLenghtEncoder;
use Aoaite\BunnyHash\BunnyHash;
use Aoaite\BunnyHash\Exceptions\InvalidHashException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BunnyHashTest extends TestCase
{
    #[DataProvider('outOfRangeValues')]
    public function test_reverse_rejects_out_of_range_values_from_a_lenient_encoder(string $hash): void
    {
        $bunny = new BunnyHash('3', $this->decimalEncoderWithoutValidation());
        $this->expectException(InvalidHashException::class);
        $bunny->reverse($hash);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function outOfRangeValues(): array
    {
        return [
            'negative' => ['-1'],
            'equal to capacity' => ['10'],
        ];
    }

    private function decimalEncoderWithoutValidation(): FixedLenghtEncoder
    {
        return new class(1) extends FixedLenghtEncoder
        {
            public function encodeInt(string|int $input): string
            {
                return (string) $input;
            }

            public function decodeInt(string $input): string
            {
                return (string) (int) $input;
            }

            public function getBase(): int
            {
                return 10;
            }

            public function getCapacity(): string
            {
                return '10';
            }
        };
    }
}
