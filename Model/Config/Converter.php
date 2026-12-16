<?php
declare(strict_types=1);

namespace BA\Svelte\Model\Config;

use Magento\Framework\Config\ConverterInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;

class Converter implements ConverterInterface
{
    /**
     * @return array{dependencies: array<string, string>}
     */
    public function convert($source): array
    {
        $dependencies = [];
        foreach ($source->getElementsByTagName('dependencies') as $dependencyList) {
            $module = trim($dependencyList->getAttribute('for'));
            if (preg_match('/^[A-Z][A-Za-z0-9]*_[A-Z][A-Za-z0-9]*$/', $module) !== 1) {
                throw new LocalizedException(
                    __('Invalid module name "%1" in npm.xml. Make sure you have your `for` attribute on <dependencies>', [$module])
                );
            }
            foreach ($dependencyList->getElementsByTagName('dependency') as $dependency) {
                $name = trim($dependency->getAttribute('name'));
                $spec = trim($dependency->getAttribute('spec'));
                if (
                    preg_match('/^(?:@[a-z0-9._~-]+\/)?[a-z0-9._~-]+$/', $name) !== 1
                    || $spec === ''
                ) {
                    throw new LocalizedException(
                        new Phrase('Invalid Npm dependency. Each entry needs a valid "name" and non-empty "spec".')
                    );
                }

                $dependencies[$module][] = [$name => $spec];
            }
        }

        return ['dependencies' => $dependencies];
    }
}
