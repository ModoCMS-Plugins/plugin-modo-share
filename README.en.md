# Modo Share

[Polska wersja](README.md)

**Share buttons for Modo CMS 3.x** — without Facebook, X or LinkedIn scripts.
Plain links and a local copy button. No CDN, no third-party tracking.

Repository: [ModoCMS-Plugins/plugin-modo-share](https://github.com/ModoCMS-Plugins/plugin-modo-share)

☕ Support: [ko-fi.com/multicolorplugins](https://ko-fi.com/multicolorplugins)

---

## 1. Installation

1. Download the repository (**Code → Download ZIP**) or clone it.
2. Copy the **contents** into `plugins/modo-share/`.
3. Enable **Modo Share** in **Plugins → Plugins**.
4. Open **Plugins → Modo Share** and choose the networks.
5. Clear the page cache if caching is enabled.

Requirements: PHP 8.0+, Modo CMS 3.0+.

---

## 2. Shortcode

```text
[modo_share]
[modo_share networks="facebook,x,linkedin,email"]
[modo_share networks="facebook,x" labels="0"]
[modo_share url="https://example.com" title="Title" heading="Share"]
```

Networks: `facebook`, `x`, `linkedin`, `whatsapp`, `telegram`, `email`, `copy`.

Template function:

```php
<?php echo modo_share(['networks' => 'facebook,x,linkedin']); ?>
```

---

## 3. Admin

- choose networks,
- style: labelled buttons or compact icons,
- custom heading,
- show network names,
- shortcode examples.

---

## 4. Privacy

- no SDK and no third-party scripts,
- links open in a new tab with `rel="noopener noreferrer nofollow"`,
- “Copy link” uses the local Clipboard API,
- the plugin sends no data to a server apart from the share link itself.

---

## 5. Data

The plugin creates no tables. Settings live in `settings` with the `msh_` prefix.

---

## 6. Credits

- **ShareOn** — **risingisland**, [repo](https://github.com/GetSimpleCMS-CE-plugins/plugin-ShareOn). Functional inspiration only; the Modo CMS implementation was written independently and does not copy the original code.

---

## 7. License

MIT — see [LICENSE](LICENSE).
