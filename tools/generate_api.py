#!/usr/bin/env python3
"""
titlecase_data.sql / uppercase_data.sql -> statik JSON API (v1)

Özellikler:
- Büyük dump dosyaları için stream okuma, NDJSON ara dosyaları
- id bazlı dedup (titlecase öncelikli)
- Çıktı: meta.json, iller.json, ilceler/by-il/*.json, mahalleler/by-ilce/*.json, yollar/by-ilce/*.json
"""

from __future__ import annotations

import argparse
import datetime as dt
import json
import os
import re
import shutil
import sys
from collections import defaultdict
from pathlib import Path
from typing import Dict, Iterable, List, Optional

BUFFER_LIMIT = 1000
INSERT_RE = re.compile(
    r"^INSERT INTO `?(?P<table>[^`]+)`? \((?P<cols>[^)]+)\) VALUES (?P<values>.+);\s*$",
    re.IGNORECASE,
)

TABLE_MAP: Dict[str, Dict[str, object]] = {
    "cities": {
        "tables": ["iller", "il"],
        "columns": {
            "id": ["id"],
            "name": ["name", "ad"],
            "plate": ["plaka", "plate"],
        },
    },
    "districts": {
        "tables": ["ilceler", "ilce"],
        "columns": {
            "id": ["id"],
            "name": ["name", "ad"],
            "city_id": ["il_id", "city_id"],
        },
    },
    "neighborhoods": {
        "tables": ["mahalleler", "mahalle"],
        "columns": {
            "id": ["id"],
            "name": ["name", "ad"],
            "city_id": ["il_id", "city_id"],
            "district_id": ["ilce_id", "district_id"],
        },
    },
    "roads": {
        "tables": ["csbms", "yollar", "sokaklar"],
        "columns": {
            "id": ["id"],
            "name": ["name", "ad"],
            "city_id": ["il_id", "city_id"],
            "district_id": ["ilce_id", "district_id"],
            "neighborhood_id": ["mahalle_id", "neighborhood_id"],
            "type": ["tip", "bilesen", "bilesenName", "tur", "type"],
        },
    },
}


def parse_args() -> argparse.Namespace:
    p = argparse.ArgumentParser(description="titlecase/uppercase SQL dump -> statik JSON API")
    p.add_argument(
        "--titlecase",
        help="titlecase_data.sql yolu (boş bırakılırsa script ile aynı klasörde titlecase_data.sql aranır)",
    )
    p.add_argument(
        "--uppercase",
        help="uppercase_data.sql yolu (boş bırakılırsa script ile aynı klasörde uppercase_data.sql aranır)",
    )
    p.add_argument(
        "--out",
        help="Çıktı dizini (varsayılan: script üstü/docs/v1)",
    )
    p.add_argument("--tmp", help="Geçici dosya dizini (varsayılan: <out>/.tmp)")
    return p.parse_args()


def turkish_upper(value: str) -> str:
    mapping = {
        ord("İ"): "I",
        ord("I"): "I",
        ord("ı"): "I",
        ord("Ş"): "S",
        ord("ş"): "S",
        ord("Ğ"): "G",
        ord("ğ"): "G",
        ord("Ü"): "U",
        ord("ü"): "U",
        ord("Ö"): "O",
        ord("ö"): "O",
        ord("Ç"): "C",
        ord("ç"): "C",
    }
    return value.upper().translate(mapping)


def split_tuples(payload: str) -> Iterable[str]:
    depth = 0
    in_str = False
    escaped = False
    start: Optional[int] = None

    for i, ch in enumerate(payload):
        if in_str:
            if escaped:
                escaped = False
            elif ch == "\\":
                escaped = True
            elif ch == "'":
                in_str = False
        else:
            if ch == "'":
                in_str = True
            elif ch == "(":
                if depth == 0:
                    start = i + 1
                depth += 1
            elif ch == ")":
                depth -= 1
                if depth == 0 and start is not None:
                    yield payload[start:i]
    # ignore tail


def parse_tuple(vals: str) -> List[object]:
    out: List[object] = []
    i = 0
    n = len(vals)
    while i < n:
        while i < n and vals[i].isspace():
            i += 1
        if i >= n:
            break
        ch = vals[i]
        if ch == "'":
            i += 1
            buf: List[str] = []
            while i < n:
                c = vals[i]
                if c == "\\":
                    if i + 1 < n:
                        buf.append(vals[i + 1])
                        i += 2
                        continue
                if c == "'":
                    if i + 1 < n and vals[i + 1] == "'":
                        buf.append("'")
                        i += 2
                        continue
                    i += 1
                    break
                buf.append(c)
                i += 1
            out.append("".join(buf))
        else:
            j = i
            while j < n and vals[j] != ",":
                j += 1
            token = vals[i:j].strip()
            if token.upper() == "NULL" or token == "":
                out.append(None)
            else:
                try:
                    out.append(int(token) if "." not in token else float(token))
                except ValueError:
                    out.append(token)
            i = j
        while i < n and vals[i].isspace():
            i += 1
        if i < n and vals[i] == ",":
            i += 1
    return out


