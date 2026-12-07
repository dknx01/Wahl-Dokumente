<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Printer\Trace;

use App\Tests\Printer\Text;
use PHPUnit\Event\Application\Started;
use PHPUnit\Event\Event;
use PHPUnit\Event\Test\BeforeTestMethodCalled;
use PHPUnit\Event\Test\ConsideredRisky;
use PHPUnit\Event\Test\DeprecationTriggered;
use PHPUnit\Event\Test\Errored;
use PHPUnit\Event\Test\ErrorTriggered;
use PHPUnit\Event\Test\Failed;
use PHPUnit\Event\Test\Finished;
use PHPUnit\Event\Test\MarkedIncomplete;
use PHPUnit\Event\Test\NoticeTriggered;
use PHPUnit\Event\Test\Passed;
use PHPUnit\Event\Test\PhpDeprecationTriggered;
use PHPUnit\Event\Test\PhpNoticeTriggered;
use PHPUnit\Event\Test\PhpunitDeprecationTriggered;
use PHPUnit\Event\Test\PhpunitNoticeTriggered;
use PHPUnit\Event\Test\PhpunitWarningTriggered;
use PHPUnit\Event\Test\PhpWarningTriggered;
use PHPUnit\Event\Test\PreparationStarted;
use PHPUnit\Event\Test\Prepared;
use PHPUnit\Event\Test\Skipped;
use PHPUnit\Event\Test\WarningTriggered;
use PHPUnit\Event\TestRunner\ExecutionFinished;
use PHPUnit\Event\TestRunner\ExecutionStarted;
use PHPUnit\Event\TestSuite\Started as TestSuiteStarted;
use PHPUnit\Event\TestSuite\TestSuite;
use PHPUnit\Event\Tracer\Tracer;
use PHPUnit\TextUI\Configuration\Source;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\StreamOutput;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Terminal;
use Symfony\Component\String\UnicodeString;

use function Symfony\Component\String\u;

class Printer implements Tracer
{
    private const int MAX_LINE_LENGTH = 120;
    private UnicodeString $lastTestClass;
    private DataCollector $collector;
    private SymfonyStyle $io;
    private Text $text;
    private int $lineLength;
    private int $counter = 0;

    public function __construct(
        private $output,
        private readonly Source $source,
        private readonly bool $shortOutput = false,
    ) {
        $this->lastTestClass = u('');
        $this->collector = new DataCollector();
        $this->io = new SymfonyStyle(new ArrayInput([]), new StreamOutput($this->output));
        $this->text = new Text();
        $width = new Terminal()->getWidth() ?: self::MAX_LINE_LENGTH;
        $this->lineLength = min($width - (int) (\DIRECTORY_SEPARATOR === '\\'), self::MAX_LINE_LENGTH);
    }

    public function trace(Event $event): void
    {
        match (true) {
            $event instanceof ExecutionStarted => $this->execStarted($event),
            $event instanceof Started => $this->started($event),
            $event instanceof TestSuiteStarted => $this->testSuiteStarted($event->testSuite()),
            //            $event instanceof TestSuiteSkipped             => $this->printUnstarted($event->testSuite()->tests(), Status::Skipped),
            //            $event instanceof BeforeFirstTestMethodErrored => $this->printUnstartedTestsOfClass(Status::Errored),
            //            $event instanceof BeforeFirstTestMethodFailed  => $this->printUnstartedTestsOfClass(Status::Failed),
            $event instanceof PreparationStarted => $this->start($event),
            $event instanceof Prepared                     => $this->prepared($event),
            $event instanceof Failed => $this->failed($event),
            $event instanceof Errored, $event instanceof ErrorTriggered => $this->error($event),
            $event instanceof Skipped => $this->skipped($event),
            $event instanceof MarkedIncomplete => $this->incomplete($event),
            $event instanceof Passed => $this->passed($event),
            $event instanceof ConsideredRisky => $this->risky($event),
            $event instanceof WarningTriggered, $event instanceof PhpWarningTriggered => $this->warning($event),
            $event instanceof NoticeTriggered, $event instanceof PhpNoticeTriggered => $this->notice($event),
            $event instanceof DeprecationTriggered, $event instanceof PhpDeprecationTriggered => $this->deprecations($event),
            $event instanceof PhpunitWarningTriggered => $this->phpUnitWarning($event),
            $event instanceof PhpunitNoticeTriggered => $this->phpUnitNotice($event),
            $event instanceof PhpunitDeprecationTriggered => $this->phpUnitDeprecation($event),
            $event instanceof Finished => $this->finish($event),
            $event instanceof ExecutionFinished => $this->summary(),
            $event instanceof BeforeTestMethodCalled => $this->beforeTest($event),
            default => null,
        };
    }

