# ONENI web app

The React front end of **ONENI** (*Think | Research | Grow*). It talks only to the ONENI API in the `api/` folder, so start the API first (see the main [README](../README.md)).

## Run

```
npm install
copy .env.example .env
npm run dev
```

Open <http://localhost:5173>. `.env` has one setting:

| Variable | Default | Meaning |
|---|---|---|
| `VITE_API_URL` | `http://127.0.0.1:8000/api` | Address of the ONENI API |

The API's `FRONTEND_URL` (in `api/.env`) must match the address you open here, otherwise the browser blocks the requests.

## Other commands

| Command | Purpose |
|---|---|
| `npm run build` | Production build in `dist/` |
| `npm run preview` | Serve the production build locally |
| `npm run lint` | Check the code with ESLint |

## Stack

React 19, Vite, Tailwind CSS 4, React Router 7, Axios, react-markdown.

## Folders

```
src/pages/        one file per screen (admin screens in pages/admin)
src/components/   shared pieces (layout, dialogs, stars, post and room parts)
src/context/      sign-in state
src/lib/          API client and helpers
src/config/       settings
```
