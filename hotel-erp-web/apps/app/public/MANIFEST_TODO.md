# PWA manifest TODO

This file is a sidecar to `manifest.json`. It exists because JSON has no
native comment syntax, but the manifest is shipped as-is and the next
person who touches it should be able to see the open items without
hunting through commit history.

## Icons (192x192 / 512x512)

`manifest.json` currently points the 192x192 and 512x512 icon entries
at `/logo.svg` — a vector that the browser will scale. This is a
**placeholder** so the manifest is valid today and the app passes the
minimum installable-PWA checks.

Before public launch we need rasterised PNG icons in two sizes:

  - 192x192 PNG, opaque, square
  - 512x512 PNG, opaque, square
  - 512x512 PNG with the icon "safe zone" respected (for adaptive
    icons on Android — use `purpose: "any maskable"` on those entries
    once the artwork is maskable).

Source artwork lives in Figma → export at 1024x1024 then downscale to
the two target sizes (and to 180x180 for the iOS `apple-touch-icon`
in a separate `<link rel="apple-touch-icon">` in `app/layout.tsx` —
not part of this manifest).

Until then, the SVG fallback renders correctly on every device that
supports the manifest spec, and Chrome's "Install app" prompt will
work, but the home-screen icon will look slightly soft on
high-density Android launchers.
