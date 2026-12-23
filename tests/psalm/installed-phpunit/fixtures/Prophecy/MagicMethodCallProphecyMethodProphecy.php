<?php

// Magic method call on a prophecy is a MethodProphecy

namespace Prophecy\MagicMethodCallProphecyMethodProphecy;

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
  use ProphecyTrait;

  public function testSomething(): void {
    $response = $this->prophesize(Resp::class);
    $response->getStatusCode()->shouldBeCalled()->willReturn(202);
    $response->getStatusCode()->willReturn(200);
  }
}
