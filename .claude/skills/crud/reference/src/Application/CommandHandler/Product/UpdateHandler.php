<?php

namespace Application\CommandHandler\Product;

use Application\Command\Product\UpdateCommand;

final readonly class UpdateHandler extends AbstractHandler
{
    public function __invoke(UpdateCommand $command): void
    {
        $command->product->update($command->name, $command->price);
    }
}
