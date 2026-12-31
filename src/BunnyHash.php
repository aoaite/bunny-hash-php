<?php

namespace Aoaite\BunnyHash;

use Aoaite\BaseEncoders\Exceptions\InvalidInputException;
use Aoaite\BaseEncoders\FixedLenghtEncoder;
use Aoaite\BaseEncoders\Symbol;
use Aoaite\BunnyHash\Exceptions\InvalidHashException;
use ArithmeticError;
use SensitiveParameter;

class BunnyHash
{
    /** @var numeric-string */
    protected string $multiplicator;
    /** @var numeric-string */
    protected string $offset;
    /** @var numeric-string */
    protected string $capacity;
    /** @var numeric-string */
    protected string $modInv;

    /**
     * The multiplier and the offset are an application's own numbers: PHP leaves them out of the stack trace of an error
     * thrown here, so a wrong setting does not carry them into a log.
     */
    public function __construct(
        #[SensitiveParameter] string $multiplicator,
        protected FixedLenghtEncoder $encoder,
        #[SensitiveParameter] ?string $offset = '0',
    ) {
        $this->capacity = $encoder->getCapacity();

        if ($offset === null) {
            $offset = bcdiv($this->capacity, '2', 0);
        }

        if (!self::isInteger($multiplicator)) {
            throw new ArithmeticError('Multiplier is not an integer');
        }

        if (!self::isInteger($offset)) {
            throw new ArithmeticError('Offset is not an integer');
        }

        $this->multiplicator = $multiplicator;
        $this->offset = $offset;

        if (bccomp($this->capacity, $this->offset) <= 0) {
            throw new ArithmeticError('Offset is bigger than or equal to the capacity');
        }

        if (bccomp($this->offset, '0') == -1) {
            throw new ArithmeticError('Offset is negative');
        }

        if (bccomp($this->multiplicator, '0') == -1) {
            throw new ArithmeticError('Multiplier is negative');
        }

        if (bccomp(self::gcd($this->multiplicator, $this->capacity), '1') != 0) {
            throw new ArithmeticError('Multiplier must be coprime to the capacity');
        }

        $this->modInv = self::modInv($this->multiplicator, $this->capacity);
    }

    public function hash(int|string $input): string
    {
        return $this->encoder->encodeInt($this->permute($input));
    }

    /**
     * Hashes into one symbol per position, e.g. to render each symbol separately or spell the hash out by name.
     *
     * @return list<Symbol>
     */
    public function hashToSymbols(int|string $input): array
    {
        return $this->encoder->encodeToSymbols($this->permute($input));
    }

    /**
     * @return numeric-string
     */
    public function reverse(string $hash): string
    {
        try {
            $decoded = $this->encoder->decodeInt($hash);
        } catch (InvalidInputException $exception) {
            throw new InvalidHashException($exception->getMessage(), 0, $exception);
        }

        if (bccomp($decoded, '0') == -1 || bccomp($decoded, $this->capacity) >= 0) {
            throw new InvalidHashException('Hash is out of range');
        }

        return bcmod(bcmul(bcadd(bcsub($decoded, $this->offset, 0), $this->capacity, 0), $this->modInv, 0), $this->capacity, 0);
    }

    /**
     * @return numeric-string
     */
    public function getCapacity(): string
    {
        return $this->capacity;
    }

    /**
     * @return numeric-string
     */
    public function getOffset(): string
    {
        return $this->offset;
    }

    /**
     * @return numeric-string
     */
    private function permute(int|string $input): string
    {
        $input = (string) $input;

        if (!self::isInteger($input)) {
            throw new ArithmeticError('Input is not an integer');
        }
        if (bccomp($input, '0') == -1) {
            throw new ArithmeticError('Input cannot be negative');
        }
        if (bccomp($input, $this->capacity) >= 0) {
            throw new ArithmeticError('Input is too big to fit the hash length');
        }
        return bcmod(bcadd(bcmul($this->multiplicator, $input, 0), $this->offset, 0), $this->capacity, 0);
    }

    /**
     * @param numeric-string $number
     * @param numeric-string $modulus
     * @return numeric-string
     */
    private static function modInv(string $number, string $modulus): string
    {
        $m0 = $modulus;
        $x0 = '0';
        $x1 = '1';

        if (bcmod($number, $modulus, 0) == '0') {
            throw new ArithmeticError('Number is divisible by modulus');
        }

        while (bccomp($number, '1') > 0) {
            $q = bcdiv($number, $modulus, 0);

            $temp = $modulus;
            $modulus = bcmod($number, $modulus, 0);
            $number = $temp;

            $temp = $x0;
            $x0 = bcsub($x1, bcmul($q, $x0, 0), 0);
            $x1 = $temp;
        }

        if (bccomp($x1, '0') < 0) {
            $x1 = bcadd($x1, $m0, 0);
        }

        return $x1;
    }

    /**
     * @param numeric-string $number
     * @param numeric-string $capacity
     * @return numeric-string
     */
    private static function gcd(string $number, string $capacity): string
    {
        while (bccomp($capacity, '0') == 1) {
            $temp = $capacity;
            $capacity = bcmod($number, $capacity, 0);
            $number = $temp;
        }
        return $number;
    }

    /**
     * @phpstan-assert-if-true numeric-string $value
     */
    private static function isInteger(string $value): bool
    {
        return preg_match('/\A-?\d+\z/', $value) === 1;
    }
}
