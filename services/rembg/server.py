"""bg remover: background removal for Veste's Mirror page (design decision D18).

A small web service that Laravel calls (app/Mirror/BackgroundRemover.php) the
first time the Mirror page shows a piece:

    POST /remove   body: the photo's bytes   reply: a transparent PNG
    GET  /health   reply: "ok"

The cutting itself is in cutout.py. See README.md to run it.
"""

import os
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

HOST = os.environ.get("REMBG_HOST", "127.0.0.1")
PORT = int(os.environ.get("REMBG_PORT", "7000"))
MAX_BYTES = 15 * 1024 * 1024

# Set once at start-up (see main) so each photo takes about a second, not several.
cutter = None


class Handler(BaseHTTPRequestHandler):
    """Answers each HTTP request; one runs per request, on its own thread."""
    def do_GET(self):
        """GET /health answers "ok" so callers can check the service is up; other paths are 404."""
        if self.path == "/health":
            self.reply(200, b"ok", "text/plain")
        else:
            self.reply(404, b"not found", "text/plain")

    def do_POST(self):
        """POST /remove: reads the photo bytes, cuts out the clothing and replies with a PNG."""
        if self.path != "/remove":
            self.reply(404, b"not found", "text/plain")
            return

        length = int(self.headers.get("Content-Length") or 0)

        if length == 0 or length > MAX_BYTES:
            self.reply(413, b"photo missing or too large", "text/plain")
            return

        photo = self.rfile.read(length)

        try:
            png = cutter.cut(photo)
        except Exception as error:
            self.log_error("could not process photo: %s", error)
            self.reply(422, b"could not process photo", "text/plain")
            return

        self.reply(200, png, "image/png")

    def reply(self, status, body, content_type):
        """Sends one complete response with the given status, body and content type."""
        self.send_response(status)
        self.send_header("Content-Type", content_type)
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)


def main():
    """Loads the model once, then serves requests until the process is stopped."""
    global cutter
    import cutout

    cutter = cutout.load()
    print(f"bg remover on http://{HOST}:{PORT} using {cutout.model_path()}", flush=True)
    ThreadingHTTPServer((HOST, PORT), Handler).serve_forever()


if __name__ == "__main__":
    main()
