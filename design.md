# Design

This document describes the current structure of the `ExaminationProtocol` ILIAS plugin.

## Overview

`ExaminationProtocol` is a `Services/UIComponent/UserInterfaceHook` plugin. It integrates into ILIAS test objects and adds a dedicated protocol area for managing examination-related metadata and events.

The plugin is only available for ILIAS test objects (`tst`) and only for users with write permission on the test reference id.

## Entry Points

### Plugin Metadata

`plugin.php` defines the ILIAS plugin metadata:

- plugin id: `texa`
- version: `0.7.8`
- supported ILIAS versions: `11.00` to `11.999`
- responsible contact: Ulf Bischoff

### Plugin Class

`classes/class.ilExaminationProtocolPlugin.php` extends `ilUserInterfaceHookPlugin`.

Responsibilities:

- declares component, slot and plugin constants
- registers plugin settings in the DIC as `plugin.examinationprotocol.settings`
- provides singleton access through `getInstance()`
- checks object access through `hasAccess()`
- exposes `getProtocolExportByTestID(string $test_id)` as a small public API for retrieving the latest HTML export resource id

### UI Hook

`classes/class.ilExaminationProtocolUIHookGUI.php` extends `ilUIHookPluginGUI`.

Responsibilities:

- listens to ILIAS GUI modifications for `tabs` and `sub_tabs`
- adds the `Examination Protocol` main tab on writable test objects
- adds plugin subtabs for protocol, settings, supervisors, locations, participants and export
- keeps the tab active when navigating through plugin controllers and selected ILIAS repository search flows

The tab is shown only if the global operation mode is `all`.

### Plugin Configuration

`classes/class.ilExaminationProtocolConfigGUI.php` extends `ilPluginConfigGUI`.

Responsibilities:

- renders the plugin configuration form with the ILIAS UI framework
- stores global operation mode and default export mode
- persists values through `ilExaminationProtocolSettings`

## Controller Structure

The plugin GUI is organized under `classes/GUI/`.

`ilExaminationProtocolBaseController` is the shared base class for most object-specific GUI controllers. It:

- checks plugin access
- resolves the current test object from `ref_id`
- creates an empty protocol settings record if none exists yet
- loads protocol settings, locations and protocol state from the database
- prepares the standard ILIAS template, locator, title and toolbar context
- provides shared command handling for `show`, `save` and `delete`

Main GUI classes:

- `ilExaminationProtocolEventGUI`: protocol entry overview
- `ilExaminationProtocolEventInputGUI`: create or edit protocol entries
- `ilExaminationProtocolEventParticipantsGUI`: participant assignment for protocol entries
- `ilExaminationProtocolGeneralSettingsGUI`: test-specific protocol settings
- `ilExaminationProtocolSupervisorGUI`: supervisor management
- `ilExaminationProtocolLocationGUI`: location management
- `ilExaminationProtocolParticipantsGUI`: protocol participant overview
- `ilExaminationProtocolParticipantsEditGUI`: participant editing
- `ilExaminationProtocolExportGUI`: export creation and revision handling

Table classes render ILIAS table rows by using templates from `templates/default/`.

## General Services

The general classes live in `classes/General/`.

- `ilExaminationProtocolDBConnector`: central database access layer
- `ilExaminationProtocolSettings`: global plugin settings stored through `ilSetting`
- `ilExaminationProtocolExporter`: creates HTML exports and stores them in IRSS
- `ilExaminationProtocolHTMLBuilder`: builds export HTML from templates and protocol data
- `ilExaminationProtocolStakeholder`: IRSS stakeholder for plugin-owned exports
- `ilExaminationProtocolEventEnumeration`: event category constants
- `ilExaminationProtocolParticipantStatusEnumeration`: participant status constants

## Data Model

The database schema is created and migrated in `sql/dbupdate.php`. Table names use the `tst_uihk_texa_` prefix.

### `tst_uihk_texa_general`

Stores one protocol settings record per test object.

Important columns after migrations:

- `protocol_id`: primary key
- `test_id`: related ILIAS test id
- `exam_responsible_persons`: responsible persons text
- `exam_description`: examination description
- `examination_mode`: examination type flag
- `tools_mode`: tools mode flag
- `tools_description`: tools description
- `supervision_mode`: supervision flag
- `resources_mode`: resources policy flag
- `resources_description`: resources description
- `location_mode`: location mode flag
- `resource_storage_id`: serialized IRSS resource id for HTML exports

### `tst_uihk_texa_location`

Stores locations for a protocol.

- `location_id`: primary key
- `protocol_id`: related protocol
- `designation`: location name

### `tst_uihk_texa_supvis`

Stores supervisors for a protocol.

- `supervisor_id`: primary key
- `protocol_id`: related protocol
- `designation`: supervisor name or designation

### `tst_uihk_texa_partic`

Stores participants assigned to a protocol.

- `participant_id`: primary key
- `protocol_id`: related protocol
- `usr_id`: ILIAS user id
- `participant_status`: plugin-specific participant status
- `location_id`: assigned location, `0` if no location is assigned

Participant display data is joined from ILIAS `usr_data`.

### `tst_uihk_texa_protocol`

Stores protocol entries.

- `entry_id`: primary key
- `protocol_id`: related protocol
- `supervisor_id`: optional supervisor
- `location_id`: optional location
- `start_time`: event start
- `end_time`: event end
- `created_time`: creation timestamp
- `event_category`: event category
- `description`: entry description
- `modified_time`: last modification timestamp
- `modified_by`: ILIAS user id of last editor
- `created_by`: ILIAS user id of creator

### `tst_uihk_texa_propar`

Associates protocol entries with participants.

- `propar_id`: primary key
- `protocol_id`: related protocol
- `entry_id`: related protocol entry
- `participant_id`: related participant

## Important Relationships

- One ILIAS test has one protocol settings record in `tst_uihk_texa_general`.
- One protocol can have many locations, supervisors, participants and entries.
- One protocol entry can be linked to many participants through `tst_uihk_texa_propar`.
- Export revisions are not stored directly in plugin tables; only the IRSS resource id is stored in `tst_uihk_texa_general.resource_storage_id`.

## External ILIAS Interfaces

The plugin uses these ILIAS APIs and services:

- `ilUserInterfaceHookPlugin` and `ilUIHookPluginGUI` for UI integration
- `ilPluginConfigGUI` for plugin administration
- `ilCtrl` and `ilUIPluginRouterGUI` for routing
- `ilTabsGUI` for main tabs and subtabs
- ILIAS UI framework for configuration and forms
- `ilDBInterface` for database access
- `ilSetting` for global plugin settings
- `ilAccessHandler` for permission checks
- `ilObjectFactory`, `ilObjTest` and repository GUI classes for test object context
- `ILIAS\ResourceStorage\Services` for HTML export storage and revisions
- ILIAS language files in `lang/`

## Export Flow

1. A controller requests an export through `ilExaminationProtocolExporter`.
2. The exporter loads protocol settings and export mode.
3. `ilExaminationProtocolHTMLBuilder` builds the HTML document from protocol data and templates in `templates/default/export/`.
4. The exporter stores the HTML stream in the ILIAS Resource Storage Service.
5. If an export resource already exists, a new IRSS revision is appended.
6. The serialized resource id is stored in `tst_uihk_texa_general.resource_storage_id`.

The public method `ilExaminationProtocolPlugin::getProtocolExportByTestID()` returns the latest export revision identification for a given test id.

## Access Model

Access is checked centrally through `ilExaminationProtocolPlugin::hasAccess()`.

The method requires:

- a numeric `ref_id` request parameter
- the referenced object type to be `tst`
- write permission on that test object

Controllers redirect back to the previous ILIAS controller if the access check fails.

## Language And Templates

Language variables are stored in:

- `lang/ilias_de.lang`
- `lang/ilias_en.lang`

The plugin uses HTML row templates for ILIAS tables and separate export templates for generated protocol files.

## Notes For Maintenance

- Keep `plugin.php` version, database migrations and documentation in sync.
- Add schema changes only through new numbered sections in `sql/dbupdate.php`.
- Keep table and column names aligned with `ilExaminationProtocolDBConnector`.
- The global operation mode `manual` exists in settings but is not functionally implemented.
- Export files are versioned through IRSS revisions, not through custom plugin tables.
