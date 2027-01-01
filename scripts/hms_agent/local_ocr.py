"""Hybrid Local-First OCR Engine (Tier 1: PyMuPDF, Tier 2: Tesseract 5, Tier 3: Compressed JPEG for Gemini Vision)."""

import hashlib
import io
from pathlib import Path
from typing import Any, Dict, Tuple

from PIL import Image, ImageOps


def file_sha256(path: Path) -> str:
    h = hashlib.sha256()
    with path.open("rb") as f:
        for chunk in iter(lambda: f.read(65536), b""):
            h.update(chunk)
    return h.hexdigest()


def _compress_image_to_jpeg(img: Image.Image, max_dim: int = 1280, quality: int = 75) -> bytes:
    img = ImageOps.exif_transpose(img)
    if img.mode not in ("RGB", "L"):
        img = img.convert("RGB")
    w, h = img.size
    if max(w, h) > max_dim:
        scale = max_dim / float(max(w, h))
        img = img.resize((max(1, int(w * scale)), max(1, int(h * scale))), Image.Resampling.LANCZOS)
    buf = io.BytesIO()
    img.save(buf, format="JPEG", quality=quality, optimize=True)
    return buf.getvalue()


def _run_tesseract(img: Image.Image) -> Tuple[str, float, int]:
    """Run local Tesseract 5 OCR and return (text, mean_confidence_0_100, word_count)."""
    try:
        import pytesseract
        from pytesseract import Output
    except Exception:
        return "", 0.0, 0

    try:
        gray = ImageOps.grayscale(ImageOps.exif_transpose(img))
        data = pytesseract.image_to_data(gray, lang="eng", output_type=Output.DICT, config="--psm 6")
        words = []
        confs = []
        n = len(data.get("text", []))
        for i in range(n):
            txt = (data["text"][i] or "").strip()
            try:
                conf = float(data["conf"][i])
            except Exception:
                conf = -1.0
            if txt and conf >= 0:
                words.append(txt)
                confs.append(conf)
        mean_conf = (sum(confs) / len(confs)) if confs else 0.0
        full_text = " ".join(words).strip()
        return full_text, round(mean_conf, 2), len(words)
    except Exception:
        return "", 0.0, 0


def extract_local_or_prepare_vision(file_path: Path) -> Dict[str, Any]:
    """
    Hybrid local-first document processor:
      - Tier 1 (FREE): Digital PDF text via PyMuPDF (0 tokens)
      - Tier 2 (FREE): Local Tesseract 5 OCR on images / scanned PDFs (0 image tokens if conf >= 70 & words >= 18)
      - Tier 3 (Selective Paid): Compressed JPEG bytes prepared ONLY when handwritten / low confidence
    """
    ext = file_path.suffix.lower()
    sha = file_sha256(file_path)

    if ext == ".pdf":
        try:
            import fitz  # PyMuPDF

            doc = fitz.open(str(file_path))
            embedded_pages = []
            for page in doc[:5]:
                txt = (page.get_text("text") or "").strip()
                if txt:
                    embedded_pages.append(txt)
            embedded_text = "\n".join(embedded_pages).strip()
            if len(embedded_text.split()) >= 20:
                doc.close()
                return {
                    "sha256": sha,
                    "tier": "local_pdf",
                    "confidence": 99.0,
                    "raw_text": embedded_text,
                    "needs_vision": False,
                    "vision_jpeg": b"",
                }

            # Scanned PDF -> render first page at 180 DPI for local Tesseract
            page0 = doc[0]
            pix = page0.get_pixmap(dpi=180)
            img = Image.frombytes("RGB", [pix.width, pix.height], pix.samples)
            doc.close()
        except Exception as exc:
            return {
                "sha256": sha,
                "tier": "error",
                "confidence": 0.0,
                "raw_text": "",
                "needs_vision": False,
                "vision_jpeg": b"",
                "error": f"PDF open error: {exc}",
            }
    else:
        try:
            img = Image.open(file_path)
            img.load()
        except Exception as exc:
            return {
                "sha256": sha,
                "tier": "error",
                "confidence": 0.0,
                "raw_text": "",
                "needs_vision": False,
                "vision_jpeg": b"",
                "error": f"Image open error: {exc}",
            }

    # Tier 2: Free Local Tesseract OCR
    ocr_text, conf, word_count = _run_tesseract(img)
    if conf >= 70.0 and word_count >= 18:
        return {
            "sha256": sha,
            "tier": "local_ocr",
            "confidence": conf,
            "raw_text": ocr_text,
            "needs_vision": False,
            "vision_jpeg": b"",
        }

    # Tier 3: Handwritten / low-confidence scan -> compress JPEG for 1-time Gemini Vision
    jpeg_bytes = _compress_image_to_jpeg(img, max_dim=1280, quality=75)
    return {
        "sha256": sha,
        "tier": "gemini_vision",
        "confidence": conf,
        "raw_text": ocr_text,
        "needs_vision": True,
        "vision_jpeg": jpeg_bytes,
    }