    private function execStarted(ExecutionStarted $event): void
    {
        $this->collector->total = $event->testSuite()->count();
        $this->io->title('Starting PHPUnit tests');
    }

    private function started(Started $event): void
    {
        $this->io->section($event->runtime()->asString());
    }

    private function testSuiteStarted(TestSuite $testSuite): void
    {
        if (str_contains($testSuite->name(), '/') || str_contains($testSuite->name(), '\\')) {
            return;
        }
        $this->io->outlineBlock("Test suite started: {$testSuite->name()}");
    }

    private function start(PreparationStarted $event): void
    {
        if ($this->shortOutput) {
            return;
        }
        $testId = u($event->test()->id());
        $testClass = $testId->before('::');
        if (!$testClass->equalsTo($this->lastTestClass)) {
            $this->lastTestClass = $testClass;
            $this->io->writeln(\sprintf("\n%s%s%s%s\n", Text::UNDERLINE, Text::CYAN_BOLD, $testClass, Text::RESET));
        }

        if (str_contains($testId->toString(), '#')) {
            $testId = $testId->before('#')
                ->append(' > ', Text::BOLD)
                ->append($testId->after('#')->toString())
                ->append(Text::RESET);
        }
        $this->io->write(\sprintf('  %s ... ', $testId->after('::')));
    }

    private function failed(Failed $event): void
    {
        $this->collector->addFailed($event->test()->file(), $event->test()->name(), $event->throwable()->message());
        $text = $this->shortOutput ? "%s{$this->text->failed}%s" : '%sfailed%s';
        $this->io->write(\sprintf($text, Text::RED_BOLD, Text::RESET));
        ++$this->counter;
    }

    private function error(Errored|ErrorTriggered $event): void
    {
        $this->collector->addErrored($event->test()->file(), $event->test()->name(), $event->throwable()->message());
        $text = $this->shortOutput ? "%s{$this->text->error}%s" : '%serrors%s';
        $this->io->write(\sprintf($text, Text::RED_BOLD, Text::RESET));
        ++$this->counter;
    }

    private function skipped(Skipped $event): void
    {
        $this->collector->addSkipped($event->test()->id(), $event->message());
        $text = $this->shortOutput ? "%s{$this->text->skipped}%s" : '%sskipped%s';
        $this->io->write(\sprintf($text, Text::YELLOW_BOLD, Text::RESET));
        ++$this->counter;
    }

    private function incomplete(MarkedIncomplete $event): void
    {
        $this->collector->addIncompleted($event->test()->id(), $event->throwable()->message());
        $text = $this->shortOutput ? "%s{$this->text->incompleted}%s" : '%sincompleted%s';
        $this->io->write(\sprintf($text, Text::YELLOW_BOLD, Text::RESET));
        ++$this->counter;
    }

    private function passed(Passed $event): void
    {
        ++$this->collector->passed;
        $text = $this->shortOutput ? "%s{$this->text->passed}%s" : '%spassed%s';
        $this->io->write(\sprintf($text, Text::GREEN_BOLD, Text::RESET));
        ++$this->counter;
    }

    private function risky(ConsideredRisky $event): void
    {
        $this->collector->addRisky($event->test()->file(), $event->test()->id(), $event->message());
    }

