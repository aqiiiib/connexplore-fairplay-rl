"""
Fairness-aware reinforcement learning booking agent.

Tabular Monte Carlo control: the agent sees a small, discretised state for each
booking request and learns the value of ACCEPT vs WAITLIST from the outcomes
the booking environment reports (played, no-show, late cancel, gave up).
The reward combines utilisation (a set that gets played) with a proportional
fairness bonus, so a booking for a student with few recent bookings is worth more.

State (5 features, 108 combinations):
    freq     - student's bookings in the last 4 weeks: 0-1 / 2-4 / 5+
    capacity - share of sets still free: more than half / half or less
    pressure - expected further requests vs free sets: low / medium / high
    lead     - hours until the session: <12 / 12-48 / >48
    noshow   - student's past no-show rate above 25%: no / yes

Run:  python rl_agent.py   ->  trains on fresh simulations, saves models/q_table.json
"""

from __future__ import annotations

import itertools
import json
from pathlib import Path

import numpy as np

from booking_env import ACCEPT, WAITLIST, demand_table, run_policy
from simulator import SimConfig, simulate

MODELS = Path(__file__).parent / "models"
STATES = list(itertools.product(range(3), range(2), range(3), range(3), range(2)))


class QAgent:
    def __init__(self, epsilon: float = 0.2, seed: int = 0):
        self.q = {s: np.zeros(2) for s in STATES}
        self.n = {s: np.zeros(2) for s in STATES}
        self.epsilon = epsilon
        self.rng = np.random.default_rng(seed)

    def act(self, state, req=None) -> int:
        if self.rng.random() < self.epsilon:
            return int(self.rng.integers(2))
        return self.greedy(state)

    def greedy(self, state, req=None) -> int:
        q = self.q[state]
        return ACCEPT if q[ACCEPT] >= q[WAITLIST] else WAITLIST

    def update(self, record):
        """Every-visit Monte Carlo update: Q(s,a) <- running mean of observed session returns."""
        for s, a, g in record:
            self.n[s][a] += 1
            self.q[s][a] += (g - self.q[s][a]) / self.n[s][a]

    def save(self, path: Path):
        path.parent.mkdir(exist_ok=True)
        data = {"states": [list(s) for s in STATES],
                "q": [self.q[s].round(4).tolist() for s in STATES],
                "visits": [self.n[s].astype(int).tolist() for s in STATES]}
        path.write_text(json.dumps(data))

    @classmethod
    def load(cls, path: Path) -> "QAgent":
        data = json.loads(path.read_text())
        agent = cls(epsilon=0.0)
        for s, q, n in zip(data["states"], data["q"], data["visits"]):
            agent.q[tuple(s)] = np.array(q)
            agent.n[tuple(s)] = np.array(n, dtype=float)
        return agent


def train(n_datasets: int = 12, epochs: int = 3, seed_offset: int = 100, verbose: bool = True) -> tuple[QAgent, list]:
    """Train on simulated semesters that the evaluation data (seed 42) never sees."""
    agent = QAgent(epsilon=0.2, seed=1)
    curve = []
    for epoch in range(epochs):
        agent.epsilon = max(0.05, 0.3 * (1 - epoch / max(epochs - 1, 1)))
        for d in range(n_datasets):
            _, req = simulate(SimConfig(seed=seed_offset + d))
            record = []
            res = run_policy(req, agent.act, demand=demand_table(req), seed=seed_offset + d, record=record)
            agent.update(record)
            curve.append({"epoch": epoch, "dataset": d, "mean_reward": float(res.reward.mean())})
            if verbose:
                print(f"epoch {epoch} dataset {d:2d}  eps={agent.epsilon:.2f}  mean reward {res.reward.mean():.3f}")
    agent.epsilon = 0.0
    return agent, curve


if __name__ == "__main__":
    agent, curve = train()
    agent.save(MODELS / "q_table.json")
    (MODELS / "training_curve.json").write_text(json.dumps(curve))
    waitlisted = [s for s in STATES if agent.n[s].sum() > 0 and agent.greedy(s) == WAITLIST]
    print(f"saved. states visited: {sum(agent.n[s].sum() > 0 for s in STATES)}/{len(STATES)}; "
          f"policy waitlists in {len(waitlisted)} of them")
