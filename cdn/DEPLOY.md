# Deploying the Utviklet Av CDN

Goal: a single URL you can paste into any site. When you push an update,
every site that includes the script picks it up automatically.

## Architecture

```
┌─────────────────────────┐         ┌──────────────────────────┐
│  GitHub repo            │         │  jsDelivr CDN            │
│  kevojuice/utviklet-av │ ──────▶ │  cdn.jsdelivr.net/gh/... │
└─────────────────────────┘         └──────────────────────────┘
            ▲                                    │
            │ git push                           │ <script src="...">
            │                                    ▼
       (you edit files)                  (every site that
                                          includes the snippet)
```

## One-time setup

### 1. Create the GitHub repo

1. Sign in at https://github.com
2. New repo: name it `utviklet-av`, set it **Public** (jsDelivr requires public)
3. Don't initialize with a README — we already have files

### 2. Push the plugin folder

From your terminal, in the folder that contains `utviklet-av/`:

```bash
cd "/Users/kevo/Library/CloudStorage/OneDrive-UtavBoksenAS/PROJECTS/Claude/Plugins/utviklet-av"
git init
git add .
git commit -m "Initial release"
git branch -M main
git remote add origin https://github.com/kevojuice/utviklet-av.git
git push -u origin main
```

(Replace `utavboksen` with your actual GitHub username/org.)

### 3. Get the jsDelivr URL

The instant the push completes, this URL works globally:

```
https://cdn.jsdelivr.net/gh/kevojuice/utviklet-av@latest/cdn/utviklet-av.js
```

Test it: paste that URL into a browser. You should see the script source.

> ⚠️ The default `CDN_BASE` inside `cdn/utviklet-av.js` is set to
> `https://cdn.jsdelivr.net/gh/kevojuice/utviklet-av@latest`. If you use
> a different GitHub username, open `cdn/utviklet-av.js` and change that
> constant before pushing.

## How sites embed it

### Minimal (uses all defaults)

```html
<script src="https://cdn.jsdelivr.net/gh/kevojuice/utviklet-av@latest/cdn/utviklet-av.js" defer></script>
```

That single line:

- Injects the widget CSS into `<head>`
- Builds the markup
- Mounts to a div with `id="utviklet-av"` if present, otherwise appends to `<body>`

### With explicit container

```html
<div id="utviklet-av"></div>
<script src="https://cdn.jsdelivr.net/gh/kevojuice/utviklet-av@latest/cdn/utviklet-av.js" defer></script>
```

### With per-site overrides

```html
<script
  src="https://cdn.jsdelivr.net/gh/kevojuice/utviklet-av@latest/cdn/utviklet-av.js"
  data-target="#site-footer .credits"
  data-pre="Laget av:"
  data-text="Vi snakkes!"
  data-url="https://utavboksen.no/kontakt"
  data-bg="#de5c26"
  data-color="#ffffff"
  data-width="120"
  defer></script>
```

All `data-*` attributes are optional. Anything you omit uses the central default.

## Updating

To roll out a change to every site at once:

```bash
# edit cdn/utviklet-av.js (or the logo SVG)
git add .
git commit -m "Update tooltip text"
git push
```

jsDelivr caches `@latest` for up to ~12 hours. To force-flush:

```
https://purge.jsdelivr.net/gh/kevojuice/utviklet-av@latest/cdn/utviklet-av.js
```

Open that URL once in a browser; jsDelivr will refetch from GitHub.

## Versioning (recommended)

`@latest` is convenient but means every site gets every change instantly,
including breaking ones. For production it's safer to tag versions:

```bash
git tag v1.0.0
git push --tags
```

Then on stable sites use the pinned version:

```
https://cdn.jsdelivr.net/gh/kevojuice/utviklet-av@v1.0.0/cdn/utviklet-av.js
```

You can also pin to a major version that auto-receives bug fixes:

```
https://cdn.jsdelivr.net/gh/kevojuice/utviklet-av@1/cdn/utviklet-av.js
```

## Custom domain (optional, later)

If you want `cdn.utavboksen.no/utviklet-av.js` instead of the jsDelivr URL,
set up Cloudflare Pages pointing at the same repo. Five-minute job — happy
to walk through it when you're ready.

## Limits to know about

- **jsDelivr file size limit**: 20 MB per file. We are way under.
- **Repo must be public**. Private repos aren't served.
- **GitHub Pages alternative**: if you ever need to host non-CDN assets too,
  you can flip on Pages on the same repo for free.
