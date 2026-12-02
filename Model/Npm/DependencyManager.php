<?php
declare(strict_types=1);
namespace BA\Svelte\Model\Npm;

use InvalidArgumentException;

/**
 * Installs each area's dependency to node_modules_{AREA}.
 *
 * Call x() to delete the node_modules that arent needed, and rename the one that is.
 */
class DependencyManager
{
    public function ensureDependenciesAreInstalled(
        string $packagesJsonDirectory,
        bool $showAllOutput = false,
    ): array
    {
        $output = [];
        if ($this->hasBuildDependencies($packagesJsonDirectory)) {
            $output[] = 'NPM dependencies already installed.';
            return $output;
        }

        $output[] = 'Installing NPM dependencies.';

        if (is_file($packagesJsonDirectory . DIRECTORY_SEPARATOR . 'package-lock.json')) {
            $shellOutput = $this->runShellCommand(
                label: 'npm ci',
                command: 'cd %s && npm ci --ignore-scripts --audit-level=high',
                arguments: [$packagesJsonDirectory],
                packagesJsonDirectory: $packagesJsonDirectory
            );
            if ($showAllOutput) {
                $output[] = $shellOutput;
            }
            return $output;
        }

        $shellOutput = $this->runShellCommand(
            label: 'npm install',
            command: 'cd %s && npm install --ignore-scripts --audit-level=high',
            arguments: [$packagesJsonDirectory],
            packagesJsonDirectory: $packagesJsonDirectory
        );
        if ($showAllOutput) {
            $output[] = $shellOutput;
        }
        return $output;
    }

    /**
     * @param array<string,string> $env
     * @throws InvalidArgumentException
     */
    public function executeNpmScriptCommand(
        string $packagesJsonDirectory,
        string $command,
        array $env
    ): string {
        if (preg_match('/^[a-z-]+$/D', $command) !== 1) {
            throw new \InvalidArgumentException("Command of BA\Svelte\Model\Npm\DependencyManager::executeNpmScriptCommand() can only contain lowercase letters and hyphens.");
        }
        $envString = '';
        foreach($env as $key => $value) {
            if (preg_match('/^[A-Z_]+$/D', $key) !== 1) {
                throw new \InvalidArgumentException("Keys of parameter \$env of BA\Svelte\Model\Npm\DependencyManager::executeNpmScriptCommand() can only contain uppercase letters and underscores.");
            }
            if (str_contains($value, ' ')) {
                throw new \InvalidArgumentException("Values of parameter \$env of BA\Svelte\Model\Npm\DependencyManager::executeNpmScriptCommand() can't contain spaces.");
            }
            $envString = sprintf("%s %s=%s", $envString, $key, $value);
        }
        if(strlen($envString)) {

        }
        return $this->runShellCommand(
            label: 'npm run '.$command,
            command: 'cd %s && env SCD_ROOT=%s npm run %s',
            arguments: [$packagesJsonDirectory, $scdRoot, $command],
            packagesJsonDirectory: $packagesJsonDirectory,
        );
    }

    private function assertNpmIsAvailable(): void
    {
        $this->runShellCommand(
            label: 'npm availability check',
            command: 'command -v npm >/dev/null 2>&1',
            arguments: [],
            packagesJsonDirectory: $this->getpackagesJsonDirectory()
        );
    }

    private function hasBuildDependencies(string $packagesJsonDirectory): bool
    {
        $nodeModulesPath = $packagesJsonDirectory . DIRECTORY_SEPARATOR . 'node_modules';

        return is_dir($nodeModulesPath);
            // && is_file($nodeModulesPath . DIRECTORY_SEPARATOR . '.bin' . DIRECTORY_SEPARATOR . 'vite')
            // && is_dir($nodeModulesPath . DIRECTORY_SEPARATOR . 'svelte');
    }

    /**
     * @param array<int, string> $arguments
     */
    private function runShellCommand(
        string $label,
        string $command,
        array $arguments,
        ?string $packagesJsonDirectory = null,
    ): string {
        try {
            return $this->shell->execute($command, $arguments);
        } catch (\Magento\Framework\Exception\LocalizedException $exception) {
            $details = [
                sprintf('NPM command failed: %s', $label),
            ];

            if (is_string($packagesJsonDirectory) && $packagesJsonDirectory !== '') {
                $details[] = sprintf('npm source: %s', $packagesJsonDirectory);
            }

            $output = $this->extractShellOutput($exception);
            if ($output !== '') {
                $details[] = 'Command output:';
                $details[] = $output;
            }

            throw new \Magento\Framework\Exception\LocalizedException(
                new \Magento\Framework\Phrase(implode(PHP_EOL, $details)),
                $exception
            );
        }
    }
}
