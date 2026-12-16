<?php
declare(strict_types=1);

namespace BA\Svelte\Model\Npm;

use Magento\Framework\Config\ReaderInterface;

class DependencyConfig
{
    public function __construct(
        private readonly ReaderInterface $reader
    ) {
    }

    /**
     * @return string[]
     */
    public function getModulesWithDependencies(): array
    {
        $globalConfig = $this->reader->read('global');
        return array_keys($globalConfig['dependencies']);
    }

    /**
     * @return list<\BA\Svelte\Model\Dto\NpmDependency>
     * @throws \InvalidArgumentException
     */
    public function getDependencies(string $area, string $module): array
    {
        $globalConfig = $this->reader->read('global');
        $areaConfig = $this->reader->read($area);
        $globalDependencies = $globalConfig['dependencies'] ?? [];
        $areaDependencies = $areaConfig['dependencies'] ?? [];

        $result = [];
        $resultList = [];
        if (!array_key_exists($module, $globalDependencies) && !array_key_exists($module, $areaDependencies)) {
            throw new \InvalidArgumentException(sprintf("Module %s does not have any dependencies", $module));
        } else {
            $resultList = array_merge($areaDependencies[$module] ?? [], $globalDependencies[$module] ?? []);
        }

        foreach ($resultList as $resultItem) {
            $result[] = \BA\Svelte\Model\Dto\NpmDependency::fromArray($resultItem);
        }
        return $result;
    }
}
