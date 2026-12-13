# FF Explorer

FF Explorer is a Joomla administrator component for managing files and browsing and editing MySQL or MariaDB tables.

FF Explorer requires Joomla 6.0 or later. Download the stable `ffexplorer.zip` from [GitHub Releases](https://github.com/gptforjoomla/ffexplorer/releases), or choose **Code → Download ZIP** on the `master` branch to try the latest development changes. Upload either ZIP under **System → Install → Extensions** in Joomla, then open **Components → FF Explorer**. Use the same installer to upgrade an existing installation.

Installing FF Explorer 1.0.24 or later registers its update site in Joomla. Sites running an earlier release can enable update discovery by installing 1.0.24 or later once.

## File Manager

- Browse, create, rename, delete, upload, download, preview and edit files. Use **Ctrl+S** or **Cmd+S** to save an open file.
- Read or change file permissions, compress files and folders to ZIP, and extract supported archives.
- A Super User can set **Root folder path** under **FF Explorer → Options → File Manager**. Enter a local absolute path or a path relative to Joomla. Use `..` for the parent folder or leave the field blank for the Joomla root. File access is scoped to the selected root.

## Database

Search tables with the configured Joomla database prefix, filter records and navigate result pages. Double-click a cell to edit it. Inserts require a writable table. Updates and deletes require a primary key.

File and database changes require a Joomla Super User. To grant read-only access, enable component access and the relevant **Read site files** or **Read database tables** permission in the component options.

FF Explorer records file changes, download starts, archive operations, and database changes under **Users → User Actions Log** when Joomla's **System - User Actions Log** plugin is enabled. Use **FF Explorer → Options → Activity Log** to turn this off. Activity entries contain relative paths or table names. The component records errors separately in `com_ffexplorer.errors.php` in Joomla's configured log directory.

## Administrator language

FF Explorer includes English (`en-GB`) and Persian (`fa-IR`) translations. Install the [Persian language pack for Joomla](https://downloads.joomla.org/cms/joomla6-persian-farsi) and select Persian as the administrator language to see the translated menus, settings and interface. The File Manager and Database workspaces use left-to-right layout with either language.

## Build the installation package

Run `npm ci` and `npm run build` in `frontend/explorer`. Webpack writes the browser assets to `media/com_ffexplorer/explorer`. Then run `php build/build.php` from the repository root with the PHP ZIP extension enabled. The installer is written to `build/ffexplorer.zip` and installs the compiled frontend under the same media path in Joomla.

For each GitHub release, add an entry to `changelog.xml` and update `updates.xml` with the release version, download URL, and SHA-256 of the exact installer uploaded to that release.

The component is released under the [MIT license](LICENSE).
