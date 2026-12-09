<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Form;

use App\Entity\SignatureCount;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * @extends AbstractType<SignatureCount>
 */
class SignatureCountEditType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('document', DocumentAutocompleteField::class, [
                'label' => 'signature_count.document',
                'attr' => [
                    'class' => 'bc-autocomplete',
                ],
            ])
            ->add('amount', IntegerType::class, [
                'label' => 'signature_count.amount',
                'constraints' => [new NotBlank()],
                'attr' => ['min' => 0, 'inputmode' => 'numeric'],
            ])
            ->add('comment', TextareaType::class, [
                'label' => 'signature_count.comment',
                'required' => false,
                'attr' => ['rows' => 3],
            ]);

        $builder->add('confirmed', CheckboxType::class, [
            'label' => 'signature_count.confirmed',
            'required' => false,
            'attr' => [
                'class' => 'bc-switch',
                'role' => 'switch',
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => SignatureCount::class,
            'translation_domain' => 'admin',
            'allow_confirm' => false,
        ]);
    }
}
