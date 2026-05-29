#!/usr/bin/env python3
"""
Embed text to vectors using fastembed (all-MiniLM-L6-v2, 384-d).

Reads a JSON array of {id, text} on stdin, writes a JSON array of {id, vector} on stdout.
Invoked by Laravel's `fahim:qdrant:flush` artisan command.

Usage:
  echo '[{"id":1,"text":"hello"}]' | uvx --from fastembed python embed.py
"""

import json
import sys

from fastembed import TextEmbedding


def main() -> int:
    raw = sys.stdin.read()
    if not raw.strip():
        json.dump([], sys.stdout)
        return 0

    try:
        items = json.loads(raw)
    except json.JSONDecodeError as e:
        print(f"invalid json on stdin: {e}", file=sys.stderr)
        return 2

    if not isinstance(items, list) or not items:
        json.dump([], sys.stdout)
        return 0

    texts = [str(it.get("text", "")) for it in items]
    ids = [it.get("id") for it in items]

    model = TextEmbedding("sentence-transformers/all-MiniLM-L6-v2")
    vectors = list(model.embed(texts))

    out = [{"id": ids[i], "vector": vectors[i].tolist()} for i in range(len(items))]
    json.dump(out, sys.stdout)
    return 0


if __name__ == "__main__":
    sys.exit(main())
