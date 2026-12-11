<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Controller\Admin;

use App\Document\Handler;
use App\Entity\Document;
use App\Entity\User;
use App\Form\DocumentType;
use App\Repository\DocumentRepository;
use App\Security\Voter\UserActiveVoter;
use Doctrine\ORM\EntityManagerInterface;
use Random\RandomException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/document')]
#[IsGranted('ROLE_USER')]
final class DocumentController extends AbstractController
{
    public function __construct(
        private readonly Handler $documentHandler,
    ) {
    }

    #[Route('/', name: 'app_admin_document_index', methods: ['GET'])]
    public function index(DocumentRepository $documentRepository, #[CurrentUser] User $user): Response
    {
        $this->denyAccessUnlessGranted(UserActiveVoter::ACTIVE, $user);

        return $this->render('admin/document/index.html.twig', [
            'documents' => $documentRepository->findAll(),
            'show_left' => false,
        ]);
    }

    #[Route('/new', name: 'app_admin_document_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, #[CurrentUser] User $user): Response
    {
        $this->denyAccessUnlessGranted(UserActiveVoter::ACTIVE, $user);

        $document = new Document();
        $form = $this->createForm(DocumentType::class, $document);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $pdfFile = $form->get('file')->getData();
            $entityManager->persist($document);
            $entityManager->flush();
            if ($pdfFile) {
                try {
                    $this->documentHandler->addDocument($document, $pdfFile);
                } catch (FileException $e) {
                    $this->addFlash('error', $e->getMessage());
                }
            }

            return $this->redirectToRoute('app_admin_document_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/document/new.html.twig', [
            'document' => $document,
            'form' => $form,
            'show_left' => false,
        ]);
    }

    #[Route('/{id}', name: 'app_admin_document_show', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    public function show(Document $document, #[CurrentUser] User $user): Response
    {
        $this->denyAccessUnlessGranted(UserActiveVoter::ACTIVE, $user);

        return $this->render('admin/document/show.html.twig', [
            'document' => $document,
            'show_left' => false,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_admin_document_edit', requirements: ['id' => Requirement::UUID], methods: ['GET', 'POST'])]
    public function edit(Request $request, Document $document, EntityManagerInterface $entityManager, #[CurrentUser] User $user): Response
    {
        $this->denyAccessUnlessGranted(UserActiveVoter::ACTIVE, $user);

        $form = $this->createForm(DocumentType::class, $document, ['file_required' => false]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_admin_document_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/document/edit.html.twig', [
            'document' => $document,
            'form' => $form,
            'show_left' => false,
        ]);
    }

    /**
     * @throws RandomException
     */
    #[Route('/{id}', name: 'app_admin_document_delete', requirements: ['id' => Requirement::UUID], methods: ['POST'])]
    public function delete(Request $request, Document $document, #[CurrentUser] User $user): Response
    {
        $this->denyAccessUnlessGranted(UserActiveVoter::ACTIVE, $user);

        if ($this->isCsrfTokenValid('delete'.$document->getId(), $request->getPayload()->getString('_token'))) {
            $this->documentHandler->delete($document);
        }

        return $this->redirectToRoute('app_admin_document_index', [], Response::HTTP_SEE_OTHER);
    }
}
