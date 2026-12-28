<?php

namespace CliOnly\WithDev\Tests;

final class Kernel
{
    public function cacheDir(): string
    {
        return FooTest::boot() . '/cache';
    }
}