    private function warning(PhpWarningTriggered|WarningTriggered $event): void
    {
        $this->collector->addWarning($event->file(), $event->message(), $event->line());
    }

    private function notice(NoticeTriggered|PhpNoticeTriggered $event): void
    {
        $this->collector->addNotice($event->file(), $event->message(), $event->line());
    }

    private function deprecations(DeprecationTriggered|PhpDeprecationTriggered $event): void
    {
        $this->collector->addDeprecation($event->file(), $event->message(), $event->line());
    }

    private function phpUnitWarning(PhpunitWarningTriggered $event): void
    {
        $this->collector->phpunit['warnings'][] = [
            'test' => $event->test()->id(),
            'message' => $event->message(),
        ];
    }

    private function phpUnitNotice(PhpunitNoticeTriggered $event): void
    {
        $this->collector->phpunit['notices'][] = [
            'test' => $event->test()->id(),
            'message' => $event->message(),
        ];
    }

    private function phpUnitDeprecation(PhpunitDeprecationTriggered $event): void
    {
        $this->collector->phpunit['deprecations'][] = [
            'test' => $event->test()->id(),
            'message' => $event->message(),
        ];
    }

    private function finish(Finished $event): void
    {
        if ($this->shortOutput) {
            if ($this->counter >= $this->lineLength) {
                $this->io->newLine();
                $this->counter = 0;
            }

            return;
        }
        $this->io->newLine();
    }

    private function summary(): void
    {
        $this->io->newLine();
        $this->io->writeln(\sprintf("%sSummary (%d tests)%s\n", Text::CYAN_UNDERLINE, $this->collector->total, Text::RESET));

        $this->io->table(
            [Text::GREEN.'Passed', Text::RED.'Failed', Text::RED.'Error', Text::YELLOW.'Skipped', Text::YELLOW.'Incomplete', Text::CYAN.'Risky', Text::CYAN.'Deprecation'.Text::RESET],
            [
                [
                    Text::GREEN.$this->collector->passed,
                    Text::RED.\count($this->collector->failed),
                    \count($this->collector->errored),
                    Text::YELLOW.\count($this->collector->skipped),
                    \count($this->collector->incompleted),
                    Text::CYAN.\count($this->collector->risky),
                    \count($this->collector->deprecations).Text::RESET,
                ],
            ]
        );
        $this->printFailed();
        $this->printErrors();
        $this->printDeprecations();
        $this->printRisky();
        $this->printIncomplete();
        $this->printSkipped();
        $this->printWarnings();
        $this->printNotices();
        $this->printPhpUnitData();
    }

    private function printFailed(): void
    {
        if (\count($this->collector->failed) < 1) {
            return;
        }
        $this->io->block(\sprintf('%sFailed%s', Text::RED_UNDERLINE, Text::RESET));

        $this->io->listing(array_map(
            static fn (array $data) => \sprintf('%s::%s %s', $data['file'], $data['id'], Text::RED_BOLD.$data['message'].Text::RESET),
            $this->collector->failed
        ));
    }

    private function printErrors(): void
    {
        if ($this->source->ignoreSuppressionOfErrors() || \count($this->collector->errored) < 1) {
            return;
        }
        $this->io->block(\sprintf('%sErrors%s', Text::RED_UNDERLINE, Text::RESET));

        $this->io->listing(array_map(
            static fn (array $data) => \sprintf('%s::%s %s', $data['file'], $data['id'], Text::RED_BOLD.$data['message'].Text::RESET),
            $this->collector->errored
        ));
    }

    private function printDeprecations(): void
    {
        if ($this->source->ignoreSuppressionOfDeprecations() || $this->source->ignoreSuppressionOfPhpDeprecations() || \count($this->collector->deprecations) < 1) {
            return;
        }
        $this->io->block(\sprintf('%sDeprecations%s', Text::CYAN_UNDERLINE, Text::RESET));
        $this->io->listing(array_map(
            static fn (array $data) => \sprintf('%s::%d %s', $data['file'], $data['line'], Text::CYAN_BOLD.$data['message'].Text::RESET),
            $this->collector->deprecations
        ));
    }

