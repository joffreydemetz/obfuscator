<?php

declare(strict_types=1);

namespace JDZ\Obfuscator;

/**
 * ROT13, the encoding the jizy-obfuscator JS client reverses.
 */
class Rot13
{
    /**
     * ROT13 of the ASCII letters; every other byte is kept.
     */
    public static function convert(string $s): string
    {
        return \str_rot13($s);
    }
}
