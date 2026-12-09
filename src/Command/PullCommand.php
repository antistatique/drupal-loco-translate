<?php

namespace Drupal\loco_translate\Command;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\Core\File\FileSystemInterface;
use Drupal\file\FileRepositoryInterface;
use Drupal\loco_translate\Loco\Pull;
use Drupal\loco_translate\TranslationsImport;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Pull keys & translations from your Loco SaSS into Drupal.
 *
 * Available through the Drupal core CLI (vendor/bin/dr) and, via
 * \Drupal\loco_translate\Drush\Commands\PullCommand, through Drush.
 */
#[AsCommand(
  name: self::NAME,
  description: 'Pull keys & translations from your Loco SaSS into Drupal.',
  aliases: self::ALIASES,
)]
class PullCommand extends Command {

  use AutowireTrait;

  /**
   * The command name.
   */
  public const NAME = 'loco-translate:pull';

  /**
   * The command aliases, keeping the former Drush names.
   */
  public const ALIASES = ['loco_translate:pull', 'loco:pull'];

  /**
   * PullCommand constructor.
   *
   * @param \Drupal\loco_translate\Loco\Pull $locoPull
   *   The Loco Pull Api Wrapper.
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
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this
      ->addArgument('language', InputArgument::REQUIRED, "Define which language to pull from Loco and in which locale it will be imported into Drupal. Eg: 'en' or 'fr'.")
      ->addOption('status', NULL, InputOption::VALUE_REQUIRED, "Ex: 'translated' or 'fuzzy'. The status of translations to be pulled. [default: all translations are pulled]")
      ->addOption('index', NULL, InputOption::VALUE_REQUIRED, 'Override default lookup key for the file format. Available: "id", "text" or a custom alias. [default: "text"].')
      ->addUsage('fr --status="fuzzy"');
  }

  /**
   * {@inheritdoc}
   *
   * @throws \Drupal\loco_translate\Exception\LocoApiException
   * @throws \Drupal\loco_translate\Exception\LocoTranslateException
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $language = $input->getArgument('language');
    $status = $input->getOption('status');
    $index = $input->getOption('index');

    $output->writeln(sprintf('Importing %s "%s" translations from Loco.', $status ?? 'all', $language));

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

    $output->writeln(sprintf('Successfully imported all "%s" translations from Loco.', $language));
    $output->writeln(sprintf('Additions: %s', $report['additions']));
    $output->writeln(sprintf('Updates: %s', $report['updates']));
    $output->writeln(sprintf('Deletes: %s', $report['deletes']));
    $output->writeln(sprintf('Skips: %s', $report['skips']));

    // Force a cache clear upon pull in order to have the new
    // translations available immediately.
    drupal_flush_all_caches();

    return self::SUCCESS;
  }

}
