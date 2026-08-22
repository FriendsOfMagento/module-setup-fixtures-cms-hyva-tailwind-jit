# Best Practices

## Compatibility

- Keep `hyva-themes/magento2-cms-tailwind-jit` within the supported `^2.0.0` family.
- Compile and verify CSS with the matching Hyvä/Tailwind toolchain before committing it.
- Configure a frontend theme for every store covered by the fixture scope.
- Run Magento DI compilation after updating either this adapter or the Hyvä package.

## CSS sidecars

- Commit already compiled CSS, scoped with `.hcms-page-0` or `.hcms-block-0`.
- Keep JSON, HTML, and CSS changes in the same review.
- Omit the sidecar when CSS should remain unmanaged.
- Commit an empty sidecar only when the stored CSS should be removed.
- Use an explicit `tailwindcss_file` when a missing file must fail validation.

## Deployment

Validate before import:

```bash
bin/magento setup:fixtures:validate
bin/magento setup:fixtures:status
bin/magento setup:fixtures:import --entity-type=cms_page --dry-run
```

Prefer `stores.mode = specific` for content that belongs to a known store set. A narrower
scope prevents unrelated themes from receiving duplicate CSS and ensures obsolete theme
rows are removed on the next fixture change.

On a first installation where fixture import runs before theme assignment, assign the Hyvä
theme and then run:

```bash
bin/magento setup:fixtures:import
```

The theme-aware fixture hash selects the deferred CSS automatically; no fixture edit or
state reset is required.

See [architecture](architecture.md), [usage](usage.md), and the core
[state and hashing documentation](https://github.com/FriendsOfMagento/module-setup-fixtures/blob/develop/docs/state-and-hashing.md).
