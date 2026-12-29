<?php

namespace CliOnly\ApiCodeTestSuitesMayRunOutsideCommandLine;

/** @api */
final class Preview
{
    public static function show(): string
    {
        return PreviewTest::render(); // error: CliOnlyCall "PreviewTest::render() only runs from the command line"
    }
}

/** @api */
function preview(): string
{
    return PreviewTest::render(); // error: CliOnlyCall "PreviewTest::render() only runs from the command line"
}

trait CreatesPreview
{
    public function preview(): object
    {
        return new class {
            public function show(): string
            {
                return PreviewTest::render(); // error: CliOnlyCall "PreviewTest::render() only runs from the command line"
            }
        };
    }
}

final class Helper
{
    public function preview(): object
    {
        return new class {
            public function show(): string
            {
                return PreviewTest::render();
            }
        };
    }
}
