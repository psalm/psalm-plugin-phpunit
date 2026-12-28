<?php

// Psalter keeps data providers that other declarations or PHPUnit depend on, and suppressed ones

namespace DataProviders\PsalterKeepsDataProvidersOtherDeclarationsPHPUnitDepend;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

abstract class ParentTestCase extends TestCase {
  public function provide(): array {
    return [[1]];
  }

  #[DataProvider('provide')]
  public function testIt(int $int): void {
    $this->assertSame(1, $int);
  }
}

final class OverridesTestCase extends ParentTestCase {
  #[\Override]
  public function provide(): array {
    return [[1]];
  }

  #[DataProvider('provide')]
  public function testIt(int $int): void {
    $this->assertSame(1, $int);
  }
}

interface Provides {
  public function provide(): array;
}

final class ImplementsTestCase extends TestCase implements Provides {
  #[\Override]
  public function provide(): array {
    return [[1]];
  }

  #[DataProvider('provide')]
  public function testIt(int $int): void {
    $this->assertSame(1, $int);
  }
}

trait RequiresProvider {
  abstract public function provide(): array;
}

final class ImplementsTraitTestCase extends TestCase {
  use RequiresProvider;

  public function provide(): array {
    return [[1]];
  }

  #[DataProvider('provide')]
  public function testIt(int $int): void {
    $this->assertSame(1, $int);
  }
}

trait ProvidesInTrait {
  public function provide(): array {
    return [[1]];
  }
}

final class UsesTraitTestCase extends TestCase {
  use ProvidesInTrait;

  #[DataProvider('provide')]
  public function testIt(int $int): void {
    $this->assertSame(1, $int);
  }
}

final class RunByPhpUnitTestCase extends TestCase {
  private function testData(): array {
    return [[1]];
  }

  #[DataProvider('testData')]
  public function testIt(int $int): void {
    $this->assertSame(1, $int);
  }
}

final class CommentTestCase extends TestCase {
  final /* why */ public function provide(): array {
    return [[1]];
  }

  #[DataProvider('provide')]
  public function testIt(int $int): void {
    $this->assertSame(1, $int);
  }
}

/**
 * @psalm-suppress InvalidDataProvider
 */
final class SuppressedTestCase extends TestCase {
  public function provide(): array {
    return [[1]];
  }

  #[DataProvider('provide')]
  public function testIt(int $int): void {
    $this->assertSame(1, $int);
  }
}

final class ControlTestCase extends TestCase {
  private function control(): array {
    return [[1]];
  }

  #[DataProvider('control')]
  public function testIt(int $int): void {
    $this->assertSame(1, $int);
  }
}
