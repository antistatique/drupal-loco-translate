ARG BASE_IMAGE_TAG=11.5
FROM wengerk/drupal-for-contrib:${BASE_IMAGE_TAG}

# Disable deprecation notice since PHPUnit 10 with Drupal 10.2 and upper.
# @see https://www.drupal.org/project/drupal/issues/3403491
ENV SYMFONY_DEPRECATIONS_HELPER=weak

ENV COMPOSER_MEMORY_LIMIT=-1

# Install loco/loco as required by the module
# The loco/loco SDK only supports Guzzle 7: allow downgrading Guzzle 8
# (default since Drupal 11.5) to 7.x, which Drupal core supports.
RUN composer require -W loco/loco:^2.0.14

# Register the Drupal and DrupalPractice Standard with PHPCS.
RUN ./vendor/bin/phpcs --config-set installed_paths \
    `pwd`/vendor/drupal/coder/coder_sniffer

# Copy the Analyzer definition files to ease run.
COPY phpcs.xml.dist phpmd.xml ./

# Download & install PHPMD.
RUN set -eux; \
  curl -LJO https://phpmd.org/static/latest/phpmd.phar; \
  chmod +x phpmd.phar; \
  mv phpmd.phar /usr/bin/phpmd
