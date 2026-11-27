<?php

declare(strict_types=1);

/*
 * This file is part of the Partei-Dokumente-Wahlkampf package.
 * (c) dknx01/wsa_public
 */

namespace App\EventListener;

use App\Tracking\MatomoConfig;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::CONTROLLER)]
final readonly class TrackingListener
{
    public function __construct(private \MatomoTracker $matomoTracker, private MatomoConfig $config)
    {
    }

    public function __invoke(ControllerEvent $event): void
    {
        // sub-requests (render(controller(...)), fragments) are not separate URLs
        if (!$event->isMainRequest()) {
            return;
        }

        if (!$this->config->enabled) {
            return;
        }
        $request = $event->getRequest();
        $this->matomoTracker->setIp($request->getClientIp());
        $this->matomoTracker->setUrl($request->getUri());
        $this->matomoTracker->setUserAgent($request->headers->get('User-Agent', ''));
        $this->matomoTracker->setBrowserLanguage($request->headers->get('Accept-Language', ''));
        $this->matomoTracker->setUrlReferrer($request->headers->get('Referer', ''));
        $this->matomoTracker->doTrackPageView($request->attributes->get('_route'));
    }
}
