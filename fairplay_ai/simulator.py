"""
FairPlay-RL booking simulator.

No real booking history exists for this project, so this module generates
synthetic data shaped like the ConneXplore database: students, sports with a
fixed number of equipment sets, six daily time slots, booking requests, the
friends who join a booking, and what happened afterwards (played, cancelled,
no-show). A small share of students are given misuse patterns so the anomaly
detector has something to find.

Run:  python simulator.py   ->  writes data/users.csv and data/requests.csv
"""

from __future__ import annotations

import json
from dataclasses import dataclass
from pathlib import Path

import numpy as np
import pandas as pd

# Matches the ConneXplore seeder: (sport id, name, number of equipment sets)
SPORTS = [
    (1, "Badminton", 2),
    (2, "Table Tennis", 2),
    (3, "Futsal", 1),
    (4, "Chess", 3),
    (5, "Carrom", 2),
    (6, "Pool", 1),
]
SPORT_POPULARITY = np.array([2.2, 1.4, 2.0, 0.5, 0.7, 1.0])

# Matches BookingController::generateTimeSlots()
SLOTS = ["08:00-10:00", "10:00-12:00", "12:00-14:00", "14:00-16:00", "16:00-17:00", "18:00-20:00"]
SLOT_POPULARITY = np.array([0.35, 0.45, 1.5, 0.6, 1.6, 2.0])  # lunch and evening peaks
SLOT_START_HOUR = [8, 10, 12, 14, 16, 18]

DAYS_PER_WEEK = 5  # weekdays only

# How often each kind of student asks for a slot, and how early they book
USER_TYPES = {
    #              share  requests/week  mean hours booked in advance
    "heavy":      (0.12, 5.0, 70.0),
    "regular":    (0.28, 2.0, 36.0),
    "occasional": (0.60, 0.7, 14.0),
}
BASE_NO_SHOW = 0.05
BASE_CANCEL = 0.08


@dataclass
class SimConfig:
    n_users: int = 150
    n_weeks: int = 12
    group_size: tuple[int, int] = (4, 8)
    p_group_booking: float = 0.55
    p_outside_joiner: float = 0.3
    misuse_share: float = 0.06
    seed: int = 42


def _make_users(cfg: SimConfig, rng: np.random.Generator) -> pd.DataFrame:
    types = list(USER_TYPES)
    shares = np.array([USER_TYPES[t][0] for t in types])
    user_type = rng.choice(types, size=cfg.n_users, p=shares / shares.sum())

    # Friend groups: each group mostly plays one "home" sport together
    group = np.empty(cfg.n_users, dtype=int)
    order = rng.permutation(cfg.n_users)
    g, i = 0, 0
    group_sport = []
    while i < cfg.n_users:
        size = rng.integers(cfg.group_size[0], cfg.group_size[1] + 1)
        group[order[i:i + size]] = g
        group_sport.append(rng.choice(len(SPORTS), p=SPORT_POPULARITY / SPORT_POPULARITY.sum()))
        i += size
        g += 1

    prefs = []
    for u in range(cfg.n_users):
        alpha = SPORT_POPULARITY.copy()
        alpha[group_sport[group[u]]] += 6.0
        prefs.append(rng.dirichlet(alpha))
    prefs = np.array(prefs)

    # Misuse patterns, ground truth for testing the anomaly detector
    misuse = np.array(["none"] * cfg.n_users, dtype=object)
    n_bad = max(3, int(round(cfg.misuse_share * cfg.n_users)))
    bad = rng.choice(cfg.n_users, size=n_bad, replace=False)
    kinds = ["no_show", "block_booker", "spike"]
    for k, u in enumerate(bad):
        misuse[u] = kinds[k % len(kinds)]

    return pd.DataFrame({
        "user_id": np.arange(1, cfg.n_users + 1),
        "user_type": user_type,
        "group_id": group,
        "misuse": misuse,
        "sport_prefs": [json.dumps(np.round(p, 4).tolist()) for p in prefs],
    })


