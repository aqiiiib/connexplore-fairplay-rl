"""
FairPlay-RL AI service for ConneXplore.

A small Flask web service that the Laravel website calls. It reads the same
SQLite database as the website (read-only) and answers three questions:

    POST /allocate          should this booking be confirmed now or waitlisted?  (RL agent)
    GET  /recommend/<id>    who would be good teammates for this student?        (GNN)
    GET  /anomalies         which students' booking behaviour looks unusual?     (Isolation Forest)
    GET  /health            is the service running?

Run (from this folder):  python api.py
The database path can be changed with the CONNEXPLORE_DB environment variable.
"""

from __future__ import annotations

import json
import os
import sqlite3
from datetime import datetime, timedelta
from itertools import combinations
from pathlib import Path

import numpy as np
import pandas as pd
from flask import Flask, jsonify, request

from anomaly import FEATURES, AnomalyDetector, behaviour_features
from booking_env import ACCEPT, demand_table, fcfs_policy, run_policy
from peer_gnn import PeerGNN
from rl_agent import QAgent
from simulator import SLOTS, SPORTS, SimConfig, simulate

HERE = Path(__file__).parent
DB_PATH = Path(os.environ.get("CONNEXPLORE_DB", HERE.parent / "database" / "database.sqlite"))

app = Flask(__name__)

# ------------------------------------------------------------------ models loaded once at start-up
AGENT = QAgent.load(HERE / "models" / "q_table.json")
_sim_users, _sim_requests = simulate(SimConfig(seed=42))
DEMAND = demand_table(_sim_requests)
_sim_history = run_policy(_sim_requests, fcfs_policy, promote_by="arrival")
_sim_features = behaviour_features(_sim_history)
DETECTOR = AnomalyDetector().fit(_sim_features)
FEATURE_DEFAULTS = _sim_features[FEATURES].median()
SPORT_NAMES = {s: n for s, n, _ in SPORTS}
_peer_cache: dict = {}

ACTION_TEXT = {0: "accept", 1: "waitlist"}


def db() -> sqlite3.Connection:
    con = sqlite3.connect(f"file:{DB_PATH}?mode=ro", uri=True)
    con.row_factory = sqlite3.Row
    return con


def slot_index(time_slot: str) -> int:
    if time_slot in SLOTS:
        return SLOTS.index(time_slot)
    hour = int(time_slot.split(":")[0])
    starts = [int(s.split(":")[0]) for s in SLOTS]
    return int(np.argmin([abs(hour - h) for h in starts]))


def slot_start(date: str, time_slot: str) -> datetime:
    return datetime.strptime(f"{date[:10]} {time_slot.split('-')[0]}", "%Y-%m-%d %H:%M")


# ------------------------------------------------------------------ 1. RL allocation
@app.post("/allocate")
def allocate():
    """
    Body: {"user_id": 5, "sport_id": 1, "location_id": 1, "date": "2026-12-02", "time_slot": "18:00-20:00"}
    Returns the agent's decision plus the state it saw, so the website can explain it.
    """
    b = request.get_json(force=True)
    user_id, sport_id, location_id = int(b["user_id"]), int(b["sport_id"]), int(b["location_id"])
    date, time_slot = b["date"][:10], b["time_slot"]
    now = datetime.now()
    start = slot_start(date, time_slot)

    with db() as con:
        cap = con.execute("SELECT COUNT(*) FROM equipment WHERE sport_id=? AND location_id=?",
                          (sport_id, location_id)).fetchone()[0] or 1
        taken = con.execute("SELECT COUNT(*) FROM bookings WHERE sport_id=? AND location_id=? "
                            "AND date(date)=? AND time_slot=? AND COALESCE(status,'confirmed')='confirmed'", (sport_id, location_id, date, time_slot)).fetchone()[0]
        since = (now - timedelta(days=28)).strftime("%Y-%m-%d")
        recent = con.execute("SELECT COUNT(*) FROM bookings WHERE user_id=? AND date(date)>=? AND date(date)<=? "
                             "AND COALESCE(status,'confirmed')='confirmed'",
                             (user_id, since, now.strftime("%Y-%m-%d"))).fetchone()[0]

    remaining = max(cap - taken, 0)
    lead = max((start - now).total_seconds() / 3600, 0.0)
    if remaining == 0:
        return jsonify({"decision": "waitlist", "reason": "All equipment sets for this slot are already booked.",
                        "remaining_sets": 0, "capacity": cap})

    freq_b = 0 if recent <= 1 else (1 if recent <= 4 else 2)
    cap_b = 0 if remaining / cap > 0.5 else 1
    expected_more = max(0.0, DEMAND.get((sport_id, slot_index(time_slot)), 1.0) - taken)
    pressure = expected_more / max(remaining, 1)
    press_b = 0 if pressure < 0.8 else (1 if pressure < 2.0 else 2)
    lead_b = 0 if lead < 12 else (1 if lead < 48 else 2)
    ns_b = 0  # ConneXplore does not record no-shows yet, see report (future work)
    state = (freq_b, cap_b, press_b, lead_b, ns_b)
    action = AGENT.greedy(state)
    q = AGENT.q[state]

    if action == ACCEPT:
        reason = "Confirmed: a set is free and confirming now gives the best expected outcome."
    else:
        reason = (f"Waitlisted: this student already has {recent} booking(s) in the last 4 weeks and this slot is "
                  f"expected to be in high demand, so the remaining set is held for students who have played less. "
                  f"If it is still free 1 hour before the session, the booking will be confirmed.")
    return jsonify({
        "decision": ACTION_TEXT[action], "reason": reason,
        "state": {"recent_bookings": recent, "remaining_sets": remaining, "capacity": cap,
                  "expected_more_requests": round(expected_more, 2), "hours_until_session": round(lead, 1)},
        "q_values": {"accept": round(float(q[0]), 3), "waitlist": round(float(q[1]), 3)},
    })


