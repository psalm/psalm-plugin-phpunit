<?php

// The taint analysis doesn't follow the code of the test suites, and still follows everything else

namespace TestCodeIsLeftOutOfTheTaintAnalysis;

final class Page
{
    public function __construct(private string $key) {}

    /** @psalm-taint-sink html $html */
    public function show(string $html): void // only a test passes input
    {
        echo $html;
    }

    public function sign(string $text): string
    {
        return hash_hmac('sha256', $text, $this->key); // only a test passes a literal key
    }

    /** @psalm-taint-source input */
    public static function input(): string
    {
        return '';
    }
}

echo Page::input(); // error: TaintedHtml "Detected tainted HTML", TaintedTextWithQuotes "Detected tainted text with possible quotes"
