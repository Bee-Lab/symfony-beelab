<?php

namespace Presentation\Form\Product;

use PUGX\BusFormBundle\Form\Messenger\AbstractBusType;
use Symfony\Component\Form\Extension\Core\Type;
use Symfony\Component\Form\FormBuilderInterface;

abstract class AbstractType extends AbstractBusType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        parent::buildForm($builder, $options);
        $builder
            ->add('name', Type\TextType::class)
            ->add('price', Type\IntegerType::class)
        ;
    }

    public function getBlockPrefix(): string
    {
        return 'product';
    }
}
