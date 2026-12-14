<?php

namespace Drupal\Tests\loco_translate\Kernel\Cron;

use Drupal\Component\Utility\DeprecationHelper;
use Drupal\KernelTests\KernelTestBase;
use Drupal\loco_translate\Hook\CronHook;
use Drupal\loco_translate\Loco\Pull as LocoPull;
use Drupal\loco_translate\TranslationsImport;
use Drupal\Tests\loco_translate\Traits\TranslationsPathTrait;
use GuzzleHttp\Psr7\Response;
use Loco\Http\Result\RawResult;
use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;

/**
 * Cover the Pull hook_cron exposed by Loco Translate.
 *
 * @see \Drupal\loco_translate\Hook\CronHook::pull()
 *
 * @group loco_translate
 */
#[Group('loco_translate')]
#[CoversClass(CronHook::class)]
#[CoversFunction('loco_translate_cron')]
#[CoversFunction('loco_translate_cron_pull')]
#[RunTestsInSeparateProcesses]
class CronPullTest extends KernelTestBase {

  use ProphecyTrait;
  use TranslationsPathTrait;

  /**
   * An editable config object for access to 'loco_translate.settings'.
   *
   * @var \Drupal\Core\Config\Config
   */
  protected $cronConfig;

  /**
   * The state service.
   *
   * @var \Drupal\Core\State\StateInterface
   */
  protected $state;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'locale',
    'language',
    'file',
    'user',
    'loco_translate_test',
    'loco_translate',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installSchema('file', ['file_usage']);
    $this->installSchema('locale', [
      'locales_location',
      'locales_source',
      'locales_target',
    ]);
    $this->installEntitySchema('user');
    $this->installEntitySchema('file');

    // Let the translations:// stream wrapper point to a virtual file system to
    // make it independent from the test environment.
    $translations_stream = vfsStream::setup('translations');
    $this->setTranslationsPath($translations_stream->url());

    // Get the editable configurations.
    $this->cronConfig = \Drupal::configFactory()->getEditable('loco_translate.settings');

    // Save the default pull configurations.
    $this->cronConfig->set('automation.pull.interval', 3600)->save();
    $this->cronConfig->set('automation.pull.langcodes', ['en' => 'en'])->save();

    $this->state = $this->container->get('state');

