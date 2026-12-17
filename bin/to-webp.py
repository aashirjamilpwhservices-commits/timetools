"""Converts a PNG to a compressed WebP (dev-only helper for bin/build-images.cjs)."""
import sys
from PIL import Image

Image.open(sys.argv[1]).convert("RGB").save(sys.argv[2], "WEBP", quality=82, method=6)
