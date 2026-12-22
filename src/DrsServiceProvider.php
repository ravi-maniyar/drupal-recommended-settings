<?php

declare(strict_types=1);

namespace Acquia\Drupal\RecommendedSettings;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderInterface;
use Drupal\Core\DependencyInjection\YamlFileLoader;

/**
 * Loads the CLI services on Drush 15 without an enabled Drupal module.
 */
final class DrsServiceProvider implements ServiceProviderInterface {

  /**
   * {@inheritdoc}
   */
  public function register(ContainerBuilder $container): void {
    (new YamlFileLoader($container))->load(dirname(__DIR__) . '/drush.services.yml');
  }

}
