<?php

namespace Internal\Filtered;

final class Client
{
    public function run(): void
    {
        new \Tests\Library\Greeter();
        // error: InternalClass "Tests\Filtered\Helper is internal to Tests but called from Internal\Filtered\Client::run"
        new \Tests\Filtered\Helper();
    }
}
