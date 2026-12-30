<?php

namespace CliOnly\BySuffix;

interface Greeter
{
    public function greet(string $name): string;
}

function welcome(Greeter $greeter): string
{
    return $greeter->greet('World');
}
