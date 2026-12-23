<?php

// reveal() returns the prophesized type

namespace Prophecy\RevealReturnsProphesizedType;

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
    takesResp($response->reveal());
  }
}
