<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Controller;

use App\Dto\SignatureBar;
use App\Repository\SignatureCountRepository;
use App\Repository\StateRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class SignatureOverviewController extends AbstractController
{
    private const int MIN_SEARCH_LENGTH = 2;

    public function __construct(
        private readonly SignatureCountRepository $signatureCountRepository,
        private readonly StateRepository $stateRepository,
    ) {
    }

    #[Route('/signature-overview', name: 'signature_overview', methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        $term = trim((string) $request->query->get('q', ''));
        $state = trim(urldecode($request->query->get('state', '')));
        $state = empty($state) ? null : $state;
        $activeSearch = mb_strlen($term) >= self::MIN_SEARCH_LENGTH ? $term : null;

        $states = $this->stateRepository->findAllStatesWithSignatureCounts();

        $rows = [];
        foreach ($this->signatureCountRepository->sumsPerDocument($activeSearch, $state) as $sum) {
            $confirmed = $sum['confirmedSum'];
            $total = $confirmed + $sum['unconfirmedSum'];

            $rows[] = [
                'title' => $sum['title'],
                'state' => $sum['state'],
                'threshold' => $sum['threshold'],
                'scaleMax' => (int) round($sum['threshold'] ?? 0 * (1 + SignatureBar::RESERVE)),
                'confirmed' => new SignatureBar($confirmed, $sum['threshold']),
                'total' => new SignatureBar($total, $sum['threshold']),
            ];
        }

        return $this->render('signature_count/overview.html.twig', [
            'rows' => $rows,
            'term' => $term,
            'activeSearch' => $activeSearch,
            'minLength' => self::MIN_SEARCH_LENGTH,
            'thresholdPosition' => 100 / (1 + SignatureBar::RESERVE),
            'states' => $states,
            'state' => $state,
        ]);
    }
}
