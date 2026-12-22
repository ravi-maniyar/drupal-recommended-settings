<?php

declare(strict_types=1);

namespace Acquia\Drupal\RecommendedSettings\Command;

use Acquia\Drupal\RecommendedSettings\Common\DrupalRoot;
use Acquia\Drupal\RecommendedSettings\Common\HashSaltGenerator;
use Acquia\Drupal\RecommendedSettings\Settings;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Generates a salt independently of the settings command.
 */
#[AsCommand(
  name: 'drupal:hash-salt:init',
  description: 'Create a missing project hash salt.',
  aliases: ['dhsi', 'setup:hash-salt'],
)]
final class HashSaltCommand extends Command {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addOption('root', NULL, InputOption::VALUE_REQUIRED, 'Drupal web root');
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $settings = Settings::forSite(DrupalRoot::resolve($input->getOption('root')));
    $created = (new HashSaltGenerator())->generate($settings->getConfig()->get('repo.root'));
    $output->writeln($created ? 'Hash salt generated.' : 'Hash salt already exists.');
    return Command::SUCCESS;
  }

}
