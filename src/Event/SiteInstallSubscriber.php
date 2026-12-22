<?php

declare(strict_types=1);

namespace Acquia\Drupal\RecommendedSettings\Event;

use Acquia\Drupal\RecommendedSettings\Common\DrupalRoot;
use Acquia\Drupal\RecommendedSettings\Common\MultisiteSetup;
use Acquia\Drupal\RecommendedSettings\Settings;
use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\Console\Event\ConsoleTerminateEvent;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Prepares a multisite when the host CLI provides a site installer.
 */
final class SiteInstallSubscriber implements EventSubscriberInterface {

  /**
   * Temporary installer defaults, restored when the command completes.
   *
   * @var array<int, array<string, mixed>>
   */
  private array $defaults = [];

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      ConsoleEvents::COMMAND => 'onCommand',
      ConsoleEvents::TERMINATE => 'onTerminate',
    ];
  }

  /**
   * Run only for installers with a configurable database connection.
   */
  public function onCommand(ConsoleCommandEvent $event): void {
    $input = $event->getInput();
    if (!in_array($event->getCommand()?->getName(), ['site:install', 'site-install'], TRUE) || !$input->hasOption('db-url')) {
      return;
    }
    $root = DrupalRoot::resolve($input->hasOption('root') ? $input->getOption('root') : NULL);
    $setup = new MultisiteSetup();
    $options = $input->getOptions();
    $site = $setup->resolveSite($root, $input);
    if ($site !== NULL) {
      $setup->prepare(Settings::forSite($root, $site), $input, new SymfonyStyle($input, $event->getOutput()));
      // Command::run() binds the input again after ConsoleEvents::COMMAND.
      // Supply generated options as defaults for that second binding only.
      foreach (['db-url', 'sites-subdir'] as $name) {
        if ($input->hasOption($name) && $input->getOption($name) !== $options[$name]) {
          $option = $event->getCommand()->getDefinition()->getOption($name);
          $this->defaults[spl_object_id($input)][$name] = $option->getDefault();
          $option->setDefault($input->getOption($name));
        }
      }
    }
  }

  /**
   * Do not retain database credentials for subsequent commands.
   */
  public function onTerminate(ConsoleTerminateEvent $event): void {
    $id = spl_object_id($event->getInput());
    foreach ($this->defaults[$id] ?? [] as $name => $value) {
      $event->getCommand()->getDefinition()->getOption($name)->setDefault($value);
    }
    unset($this->defaults[$id]);
  }

}
