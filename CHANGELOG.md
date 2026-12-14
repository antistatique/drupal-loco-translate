# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [3.0.12] - 2026-12-14
### Changed
- ci(gitlab): ignore the loco/loco SDK Guzzle 7 deprecations on Drupal 11.5
- ci: test Drupal 11.5 as a stable version
- build(docker): use Drupal 11.5 as default base image
- ci: run Upgrade Status on Drupal 11.5
- ci(gitlab): always run the next minor Drupal version
- docs(gitlab-ci): refresh outdated Drupal versions in comments
- build: install the loco/loco SDK with -W to allow downgrading to Guzzle 7
- refactor: use DeprecationHelper for the requirement severity fallback
- style(test): import the classes covered by the CoversClass and CoversMethod attributes
- ci: use the upgrade-status:analyze command name

### Fixed
- fix: stop using the locale APIs deprecated in Drupal 11.4 and 11.5
- fix: add the array return type to the Twig extension functions
- test: use expectUserDeprecationMessage() on Drupal 11.4+

## [3.0.11] - 2026-12-10
### Changed
- ci(phpstan): raise PHPStan from level 1 to level 5
- test: make every test setUp() method protected
- refactor: move the cron pull & push logic from `inc/*.inc` into the OOP `CronHook`, keeping `loco_translate_cron_pull()` & `loco_translate_cron_push()` as legacy wrappers in `loco_translate.module`
- refactor: port the Drush commands to Symfony Console commands in `src/Command` for the Drupal core CLI (`vendor/bin/dr`), with thin Drush wrappers in `src/Drush/Commands`, and remove the deprecated `drush.services.yml`
- build(deps): require `loco/loco` ^2.0.14 instead of `*` with a conflict rule
- build(deps): require `drupal/coder` ^9 only
- refactor: remove the leading backslash of class names in `loco_translate.services.yml`
- refactor: save the settings form through `#config_target` and make `loco_translate.settings` fully validatable
- refactor: autowire the module services, keeping every service ID and adding class aliases for `Utility`, `TranslationsImport`, `Loco\Pull` & `Loco\Push`
- refactor: move hook_requirements to hook_runtime_requirements, hook_update_requirements & InstallRequirementsInterface (Drupal 11.2+) keeping a legacy shim for older cores

### Deprecated
- deprecate `loco_translate_cron_pull()` & `loco_translate_cron_push()` in favor of `CronHook::pull()` & `CronHook::push()`, removed from 4.0.0

### Removed
- ci: remove the abandoned PHP Copy/Paste Detector (phpcpd) job, tool and docs

### Fixed
- fix: the settings form showed "Only translated" instead of "All" once the pull status "All" was saved
- fix: remove the deprecated REQUIREMENT_ERROR constant usages (removed from Drupal 12)
- fix: the Full Access API key requirement link to the settings form was empty

## [3.0.10] - 2026-11-24
### Changed
- docs(readme): update the supported Drupal versions
- refactor: mark internal classes final and use constructor property promotion
- ci: rename the docker-compose build steps to docker compose
- ci: test Drupal 11.4 as a stable version
- build(docker): use Drupal 11.4 as default base image
- ci: run Upgrade Status on Drupal 11.4
- docs(gitlab-ci): refresh outdated Drupal versions in comments
- refactor: convert procedural hooks to invokable OOP hook classes

### Removed
- ci: remove PhpDeprecationDetector (phpdd) job, tool and docs

### Fixed
- fix(ci): use the PHPMD 3 `analyze` command
- fix(phpcs): remove the stray `>` after the exclude patterns
- fix(phpstan): inject the optional filter plugin manager in HelpHook instead of calling \Drupal

## [3.0.9] - 2026-09-03
### Fixed
- fix: add codesniffer to the cspell project dictionary
- fix: do not store entity storage as a class property

## [3.0.8] - 2026-07-02
### Added
- feat: add logo.png for project browser

## [3.0.7] - 2026-05-15
### Changed
- update the pull form with a cache rebuild option
- update the pull command with a cache rebuild operation

