<?php

declare(strict_types=1);

namespace Acquia\Drupal\RecommendedSettings\Common;

use Acquia\Drupal\RecommendedSettings\Helpers\EnvironmentDetector;
use Acquia\Drupal\RecommendedSettings\Settings;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Shared pre-install behavior for legacy Drush and Symfony Console.
 */
final class MultisiteSetup {
  use SiteUriTrait;

  /**
   * Only prepare new, non-default sites in supported environments.
   */
  public function resolveSite(string $root, InputInterface $input): ?string {
    if (EnvironmentDetector::isAcsfEnv() || !(EnvironmentDetector::isLocalEnv() || EnvironmentDetector::isAhIdeEnv())) {
      return NULL;
    }
    $uri = $input->hasOption('uri') ? $input->getOption('uri') : NULL;
    $uri ??= $input->hasOption('url') ? $input->getOption('url') : NULL;
    if (!$uri) {
      return NULL;
    }
    $site = $this->getSitesSubdirFromUri($root, $uri);
    if (!$site || $site === 'default' || file_exists("$root/sites/$site/settings.php")) {
      return NULL;
    }
    if ($input->hasOption('sites-subdir')) {
      $input->setOption('sites-subdir', $site);
    }
    return $site;
  }

  /**
   * Prepare database options and settings before the installer runs.
   */
  public function prepare(Settings $settings, InputInterface $input, SymfonyStyle $io): void {
    $config = $settings->getConfig();
    $db = $config->get('drupal.db');
    $url = $input->getOption('db-url');
    if ($url) {
      $parts = parse_url($url);
      if ($parts && ($parts['scheme'] ?? '') === 'mysql') {
        $db = [
          'database' => rawurldecode(ltrim($parts['path'] ?? '', '/')),
          'username' => rawurldecode($parts['user'] ?? ''),
          'password' => rawurldecode($parts['pass'] ?? ''),
          'host' => $parts['host'] ?? 'localhost',
          'port' => $parts['port'] ?? 3306,
        ];
      }
    }
    else {
      if ($input->isInteractive() && EnvironmentDetector::isLocalEnv() && $io->confirm('Would you like to configure the local database credentials?')) {
        $db['database'] = $io->ask('Local database name', $config->get('site'));
        $db['username'] = $io->ask('Local database user', $db['username']);
        $db['password'] = $io->askHidden('Local database password') ?? $db['password'];
        $db['host'] = $io->ask('Local database host', $db['host']);
        $db['port'] = $io->ask('Local database port', (string) $db['port']);
      }
      $input->setOption('db-url', sprintf('mysql://%s:%s@%s:%s/%s',
        rawurlencode($db['username']), rawurlencode($db['password']),
        $db['host'], $db['port'], rawurlencode($db['database']),
      ));
    }
    $settings->generate(['drupal' => ['db' => $db]]);
    (new HashSaltGenerator())->generate($config->get('repo.root'));
  }

}
