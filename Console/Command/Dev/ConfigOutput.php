<?php

declare(strict_types=1);

namespace BA\Svelte\Console\Command\Dev;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class ConfigOutput extends Command
{

    public function __construct(
        private readonly \BA\Svelte\Model\Npm\DependencyConfig $dependencyConfig,
        private readonly \Magento\Framework\App\AreaList $areaList
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('ba:npm:display-config');
        $this->setDescription(
            'Displays NPM dependecies'
        );

        parent::configure();
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        try {
            $table = new Table($output);
            $table->setHeaders(['area', 'module', 'dependency list']);

            foreach ($this->dependencyConfig->getModulesWithDependencies() as $module) {
                foreach ($this->areaList->getCodes() as $area) {
                    $dependencies = $this->dependencyConfig->getDependencies($area, $module);
                    $dependencyList = array_map(
                        static fn (\BA\Svelte\Model\Dto\NpmDependency $dependency): string =>
                            sprintf('%s %s', $dependency->name, $dependency->version),
                        $dependencies
                    );

                    $table->addRow([$area, $module, implode(', ', $dependencyList)]);
                }
            }

            $table->render();
            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $output->writeln(sprintf('<error>%s</error>', $e->getMessage()));
            return Command::FAILURE;
        }
    }
}
