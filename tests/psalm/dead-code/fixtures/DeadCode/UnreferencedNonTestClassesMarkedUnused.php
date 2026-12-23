<?php

// Unreferenced non-test classes are marked as unused

namespace DeadCode\UnreferencedNonTestClassesMarkedUnused;

use PHPUnit\Framework\TestCase;

/** @psalm-pure */
// error: UnusedClass "Class DeadCode\UnreferencedNonTestClassesMarkedUnused\UtilityClass is never used"
final class UtilityClass
{
}
