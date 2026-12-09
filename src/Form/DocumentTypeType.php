<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Form;

use App\Entity\DocumentType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<DocumentType>
 */
class DocumentTypeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add(
                child: 'name',
                options: [
                    'translation_domain' => 'admin',
                    'label' => 'document_type.name',
                ]
            )
            ->add(
                child: 'year',
                options: [
                    'translation_domain' => 'admin',
                    'label' => 'document_type.year',
                ]
            )
            ->add(
                child: 'signatureThreshold',
                options: [
                    'translation_domain' => 'admin',
                    'label' => 'document_type.threshold',
                ]
            )
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => DocumentType::class,
        ]);
    }
}
