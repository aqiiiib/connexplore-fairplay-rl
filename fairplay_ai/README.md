# FairPlay-RL AI service

The machine learning part of FairPlay-RL. It sits next to the ConneXplore
Laravel website and gives it three abilities:

| Module | File | Technique | Used by the website for |
|---|---|---|---|
| Booking decisions | `rl_agent.py`, `booking_env.py` | Tabular Monte Carlo reinforcement learning with a fairness-weighted reward | Confirming or waitlisting each new booking |
| Peer recommendation | `peer_gnn.py` | LightGCN-style graph neural network + sport-preference similarity | "Find Teammates (AI)" page |
| Anomaly detection | `anomaly.py` | Isolation Forest on booking-behaviour features | Admin "AI Insights" page |

`simulator.py` generates the synthetic booking data the models are trained and
tested on, `evaluate.py` produces the results and charts, and `api.py` is the
Flask service the website calls.

## Setup (once)

```
pip install -r requirements.txt
```

## Re-create the data, models and results (optional, already included)

```
python simulator.py     # data/users.csv, data/requests.csv
python rl_agent.py      # models/q_table.json (about 3 minutes)
python anomaly.py       # models/anomaly_scores.csv
python peer_gnn.py      # models/peer_model.npz
python evaluate.py      # results/*.csv, results/*.png, results/summary.json
```

## Run with the website

1. Start the AI service (leave it running):  `python api.py`
2. In another terminal, start Laravel:  `php artisan serve`
3. Waitlisted bookings are confirmed 1 hour before each session by
   `php artisan fairplay:resolve-waitlist` (run `php artisan schedule:work` to
   run it automatically, or add `--all` to resolve everything now for a demo).

If the AI service is not running, the website still works and confirms
bookings first-come-first-served.
