<?php

// PHPUnit 12 reports each docblock tag PHPUnit 11 reads

namespace DocblockMetadata\PHPUnit12ReportsEachDocblockTagPHPUnit11Reads;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /** @after x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @after docblock tag, use #[After] instead"
  public function method1(): void {}

  /** @afterClass x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @afterClass docblock tag, use #[AfterClass] instead"
  public function method2(): void {}

  /** @backupGlobals x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @backupGlobals docblock tag, use #[BackupGlobals] instead"
  public function method3(): void {}

  /** @backupStaticAttributes x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @backupStaticAttributes docblock tag, use #[BackupStaticProperties] instead"
  public function method4(): void {}

  /** @backupStaticProperties x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @backupStaticProperties docblock tag, use #[BackupStaticProperties] instead"
  public function method5(): void {}

  /** @before x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @before docblock tag, use #[Before] instead"
  public function method6(): void {}

  /** @beforeClass x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @beforeClass docblock tag, use #[BeforeClass] instead"
  public function method7(): void {}

  /** @covers x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @covers docblock tag, use #[CoversClass], #[CoversMethod] or #[CoversFunction] instead"
  public function method8(): void {}

  /** @coversDefaultClass x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @coversDefaultClass docblock tag, use #[CoversClass] instead"
  public function method9(): void {}

  /** @coversNothing x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @coversNothing docblock tag, use #[CoversNothing] instead"
  public function method10(): void {}

  /** @dataProvider x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @dataProvider docblock tag, use #[DataProvider] or #[DataProviderExternal] instead"
  public function method11(): void {}

  /** @depends x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @depends docblock tag, use #[Depends] or #[DependsExternal] instead"
  public function method12(): void {}

  /** @doesNotPerformAssertions x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @doesNotPerformAssertions docblock tag, use #[DoesNotPerformAssertions] instead"
  public function method13(): void {}

  /** @excludeGlobalVariableFromBackup x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @excludeGlobalVariableFromBackup docblock tag, use #[ExcludeGlobalVariableFromBackup] instead"
  public function method14(): void {}

  /** @excludeStaticPropertyFromBackup x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @excludeStaticPropertyFromBackup docblock tag, use #[ExcludeStaticPropertyFromBackup] instead"
  public function method15(): void {}

  /** @group x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @group docblock tag, use #[Group] instead"
  public function method16(): void {}

  /** @large x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @large docblock tag, use #[Large] instead"
  public function method17(): void {}

  /** @medium x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @medium docblock tag, use #[Medium] instead"
  public function method18(): void {}

  /** @postCondition x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @postCondition docblock tag, use #[PostCondition] instead"
  public function method19(): void {}

  /** @preCondition x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @preCondition docblock tag, use #[PreCondition] instead"
  public function method20(): void {}

  /** @preserveGlobalState x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @preserveGlobalState docblock tag, use #[PreserveGlobalState] instead"
  public function method21(): void {}

  /** @requires x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @requires docblock tag, use #[RequiresPhp], #[RequiresPhpExtension], #[RequiresOperatingSystem] or another #[Requires*] instead"
  public function method22(): void {}

  /** @runClassInSeparateProcess x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @runClassInSeparateProcess docblock tag, use #[RunClassInSeparateProcess] instead"
  public function method23(): void {}

  /** @runInSeparateProcess x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @runInSeparateProcess docblock tag, use #[RunInSeparateProcess] instead"
  public function method24(): void {}

  /** @runTestsInSeparateProcesses x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @runTestsInSeparateProcesses docblock tag, use #[RunTestsInSeparateProcesses] instead"
  public function method25(): void {}

  /** @small x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @small docblock tag, use #[Small] instead"
  public function method26(): void {}

  /** @test x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @test docblock tag, use #[Test] instead"
  public function method27(): void {}

  /** @testdox x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @testdox docblock tag, use #[TestDox] instead"
  public function method28(): void {}

  /** @testWith x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @testWith docblock tag, use #[TestWith] or #[TestWithJson] instead"
  public function method29(): void {}

  /** @ticket x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @ticket docblock tag, use #[Ticket] instead"
  public function method30(): void {}

  /** @uses x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @uses docblock tag, use #[UsesClass], #[UsesMethod] or #[UsesFunction] instead"
  public function method31(): void {}

  /** @usesDefaultClass x */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @usesDefaultClass docblock tag, use #[UsesClass] instead"
  public function method32(): void {}
}
