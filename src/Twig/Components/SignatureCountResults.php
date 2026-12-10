<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Twig\Components;

use App\Dto\SignatureBar;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

#[AsTwigComponent]
final class SignatureCountResults
{
    public string $label;
    public SignatureBar $bar;
    public string $cssClass {
        get => 'bc-bar__fill bc-bar__fill--'.$this->bar->level()
            .($this->bar->isOverflow() ? ' is-overflow' : '')
            .($this->bar->nearlyReached() ? ' is-nearly-reached' : '');
    }
    public string $title {
        get => ($this->bar->nearlyReached() ? $this->translator->trans(id: 'signature_overview.legend.blink', domain: 'admin').': ' : '').$this->bar->value;
    }

    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }
}
