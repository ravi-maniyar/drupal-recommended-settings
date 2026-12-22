<?php

declare(strict_types=1);

namespace Acquia\Drupal\RecommendedSettings\Common;

use Composer\InstalledVersions;

/**
 * Finds the Drupal web root without loading settings.php or a database.
 */
final class DrupalRoot {

  /**
   * Resolves --root, a bootstrapped site, or a Composer scaffold location.
   */
  public static function resolve(?string $root): string {
    if ($root === NULL && defined('DRUPAL_ROOT')) {
      $root = DRUPAL_ROOT;
    }
    if ($root === NULL) {
      $project = InstalledVersions::getRootPackage()['install_path'];
      $composer = json_decode(file_get_contents($project . '/composer.json'), TRUE, 512, JSON_THROW_ON_ERROR);
      $location = $composer['extra']['drupal-scaffold']['locations']['web-root'] ?? 'docroot';
      $root = $project . '/' . $location;
    }
    $path = realpath($root);
    if (!$path || !is_dir($path . '/sites')) {
      throw new \InvalidArgumentException('Cannot find Drupal sites directory. Specify --root=/path/to/webroot.');
    }
    return $path;
  }

}
