<?php

namespace CliOnly\Dedicated;

$path = FooTest::boot();
$fn = static fn(): string => FooTest::boot();
