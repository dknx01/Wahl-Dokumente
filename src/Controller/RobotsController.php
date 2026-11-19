<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class RobotsController extends AbstractController
{
    #[Route('/robots.txt', name: 'robots.txt', methods: ['GET'])]
    public function index(): Response
    {
        $response = $this->render('robots/index.html.twig');
        $response->headers->set('Content-Type', 'text/plain');

        return $response;
    }

    #[Route('/license.xml', name: 'license.xml', methods: ['GET'])]
    public function rsl(): Response
    {
        return new Response($this->renderView('robots/rsl.html.twig'), Response::HTTP_OK, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
