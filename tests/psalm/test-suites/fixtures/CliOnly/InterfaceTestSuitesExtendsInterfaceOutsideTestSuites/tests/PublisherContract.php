<?php

namespace CliOnly\InterfaceTestSuitesExtendsInterfaceOutsideTestSuites;

interface PublisherContract extends Publisher
{
    #[\Override]
    public function publish(): void;
}
