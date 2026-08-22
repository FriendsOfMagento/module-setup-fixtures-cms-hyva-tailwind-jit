# Usage

The adapter adds two managed fields and an optional CSS sidecar to CMS page and block
fixtures.

| Key | Type | Behavior |
|-----|------|----------|
| `is_tailwindcss_jit_enabled` | boolean | Stored on the CMS entity |
| `tailwindcss` | string | Loaded from a CSS sidecar and persisted per theme |
| `tailwindcss_file` | string | Optional sidecar filename override |

## Precompiled CSS contract

The sidecar contains compiled CSS, not Tailwind source. Scope new entities with
`.hcms-page-0` or `.hcms-block-0`; Hyvä's `ScopedCssNormalizer` replaces the zero
placeholder with the saved entity ID.

```json
{
    "identifier": "home",
    "title": "Home Page",
    "is_active": true,
    "is_tailwindcss_jit_enabled": true,
    "stores": {
        "mode": "all"
    },
    "content_file": "home.html",
    "tailwindcss_file": "home.css"
}
```

```css
.hcms-page-0 .flex {
    display: flex;
}
```

When `tailwindcss_file` is omitted, the loader looks for the JSON basename with a
`.css` extension.

## Missing and empty sidecars

- An omitted override and absent default sidecar leave stored CSS unmanaged.
- An explicitly named missing sidecar fails validation.
- An existing empty sidecar clears every stored theme row for the entity.
- Nonempty CSS with no assigned Hyvä theme is deferred until fixtures are imported after
  theme assignment.

## Store scopes and themes

`stores.mode = all` resolves the themes used by every store. `stores.mode = specific`
resolves only the listed stores. Themes are de-duplicated by full path.

Each write replaces the complete theme map through Hyvä's repository. If a fixture's store
scope changes, rows for themes no longer selected are removed. Re-importing an unchanged
fixture remains a no-op through the core fixture hashes.

Only Hyvä themes are targets. Blank, Luma, and other non-Hyvä themes are ignored. The
resolved Hyvä theme set is included in the `tailwindcss` hash, so assigning or changing a
Hyvä theme makes the CSS changed on the next status/import run even when the sidecar itself
is unchanged.

## Registration

Register the JSON fixture on the existing CMS page or block installer:

```xml
<virtualType name="Fom\SetupFixturesCms\Model\Page\Installer\Virtual">
    <arguments>
        <argument name="fixtureFiles" xsi:type="array">
            <item name="home" xsi:type="string">Acme_Content::fixtures/cms/page/home.json</item>
        </argument>
    </arguments>
</virtualType>
```

See [architecture](architecture.md), [best practices](best-practices.md), and the
[CMS page fixture format](https://github.com/FriendsOfMagento/module-setup-fixtures-cms/blob/develop/docs/cms-pages.md).
