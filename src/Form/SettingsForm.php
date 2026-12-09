<?php

namespace Drupal\loco_translate\Form;

use Drupal\Component\Utility\Xss;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\ConfigTarget;
use Drupal\Core\Form\FormStateInterface;
use Loco\Http\ApiClient;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configure loco translate settings for this site.
 *
 * @internal
 */
final class SettingsForm extends ConfigFormBase {

  /**
   * The configurable language manager.
   *
   * @var \Drupal\language\ConfigurableLanguageManagerInterface
   */
  protected $languageManager;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->languageManager = $container->get('language_manager');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'loco_translate_translate_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['loco_translate.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('loco_translate.settings');
    $languages = $this->languageManager->getLanguages();

    // Initialize a language list to the ones available.
    $language_options = [];
    foreach ($languages as $langcode => $language) {
      $language_options[$langcode] = $language->getName();
    }

    // Get configurations values for both mandatory API keys.
    $readonly_key = $config->get('api.readonly_key');
    $fullaccess_key = $config->get('api.fullaccess_key');

    if (!$readonly_key || !$fullaccess_key) {
      $this->messenger()->addWarning($this->t('Loco Translate requires your Export API key & Full Access API Key.<br/>Fill out the form below or keep secret by adding them to your <code>settings.php</code> file.<br/><small>You may find more informations about API keys on <a href=":loco-url" target="_blank">Loco support</a> pages.</small>', [
        ':loco-url' => 'https://localise.biz/help/developers/api-keys',
      ]));
    }

    $form['api'] = [
      '#type' => 'details',
      '#title' => $this->t('Loco API Keys'),
      // Close the details by default when any API keys is fill.
      '#open' => $readonly_key || $fullaccess_key ? FALSE : TRUE,
    ];
    $form['api']['readonly_key'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Export key'),
      '#description' => $this->t('This key provides read-only access to your data.'),
      '#config_target' => 'loco_translate.settings:api.readonly_key',
    ];
    $form['api']['fullaccess_key'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Full Access key'),
      '#description' => $this->t('This key provides read and write access to your data.'),
      '#config_target' => 'loco_translate.settings:api.fullaccess_key',
    ];

    $form['automation'] = [
      '#tree' => TRUE,
      '#type' => 'details',
      '#title' => $this->t('Automation'),
      '#description' => $this->t('Automation takes care of running periodic tasks like pulling translations from Loco or pushing new assets to Loco.'),
      // Open the details by default when at least one API keys is fill.
      '#open' => $readonly_key || $fullaccess_key ? TRUE : FALSE,
    ];

    $form['automation']['push'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Push'),
    ];
    $form['automation']['push']['interval'] = [
      '#type' => 'select',
      '#title' => $this->t('Run push every'),
      '#options' => [
        0 => $this->t('Never'),
        3600 => $this->t('1 hour'),
        10800 => $this->t('3 hours'),
        21600 => $this->t('6 hours'),
        43200 => $this->t('12 hours'),
        86400 => $this->t('1 day'),
        604800 => $this->t('1 week'),
      ],
      '#config_target' => 'loco_translate.settings:automation.push.interval',
    ];
    $form['automation']['push']['template'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Template'),
      '#description' => $this->t('Template file containing assets to be pushed on Loco.'),
      '#config_target' => new ConfigTarget(
        'loco_translate.settings',
        'automation.push.template',
        toConfig: [self::class, 'filterTemplate'],
      ),
      '#states' => [
        'invisible' => [
          ':input[name="automation[push][interval]"]' => ['value' => 0],
        ],
      ],
    ];
    $form['automation']['push']['langcodes'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Language'),
      '#options' => $language_options,
      '#config_target' => 'loco_translate.settings:automation.push.langcodes',
      '#states' => [
        'invisible' => [
          ':input[name="automation[push][interval]"]' => ['value' => 0],
        ],
      ],
    ];

