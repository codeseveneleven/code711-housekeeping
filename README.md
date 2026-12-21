# Code711 Housekeeping

[![Latest Stable Version](https://poser.pugx.org/code711/code711-housekeeping/v/stable.svg)](https://extensions.typo3.org/extension/code711_housekeeping/)
[![TYPO3 14](https://img.shields.io/badge/TYPO3-14-orange.svg)](https://get.typo3.org/version/14)
[![Total Downloads](https://poser.pugx.org/code711/code711-housekeeping/d/total.svg)](https://packagist.org/packages/code711/code711-housekeeping)
[![Monthly Downloads](https://poser.pugx.org/code711/code711-housekeeping/d/monthly)](https://packagist.org/packages/code711/code711-housekeeping)

**See at a glance which of your TYPO3 projects need an update – right in the TYPO3 dashboard.**

The extension reads the `composer.lock` of each of your projects from GitLab and compares the installed TYPO3 version
with the latest available release. The result is shown in dashboard widgets, colour-coded by urgency.

## Compatibility

| Extension version | TYPO3     | PHP    |
|-------------------|-----------|--------|
| 5.x               | 14.3 LTS  | ≥ 8.2  |
| 4.x               | 13        | ≥ 8.2  |
| 2.x               | 12        | ≥ 8.1  |

> **Note:** API calls via the `code711_api` extension are no longer supported. If you need them, use version 2.x.

Currently only **GitLab** repositories are supported.

## Quick start

1. Install the extension:
   ```bash
   composer req code711/code711-housekeeping
   ```
2. Activate it and enter a GitLab access token in the extension configuration (see [Configuration](#extension-configuration)).
3. Create a `Housekeeping: Project` record for each project in the **List** module.
4. Save the record – the version data is fetched from GitLab automatically.
5. Add the *Housekeeping* widgets to your dashboard.

## Extension configuration

*Admin Tools › Settings › Extension Configuration › code711_housekeeping*

| Setting           | Purpose                                                        | Default                          |
|-------------------|----------------------------------------------------------------|----------------------------------|
| `http_auth_token` | GitLab personal access token (fallback for all projects)       | –                                |
| `defaultBranch`   | Branch to read `composer.lock` from (fallback)                 | `master`                         |
| `orangeVersions`  | TYPO3 major versions always shown **orange** (comma-separated) | `10`                             |
| `redVersions`     | TYPO3 major versions always shown **red** (comma-separated)    | `8,9`                            |
| `typo3Url`        | TYPO3 release API                                              | `https://get.typo3.org/v1/api/`  |
| `packagistUrl`    | Packagist API                                                  | `https://repo.packagist.org/p2/` |

## Records

### Project (`Housekeeping: Project`)

Fields you fill in:

| Field     | Purpose                                         | Example                                 |
|-----------|-------------------------------------------------|-----------------------------------------|
| title     | Name shown in the dashboard                     | My project                              |
| url       | Link to the website (preview only)              | https://example.org                     |
| giturl    | GitLab repository URL                           | https://gitlab.example.org/group/project |
| gittoken  | Personal access token (optional, see below)     | glpat-xxx                               |
| gitbranch | Branch to read `composer.lock` from (optional)  | main                                    |
| group     | Group of the project (optional)                 | My group                                |

Fields filled in automatically (read-only in the backend form):

| Field    | Content                                          | Example                |
|----------|--------------------------------------------------|------------------------|
| version  | Installed TYPO3 version                          | 14.3.14                |
| php      | PHP version from `platform-overrides` in the lock | 8.4                    |
| latest   | Latest TYPO3 release of the same major version   | 14.3.14                |
| type     | Type of that release                             | security               |
| elts     | Release is an ELTS release                       | 1                      |
| severity | Colour in the dashboard (see below)              | bg-green               |
| packages | TYPO3 extensions from `composer.lock`            | vendor/extension 1.2.0 |

### Group (`Housekeeping: Group`, optional)

Groups bundle projects, e.g. by team or customer. Widgets can be limited to certain groups.

| Field    | Purpose                                         | Example  |
|----------|-------------------------------------------------|----------|
| title    | Name shown in the project record                | My group |
| code     | Key used in widget configuration and command    | mygroup  |
| gittoken | Access token for all projects of this group     | glpat-xxx |

### Which token and branch are used?

* **Token:** project → group → extension configuration (first one that is set wins)
* **Branch:** project → extension configuration

## How the sync works

A project is synced **when its record is saved** and **when the command runs**. For each project the sync:

1. reads `composer.lock` from the GitLab repository,
2. sets the TYPO3 and PHP version,
3. updates the package list to match the TYPO3 extensions in the lock file (adds new ones, updates versions, removes
   packages that are gone) and looks up their latest version on Packagist,
4. looks up the latest TYPO3 release for the project's major version and sets the colour.

If the sync fails while saving (e.g. the token is rejected), the record is still saved. The error is logged and shown
as a warning.

### Colours

| Colour   | Meaning                                                      |
|----------|--------------------------------------------------------------|
| red      | Major version is listed in `redVersions`                     |
| orange   | Major version is listed in `orangeVersions`                  |
| green    | Project is on the latest release                             |
| dark red | Project is outdated and the latest release is a security fix |
| orange   | Project is outdated (regular release)                        |

## Command

Sync all projects:

```bash
vendor/bin/typo3 housekeeping:update
```

Sync only projects of certain groups (by group `code`):

```bash
vendor/bin/typo3 housekeeping:update code711 12bis3
```

Tip: add the command as a task in the **Scheduler** to keep the data up to date. It returns an error code if at least
one project could not be synced.

## Dashboard widgets

The extension provides three widgets in the widget group *Housekeeping*:

| Widget       | Shows                                  |
|--------------|----------------------------------------|
| Projects     | TYPO3 version and status per project   |
| PHP versions | PHP version per project                |
| Extensions   | Installed extensions and their updates |

They work out of the box. To customise one, override it in your site package's `Configuration/Services.yaml`.
You can also copy the definition with a new service name and identifier to get an additional widget.

```yaml
services:
    dashboard.widget.projects:
        class: 'Code711\Code711Housekeeping\Widgets\ProjectsWidget'
        arguments:
            $options:
                groups:
                    - mygroupx
                    - mygroupy
                sorting:
                    - 'severity desc'
                    - 'version asc'
                    - 'title asc'
        tags:
            - name: dashboard.widget
              identifier: 'projects'
              groupNames: 'housekeeping'
              title: 'My own widget title'
              description: 'LLL:EXT:code711_housekeeping/Resources/Private/Language/locallang.xlf:widgets.projects.description'
              iconIdentifier: 'content-widget-text'
              height: 'large'
              width: 'large'
```

Options:

* **groups** – only show projects of these group codes. Leave empty to show all projects.
* **sorting** – list of `field order`, with field `title`, `version`, `latest`, `severity`, `php` or `type` and order
  `asc` or `desc`. Invalid entries are ignored.

After changing `Services.yaml`, flush the caches (*Admin Tools › Maintenance*).

## Changelog

### 5.0.0
* [!!!][TASK] require TYPO3 14.3 and PHP 8.2, drop TYPO3 13 support
* [!!!][FEATURE] `housekeeping:update` filters by group `code` instead of group title; without arguments all projects
  are synced (no more hard-coded default groups)
* [!!!][FEATURE] packages are synchronized with `composer.lock`: versions are updated and packages no longer in the lock
  file are removed
* [!!!][TASK] synced fields (version, latest, type, elts, severity, php, packages) are read-only in the backend form
* [!!!][TASK] remove unused extension setting `projectsUrl`
* [BUGFIX] versions of already known packages are updated on every sync
* [BUGFIX] a project without group no longer breaks the sync
* [BUGFIX] a failing sync no longer breaks saving the project record; it is logged and shown as warning
* [TASK] use dependency injection, the core `RequestFactory` and `#[AsCommand]`
* [TASK] dashboard widgets share one query and only sort by allowed fields
* [TASK] replace TCA `searchFields` by `searchable`
* [TASK] migrate tests to PHPUnit attributes

### 4.0.1
* [TASK] update documentation

### 4.0.0
* [TASK] updates for v13

### 3.4.0
* [FEATURE] add new widget for extensions
* [FEATURE] add new widgets php version
* [TASK] update licence header
* [TASK] add licence + update readme
* [FEATURE] add php version to dashboard
