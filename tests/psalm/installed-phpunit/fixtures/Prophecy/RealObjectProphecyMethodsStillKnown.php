<?php

// Real ObjectProphecy methods are still known

namespace Prophecy\RealObjectProphecyMethodsStillKnown;

use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;

/** @psalm-mutable */
interface Resp {
  /** @psalm-impure */
  public function getStatusCode(): int;
}

/** @psalm-impure */
function takesResp(Resp $_r): void {}

interface Extra {}

final class MyTestCase extends TestCase
{
  use ProphecyTrait;

  public function testSomething(): void {
    $response = $this->prophesize(Resp::class);
    $response->willImplement(Extra::class);
    $response->willBeConstructedWith([]);
    $response->getStatusCode()->willReturn(200);
    $response->checkProphecyMethodsPredictions();
  }
}