## [3.0.6] - 2026-04-20
### Removed
- remove drush from dev-dependency
- remove usage of deprecated (drupal 12) \_locale_translation_default_update_options

### Added
- allow drupal/coder:^9
- add experimental coverage of Drupal 11.4
- add PHPUnit 10 PHP attributes (`#[Group]`, `#[RunTestsInSeparateProcesses]`, `#[CoversClass]`, `#[CoversMethod]`, `#[CoversFunction]`, `#[DataProvider]`) to all test classes
- add `phpstan (previous major)` CI job that strips PHPUnit attribute lines before analysis against Drupal 10.

### Changed
- suppress PHPStan false positives for REQUIREMENT_ERROR on Drupal 11+
- annotate unsafe new static() usages per Drupal PHPStan guidelines
- remove expects(self::any()) from mock setup in PullCommandTest

## [3.0.5] - 2026-01-26
### Added
- add official support of drupal 10.6
- add official support of drupal 11.3

### Changed
- remove deprecated usage of FileSystemInterface::basename

## [3.0.4] - 2025-08-25
### Fixed
- replace deprecated constant REQUIREMENT_ERROR by RequirementSeverity::Error
- fix division by zero when using a key for a brand new project with no assets in it - #3537439

### Added
- add official support of drupal 10.5
- add official support of drupal 11.2

### Removed
- drop coverage of Drupal 10.0.x
- drop coverage of Drupal 10.1.x
- drop coverage of Drupal 10.2.x
- drop coverage of Drupal 10.3.x
- drop coverage of Drupal 10.4.x

## [3.0.3] - 2025-05-15
### Added
- add official support of drupal 11.1

### Removed
- drop support of Drupal 9.x
- remove scanning CSS/JS with phpcs (deprecated and support will be removed in PHP_CodeSniffer 4.0)

## [3.0.2] - 2024-08-20
### Changed
- fix deprecation by passing @dataprovider as static function
- fix usage of deprecated method returnArgument use willReturnArgument instead
- fix construction of SettingsForm with new parameter added to \Drupal\Core\Form\ConfigFormBase for Drupal 10.2
- add coverage of Drupal 11.0-dev
- upgrade Docker Database mariadb 10.3.8 -> 10.6

### Added
- add cpsell project words for Gitlab-CI
- add official support of drupal 11.0
- add official support of drupal 10.3

### Removed
- remove legacy version annotation on docker-compose.yml

### Fixed
- fix obsolete docker-compose command in CIs

## [3.0.1] - 2024-03-01
### Changed
- re-enable PHPUnit Symfony Deprecation notice
- remove usage of deprecated ContainerAware class
- replace deprecated watchdog_exception by Drupal::logger

### Fixed
- fix issue #3329340 - PHPUnit deprecated prophecy integration
- fix phpcs use statements should be sorted alphabetically
- add phpstan.neon file

### Added
- add Drupal GitlabCI
- add coverage of Drupal 10.2.x
- add coverage of Drupal 11.0-dev

### Removed
- drop tests support on Drupal <= 9.4

## [3.0.0] - 2022-11-18
### Added
- add Drush 10 on Drupal CI
- add Drush 10 as dev dependency
- add official support of drupal 9.5 & 10.0

### Changed
- Bump major release number in order of using Drupal new semver system

### Removed
- drop support of drupal below 9.3.x

### Fixed
- fix issue #3318022 by wengerk: DrupalCI - Error: Class "Drush\Commands\DrushCommands
- fix deprecation file_save_data for Drupal 10 compatibilities
- fix deprecation drupal_get_path for Drupal 10 compatibilities
- fix TwigExtensions deprecation for Drupal 10 compatibilities
- fix deprecation of theme classy for Drupal 10 compatibilities

## [2.2.0] - 2022-10-21
### Added
- update changelog form to follow keepachangelog format
- add dependabot for Github Action dependency
- add support Drupal 9.5
- add upgrade-status check

### Removed
- disable symfony deprecations helper on phpunit
- remove satackey/action-docker-layer-caching on Github Actions
- drop support Drupal 8.8
- drop support of drupal below 9.0

