<?php

// Vendor @throws contracts of ObjectProphecy stay visible

namespace Prophecy\VendorThrowsContractsObjectProphecyStayVisible;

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
    // error: MissingThrowsDocblock "Prophecy\Exception\Doubler\DoubleException is thrown but not caught - please either catch or add a @throws annotation"
    // error: MissingThrowsDocblock "Prophecy\Exception\Doubler\InterfaceNotFoundException is thrown but not caught - please either catch or add a @throws annotation"
    $response = $this->prophesize(Resp::class);
    // error: MissingThrowsDocblock "Prophecy\Exception\Prophecy\ObjectProphecyException is thrown but not caught - please either catch or add a @throws annotation"
    takesResp($response->reveal());
  }
}
