<?php

namespace Drupal\loco_translate\Drush\Commands;

use Drupal\loco_translate\Command\PushCommand as BasePushCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes loco-translate:push available to Drush 13+.
 *
 * The command lives in \Drupal\loco_translate\Command\PushCommand for the
 * Drupal core CLI (vendor/bin/dr).
 */
#[AsCommand(
  name: 'loco-translate:push',
  description: 'Push a local .po file into Loco SAAS.',
  aliases: ['loco_translate:push', 'loco:push'],
)]
final class PushCommand extends BasePushCommand {}
