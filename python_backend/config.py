import os
from dotenv import load_dotenv

load_dotenv()

NEO4J_URI = os.getenv("NEO4J_URI", "bolt://localhost:7687")
NEO4J_USER = os.getenv("NEO4J_USER", "neo4j")
NEO4J_PASSWORD = os.getenv("NEO4J_PASSWORD", "verifycore-dev-password")

NRS_WEIGHTS = {
    "direct_bad_actor": 0.35,
    "community_defaulters": 0.25,
    "guarantor_centrality": 0.20,
    "shared_fraud_device": 0.15,
    "address_velocity": 0.05,
}

NRS_BANDS = [
    ("CLEAN", 0, 19),
    ("LOW", 20, 39),
    ("MODERATE", 40, 59),
    ("HIGH", 60, 79),
    ("CRITICAL", 80, 100),
]
