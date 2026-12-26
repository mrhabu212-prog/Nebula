# NEBULA AI Workspace

A responsive futuristic chat website built on top of the supplied DuckAI PHP API.

## Deployment

1. Upload the complete folder contents to a PHP hosting account with Apache and `.htaccess` / mod_rewrite enabled.
2. Keep `index.php`, `api.php`, `lib/`, `bin/`, and `.htaccess` together in the same directory.
3. The host must provide PHP 8.1+, cURL, and Node.js (or configure the remote solver transport supported by the backend).
4. Open the domain. The interface loads the available models from `/v1/models` and sends chat requests to `/v1/chat/completions`.

## API protection

Optionally set the server environment variable `DUCKAI_API_KEY`. When set, API requests must include that key as a Bearer token or `x-api-key`. Do not put a private API key in frontend JavaScript.

## Notes

- `index.php` is the new website interface.
- `api.php`, `lib/DuckAI.php`, and `bin/solver.js` are the supplied API/backend components.
- `legacy-index.php` preserves the original uploaded `index.php` source and is blocked from direct web access by `.htaccess`.
- The chat interface uses non-streaming JSON responses, loads the model list dynamically, and keeps conversation history in the current browser session only.
