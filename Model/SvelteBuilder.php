<?php
declare(strict_types=1);

namespace BA\Svelte\Model;

class SvelteBuilder
{
    private const MODULE_NAME = 'BA_Svelte';
    private const RELATIVE_SVELTE_PATH = 'view/frontend/web/svelte-src';

    private bool $buildAttempted = false;
    private bool $showAllOutput = false;

    public function __construct(
        private readonly \Magento\Framework\Component\ComponentRegistrarInterface $componentRegistrar,
        private readonly \Magento\Framework\App\Filesystem\DirectoryList $directoryList,
        private readonly \Magento\Framework\Shell $shell,
        private readonly \BA\Svelte\Model\FrontendAssetSync $frontendAssetSync,
        private readonly \Psr\Log\LoggerInterface $logger,
        private readonly \Magento\Framework\App\State $appState,
        private readonly \BA\Svelte\Model\Npm\DependencyManager $npmDependencyManager,
    ) {}

    public function configure(
        bool $buildAttempted = false,
        bool $showAllOutput = false,
    ): void
    {
        $this->buildAttempted = $buildAttempted;
        $this->showAllOutput = $showAllOutput;
    }

    /**
     * @param array<int, string> $scdRoots
     */
    public function buildSvelteAssets(
        array $scdRoots,
        ?\Symfony\Component\Console\Output\OutputInterface $output = null
    ): void
    {
        if ($this->buildAttempted) {
            return;
        }
        $this->buildAttempted = true;

        $svelteSourcePath = $this->getSvelteSourcePath();
        if ($svelteSourcePath === null) {
            $this->outputOrLog($output, 'BA Svelte: Skipping build (svelte-src directory not found).');
            return;
        }

        if (!is_file($svelteSourcePath . DIRECTORY_SEPARATOR . 'package.json')) {
            $this->outputOrLog($output, 'BA Svelte: Skipping build (package.json not found).');
            return;
        }

        if ($scdRoots === []) {
            $this->outputOrLog($output, 'BA Svelte: Skipping build (no deployed frontend packages found).');
            return;
        }

        $this->outputOrLog($output, 'BA Svelte: Making sure npm dependencies are installed...');
        $this->npmDependencyManager->ensureDependenciesAreInstalled($svelteSourcePath, $output);

        foreach ($scdRoots as $scdRoot) {
            $this->frontendAssetSync->sync($scdRoot);
            $this->outputOrLog($output, sprintf('BA Svelte: Building bundle for %s', $scdRoot));
            $this->npmDependencyManager->executeNpmScriptCommand('build');
            if ($this->appState->getMode() === \Magento\Framework\App\State::MODE_PRODUCTION) {
                $this->frontendAssetSync->removeSvelteSourceFromFrontend($scdRoot);
            }
        }
    }

