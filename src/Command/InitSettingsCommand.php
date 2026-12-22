<?php

declare(strict_types=1);

namespace Acquia\Drupal\RecommendedSettings\Command;

use Acquia\Drupal\RecommendedSettings\Common\DrupalRoot;
use Acquia\Drupal\RecommendedSettings\Common\HashSaltGenerator;
use Acquia\Drupal\RecommendedSettings\Common\SiteUriTrait;
use Acquia\Drupal\RecommendedSettings\Settings;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Scaffolds settings before Drupal has a working database.
 */
#[AsCommand(
  name: 'settings',
  description: 'Generate recommended settings for a Drupal site.',
  aliases: ['drs:init:settings', 'dis', 'init:settings'],
)]
final class InitSettingsCommand extends Command {
  use SiteUriTrait;

  private const DATABASE_OPTIONS = ['database', 'username', 'password', 'host', 'port'];

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addOption('root', NULL, InputOption::VALUE_REQUIRED, 'Drupal web root');
    $this->addOption('uri', NULL, InputOption::VALUE_REQUIRED, 'Site name or URL');
    foreach (self::DATABASE_OPTIONS as $option) {
      $this->addOption($option, NULL, InputOption::VALUE_REQUIRED, "Local database $option");
    }
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $root = DrupalRoot::resolve($input->getOption('root'));
    $uri = $input->getOption('uri') ?? ($input->hasOption('url') ? $input->getOption('url') : NULL);
    $site = $this->getSitesSubdirFromUri($root, $uri ?? 'default');
    if (!$site) {
      throw new \InvalidArgumentException('Cannot resolve the Drupal site.');
    }
    $db = [];
    foreach (self::DATABASE_OPTIONS as $option) {
      if ($input->getOption($option) !== NULL) {
        $db[$option] = $input->getOption($option);
      }
    }
    $settings = Settings::forSite($root, $site);
    $settings->generate(['drupal' => ['db' => $db]]);
    (new HashSaltGenerator())->generate($settings->getConfig()->get('repo.root'));
    $output->writeln("Settings generated successfully for site '$site'.");
    return Command::SUCCESS;
  }

}
