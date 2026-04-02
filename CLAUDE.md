# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

Single-page marketing funnel for PeakScale Legal — a consulting service targeting bail bondsmen and law firms. The entire site is a self-contained `index.html` file (~1,440 lines) with no build system, no dependencies, and no package manager.

## Architecture

- **Single file**: All HTML, CSS, and JavaScript live in `index.html`. There is no build step, bundler, or framework.
- **CSS**: Embedded in a `<style>` block using CSS custom properties (`:root` tokens). Design system uses violet (`--v`) and orange (`--o`) color families with a dark theme (`--deep`, `--surface`, `--card`).
- **Fonts**: Bebas Neue (display/headings) and Outfit (body) loaded from Google Fonts.
- **JS**: Vanilla JavaScript at the bottom of the file handles:
  - Multi-step modal form with bail bondsman / law firm tab switching (`switchTab()`)
  - Form validation and progress indicator
  - Scroll-triggered fade-in animations via IntersectionObserver
  - Analytics event helper (`trackEvent()`) that fires to Facebook Pixel and LinkedIn Insight Tag when configured

## Key Integration Points

- **Form submission**: The webhook/CRM integration is currently commented out (search for `YOUR-WEBHOOK-URL`). Form data is logged to console only.
- **Calendly**: Post-submission CTA links to `https://calendly.com/peakscalelegal` (configured via `CALENDLY_URL` constant).
- **Ad pixels**: Facebook Pixel and LinkedIn Insight Tag are present as commented-out placeholders (search for `YOUR_PIXEL_ID` and `YOUR_PARTNER_ID`).
- **Cloudflare**: Includes a Cloudflare email-decode script, indicating the site is deployed behind Cloudflare.

## Development

No build commands. Open `index.html` in a browser or serve it with any static file server:

```bash
python3 -m http.server 8000
# or
npx serve .
```

## Notes

- The `</head>` closing tag is missing — the `<style>` block transitions directly into `<body>`. This is intentional browser-tolerant HTML but should be noted if restructuring.
- Mobile responsive: uses media queries at 768px and 500px breakpoints, plus a sticky bottom CTA bar at 600px.
