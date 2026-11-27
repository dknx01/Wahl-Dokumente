<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Controller\Admin;

use App\Entity\DocumentType;
use App\Entity\User;
use App\Form\DocumentTypeType;
use App\Repository\DocumentTypeRepository;
use App\Security\Voter\UserActiveVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/document_type')]
#[IsGranted('ROLE_ADMIN')]
final class DocumentTypeController extends AbstractController
{
    #[Route(name: 'app_admin_document_type_index', methods: ['GET'])]
    public function index(DocumentTypeRepository $documentTypeRepository, #[CurrentUser] User $user): Response
    {
        $this->denyAccessUnlessGranted(UserActiveVoter::ACTIVE, $user);

        return $this->render('admin/document_type/index.html.twig', [
            'document_types' => $documentTypeRepository->findAll(),
            'show_left' => false,
        ]);
    }

    #[Route('/new', name: 'app_admin_document_type_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, #[CurrentUser] User $user): Response
    {
        $this->denyAccessUnlessGranted(UserActiveVoter::ACTIVE, $user);

        $documentType = new DocumentType();
        $form = $this->createForm(DocumentTypeType::class, $documentType);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($documentType);
            $entityManager->flush();

            return $this->redirectToRoute('app_admin_document_type_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/document_type/new.html.twig', [
            'document_type' => $documentType,
            'form' => $form,
            'show_left' => false,
        ]);
    }

    #[Route('/{id}', name: 'app_admin_document_type_show', methods: ['GET'])]
    public function show(DocumentType $documentType, #[CurrentUser] User $user): Response
    {
        $this->denyAccessUnlessGranted(UserActiveVoter::ACTIVE, $user);

        return $this->render('admin/document_type/show.html.twig', [
            'document_type' => $documentType,
            'show_left' => false,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_admin_document_type_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, DocumentType $documentType, EntityManagerInterface $entityManager, #[CurrentUser] User $user): Response
    {
        $this->denyAccessUnlessGranted(UserActiveVoter::ACTIVE, $user);

        $form = $this->createForm(DocumentTypeType::class, $documentType);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_admin_document_type_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/document_type/edit.html.twig', [
            'document_type' => $documentType,
            'form' => $form,
            'show_left' => false,
        ]);
    }

    #[Route('/{id}', name: 'app_admin_document_type_delete', methods: ['POST'])]
    public function delete(Request $request, DocumentType $documentType, EntityManagerInterface $entityManager, #[CurrentUser] User $user): Response
    {
        $this->denyAccessUnlessGranted(UserActiveVoter::ACTIVE, $user);

        if ($this->isCsrfTokenValid('delete'.$documentType->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($documentType);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_admin_document_type_index', [], Response::HTTP_SEE_OTHER);
    }
}
