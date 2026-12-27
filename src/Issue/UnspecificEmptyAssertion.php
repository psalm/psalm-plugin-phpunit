<?php

namespace Psalm\PhpUnitPlugin\Issue;

use Psalm\Issue\PluginIssue;

/**
 * Suggests a precise assertion over assertEmpty() and assertNotEmpty().
 */
final class UnspecificEmptyAssertion extends PluginIssue
{
    public const ERROR_LEVEL = 1;
}
