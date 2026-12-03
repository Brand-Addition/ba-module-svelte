<?php

declare(strict_types=1);

namespace BA\Svelte\Model\Dto;

final class NpmDependency implements \JsonSerializable
{
    public function __construct(
        public readonly string $name,
        public readonly string $version,
    ) {
    }

    /**
     * @param array<string, string> $config - Only one item, key goes to $name and value goes to $version.
     * @return NpmDependency
     * @throws \InvalidArgumentException
     */
    public static function fromArray(array $config): self
    {
        if (count($config) !== 1) {
            throw new \InvalidArgumentException("Only one item, key goes to \$name and value goes to \$version.");
        }

        foreach ($config as $name => $version) {
            return new NpmDependency($name, $version);
        }
        throw new \InvalidArgumentException("Only one item, key goes to \$name and value goes to \$version.");
    }

    /**
     * @return array{
     *     name:string,
     *     component:string,
     * }
     */
    public function jsonSerialize(): array
    {
        return [
            $this->name => $this->version,
        ];
    }
}
