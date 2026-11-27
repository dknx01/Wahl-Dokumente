<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Controller;

use App\Configuration\Configuration;
use App\Repository\DocumentRepository;
use App\Repository\StateRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    public function __construct(
        private readonly DocumentRepository $documentRepository,
        private readonly StateRepository $stateRepository,
        private readonly Configuration $configuration,
    ) {
    }

    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        if ($this->configuration->resultsAsStart()) {
            return $this->redirectToRoute('document_overview');
        }
        $documents = $this->documentRepository->findActive();
        $states = $this->stateRepository->findAllStatesWithActiveDocuments();

        return $this->render('home/index.html.twig', [
            'controller_name' => 'HomeController',
            'documents' => $documents,
            'q' => null,
            'states' => $states,
            'selectedState' => null,
        ]);
    }

    #[Route('privacy', name: 'privacy')]
    public function privacy(Configuration $configuration): Response
    {
        return $this->render('home/privacy.html.twig', ['show_left' => false, 'text' => $configuration->getPrivacy()]);
    }

    #[Route('impress', name: 'impress')]
    public function impress(Configuration $configuration): Response
    {
        return $this->render('home/impress.html.twig', ['show_left' => false, 'text' => $configuration->getImpress()]);
    }

    #[Route('faq', name: 'app_home_faq', methods: ['GET'])]
    public function faq(): Response
    {
        return $this->render('home/faq.html.twig', ['show_left' => false]);
    }

    #[Route('help', name: 'app_home_help', methods: ['GET'])]
    public function help(): Response
    {
        return $this->render('home/help.html.twig', ['show_left' => false]);
    }
}
