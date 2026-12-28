<?php

namespace CliOnly\CodeTestSuitesCallsStaticMethodTestCase;

final class TestKernel implements Kernel
{
    use HasLogDir;

    private string $varDir;

    public function __construct()
    {
        $this->varDir = KernelTest::varDir();
    }

    #[\Override]
    public function cacheDir(): string
    {
        return KernelTest::varDir() . '/cache';
    }

    public function buildDir(): string
    {
        return $this->varDir . '/build';
    }

    public static function shareDir(): string
    {
        return KernelTest::varDir() . '/share';
    }
}

trait HasLogDir
{
    public function logDir(): string
    {
        return KernelTest::varDir() . '/log';
    }
}

function configDir(): string
{
    return KernelTest::varDir() . '/config';
}
