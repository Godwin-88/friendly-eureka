import networkx as nx
from neo4j import GraphDatabase

def fetch_subgraph(uri, user, password, max_nodes=50000):
    """Projects a filtered subgraph from Neo4j into NetworkX."""
    driver = GraphDatabase.driver(uri, auth=(user, password))
    with driver.session() as session:
        # Fetch relationships and node properties
        result = session.run("""
            MATCH (n)-[r]->(m)
            WHERE n:Person OR n:Phone OR n:Device OR n:Address OR n:Loan
            RETURN n.national_id_token AS src, 
                   m.national_id_token OR m.msisdn_token OR m.fingerprint_token OR m.kplc_meter AS tgt,
                   type(r) AS rel_type
            LIMIT $limit
        """, limit=max_nodes)
        
        G = nx.DiGraph()
        for record in result:
            if record["src"] and record["tgt"]:
                G.add_edge(record["src"], record["tgt"], type=record["rel_type"])
                
    driver.close()
    return G

def run_wcc(G):
    """Equivalent to gds.wcc.stream"""
    return {node: comp for comp, nodes in enumerate(nx.weakly_connected_components(G)) for node in nodes}

def run_louvain(G):
    """Equivalent to gds.louvain.stream"""
    communities = nx.community.louvain_communities(G, seed=42)
    return {node: i for i, comm in enumerate(communities) for node in comm}

def run_pagerank(G):
    """Equivalent to gds.pageRank.stream"""
    return nx.pagerank(G, alpha=0.85)

def run_betweenness(G):
    """Equivalent to gds.betweenness.stream"""
    return nx.betweenness_centrality(G, normalized=True)
