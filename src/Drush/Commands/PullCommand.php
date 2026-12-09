<?php

namespace Drupal\loco_translate\Drush\Commands;

use Drupal\loco_translate\Command\PullCommand as BasePullCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes loco-translate:pull available to Drush 13+.
 *
 * The command lives in \Drupal\loco_translate\Command\PullCommand for the
 * Drupal core CLI (vendor/bin/dr).
 */
#[AsCommand(
  name: 'loco-translate:pull',
  description: 'Pull keys & translations from your Loco SaSS into Drupal.',
  aliases: ['loco_translate:pull', 'loco:pull'],
)]
final class PullCommand extends BasePullCommand {}
