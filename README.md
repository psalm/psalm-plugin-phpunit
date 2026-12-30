<p align="center">
  <a href="https://psalm.dev"><img src=".github/img/psalm.svg" alt="Psalm" height="64"></a>
  &nbsp;&nbsp;
  <a href="https://phpunit.de"><img src=".github/img/phpunit.svg" alt="PHPUnit" height="64"></a>
</p>

<h1 align="center">Psalm PHPUnit plugin</h1>

<p align="center">
  <a href="https://packagist.org/packages/psalm/plugin-phpunit"><img src="https://img.shields.io/packagist/v/psalm/plugin-phpunit.svg" alt="Packagist version"></a>
  <a href="https://packagist.org/packages/psalm/plugin-phpunit"><img src="https://img.shields.io/packagist/dt/psalm/plugin-phpunit.svg" alt="Packagist downloads"></a>
  <a href="https://github.com/psalm/psalm-plugin-phpunit/actions/workflows/ci.yml"><img src="https://github.com/psalm/psalm-plugin-phpunit/actions/workflows/ci.yml/badge.svg" alt="CI"></a>
  <a href="https://shepherd.dev/github/psalm/psalm-plugin-phpunit"><img src="https://shepherd.dev/github/psalm/psalm-plugin-phpunit/coverage.svg" alt="Type coverage"></a>
</p>

