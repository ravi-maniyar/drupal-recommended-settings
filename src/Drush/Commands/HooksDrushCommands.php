<?php

declare(strict_types=1);

namespace Acquia\Drupal\RecommendedSettings\Drush\Commands;

use Acquia\Drupal\RecommendedSettings\Common\MultisiteSetup;
use Consolidation\AnnotatedCommand\CommandData;
use Consolidation\AnnotatedCommand\Hooks\HookManager;
use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;

/**
 * Base hook commands.
 */
class HooksDrushCommands extends DrushCommands {

  /**
   * Generate settings for multisite.
   */
  #[CLI\Hook(type: HookManager::ON_EVENT, target: MultisiteDrushCommands::VALIDATE_GENERATE_SETTINGS)]
  public function doGenerateSettings(CommandData $commandData): bool {
    return (new MultisiteSetup())->resolveSite(DRUPAL_ROOT, $commandData->input()) !== NULL;
  }

}
