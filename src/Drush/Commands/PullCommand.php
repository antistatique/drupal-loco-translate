<?php

namespace Drupal\loco_translate\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\Core\File\FileSystemInterface;
use Drupal\file\FileRepositoryInterface;
use Drupal\loco_translate\Loco\Pull;
use Drupal\loco_translate\TranslationsImport;
use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Drush Loco Pull Commands.
 */
final class PullCommand extends DrushCommands {

  use AutowireTrait;

  /**
   * PullCommand constructor.
   *
   * @param \Drupal\loco_translate\Loco\Pull $locoPull
   *   The Loco Push Api Wrapper.
   * @param \Drupal\loco_translate\TranslationsImport $translationsImport
   *   The translation import service.
   * @param \Drupal\Core\File\FileSystemInterface $fileSystem
   *   The file system service.
   * @param \Drupal\file\FileRepositoryInterface $fileRepository
   *   The file repository service.
   */
  public function __construct(
    #[Autowire(service: 'loco_translate.loco_api.pull')]
    private readonly Pull $locoPull,
    #[Autowire(service: 'loco_translate.translations.import')]
    private readonly TranslationsImport $translationsImport,
    private readonly FileSystemInterface $fileSystem,
    private readonly FileRepositoryInterface $fileRepository,
  ) {
    parent::__construct();
  }

  /**
   * Pull keys & translations from your Loco SaSS into Drupal.
   *
   * @param string $language
   *   Define which language to pull from Loco and in which locale it will be
   *   imported into Drupal. Eg: 'en' or 'fr'.
   * @param array $options
   *   (Optional) An array of options.
   *
   * @throws \Drupal\loco_translate\Exception\LocoApiException
   * @throws \Drupal\loco_translate\Exception\LocoTranslateException
   */
  #[CLI\Command(name: 'loco_translate:pull', aliases: ['loco:pull'])]
  #[CLI\Argument(name: 'language', description: "Define which language to pull from Loco and in which locale it will be imported into Drupal. Eg: 'en' or 'fr'.")]
  #[CLI\Option(name: 'status', description: "Ex: 'translated' or 'fuzzy'. The status of translations to be pulled. [default: all translations are pulled]")]
  #[CLI\Option(name: 'index', description: 'Override default lookup key for the file format. Available: "id", "text" or a custom alias. [default: "text"].')]
  #[CLI\Usage(name: 'drush loco_translate:pull fr --status="fuzzy"', description: 'Pull only fuzzy translations from the Loco SAAS in the french locale.')]
  public function pull(
    string $language,
    array $options = [
      'status' => NULL,
      'index' => NULL,
    ],
  ): void {
    $status = $options['status'];
    $index = $options['index'];

    $this->output()->writeln(sprintf('Importing %s "%s" translations from Loco.', $status ?? 'all', $language));

    $response = $this->locoPull->fromLocoToDrupal($language, $status, $index);

    $destination_directory = 'translations://';
    // Prepare the translations directory if not already existing.
    $destination_writable = $this->fileSystem->prepareDirectory($destination_directory, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);

    if (!$destination_writable) {
      throw new \RuntimeException(sprintf('Download error. Could not move downloaded file from Loco to destination %s.', $destination_directory));
    }

    /** @var \Drupal\file\FileInterface $file */
    $file = $this->fileRepository->writeData($response->__toString(), $destination_directory);

    // Be sure the file is temporary, so will be garbage collected.
    $file->setTemporary();
    $file->save();

    $path = $this->fileSystem->realPath($file->getFileUri());

    $report = $this->translationsImport->fromFile($path, $language);

    $this->output()->writeln(sprintf('Successfully imported all "%s" translations from Loco.', $language));
    $this->output()->writeln(sprintf('Additions: %s', $report['additions']));
    $this->output()->writeln(sprintf('Updates: %s', $report['updates']));
    $this->output()->writeln(sprintf('Deletes: %s', $report['deletes']));
    $this->output()->writeln(sprintf('Skips: %s', $report['skips']));

    // Force a cache clear upon pull in order to have the new
    // translations available immediately.
    drupal_flush_all_caches();
  }

}
