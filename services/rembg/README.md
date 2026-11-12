# bg remover (rembg service)

The Mirror page sends each piece's photo here to have its background removed, so pieces sit cleanly on the canvas. It is free and runs on your own computer, so photos are not sent to another company.

Uploads are saved unchanged. The cut-out is made the first time Mirror shows a piece, then kept in `storage/app/private/mirror-cutouts/` so it is only made once.

If the service is off, Mirror still works and shows the original photo. Once you start the service, reload Mirror to get the cut-outs.

The first start downloads the AI model (about 176 MB). The install itself is about 480 MB.

## Set up once (Windows, from this folder)

```powershell
python -m venv .venv
.venv\Scripts\python -m pip install -r requirements.txt
```

## Start it

Keep this running in its own terminal while you use Mirror:

```powershell
.venv\Scripts\python server.py
```

The app looks for it at `http://127.0.0.1:7000`. To use another address, set `MIRROR_REMBG_URL` in `.env`.

## Settings

| Variable | Default | What it does |
| --- | --- | --- |
| `REMBG_HOST` | `127.0.0.1` | Address to listen on. Use `0.0.0.0` inside a container. |
| `REMBG_PORT` | `7000` | Port to listen on. |
| `REMBG_MODEL` | `u2net` | Which rembg model to use. |

## Tests

From the project root (rembg need not be installed):

```powershell
python -m unittest discover -s services/rembg
```
