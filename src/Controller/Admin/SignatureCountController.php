<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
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
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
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

    #[Route('/new', name: 'signature_count_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, #[CurrentUser] User $user): Response
    {
        $this->denyAccessUnlessGranted(UserActiveVoter::ACTIVE, $user);

        $signatureCount = new SignatureCount();

        $form = $this->createForm(SignatureCountType::class, $signatureCount, [
            'allow_confirm' => $this->isGranted('ROLE_ADMIN'),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // user and time are only set now, when the entry is really saved
            $signatureCount
                ->setRecordedBy($user)
                ->setRecordedAt(new \DateTimeImmutable());

            $entityManager->persist($signatureCount);
            $entityManager->flush();

            $this->addFlash('success', 'signature_count.flash.saved');

            return $this->redirectToRoute('admin_signature_count', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/signature-count/form.html.twig', [
            'form' => $form,
            'signatureCount' => $signatureCount,
            'errors' => $this->collectErrors($form),
            'show_left' => false,
        ], new Response(null, $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/{id}/show', name: 'admin_signature_count_show', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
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

    #[Route('/{id}', name: 'admin_signature_count_delete', requirements: ['id' => Requirement::UUID], methods: ['POST'])]
    public function delete(Request $request, SignatureCount $signatureCount, EntityManagerInterface $entityManager, #[CurrentUser] User $user): Response
    {
        $this->denyAccessUnlessGranted(UserActiveVoter::ACTIVE, $user);

        if ($this->isCsrfTokenValid('delete'.$signatureCount->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($signatureCount);
            $entityManager->flush();
        }

        return $this->redirectToRoute('admin_signature_count', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/edit', name: 'signature_count_edit', requirements: ['id' => Requirement::UUID], methods: ['GET', 'POST'])]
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

    #[Route('/{id}/history', name: 'signature_count_history', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    public function history(SignatureCount $signatureCount, #[CurrentUser] User $user): Response
    {
        $this->denyAccessUnlessGranted(UserActiveVoter::ACTIVE, $user);

        return $this->render('admin/signature-count/_history.html.twig', [
            'signatureCount' => $signatureCount,
        ]);
    }

    /**
     * Flat list of all form errors (root and fields) for the error summary.
     *
     * @param FormInterface<SignatureCount> $form
     *
     * @return list<array{label: ?string, message: string}>
     */
    private function collectErrors(FormInterface $form): array
    {
        if (!$form->isSubmitted() || $form->isValid()) {
            return [];
        }

        $errors = [];
        foreach ($form->getErrors(true) as $error) {
            $origin = $error->getOrigin();
            $label = null !== $origin && $origin !== $form ? $origin->getConfig()->getOption('label') : null;

            $errors[] = [
                'label' => \is_string($label) ? $label : null,
                'message' => $error->getMessage(),
            ];
        }

        return $errors;
    }
}
