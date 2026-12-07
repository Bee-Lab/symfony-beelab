<?php

namespace Domain\Entity;

use Ramsey\Uuid\UuidInterface;

final class Product implements \Stringable
{
    public function __construct(
        public UuidInterface $id,
        private(set) string $name,
        private(set) int $price,
    ) {
    }

    public function __toString(): string
    {
        return $this->name;
    }

    public function update(string $name, int $price): void
    {
        $this->name = $name;
        $this->price = $price;
    }
}
