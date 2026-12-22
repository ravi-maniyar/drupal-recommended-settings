<?php

/**
 * @file
 * Registers the settings commands with Drupal's console.
 */

declare(strict_types=1);

use Acquia\Drupal\RecommendedSettings\DrsServiceProvider;
use Composer\InstalledVersions;

// Drush 15 extends Drupal's "dr" application via a Drupal service provider.
// Use the same entry point. Older Drush versions discover the wrappers.
if (InstalledVersions::isInstalled('drush/drush') && (int) InstalledVersions::getVersion('drush/drush') >= 15) {
  $GLOBALS['conf']['container_service_providers']['DrsServiceProvider'] = DrsServiceProvider::class;
}
