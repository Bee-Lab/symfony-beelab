<?php

namespace Presentation\Form\Product;

use Application\Command\Product\CreateCommand;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class CreateType extends AbstractType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CreateCommand::class,
            'translation_domain' => false,
        ]);
    }
}
