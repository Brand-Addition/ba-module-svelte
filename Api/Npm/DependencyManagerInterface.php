<?php
declare(strict_types=1);
namespace BA\Svelte\Api\Npm;

interface DependencyManagerInterface
{
    /**
     * @param string $module - needs to be in format like `BA_Svelte`. It matches the key in npm.xml
     * @return list<string> output
     */
    public function ensureDependenciesAreInstalled(
        string $packagesJsonDirectory,
        string $module,
        bool $showAllOutput = false,
    ): array;

    /**
     * @param array<string,string> $env
     * @throws InvalidArgumentException
     */
    public function executeNpmScriptCommand(
        string $packagesJsonDirectory,
        string $command,
        array $env
    ): string;
}
