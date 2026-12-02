"""
Evaluation of all three FairPlay-RL modules on 5 simulated semesters
(seeds the RL agent was never trained on). Produces the tables and charts
used in Chapters 7 and 8 of the report.

Run:  python evaluate.py   (after rl_agent.py has trained models/q_table.json)
Outputs in results/: rl_results.csv, anomaly_results.csv, peer_results.csv,
summary.json and chart PNGs.
"""

from __future__ import annotations

import json
from pathlib import Path

import matplotlib
matplotlib.use("Agg")
import matplotlib.pyplot as plt
import numpy as np
import pandas as pd

from anomaly import AnomalyDetector, behaviour_features
from booking_env import evaluate, fcfs_policy, run_policy, waitlist_all_policy
from peer_gnn import evaluate_all
from rl_agent import MODELS, QAgent
from simulator import SimConfig, simulate

HERE = Path(__file__).parent
OUT = HERE / "results"
TEST_SEEDS = [42, 43, 44, 45, 46]

BLUE, ORANGE, GREY, GREEN = "#2a6fdb", "#e8833a", "#9aa1a9", "#2f9e66"
plt.rcParams.update({"font.size": 10, "axes.spines.top": False, "axes.spines.right": False})


def rl_experiments(agent: QAgent) -> pd.DataFrame:
    rows = []
    for seed in TEST_SEEDS:
        users, req = simulate(SimConfig(seed=seed))
        policies = [("First come, first served", fcfs_policy, "arrival"),
                    ("Waitlist everyone", waitlist_all_policy, "fair"),
                    ("FairPlay-RL agent", agent.greedy, "fair")]
        for name, pol, pb in policies:
            res = run_policy(req, pol, promote_by=pb, seed=seed)
            rows.append({"seed": seed, "policy": name, **evaluate(res, users)})
    return pd.DataFrame(rows)


def anomaly_experiments() -> pd.DataFrame:
    rows = []
    for seed in TEST_SEEDS:
        users, req = simulate(SimConfig(seed=seed))
        hist = run_policy(req, fcfs_policy, promote_by="arrival", seed=seed)
        feats = behaviour_features(hist)
        scored = AnomalyDetector(seed=seed).fit(feats).score(feats)
        scored = scored.merge(users[["user_id", "misuse"]], left_index=True, right_on="user_id")
        truth = scored.misuse.ne("none")
        tp = int((scored.flagged & truth).sum())
        row = {"seed": seed, "flagged": int(scored.flagged.sum()), "true_misuse": int(truth.sum()), "caught": tp,
               "precision": tp / max(scored.flagged.sum(), 1), "recall": tp / max(truth.sum(), 1)}
        for kind in ["no_show", "block_booker", "spike"]:
            k = scored.misuse.eq(kind)
            row[f"recall_{kind}"] = (scored.flagged & k).sum() / max(k.sum(), 1)
        rows.append(row)
        if seed == TEST_SEEDS[0]:
            example = scored
    return pd.DataFrame(rows), example


def peer_experiments() -> pd.DataFrame:
    rows = []
    for seed in TEST_SEEDS:
        users, req = simulate(SimConfig(seed=seed))
        hist = run_policy(req, fcfs_policy, promote_by="arrival", seed=seed)
        res, _ = evaluate_all(hist, users, seed=seed)
        rows.append(res.assign(seed=seed))
    return pd.concat(rows)


def mean_sd(df: pd.DataFrame, by: str, cols: list) -> pd.DataFrame:
    g = df.groupby(by, sort=False)[cols]
    return g.mean().round(3).astype(str) + " ± " + g.std().round(3).astype(str)


def main():
    OUT.mkdir(exist_ok=True)
    agent = QAgent.load(MODELS / "q_table.json")

    print("RL vs baselines ...")
    rl = rl_experiments(agent)
    rl.to_csv(OUT / "rl_results.csv", index=False)
    rl_cols = ["utilisation", "gini_bookings", "success_occasional", "success_regular", "success_heavy",
               "abandon_rate", "no_show_rate"]
    rl_table = mean_sd(rl, "policy", rl_cols)
    print(rl_table.to_string())

    print("\nAnomaly detection ...")
    an, example = anomaly_experiments()
    an.to_csv(OUT / "anomaly_results.csv", index=False)
    print(an.round(3).to_string(index=False))

    print("\nPeer recommendation ...")
    peer = peer_experiments()
    peer.to_csv(OUT / "peer_results.csv", index=False)
    peer_table = mean_sd(peer, "method", ["hit@5", "recall@5", "ndcg@5"])
    print(peer_table.to_string())

    summary = {
        "test_seeds": TEST_SEEDS,
        "rl": rl.groupby("policy", sort=False)[rl_cols].mean().round(4).to_dict(orient="index"),
        "rl_paired_diff_vs_fcfs": {
            c: (rl[rl.policy == "FairPlay-RL agent"][c].to_numpy() - rl[rl.policy == "First come, first served"][c].to_numpy()).round(4).tolist()
            for c in rl_cols},
        "anomaly": an.mean(numeric_only=True).round(4).drop("seed").to_dict(),
        "peer": peer.groupby("method", sort=False)[["hit@5", "recall@5", "ndcg@5"]].mean().round(4).to_dict(orient="index"),
    }
    (OUT / "summary.json").write_text(json.dumps(summary, indent=2))
    charts(rl, an, example, peer)
    print(f"\nsaved results and charts to {OUT}")


