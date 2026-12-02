"""
Booking environment: replays a stream of booking requests against the real
capacity of each sport/time-slot session and scores an allocation policy.

For every request the policy chooses one action:
    ACCEPT   - confirm the booking now (only possible while a set is free)
    WAITLIST - hold the request; it may be confirmed when the session closes

When a session closes (1 hour before it starts) any free sets go to waitlisted
requests that are still waiting, students with the fewest recent bookings first.
Waiting has a cost: a waitlisted student may give up before the session closes.

Outcomes (played, cancelled, no-show) come from the simulator, so every policy
is judged on exactly the same requests.
"""

from __future__ import annotations

from collections import defaultdict, deque
from dataclasses import dataclass, field

import numpy as np
import pandas as pd

from simulator import capacity

ACCEPT, WAITLIST = 0, 1
CLOSE_BEFORE_H = 1.0        # waitlist is resolved 1 hour before the session
LATE_CANCEL_H = 1.0         # cancellations later than this cannot be re-filled
ABANDON_MEAN_H = 48.0       # mean hours a waitlisted student keeps waiting
RECENT_WINDOW_H = 28 * 24   # "recent bookings" = bookings in the last 4 weeks

# Reward weights
FAIRNESS_WEIGHT = 2.0         # chosen by the sweep in results/fairness_weight_sweep.csv
NO_SHOW_PENALTY = -0.5
LATE_CANCEL_PENALTY = -0.3
WAITLIST_COST = -0.05
ABANDON_EMPTY_PENALTY = -0.7   # gave up AND the set ended up empty
ABANDON_PENALTY = -0.1         # gave up but the set was filled anyway


def fairness_bonus(recent: int) -> float:
    """Diminishing value of one more booking for a student (proportional fairness)."""
    return 1.0 / (1.0 + recent)


@dataclass
class UserHistory:
    served_times: dict = field(default_factory=lambda: defaultdict(deque))
    served_total: dict = field(default_factory=lambda: defaultdict(int))
    no_shows: dict = field(default_factory=lambda: defaultdict(int))

    def recent(self, user: int, now: float) -> int:
        q = self.served_times[user]
        while q and q[0] < now - RECENT_WINDOW_H:
            q.popleft()
        return len(q)

    def no_show_rate(self, user: int) -> float:
        n = self.served_total[user]
        return self.no_shows[user] / n if n >= 2 else 0.0


def demand_table(requests: pd.DataFrame) -> dict:
    """Average number of requests a (sport, slot) session receives - the agent's demand forecast."""
    per_session = requests.groupby(["sport_id", "week", "day", "slot"]).size().rename("n").reset_index()
    return per_session.groupby(["sport_id", "slot"]).n.mean().to_dict()


def state_of(req, remaining: int, cap: int, seen: int, hist: UserHistory, demand: dict) -> tuple:
    recent = hist.recent(req.user_id, req.request_time)
    freq_b = 0 if recent <= 1 else (1 if recent <= 4 else 2)
    cap_b = 0 if remaining / cap > 0.5 else 1
    expected_more = max(0.0, demand.get((req.sport_id, req.slot), 1.0) - seen)
    pressure = expected_more / max(remaining, 1)
    press_b = 0 if pressure < 0.8 else (1 if pressure < 2.0 else 2)
    lead_b = 0 if req.lead_hours < 12 else (1 if req.lead_hours < 48 else 2)
    ns_b = int(hist.no_show_rate(req.user_id) > 0.25)
    return (freq_b, cap_b, press_b, lead_b, ns_b)


