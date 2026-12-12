<?php

declare(strict_types=1);

namespace App\Domain\Pricing;

use InvalidArgumentException;

/**
 * Montant en centimes (entier). Jamais de float pour l'argent.
 */
final readonly class Money
{
    public function __construct(
        public int $cents,
        public string $currency = 'MAD',
    ) {
        if ($cents < 0) {
            throw new InvalidArgumentException('Un montant ne peut pas être négatif.');
        }
        if (strlen($currency) !== 3) {
            throw new InvalidArgumentException('Devise ISO 4217 attendue.');
        }
    }

    public static function mad(int $cents): self
    {
        return new self($cents, 'MAD');
    }

    public static function fromUnits(int $units, string $currency = 'MAD'): self
    {
        return new self($units * 100, $currency);
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->cents + $other->cents, $this->currency);
    }

    public function multiply(int $factor): self
    {
        if ($factor < 0) {
            throw new InvalidArgumentException('Facteur négatif interdit.');
        }

        return new self($this->cents * $factor, $this->currency);
    }

    public function equals(self $other): bool
    {
        return $this->cents === $other->cents && $this->currency === $other->currency;
    }

    /** Format affiché sur le site : « 2 600 MAD » (centimes affichés seulement s'ils existent). */
    public function format(): string
    {
        $units = intdiv($this->cents, 100);
        $rest = $this->cents % 100;
        $txt = number_format($units, 0, ',', "\u{202F}");
        if ($rest !== 0) {
            $txt .= ','.str_pad((string) $rest, 2, '0', STR_PAD_LEFT);
        }

        return $txt.' '.$this->currency;
    }

    private function assertSameCurrency(self $other): void
    {
        if ($other->currency !== $this->currency) {
            throw new InvalidArgumentException('Devises différentes.');
        }
    }
}