Teaches [Psalm](https://psalm.dev) the conventions of [PHPUnit](https://phpunit.de), so analysing your test suite stops producing false positives.

## Installation

**Psalm 7:** nothing to install. The plugin ships with Psalm and is enabled automatically when your `composer.json` requires `phpunit/phpunit` (see [`loadLibraryPlugins`](https://psalm.dev/docs/running_psalm/configuration/#loadlibraryplugins)).

**Psalm 6 and older:**

```bash
composer require --dev psalm/plugin-phpunit
vendor/bin/psalm-plugin enable psalm/plugin-phpunit
```

## Features

Plugin issues are suppressed by name: `<PluginIssue name="MissingParentCall" errorLevel="suppress"/>`.

### Data providers and datasets

Providers (`#[DataProvider]`, `#[DataProviderExternal]`, `#[DataProviderClosure]`) and their datasets, as well as `#[TestWith]` and `#[TestWithJson]` datasets, are checked against the test method. A provider that is not `public static` is an `InvalidDataProvider`. Named datasets are matched to parameters by name (`InvalidNamedArgument`, `TooFewArguments`). Parameters take the types of provider datasets, and without a provider those of `#[TestWith]` and `#[TestWithJson]` data, without literal values.

```php
public static function amounts(): iterable
{
    yield [100];
    yield ['100'];
}

#[DataProvider('amounts')] // InvalidArgument
#[TestWith([200])] // IgnoredTestWith
public function testAmount(int $cents): void {}

#[DataProvider('amunts')] // UndefinedMethod
public function testTypo(int $cents): void {}

#[TestWith([PHP_INT_MAX])] // no issue
#[TestWith(['100'])] // InvalidArgument
#[TestWithJson('[]')] // TooFewArguments
public function testLimit(int $cents): void {}

#[TestWith([100, 'EUR'])] // TooManyArguments, on PHPUnit 12.2 and newer
public function testRound(int $cents): void {}

public static function refunds(): array
{
    return [];
}

#[DataProvider('refunds')] // InvalidDataProvider
public function testRefund(int $cents): void {}
```

```php
#[TestWith([['cents' => 100]])]
public function testPrice(array $row): void
{
    number_format($row['cents']); // no issue, $row is an array{cents: int}
}
```

A provider that a subclass implements or overrides for an inherited test is checked too.

```php
abstract class PriceTest extends TestCase
{
    /** @return iterable<array<mixed>> */
    abstract public static function amounts(): iterable;

    #[DataProvider('amounts')] // MixedArgument, the declared datasets are mixed
    public function testAmount(int $cents): void {}
}

final class EuroPriceTest extends PriceTest
{
    public static function amounts(): array { return [['100']]; } // InvalidArgument
}

final class YenPriceTest extends PriceTest
{
    public static function amounts(): array { return [[]]; } // TooFewArguments
}

final class PoundPriceTest extends PriceTest
{
    public static function amounts(): array { return []; } // InvalidDataProvider
}
```

Psalter makes a provider `public static`, also one of a parent or another class. It keeps providers that may need an instance, override a method or are overridden, and those of traits.

```bash
vendor/bin/psalter --issues=InvalidDataProvider
```

```php
private function amounts(): array { return [[1]]; } // fixed
public function orders(): array { return [[$this->order()]]; } // not fixed, uses $this
```

### Test discovery and unused code

Tests, providers and `TestCase` classes are not unused code. Neither is what PHPUnit calls through reflection: TestDox formatters, the comparison method of `assertObjectEquals()` and the extensions of `phpunit.xml`. Properties set in `setUp()` or a `#[Before]` method are initialized (no `MissingConstructor`). Exceptions declared by PHPUnit's API are not `MissingThrowsDocblock`.

The code of the test suites of `phpunit.xml` and the test cases are [internal](https://psalm.dev/docs/annotating_code/supported_annotations/#psalm-internal), so they aren't part of a library's API with [`markAllNonInternalCodeAsApi`](https://psalm.dev/docs/running_psalm/configuration/#markallnoninternalcodeasapi). Mark a test case shipped for the users of a library to extend with [`@api`](https://psalm.dev/docs/annotating_code/supported_annotations/#api-psalm-api) to keep it in the API.

```php
namespace Lib;

new \Tests\Helper(); // InternalClass, if tests/ is a test suite
new \Tests\Database(); // no issue, if test code without a namespace (tests/bootstrap.php) names the class too
```

```php
$this->expectException(InvalidArgumentException::class);
strtoupper($name); // no UnusedFunctionCall
```

### Coverage targets

Classes, methods and functions in coverage attributes must exist.

```php
#[CoversMethod(Invoice::class, 'totl')] // UndefinedMethod
#[CoversFunction('format_money')] // UndefinedFunction
```

### Assertion suggestions

Assertions that a dedicated one expresses better are reported as `UnspecificNullAssertion`, `UnspecificBooleanAssertion`, `UnspecificCountAssertion`, `UnspecificEqualsAssertion` and `UnspecificEmptyAssertion`. They are errors at `errorLevel="1"` and info at higher levels.

```php
self::assertSame(null, $maybe); // UnspecificNullAssertion
self::assertSame(true, $flag); // UnspecificBooleanAssertion
self::assertSame(3, count($items)); // UnspecificCountAssertion
self::assertSame(count($items), $int); // no issue, count() is the expected value
self::assertEquals(1, $int); // UnspecificEqualsAssertion
self::assertEmpty($int); // UnspecificEmptyAssertion: assertSame(0, $int)
self::assertNotEmpty($flag); // UnspecificEmptyAssertion: assertTrue($flag)
self::assertEmpty($string); // no issue
```

Psalter fixes them. It fixes a count comparison only when the count comes second and the value is certainly an array or `Countable`. It fixes nothing in a trait for count comparisons and empty assertions, and no empty assertion on a nullsafe receiver or one that may not be a test case.

```bash
vendor/bin/psalter --issues=UnspecificNullAssertion,UnspecificBooleanAssertion,UnspecificCountAssertion,UnspecificEqualsAssertion,UnspecificEmptyAssertion
```

```php
self::assertCount(3, $items); // fixed
self::assertSame(3, count($mixed)); // not fixed, may not be countable
self::assertSame(count($items), 3); // not fixed, other argument order
```

### Mocks and doubles

Methods configured on a mock or stub must exist on the mocked class. So must the names given to `createPartialMock()`, `onlyMethods()` or a `createConfigured*()` factory. A `willReturn()` value must fit the native return type of the method. Intersection doubles and Prophecy calls get their proper types.

```php
$mailer = $this->createMock(Mailer::class);
$mailer->method('sendd'); // UndefinedMethod

$this->createPartialMock(Mailer::class, ['sendd']); // UndefinedMethod
$this->createConfiguredStub(Mailer::class, ['sendd' => true]); // UndefinedMethod

$mailer->method('send')->willReturn(true); // no issue, send() returns bool
$mailer->method('send')->willReturn(1); // InvalidArgument
```

### Docblock metadata

PHPUnit 12 and newer ignore docblock metadata, so it is an `IgnoredDocblockMetadata`.

```php
/** @test */ // IgnoredDocblockMetadata
public function itWorks(): void {}
```

PHPUnit 11 and older aren't supported, and Composer doesn't install the plugin next to them. If Psalm has its own directory (`tools/psalm`), it still enables the plugin. The tags then count as used, but nothing checks them.

```php
/** @dataProvider amounts */ // no issue, on PHPUnit 11 and older
public function testAmount(int $cents): void {}

public function amounts(): array { return [['100']]; } // no issue, on PHPUnit 11 and older
```

### Parent calls in hooks

When a base test case declares `setUp()`, `tearDown()` or another fixture hook, overrides must call `parent::`, or they are a `MissingParentCall`. The call may be in a helper method or in an aliased trait method.

```php
final class OrderTest extends DatabaseTestCase
{
    protected function setUp(): void {} // MissingParentCall
}
```

Psalter adds the call last in `tearDown()` and `tearDownAfterClass()`, first in the other hooks. It keeps trait methods, and tear down hooks with a `return`, `throw`, `exit` or `goto`.

```bash
vendor/bin/psalter --issues=MissingParentCall
```

```php
protected function tearDown(): void
{
    $this->order = null;
    parent::tearDown(); // added
}
```

### `#[\Override]` on fixture methods

A `parent::` call already shows that a fixture method (`setUp()`, `tearDown()`, `setUpBeforeClass()`, `tearDownAfterClass()`, `assertPreConditions()`, `assertPostConditions()`) is an override. Set `ensureOverrideAttributeOnFixtureMethods` to `false` (the default is `true`) to not require the attribute there. Psalter doesn't add it either.

```xml
<plugins>
    <pluginClass class="Psalm\PhpUnitPlugin\Plugin">
        <ensureOverrideAttributeOnFixtureMethods value="false"/>
    </pluginClass>
</plugins>
```

```php
final class OrderTest extends TestCase
{
    protected function setUp(): void // no issue
    {
        parent::setUp();
    }

    protected function tearDown(): void {} // MissingOverrideAttribute
}
```

### Taint analysis

The [taint analysis](https://psalm.dev/docs/security_analysis/) doesn't follow test code: the directories named `tests` or `test` that hold a test suite of `phpunit.xml`.

```php
// src/Signer.php
hash_hmac('sha256', $text, $this->key); // no TaintedHardcodedSecret for the key below
echo $_GET['name']; // TaintedHtml

// tests/SignerTest.php
new Signer('secret'); // not followed into src/
```

Set `trackTaintsInTests` to `true` (the default is `false`) to follow test code too.

```xml
<pluginClass class="Psalm\PhpUnitPlugin\Plugin">
    <trackTaintsInTests value="true"/>
</pluginClass>
```

### Type narrowing

Assertions narrow their arguments (`assertNotEmpty()` turns `?Customer` into `Customer`), also when that depends on the value of another argument.

```php
self::assertNotEmpty($customer);
$customer->name(); // no issue

self::assertArrayHasKey('id', $row); // array{id?: int} becomes array{id: int}
self::assertCount(2, $items); // list<Item> becomes list{Item, Item}
self::assertEmpty($errors); // list<string> becomes array<never, never>
self::assertContains($currency, ['EUR', 'USD']); // string becomes 'EUR'|'USD'
self::assertGreaterThan(0, $total); // int becomes int<1, max>
self::assertNotSame(Status::New, $status); // Status without Status::New
```

`assertArrayNotHasKey()`, `assertNotCount()`, `assertGreaterThanOrEqual()`, `assertLessThan()` and `assertLessThanOrEqual()` work the same way. `ArrayAccess`, `Countable` and `Traversable` objects keep their type.

## License

MIT
