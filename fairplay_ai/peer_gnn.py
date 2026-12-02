"""
Graph neural network peer recommender.

Students are nodes in a graph; an edge joins two students who have played
together (one booked, the other joined the session). A LightGCN-style graph
convolution (He et al., 2020) learns an embedding for every student by
repeatedly averaging each student's embedding with their neighbours', so
friends-of-friends end up close together. Training uses BPR loss: an existing
edge should score higher than a random non-edge.

Because playing together once is not the same as liking the same things
(Ma et al., 2023), the final score adds a sport-preference similarity term
computed from each student's own booking history.

Written in NumPy (gradients worked out by hand) so it runs on any laptop
without installing PyTorch.

Run:  python peer_gnn.py   ->  evaluates on held-out edges, saves models/peer_model.npz
"""

from __future__ import annotations

import json
from itertools import combinations
from pathlib import Path

import numpy as np
import pandas as pd

from simulator import SPORTS


def co_play_edges(history: pd.DataFrame) -> pd.DataFrame:
    """One row per pair of students who played together, with how many times."""
    pairs = {}
    played = history[history.outcome.eq("completed")]
    for r in played.itertuples():
        people = [r.user_id] + json.loads(r.participants)
        for a, b in combinations(sorted(set(people)), 2):
            pairs[(a, b)] = pairs.get((a, b), 0) + 1
    return pd.DataFrame([(a, b, n) for (a, b), n in pairs.items()], columns=["u", "v", "count"])


def sport_profiles(history: pd.DataFrame, user_ids: np.ndarray) -> np.ndarray:
    """Share of each student's requests per sport (what they actually book, not hidden preferences)."""
    sport_cols = [s for s, _, _ in SPORTS]
    counts = (history.groupby(["user_id", "sport_id"]).size().unstack(fill_value=0)
              .reindex(index=user_ids, columns=sport_cols, fill_value=0).to_numpy(float))
    return counts / np.maximum(counts.sum(1, keepdims=True), 1)


class PeerGNN:
    def __init__(self, n_users: int, dim: int = 32, layers: int = 3, beta: float = 0.5, seed: int = 0):
        self.n, self.dim, self.layers, self.beta = n_users, dim, layers, beta
        self.rng = np.random.default_rng(seed)
        self.E0 = self.rng.normal(0, 0.1, (n_users, dim))
        self.S = np.eye(n_users)
        self.profiles = np.zeros((n_users, len(SPORTS)))

    def _propagation(self, edges: np.ndarray) -> np.ndarray:
        """S = mean(I, A_hat, A_hat^2, ..., A_hat^L) with A_hat = D^-1/2 A D^-1/2."""
        A = np.zeros((self.n, self.n))
        A[edges[:, 0], edges[:, 1]] = 1
        A[edges[:, 1], edges[:, 0]] = 1
        d = A.sum(1)
        inv = np.where(d > 0, 1 / np.sqrt(np.maximum(d, 1e-12)), 0)
        A_hat = inv[:, None] * A * inv[None, :]
        S, P = np.eye(self.n), np.eye(self.n)
        for _ in range(self.layers):
            P = P @ A_hat
            S = S + P
        return S / (self.layers + 1)

    def embeddings(self) -> np.ndarray:
        return self.S @ self.E0

    def fit(self, edges: np.ndarray, profiles: np.ndarray, epochs: int = 300, lr: float = 0.05,
            reg: float = 1e-4, negatives: int = 4) -> list:
        self.S = self._propagation(edges)
        norms = np.linalg.norm(profiles, axis=1, keepdims=True)
        self.profiles = profiles / np.maximum(norms, 1e-12)
        both = np.vstack([edges, edges[:, ::-1]])           # undirected: train both directions
        adj = {(a, b) for a, b in both}
        m, v = np.zeros_like(self.E0), np.zeros_like(self.E0)  # Adam optimiser state
        losses = []
        for t in range(1, epochs + 1):
            u = np.repeat(both[:, 0], negatives)
            i = np.repeat(both[:, 1], negatives)
            j = self.rng.integers(self.n, size=len(u))
            keep = np.array([(a, b) not in adj and a != b for a, b in zip(u, j)])
            u, i, j = u[keep], i[keep], j[keep]

            E = self.embeddings()
            x = (E[u] * (E[i] - E[j])).sum(1)
            sig = 1 / (1 + np.exp(-x))
            losses.append(float(-np.log(sig + 1e-12).mean()))
            g = -(1 - sig)[:, None] / len(u)                  # dLoss/dx for each triple
            dE = np.zeros_like(E)
            np.add.at(dE, u, g * (E[i] - E[j]))
            np.add.at(dE, i, g * E[u])
            np.add.at(dE, j, -g * E[u])
            grad = self.S.T @ dE + reg * self.E0               # chain rule back through propagation

            m = 0.9 * m + 0.1 * grad
            v = 0.999 * v + 0.001 * grad ** 2
            self.E0 -= lr * (m / (1 - 0.9 ** t)) / (np.sqrt(v / (1 - 0.999 ** t)) + 1e-8)
        return losses

    def scores(self, beta: float | None = None) -> np.ndarray:
        beta = self.beta if beta is None else beta
        E = self.embeddings()
        E = E / np.maximum(np.linalg.norm(E, axis=1, keepdims=True), 1e-12)
        return E @ E.T + beta * (self.profiles @ self.profiles.T)

    def recommend(self, user_index: int, k: int = 5, exclude: set | None = None) -> list[tuple[int, float]]:
        s = self.scores()[user_index].copy()
        s[user_index] = -np.inf
        for e in exclude or ():
            s[e] = -np.inf
        top = np.argsort(-s)[:k]
        return [(int(t), float(s[t])) for t in top]

    def save(self, path: Path, user_ids: np.ndarray):
        path.parent.mkdir(exist_ok=True)
        np.savez(path, E=self.embeddings(), profiles=self.profiles, beta=self.beta, user_ids=user_ids)


