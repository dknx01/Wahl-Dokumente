<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Controller\Admin;

use App\Entity\SignatureCount;
use App\Entity\User;
use App\Form\SignatureCountEditType;
use App\Form\SignatureCountType;
use App\Repository\SignatureCountRepository;
use App\Security\Voter\UserActiveVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
#[Route('/admin/signature-count')]
class SignatureCountController extends AbstractController
{
    #[Route('/', name: 'admin_signature_count')]
    public function index(SignatureCountRepository $signatureCountRepository, #[CurrentUser] User $user): Response
    {
        $this->denyAccessUnlessGranted(UserActiveVoter::ACTIVE, $user);

        return $this->render(
            'admin/signature-count/index.html.twig',
            [
                'signatureCounts' => $signatureCountRepository->findAllOrderedByTime(),
                'show_left' => false,
            ]
        );
    }

    #[Route('/{id}/show', name: 'admin_signature_count_show', methods: ['GET'])]
    public function show(SignatureCount $signatureCount, #[CurrentUser] User $user): Response
    {
        $this->denyAccessUnlessGranted(UserActiveVoter::ACTIVE, $user);

        return $this->render(
            'admin/signature-count/show.html.twig',
            [
                'signatureCount' => $signatureCount,
                'show_left' => false,
            ]
        );
    }

    #[Route('/{id}', name: 'admin_signature_count_delete', methods: ['POST'])]
    public function delete(Request $request, SignatureCount $signatureCount, EntityManagerInterface $entityManager, #[CurrentUser] User $user): Response
    {
        $this->denyAccessUnlessGranted(UserActiveVoter::ACTIVE, $user);

        if ($this->isCsrfTokenValid('delete'.$signatureCount->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($signatureCount);
            $entityManager->flush();
        }

        return $this->redirectToRoute('admin_signature_count', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/new', name: 'signature_count_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, #[CurrentUser] User $user): Response
    {
        $this->denyAccessUnlessGranted(UserActiveVoter::ACTIVE, $user);

        $signatureCount = new SignatureCount();
        $user = $this->getUser();
        if ($user instanceof User) {
            $signatureCount->setRecordedBy($user);
        }

        $form = $this->createForm(SignatureCountType::class, $signatureCount, [
            'allow_confirm' => $this->isGranted('ROLE_ADMIN'),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($signatureCount);
            $entityManager->flush();

            $this->addFlash('success', 'signature_count.flash.saved');

            return $this->redirectToRoute('signature_count_new', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/signature-count/form.html.twig', [
            'form' => $form,
            'signatureCount' => $signatureCount,
            'show_left' => false,
        ], new Response(null, $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/{id}/edit', name: 'signature_count_edit', methods: ['GET', 'POST'])]
    public function edit(SignatureCount $signatureCount, Request $request, EntityManagerInterface $entityManager, #[CurrentUser] User $user): Response
    {
        $this->denyAccessUnlessGranted(UserActiveVoter::ACTIVE, $user);

        $form = $this->createForm(SignatureCountEditType::class, $signatureCount, [
            'allow_confirm' => $this->isGranted('ROLE_ADMIN'),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();   // die Historie schreibt der Doctrine-Listener automatisch

            $this->addFlash('success', 'signature_count.flash.saved');

            return $this->redirectToRoute('signature_count_edit', ['id' => $signatureCount->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/signature-count/form.html.twig', [
            'form' => $form,
            'signatureCount' => $signatureCount,
            'show_left' => false,
        ], new Response(null, $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/{id}/history', name: 'signature_count_history', methods: ['GET'])]
    public function history(SignatureCount $signatureCount, #[CurrentUser] User $user): Response
    {
        $this->denyAccessUnlessGranted(UserActiveVoter::ACTIVE, $user);

        return $this->render('admin/signature-count/_history.html.twig', [
            'signatureCount' => $signatureCount,
        ]);
    }
}
