# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

Single-page marketing funnel for PeakScale Legal — a consulting service targeting bail bondsmen and law firms. No build system, no bundler, no framework.

## Architecture

- **`index.html`** — Page structure and content. Links to `styles.css` and `main.js`. Contains the multi-step modal form with bail bondsman / law firm tab switching.
- **`styles.css`** — All styling. CSS custom properties in `:root` define the design system: violet (`--v`) and orange (`--o`) color families on a dark theme (`--deep`, `--surface`, `--card`). Fonts: Bebas Neue (display) and Outfit (body) from Google Fonts.
- **`main.js`** — Vanilla JS. Handles form open/close, tab switching (`switchTab()`), form validation, progress indicator, Calendly embed after submit, scroll-triggered fade-in via IntersectionObserver, and analytics helper (`trackEvent()`).
- **`submit.php`** — Backend endpoint. Receives form JSON via POST, validates required fields, sends an HTML email notification using PHPMailer over SMTP. Config loaded from `config.php`.
- **`config.php`** — SMTP credentials and email routing. **Gitignored** — contains secrets. Template values ship in the repo as placeholders.
- **`composer.json`** — Only dependency: `phpmailer/phpmailer ^6.9`. Run `composer install` to populate `vendor/`.

## Development

Serve with any static/PHP server:

```bash
# Static-only (no form submission)
python3 -m http.server 8000

# With PHP backend
php -S localhost:8000
```

For form submission to work, you need:
1. `composer install` (creates `vendor/`)
2. A real `config.php` with valid SMTP credentials

## Key Integration Points

- **Form submission**: `main.js` POSTs JSON to `submit.php` (`SUBMIT_URL` constant). On success or failure, the Calendly embed is shown regardless (fail-open to avoid losing leads).
- **Calendly**: Post-submission inline widget prefilled with name/email. URL set via `CALENDLY_URL` constant in `main.js`.
- **Ad pixels**: Facebook Pixel and LinkedIn Insight Tag are commented-out placeholders at the bottom of `index.html` (search `YOUR_PIXEL_ID` and `YOUR_PARTNER_ID`).
- **Cloudflare**: Email-decode script present, indicating deployment behind Cloudflare.

## Responsive Breakpoints

- 768px — general layout shifts
- 680px — story block goes single-column
- 600px — sticky bottom CTA bar appears
- 500px — form grid collapses to single column
