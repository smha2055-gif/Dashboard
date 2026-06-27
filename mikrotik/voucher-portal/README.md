# MikroTik Voucher Portal

## Overview

MikroTik Voucher Portal is a web-based administration tool for generating and managing MikroTik voucher users through a modular PHP application.

The project currently supports:
- Batch voucher generation
- Profile-based generation workflows
- Router connection and session-based access
- User search and export workflows
- Basic template rendering and diagnostics logging

---

## Current Architecture

### Request Flow

- Browser loads [index.php](index.php) or [setup.php](setup.php)
- Session state is managed in [config/session.php](config/session.php)
- Dashboard UI is rendered from [dashboard/dashboard.php](dashboard/dashboard.php)
- Each tab uses dedicated PHP and JS modules under [dashboard/tabs](dashboard/tabs)
- API requests are handled by the PHP endpoints in [api](api)
- Router operations are routed through [services](services) and [libraries/routeros_api.php](libraries/routeros_api.php)

### Main Components

- [assets/js/generator.js](assets/js/generator.js): generator interaction and UI rendering
- [assets/js/search.js](assets/js/search.js): user search and filtering UI
- [assets/js/export.js](assets/js/export.js): export preview and export actions
- [assets/js/profiles.js](assets/js/profiles.js): profile management UI flow
- [services/LoggerService.php](services/LoggerService.php): centralized diagnostic logging
- [services/UserManagerService.php](services/UserManagerService.php): batch MikroTik user creation
- [services/ProfileService.php](services/ProfileService.php): profile and limitation lookup
- [processing/templates/template_engine.php](processing/templates/template_engine.php): template rendering

---

## Project Structure

- [index.php](index.php): entry redirect based on router session state
- [setup.php](setup.php): router connection setup page
- [dashboard](dashboard): dashboard tabs and layout
- [api](api): JSON API endpoints for router, profiles, users, templates, and logs
- [processing](processing): parsers, generators, exporters, and template helpers
- [services](services): reusable application services
- [storage/logs](storage/logs): application diagnostics log output
- [tests](tests): regression checks for template rendering

---

## Debugging and Troubleshooting

The application now logs request/response activity and runtime exceptions through [services/LoggerService.php](services/LoggerService.php). This improves tracing for:
- API request payloads
- API response states
- Router-related failures
- Profile and batch-generation problems
- Unexpected runtime exceptions

Logs are stored in [storage/logs/api.log](storage/logs/api.log).

---

## Notes

- Router interaction is intentionally centralized through the services layer.
- The UI is currently server-rendered with JavaScript-enhanced tabs.
- The project remains suitable for local development and debugging in a XAMPP-style environment.
