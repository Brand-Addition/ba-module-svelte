<?php
declare(strict_types=1);
namespace BA\Svelte\Model\Npm;

use InvalidArgumentException;

/**
 * Installs each area's dependency to node_modules_{AREA}.
 *
 * Call x() to delete the node_modules that arent needed, and rename the one that is.
 */
class DependencyManager implements \BA\Svelte\Api\Npm\DependencyManagerInterface
{
    private const RELATIVE_NPM_PATH = 'view/frontend/web/npm-src';

    public function __construct(
        private readonly \Magento\Framework\Shell $shell,
        private readonly \BA\Svelte\Model\Npm\DependencyConfig $dependencyConfig,
        private readonly \Magento\Framework\App\AreaList $areaList,
        private readonly \Magento\Framework\Component\ComponentRegistrarInterface $componentRegistrar,
    ) { }

    public function ensureDependenciesAreInstalled(
        string $module,
        bool $showAllOutput = false,
    ): array
    {
        $output = [];
        $npmSourcePath = $this->getNpmSourcePath($module);
        if ($npmSourcePath === null) {
            return ['BA Svelte: Skipping build (npm-src directory not found).'];
        }

        if (!is_file($npmSourcePath . DIRECTORY_SEPARATOR . 'package.json')) {
            return ['BA Svelte: Skipping build (package.json not found).'];
        }

        if ($this->hasBuildDependencies($npmSourcePath)) {
            $output[] = 'NPM dependencies already installed.';
            return $output;
        }
        // Early returns end.

        $deps = [];
        foreach ($this->areaList->getCodes() as $areaCode) {
            $output = [...$output, ...$this->installDependencyForArea($this->dependencyConfig->getDependencies($areaCode, $module))];
        }

        return $output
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
            arguments: [$packagesJsonDirectory, $command],
        );
    }

    /**
     *
     * @param list<\BA\Svelte\Model\Dto\NpmDependency> $deps
     * @param string $area
     * @param string $module
     * @return string[]
     */
    private function installDependencyForArea(array $deps, string $area, string $module): array
    {
        $output = [];

        $originalPackagesJsonContents = file_get_contents();
        // adjust contents & save
        // npm install
        // copy node_modules to node_modules_<area>
        // return packages.json bock to original

        $output[] = 'Installing NPM dependencies.';

        $shellOutput = $this->runShellCommand(
            label: 'npm install',
            command: 'cd %s && npm install --ignore-scripts --audit-level=high',
            arguments: [$npmSourcePath],
        );
        if ($showAllOutput) {
            $output[] = $shellOutput;
        }
        return $output;
    }

    /**
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    private function assertNpmIsAvailable(): void
    {
        $this->runShellCommand(
            label: 'npm availability check',
            command: 'command -v npm >/dev/null 2>&1',
            arguments: [],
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
    ): string {
        try {
            return $this->shell->execute($command, $arguments);
        } catch (\Magento\Framework\Exception\LocalizedException $exception) {
            $details = [
                sprintf('NPM command failed: %s', $label),
            ];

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


    private function extractShellOutput(\Magento\Framework\Exception\LocalizedException $exception): string
    {
        $output = '';
        $previous = $exception->getPrevious();
        if ($previous instanceof \Throwable) {
            $output = trim($previous->getMessage());
        }

        if ($output === '') {
            $output = trim($exception->getMessage());
        }

        if ($output === '') {
            return '';
        }

        $lines = preg_split('/\R/', $output) ?: [];
        $lines = array_values(array_filter(
            array_map(static fn (string $line): string => rtrim($line), $lines),
            static fn (string $line): bool => $line !== ''
        ));

        if (count($lines) > 40) {
            $lines = array_slice($lines, -40);
            array_unshift($lines, '... truncated to last 40 lines ...');
        }

        $output = implode(PHP_EOL, $lines);

        if (strlen($output) > 8000) {
            $output = '... truncated to last 8000 characters ...' . PHP_EOL . substr($output, -8000);
        }

        return $output;
    }

    private function getNpmSourcePath($moduleName): ?string
    {
        $modulePath = $this->componentRegistrar->getPath(
            \Magento\Framework\Component\ComponentRegistrar::MODULE,
            $moduleName
        );
        if (!is_string($modulePath) || $modulePath === '') {
            return null;
        }

        $sveltePath = $modulePath
            . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, self::RELATIVE_NPM_PATH);

        return is_dir($sveltePath) ? $sveltePath : null;
    }
}
