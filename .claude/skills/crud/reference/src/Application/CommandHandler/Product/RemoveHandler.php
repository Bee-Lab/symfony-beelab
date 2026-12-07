<?php

namespace Application\CommandHandler\Product;

use Application\Command\Product\RemoveCommand;

final readonly class RemoveHandler extends AbstractHandler
{
    public function __invoke(RemoveCommand $command): void
    {
        $this->repository->remove($command->product);
    }
}
