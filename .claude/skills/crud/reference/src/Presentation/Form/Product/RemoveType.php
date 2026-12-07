<?php

namespace Presentation\Form\Product;

use Application\Command\Product\RemoveCommand;
use PUGX\BusFormBundle\Form\Messenger\AbstractBusType;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class RemoveType extends AbstractBusType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => RemoveCommand::class,
            'method' => 'DELETE',
            'translation_domain' => false,
        ]);
    }
}
