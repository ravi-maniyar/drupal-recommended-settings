<?php

declare(strict_types=1);

namespace Acquia\Drupal\RecommendedSettings\Drush\Commands;

use Acquia\Drupal\RecommendedSettings\Common\MultisiteSetup;
use Acquia\Drupal\RecommendedSettings\Event\SiteInstallSubscriber;
use Consolidation\AnnotatedCommand\CommandData;
use Consolidation\AnnotatedCommand\Events\CustomEventAwareInterface;
use Consolidation\AnnotatedCommand\Events\CustomEventAwareTrait;
use Consolidation\AnnotatedCommand\Hooks\HookManager;
use Drupal\Core\Database\Database;
use Drush\Attributes as CLI;
use Drush\Boot\DrupalBootLevels;
use Drush\Commands\core\SiteInstallCommand;
use Drush\Drush;
use League\Container\DefinitionContainerInterface;

/**
 * A Drush command to generate settings.php for Multisite.
 */
class MultisiteDrushCommands extends BaseDrushCommands implements CustomEventAwareInterface {
  use CustomEventAwareTrait;

  const VALIDATE_GENERATE_SETTINGS = 'validate-generate-settings';
  const POST_GENERATE_SETTINGS = 'post-generate-settings';

  /**
   * Drush 14's Symfony installer no longer runs annotated validation hooks.
   */
  public static function createEarly(DefinitionContainerInterface $container): static {
    if (class_exists(SiteInstallCommand::class)) {
      $container->get('eventDispatcher')->addSubscriber(new SiteInstallSubscriber());
    }
    return parent::createEarly($container);
  }

  /**
   * Execute code before pre-validate site:install.
   */
  #[CLI\Hook(type: HookManager::PRE_ARGUMENT_VALIDATOR, target: 'site-install')]
  public function preValidateSiteInstall(CommandData $commandData): void {
    $this->init();
    $bootstrapManager = Drush::bootstrapManager();
    if ($this->validateGenerateSettings($commandData)) {
      // Get sites subdir which we set in the hook doGenerateSettings.
      $sitesSubdir = $commandData->input()->getOption('sites-subdir');
      // Try to get any already configured database information.
      $bootstrapManager->bootstrapMax(DrupalBootLevels::CONFIGURATION, $commandData->annotationData());
      // By default, bootstrap manager boot site from default/setting.php
      // hence remove the database connection if site is other than default.
      if (($sitesSubdir && "sites/$sitesSubdir" !== $bootstrapManager->bootstrap()->confpath())) {
        Database::removeConnection('default');
        (new MultisiteSetup())->prepare($this->buildSettings(), $commandData->input(), $this->io());
        $this->postGenerateSettings($commandData);
      }
    }
  }

  /**
   * Function to check if multisite should be setup or not.
   */
  protected function validateGenerateSettings(CommandData $commandData): bool {
    $handlers = $this->getCustomEventHandlers(self::VALIDATE_GENERATE_SETTINGS);
    $status = TRUE;
    foreach ($handlers as $handler) {
      $status = $handler($commandData);
      $this->debugCommand($handler);
      if (!$status) {
        return FALSE;
      }
    }

    return $status;
  }

  /**
   * Function to run if post generation of settings.php.
   */
  protected function postGenerateSettings(CommandData $commandData): void {
    $handlers = $this->getCustomEventHandlers(self::POST_GENERATE_SETTINGS);
    foreach ($handlers as $handler) {
      $handler($commandData);
      $this->debugCommand($handler);
    }
  }

  /**
   * Method to print command in terminal.
   *
   * @param object[] $handler
   *   An array of command handler.
   */
  private function debugCommand(array $handler): void {
    $object = $handler[0] ?? NULL;
    $method = $handler[1] ?? NULL;
    $className = is_object($object) ? $object::class : "";
    $commandInvoked = ($className && $method) ? "$className::$method" : "";
    if ($commandInvoked) {
      $this->logger()->debug(
        "Invoked command: <info>$commandInvoked</info>."
      );
    }
  }

}
