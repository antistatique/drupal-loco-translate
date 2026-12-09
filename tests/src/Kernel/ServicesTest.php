<?php

namespace Drupal\Tests\loco_translate\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\loco_translate\Hook\HelpHook;
use Drupal\loco_translate\Loco\Pull;
use Drupal\loco_translate\Loco\Push;
use Drupal\loco_translate\TranslationsImport;
use Drupal\loco_translate\Utility;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Ensures the autowired services of Loco Translate are properly wired.
 *
 * @group loco_translate
 */
#[Group('loco_translate')]
#[CoversClass(HelpHook::class)]
#[RunTestsInSeparateProcesses]
class ServicesTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'locale',
    'language',
    'file',
    'user',
    'loco_translate',
  ];

  /**
   * The legacy service IDs and their class alias.
   */
  public function testServiceIdsAndClassAliases(): void {
    $aliases = [
      'loco_translate.utility' => Utility::class,
      'loco_translate.translations.import' => TranslationsImport::class,
      'loco_translate.loco_api.push' => Push::class,
      'loco_translate.loco_api.pull' => Pull::class,
    ];

    foreach ($aliases as $id => $class) {
      $service = $this->container->get($id);
      $this->assertInstanceOf($class, $service);
      $this->assertSame($service, $this->container->get($class));
    }

    $this->assertNotNull($this->container->get('loco_translate.twig.loco_export'));
  }

  /**
   * The help hook works without the optional Filter module.
   */
  public function testHelpHookWithoutFilterModule(): void {
    $this->assertFalse($this->container->has('plugin.manager.filter'));
    $this->assertNull($this->getFilterManager());
  }

  /**
   * The help hook receives the filter plugin manager when Filter is enabled.
   */
  public function testHelpHookWithFilterModule(): void {
    $this->enableModules(['filter']);
    $this->assertNotNull($this->getFilterManager());
  }

  /**
   * Get the filter plugin manager injected in the HelpHook service.
   *
   * @return object|null
   *   The injected filter plugin manager, if any.
   */
  private function getFilterManager(): ?object {
    $help_hook = $this->container->get(HelpHook::class);
    return (new \ReflectionProperty($help_hook, 'filterManager'))->getValue($help_hook);
  }

}
