<?php

// prophesize() without ProphecyTrait is reported

namespace Prophecy\ProphesizeWithoutProphecyTraitReported;

use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;

/** @psalm-mutable */
interface Resp {
  /** @psalm-impure */
  public function getStatusCode(): int;
}

/** @psalm-impure */
function takesResp(Resp $_r): void {}

final class MyTestCase extends TestCase
{
  public function testSomething(): void {
    // error: UndefinedMethod "Method Prophecy\ProphesizeWithoutProphecyTraitReported\MyTestCase::prophesize does not exist"
    $this->prophesize(Resp::class);
  }
}