def resolve_target(table_name: str) -> Optional[str]:
    for target, cfg in TABLE_MAP.items():
        for alias in cfg["tables"]:
            if table_name.lower() == str(alias).lower():
                return target
    return None


def value_from_cols(col_index: Dict[str, int], cols_map: List[str], values: List[object]) -> Optional[object]:
    for c in cols_map:
        key = c.lower()
        if key in col_index:
            return values[col_index[key]]
    return None


def build_record(
    target: str,
    cols: List[str],
    values: List[object],
    source_case: str,
) -> Optional[Dict[str, object]]:
    col_index = {c.lower(): idx for idx, c in enumerate(cols)}
    cfg_cols: Dict[str, List[str]] = TABLE_MAP[target]["columns"]  # type: ignore

    def pick(name: str) -> Optional[object]:
        return value_from_cols(col_index, cfg_cols.get(name, []), values)

    try:
        id_val = int(pick("id"))
    except Exception:
        return None

    name_raw = pick("name")
    if not isinstance(name_raw, str):
        return None

    name_title = name_raw
    name_upper = turkish_upper(name_title)

    if target == "cities":
        plate_raw = pick("plate")
        plate = int(plate_raw) if plate_raw is not None else None
        return {"id": id_val, "name_title": name_title, "name_upper": name_upper, "plate": plate}

    if target == "districts":
        city_id = int(pick("city_id") or 0)
        return {
            "id": id_val,
            "name_title": name_title,
            "name_upper": name_upper,
            "city_id": city_id,
        }

    if target == "neighborhoods":
        city_id = int(pick("city_id") or 0)
        district_id = int(pick("district_id") or 0)
        return {
            "id": id_val,
            "name_title": name_title,
            "name_upper": name_upper,
            "city_id": city_id,
            "district_id": district_id,
        }

    if target == "roads":
        city_id = int(pick("city_id") or 0)
        district_id = int(pick("district_id") or 0)
        neighborhood_id = int(pick("neighborhood_id") or 0)
        type_val = pick("type")
        type_title = str(type_val) if isinstance(type_val, str) and type_val != "" else None
        type_upper = turkish_upper(type_title) if type_title else None
        return {
            "id": id_val,
            "name_title": name_title,
            "name_upper": name_upper,
            "city_id": city_id,
            "district_id": district_id,
            "neighborhood_id": neighborhood_id,
            "type_title": type_title,
            "type_upper": type_upper,
            "source": source_case,
        }

    return None


def process_sql(sql_path: Path, source_case: str, writers: Dict[str, object], seen: Dict[str, set]) -> None:
    with sql_path.open("r", encoding="utf-8", errors="ignore") as f:
        for line in f:
            match = INSERT_RE.match(line.strip())
            if not match:
                continue
            table_name = match.group("table")
            target = resolve_target(table_name)
            if target is None:
                continue

            cols = [c.strip().strip("`") for c in match.group("cols").split(",")]
            for tuple_raw in split_tuples(match.group("values")):
                vals = parse_tuple(tuple_raw)
                record = build_record(target, cols, vals, source_case)
                if record is None:
                    continue
                if record["id"] in seen[target]:
                    continue
                seen[target].add(record["id"])
                writers[target].write(json.dumps(record, ensure_ascii=False) + "\n")


def ensure_dir(path: Path) -> None:
    path.mkdir(parents=True, exist_ok=True)


def shard_records(
    source_ndjson: Path,
    shard_tmp_dir: Path,
    shard_key: str,
    mapper,
) -> None:
    ensure_dir(shard_tmp_dir)
    buffers: Dict[int, List[dict]] = defaultdict(list)

    with source_ndjson.open("r", encoding="utf-8") as f:
        for line in f:
            if not line.strip():
                continue
            rec = json.loads(line)
            key = int(rec[shard_key])
            buffers[key].append(mapper(rec))
            if len(buffers[key]) >= BUFFER_LIMIT:
                flush_shard(shard_tmp_dir / f"{key}.ndjson", buffers[key])
                buffers[key] = []

    for key, rows in buffers.items():
        if rows:
            flush_shard(shard_tmp_dir / f"{key}.ndjson", rows)


def flush_shard(path: Path, rows: List[dict]) -> None:
    ensure_dir(path.parent)
    with path.open("a", encoding="utf-8") as f:
        for row in rows:
            f.write(json.dumps(row, ensure_ascii=False) + "\n")


