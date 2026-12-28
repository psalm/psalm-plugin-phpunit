<?php

// Existing targets of #[CoversMethod] and #[CoversFunction] are not reported

namespace CoversTargets\ExistingTargetsCoversMethodCoversFunctionNotReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\CoversMethod;

/** @psalm-pure */
abstract class Base {
  /** @psalm-pure */
  public function inherited(): int {
    return 1;
  }
}

/** @psalm-pure */
trait Helper {
  /** @psalm-pure */
  public function fromTrait(): int {
    return 2;
  }
}

/** @psalm-pure */
interface Contract {
  /** @psalm-pure */
  public function declared(): int;
}

/** @psalm-pure */
final class Subject extends Base implements Contract {
  use Helper;

  /** @psalm-pure */
  #[\Override]
  public function declared(): int {
    return 3;
  }

  /** @psalm-pure */
  protected function hidden(): int {
    return 4;
  }

  /** @psalm-pure */
  public function MixedCase(): int {
    return 5;
  }
}

/** @psalm-pure */
function helper(): int {
  return 1;
}

#[CoversMethod(Subject::class, 'inherited')]
#[CoversMethod(Subject::class, 'fromTrait')]
#[CoversMethod(Contract::class, 'declared')]
#[CoversMethod(Subject::class, 'hidden')]
#[CoversMethod(Subject::class, 'mixedcase')]
#[CoversMethod(methodName: 'declared', className: Subject::class)]
#[CoversFunction('CoversTargets\ExistingTargetsCoversMethodCoversFunctionNotReported\helper')]
#[CoversFunction('\CoversTargets\ExistingTargetsCoversMethodCoversFunctionNotReported\helper')]
final class MyTestCase extends TestCase {
  /** @psalm-capabilities read-props */
  public function testSomething(): void {}
}
