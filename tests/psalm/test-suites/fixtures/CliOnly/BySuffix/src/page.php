<?php

namespace CliOnly\BySuffix;

// error: CliOnlyCall "The method CliOnly\BySuffix\FooTest::boot() only runs from the command line"
$path = FooTest::boot();
