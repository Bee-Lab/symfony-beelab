<?php

namespace Presentation\Form\Product;

use Presentation\Form\AbstractFilterType;
use Symfony\Component\Form\Extension\Core\Type;
use Symfony\Component\Form\FormBuilderInterface;

final class FilterType extends AbstractFilterType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('name', Type\TextType::class, ['required' => false]);
    }

    public function getBlockPrefix(): string
    {
        return 'filter_product';
    }
}
