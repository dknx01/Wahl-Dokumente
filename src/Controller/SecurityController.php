<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Controller;

use App\Security\AuthMode;
use Drenso\OidcBundle\OidcClientInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    #[Route(path: '/login', name: 'app_login')]
    #[IsGranted('PUBLIC_ACCESS')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        // get the login error if there is one
        $error = $authenticationUtils->getLastAuthenticationError();

        // last username entered by the user
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }

    /** Starts the OIDC flow: redirects to the identity provider. */
    #[Route('/login/oidc', name: 'app_login_oidc')]
    #[IsGranted('PUBLIC_ACCESS')]
    public function loginOidc(OidcClientInterface $oidcClient, AuthMode $authMode): RedirectResponse
    {
        if (!$authMode->isOidc() && !$authMode->isBoth()) {
            throw $this->createNotFoundException();
        }

        return $oidcClient->generateAuthorizationRedirect(scopes: ['openid', 'email', 'profile']);
    }

    /** The firewall handles this path; the route only has to exist. */
    #[Route('/login/oidc/callback', name: 'app_login_oidc_check')]
    #[IsGranted('PUBLIC_ACCESS')]
    public function oidcCheck(): never
    {
        throw new \LogicException('This route is handled by the OIDC authenticator of the firewall.');
    }
}