def _requests_for_user(row, cfg: SimConfig, rng: np.random.Generator, users: pd.DataFrame) -> list[dict]:
    _, rate, lead_mean = USER_TYPES[row.user_type]
    prefs = np.array(json.loads(row.sport_prefs))
    prefs = prefs / prefs.sum()
    friends = users.loc[(users.group_id == row.group_id) & (users.user_id != row.user_id), "user_id"].to_numpy()

    out = []
    for week in range(cfg.n_weeks):
        week_rate = rate
        no_show_p, cancel_p, late_cancel = BASE_NO_SHOW, BASE_CANCEL, False
        if row.misuse == "no_show":
            week_rate, no_show_p = max(rate, 2.0), 0.45
        elif row.misuse == "block_booker":
            week_rate, cancel_p, late_cancel = 6.0, 0.6, True
        elif row.misuse == "spike" and week >= cfg.n_weeks - 4:
            week_rate = 9.0

        for _ in range(rng.poisson(week_rate)):
            sport = rng.choice(len(SPORTS), p=prefs)
            slot = rng.choice(len(SLOTS), p=SLOT_POPULARITY / SLOT_POPULARITY.sum())
            day = rng.integers(DAYS_PER_WEEK)
            lead = float(np.clip(rng.exponential(lead_mean), 0.5, 160))
            if row.misuse == "block_booker":
                lead = float(rng.uniform(100, 160))  # grabs slots far in advance

            participants = []
            if len(friends) and rng.random() < cfg.p_group_booking:
                k = int(rng.integers(1, min(3, len(friends)) + 1))
                # friends who like this sport are more likely to join
                f_prefs = np.array([json.loads(users.loc[users.user_id == f, "sport_prefs"].item())[sport] for f in friends])
                p = (f_prefs + 0.05) / (f_prefs + 0.05).sum()
                participants = rng.choice(friends, size=k, replace=False, p=p).tolist()
                # sometimes someone from outside the usual group joins (e.g. a classmate)
                if rng.random() < cfg.p_outside_joiner:
                    others = users.user_id[(users.group_id != row.group_id)].to_numpy()
                    participants[-1] = int(rng.choice(others))
                participants = sorted(set(participants))

            will_cancel = rng.random() < cancel_p
            out.append({
                "user_id": int(row.user_id),
                "sport_id": SPORTS[sport][0],
                "week": week,
                "day": int(day),
                "slot": int(slot),
                "lead_hours": round(lead, 2),
                "participants": json.dumps([int(p) for p in participants]),
                "will_cancel": bool(will_cancel),
                "cancel_lead_hours": round(float(rng.uniform(0.2, 2.0) if late_cancel else rng.uniform(2, max(2.5, lead))), 2) if will_cancel else None,
                "will_no_show": bool((not will_cancel) and rng.random() < no_show_p),
            })
    return out


def simulate(cfg: SimConfig | None = None) -> tuple[pd.DataFrame, pd.DataFrame]:
    cfg = cfg or SimConfig()
    rng = np.random.default_rng(cfg.seed)
    users = _make_users(cfg, rng)

    rows = []
    for row in users.itertuples():
        rows.extend(_requests_for_user(row, cfg, rng, users))
    req = pd.DataFrame(rows)

    # Absolute time the request arrives, in hours from the start of week 0.
    slot_time = (req.week * 7 + req.day) * 24 + req.slot.map(lambda s: SLOT_START_HOUR[s])
    req["slot_time"] = slot_time
    req["request_time"] = slot_time - req.lead_hours
    req = req.sort_values(["request_time"]).reset_index(drop=True)
    req.insert(0, "request_id", np.arange(1, len(req) + 1))
    return users, req


def capacity(sport_id: int) -> int:
    return {s: c for s, _, c in SPORTS}[sport_id]


if __name__ == "__main__":
    users, req = simulate()
    out = Path(__file__).parent / "data"
    out.mkdir(exist_ok=True)
    users.to_csv(out / "users.csv", index=False)
    req.to_csv(out / "requests.csv", index=False)

    slots = req.groupby(["sport_id", "week", "day", "slot"]).size()
    cap = slots.index.get_level_values("sport_id").map(capacity)
    print(f"users: {len(users)}  requests: {len(req)}  over {SimConfig().n_weeks} weeks")
    print(users.user_type.value_counts().to_string())
    print("misuse:", users.misuse.value_counts().to_dict())
    print(f"slot sessions requested: {len(slots)}; oversubscribed: {(slots.values > cap).mean():.0%}")
    print("requests by user type:", req.merge(users, on="user_id").user_type.value_counts().to_dict())
