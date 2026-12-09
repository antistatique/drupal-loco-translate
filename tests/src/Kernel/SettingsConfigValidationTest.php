<?php

namespace Drupal\Tests\loco_translate\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Validates the loco_translate.settings configuration constraints.
 *
 * @group loco_translate
 */
#[Group('loco_translate')]
#[RunTestsInSeparateProcesses]
class SettingsConfigValidationTest extends KernelTestBase {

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
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['loco_translate']);
  }

  /**
   * The default configuration is valid.
   */
  public function testDefaultConfigIsValid(): void {
    $this->assertSame([], $this->getViolations([]));
  }

  /**
   * Valid values are accepted.
   */
  public function testValidValues(): void {
    $this->assertSame([], $this->getViolations([
      'api' => ['readonly_key' => 'foo', 'fullaccess_key' => 'bar'],
      'automation' => [
        'push' => [
          'interval' => 3600,
          'langcodes' => ['en' => 'en', 'fr' => '0'],
          'template' => '/tmp/en.po',
        ],
        'pull' => [
          'interval' => 86400,
          'langcodes' => ['en' => 'en'],
          // NULL pulls all translations.
          'status' => NULL,
        ],
      ],
    ]));
  }

  /**
   * Invalid values are rejected.
   *
   * @dataProvider invalidValuesProvider
   */
  #[DataProvider('invalidValuesProvider')]
  public function testInvalidValues(array $overrides, string $property_path): void {
    $violations = $this->getViolations($overrides);
    $this->assertArrayHasKey($property_path, $violations);
  }

  /**
   * Provider of testInvalidValues.
   *
   * @return iterable
   *   The config overrides and the expected violating property path.
   */
  public static function invalidValuesProvider(): iterable {
    yield 'negative push interval' => [
      ['automation' => ['push' => ['interval' => -1]]],
      'automation.push.interval',
    ];
    yield 'negative pull interval' => [
      ['automation' => ['pull' => ['interval' => -1]]],
      'automation.pull.interval',
    ];
    yield 'unknown pull status' => [
      ['automation' => ['pull' => ['status' => 'foo']]],
      'automation.pull.status',
    ];
    yield 'missing read-only key' => [
      ['api' => ['readonly_key' => NULL]],
      'api.readonly_key',
    ];
  }

  /**
   * Validate the settings with the given overrides.
   *
   * @param array $overrides
   *   The values to override in the default settings.
   *
   * @return array
   *   The violation messages keyed by property path.
   */
  private function getViolations(array $overrides): array {
    $data = array_replace_recursive(
      $this->config('loco_translate.settings')->getRawData(),
      $overrides,
    );
    $violations = $this->container->get('config.typed')
      ->createFromNameAndData('loco_translate.settings', $data)
      ->validate();

    $messages = [];
    foreach ($violations as $violation) {
      $messages[$violation->getPropertyPath()] = (string) $violation->getMessage();
    }
    return $messages;
  }

}