# ---------------------------------------------------------------- evaluation

def split_edges(edges: pd.DataFrame, test_share: float = 0.2, seed: int = 0):
    """Hold out edges for testing, keeping every student connected in the training graph where possible."""
    rng = np.random.default_rng(seed)
    e = edges.sample(frac=1, random_state=seed).reset_index(drop=True)
    degree = pd.concat([e.u, e.v]).value_counts().to_dict()
    test_mask = np.zeros(len(e), bool)
    budget = int(test_share * len(e))
    for k, r in e.iterrows():
        if budget == 0:
            break
        if degree[r.u] > 1 and degree[r.v] > 1 and rng.random() < 0.5:
            test_mask[k] = True
            degree[r.u] -= 1
            degree[r.v] -= 1
            budget -= 1
    return e[~test_mask], e[test_mask]


def ranking_metrics(score_matrix: np.ndarray, train: np.ndarray, test: np.ndarray, k: int = 5) -> dict:
    n = score_matrix.shape[0]
    known = {u: set() for u in range(n)}
    for a, b in train:
        known[a].add(b); known[b].add(a)
    truth = {u: set() for u in range(n)}
    for a, b in test:
        truth[a].add(b); truth[b].add(a)
    hits, recalls, ndcgs = [], [], []
    for u in range(n):
        if not truth[u]:
            continue
        s = score_matrix[u].astype(float).copy()
        s[u] = -np.inf
        for b in known[u]:
            s[b] = -np.inf
        top = np.argsort(-s)[:k]
        rel = [1 if t in truth[u] else 0 for t in top]
        hits.append(float(any(rel)))
        recalls.append(sum(rel) / len(truth[u]))
        dcg = sum(r / np.log2(i + 2) for i, r in enumerate(rel))
        idcg = sum(1 / np.log2(i + 2) for i in range(min(k, len(truth[u]))))
        ndcgs.append(dcg / idcg)
    return {f"hit@{k}": np.mean(hits), f"recall@{k}": np.mean(recalls), f"ndcg@{k}": np.mean(ndcgs)}


def evaluate_all(history: pd.DataFrame, users: pd.DataFrame, k: int = 5, seed: int = 0) -> tuple[pd.DataFrame, list]:
    ids = users.user_id.to_numpy()
    index = {u: i for i, u in enumerate(ids)}
    edges = co_play_edges(history)
    train, test = split_edges(edges, seed=seed)
    tr = np.array([(index[a], index[b]) for a, b in zip(train.u, train.v)])
    te = np.array([(index[a], index[b]) for a, b in zip(test.u, test.v)])
    profiles = sport_profiles(history, ids)
    n = len(ids)
    rng = np.random.default_rng(seed)

    A = np.zeros((n, n)); A[tr[:, 0], tr[:, 1]] = 1; A[tr[:, 1], tr[:, 0]] = 1
    pn = profiles / np.maximum(np.linalg.norm(profiles, axis=1, keepdims=True), 1e-12)
    model = PeerGNN(n, seed=seed)
    losses = model.fit(tr, profiles)

    candidates = {
        "Random": rng.random((n, n)),
        "Most active players": np.tile(A.sum(0), (n, 1)),
        "Same sports only": pn @ pn.T,
        "Common friends": A @ A,
        "GNN only": model.scores(beta=0.0),
        "GNN + sport similarity": model.scores(),
    }
    rows = [{"method": name, **ranking_metrics(s, tr, te, k)} for name, s in candidates.items()]
    return pd.DataFrame(rows), losses


if __name__ == "__main__":
    from booking_env import fcfs_policy, run_policy

    here = Path(__file__).parent
    users = pd.read_csv(here / "data/users.csv")
    req = pd.read_csv(here / "data/requests.csv")
    history = run_policy(req, fcfs_policy, promote_by="arrival")

    results, losses = evaluate_all(history, users)
    print(f"BPR loss: start {losses[0]:.3f} -> end {losses[-1]:.3f}")
    print(results.round(3).to_string(index=False))

    # final model on all edges, for the API
    ids = users.user_id.to_numpy()
    index = {u: i for i, u in enumerate(ids)}
    edges = co_play_edges(history)
    all_e = np.array([(index[a], index[b]) for a, b in zip(edges.u, edges.v)])
    model = PeerGNN(len(ids))
    model.fit(all_e, sport_profiles(history, ids))
    model.save(here / "models/peer_model.npz", ids)
    print("saved models/peer_model.npz")
