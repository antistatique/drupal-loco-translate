<?php

namespace Drupal\loco_translate\Command;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\loco_translate\Loco\Push;
use Drupal\loco_translate\Utility;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Push a local .po file into Loco SAAS.
 *
 * Available through the Drupal core CLI (vendor/bin/dr) and, via
 * \Drupal\loco_translate\Drush\Commands\PushCommand, through Drush.
 */
#[AsCommand(
  name: self::NAME,
  description: 'Push a local .po file into Loco SAAS.',
  aliases: self::ALIASES,
)]
class PushCommand extends Command {

  use AutowireTrait;

  /**
   * The command name.
   */
  public const NAME = 'loco-translate:push';

  /**
   * The command aliases, keeping the former Drush names.
   */
  public const ALIASES = ['loco_translate:push', 'loco:push'];

  /**
   * PushCommand constructor.
   *
   * @param \Drupal\loco_translate\Loco\Push $locoPush
   *   The Loco Push Api Wrapper.
   * @param \Drupal\loco_translate\Utility $utility
   *   The Utility service of Loco Translate.
   */
  public function __construct(
    #[Autowire(service: 'loco_translate.loco_api.push')]
    private readonly Push $locoPush,
    #[Autowire(service: 'loco_translate.utility')]
    private readonly Utility $utility,
  ) {
    parent::__construct();
  }

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this
      ->addArgument('file', InputArgument::REQUIRED, 'Path of the local .po file you want to push into Loco.')
      ->addOption('language', NULL, InputOption::VALUE_REQUIRED, "Ex: 'en' or 'fr'. Define in which language the .po file is written and in which locale you want to import this file into Loco. [default: detect the language from the .po filename]")
      ->addOption('index', NULL, InputOption::VALUE_REQUIRED, 'Override default lookup key for the file format. Available: "id", "text" or a custom alias. [default: "text"].')
      ->addUsage('--language="fr" ./config/translations/fr.po');
  }

  /**
   * {@inheritdoc}
   *
   * @throws \Drupal\loco_translate\Exception\LocoApiException
   * @throws \Drupal\loco_translate\Exception\LocoTranslateException
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $file = $input->getArgument('file');

    // Try to guess the language.
    $language = $input->getOption('language') ?? pathinfo($file, PATHINFO_FILENAME);
    $index = $input->getOption('index');

    $output->writeln(sprintf('Pushing file "%s" in locale "%s"', $file, $language));

    $response = $this->locoPush->fromFileToLoco($file, $language, $index);

    // Save the last push by langcode.
    $this->utility->setLastPush($language, time());

    $output->writeln($response['message']);

    return self::SUCCESS;
  }

}
