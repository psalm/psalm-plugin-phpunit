<?php

// Unreferenced TestCase descendants are never marked as unused

namespace DeadCode\UnreferencedTestCaseDescendantsNeverMarkedUnused;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
}
