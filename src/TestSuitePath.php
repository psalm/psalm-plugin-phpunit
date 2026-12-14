<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin;

/**
 * @internal
 */
final class TestSuitePath
{
    private function __construct(
        private readonly string $path,
        private readonly string $file_name_prefix,
        private readonly string $file_name_suffix,
    ) {}

    public static function file(string $path): self
    {
        return new self($path, '', '');
    }

    public static function wholeDirectory(string $path): self
    {
        return new self($path, '', '');
    }

    public static function directoryOfFilesNamed(string $path, string $prefix, string $suffix): self
    {
        return new self($path, $prefix, $suffix);
    }

    public function contains(string $file_path): bool
    {
        if ($file_path === $this->path) {
            return true;
        }

        if (!\str_starts_with($file_path, $this->path . \DIRECTORY_SEPARATOR)) {
            return false;
        }

        $file_name = \basename($file_path);

        return \str_starts_with($file_name, $this->file_name_prefix)
            && \str_ends_with($file_name, $this->file_name_suffix);
    }
}
