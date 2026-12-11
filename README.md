# Modo Share

[English version](README.en.md)

**Przyciski udostępniania dla Modo CMS 3.x** — bez skryptów Facebooka, X czy
LinkedIn. Tylko zwykłe linki i lokalny przycisk kopiowania. Zero CDN, zero
trackingu firm trzecich.

Repozytorium: [ModoCMS-Plugins/plugin-modo-share](https://github.com/ModoCMS-Plugins/plugin-modo-share)

☕ Wsparcie: [ko-fi.com/multicolorplugins](https://ko-fi.com/multicolorplugins)

---

## 1. Instalacja

1. Pobierz repozytorium (**Code → Download ZIP**) albo sklonuj je.
2. Skopiuj **zawartość** do `plugins/modo-share/`.
3. Włącz **Modo Share** w **Wtyczki → Wtyczki**.
4. Otwórz **Wtyczki → Modo Share** i wybierz serwisy.
5. Wyczyść cache stron, jeśli jest włączony.

Wymagania: PHP 8.0+, Modo CMS 3.0+.

---

## 2. Shortcode

```text
[modo_share]
[modo_share networks="facebook,x,linkedin,email"]
[modo_share networks="facebook,x" labels="0"]
[modo_share url="https://example.com" title="Tytuł" heading="Podziel się"]
```

Dostępne serwisy: `facebook`, `x`, `linkedin`, `whatsapp`, `telegram`, `email`, `copy`.

Funkcja motywu:

```php
<?php echo modo_share(['networks' => 'facebook,x,linkedin']); ?>
```

---

## 3. Panel

- wybór serwisów,
- styl: przyciski z etykietami albo kompaktowe ikony,
- własny nagłówek,
- pokazywanie nazw serwisów,
- podgląd shortcode’ów.

---

## 4. Prywatność

- brak SDK i skryptów firm trzecich,
- linki otwierają się w nowej karcie z `rel="noopener noreferrer nofollow"`,
- „Kopiuj link” używa lokalnego Clipboard API,
- wtyczka nie wysyła danych do serwera poza samym linkiem udostępniania.

---

## 5. Dane

Wtyczka nie tworzy tabel. Ustawienia są w `settings` z prefiksem `msh_`.

---

## 6. Inspiracja

- **ShareOn** — **risingisland**, [repo](https://github.com/GetSimpleCMS-CE-plugins/plugin-ShareOn). Inspiracja funkcjonalna; implementacja dla Modo CMS została napisana od zera i nie kopiuje kodu oryginału.

---

## 7. Licencja

MIT — szczegóły w pliku [LICENSE](LICENSE).
