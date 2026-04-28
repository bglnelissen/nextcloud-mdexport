# Markdown Export for Nextcloud

Export Markdown files to PDF or DOCX directly from the Files app.

## Features

- PDF export via [mPDF](https://mpdf.github.io/) (pure PHP, no server dependencies)
- DOCX export via [PhpWord](https://phpoffice.github.io/PHPWord/)
- Optional faster/better PDF via wkhtmltopdf (auto-detected if installed)
- 5 built-in CSS themes: Minimal, Academic, Modern, Print, Dark
- Upload your own CSS theme via the app personal settings
- Output defaults to the same folder as the source file

## DOCX limitations

DOCX output is limited. Headings, fonts and basic colours work well.
Complex layout (multi-column, custom margins, page breaks) renders poorly.
**Use PDF for best results.**

## Usage

Right-click (or click `...`) on a `.md` file in the Files app and choose **"Export as PDF"** or **"Export as DOCX"**. Select a theme and output folder, then click **Export**.

## Custom CSS themes

Upload your own `.css` file via **Settings → Personal → Markdown Export**.
Your themes appear alongside the built-in ones in the export dialog.

## wkhtmltopdf (optional, better PDF)

For higher-quality PDF output, install wkhtmltopdf on the server:

```bash
# Debian/Ubuntu
apt-get install wkhtmltopdf

# macOS
brew install --cask wkhtmltopdf
```

The app auto-detects it and uses it automatically when available.

## Installation

1. Download the latest release tarball from [GitHub Releases](https://github.com/bglnelissen/nextcloud-mdexport/releases)
2. Upload via Nextcloud admin → Apps → "Upload App"

**Requirements:** Nextcloud 33, PHP 8.2+

## Development

```bash
git clone https://github.com/bglnelissen/nextcloud-mdexport
cd nextcloud-mdexport
npm install
composer install
npm run dev      # watch mode
npm run build    # production build
```

## License

AGPL-3.0 — see [LICENSE](LICENSE)