def charts(rl, an, example, peer):
    order = ["First come, first served", "FairPlay-RL agent", "Waitlist everyone"]
    colours = [GREY, BLUE, ORANGE]
    m = rl.groupby("policy").mean(numeric_only=True).reindex(order)
    s = rl.groupby("policy").std(numeric_only=True).reindex(order)

    # 1. utilisation and fairness
    fig, axes = plt.subplots(1, 2, figsize=(9, 3.6))
    for ax, col, title in [(axes[0], "utilisation", "Facility utilisation (higher is better)"),
                           (axes[1], "gini_bookings", "Inequality of bookings, Gini (lower is fairer)")]:
        ax.bar(range(3), m[col], yerr=s[col], color=colours, capsize=4)
        ax.set_xticks(range(3), ["FCFS", "FairPlay-RL", "Waitlist all"])
        ax.set_title(title, fontsize=10)
        for i, v in enumerate(m[col]):
            ax.text(i, v / 2, f"{v:.3f}", ha="center", color="white", fontweight="bold")
    fig.suptitle("Allocation policies on 5 unseen simulated semesters (mean ± SD)", fontsize=11)
    fig.tight_layout()
    fig.savefig(OUT / "fig_rl_utilisation_fairness.png", dpi=160)
    plt.close(fig)

    # 2. success rate by student type
    fig, ax = plt.subplots(figsize=(7.5, 3.6))
    types = [("success_occasional", "Occasional"), ("success_regular", "Regular"), ("success_heavy", "Heavy")]
    w = 0.26
    for k, (pol, c) in enumerate(zip(order, colours)):
        ax.bar(np.arange(3) + (k - 1) * w, [m.loc[pol, t] for t, _ in types], w,
               yerr=[s.loc[pol, t] for t, _ in types], color=c, capsize=3, label=pol)
    ax.set_xticks(range(3), [n for _, n in types])
    ax.set_ylabel("Share of requests that got a slot")
    ax.set_title("Who gets a slot, by type of student", fontsize=11)
    ax.legend(frameon=False, fontsize=9)
    fig.tight_layout()
    fig.savefig(OUT / "fig_rl_success_by_type.png", dpi=160)
    plt.close(fig)

    # 3. training curve
    curve_path = MODELS / "training_curve.json"
    if curve_path.exists():
        curve = pd.DataFrame(json.loads(curve_path.read_text()))
        fig, ax = plt.subplots(figsize=(7, 3.2))
        ax.plot(np.arange(len(curve)), curve.mean_reward, color=BLUE, marker="o", ms=3)
        for e in curve.epoch.unique()[1:]:
            ax.axvline(curve.index[curve.epoch == e][0] - 0.5, color=GREY, ls=":", lw=1)
        ax.set_xlabel("Training semester (simulated), epochs separated by dotted lines")
        ax.set_ylabel("Mean reward per request")
        ax.set_title("RL agent training", fontsize=11)
        fig.tight_layout()
        fig.savefig(OUT / "fig_rl_training_curve.png", dpi=160)
        plt.close(fig)

    # 4. anomaly scores
    fig, ax = plt.subplots(figsize=(7.5, 3.6))
    ex = example.sort_values("anomaly_score").reset_index(drop=True)
    kinds = {"none": (GREY, "Normal"), "no_show": (ORANGE, "Injected: no-shows"),
             "block_booker": ("#c0392b", "Injected: block-booking"), "spike": (GREEN, "Injected: sudden spike")}
    for kind, (c, label) in kinds.items():
        sel = ex.misuse.eq(kind)
        ax.scatter(ex.index[sel], ex.anomaly_score[sel], color=c, s=18 if kind == "none" else 40, label=label)
    thr = ex[ex.flagged].anomaly_score.min()
    ax.axhline(thr, color="black", ls="--", lw=1)
    ax.text(2, thr + 0.005, "flagged above this line", fontsize=9)
    ax.set_xlabel("Students, sorted by anomaly score")
    ax.set_ylabel("Anomaly score")
    ax.set_title("Isolation Forest anomaly scores (semester seed 42)", fontsize=11)
    ax.legend(frameon=False, fontsize=8, loc="upper left")
    fig.tight_layout()
    fig.savefig(OUT / "fig_anomaly_scores.png", dpi=160)
    plt.close(fig)

    # 5. peer recommendation
    pm = peer.groupby("method", sort=False)[["hit@5", "recall@5"]].mean()
    ps = peer.groupby("method", sort=False)[["hit@5", "recall@5"]].std()
    fig, ax = plt.subplots(figsize=(8, 3.6))
    y = np.arange(len(pm))
    ax.barh(y + 0.2, pm["hit@5"], 0.4, xerr=ps["hit@5"], color=BLUE, label="Hit rate @5", capsize=3)
    ax.barh(y - 0.2, pm["recall@5"], 0.4, xerr=ps["recall@5"], color=ORANGE, label="Recall @5", capsize=3)
    ax.set_yticks(y, pm.index)
    ax.invert_yaxis()
    ax.set_xlim(0, 1)
    ax.set_title("Peer recommendation on held-out co-play links (5 semesters)", fontsize=11)
    ax.legend(frameon=False, fontsize=9, loc="lower right")
    fig.tight_layout()
    fig.savefig(OUT / "fig_peer_recommendation.png", dpi=160)
    plt.close(fig)


if __name__ == "__main__":
    main()