    $form['automation']['pull'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Import from Loco'),
    ];
    $form['automation']['pull']['interval'] = [
      '#type' => 'select',
      '#title' => $this->t('Run every'),
      '#options' => [
        0 => $this->t('Never'),
        3600 => $this->t('1 hour'),
        10800 => $this->t('3 hours'),
        21600 => $this->t('6 hours'),
        43200 => $this->t('12 hours'),
        86400 => $this->t('1 day'),
        604800 => $this->t('1 week'),
      ],
      '#config_target' => 'loco_translate.settings:automation.pull.interval',
    ];
    $form['automation']['pull']['langcodes'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Language'),
      '#options' => $language_options,
      '#config_target' => 'loco_translate.settings:automation.pull.langcodes',
      '#states' => [
        'invisible' => [
          ':input[name="automation[pull][interval]"]' => ['value' => 0],
        ],
      ],
    ];
    $form['automation']['pull']['status'] = [
      '#type' => 'select',
      '#title' => $this->t('Status', [], ['context' => 'Loco Translate']),
      '#options' => [
        '_none' => $this->t('All'),
        'translated' => $this->t('Only translated'),
        'fuzzy' => $this->t('Only fuzzy'),
      ],
      '#description' => $this->t('Pull translations with a specific status.'),
      '#config_target' => new ConfigTarget(
        'loco_translate.settings',
        'automation.pull.status',
        [self::class, 'statusFromConfig'],
        [self::class, 'statusToConfig'],
      ),
      '#states' => [
        'invisible' => [
          ':input[name="automation[pull][interval]"]' => ['value' => 0],
        ],
      ],
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $values = $form_state->getValues();

    $this->validateKey($form_state->getValue('readonly_key'), $form['api']['readonly_key'], $form_state);
    $this->validateKey($form_state->getValue('fullaccess_key'), $form['api']['fullaccess_key'], $form_state);

    if ($values['automation']['push']['interval'] > 0) {
      $this->validatePushAutomation($values['automation']['push'], $form['automation']['push'], $form_state);
    }

    if ($values['automation']['pull']['interval'] > 0) {
      $this->validatePullAutomation($values['automation']['pull'], $form['automation']['pull'], $form_state);
    }

    parent::validateForm($form, $form_state);
  }

  /**
   * Validate the optional given API Key.
   *
   * @param string $key
   *   The API Key to validate.
   * @param array $form
   *   An associative array containing the structure of the form.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current state of the form.
   */
  private function validateKey($key, array &$form, FormStateInterface $form_state) {
    // Allow the value to be empty.
    if (empty($key)) {
      return;
    }
    $client = ApiClient::factory([
      'key' => $key,
    ]);

    try {
      /** @var \GuzzleHttp\Command\Result */
      $client->authVerify();
    }
    catch (\Exception $e) {
      $form_state->setError($form, $e->getMessage());
    }
  }

  /**
   * Validate the optional push automation.
   *
   * @param array $values
   *   An associative array containing the values to validate.
   * @param array $form
   *   An associative array containing the structure of the form.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current state of the form.
   */
  private function validatePushAutomation(array $values, array &$form, FormStateInterface $form_state) {
    // Get enabled langcode(s).
    $langcodes = array_filter($values['langcodes'], function ($enabled) {
      return $enabled !== 0;
    });
    if (!$langcodes) {
      $form_state->setError($form['langcodes'], $this->t('@name field is required.', ['@name' => $form['langcodes']['#title']]));
    }

    if (!$values['template']) {
      $form_state->setError($form['template'], $this->t('@name field is required.', ['@name' => $form['template']['#title']]));
    }

    if ($values['template'] && !is_file($values['template'])) {
      $form_state->setError($form['template'], $this->t('@name path should be a readable file.', ['@name' => $form['template']['#title']]));
    }
  }

  /**
   * Validate the optional pull automation.
   *
   * @param array $values
   *   An associative array containing the values to validate.
   * @param array $form
   *   An associative array containing the structure of the form.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current state of the form.
   */
  private function validatePullAutomation(array $values, array &$form, FormStateInterface $form_state) {
    // Get enabled langcode(s).
    $langcodes = array_filter($values['langcodes'], function ($enabled) {
      return $enabled !== 0;
    });
    if (!$langcodes) {
      $form_state->setError($form['langcodes'], $this->t('@name field is required.', ['@name' => $form['langcodes']['#title']]));
    }
  }

  /**
   * Strip any XSS from the push template path before saving it.
   *
   * @param string|null $template
   *   The submitted template path.
   *
   * @return string
   *   The filtered template path.
   */
  public static function filterTemplate(?string $template): string {
    return Xss::filter((string) $template);
  }

  /**
   * Map the stored pull status to the form value.
   *
   * @param string|null $status
   *   The stored status, NULL when all translations are pulled.
   *
   * @return string
   *   The form value.
   */
  public static function statusFromConfig(?string $status): string {
    return $status ?? '_none';
  }

  /**
   * Map the submitted pull status to the stored value.
   *
   * @param string $status
   *   The submitted status.
   *
   * @return string|null
   *   The status to store, NULL to pull all translations.
   */
  public static function statusToConfig(string $status): ?string {
    return $status !== '_none' ? $status : NULL;
  }

}
