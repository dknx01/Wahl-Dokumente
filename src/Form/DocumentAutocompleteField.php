<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Form;

use App\Entity\Document;
use App\Repository\DocumentRepository;
use Doctrine\ORM\QueryBuilder;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\Autocomplete\Form\AsEntityAutocompleteField;
use Symfony\UX\Autocomplete\Form\BaseEntityAutocompleteType;

/**
 * @extends AbstractType<Document>
 */
#[AsEntityAutocompleteField]
class DocumentAutocompleteField extends AbstractType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'class' => Document::class,
            'placeholder' => 'signature_count.document.search',
            'translation_domain' => 'admin',
            'choice_translation_domain' => false,
            'choice_label' => static fn (Document $document): string => \sprintf(
                '%s (%s)',
                $document->getTitle(),
                $document->getState()?->getName(),
            ),
            'searchable_fields' => ['title'],
            'query_builder' => static fn (DocumentRepository $repository): QueryBuilder => $repository
                ->createQueryBuilder('document')
                ->leftJoin('document.state', 'state')
                ->addSelect('state')
                ->andWhere('document.archived = false')
                ->orderBy('document.title', 'ASC'),
            'security' => 'ROLE_USER',
        ]);
    }

    public function getParent(): string
    {
        return BaseEntityAutocompleteType::class;
    }
}
