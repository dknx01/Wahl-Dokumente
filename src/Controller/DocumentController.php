<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Controller;

use App\Entity\Document;
use App\Repository\DocumentRepository;
use App\Repository\StateRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\AsciiSlugger;

class DocumentController extends AbstractController
{
    public function __construct(
        private readonly DocumentRepository $documentRepository,
        private readonly StateRepository $stateRepository,
        #[Autowire('%kernel.project_dir%/var/files')] private readonly string $storagePath,
    ) {
    }

    #[Route('/documents/state/{name}', name: 'documents_state')]
    public function stateDocuments(string $name): Response
    {
        $name = urldecode($name);
        $documents = $this->documentRepository->findByStateId($name);
        $states = $this->stateRepository->findAllStatesWithActiveDocuments();

        return $this->render('home/index.html.twig', [
            'documents' => $documents,
            'selectedState' => $name,
            'states' => $states,
            'q' => '',
        ]);
    }

    #[Route('/documents/{id}', name: 'documents_download', requirements: ['id' => '[0-9-a-z]+'], methods: ['GET'])]
    public function download(Document $document): Response
    {
        $path = $this->storagePath.'/'.basename($document->getId().'.pdf');

        if (!is_file($path)) {
            throw $this->createNotFoundException('Document file not found.');
        }

        $title = preg_replace('#[/\\\\]+#', '-', $document->getFileName());
        $downloadName = $title.'.pdf';

        // ASCII-only fallback for old clients (must not contain "%" or "/")
        $slugger = new AsciiSlugger();
        $fallbackName = $slugger->slug($document->getFileName())->toString().'.pdf';

        $response = $this->file($path);
        $response->headers->set('Content-Type', 'application/pdf');
        $response->setContentDisposition(
            ResponseHeaderBag::DISPOSITION_INLINE,
            $downloadName,
            $fallbackName,
        );

        return $response;
    }

    #[Route('documents', name: 'app_document_search')]
    public function search(Request $request): Response
    {
        $selectedState = urldecode($request->query->get('state'));
        $documents = $this->documentRepository->findByTitle(
            $request->query->get('q'),
            $selectedState
        );
        $states = $this->stateRepository->findAllStatesWithActiveDocuments();

        return $this->render(
            'home/index.html.twig',
            [
                'documents' => $documents,
                'q' => $request->query->get('q'),
                'selectedState' => $selectedState,
                'states' => $states,
            ]
        );
    }
}
