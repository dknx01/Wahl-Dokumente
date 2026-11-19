<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Controller;

use App\Repository\DocumentRepository;
use App\Repository\StateRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DocumentOverviewController extends AbstractController
{
    private const int MIN_SEARCH_LENGTH = 2;

    #[Route('/document-overview', name: 'document_overview', methods: ['GET'])]
    #[Route('/document-overview/{state}', name: 'document_overview_state', methods: ['GET'])]
    public function __invoke(Request $request, DocumentRepository $documentRepository, StateRepository $stateRepository, ?string $state): Response
    {
        $term = trim((string) $request->query->get('q', ''));
        if (null === $state) {
            $state = trim(urldecode($request->query->get('state', null)));
        }
        $activeSearch = mb_strlen($term) >= self::MIN_SEARCH_LENGTH ? $term : null;
        $states = $stateRepository->findAllStatesWithActiveDocuments();

        return $this->render('documents/overview.html.twig', [
            'rows' => $documentRepository->findOverview($activeSearch, $state),
            'term' => $term,
            'activeSearch' => $activeSearch,
            'minLength' => self::MIN_SEARCH_LENGTH,
            'states' => $states,
            'selectedState' => $state,
        ]);
    }
}
