<?php

namespace App\Core\Domain\ValueObjects;

use InvalidArgumentException;
use Stringable;

final readonly class Money implements Stringable
{
    public function __construct(
        private int $amountMinor,
        private string $currency = 'IDR'
    ) {
        if ($amountMinor < 0) {
            throw new InvalidArgumentException('Money amount cannot be negative.');
        }

        if (strlen($currency) !== 3) {
            throw new InvalidArgumentException('Currency must use ISO 4217 format.');
        }
    }

    public static function fromMinor(int $amountMinor, string $currency = 'IDR'): self
    {
        return new self($amountMinor, strtoupper($currency));
    }

    public static function fromMajor(float $amountMajor, string $currency = 'IDR'): self
    {
        return new self((int) round($amountMajor * 100), strtoupper($currency));
    }

    public function amountMinor(): int
    {
        return $this->amountMinor;
    }

    public function amountMajor(): float
    {
        return $this->amountMinor / 100;
    }

    public function currency(): string
    {
        return $this->currency;
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->amountMinor + $other->amountMinor, $this->currency);
    }

    public function subtract(self $other): self
    {
        $this->assertSameCurrency($other);

        if ($other->amountMinor > $this->amountMinor) {
            throw new InvalidArgumentException('Resulting money amount cannot be negative.');
        }

        return new self($this->amountMinor - $other->amountMinor, $this->currency);
    }

    public function equals(self $other): bool
    {
        return $this->amountMinor === $other->amountMinor && $this->currency === $other->currency;
    }

    public function __toString(): string
    {
        return $this->currency . ' ' . number_format($this->amountMajor(), 2, '.', '');
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new InvalidArgumentException('Currency mismatch.');
        }
    }
}
