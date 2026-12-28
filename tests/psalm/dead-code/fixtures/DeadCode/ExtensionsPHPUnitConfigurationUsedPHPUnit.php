<?php

// Extensions of the PHPUnit configuration are used by PHPUnit

namespace DeadCode\ExtensionsPHPUnitConfigurationUsedPHPUnit;

use PHPUnit\Framework\TestCase;
use PHPUnit\Runner\Extension\Extension;
use PHPUnit\Runner\Extension\Facade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Configuration;

final class MyExtension implements Extension {
  private int $runs;

  public function __construct() {
    $this->runs = 0;
  }

  #[\Override]
  public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void {
    $this->runs++;
    echo $this->runs;
  }

  // error: PossiblyUnusedMethod "Cannot find any calls to method DeadCode\ExtensionsPHPUnitConfigurationUsedPHPUnit\MyExtension::unused"
  public function unused(): void {
    echo 'unused';
  }
}

// error: UnusedClass "Class DeadCode\ExtensionsPHPUnitConfigurationUsedPHPUnit\OtherExtension is never used"
final class OtherExtension implements Extension {
  #[\Override]
  public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void {
    echo 'other';
  }
}
