# -*- coding: utf-8 -*-
"""Execute an .ipynb in place with jupyter_client (no nbconvert needed). Usage: python run_notebook.py <notebook>"""
import json
import sys
from pathlib import Path
from queue import Empty

from jupyter_client.manager import start_new_kernel

path = Path(sys.argv[1]).resolve()
nb = json.loads(path.read_text(encoding="utf-8"))
km, kc = start_new_kernel(kernel_name="python3", cwd=str(path.parent))
count = 0
try:
    for cell in nb["cells"]:
        if cell["cell_type"] != "code":
            continue
        count += 1
        msg_id = kc.execute(cell["source"])
        outputs, failed = [], False
        while True:
            try:
                msg = kc.get_iopub_msg(timeout=600)
            except Empty:
                raise RuntimeError("timeout")
            if msg["parent_header"].get("msg_id") != msg_id:
                continue
            t, c = msg["msg_type"], msg["content"]
            if t == "status" and c["execution_state"] == "idle":
                break
            if t == "stream":
                if outputs and outputs[-1]["output_type"] == "stream" and outputs[-1]["name"] == c["name"]:
                    outputs[-1]["text"] += c["text"]
                else:
                    outputs.append({"output_type": "stream", "name": c["name"], "text": c["text"]})
            elif t in ("execute_result", "display_data"):
                o = {"output_type": t, "data": c["data"], "metadata": c.get("metadata", {})}
                if t == "execute_result":
                    o["execution_count"] = count
                outputs.append(o)
            elif t == "error":
                failed = True
                outputs.append({"output_type": "error", "ename": c["ename"], "evalue": c["evalue"], "traceback": c["traceback"]})
        cell["outputs"], cell["execution_count"] = outputs, count
        if failed:
            print("\n".join(outputs[-1]["traceback"]))
            raise SystemExit(f"cell {count} failed")
        print(f"cell {count} ok")
finally:
    kc.stop_channels()
    km.shutdown_kernel(now=True)
    path.write_text(json.dumps(nb, ensure_ascii=False, indent=1), encoding="utf-8")
