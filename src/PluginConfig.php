<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin;

/**
 * The options of the plugin's <pluginClass> element.
 *
 * @internal
 */
final class PluginConfig
{
    /** @psalm-mutation-free */
    private function __construct(
        public readonly bool $ensureOverrideAttributeOnFixtureMethods,
        public readonly bool $trackTaintsInTests,
    ) {}

    public static function fromXml(?\SimpleXMLElement $config): self
    {
        return new self(
            ensureOverrideAttributeOnFixtureMethods: self::bool($config, 'ensureOverrideAttributeOnFixtureMethods', true),
            trackTaintsInTests: self::bool($config, 'trackTaintsInTests', false),
        );
    }

    private static function bool(?\SimpleXMLElement $config, string $name, bool $default): bool
    {
        if ($config === null || !isset($config->{$name})) {
            return $default;
        }

        /** @var \SimpleXMLElement $option */
        $option = $config->{$name};
        $value = (string) $option['value'];

        return match ($value) {
            'true' => true,
            'false' => false,
            default => throw new \InvalidArgumentException(
                \sprintf("Invalid value '%s' of <%s>. Valid values: 'true', 'false'.", $value, $name),
            ),
        };
    }
}
