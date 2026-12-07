<?php

namespace Presentation\Form\Product;

use Application\Command\Product\UpdateCommand;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class UpdateType extends AbstractType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => UpdateCommand::class,
            'method' => 'PUT',
            'translation_domain' => false,
        ]);
    }
}
