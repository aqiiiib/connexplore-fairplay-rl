"""
Anomaly detection on booking behaviour.

Unsupervised Isolation Forest (no labelled examples of misuse are needed):
each student is described by a handful of behaviour features, and students whose
pattern is easy to "isolate" from everyone else are flagged for an admin to review.

Features per student (they describe the *pattern* of use, not the amount, so a
keen but well-behaved student who books a lot is not flagged just for that):
    burstiness          - busiest week compared with their usual week
    recent_jump         - requests/week in the last 4 weeks divided by the earlier weeks
    cancel_rate         - share of confirmed bookings later cancelled
    late_cancel_rate    - share cancelled less than 2 hours before the session
    no_show_rate        - share of confirmed bookings not turned up to
    mean_lead_hours     - how far in advance they usually book

Run:  python anomaly.py   ->  prints detection results, saves models/anomaly_scores.csv
"""

from __future__ import annotations

from pathlib import Path

import numpy as np
import pandas as pd
from sklearn.ensemble import IsolationForest
from sklearn.preprocessing import StandardScaler

FEATURES = ["burstiness", "recent_jump", "cancel_rate",
            "late_cancel_rate", "no_show_rate", "mean_lead_hours"]


def smoothed(events: pd.Series, n: pd.Series, prior_weight: float = 5.0) -> pd.Series:
    """
    Rate pulled towards the average of all students when a student has few bookings,
    so one no-show out of two bookings does not look as alarming as 20 out of 40.
    """
    overall = events.sum() / max(n.sum(), 1)
    return (events + prior_weight * overall) / (n + prior_weight)


def behaviour_features(history: pd.DataFrame, n_weeks: int | None = None, recent_weeks: int = 4) -> pd.DataFrame:
    """
    history: one row per booking request with columns user_id, week, lead_hours,
             outcome ('completed', 'cancelled', 'no_show', ...), cancel_lead_hours.
    """
    n_weeks = n_weeks or int(history.week.max()) + 1
    cut = n_weeks - recent_weeks
    served = history.outcome.isin(["completed", "cancelled", "no_show"])
    h = history.assign(
        served=served,
        cancelled=history.outcome.eq("cancelled"),
        late=history.outcome.eq("cancelled") & (history.cancel_lead_hours.fillna(99) < 2),
        no_show=history.outcome.eq("no_show"),
        recent=history.week >= cut,
    )
    g = h.groupby("user_id")
    weekly = h.groupby(["user_id", "week"]).size().unstack(fill_value=0)
    early_rate = h[~h.recent].groupby("user_id").size() / max(cut, 1)
    recent_rate = h[h.recent].groupby("user_id").size() / recent_weeks
    served_n = g.served.sum().clip(lower=1)

    f = pd.DataFrame({
        "requests_per_week": g.size() / n_weeks,
        "burstiness": (weekly.max(axis=1) + 1) / (weekly.median(axis=1) + 1),
        "recent_jump": (recent_rate.reindex(g.size().index, fill_value=0) + 0.25)
                       / (early_rate.reindex(g.size().index, fill_value=0) + 0.25),
        "cancel_rate": smoothed(g.cancelled.sum(), served_n),
        "late_cancel_rate": smoothed(g.late.sum(), served_n),
        "no_show_rate": smoothed(g.no_show.sum(), served_n),
        "mean_lead_hours": g.lead_hours.mean(),
    })
    return f.fillna(0)


class AnomalyDetector:
    def __init__(self, contamination: float = 0.06, seed: int = 0):
        self.scaler = StandardScaler()
        self.model = IsolationForest(n_estimators=300, contamination=contamination, random_state=seed)

    def fit(self, features: pd.DataFrame) -> "AnomalyDetector":
        self.model.fit(self.scaler.fit_transform(features[FEATURES]))
        return self

    def score(self, features: pd.DataFrame) -> pd.DataFrame:
        x = self.scaler.transform(features[FEATURES])
        out = features.copy()
        out["anomaly_score"] = -self.model.score_samples(x)  # higher = more unusual
        out["flagged"] = self.model.predict(x) == -1
        out["reason"] = [self.explain(row) for _, row in features.iterrows()]
        return out.sort_values("anomaly_score", ascending=False)

    def explain(self, row) -> str:
        """Plain-language reason: the feature furthest from normal behaviour."""
        z = (row[FEATURES] - self.scaler.mean_) / self.scaler.scale_
        top = z.abs().idxmax()
        labels = {
            "burstiness": "made an unusually large number of bookings in one week",
            "recent_jump": "sudden jump in bookings in recent weeks",
            "cancel_rate": "cancels a high share of bookings",
            "late_cancel_rate": "often cancels at the last minute",
            "no_show_rate": "often does not turn up",
            "mean_lead_hours": "books unusually far in advance",
        }
        return labels[top]


if __name__ == "__main__":
    from booking_env import fcfs_policy, run_policy

    here = Path(__file__).parent
    users = pd.read_csv(here / "data/users.csv")
    req = pd.read_csv(here / "data/requests.csv")
    history = run_policy(req, fcfs_policy, promote_by="arrival")  # behaviour as seen by the live system

    feats = behaviour_features(history)
    det = AnomalyDetector().fit(feats)
    scored = det.score(feats).merge(users[["user_id", "user_type", "misuse"]], left_index=True, right_on="user_id")

    truth = scored.misuse.ne("none")
    tp = (scored.flagged & truth).sum()
    precision = tp / max(scored.flagged.sum(), 1)
    recall = tp / max(truth.sum(), 1)
    print(f"flagged {scored.flagged.sum()} students; true misuse {truth.sum()}")
    print(f"precision {precision:.2f}  recall {recall:.2f}")
    print(scored[scored.flagged | truth][["user_id", "user_type", "misuse", "flagged", "anomaly_score", "reason"]]
          .round(3).to_string(index=False))
    (here / "models").mkdir(exist_ok=True)
    scored.round(4).to_csv(here / "models/anomaly_scores.csv", index=False)
