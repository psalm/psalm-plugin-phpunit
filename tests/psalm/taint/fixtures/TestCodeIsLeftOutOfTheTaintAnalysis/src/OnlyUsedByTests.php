<?php

namespace TestCodeIsLeftOutOfTheTaintAnalysis;

trait OnlyUsedByTests
{
    public function render(): void
    {
        echo Page::input(); // error: TaintedHtml "Detected tainted HTML", TaintedTextWithQuotes "Detected tainted text with possible quotes"
    }
}
