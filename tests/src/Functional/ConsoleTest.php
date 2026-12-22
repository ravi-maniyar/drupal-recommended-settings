<?php

declare(strict_types=1);

namespace Acquia\Drupal\RecommendedSettings\Tests\Functional;

use Acquia\Drupal\RecommendedSettings\Command\HashSaltCommand;
use Acquia\Drupal\RecommendedSettings\Command\InitSettingsCommand;
use Acquia\Drupal\RecommendedSettings\Event\SiteInstallSubscriber;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Exercises the Symfony commands without Drush or a bootstrapped database.
 */
final class ConsoleTest extends TestCase {

  private string $project;
  private string $root;
  private Application $application;
  private BufferedOutput $output;
  private string|false $ci;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    $this->ci = getenv('CI');
    putenv('CI');
    $this->project = sys_get_temp_dir() . '/drs-' . bin2hex(random_bytes(8));
    $this->root = $this->project . '/web';
    mkdir($this->root . '/sites/default', 0755, TRUE);
    file_put_contents($this->root . '/sites/default/default.settings.php', "<?php\n");
    file_put_contents($this->project . '/composer.json', '{}');
    $this->application = new Application();
    $this->application->setAutoExit(FALSE);
    $this->application->setCatchExceptions(FALSE);
    $dispatcher = new EventDispatcher();
    $dispatcher->addSubscriber(new SiteInstallSubscriber());
    $this->application->setDispatcher($dispatcher);
    $this->application->addCommands([new InitSettingsCommand(), new HashSaltCommand()]);
    $this->output = new BufferedOutput();
  }

  /**
   * {@inheritdoc}
   */
  protected function tearDown(): void {
    putenv($this->ci === FALSE ? 'CI' : 'CI=' . $this->ci);
    (new Filesystem())->remove($this->project);
  }

  /**
   * Run a non-interactive command through the full console event cycle.
   */
  private function runCommand(string $name, array $options = []): void {
    $input = new ArrayInput(['command' => $name, '--root' => $this->root] + $options);
    $input->setInteractive(FALSE);
    $this->assertSame(Command::SUCCESS, $this->application->run($input, $this->output));
  }

  /**
   * Settings with defaults and custom credentials, including all aliases.
   */
  public function testSettings(): void {
    $this->runCommand('settings');
    $this->assertFileExists($this->root . '/sites/default/settings.php');
    $this->assertFileExists($this->root . '/sites/default/settings/local.settings.php');
    $this->assertSame(55, strlen(trim(file_get_contents($this->project . '/salt.txt'))));
    $password = "it's\\local";
    foreach (['drs:init:settings', 'dis', 'init:settings'] as $i => $alias) {
      $this->runCommand($alias, [
        '--uri' => "site$i",
        '--database' => 'site_db',
        '--username' => 'local_user',
        '--password' => $password,
        '--host' => '127.0.0.1',
        '--port' => '3307',
      ]);
      $local = file_get_contents($this->root . "/sites/site$i/settings/local.settings.php");
      foreach (['site_db', 'local_user', $password, '127.0.0.1', '3307'] as $value) {
        $this->assertStringContainsString(var_export($value, TRUE), $local);
      }
    }
  }

  /**
   * The first call creates a salt and all later calls preserve it.
   */
  public function testSalt(): void {
    $this->runCommand('drupal:hash-salt:init');
    $salt = file_get_contents($this->project . '/salt.txt');
    $this->assertSame(55, strlen(trim($salt)));
    foreach (['dhsi', 'setup:hash-salt'] as $alias) {
      $this->runCommand($alias);
      $this->assertStringContainsString('Hash salt already exists.', $this->output->fetch());
      $this->assertSame($salt, file_get_contents($this->project . '/salt.txt'));
    }
  }

  /**
   * Symfony rebinds input between ConsoleEvents::COMMAND and execution.
   */
  public function testMultisiteInstaller(): void {
    $received = [];
    foreach (['site:install', 'site-install'] as $name) {
      $command = new Command($name);
      foreach (['uri', 'root', 'sites-subdir', 'db-url'] as $option) {
        $command->addOption($option, NULL, InputOption::VALUE_REQUIRED);
      }
      $command->setCode(static function (InputInterface $input) use (&$received): int {
        $received = [$input->getOption('sites-subdir'), $input->getOption('db-url')];
        return Command::SUCCESS;
      });
      $this->application->addCommands([$command]);
    }
    $this->runCommand('site:install', ['--uri' => 'alpha']);
    $this->assertSame(['alpha', 'mysql://drupal:drupal@localhost:3306/drupal'], $received);
    $this->assertFileExists($this->root . '/sites/alpha/settings.php');
    $this->assertFileExists($this->project . '/salt.txt');
    $this->runCommand('site:install', ['--uri' => 'alpha']);
    $this->assertSame([NULL, NULL], $received);
    $url = 'mysql://user:p%40ss@localhost:3307/beta_db';
    $this->runCommand('site-install', ['--uri' => 'beta', '--db-url' => $url]);
    $this->assertSame(['beta', $url], $received);
    $local = file_get_contents($this->root . '/sites/beta/settings/local.settings.php');
    $this->assertStringContainsString('beta_db', $local);
    $this->assertStringContainsString('p@ss', $local);
    $this->runCommand('site:install', ['--uri' => 'default']);
    $this->assertFileDoesNotExist($this->root . '/sites/default/settings.php');
    putenv('CI=true');
    $this->runCommand('site:install', ['--uri' => 'gamma']);
    $this->assertFileDoesNotExist($this->root . '/sites/gamma/settings.php');
  }

  /**
   * Never treat parent directories as site names.
   */
  public function testInvalidUri(): void {
    $this->expectException(\InvalidArgumentException::class);
    $this->runCommand('settings', ['--uri' => '../outside']);
  }

}
