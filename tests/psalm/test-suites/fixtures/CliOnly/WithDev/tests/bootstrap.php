<?php

namespace CliOnly\WithDev\Tests;

$path = FooTest::boot();
$fn = static fn(): string => FooTest::boot();