def finalize_shards(shard_tmp_dir: Path, out_dir: Path, sort_key: str = "ad") -> None:
    ensure_dir(out_dir)
    for ndjson_path in shard_tmp_dir.glob("*.ndjson"):
        rows: List[dict] = []
        with ndjson_path.open("r", encoding="utf-8") as f:
            for line in f:
                if line.strip():
                    rows.append(json.loads(line))
        rows.sort(key=lambda r: str(r.get(sort_key, "")))
        out_path = out_dir / f"{ndjson_path.stem}.json"
        write_json(out_path, rows)
        ndjson_path.unlink(missing_ok=True)


def write_json(path: Path, obj: object) -> None:
    ensure_dir(path.parent)
    with path.open("w", encoding="utf-8") as f:
        json.dump(obj, f, ensure_ascii=False, separators=(",", ":"))


def main() -> int:
    args = parse_args()
    script_dir = Path(__file__).resolve().parent

    title_path = Path(args.titlecase) if args.titlecase else (script_dir / "titlecase_data.sql")
    if not title_path.exists():
        print(f"SQL bulunamadı: {title_path} (default path). --titlecase ile yol verin.", file=sys.stderr)
        return 1

    upper_path = Path(args.uppercase) if args.uppercase else (script_dir / "uppercase_data.sql")
    if not upper_path.exists():
        print(f"Uyarı: uppercase SQL bulunamadı, yalnızca titlecase kullanılacak: {upper_path}", file=sys.stderr)
        upper_path = None

    out_root = Path(args.out) if args.out else (script_dir.parent / "docs" / "v1")
    tmp_dir = Path(args.tmp) if args.tmp else (out_root / ".tmp")

    ensure_dir(tmp_dir)
    ensure_dir(out_root)

    writers = {name: (tmp_dir / f"{name}.ndjson").open("w", encoding="utf-8") for name in TABLE_MAP.keys()}
    seen: Dict[str, set] = defaultdict(set)

    try:
        process_sql(title_path, "title", writers, seen)
        if upper_path:
            process_sql(upper_path, "upper", writers, seen)
    finally:
        for fh in writers.values():
            fh.close()

    cities_nd = tmp_dir / "cities.ndjson"
    districts_nd = tmp_dir / "districts.ndjson"
    neighborhoods_nd = tmp_dir / "neighborhoods.ndjson"
    roads_nd = tmp_dir / "roads.ndjson"

    # iller.json
    cities: List[dict] = []
    with cities_nd.open("r", encoding="utf-8") as f:
        for line in f:
            if line.strip():
                cities.append(json.loads(line))
    cities.sort(key=lambda c: c["id"])
    write_json(
        out_root / "iller.json",
        [{"id": c["id"], "ad": c["name_title"], "plaka": c.get("plate")} for c in cities],
    )

    # ilceler/by-il
    shard_records(
        districts_nd,
        tmp_dir / "ilceler",
        "city_id",
        lambda r: {"id": r["id"], "il_id": r["city_id"], "ad": r["name_title"]},
    )
    finalize_shards(tmp_dir / "ilceler", out_root / "ilceler" / "by-il")

    # mahalleler/by-ilce
    shard_records(
        neighborhoods_nd,
        tmp_dir / "mahalleler",
        "district_id",
        lambda r: {
            "id": r["id"],
            "il_id": r["city_id"],
            "ilce_id": r["district_id"],
            "ad": r["name_title"],
        },
    )
    finalize_shards(tmp_dir / "mahalleler", out_root / "mahalleler" / "by-ilce")

    # yollar/by-ilce
    shard_records(
        roads_nd,
        tmp_dir / "yollar",
        "district_id",
        lambda r: {
            "id": r["id"],
            "il_id": r["city_id"],
            "ilce_id": r["district_id"],
            "mahalle_id": r["neighborhood_id"],
            "ad": r["name_title"],
            "tip": r["type_title"],
        },
    )
    finalize_shards(tmp_dir / "yollar", out_root / "yollar" / "by-ilce")

    meta = {
        "version": "v1",
        "generated_at": dt.datetime.utcnow().replace(microsecond=0).isoformat() + "Z",
        "counts": {
            "iller": len(seen["cities"]),
            "ilceler": len(seen["districts"]),
            "mahalleler": len(seen["neighborhoods"]),
            "yollar": len(seen["roads"]),
        },
        "case": "titlecase",
    }
    write_json(out_root / "meta.json", meta)

    # Temizlik
    if tmp_dir.exists():
        shutil.rmtree(tmp_dir, ignore_errors=True)

    print(f"Tamam. Çıktı: {out_root}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
