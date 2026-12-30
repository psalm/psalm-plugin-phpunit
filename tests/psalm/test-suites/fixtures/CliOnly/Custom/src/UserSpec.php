<?php

namespace CliOnly\Custom;

// error: CliOnlyCall "The method CliOnly\Custom\FooTest::boot() only runs from the command line"
$path = FooTest::boot();
