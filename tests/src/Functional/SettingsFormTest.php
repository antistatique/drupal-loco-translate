<?php

namespace Drupal\Tests\loco_translate\Functional;

use Drupal\loco_translate\Form\SettingsForm;
use Drupal\Tests\BrowserTestBase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the Loco Translate settings form.
 *
 * @group loco_translate
 * @group loco_translate_functional
 */
#[Group('loco_translate')]
#[Group('loco_translate_functional')]
#[CoversClass(SettingsForm::class)]
#[RunTestsInSeparateProcesses]
class SettingsFormTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'locale',
    'language',
    'file',
    'loco_translate',
  ];

  /**
   * We use the minimal profile because we want to test local action links.
   *
   * @var string
   */
  protected $profile = 'minimal';

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'starterkit_theme';

  /**
   * Ensure the routing permissions works.
   */
  public function testAccessPermission() {
    // Create a user without permission for tests.
    $account = $this->drupalCreateUser();
    $this->drupalLogin($account);

    $this->drupalGet('admin/config/regional/loco_translate/settings');
    $this->assertSession()->statusCodeEquals(403);

    // Create another user with propre permission for tests.
    $account = $this->drupalCreateUser(['administer loco translate']);
    $this->drupalLogin($account);

    $this->drupalGet('admin/config/regional/loco_translate/settings');
    $this->assertSession()->statusCodeEquals(200);
  }

  /**
   * Ensure the settings are saved through the #config_target elements.
   */
  public function testSaveSettings() {
    $this->drupalLogin($this->drupalCreateUser(['administer loco translate']));
    $template = \Drupal::service('extension.list.module')->getPath('loco_translate_test') . '/responses/export-200.po';

    $this->drupalGet('admin/config/regional/loco_translate/settings');
    $this->assertSession()->fieldValueEquals('automation[pull][status]', 'translated');

    $this->submitForm([
      'automation[push][interval]' => '3600',
      'automation[push][template]' => $template,
      'automation[push][langcodes][en]' => TRUE,
      'automation[pull][interval]' => '86400',
      'automation[pull][langcodes][en]' => TRUE,
      'automation[pull][status]' => '_none',
    ], 'Save configuration');
    $this->assertSession()->pageTextContains('The configuration options have been saved.');

    $config = $this->config('loco_translate.settings');
    $this->assertSame(3600, $config->get('automation.push.interval'));
    $this->assertSame($template, $config->get('automation.push.template'));
    $this->assertSame('en', $config->get('automation.push.langcodes.en'));
    $this->assertSame(86400, $config->get('automation.pull.interval'));
    $this->assertSame('en', $config->get('automation.pull.langcodes.en'));
    $this->assertNull($config->get('automation.pull.status'));

    // A NULL status (all translations) is shown as "All" in the form.
    $this->drupalGet('admin/config/regional/loco_translate/settings');
    $this->assertSession()->fieldValueEquals('automation[pull][status]', '_none');
  }

}
