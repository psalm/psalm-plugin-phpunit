<?php

namespace CliOnly\BySuffix;

final class Profile
{
    public function show(): void
    {
        if (isset($_GET['name']) && is_string($_GET['name'])) {
            // error: TaintedHtml "Detected tainted HTML", TaintedTextWithQuotes "Detected tainted text with possible quotes"
            echo $_GET['name'];
        }
    }
}
