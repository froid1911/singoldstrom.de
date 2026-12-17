# Open-Graph-Bild

`og-image.html` ist die Vorlage für `public/og-image.png` (1200 × 630 px, mit den selbst gehosteten Schriften).
Neu rendern, z. B. mit Chromium headless:

```
chromium --headless --hide-scrollbars --window-size=1200,630 --screenshot=public/og-image.png frontend/og/og-image.html
```

`public/apple-touch-icon.png` (180 × 180) ist `public/favicon.svg` in Rastergröße.
