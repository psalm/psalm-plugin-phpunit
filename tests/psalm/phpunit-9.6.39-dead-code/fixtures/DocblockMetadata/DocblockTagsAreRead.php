<?php

// PHPUnit 11 and older read docblock tags

namespace DocblockMetadata\DocblockTagsAreRead;

use PHPUnit\Framework\TestCase;

final class Rows
{
    /**
     * @return list<array{int}>
     * @psalm-pure
     */
    public static function rows(): array
    {
        return [[1]];
    }

    /** @psalm-pure */
    // error: PossiblyUnusedMethod "Cannot find any calls to method DocblockMetadata\DocblockTagsAreRead\Rows::unused"
    public static function unused(): int
    {
        return 1;
    }
}

enum Cases
{
    /**
     * @return list<array{int}>
     * @psalm-pure
     */
    public static function rows(): array
    {
        return [[1]];
    }
}

final class MyTestCase extends TestCase
{
    private \DateTimeImmutable $now;

    /**
     * @before
     */
    public function freeze(): void
    {
        $this->now = new \DateTimeImmutable();
    }

    /**
     * @after
     */
    public function cleanUp(): void {}

    /**
     * @test
     */
    public function itWorks(): void
    {
        $this->assertGreaterThan(0, $this->now->getTimestamp());
    }

    /**
     * @dataProvider provide
     * @dataProvider provideFromInstance()
     * @dataProvider \DocblockMetadata\DocblockTagsAreRead\Rows::rows
     * @dataProvider \DocblockMetadata\DocblockTagsAreRead\Cases::rows
     * @dataProvider missing
     * @dataProvider \Missing::rows
     */
    public function testProvided(int $number): void
    {
        $this->assertSame(1, $number);
    }

    /**
     * @return list<array{int}>
     * @psalm-pure
     */
    public static function provide(): array
    {
        return [[1]];
    }

    /**
     * @return list<array{int}>
     * @psalm-pure
     */
    public function provideFromInstance(): array
    {
        return [[1]];
    }

    // error: PossiblyUnusedMethod "Cannot find any calls to method DocblockMetadata\DocblockTagsAreRead\MyTestCase::forgotten"
    public function forgotten(): void {}
}