    // Pretend that cron(s) has never been run.
    $this->state->set('loco_translate.api.pull_last', ['en' => NULL]);
  }

  /**
   * Ensure the configured interval is respected.
   *
   * @dataProvider goodIntervalProvider
   */
  #[DataProvider('goodIntervalProvider')]
  public function testCronPullGoodInterval($langcode, $last_run, $interval) {
    $data = file_get_contents(\Drupal::service('extension.list.module')->getPath('loco_translate_test') . '/responses/export-200.po');
    $response = new Response(200, [], $data);
    $response = RawResult::fromResponse($response);

    // Mock the loco pull manager to prevent any API call.
    $loco_pull = $this->prophesize(LocoPull::class);
    $loco_pull->fromLocoToDrupal($langcode, Argument::any())->willReturn($response)->shouldBeCalled();
    $this->container->set('loco_translate.loco_api.pull', $loco_pull->reveal());

    // Mock the Translations importer.
    $translation_import = $this->prophesize(TranslationsImport::class);
    $translation_import->fromFile(Argument::type('string'), $langcode)->willReturn([
      "additions" => 0,
      "updates" => 0,
      "deletes" => 0,
      "skips" => 0,
      "strings" => [],
      "seek" => 0,
    ])->shouldBeCalled();
    $this->container->set('loco_translate.translations.import', $translation_import->reveal());

    $this->cronConfig->set('automation.pull.interval', $interval)->save();
    $this->state->set('loco_translate.api.pull_last', [$langcode => $last_run]);

    // The interval has expired, so the cron should.
    loco_translate_cron();

    $last_pull = $this->state->get('loco_translate.api.pull_last');
    $this->assertArrayHasKey($langcode, $last_pull);
    $this->assertIsInt($last_pull[$langcode]);
    $this->assertGreaterThan($last_run, $last_pull[$langcode]);
  }

  /**
   * Provider of testCronPullGoodInterval.
   *
   * @return array
   *   Return an array of arrays.
   */
  public static function goodIntervalProvider(): iterable {
    return [
      [
        'en', time() - 100000, 3600,
      ],
      [
        'en', 0, 3600,
      ],
      [
        'en', NULL, 3600,
      ],
    ];
  }

  /**
   * Ensure the configured interval is respected.
   *
   * @dataProvider badIntervalProvider
   */
  #[DataProvider('badIntervalProvider')]
  public function testCronPullBadInterval($langcode, $last_run, $interval) {
    // Mock the loco pull manager to prevent any API call.
    $loco_pull = $this->prophesize(LocoPull::class);
    $loco_pull->fromLocoToDrupal($langcode, Argument::any())->shouldNotBeCalled();
    $this->container->set('loco_translate.loco_api.pull', $loco_pull->reveal());

    $this->cronConfig->set('automation.pull.interval', $interval)->save();
    $this->state->set('loco_translate.api.pull_last', [$langcode => $last_run]);

    // The interval does not expired, so the cron should not run.
    loco_translate_cron();

    $last_pull = $this->state->get('loco_translate.api.pull_last');
    $this->assertSame([$langcode => $last_run], $last_pull);
  }

  /**
   * Provider of testCronPullBadInterval.
   *
   * @return array
   *   Return an array of arrays.
   */
  public static function badIntervalProvider(): iterable {
    return [
      [
        'en', time() - 4000, 50000,
      ],
    ];
  }

  /**
   * Ensure disabling the pull automation will skip the pull cron.
   */
  public function testCronPullDisabled() {
    // Disable the pull automation.
    $this->cronConfig->set('automation.pull.interval', 0)->save();

    // Ensure default values are empty.
    $last_pull = $this->state->get('loco_translate.api.pull_last');
    $this->assertArrayHasKey('en', $last_pull);
    $this->assertNull($last_pull['en']);

    // Should not run loco_translate_cron() because pull is disabled.
    loco_translate_cron();

    $last_pull = $this->state->get('loco_translate.api.pull_last');
    $this->assertNull($last_pull['en']);
  }

  /**
   * Removing the locale.settings.translation.path should throw in Watchdog.
   */
  public function testCronPullWithoutTranslationDirDestinationFailSilently() {
    $this->setTranslationsPath('');

    $data = file_get_contents(\Drupal::service('extension.list.module')->getPath('loco_translate_test') . '/responses/export-200.po');
    $response = new Response(200, [], $data);
    $response = RawResult::fromResponse($response);

    // Mock the loco pull manager to prevent any API call.
    $loco_pull = $this->prophesize(LocoPull::class);
    $loco_pull->fromLocoToDrupal('en', Argument::any())->willReturn($response)->shouldBeCalled();
    $this->container->set('loco_translate.loco_api.pull', $loco_pull->reveal());

    // Mock the Translations importer.
    $translation_import = $this->prophesize(TranslationsImport::class);
    $translation_import->fromFile(Argument::type('string'), Argument::type('string'))->shouldNotBeCalled();
    $this->container->set('loco_translate.translations.import', $translation_import->reveal());

    $this->cronConfig->set('automation.pull.interval', time() - 100000)->save();
    $this->state->set('loco_translate.api.pull_last', ['en' => 3600]);

    // The interval has expired, so the cron should.
    loco_translate_cron();

    $last_pull = $this->state->get('loco_translate.api.pull_last');
    $this->assertArrayHasKey('en', $last_pull);
    $this->assertIsInt($last_pull['en']);
  }

  /**
   * The deprecated loco_translate_cron_pull() still calls CronHook::pull().
   *
   * @group legacy
   */
  #[IgnoreDeprecations]
  public function testLegacyCronPullWithoutTranslationDirDestination() {
    $message = 'loco_translate_cron_pull() is deprecated in loco_translate:3.0.11 and is removed from loco_translate:4.0.0. Use \Drupal\loco_translate\Hook\CronHook::pull() instead. See https://www.drupal.org/node/3619765';
    // ExpectDeprecationTrait::expectDeprecation() is deprecated since Drupal
    // 11.4 and removed from Drupal 12.
    DeprecationHelper::backwardsCompatibleCall(
      \Drupal::VERSION,
      '11.4.0',
      fn() => $this->expectUserDeprecationMessage($message),
      fn() => $this->expectDeprecation($message),
    );

    $this->setTranslationsPath('');

    $data = file_get_contents(\Drupal::service('extension.list.module')->getPath('loco_translate_test') . '/responses/export-200.po');
    $response = new Response(200, [], $data);
    $response = RawResult::fromResponse($response);

    // Mock the loco pull manager to prevent any API call.
    $loco_pull = $this->prophesize(LocoPull::class);
    $loco_pull->fromLocoToDrupal('en', Argument::any())->willReturn($response)->shouldBeCalled();
    $this->container->set('loco_translate.loco_api.pull', $loco_pull->reveal());

    // Mock the Translations importer.
    $translation_import = $this->prophesize(TranslationsImport::class);
    $this->container->set('loco_translate.translations.import', $translation_import->reveal());

    // When the download destination directory is not reachable, an exception
    // should be thrown.
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Download error. Could not move downloaded file from Loco to destination translations://.');

    loco_translate_cron_pull('en', [
      'interval' => 1602738908,
      'langcodes' => ['en' => 'en'],
    ]);
  }

  /**
   * The OOP CronHook::pull() should throw when the destination is missing.
   */
  public function testCronHookPullWithoutTranslationDirDestination() {
    $this->setTranslationsPath('');

    $data = file_get_contents(\Drupal::service('extension.list.module')->getPath('loco_translate_test') . '/responses/export-200.po');
    $response = RawResult::fromResponse(new Response(200, [], $data));

    // Mock the loco pull manager to prevent any API call.
    $loco_pull = $this->prophesize(LocoPull::class);
    $loco_pull->fromLocoToDrupal('en', Argument::any())->willReturn($response)->shouldBeCalled();
    $this->container->set('loco_translate.loco_api.pull', $loco_pull->reveal());

    // Mock the Translations importer.
    $translation_import = $this->prophesize(TranslationsImport::class);
    $translation_import->fromFile(Argument::type('string'), Argument::type('string'))->shouldNotBeCalled();
    $this->container->set('loco_translate.translations.import', $translation_import->reveal());

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Download error. Could not move downloaded file from Loco to destination translations://.');

    $this->container->get(CronHook::class)->pull('en', []);
  }

}
