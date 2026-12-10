<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Unit\Twig\Components;

use App\Dto\SignatureBar;
use App\Twig\Components\SignatureCountResults;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Symfony\Contracts\Translation\TranslatorInterface;

class SignatureCountResultsTest extends TestCase
{
    use ProphecyTrait;

    public function testSignatureCountResultsWithDefaults(): void
    {
        $translator = $this->prophesize(TranslatorInterface::class);
        $scr = new SignatureCountResults(
            $translator->reveal()
        );
        $scr->label = 'Foo-Label';
        $bar = new SignatureBar(100, 150);
        $scr->bar = $bar;

        $this->assertEquals('Foo-Label', $scr->label);
        $this->assertEquals($bar->value, $scr->title);
        $this->assertEquals('bc-bar__fill bc-bar__fill--orange', $scr->cssClass);
    }

    public function testSignatureCountResultsWithOverflow(): void
    {
        $translator = $this->prophesize(TranslatorInterface::class);
        $scr = new SignatureCountResults(
            $translator->reveal()
        );
        $scr->label = 'Foo-Label';
        $bar = new SignatureBar(150, 100);
        $scr->bar = $bar;

        $this->assertEquals('Foo-Label', $scr->label);
        $this->assertEquals($bar->value, $scr->title);
        $this->assertEquals('bc-bar__fill bc-bar__fill--light-green is-overflow', $scr->cssClass);
    }

    public function testSignatureCountResultsWithNearlyReached(): void
    {
        $translator = $this->prophesize(TranslatorInterface::class);
        $translator->trans('signature_overview.legend.blink', [], 'admin', null)
            ->shouldBeCalledOnce()
            ->willReturn('blinking');
        $scr = new SignatureCountResults(
            $translator->reveal()
        );
        $scr->label = 'Foo-Label';
        $bar = new SignatureBar(95, 100);
        $scr->bar = $bar;

        $this->assertEquals('Foo-Label', $scr->label);
        $this->assertEquals('blinking: '.$bar->value, $scr->title);
        $this->assertEquals('bc-bar__fill bc-bar__fill--yellow is-nearly-reached', $scr->cssClass);
    }
}
