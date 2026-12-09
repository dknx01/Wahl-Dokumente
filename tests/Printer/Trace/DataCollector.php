<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Printer\Trace;

class DataCollector
{
    public int $total = 0;
    public int $passed = 0;
    /**
     * @var array{
     *     'file': string,
     *     'message': string,
     *     'id': string
     * }[]
     */
    public array $failed = [];
    /**
     * @var array{
     *     'file': string,
     *     'id': string,
     *     'message': string
     * }[]
     */
    public array $errored = [];
    /**
     * @var array{
     *     'id': string,
     *     'message': string
     * }[]
     */
    public array $skipped = [];
    /**
     * @var array{
     *     'id': string,
     *     'message': string
     * }[]
     */
    public array $incompleted = [];
    /**
     * @var array{
     *     'file': string,
     *     'message': string,
     *     'id': string
     * }[]
     */
    public array $risky = [];
    /**
     * @var array{
     *     'file': string,
     *      'line': int,
     *     'message': string
     * }[]
     */
    public array $deprecations = [];
    /**
     * @var array{
     *     'file': string,
     *      'line': int,
     *     'message': string
     * }[]
     */
    public array $warnings = [];
    /**
     * @var array{
     *     'file': string,
     *      'line': int,
     *     'message': string
     * }[]
     */
    public array $notices;

    /**
     * @var array{
     *     'warnings': array{'test': string, 'message': string}[],
     *     'notices': array{'test': string, 'message': string}[],
     *     'deprecations': array{'test': string, 'message': string}[],
     * }
     */
    public array $phpunit = [
        'warnings' => [],
        'notices' => [],
        'deprecations' => [],
    ];

    public function addFailed(string $file, string $id, string $message): void
    {
        $this->failed[] = [
            'file' => $file,
            'id' => $id,
            'message' => $message,
        ];
    }

    public function addErrored(string $file, string $name, string $message): void
    {
        $this->errored[] = [
            'file' => $file,
            'id' => $name,
            'message' => $message,
        ];
    }

    public function addSkipped(string $id, string $message): void
    {
        $this->skipped[] = [
            'id' => $id,
            'message' => $message,
        ];
    }

    public function addDeprecation(string $file, string $message, int $line): void
    {
        $this->deprecations[] = [
            'file' => $file,
            'message' => $message,
            'line' => $line,
        ];
    }

    public function addWarning(string $file, string $message, int $line): void
    {
        $this->warnings[] = [
            'file' => $file,
            'message' => $message,
            'line' => $line,
        ];
    }

    public function addRisky(string $file, string $id, string $message): void
    {
        $this->risky[] = [
            'file' => $file,
            'message' => $message,
            'id' => $id,
        ];
    }

    public function addIncompleted(string $id, string $message): void
    {
        $this->incompleted[] = [
            'id' => $id,
            'message' => $message,
        ];
    }

    public function addNotice(string $file, string $message, int $line): void
    {
        $this->notices[] = [
            'file' => $file,
            'message' => $message,
            'line' => $line,
        ];
    }
}
