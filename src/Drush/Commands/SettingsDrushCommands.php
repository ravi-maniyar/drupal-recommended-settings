<?php

declare(strict_types=1);

namespace Acquia\Drupal\RecommendedSettings\Drush\Commands;

use Acquia\Drupal\RecommendedSettings\Common\HashSaltGenerator;
use Acquia\Drupal\RecommendedSettings\Exceptions\SettingsException;
use Consolidation\AnnotatedCommand\Hooks\HookManager;
use Drush\Attributes as Cli;
use Drush\Boot\DrupalBootLevels;
use Symfony\Component\Console\Command\Command;

/**
 * The DRS Drush commands.
 */
class SettingsDrushCommands extends BaseDrushCommands {

  /**
   * Command name for settings.php generation.
   */
  const SETTINGS_COMMAND = "settings";

  /**
   * Command name for hash salt generation.
   */
  const HASH_SALT_COMMAND = "drupal:hash-salt:init";

  /**
   * Generates the settings.php for given site.
   *
   * @param array<string> $options
   *   An array of input options.
   */
  #[CLI\Command(name: self::SETTINGS_COMMAND, aliases: ["drs:init:settings", "dis", "init:settings"])]
  #[CLI\Help(description: 'Generates the acquia recommended settings template files for given site.')]
  #[CLI\Option(name: 'database', description: 'Local database name')]
  #[CLI\Option(name: 'username', description: 'Local database username')]
  #[CLI\Option(name: 'password', description: 'Local database password')]
  #[CLI\Option(name: 'host', description: 'Local database host')]
  #[CLI\Option(name: 'port', description: 'Local database port')]
  #[CLI\Usage(
    name: 'drush ' . self::SETTINGS_COMMAND . ' --database=mydb --username=myuser --password=mypass --host=127.0.0.1 --port=1234 --uri=site1',
    description: 'Generates the settings.php for site2 passing db credentials.',
  )]
  #[CLI\Bootstrap(level: DrupalBootLevels::NONE)]
  public function initSettings(
    array $options = [
      'database' => NULL,
      'username' => NULL,
      'password' => NULL,
      'host' => NULL,
      'port' => NULL,
    ],
  ): int {
    $db = [];
    $db['drupal']['db'] = array_filter(
      $options,
      fn($value, $key) => in_array($key, ['database', 'username', 'password', 'host', 'port']) && $value !== NULL,
      ARRAY_FILTER_USE_BOTH
    );
    try {
      $settings = $this->buildSettings();
      $settings->generate($db);
      if (!$this->output()->isQuiet()) {
        $this->print(
          sprintf("Settings generated successfully for site '%s'.", $this->getConfigValue("drush.uri"))
        );
      }
    }
    catch (SettingsException $e) {
      if (!$this->output()->isQuiet()) {
        $this->print($e->getMessage(), "error", "red");
        if ($this->output()->isVerbose()) {
          $this->io()->writeln($e->getTraceAsString());
        }
      }
      return Command::FAILURE;
    }
    return Command::SUCCESS;
  }

  /**
   * Generates the hash salt.
   */
  #[CLI\Command(name: self::HASH_SALT_COMMAND, aliases: ["dhsi", "setup:hash-salt"])]
  public function hashSalt(): int {
    return $this->postInitSettings();
  }

  /**
   * Writes a hash salt to ${repo.root}/salt.txt if one does not exist.
   */
  #[CLI\Hook(type: HookManager::POST_COMMAND_HOOK, target: self::SETTINGS_COMMAND)]
  public function postInitSettings(int $status = Command::SUCCESS): int {
    if ($status !== Command::SUCCESS) {
      return Command::FAILURE;
    }
    try {
      $created = (new HashSaltGenerator())->generate($this->getConfigValue('repo.root'));
      $this->print($created ? 'Hash salt generated.' : 'Hash salt already exists.', 'notice');
      return Command::SUCCESS;
    }
    catch (SettingsException $e) {
      $this->print($e->getMessage(), 'error');
      return Command::FAILURE;
    }
  }

}
