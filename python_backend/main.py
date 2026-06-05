from fastapi import FastAPI, BackgroundTasks, HTTPException, UploadFile, File, Form
from pydantic import BaseModel
import os
import requests
from typing import Dict, Any

# Import from local modules
from config import NEO4J_URI, NEO4J_USER, NEO4J_PASSWORD, NRS_WEIGHTS, NRS_BANDS
from algorithms import fetch_subgraph, run_wcc, run_louvain, run_pagerank, run_betweenness
from pipeline import StatementPipeline
from neo4j import GraphDatabase

app = FastAPI(title="VerifyCore Unified Python Backend")
STATEMENT_PIPELINE = StatementPipeline()

# --- Graph Engine Models & Routes ---
class NRSScoreRequest(BaseModel):
    applicant_token: str

@app.post("/v1/nrs/compute")
def compute_nrs(req: NRSScoreRequest):
    try:
        G = fetch_subgraph(NEO4J_URI, NEO4J_USER, NEO4J_PASSWORD)
        
        # Algorithms
        wcc = run_wcc(G)
        louvain = run_louvain(G)
        pr = run_pagerank(G)
        bet = run_betweenness(G)
        
        applicant = req.applicant_token
        if applicant not in G:
            return {"nrs": 0, "band": "CLEAN", "components": {}}
            
        community_defaulters = 0.25 
        centrality = min(bet.get(applicant, 0) * 1000, 1.0) * 20
        nrs = int((community_defaulters * 25) + (centrality))
        band = next((b[0] for b in NRS_BANDS if b[1] <= nrs <= b[2]), "CLEAN")
        
        return {"nrs": nrs, "band": band, "components": {"community_risk": community_defaulters, "centrality": centrality}}
    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))

@app.post("/v1/graph/precompute")
def nightly_precompute():
    G = fetch_subgraph(NEO4J_URI, NEO4J_USER, NEO4J_PASSWORD)
    louvain = run_louvain(G)
    pr = run_pagerank(G)
    
    driver = GraphDatabase.driver(NEO4J_URI, auth=(NEO4J_USER, NEO4J_PASSWORD))
    with driver.session() as session:
        for node, score in pr.items():
            session.run("""
                MATCH (n:Person {national_id_token: $token})
                SET n.page_rank_score = $score, n.louvain_community = $comm
            """, token=node, score=score, comm=louvain.get(node, -1))
    driver.close()
    return {"status": "success", "nodes_updated": len(pr)}

# --- Statement Processing Models & Routes ---
class ProcessingRequest(BaseModel):
    job_id: str
    file_path: str
    type: str
    webhook_url: str

@app.post("/v1/statement/process")
async def process_statement(req: ProcessingRequest, background_tasks: BackgroundTasks):
    if not os.path.exists(req.file_path):
        raise HTTPException(status_code=404, detail="File not found")
        
    background_tasks.add_task(run_statement_processing, req)
    return {"status": "accepted", "job_id": req.job_id}

def run_statement_processing(req: ProcessingRequest):
    try:
        result = STATEMENT_PIPELINE.execute(req.file_path, req.type)
        requests.post(req.webhook_url, json={"job_id": req.job_id, "status": "completed", "result": result}, timeout=5)
    except Exception as e:
        requests.post(req.webhook_url, json={"job_id": req.job_id, "status": "failed", "error": str(e)}, timeout=5)
