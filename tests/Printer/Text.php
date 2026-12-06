<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Tests\Printer;

final class Text
{
    public const string RESET = "\033[0m";
    public const string UNDERLINE = "\033[4m";
    public const string BOLD = "\033[1m";
    public const string GREEN = "\033[32m";
    public const string RED = "\033[31m";
    public const string CYAN = "\033[36m";
    public const string GREEN_CYAN = "\033[36m";
    public const string RED_CYAN = "\033[36m";
    public const string YELLOW = "\033[33m";
    public const string YELLOW_CYAN = "\033[33m";
    public const string GREEN_UNDERLINE = self::GREEN.self::UNDERLINE;
    public const string GREEN_BOLD = self::GREEN.self::BOLD;
    public const string RED_UNDERLINE = self::RED.self::UNDERLINE;
    public const string RED_BOLD = self::RED.self::BOLD;
    public const string CYAN_UNDERLINE = self::CYAN.self::UNDERLINE;
    public const string CYAN_BOLD = self::CYAN.self::BOLD;
    public const string GREEN_CYAN_UNDERLINE = self::GREEN_CYAN.self::UNDERLINE;
    public const string GREEN_CYAN_BOLD = self::GREEN_CYAN.self::BOLD;
    public const string RED_CYAN_UNDERLINE = self::RED_CYAN.self::UNDERLINE;
    public const string RED_CYAN_BOLD = self::RED_CYAN.self::BOLD;
    public const string YELLOW_UNDERLINE = self::YELLOW.self::UNDERLINE;
    public const string YELLOW_BOLD = self::YELLOW.self::BOLD;
    public const string YELLOW_CYAN_UNDERLINE = self::YELLOW_CYAN.self::UNDERLINE;
    public const string YELLOW_CYAN_BOLD = self::YELLOW_CYAN.self::BOLD;

    public string $passed {
        get => mb_chr(8226, 'UTF-8');
    }
    public string $failed = 'f';
    public string $skipped = 's';
    public string $incompleted = 'i';
    public string $error = 'e';
}
