<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\Issue;

use Psalm\Issue\PluginIssue;

/**
 * PHPUnit ignores #[TestWith] and #[TestWithJson] datasets of a test that has a data provider.
 */
final class IgnoredTestWith extends PluginIssue {}
