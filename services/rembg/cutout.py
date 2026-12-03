"""bg remover: cuts a piece of clothing out of its photo.

Uses the free u2net model (the one rembg uses by default) through onnxruntime,
numpy and Pillow only. The full rembg package is not used because Windows
Smart App Control blocks some of the libraries it pulls in (numba,
scikit-image), which stops it loading at all.
"""

import io
import os
import urllib.request

import numpy as np
from PIL import Image, ImageOps

MODEL_URL = "https://github.com/danielgatis/rembg/releases/download/v0.0.0/u2net.onnx"
DEFAULT_MODEL_PATH = os.path.join(os.path.dirname(os.path.abspath(__file__)), "models", "u2net.onnx")

SIZE = 320  # u2net looks at the photo at 320 x 320
MEAN = (0.485, 0.456, 0.406)
STD = (0.229, 0.224, 0.225)


def model_path():
    """Where the model lives: REMBG_MODEL_PATH, or models/u2net.onnx next to this file."""
    return os.environ.get("REMBG_MODEL_PATH") or DEFAULT_MODEL_PATH


def download_model(path):
    """Fetch the model (about 176 MB) the first time, the same file rembg downloads."""
    os.makedirs(os.path.dirname(path), exist_ok=True)
    print(f"Downloading the u2net model to {path} (about 176 MB, first start only)...", flush=True)
    urllib.request.urlretrieve(MODEL_URL, path + ".part")
    os.replace(path + ".part", path)


def load(path=None):
    """Load the model once; returns a Cutter. Downloads the model if it is missing."""
    import onnxruntime  # imported here so the tests do not need it

    path = path or model_path()
    if not os.path.exists(path):
        download_model(path)

    return Cutter(onnxruntime.InferenceSession(path, providers=["CPUExecutionProvider"]))


def to_model_input(photo):
    """Photo (RGB) -> the 1 x 3 x 320 x 320 float array u2net expects."""
    pixels = np.asarray(photo.resize((SIZE, SIZE), Image.LANCZOS), dtype=np.float32)
    pixels = pixels / max(float(pixels.max()), 1e-6)
    pixels = (pixels - np.array(MEAN, dtype=np.float32)) / np.array(STD, dtype=np.float32)

    return pixels.transpose((2, 0, 1))[np.newaxis].astype(np.float32)


def to_mask(prediction, size):
    """u2net's first output -> a greyscale mask the size of the photo (white = keep)."""
    prediction = np.asarray(prediction, dtype=np.float32)[0, 0]
    low, high = float(prediction.min()), float(prediction.max())
    prediction = (prediction - low) / (high - low) if high > low else np.zeros_like(prediction)

    return Image.fromarray((prediction * 255).astype(np.uint8), mode="L").resize(size, Image.LANCZOS)


class Cutter:
    """Wraps a loaded u2net model so photos can be cut out one after another."""
    def __init__(self, session):
        self.session = session
        self.input_name = session.get_inputs()[0].name

    def cut(self, photo_bytes):
        """Photo bytes (JPG, PNG, ...) -> the cut-out as transparent PNG bytes.

        Raises an error when the bytes are not a photo Pillow can read.
        """
        photo = ImageOps.exif_transpose(Image.open(io.BytesIO(photo_bytes))).convert("RGB")

        prediction = self.session.run(None, {self.input_name: to_model_input(photo)})[0]

        cutout = photo.convert("RGBA")
        cutout.putalpha(to_mask(prediction, photo.size))

        out = io.BytesIO()
        cutout.save(out, format="PNG")
        return out.getvalue()
