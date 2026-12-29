"""Local, single-item BERTurk INT8 commands for PHP and migration."""
import argparse
import hashlib
import importlib.metadata
import json
import sys
from pathlib import Path

HERE = Path(__file__).resolve().parent
LIMIT = 8192
MODEL_SIZE = 110765691
VERSIONS = {"onnxruntime": "1.32.0", "tokenizers": "0.22.2", "numpy": "2.4.6"}
ARTIFACTS = {
    "modeller/berturk-int8.onnx": "48858d051903b34b030a5d568de289f32407e44cabda9bdf5ba9a3540176ffc6",
    "tokenizer/tokenizer.json": "c0ba99506f151b2370389936d2eec8483ddcb35594d2e3a147321e6d71a2a13e",
    "config/int8.json": "6c40fd3136d9fd13b51372234a8b93f9959a5df8ea9bbb4b70c02de306c1e2dc",
}


def emit(obj):
    raw = (json.dumps(obj, ensure_ascii=False, allow_nan=False, separators=(",", ":")) + "\n").encode("utf-8")
    sys.stdout.buffer.write(raw)


def text_from(raw):
    if len(raw) > LIMIT:
        raise ValueError("input_size")
    value = json.loads(raw.decode("utf-8"))
    if not isinstance(value, dict) or value.keys() != {"text"}:
        raise ValueError("input_object")
    text = value["text"]
    if not isinstance(text, str) or not text.strip() or len(text) > 500:
        raise ValueError("input_text")
    text.encode("utf-8")  # Reject escaped, unpaired Unicode surrogates.
    return text


def versions():
    return {package: importlib.metadata.version(package) for package in VERSIONS}


def engine_for(asset_dir, analyzer, *, full_hash):
    if not asset_dir.is_absolute():
        raise ValueError("asset_dir")
    for name, expected in ARTIFACTS.items():
        file = asset_dir / name
        if name.endswith(".onnx"):
            if file.stat().st_size != MODEL_SIZE:
                raise ValueError("model_size")
            if not full_hash:
                continue
        with file.open("rb") as source:
            if hashlib.file_digest(source, "sha256").hexdigest() != expected:
                raise ValueError("artifact_checksum")
    engine = analyzer(asset_dir / "modeller/berturk-int8.onnx",
                      asset_dir / "tokenizer/tokenizer.json", asset_dir / "config/int8.json")
    if engine.session.get_providers() != ["CPUExecutionProvider"]:
        raise ValueError("provider")
    return engine


def run():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--asset-dir", required=True, type=Path)
    mode = parser.add_mutually_exclusive_group()
    mode.add_argument("--check", action="store_true")
    mode.add_argument("--count", type=int)
    parser.add_argument("--production", action="store_true", help="Require the verified server versions with --check")
    args = parser.parse_args()
    if args.count is not None and args.count < 1 or args.production and not args.check:
        return 2
    try:
        text = None if args.check or args.count is not None else text_from(sys.stdin.buffer.read(LIMIT + 1))
    except (ValueError, RecursionError):
        return 2
    try:
        from motor import Analyzer

        current = versions()
        if args.production and (sys.version_info[:3] != (3, 11, 18) or sys.prefix == sys.base_prefix or current != VERSIONS):
            return 3
    except Exception:
        return 3
    try:
        engine = engine_for(args.asset_dir, Analyzer, full_hash=args.check or args.count is not None)
    except Exception:
        return 4
    try:
        if args.check:
            fixtures = json.loads((HERE / "referans.json").read_text(encoding="utf-8"))
            passed = sum(engine.analyze([r["metin"]])[0] == r["tahmin"] for r in fixtures)
            emit({"python": ".".join(map(str, sys.version_info[:3])), "paketler": current,
                  "provider": engine.session.get_providers(), "eslesen": passed, "adet": len(fixtures)})
            return int(passed != len(fixtures)) * 5

        if args.count is None:
            emit(engine.analyze([text])[0])
            return 0

        for i in range(1, args.count + 1):
            text = text_from(sys.stdin.buffer.readline(LIMIT + 1))
            emit(engine.analyze([text])[0])
            if i % 100 == 0 or i == args.count:
                print(f"{i}/{args.count}", file=sys.stderr, flush=True)
        if sys.stdin.buffer.read(1):
            return 2
    except (ValueError, RecursionError):
        return 2
    except Exception:
        return 5
    return 0


if __name__ == "__main__":
    code = run()
    if code:
        print(f"bert_cli_{code}", file=sys.stderr)
    sys.exit(code)