    private function printRisky(): void
    {
        if (\count($this->collector->risky) < 1) {
            return;
        }
        $this->io->block(\sprintf('%sRisky%s', Text::CYAN_UNDERLINE, Text::RESET));

        $this->io->listing(array_map(
            static fn (array $data) => \sprintf('%s %s', $data['id'], Text::CYAN_BOLD.$data['message'].Text::RESET),
            $this->collector->risky
        ));
    }

    private function printIncomplete(): void
    {
        if (\count($this->collector->incompleted) < 1) {
            return;
        }
        $this->io->block(\sprintf('%sIncompleted%s', Text::YELLOW_UNDERLINE, Text::RESET));

        $this->io->listing(array_map(
            static fn (array $data) => \sprintf('%s %s', $data['id'], Text::YELLOW_BOLD.$data['message'].Text::RESET),
            $this->collector->incompleted
        ));
    }

    private function printSkipped(): void
    {
        if (\count($this->collector->skipped) < 1) {
            return;
        }
        $this->io->block(\sprintf('%sSkipped%s', Text::YELLOW_UNDERLINE, Text::RESET));

        $this->io->listing(array_map(
            static fn (array $data) => \sprintf('%s %s', $data['id'], Text::YELLOW_BOLD.$data['message'].Text::RESET),
            $this->collector->skipped
        ));
    }

    private function printWarnings(): void
    {
        if ($this->source->ignoreSuppressionOfWarnings() || $this->source->ignoreSuppressionOfPhpWarnings() || \count($this->collector->warnings) < 1) {
            return;
        }

        $this->io->block(\sprintf('%sWarnings%s', Text::YELLOW_UNDERLINE, Text::RESET));

        $this->io->listing(array_map(
            static fn (array $data) => \sprintf('%s::%d %s', $data['file'], $data['line'], Text::YELLOW_BOLD.$data['message'].Text::RESET),
            $this->collector->warnings
        ));
    }

    private function printNotices(): void
    {
        if ($this->source->ignoreSuppressionOfNotices() || $this->source->ignoreSuppressionOfPhpNotices() || \count($this->collector->notices) < 1) {
            return;
        }

        $this->io->block(\sprintf('%sNotices%s', Text::CYAN_UNDERLINE, Text::RESET));
        $this->io->listing(array_map(
            static fn (array $data) => \sprintf('%s::%d %s', $data['file'], $data['line'], Text::CYAN_BOLD.$data['message'].Text::RESET),
            $this->collector->notices
        ));
    }

    private function printPhpUnitData(): void
    {
        if (\count($this->collector->phpunit['deprecations']) > 0) {
            $this->io->block(\sprintf('%sPHPUnit Deprecations%s', Text::CYAN_UNDERLINE, \PHP_EOL));
            $this->io->listing(array_map(
                static fn (array $data): string => \sprintf('%s: %s', $data['test'], $data['message']),
                $this->collector->phpunit['deprecations'],
            ));
        }
        if (\count($this->collector->phpunit['warnings']) > 0) {
            $this->io->block(\sprintf('%sPHPUnit Warnings%s', Text::CYAN_UNDERLINE, \PHP_EOL));
            $this->io->listing(array_map(
                static fn (array $data): string => \sprintf('%s: %s', $data['test'], $data['message']),
                $this->collector->phpunit['warnings'],
            ));
        }
        if (\count($this->collector->phpunit['notices']) > 0) {
            $this->io->block(\sprintf('%sPHPUnit Notices%s', Text::CYAN_UNDERLINE, \PHP_EOL));
            $this->io->listing(array_map(
                static fn (array $data): string => \sprintf('%s: %s', $data['test'], $data['message']),
                $this->collector->phpunit['notices'],
            ));
        }
    }

    private function beforeTest(BeforeTestMethodCalled $event)
    {
        $x = 5;
    }

    private function prepared(Prepared $event)
    {
        $x=9;
    }
}
