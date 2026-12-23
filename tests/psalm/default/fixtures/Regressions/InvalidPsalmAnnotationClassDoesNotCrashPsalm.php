<?php

// Invalid psalm annotation on a class does not crash psalm

namespace Regressions\InvalidPsalmAnnotationClassDoesNotCrashPsalm;

use PHPUnit\Framework\TestCase;

/** @psalm-ignore Everything */
final class MyTestCase extends TestCase {} // error: InvalidDocblock "Unrecognised annotation @psalm-ignore"
