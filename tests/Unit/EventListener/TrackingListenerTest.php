<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Unit\EventListener;

use App\EventListener\TrackingListener;
use App\Tracking\MatomoConfig;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

class TrackingListenerTest extends TestCase
{
    use ProphecyTrait;

    private ObjectProphecy|\MatomoTracker $matomo;

    protected function setUp(): void
    {
        $this->matomo = $this->prophesize(\MatomoTracker::class);
    }

    public function testTrackingDisabled(): void
    {
        $this->matomo->doTrackPageView(Argument::any())->shouldNotBeCalled();

        $config = new MatomoConfig(false);
        $kernel = $this->prophesize(HttpKernelInterface::class);
        $request = new Request();
        $callable = static fn () => '';
        $event = new ControllerEvent($kernel->reveal(), $callable, $request, HttpKernelInterface::MAIN_REQUEST);

        $listener = new TrackingListener($this->matomo->reveal(), $config);
        $listener($event);
    }

    public function testTrackingForSubRequest(): void
    {
        $this->matomo->doTrackPageView(Argument::any())->shouldNotBeCalled();

        $config = new MatomoConfig(false);
        $kernel = $this->prophesize(HttpKernelInterface::class);
        $request = new Request();
        $callable = static fn () => '';
        $event = new ControllerEvent($kernel->reveal(), $callable, $request, HttpKernelInterface::SUB_REQUEST);

        $listener = new TrackingListener($this->matomo->reveal(), $config);
        $listener($event);
    }

    public function testTracking(): void
    {
        $this->matomo->setIp('127.0.0.1')->shouldBeCalled()->willReturn($this->matomo);
        $this->matomo->setUrl(Argument::type('string'))->shouldBeCalled()->willReturn($this->matomo);
        $this->matomo->setUserAgent(Argument::type('string'))->shouldBeCalled()->willReturn($this->matomo);
        $this->matomo->setBrowserLanguage(Argument::type('string'))->shouldBeCalled()->willReturn($this->matomo);
        $this->matomo->setUrlReferrer(Argument::type('string'))->shouldBeCalled()->willReturn($this->matomo);
        $this->matomo->doTrackPageView('test_route')->shouldBeCalled()->willReturn(true);

        $config = new MatomoConfig(true);
        $kernel = $this->prophesize(HttpKernelInterface::class);
        $request = new Request(
            attributes: ['_route' => 'test_route'],
            server: [
                'headers' => [],
                'REMOTE_ADDR' => '127.0.0.1',
            ],
        );
        $callable = static fn () => '';
        $event = new ControllerEvent($kernel->reveal(), $callable, $request, HttpKernelInterface::MAIN_REQUEST);

        $listener = new TrackingListener($this->matomo->reveal(), $config);
        $listener($event);
    }
}
