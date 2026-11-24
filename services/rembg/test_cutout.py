"""Tests for cutout.py. They use a stand-in model, so nothing is downloaded.

Needs numpy and Pillow. Run from the project root:
    python -m unittest discover -s services/rembg
"""

import io
import os
import unittest
from unittest import mock

import numpy as np
from PIL import Image

import cutout


def photo_bytes(size=(40, 30), colour=(200, 50, 50), fmt="JPEG"):
    out = io.BytesIO()
    Image.new("RGB", size, colour).save(out, format=fmt)
    return out.getvalue()


class FakeSession:
    """Stands in for onnxruntime: keeps the left half of the photo, drops the right."""

    def __init__(self):
        self.inputs = []

    def get_inputs(self):
        return [mock.Mock(name="input")]

    def run(self, outputs, feed):
        (array,) = feed.values()
        self.inputs.append(array)
        prediction = np.zeros((1, 1, cutout.SIZE, cutout.SIZE), dtype=np.float32)
        prediction[..., : cutout.SIZE // 2] = 1.0
        return [prediction]


class ModelPathTest(unittest.TestCase):
    def test_model_path_defaults_to_the_models_folder(self):
        with mock.patch.dict(os.environ, {}, clear=True):
            self.assertEqual(cutout.model_path(), cutout.DEFAULT_MODEL_PATH)
        self.assertTrue(cutout.DEFAULT_MODEL_PATH.endswith(os.path.join("models", "u2net.onnx")))

    def test_model_path_can_be_set(self):
        with mock.patch.dict(os.environ, {"REMBG_MODEL_PATH": "D:/models/u2net.onnx"}):
            self.assertEqual(cutout.model_path(), "D:/models/u2net.onnx")


class ToModelInputTest(unittest.TestCase):
    def test_to_model_input_has_the_shape_u2net_expects(self):
        array = cutout.to_model_input(Image.new("RGB", (50, 80), (255, 255, 255)))
        self.assertEqual(array.shape, (1, 3, cutout.SIZE, cutout.SIZE))
        self.assertEqual(array.dtype, np.float32)

    def test_to_model_input_normalises_each_colour(self):
        array = cutout.to_model_input(Image.new("RGB", (10, 10), (255, 255, 255)))
        for channel in range(3):
            expected = (1.0 - cutout.MEAN[channel]) / cutout.STD[channel]
            self.assertAlmostEqual(float(array[0, channel, 0, 0]), expected, places=4)

    def test_to_model_input_copes_with_an_all_black_photo(self):
        array = cutout.to_model_input(Image.new("RGB", (10, 10), (0, 0, 0)))
        self.assertTrue(np.isfinite(array).all())


class ToMaskTest(unittest.TestCase):
    def test_to_mask_is_greyscale_and_the_photo_size(self):
        mask = cutout.to_mask(np.ones((1, 1, cutout.SIZE, cutout.SIZE)), (64, 48))
        self.assertEqual((mask.mode, mask.size), ("L", (64, 48)))

    def test_to_mask_stretches_the_prediction_to_full_range(self):
        prediction = np.full((1, 1, cutout.SIZE, cutout.SIZE), 0.2, dtype=np.float32)
        prediction[..., : cutout.SIZE // 2] = 0.6
        mask = cutout.to_mask(prediction, (cutout.SIZE, cutout.SIZE))
        self.assertEqual(mask.getpixel((10, 10)), 255)
        self.assertEqual(mask.getpixel((cutout.SIZE - 10, 10)), 0)

    def test_to_mask_of_a_flat_prediction_is_empty(self):
        mask = cutout.to_mask(np.full((1, 1, cutout.SIZE, cutout.SIZE), 0.5), (20, 20))
        self.assertEqual(mask.getextrema(), (0, 0))


class CutterTest(unittest.TestCase):
    def setUp(self):
        self.session = FakeSession()
        self.cutter = cutout.Cutter(self.session)

    def test_cut_returns_a_transparent_png_the_photo_size(self):
        png = self.cutter.cut(photo_bytes(size=(40, 30)))
        image = Image.open(io.BytesIO(png))
        self.assertEqual((image.format, image.mode, image.size), ("PNG", "RGBA", (40, 30)))

    def test_cut_keeps_the_piece_and_clears_the_background(self):
        image = Image.open(io.BytesIO(self.cutter.cut(photo_bytes(size=(40, 30)))))
        self.assertEqual(image.getpixel((2, 15))[3], 255)
        self.assertEqual(image.getpixel((37, 15))[3], 0)

    def test_cut_reads_png_photos_too(self):
        image = Image.open(io.BytesIO(self.cutter.cut(photo_bytes(fmt="PNG"))))
        self.assertEqual(image.mode, "RGBA")

    def test_cut_sends_the_model_one_prepared_photo(self):
        self.cutter.cut(photo_bytes())
        self.assertEqual(len(self.session.inputs), 1)
        self.assertEqual(self.session.inputs[0].shape, (1, 3, cutout.SIZE, cutout.SIZE))

    def test_cut_raises_for_bytes_that_are_not_a_photo(self):
        with self.assertRaises(Exception):
            self.cutter.cut(b"not a photo")


class LoadTest(unittest.TestCase):
    def test_load_downloads_the_model_only_when_missing(self):
        fake_ort = mock.Mock()
        fake_ort.InferenceSession.return_value = FakeSession()
        with mock.patch.dict("sys.modules", {"onnxruntime": fake_ort}), \
                mock.patch.object(cutout, "download_model") as download, \
                mock.patch.object(cutout.os.path, "exists", return_value=True):
            cutter = cutout.load("models/u2net.onnx")

        download.assert_not_called()
        self.assertIsInstance(cutter, cutout.Cutter)
        fake_ort.InferenceSession.assert_called_once_with("models/u2net.onnx", providers=["CPUExecutionProvider"])

    def test_load_downloads_a_missing_model_first(self):
        fake_ort = mock.Mock()
        fake_ort.InferenceSession.return_value = FakeSession()
        with mock.patch.dict("sys.modules", {"onnxruntime": fake_ort}), \
                mock.patch.object(cutout, "download_model") as download, \
                mock.patch.object(cutout.os.path, "exists", return_value=False):
            cutout.load("models/u2net.onnx")

        download.assert_called_once_with("models/u2net.onnx")


if __name__ == "__main__":
    unittest.main()
