# Changelog
Starting from v3.0.0, all notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [4.1.1] - 2026-12-20

### Fixed
- Send the login name to the IMAP server as entered, instead of replacing an email address with the uid of an account that has it
  [#374](https://github.com/nextcloud/user_external/pull/374)
- Show "Login is temporarily unavailable" instead of marking app passwords invalid when the login server cannot be reached
  [#376](https://github.com/nextcloud/user_external/pull/376)
- Keep one account per user when logging in with a different letter case
  [#379](https://github.com/nextcloud/user_external/pull/379)

### Changed
- Dependency updates

## [4.1.0] - 2026-12-19

### Added
- Admin settings page to configure the authentication backends
  [#285](https://github.com/nextcloud/user_external/pull/285) [#354](https://github.com/nextcloud/user_external/pull/354) [#360](https://github.com/nextcloud/user_external/pull/360) @miaulalala
- HTTP Digest authentication for the WebDAV backend
  [#287](https://github.com/nextcloud/user_external/pull/287) @miaulalala
- Choose the SASL mechanism of the IMAP backend via login options
  [#312](https://github.com/nextcloud/user_external/pull/312) @qaxi
- Screenshots for the app store
  [#362](https://github.com/nextcloud/user_external/pull/362)

### Changed
- Make compatible with Nextcloud 35 and 36
  [#317](https://github.com/nextcloud/user_external/pull/317) @kdomke [#361](https://github.com/nextcloud/user_external/pull/361)
- Rewrite the WebDAV section of the README
  [#359](https://github.com/nextcloud/user_external/pull/359)
- Use SPDX licence identifiers and make the app REUSE compliant
  [#355](https://github.com/nextcloud/user_external/pull/355) [#356](https://github.com/nextcloud/user_external/pull/356)
- Dependency updates

## [4.0.0] - 2026-04-15

- Make compatible with Nextcloud 31, 32, 33, and 34
  [#283](https://github.com/nextcloud/user_external/pull/283) [#286](https://github.com/nextcloud/user_external/pull/286)
- Bump symfony/process from 5.4.7 to 5.4.46
  [#262](https://github.com/nextcloud/user_external/pull/262)
- Fix: Set up logger instance in base constructor
  [#272](https://github.com/nextcloud/user_external/pull/272) @hschletz

## [3.4.0]
- Fix out-of-bound array access in IMAP backend 
  [#229](https://github.com/nextcloud/user_external/pull/229) @BjoKaSH
- Distinguish wrong credentials from other problems in logging output for IMAP backend
  [#228](https://github.com/nextcloud/user_external/pull/228) @BjoKaSH
- 🐛 FIX: wrong user count
  [#249](https://github.com/nextcloud/user_external/pull/249)
- Make compatible with Nextcloud 29
  [#256](https://github.com/nextcloud/user_external/pull/256)

## [3.3.0] - 2024-03-30
- Fix wrong capitalisation of `WebDavAuth` class name in readme
  [#238](https://github.com/nextcloud/user_external/pull/238) @pierrecorsini
- Mark compatible with Nextcloud 28
  [#241](https://github.com/nextcloud/user_external/pull/241) @Glandos

## [3.2.0] - 2023-06-13
- Fix IMAP authentication on empty mailboxes
  [#164](https://github.com/nextcloud/user_external/pull/164) @tem-hth
- Trim doesn't accept null anymore
  [#217](https://github.com/nextcloud/user_external/pull/217) @Glandos

## [3.1.0] - 2022-12-27
- Support for Nextcloud 25
  [#212](https://github.com/nextcloud/user_external/pull/212) @michael-dev

## [3.0.0] - 2022-04-26
### Breaking Changes
- Namespace change: ⚠This requires configuration changes to be applied to your config.php.⚠\
  Specifically the `class` attribute needs to be changed to the full class path starting with `\OCA\UserExternal\` and ending with the name of the specific authentication backend you use (e.g. IMAP or FTP). Check the [README.md](https://github.com/nextcloud/user_external#readme) for the concrete value you have to set.

### Added
- Support for Nextcloud 23 and 24
  [#191](https://github.com/nextcloud/user_external/pull/191) @MarBie77
- New CI config (migrate to Github Workflows)
  [#192](https://github.com/nextcloud/user_external/pull/192) @skjnldsv

## Older releases
For versions before 3.0.0 please check the [github releases](https://github.com/nextcloud/user_external/releases) for release notes.
