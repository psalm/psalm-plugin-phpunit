<?php

// A willReturn() value the method can never return is reported

namespace MockMethod\WillReturnValueMethodCanNeverReturnReported;

use PHPUnit\Framework\TestCase;

/** @psalm-mutable */
interface Repo {
  /** @psalm-impure */
  public function find(): string;

  /** @psalm-impure */
  public function clear(): void;

  /** @psalm-impure */
  public function abort(): never;

  /** @psalm-impure */
  public function ratio(): float;
}

/** @psalm-immutable */
trait Copies {
  /** @psalm-pure */
  public function copy(): self { return new static(); }
}

/** @psalm-immutable */
final class Money {
  use Copies;

  /** @psalm-pure */
  public function __construct() {}

  /** @psalm-pure */
  public function zero(): static { return new static(); }
}

/** @psalm-mutable */
interface Named {}

final class Unrelated {}

final class MyTestCase extends TestCase {
  /**
   * @template T of int
   * @param T $number
   */
  public function testValues(bool $flag, mixed $mixed, int $number): void {
    $repo = $this->createMock(Repo::class);
    // error: InvalidArgument "Mocked method MockMethod\WillReturnValueMethodCanNeverReturnReported\Repo::find() has the return type string and can never return 42"
    $repo->method('find')->willReturn(42);
    // error: InvalidArgument "Mocked method MockMethod\WillReturnValueMethodCanNeverReturnReported\Repo::find() has the return type string and can never return null"
    $repo->expects($this->once())->method('find')->willReturn(null);
    // error: InvalidArgument "Mocked method MockMethod\WillReturnValueMethodCanNeverReturnReported\Repo::find() has the return type string and can never return true"
    $repo->expects($this->once())->method('find')->with()->willReturn(true);
    // error: InvalidArgument "Mocked method MockMethod\WillReturnValueMethodCanNeverReturnReported\Repo::clear() has the return type void and can never return null"
    $repo->method('clear')->willReturn(null);
    // error: InvalidArgument "Mocked method MockMethod\WillReturnValueMethodCanNeverReturnReported\Repo::abort() has the return type never and can never return null"
    $repo->method('abort')->willReturn(null);
    // error: InvalidArgument "Mocked method MockMethod\WillReturnValueMethodCanNeverReturnReported\Repo::ratio() has the return type float and can never return 1"
    $repo->method('ratio')->willReturn(1);
    // error: InvalidArgument "Mocked method MockMethod\WillReturnValueMethodCanNeverReturnReported\Repo::FIND() has the return type string and can never return 7"
    // error: InvalidArgument "Mocked method MockMethod\WillReturnValueMethodCanNeverReturnReported\Repo::FIND() has the return type string and can never return 8"
    $repo->method('FIND')->willReturn('ok', 7, 'ok', 8);
    // error: InvalidArgument "Mocked method MockMethod\WillReturnValueMethodCanNeverReturnReported\Repo::find() has the return type string and can never return 1|false"
    $repo->method('find')->willReturn($flag ? 1 : false);
    // error: InvalidArgument "Mocked method MockMethod\WillReturnValueMethodCanNeverReturnReported\Repo::clear() has the return type void and can never return mixed"
    $repo->method('clear')->willReturn($mixed);
    // error: InvalidArgument "Mocked method MockMethod\WillReturnValueMethodCanNeverReturnReported\Repo::find() has the return type string and can never return T:fn-mockmethod\willreturnvaluemethodcanneverreturnreported\mytestcase::testvalues as int"
    $repo->method('find')->willReturn($number);

    $intersection = $this->createStubForIntersectionOfInterfaces([Repo::class, Named::class]);
    // error: InvalidArgument "Mocked method MockMethod\WillReturnValueMethodCanNeverReturnReported\Repo&MockMethod\WillReturnValueMethodCanNeverReturnReported\Named::find() has the return type string and can never return 4"
    $intersection->method('find')->willReturn(4);

    $money = $this->createStub(Money::class);
    // error: InvalidArgument "Mocked method MockMethod\WillReturnValueMethodCanNeverReturnReported\Money::zero() has the return type MockMethod\WillReturnValueMethodCanNeverReturnReported\Money and can never return MockMethod\WillReturnValueMethodCanNeverReturnReported\Unrelated"
    $money->method('zero')->willReturn(new Unrelated());
    // error: InvalidArgument "Mocked method MockMethod\WillReturnValueMethodCanNeverReturnReported\Money::copy() has the return type MockMethod\WillReturnValueMethodCanNeverReturnReported\Money and can never return MockMethod\WillReturnValueMethodCanNeverReturnReported\Unrelated"
    $money->method('copy')->willReturn(new Unrelated());

    /** @psalm-suppress InvalidArgument */
    $repo->method('find')->willReturn(2);
    // error: InvalidArgument "Mocked method MockMethod\WillReturnValueMethodCanNeverReturnReported\Repo::find() has the return type string and can never return 3"
    $repo->method('find')->willReturn(3);

    $gaps = $this->createStub(Gaps::class);
    // error: InvalidArgument "Mocked method MockMethod\WillReturnValueMethodCanNeverReturnReported\Gaps::twin() has the return type MockMethod\WillReturnValueMethodCanNeverReturnReported\Gaps and can never return MockMethod\WillReturnValueMethodCanNeverReturnReported\Unrelated"
    $gaps->method('twin')->willReturn(new Unrelated());
    // error: InvalidArgument "Mocked method MockMethod\WillReturnValueMethodCanNeverReturnReported\Gaps::up() has the return type MockMethod\WillReturnValueMethodCanNeverReturnReported\Root and can never return MockMethod\WillReturnValueMethodCanNeverReturnReported\Unrelated"
    $gaps->method('up')->willReturn(new Unrelated());
    // error: InvalidArgument "Mocked method MockMethod\WillReturnValueMethodCanNeverReturnReported\Gaps::yes() has the return type true and can never return false"
    $gaps->method('yes')->willReturn(false);
    // error: InvalidArgument "Mocked method MockMethod\WillReturnValueMethodCanNeverReturnReported\Gaps::no() has the return type false and can never return true"
    $gaps->method('no')->willReturn(true);
    // error: InvalidArgument "Mocked method MockMethod\WillReturnValueMethodCanNeverReturnReported\Gaps::dnf() has the return type MockMethod\WillReturnValueMethodCanNeverReturnReported\Named&MockMethod\WillReturnValueMethodCanNeverReturnReported\Tagged|int and can never return 'one'"
    $gaps->method('dnf')->willReturn('one');
    // error: InvalidArgument "Mocked method MockMethod\WillReturnValueMethodCanNeverReturnReported\Gaps::primitive() has the return type scalar and can never return array<never, never>"
    $gaps->method('primitive')->willReturn([]);

    $root = $this->createStub(Root::class);
    // error: InvalidArgument "Mocked method MockMethod\WillReturnValueMethodCanNeverReturnReported\Root::optional() has the return type MockMethod\WillReturnValueMethodCanNeverReturnReported\Root|null and can never return MockMethod\WillReturnValueMethodCanNeverReturnReported\Unrelated"
    $root->method('optional')->willReturn(new Unrelated());
    // error: InvalidArgument "Mocked method MockMethod\WillReturnValueMethodCanNeverReturnReported\Root::either() has the return type MockMethod\WillReturnValueMethodCanNeverReturnReported\Root|int and can never return MockMethod\WillReturnValueMethodCanNeverReturnReported\Money&PHPUnit\Framework\MockObject\Stub"
    $root->method('either')->willReturn($money);
  }
}

/** @psalm-immutable */
trait Twins {
  /** @psalm-pure */
  public function twin(): static { return new static(); }
}

/** @psalm-immutable */
class Root {
  /** @psalm-mutation-free */
  public function optional(): ?static { return $this; }

  /** @psalm-mutation-free */
  public function either(): static|int { return $this; }
}

/** @psalm-immutable */
final class Gaps extends Root {
  use Twins;

  public function __construct() {}

  /** @psalm-pure */
  public function up(): parent { return new parent(); }

  /** @psalm-pure */
  public function yes(): true { return true; }

  /** @psalm-pure */
  public function no(): false { return false; }

  /** @psalm-pure */
  public function dnf(): (Named&Tagged)|int { return 1; }

  /** @psalm-pure */
  public function primitive(): int|float|string|bool { return 1; }
}

/** @psalm-mutable */
interface Tagged {}
