<?php

namespace Drupal\loco_translate\Loco;

use Drupal\loco_translate\Exception\LocoApiException;
use Drupal\loco_translate\Exception\LocoTranslateException;
use Drupal\loco_translate\Utility;
use Loco\Http\ApiClient;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Pull asset(s) & translation(s) from Loco to Drupal.
 */
class Pull {

  /**
   * Constructor.
   *
   * @param \Loco\Http\ApiClient $client
   *   Loco Api Client.
   * @param \Drupal\loco_translate\Utility $utility
   *   Utility methods for Loco Translate.
   */
  public function __construct(
    #[Autowire(service: 'loco_translate.api_client.read_only')]
    private ApiClient $client,
    protected Utility $utility,
  ) {}

  /**
   * Set the API Client.
   *
   * @param \Loco\Http\ApiClient $api_client
   *   Loco Api Client.
   */
  public function setApiClient(ApiClient $api_client) {
    $this->client = $api_client;
  }

  /**
   * Get back all assets & translation string from Loco to Drupal.
   *
   * @param string $locale
   *   The locale code.
   * @param string $status
   *   Export translations with a specific status or flag.
   * @param string $index
   *   Override lookup key for the file format: "id", "text" or a custom alias.
   *
   * @return \Loco\Http\Result\RawResult
   *   The result of the query.
   *
   * @throws \Drupal\loco_translate\Exception\LocoApiException
   * @throws \Drupal\loco_translate\Exception\LocoTranslateException
   *
   * @see https://localise.biz/api/#!/import/import
   */
  public function fromLocoToDrupal($locale, $status = NULL, $index = NULL) {
    // Check for existing & enabled langcode.
    if (!$this->utility->isLangcodeEnabled($locale)) {
      throw LocoTranslateException::invalidLangcode($locale);
    }

    try {
      /** @var \Loco\Http\Result\RawResult */
      $result = $this->client->exportLocale([
        'ext' => 'po',
        'index' => $index,
        'locale' => $locale,
        'no-folding' => TRUE,
        'status' => $status,
      ]);
    }
    catch (\Exception $e) {
      throw LocoApiException::unhandled($e);
    }

    return $result;
  }

}
