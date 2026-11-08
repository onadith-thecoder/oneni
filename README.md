# ONENI

Think | Research | Grow

A supervisor-guided web application for publishing and reviewing student research.

## Structure
- `api/` Laravel REST API (Sanctum, MySQL)
- `web/` React + Tailwind frontend
- `docs/` diagrams, proposal, brand identity, Postman collection

## Run locally
1. Start MySQL in Laragon.
2. API: `cd api && php artisan serve` (http://localhost:8000)
3. Web: `cd web && npm run dev` (http://localhost:5173)