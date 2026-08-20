
# Pimcore File Explorer

> [!WARNING]
> This bundle won't be migrated to Pimcore Studio and therefore will be deprecated with 2.2.

This bundle enables the admin user to read/write pimcore system files directly from the Pimcore Admin UI.

## Accessing the File Explorer

Once this bundle is installed and enabled, it can be accessed under `Tools` / `System Info & Tools` / `File Explorer`

## Configuration

By default the file explorer exposes the whole Pimcore project root, including sensitive files
such as `.env`. It is strongly recommended to restrict the exposed scope via the bundle
configuration, e.g. in `config/packages/pimcore_file_explorer.yaml`:

```yaml
pimcore_file_explorer:
    # Expose only this directory instead of the project root (default: project root).
    root_directory: '%kernel.project_dir%/var'

    # Optionally restrict access to a list of top-level directories within root_directory.
    # An empty list (default) allows access to everything below root_directory.
    allowed_directories:
        - 'log'
        - 'tmp'

    # If false (default), paths that resolve through symlinks to a location outside of
    # root_directory are denied. Enable only if your setup relies on such symlinks
    # (e.g. a shared "var" directory) and you trust all symlink targets.
    follow_symlinks: false
```

> [!NOTE]
> Users with the `fileexplorer` permission can read and write all files within the configured
> scope with the permissions of the web server user. If the scope contains executable code
> (PHP files, templates, configuration), this effectively grants those users code execution
> on the server — only assign the permission to fully trusted administrators.
