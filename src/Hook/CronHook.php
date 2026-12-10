<?php

namespace Drupal\loco_translate\Hook;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\file\FileRepositoryInterface;
use Drupal\loco_translate\Loco\Pull;
use Drupal\loco_translate\Loco\Push;
use Drupal\loco_translate\TranslationsImport;
use Drupal\loco_translate\Utility;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Implements hook_cron().
 *
 * Automation of Loco Translate module.
 */
#[Hook('cron')]
final class CronHook {

  /**
   * Constructs a new CronHook object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The configuration factory.
   * @param \Drupal\loco_translate\Utility $utility
   *   The Utility service of Loco Translate.
   * @param \Psr\Log\LoggerInterface $logger
   *   The Loco Translate logger channel.
   * @param \Drupal\loco_translate\Loco\Pull $locoPull
   *   The Loco Pull API wrapper.
   * @param \Drupal\loco_translate\Loco\Push $locoPush
   *   The Loco Push API wrapper.
   * @param \Drupal\loco_translate\TranslationsImport $translationsImport
   *   The Translations importer.
   * @param \Drupal\Core\File\FileSystemInterface $fileSystem
   *   The file system service.
   * @param \Drupal\file\FileRepositoryInterface $fileRepository
   *   The file repository service.
   */
  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    private readonly Utility $utility,
    #[Autowire(service: 'logger.channel.loco_translate')]
    private readonly LoggerInterface $logger,
    private readonly Pull $locoPull,
    private readonly Push $locoPush,
    private readonly TranslationsImport $translationsImport,
    private readonly FileSystemInterface $fileSystem,
    private readonly FileRepositoryInterface $fileRepository,
  ) {
  }

  /**
   * Pull and push the configured langcodes from/to Loco when they are due.
   */
  public function __invoke(): void {
    $now = time();
    $config = $this->configFactory->get('loco_translate.settings');

    // Get configured langcode to pull from loco.
    $langcodes = $config->get('automation.pull.langcodes');
    if ($langcodes) {
      foreach ($langcodes as $langcode => $status) {
        // Skip unchecked langcode.
        if (!$status) {
          continue;
        }

        // Skip when automation pull is disabled.
        if ($config->get('automation.pull.interval') <= 0) {
          continue;
        }

        // Check last run of this langcode.
        $next_pull = $this->utility->getLastPull($langcode) + $config->get('automation.pull.interval');
        if ($now <= $next_pull) {
          continue;
        }

        try {
          $this->pull($langcode, $config->get('automation.pull'));
          $this->utility->setLastPull($langcode, $now);
        }
        catch (\Exception $e) {
          $this->logger->error($e);
        }
      }
    }

    // Get configured langcode to push from loco.
    $langcodes = $config->get('automation.push.langcodes');
    if ($langcodes && $config->get('automation.push.template')) {
      foreach ($langcodes as $langcode => $status) {
        // Skip unchecked langcode.
        if (!$status) {
          continue;
        }

        // Skip when automation push is disabled.
        if ($config->get('automation.push.interval') <= 0) {
          continue;
        }

        // Check last run of this langcode.
        $next_push = $this->utility->getLastPush($langcode) + $config->get('automation.push.interval');
        if ($now <= $next_push) {
          continue;
        }

        try {
          $this->push($langcode, $config->get('automation.push'));
          $this->utility->setLastPush($langcode, $now);
        }
        catch (\Exception $e) {
          $this->logger->error($e);
        }
      }
    }
  }

  /**
   * Pull assets & translations from Loco.
   *
   * @param string $langcode
   *   The langcode to pull from.
   * @param array $settings
   *   The configurations needed to pull from Loco.
   *
   *   $settings['status']
   *     Ex: 'translated' or 'fuzzy'. The status of translations to be pulled.
   *     [default: all translations are pulled].
   *
   * @throws \RuntimeException
   *   When the downloaded file cannot be moved to the translations directory.
   */
  public function pull(string $langcode, array $settings): void {
    $status = $settings['status'] ?? NULL;
    $response = $this->locoPull->fromLocoToDrupal($langcode, $status);

    $destination_directory = 'translations://';
    $destination_writable = $this->fileSystem->prepareDirectory($destination_directory, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);

    if (!$destination_writable) {
      throw new \RuntimeException(sprintf('Download error. Could not move downloaded file from Loco to destination %s.', $destination_directory));
    }

    $file = $this->fileRepository->writeData($response->__toString(), $destination_directory);
    $path = $this->fileSystem->realPath($file->getFileUri());
    $report = $this->translationsImport->fromFile($path, $langcode);

    $this->logger->info('Items sucessfully imported from Loco: @additions addition(s), @updates update(s), @deletes delete(s) & @skips skip(s).', [
      '@additions' => $report['additions'],
      '@updates' => $report['updates'],
      '@deletes' => $report['deletes'],
      '@skips' => $report['skips'],
    ]);
  }

  /**
   * Push assets & translations to Loco.
   *
   * @param string $langcode
   *   The langcode to push from.
   * @param array $settings
   *   The configurations needed to push on Loco.
   *
   *   $settings['template']
   *     Path of the local .po file you want to push into Loco.
   *
   * @throws \Exception
   *   When the template file is not readable.
   */
  public function push(string $langcode, array $settings): void {
    $path = $settings['template'];
    if (!is_file($path) || !is_readable($path)) {
      throw new \Exception(sprintf('Template file %s is not reacheable.', $path));
    }

    $this->locoPush->fromFileToLoco($path, $langcode);
    $this->logger->info('Items sucessfully pushed to Loco:');
  }

}
