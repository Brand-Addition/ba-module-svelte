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
     * @return list<\BA\Svelte\Model\Dto\NpmDependency>
     */
    public function getDependencies(string $area): array
    {
        $globalConfig = $this->reader->read('global');
        $areaConfig = $this->reader->read($area);
        $globalDependencies = $globalConfig['dependencies'] ?? [];
        $areaDependencies = $areaConfig['dependencies'] ?? [];

        $result = [];
        $resultList = array_replace($globalDependencies, $areaDependencies);
        foreach ($resultList as $resultItem) {
            $result[] = \BA\Svelte\Model\Dto\NpmDependency::fromArray($resultItem);
        }
        return $result;
    }
}
