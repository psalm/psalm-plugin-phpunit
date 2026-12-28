<?php

namespace CliOnly\Dedicated;

final class Kernel
{
    public function cacheDir(): string
    {
        return FooTest::boot() . '/cache';
    }
}