# ------------------------------------------------------------------ 2. GNN peer recommendation
def _live_graph():
    with db() as con:
        users = pd.read_sql("SELECT id, name FROM users WHERE role != 0", con)
        bookings = pd.read_sql("SELECT user_id, sport_id FROM bookings", con)
        games = pd.read_sql("SELECT g.id AS gameplay_id, g.creator_id, p.user_id FROM gameplays g "
                            "LEFT JOIN gameplay_participants p ON p.gameplay_id = g.id", con)
    ids = users.id.to_numpy()
    index = {u: i for i, u in enumerate(ids)}
    pairs: dict = {}
    for gid, grp in games.groupby("gameplay_id"):
        people = set(grp.user_id.dropna().astype(int)) | {int(grp.creator_id.iloc[0])}
        for a, b in combinations(sorted(p for p in people if p in index), 2):
            pairs[(a, b)] = pairs.get((a, b), 0) + 1
    sport_cols = [s for s, _, _ in SPORTS]
    prof = (bookings.groupby(["user_id", "sport_id"]).size().unstack(fill_value=0)
            .reindex(index=ids, columns=sport_cols, fill_value=0).to_numpy(float))
    prof = prof / np.maximum(prof.sum(1, keepdims=True), 1)
    return users, index, pairs, prof


@app.get("/recommend/<int:user_id>")
def recommend(user_id: int):
    k = int(request.args.get("k", 5))
    users, index, pairs, prof = _live_graph()
    if user_id not in index:
        return jsonify({"user_id": user_id, "peers": [], "note": "unknown student"}), 404

    key = (tuple(sorted(pairs.items())), prof.round(3).tobytes())
    if _peer_cache.get("key") != key:
        model = PeerGNN(len(index), seed=0)
        edges = np.array([(index[a], index[b]) for a, b in pairs]) if pairs else np.zeros((0, 2), int)
        if len(edges):
            model.fit(edges, prof, epochs=150)
        else:  # nobody has played together yet: recommend on sports alone
            model.profiles = prof / np.maximum(np.linalg.norm(prof, axis=1, keepdims=True), 1e-12)
        _peer_cache.update(key=key, model=model)
    model = _peer_cache["model"]

    me = index[user_id]
    already = {b if a == user_id else a for a, b in pairs if user_id in (a, b)}
    ranked = model.recommend(me, k=k, exclude={index[p] for p in already})
    names = dict(zip(users.id, users.name))
    my_sport = int(np.argmax(prof[me])) if prof[me].sum() else None
    peers = []
    for i, score in ranked:
        pid = int(users.id.iloc[i])
        shared = [names[f] for f in already if (min(f, pid), max(f, pid)) in pairs]
        if shared:
            why = f"plays with your teammate {shared[0]}"
        elif my_sport is not None and prof[i].sum() and np.argmax(prof[i]) == my_sport:
            why = f"also plays {SPORT_NAMES[SPORTS[my_sport][0]]}"
        else:
            why = "similar booking pattern"
        peers.append({"user_id": pid, "name": names[pid], "score": round(score, 3), "reason": why})
    return jsonify({"user_id": user_id, "peers": peers})


# ------------------------------------------------------------------ 3. anomaly detection
@app.get("/anomalies")
def anomalies():
    with db() as con:
        b = pd.read_sql("SELECT user_id, date, created_at FROM bookings", con)
        names = dict(con.execute("SELECT id, name FROM users").fetchall())
    if b.empty:
        return jsonify({"flagged": [], "checked": 0})
    b["date"] = pd.to_datetime(b.date, format="mixed")
    b["created_at"] = pd.to_datetime(b.created_at, format="mixed")
    start = b.date.min() - pd.Timedelta(days=b.date.min().weekday())
    b["week"] = ((b.date - start).dt.days // 7).astype(int)
    b["lead_hours"] = ((b.date - b.created_at).dt.total_seconds() / 3600).clip(lower=0)
    b["outcome"] = "completed"            # cancellations / no-shows are not recorded by ConneXplore yet
    b["cancel_lead_hours"] = np.nan
    feats = behaviour_features(b, recent_weeks=min(4, max(1, b.week.max())))
    for col in ["cancel_rate", "late_cancel_rate", "no_show_rate"]:
        feats[col] = FEATURE_DEFAULTS[col]  # neutral value until the website tracks these
    counts = b.groupby("user_id").size()
    feats = feats[counts.reindex(feats.index) >= 3]     # need a little history to judge
    if feats.empty:
        return jsonify({"flagged": [], "checked": 0, "note": "students need at least 3 bookings to be checked"})
    scored = DETECTOR.score(feats)
    flagged = scored[scored.flagged]
    return jsonify({
        "checked": int(len(scored)),
        "flagged": [{"user_id": int(u), "name": names.get(int(u)), "score": round(float(r.anomaly_score), 3),
                     "reason": r.reason} for u, r in flagged.iterrows()],
    })


@app.get("/health")
def health():
    return jsonify({"status": "ok", "database": str(DB_PATH), "database_found": DB_PATH.exists()})


if __name__ == "__main__":
    app.run(host="127.0.0.1", port=5000)
