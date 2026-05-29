"""
Qdrant Schema Normalizer for Fahim memory collection.

Two payload shapes exist in `software-house-memory`:

  Flat (new, written by mcp-server-qdrant + new code paths):
    { "document": "...", "type": "...", "role": "...", "tags": [...], "project_id": "..." }

  Nested (older, written by early seeding scripts):
    { "document": "...", "metadata": { "type": "...", "role": "...", ... } }

Filtering against `metadata.<field>` is unreliable from the Fahim MCP tools,
which assume flat keys. This script:

  1. Scrolls every point in the collection.
  2. For points that have a `metadata` object, sets each key from
     `metadata.<key>` as a top-level payload key (without overwriting an
     existing flat value).
  3. Optionally deletes the `metadata` key after copying.

Idempotent. Safe to re-run.

Usage:
    python scripts/qdrant-normalize-schema.py            # dry-run report
    python scripts/qdrant-normalize-schema.py --apply    # write flat keys, keep metadata
    python scripts/qdrant-normalize-schema.py --apply --drop-nested
                                                         # write flat keys + delete metadata
"""

import argparse
import json
import sys
from typing import Any, Dict, List

import urllib.request
import urllib.error


QDRANT_URL = "http://localhost:5812"
COLLECTION = "software-house-memory"
SCROLL_BATCH = 200


def qdrant(
    method: str, path: str, body: Dict[str, Any] | None = None
) -> Dict[str, Any]:
    url = f"{QDRANT_URL}{path}"
    data = json.dumps(body).encode("utf-8") if body is not None else None
    req = urllib.request.Request(
        url,
        data=data,
        method=method,
        headers={"Content-Type": "application/json"},
    )
    try:
        with urllib.request.urlopen(req, timeout=30) as resp:
            return json.loads(resp.read().decode("utf-8"))
    except urllib.error.HTTPError as e:
        sys.stderr.write(f"HTTP {e.code} on {method} {path}: {e.read().decode()}\n")
        raise


def scroll_all() -> List[Dict[str, Any]]:
    out: List[Dict[str, Any]] = []
    offset = None
    while True:
        body: Dict[str, Any] = {
            "limit": SCROLL_BATCH,
            "with_payload": True,
            "with_vector": False,
        }
        if offset is not None:
            body["offset"] = offset
        res = qdrant("POST", f"/collections/{COLLECTION}/points/scroll", body)
        points = res.get("result", {}).get("points", [])
        out.extend(points)
        next_offset = res.get("result", {}).get("next_page_offset")
        if not next_offset:
            break
        offset = next_offset
    return out


def set_payload(point_id: Any, payload: Dict[str, Any]) -> None:
    qdrant(
        "POST",
        f"/collections/{COLLECTION}/points/payload?wait=true",
        {"payload": payload, "points": [point_id]},
    )


def delete_payload_keys(point_id: Any, keys: List[str]) -> None:
    qdrant(
        "POST",
        f"/collections/{COLLECTION}/points/payload/delete?wait=true",
        {"keys": keys, "points": [point_id]},
    )


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("--apply", action="store_true", help="Actually write changes")
    parser.add_argument(
        "--drop-nested",
        action="store_true",
        help="Delete the `metadata` key after copying its fields up",
    )
    args = parser.parse_args()

    points = scroll_all()
    print(f"Collection: {COLLECTION}")
    print(f"Total points: {len(points)}")

    flat_count = 0
    nested_count = 0
    mixed_count = 0
    to_migrate: List[Dict[str, Any]] = []

    for p in points:
        payload = p.get("payload") or {}
        has_metadata = isinstance(payload.get("metadata"), dict)
        # "flat" signal = at least one of the known top-level fields exists alongside document
        flat_keys = {
            "type",
            "role",
            "category",
            "tags",
            "project_id",
            "client_id",
            "importance",
        }
        has_flat = any(k in payload for k in flat_keys)

        if has_metadata and has_flat:
            mixed_count += 1
            to_migrate.append(p)
        elif has_metadata:
            nested_count += 1
            to_migrate.append(p)
        elif has_flat:
            flat_count += 1
        # else: nothing to do (e.g. just "document")

    print(f"  Flat schema   : {flat_count}")
    print(f"  Nested schema : {nested_count}")
    print(f"  Mixed         : {mixed_count}")
    print(f"  To migrate    : {len(to_migrate)}")

    if not to_migrate:
        print("Nothing to do.")
        return 0

    if not args.apply:
        print("\nDry-run. Sample of changes that would be made:")
        for p in to_migrate[:5]:
            md = p["payload"].get("metadata", {})
            keys_to_lift = [k for k in md.keys() if k not in p["payload"]]
            print(f"  - {p['id']}: lift keys {keys_to_lift}")
        if args.drop_nested:
            print("  And then delete `metadata` from each.")
        print("\nRe-run with --apply to write changes.")
        return 0

    migrated = 0
    for p in to_migrate:
        pid = p["id"]
        payload = p["payload"]
        md = payload.get("metadata", {})
        # Only copy keys that are NOT already present at the top level
        new_top: Dict[str, Any] = {}
        for k, v in md.items():
            if k not in payload:
                new_top[k] = v
        if new_top:
            set_payload(pid, new_top)
        if args.drop_nested:
            delete_payload_keys(pid, ["metadata"])
        migrated += 1

    print(f"\nMigrated {migrated} points.")
    if args.drop_nested:
        print("Nested `metadata` removed from each.")
    else:
        print(
            "Nested `metadata` retained for safety. Re-run with --drop-nested to remove."
        )
    return 0


if __name__ == "__main__":
    sys.exit(main())
