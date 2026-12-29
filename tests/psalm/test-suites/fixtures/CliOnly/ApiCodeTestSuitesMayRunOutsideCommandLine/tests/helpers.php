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

abstract class PreviewFactory
{
    public object $preview;

    public function __construct()
    {
        $this->preview = new class {
            public function __construct()
            {
                PreviewTest::render();
            }
        };
    }
}

final class Helper extends PreviewFactory
{
}
