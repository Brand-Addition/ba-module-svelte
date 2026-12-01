<?php
declare(strict_types=1);
namespace BA\Svelte\Model\Npm;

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
        if ($this->hasBuildDependencies($packagesJsonDirectory)) {
            return;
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
            return;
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
    }

    public function executeNpmScriptCommand(string $command): string
    {
        if (preg_match('/^[a-z-]+$/D', $str) !== 1) {
            throw new \InvalidArgumentException("Command of BA\Svelte\Model\Npm\DependencyManager::executeNpmScriptCommand() can only contain lowercase letters and hyphens.");
        }
        return $this->runShellCommand(
            label: 'npm run '.$command,
            command: 'cd %s && env SCD_ROOT=%s npm run %s',
            arguments: [$packagesJsonDirectory, $scdRoot, $command],
            packagesJsonDirectory: $packagesJsonDirectory,
            scdRoot: $scdRoot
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
        ?string $scdRoot = null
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

            if (is_string($scdRoot) && $scdRoot !== '') {
                $details[] = sprintf('SCD root: %s', $scdRoot);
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
