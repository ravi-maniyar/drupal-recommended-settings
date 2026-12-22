<?php

declare(strict_types=1);

namespace Acquia\Drupal\RecommendedSettings\Common;

use Acquia\Drupal\RecommendedSettings\Exceptions\SettingsException;
use Acquia\Drupal\RecommendedSettings\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Exception\IOExceptionInterface;

/**
 * Creates the shared project salt once, including for multisite installs.
 */
final class HashSaltGenerator {

  /**
   * Returns FALSE when the project already has a salt.
   */
  public function generate(string $projectRoot): bool {
    $path = $projectRoot . '/salt.txt';
    if (is_file($path)) {
      return FALSE;
    }
    try {
      // Publish atomically without replacing a concurrent writer's salt.
      $temporary = $path . '.' . bin2hex(random_bytes(8));
      $filesystem = new Filesystem();
      $filesystem->writeToFile($temporary, substr(bin2hex(random_bytes(28)), 0, 55) . PHP_EOL);
      $filesystem->chmod($temporary, 0600);
      if (@link($temporary, $path)) {
        return TRUE;
      }
      if (is_file($path)) {
        return FALSE;
      }
      throw new SettingsException("Unable to create hash salt at $path.");
    }
    catch (IOExceptionInterface $e) {
      throw new SettingsException($e->getMessage());
    }
    finally {
      if (isset($temporary) && is_file($temporary)) {
        unlink($temporary);
      }
    }
  }

}