    /**
     * @param array<int, string> $areas
     * @param array<int, string> $excludedAreas
     * @param array<int, string> $themes
     * @param array<int, string> $excludedThemes
     * @param array<int, string> $languages
     * @param array<int, string> $excludedLanguages
     * @return array<int, string>
     */
    public function getScdRoots(
        array $areas,
        array $excludedAreas,
        array $themes,
        array $excludedThemes,
        array $languages,
        array $excludedLanguages
    ): array
    {
        $staticViewPath = $this->directoryList->getPath(
            \Magento\Framework\App\Filesystem\DirectoryList::STATIC_VIEW
        );
        $areaPatterns = $areas === ['all'] ? ['*'] : $areas;

        $themePatterns = $themes === ['all']
            ? ['*' . DIRECTORY_SEPARATOR . '*']
            : array_map(
                static fn (string $theme): string => str_replace('/', DIRECTORY_SEPARATOR, $theme),
                $themes
            );
        $languagePatterns = $languages === ['all'] ? ['*'] : $languages;

        $roots = [];
        foreach ($areaPatterns as $areaPattern) {
            foreach ($themePatterns as $themePattern) {
                foreach ($languagePatterns as $languagePattern) {
                    $matches = glob(
                        $staticViewPath
                        . DIRECTORY_SEPARATOR
                        . $areaPattern
                        . DIRECTORY_SEPARATOR
                        . $themePattern
                        . DIRECTORY_SEPARATOR
                        . $languagePattern
                    );

                    if (!is_array($matches)) {
                        continue;
                    }

                    array_push($roots, ...$matches);
                }
            }
        }

        if ($roots === []) {

            $availableThemes = [];
                $availableLocales = [];

                foreach (
                    glob(
                        $staticViewPath
                        . DIRECTORY_SEPARATOR
                        . '*'
                        . DIRECTORY_SEPARATOR
                        . '*'
                        . DIRECTORY_SEPARATOR
                        . '*'
                        . DIRECTORY_SEPARATOR
                        . '*'
                    ) ?: [] as $path
                ) {
                    if (!is_dir($path)) {
                        continue;
                    }

                    $relativePath = substr(
                        $path,
                        strlen($staticViewPath . DIRECTORY_SEPARATOR)
                    );

                    $segments = explode(
                        DIRECTORY_SEPARATOR,
                        $relativePath
                    );

                    if (count($segments) < 4) {
                        continue;
                    }

                    $availableThemes[] =
                        $segments[1]
                        . '/'
                        . $segments[2];

                    $availableLocales[] =
                        $segments[3];
                }

                $availableThemes = array_values(
                    array_unique($availableThemes)
                );

                $availableLocales = array_values(
                    array_unique($availableLocales)
                );

                sort($availableThemes);
                sort($availableLocales);

                throw new \Magento\Framework\Exception\LocalizedException(
                    __(
                        'No matching SCD roots found. Areas: "%1". Themes: "%2". Locales: "%3". Available themes: "%4". Available locales: "%5".',
                        [
                            implode(', ', $areas),
                            implode(', ', $themes),
                            implode(', ', $languages),
                            implode(', ', ["all", ...$availableThemes]),
                            implode(', ', ["all", ...$availableLocales]),
                        ]
                    )
                );

        }

        $roots = array_values(array_filter(
            $roots,
            function (string $path) use ($excludedAreas, $excludedThemes, $excludedLanguages, $staticViewPath): bool {
                if (!is_dir($path) || !$this->hasScdEntryPoint($path)) {
                    return false;
                }

                $relativePath = substr(
                    $path,
                    strlen($staticViewPath . DIRECTORY_SEPARATOR)
                );
                if ($relativePath === '') {
                    return false;
                }

                $segments = explode(DIRECTORY_SEPARATOR, $relativePath);
                if (count($segments) < 4) {
                    return false;
                }

                $area = $segments[0];
                $theme = $segments[1] . '/' . $segments[2];
                $language = $segments[3];

                return !in_array($area, $excludedAreas, true)
                    && !in_array($theme, $excludedThemes, true)
                    && !in_array($language, $excludedLanguages, true);
            }
        ));

        $roots = array_values(array_unique($roots));
        sort($roots);

        return $roots;
    }

    private function getSvelteSourcePath(): ?string
    {
        $modulePath = $this->componentRegistrar->getPath(
            \Magento\Framework\Component\ComponentRegistrar::MODULE,
            self::MODULE_NAME
        );
        if (!is_string($modulePath) || $modulePath === '') {
            return null;
        }

        $sveltePath = $modulePath
            . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, self::RELATIVE_SVELTE_PATH);

        return is_dir($sveltePath) ? $sveltePath : null;
    }

    private function hasScdEntryPoint(string $path): bool
    {
        return is_file(
            $path
            . DIRECTORY_SEPARATOR
            . self::MODULE_NAME
            . DIRECTORY_SEPARATOR
            . 'svelte-src'
            . DIRECTORY_SEPARATOR
            . 'src'
            . DIRECTORY_SEPARATOR
            . 'main.js'
        );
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

    private function outputOrLog(?\Symfony\Component\Console\Output\OutputInterface $output, string $message): void
    {
        if ($output instanceof \Symfony\Component\Console\Output\ConsoleOutput) {
            $output->writeln($message);
        } else {
            $this->logger->info($message);
        }
    }
}
