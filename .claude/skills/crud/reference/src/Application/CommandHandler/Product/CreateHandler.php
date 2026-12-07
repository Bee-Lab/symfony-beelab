<?php

namespace Application\CommandHandler\Product;

use Application\Command\Product\CreateCommand;
use Domain\Entity\Product;
use Ramsey\Uuid\Uuid;

final readonly class CreateHandler extends AbstractHandler
{
    public function __invoke(CreateCommand $command): void
    {
        $this->repository->add(new Product(Uuid::uuid7(), $command->name, $command->price));
    }
}
