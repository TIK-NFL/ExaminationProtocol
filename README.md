# Examination Protocol

[![License](https://img.shields.io/badge/license-GPLv3-blue.svg)](https://www.gnu.org/licenses/gpl-3.0.en.html)
![Version](https://img.shields.io/badge/version-v0.7.8-green.svg)

`ExaminationProtocol` is an ILIAS UserInterfaceHook plugin for ILIAS 10. It adds an examination protocol area to ILIAS test objects and supports supervisors, locations, participants, protocol entries and HTML exports.

The plugin id is `texa`.

## Status

This plugin is currently in beta. Productive use is at your own risk. Please report bugs, unexpected behaviour and suggestions through the usual ILIAS issue process, for example via [Mantis](https://mantis.ilias.de/).

## Requirements

- ILIAS `10.00` to `10.999`
- PHP as required by the target ILIAS installation
- Composer, if dependencies or development tools need to be installed

## Installation

Copy the plugin into the ILIAS plugin slot:

```bash
ILIAS/public/Customizing/global/plugins/Services/UIComponent/UserInterfaceHook/ExaminationProtocol/
```

Then install or update the plugin in the ILIAS administration:

1. Open `Administration > Plugins`.
2. Run `Update` for the plugin slot if required.
3. Install and activate `ExaminationProtocol`.
4. Configure the plugin.

For local development, install Composer dependencies from the plugin directory:

```bash
cd ILIAS/public/Customizing/global/plugins/Services/UIComponent/UserInterfaceHook/ExaminationProtocol/
composer install
```

For productive installations, development dependencies are not required.

## Configuration

The plugin configuration provides global settings:

- Operation mode
  - `off`: the plugin tab is not shown.
  - `all`: the plugin tab is shown on writable ILIAS test objects.
  - `manual`: reserved for later use.
- Default export mode
  - table with participants
  - list with participants
  - table without participants
  - list without participants

Access to the protocol tab requires write permission on the corresponding ILIAS test object.

## Usage

After activation and configuration, open an ILIAS test object. The plugin adds an `Examination Protocol` tab. The tab contains subtabs for:

- protocol entries
- general protocol settings
- supervisors
- locations
- participants
- export

Exports are generated as HTML files and stored through the ILIAS Resource Storage Service.

## Development

The plugin follows the classic ILIAS plugin structure:

- `plugin.php`: plugin metadata
- `classes/class.ilExaminationProtocolPlugin.php`: plugin bootstrap and public plugin API
- `classes/class.ilExaminationProtocolUIHookGUI.php`: tab integration into test objects
- `classes/class.ilExaminationProtocolConfigGUI.php`: global plugin configuration
- `classes/GUI/`: object-specific controllers and tables
- `classes/General/`: database connector, settings, exporter and helper classes
- `sql/dbupdate.php`: database schema and migrations
- `templates/default/`: table rows and export templates
- `lang/`: German and English language files

More details are documented in [design.md](design.md).

## License

This project is licensed under the GNU General Public License v3.0. See [LICENSE](LICENSE) for details.
