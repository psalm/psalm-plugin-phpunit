<?php

// Code of the test suites calls a static method of a test case

namespace CliOnly\CodeTestSuitesCallsStaticMethodTestCase;

use PHPUnit\Framework\TestCase;

interface Kernel
{
    public function cacheDir(): string;
}

final class KernelTest extends TestCase
{
    public static function varDir(): string
    {
        return '/tmp/kernel';
    }

    public function testCacheDir(): void
    {
        self::assertSame('/tmp/kernel/cache', (new TestKernel())->cacheDir());
    }
}

function cacheDir(): string
{
    return (new TestKernel())->cacheDir();
}
