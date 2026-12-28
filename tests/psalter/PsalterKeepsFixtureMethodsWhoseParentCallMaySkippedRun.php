<?php

// Psalter keeps fixture methods whose parent call may be skipped or run twice, those of traits and suppressed ones

namespace MissingParentCall\PsalterKeepsFixtureMethodsWhoseParentCallMaySkippedRun;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  #[\Override]
  protected function setUp(): void {
    parent::setUp();
  }

  #[\Override]
  protected function tearDown(): void {
    parent::tearDown();
  }
}

final class ReturnsTestCase extends BaseTestCase {
  #[\Override]
  protected function tearDown(): void {
    if (random_int(0, 1) === 1) {
      return;
    }
  }
}

final class ThrowsTestCase extends BaseTestCase {
  #[\Override]
  protected function tearDown(): void {
    if (random_int(0, 1) === 1) {
      throw new \LogicException('No');
    }
  }
}

final class ExitsTestCase extends BaseTestCase {
  #[\Override]
  protected function tearDown(): void {
    random_int(0, 1) === 1 && exit(1);
  }
}

final class GoesTestCase extends BaseTestCase {
  #[\Override]
  protected function tearDown(): void {
    if (random_int(0, 1) === 1) {
      goto end;
    }
    echo 'no';
    end:
  }
}

final class CallsInClosureTestCase extends BaseTestCase {
  #[\Override]
  protected function setUp(): void {
    $call = function (): void {
      parent::setUp();
    };
    $call();
  }
}

final class CallsGrandparentTestCase extends BaseTestCase {
  #[\Override]
  protected function setUp(): void {
    TestCase::setUp();
  }
}

trait UsesDatabase {
  protected function setUp(): void {
    parent::setUp();
  }
}

final class CallsAliasedTraitHookTestCase extends BaseTestCase {
  use UsesDatabase {
    setUp as setUpDatabase;
  }

  #[\Override]
  protected function setUp(): void {
    $this->setUpDatabase();
  }
}

trait Hooks {
  #[\Override]
  protected function setUp(): void {
    echo 'setUp';
  }
}

final class TraitTestCase extends BaseTestCase {
  use Hooks;
}

final class SuppressedTestCase extends BaseTestCase {
  /**
   * @psalm-suppress MissingParentCall
   */
  #[\Override]
  protected function setUp(): void {
    echo 'setUp';
  }
}

final class ControlTestCase extends BaseTestCase {
  #[\Override]
  protected function setUp(): void {
    if (random_int(0, 1) === 1) {
      return;
    }
    echo 'setUp';
  }
}
