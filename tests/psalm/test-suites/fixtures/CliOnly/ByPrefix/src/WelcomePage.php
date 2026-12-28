<?php

namespace CliOnly\ByPrefix;

// error: CliOnlyCall "The method CliOnly\ByPrefix\FooTest::boot() only runs from the command line"
$path = FooTest::boot();
