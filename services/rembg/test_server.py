"""Tests for server.py. They use a stand-in cutter, so no model is needed.

Run from the project root:  python -m unittest discover -s services/rembg
"""

import http.client
import threading
import unittest
from http.server import ThreadingHTTPServer
from unittest import mock

import server


class FakeCutter:
    """Stands in for the real model: records each photo, returns fake PNG bytes, and fails for b"broken"."""
    def __init__(self):
        self.photos = []

    def cut(self, photo):
        self.photos.append(photo)
        if photo == b"broken":
            raise ValueError("not an image")
        return b"\x89PNG-cutout-of-" + photo


class ServerTest(unittest.TestCase):
    """Starts the real HTTP server on a free port with the fake cutter, then calls it."""
    @classmethod
    def setUpClass(cls):
        server.Handler.log_message = lambda *args: None
        cls.httpd = ThreadingHTTPServer(("127.0.0.1", 0), server.Handler)
        threading.Thread(target=cls.httpd.serve_forever, daemon=True).start()

    @classmethod
    def tearDownClass(cls):
        cls.httpd.shutdown()
        cls.httpd.server_close()

    def setUp(self):
        self.cutter = FakeCutter()
        patcher = mock.patch.object(server, "cutter", self.cutter)
        patcher.start()
        self.addCleanup(patcher.stop)

    def request(self, method, path, body=None):
        connection = http.client.HTTPConnection("127.0.0.1", self.httpd.server_address[1], timeout=5)
        self.addCleanup(connection.close)
        connection.request(method, path, body=body)
        response = connection.getresponse()
        return response.status, response.read(), response.getheader("Content-Type"), response.getheader("Content-Length")

    def test_do_get_health_says_ok(self):
        self.assertEqual(self.request("GET", "/health")[:3], (200, b"ok", "text/plain"))

    def test_do_get_unknown_path_is_not_found(self):
        self.assertEqual(self.request("GET", "/anything")[0], 404)

    def test_do_post_returns_the_cutout_as_png(self):
        status, body, content_type, _ = self.request("POST", "/remove", b"photo")
        self.assertEqual((status, body, content_type), (200, b"\x89PNG-cutout-of-photo", "image/png"))

    def test_do_post_hands_the_photo_bytes_to_the_cutter(self):
        self.request("POST", "/remove", b"bytes-check")
        self.assertEqual(self.cutter.photos, [b"bytes-check"])

    def test_do_post_unknown_path_is_not_found(self):
        self.assertEqual(self.request("POST", "/other", b"photo")[0], 404)
        self.assertEqual(self.cutter.photos, [])

    def test_do_post_refuses_an_empty_body(self):
        self.assertEqual(self.request("POST", "/remove", b"")[0], 413)

    def test_do_post_refuses_a_photo_over_the_limit(self):
        with mock.patch.object(server, "MAX_BYTES", 4):
            self.assertEqual(self.request("POST", "/remove", b"12345")[0], 413)

    def test_do_post_accepts_a_photo_exactly_at_the_limit(self):
        with mock.patch.object(server, "MAX_BYTES", 5):
            self.assertEqual(self.request("POST", "/remove", b"12345")[0], 200)

    def test_do_post_reports_a_photo_it_cannot_read(self):
        status, body, _, _ = self.request("POST", "/remove", b"broken")
        self.assertEqual((status, body), (422, b"could not process photo"))

    def test_reply_sets_the_content_length(self):
        self.assertEqual(self.request("GET", "/health")[3], "2")


if __name__ == "__main__":
    unittest.main()
