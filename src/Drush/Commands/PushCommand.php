<?php

namespace Drupal\loco_translate\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\loco_translate\Loco\Push;
use Drupal\loco_translate\Utility;
use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Drush Loco Push Commands.
 */
final class PushCommand extends DrushCommands {

  use AutowireTrait;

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
   * Push a local .po file into Loco SAAS.
   *
   * @param string $file
   *   Path of the local .po file you want to push into Loco.
   * @param array $options
   *   (Optional) An array of options.
   *
   * @throws \Drupal\loco_translate\Exception\LocoApiException
   * @throws \Drupal\loco_translate\Exception\LocoTranslateException
   */
  #[CLI\Command(name: 'loco_translate:push', aliases: ['loco:push'])]
  #[CLI\Argument(name: 'file', description: 'Path of the local .po file you want to push into Loco.')]
  #[CLI\Option(name: 'language', description: "Ex: 'en' or 'fr'. Define in which language the .po file is written and in which locale you want to import this file into Loco. [default: detect the language from the .po filename]")]
  #[CLI\Option(name: 'index', description: 'Override default lookup key for the file format. Available: "id", "text" or a custom alias. [default: "text"].')]
  #[CLI\Usage(name: 'drush loco_translate:push --language="fr" ./config/translations/fr.po', description: 'Push a local .po file into the Loco SAAS in the french locale.')]
  public function push(
    string $file,
    array $options = [
      'language' => NULL,
      'index' => NULL,
    ],
  ): void {
    // Try to guess the language.
    $language = $options['language'];
    if (NULL === $language) {
      $filename = pathinfo($file, PATHINFO_FILENAME);
      $language = $filename;
    }
    $index = $options['index'];

    $this->output()->writeln(sprintf('Pushing file "%s" in locale "%s"', $file, $language));

    $response = $this->locoPush->fromFileToLoco($file, $language, $index);

    // Save the last push by langcode.
    $time = time();
    $this->utility->setLastPush($language, $time);

    $this->output()->writeln($response['message']);
  }

}