## [2.1.0] - (2022-05-10)
### Added
- fix generated File on Pull operation as Permanent

## [2.0.0] - (2021-11-29)
### Added
- fix phpunit 9+ deprecation - assertInternalType
- fix Issue #3095292 by wengerk: drush loco_translate:pull can't specify the --status parameters
- fix Issue #3156326 by wengerk: Translate folder does not exists when pull
- fix Issue #3177286 by wengerk: Call to a member function getFileUri() on bool when "translations://" or "locale.settings.translation.path" not set

## [2.0.0-beta1] - (2020-07-02)
### Added
- replace drupal_ti by wengerk/docker-drupal-for-contrib
- ensure compatibility with Drupal 8.8+
- ensure compatibility with Drupal 9

## [1.0.0] - (2020-07-02)
### Added
- stable release from 8.x to 8.7.x

## [1.0.0-beta1] - (2019-10-21)
### Added
- add push automation via Cron
- add pull automation via Cron
- cover and improve the utility storage of last pull/push getter/setter
- change how the loco:pull command works by forcing the language as parameter instead of option
- add the 'index' on push/pull as optionnal
- update utility get last push/pull with default to zero instead of null
- update loco_translate schema with langcodes sequence type
- add form settings validations on push/pull automations & removed unecessary gettext

## [1.0.0-alpha1] - (2019-06-24)
### Added
- first alpha release with basic features
- push command from .po file to Loco SaSS
- pull command from Loco SaSS to Drupal database
- basic form settings with Loco SaSS API credentials

[Unreleased]: https://github.com/antistatique/drupal-loco-translate/compare/3.0.12...HEAD
[3.0.12]: https://github.com/antistatique/drupal-loco-translate/compare/3.0.11...3.0.12
[3.0.11]: https://github.com/antistatique/drupal-loco-translate/compare/3.0.10...3.0.11
[3.0.10]: https://github.com/antistatique/drupal-loco-translate/compare/3.0.9...3.0.10
[3.0.9]: https://github.com/antistatique/drupal-loco-translate/compare/3.0.8...3.0.9
[3.0.8]: https://github.com/antistatique/drupal-loco-translate/compare/3.0.7...3.0.8
[3.0.7]: https://github.com/antistatique/drupal-loco-translate/compare/3.0.6...3.0.7
[3.0.6]: https://github.com/antistatique/drupal-loco-translate/compare/3.0.5...3.0.6
[3.0.5]: https://github.com/antistatique/drupal-loco-translate/compare/3.0.4...3.0.5
[3.0.4]: https://github.com/antistatique/drupal-loco-translate/compare/3.0.3...3.0.4
[3.0.3]: https://github.com/antistatique/drupal-loco-translate/compare/3.0.2...3.0.3
[3.0.2]: https://github.com/antistatique/drupal-loco-translate/compare/3.0.1...3.0.2
[3.0.1]: https://github.com/antistatique/drupal-loco-translate/compare/3.0.0...3.0.1
[3.0.0]: https://github.com/antistatique/drupal-loco-translate/compare/8.x-2.2...3.0.0
[2.2.0]: https://github.com/antistatique/drupal-loco-translate/compare/8.x-2.1...8.x-2.2
[2.1.0]: https://github.com/antistatique/drupal-loco-translate/compare/8.x-2.0...8.x-2.1
[2.0.0]: https://github.com/antistatique/drupal-loco-translate/compare/8.x-2.0-beta1...8.x-2.0
[2.0.0-beta1]: https://github.com/antistatique/drupal-loco-translate/compare/8.x-1.0...8.x-2.0-beta1
[1.0.0]: https://github.com/antistatique/drupal-loco-translate/compare/8.x-1.0-beta1...8.x-1.0
[1.0.0-beta1]: https://github.com/antistatique/drupal-loco-translate/compare/8.x-1.0-alpha1...8.x-1.0-beta1
[1.0.0-alpha1]: https://github.com/antistatique/drupal-loco-translate/releases/tag/8.x-1.0-alpha1
