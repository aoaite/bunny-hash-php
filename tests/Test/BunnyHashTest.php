<?php

namespace Tests\Unit;

use Aoaite\BaseEncoders\Encoders\Base28UnambiguousEncoder;
use Aoaite\BaseEncoders\FixedLenghtEncoder;
use Aoaite\BunnyHash\BunnyHash;
use Aoaite\BunnyHash\Exceptions\InvalidHashException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BunnyHashTest extends TestCase
{
    /**
     * Codes already given out must stay what they are. These are the README's.
     */
    #[DataProvider('knownCodes')]
    public function test_codes_never_change(bool $uppercase, string $number, string $code): void
    {
        $bunny = new BunnyHash('318211273', new Base28UnambiguousEncoder(6, $uppercase), '97351842');

        $this->assertSame($code, $bunny->hash($number));
        $this->assertSame($number, $bunny->reverse($code));
    }

    /**
     * @return array<string, array{bool, string, string}>
     */
    public static function knownCodes(): array
    {
        return [
            'capitals' => [true, '4385943', '93RGHW'],
            'one digit apart' => [true, '4385843', '855VXR'],
            'a mistyped code' => [true, '162367369', '93RGHY'],
            'small letters' => [false, '4385943', '93rghw'],
        ];
    }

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
