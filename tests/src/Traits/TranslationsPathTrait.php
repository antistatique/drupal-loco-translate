<?php

namespace Drupal\Tests\loco_translate\Traits;

/**
 * Sets the translations:// stream wrapper directory across Drupal versions.
 */
trait TranslationsPathTrait {

  /**
   * Sets the directory used by the translations:// stream wrapper.
   *
   * Since Drupal 11.4 the locale.settings:translation.path config is
   * deprecated in favor of the locale_translation_path setting.
   *
   * @param string $path
   *   The translations directory. An empty string restores the default one.
   *
   * @see https://www.drupal.org/node/3571594
   */
  protected function setTranslationsPath(string $path): void {
    if (version_compare(\Drupal::VERSION, '11.4', '>=')) {
      $this->setSetting('locale_translation_path', $path === '' ? NULL : $path);
      return;
    }

    \Drupal::configFactory()->getEditable('locale.settings')
      ->set('translation.path', $path)
      ->save();
  }

}
