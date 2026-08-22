# Architecture

This module extends the CMS page and block virtual types through DI. It adds managed
fields, a sidecar load step, and an after-save processor without preferences, plugins, or
class overrides.

## Load path

`TailwindCssFileStep` runs after the CMS store-scope and content steps. It resolves either
the explicit `tailwindcss_file` value or the default sibling `.css` file through
Magento's fixture manager and filesystem services.

An implicit missing file leaves `tailwindcss` absent so the field is unmanaged. Explicit
configuration is strict: an empty filename or missing target throws a localized validation
error. Existing files are loaded even when empty so an intentional clear is represented in
the fixture hash. The load step resolves the store scope to a sorted set of Hyvä themes and
combines that set with the CSS before hashing.

## Persistence path

`TailwindCssPersister` runs after the CMS entity is saved:

1. An absent `tailwindcss` value leaves existing CSS untouched.
2. An empty value calls Hyvä's repository with an empty map, clearing stored rows.
3. A nonempty value uses the Hyvä themes resolved during fixture loading.
4. Hyvä's `ScopedCssNormalizer` replaces the placeholder entity scope.
5. `CmsEntityTailwindCssRepository::saveStyles()` replaces the complete theme map.

When no Hyvä theme is assigned, the repository receives an empty map and the processor logs
that persistence was deferred. Assigning a Hyvä theme changes the theme-aware fixture hash,
so the next fixture import persists the unchanged CSS for the new target theme.

The DI table arguments reference the public `TABLE` constants from Hyvä's CMS page and
block persistence observers. The adapter does not issue SQL or duplicate table names.

## Theme resolution

`StoreThemeResolver` filters Hyvä's store-to-theme map to the fixture store IDs. Non-Hyvä
themes are ignored, and the remaining full paths are de-duplicated and sorted for stable
hashing.

## Update behavior

The core engine hashes `tailwindcss` with both the CSS and resolved Hyvä theme set. The
after-save processor runs when either changes, while Hyvä's repository performs exact
replacement for the affected entity. This covers CSS updates, explicit clears, store scope
changes, theme assignment after first installation, and later theme changes.

See [usage](usage.md), [best practices](best-practices.md), and the core
[processor documentation](https://github.com/FriendsOfMagento/module-setup-fixtures/blob/develop/docs/processors.md).
