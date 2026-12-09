<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Form;

use App\Entity\Document;
use App\Entity\State;
use App\Repository\DocumentTypeRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

/**
 * @extends AbstractType<Document>
 */
class DocumentType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add(
                'title',
                TextType::class,
                [
                    'label' => 'document.title',
                ]
            )
            ->add('file_name', TextType::class, ['label' => 'document.file_name'])
            ->add('description', TextareaType::class, ['label' => 'document.description', 'required' => false])
            ->add('state', EntityType::class, [
                'class' => State::class,
                'choice_label' => 'name',
                'label' => 'document.state',
                'choice_translation_domain' => false,
                'attr' => [
                    'class' => 'custom-select',
                ],
            ])
            ->add(
                'type',
                EntityType::class,
                [
                    'class' => \App\Entity\DocumentType::class,
                    'query_builder' => static fn (DocumentTypeRepository $repo) => $repo->fetchAllOrderedByNameAsQueryBuilder(),
                    'choice_label' => 'name',
                    'label' => 'document.type',
                    'choice_translation_domain' => false,
                    'attr' => [
                        'class' => 'custom-select',
                    ],
                ]
            )
            ->add('file', FileType::class, [
                'mapped' => false,
                'required' => $options['file_required'],
                'label' => 'document.file',
                'constraints' => [
                    new File(maxSize: '2048k', extensions: ['pdf']),
                ],
            ])
            ->add('archived', CheckboxType::class, [
                'label' => 'document.archived',
                'required' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Document::class,
            'translation_domain' => 'admin',
            'file_required' => true,
        ]);
    }
}