def run_policy(requests: pd.DataFrame, policy, demand: dict | None = None, seed: int = 0,
               record: list | None = None, promote_by: str = "fair") -> pd.DataFrame:
    """
    Replay all requests under `policy(state, req) -> action`.
    Returns one row per request with what happened. If `record` is a list,
    (state, action, reward) tuples are appended to it for learning.
    promote_by="fair" fills free sets at close with the students who have had the
    fewest recent bookings; "arrival" uses plain request order (FCFS waitlist).
    """
    rng = np.random.default_rng(seed)
    demand = demand or demand_table(requests)
    hist = UserHistory()
    results = []

    sessions = requests.sort_values("request_time").groupby(["sport_id", "week", "day", "slot"], sort=False)
    order = sorted(sessions.groups.items(), key=lambda kv: requests.loc[kv[1], "slot_time"].iloc[0])

    for (sport_id, week, day, slot), idx in order:
        reqs = requests.loc[idx].sort_values("request_time")
        cap = capacity(sport_id)
        slot_time = reqs.slot_time.iloc[0]
        close_t = slot_time - CLOSE_BEFORE_H

        confirmed, waitlist, freed_events = [], [], []
        decisions = {}  # request_id -> (state, action)
        for seen, r in enumerate(reqs.itertuples()):
            # free sets from earlier confirmed bookings that were cancelled in time
            remaining = cap - len(confirmed) + sum(1 for t in freed_events if t <= r.request_time)
            s = state_of(r, remaining, cap, seen, hist, demand)
            a = policy(s, r) if remaining > 0 else WAITLIST
            if remaining > 0:
                decisions[r.request_id] = (s, a)
            if a == ACCEPT:
                confirmed.append(r)
                if r.will_cancel and r.cancel_lead_hours >= LATE_CANCEL_H:
                    freed_events.append(slot_time - r.cancel_lead_hours)
            else:
                waitlist.append(r)

        # close the session: give free sets to waitlisted students still waiting
        abandoned, promoted = [], []
        still_waiting = []
        for r in waitlist:
            gave_up_at = r.request_time + rng.exponential(ABANDON_MEAN_H)
            (abandoned if gave_up_at < close_t else still_waiting).append(r)
        free = cap - len(confirmed) + sum(1 for t in freed_events if t <= close_t)
        if promote_by == "fair":
            still_waiting.sort(key=lambda r: (hist.recent(r.user_id, close_t), r.request_time))
        else:
            still_waiting.sort(key=lambda r: r.request_time)
        promoted = still_waiting[:max(free, 0)]
        unserved = still_waiting[max(free, 0):]
        empty_sets = max(0, free - len(promoted))

        # outcomes and rewards
        served = confirmed + promoted
        for r in served:
            recent = hist.recent(r.user_id, r.request_time)
            if r.will_cancel:
                outcome = "cancelled"
                reward = LATE_CANCEL_PENALTY if r.cancel_lead_hours < LATE_CANCEL_H else 0.0
            elif r.will_no_show:
                outcome, reward = "no_show", NO_SHOW_PENALTY
            else:
                outcome, reward = "completed", 1.0 + FAIRNESS_WEIGHT * fairness_bonus(recent)
            if r in promoted:
                reward += WAITLIST_COST
            results.append((r.request_id, "confirmed" if r in confirmed else "promoted", outcome, reward))
        for i, r in enumerate(abandoned):
            reward = WAITLIST_COST + (ABANDON_EMPTY_PENALTY if i < empty_sets else ABANDON_PENALTY)
            results.append((r.request_id, "waitlisted", "abandoned", reward))
        for r in unserved:
            results.append((r.request_id, "waitlisted", "not_served", WAITLIST_COST))

        if record is not None:
            # Monte Carlo return within the session: a decision is credited with its own
            # reward plus the rewards of every request that came after it, so holding an
            # early request is credited when it lets a later student play.
            rewards = {rid: rw for rid, _, _, rw in results[-len(reqs):]}
            ordered = [rewards[r.request_id] for r in reqs.itertuples()]
            to_go = np.cumsum(ordered[::-1])[::-1]
            for i, r in enumerate(reqs.itertuples()):
                if r.request_id in decisions:
                    s, a = decisions[r.request_id]
                    record.append((s, a, float(to_go[i])))

        # update each student's history once the session has happened
        for r in served:
            if r.will_cancel:
                continue
            hist.served_times[r.user_id].append(slot_time)
            hist.served_total[r.user_id] += 1
            hist.no_shows[r.user_id] += int(r.will_no_show)

    out = pd.DataFrame(results, columns=["request_id", "decision", "outcome", "reward"])
    return requests.merge(out, on="request_id")


# ---------------------------------------------------------------- metrics

def gini(x) -> float:
    x = np.sort(np.asarray(x, dtype=float))
    if x.sum() == 0:
        return 0.0
    n = len(x)
    return float((2 * np.arange(1, n + 1) - n - 1) @ x / (n * x.sum()))


def evaluate(result: pd.DataFrame, users: pd.DataFrame) -> dict:
    sessions = result.groupby(["sport_id", "week", "day", "slot"]).sport_id.first()
    total_capacity = sum(capacity(s) for s in sessions.values)
    completed = result.outcome.eq("completed")
    per_user = result.assign(c=completed).groupby("user_id").c.sum()
    merged = result.merge(users[["user_id", "user_type"]], on="user_id")
    served = merged.outcome.isin(["completed", "no_show", "cancelled"])
    success = merged.assign(s=served).groupby("user_type").s.mean()
    return {
        "utilisation": completed.sum() / total_capacity,
        "gini_bookings": gini(per_user.values),
        "success_occasional": success.get("occasional", np.nan),
        "success_regular": success.get("regular", np.nan),
        "success_heavy": success.get("heavy", np.nan),
        "abandon_rate": result.outcome.eq("abandoned").mean(),
        "no_show_rate": (result.outcome.eq("no_show").sum() / served.sum()),
        "mean_reward": result.reward.mean(),
    }


# ---------------------------------------------------------------- baseline policies

def fcfs_policy(state, req):
    """First come, first served: accept whenever a set is free (what ConneXplore does today)."""
    return ACCEPT


def waitlist_all_policy(state, req):
    """Hold every request and allocate fairly at close (maximally fair, but students give up)."""
    return WAITLIST
