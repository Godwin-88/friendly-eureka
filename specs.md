| **KYC/AML API PLATFORM**<br><br>Product Specification Document<br><br>Including Graph Intelligence & Neo4j Knowledge Graph Architecture<br><br>**Kenya & East Africa** |
| ---------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Version 2.0 \| June 2025 \| CONFIDENTIAL                                                                                                                               |

# **1\. Executive Summary**

This document specifies the requirements, architecture, and capabilities of a proprietary KYC (Know Your Customer) / AML (Anti-Money Laundering) API Platform designed to be embedded into Loan Management Systems (LMS) and SACCO Management Systems operating in Kenya and the wider East African market.

The platform addresses a critical gap in the financial services sector: the absence of an integrated, real-time identity verification and compliance engine that works natively within existing lending and savings management workflows - without requiring lenders to query multiple third-party portals individually.

Version 2.0 of this specification introduces the Graph Intelligence Layer - a Neo4j knowledge graph that enriches every verification result with network-level fraud signals, enabling the platform to detect coordinated fraud rings, guarantor recycling schemes, and synthetic identity clusters that individual API checks cannot see.

| **Key Value Proposition**                                                                 |
| ----------------------------------------------------------------------------------------- |
| • Reduce loan officer TAT from 2-3 hours of manual checks to under 3 minutes              |
| • Single API integration replaces 10+ separate verification touchpoints                   |
| • Graph intelligence layer surfaces network-level fraud invisible to single-record checks |
| • Native plug-in for LMS and SACCO platforms - no portal switching required               |
| • Kenya Data Protection Act compliant with consent-driven data access                     |
| • Modular design: pay only for the verification services you need                         |

# **2\. Problem Statement**

## **2.1 The Lender's Pain Points**

Financial institutions in Kenya and East Africa operating LMS or SACCO management platforms face compounding compliance and operational challenges:

| **Problem Area**               | **Current Impact**                                                                                                                                            |
| ------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Slow TATs                      | Loan officers spend 2-3 hours per application manually querying IPRS, CRBs, and KRA portals in separate browser tabs. Applications back up.                   |
| Fraud & Statement Manipulation | 1 in 8 financial statements submitted is fraudulent or manipulated. Manual review cannot reliably detect these.                                               |
| High NPLs                      | NPL rates run 17-20% for many MFIs and SACCOs. Poor upfront KYC and affordability screening is a primary driver.                                              |
| AML Exposure                   | Institutions lack automated PEP and sanction screening, creating regulatory risk under CBK AML guidelines.                                                    |
| Networked Fraud Rings          | Individual KYC checks miss coordinated fraud - rings of applicants sharing phones, devices, guarantors, and addresses across multiple lenders simultaneously. |
| Fragmented Compliance Tooling  | KYC tools are either standalone portals or expensive enterprise platforms. Neither integrates cleanly with Kenyan LMS or SACCO software.                      |

## **2.2 Market Opportunity**

- Over 200 microfinance institutions, 9 microfinance banks, and 4,000+ registered SACCOs are active in Kenya
- Most run proprietary or packaged LMS/SACCO software with no embedded compliance API layer
- CBK's Prudential Guidelines and Kenya's AML/CFT legislation increasingly require documented KYC procedures
- Mobile money penetration exceeds 90%, making M-Pesa transaction data a viable alternative credit indicator
- The East African region presents an expansion corridor with similar regulatory trajectories

# **3\. Platform Overview**

## **3.1 Platform Name & Positioning**

The platform (working name: VerifyCore API) is a RESTful API aggregation and orchestration layer that sits between a financial institution's LMS or SACCO system and a curated set of identity, compliance, and credit data providers. A graph intelligence layer sits behind the connector layer, continuously enriching individual verification results with cross-institution network signals.

| **Platform Positioning**                                                             |
| ------------------------------------------------------------------------------------ |
| Target Buyers: Banks, MFIs, MFBs, SACCOs, Digital Lenders, BNPL providers            |
| Deployment: Cloud-hosted SaaS API + Neo4j Aura Enterprise (graph layer)              |
| Regions: Kenya (primary), Uganda, Tanzania, Rwanda, Ethiopia (Year 2)                |
| Compliance: Kenya Data Protection Act 2019, CBK AML Guidelines, FATF Recommendations |
| Pricing Model: Per-query pricing + monthly platform access fee + graph tier add-on   |

## **3.2 Integration Architecture**

**Primary Integration Modes**

- REST API: JSON-over-HTTPS with OAuth 2.0 bearer token authentication
- Webhooks: Async callbacks for long-running verification jobs (e.g., CRB reports, graph traversals)
- LMS SDK: Pre-built connectors for common Kenyan LMS platforms
- SACCO SDK: Plug-in module compatible with common SACCO management systems
- White-label portal: Browser-based dashboard for manual queries by loan officers

**System Layers**

The platform operates across four distinct layers: (1) the Connector Layer that queries external APIs in parallel; (2) the Entity Resolution Layer that deduplicates and normalises response data before graph ingestion; (3) the Graph Intelligence Layer powered by Neo4j that runs network algorithms against accumulated relationship data; and (4) the Scoring & Response Layer that assembles individual and network risk signals into a unified JSON payload returned to the LMS.

# **4\. Capability Modules**

The platform is organized into five connector capability domains plus the Graph Intelligence Layer (Section 6). Each connector module can be licensed and consumed independently.

## **4.1 Identity Verification Module**

| **Service**              | **SLA Target** | **Description & Output**                                                                                                                                  |
| ------------------------ | -------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------- |
| IPRS Check (ID/Passport) | < 5 sec        | Validates national ID or passport number against the Integrated Population Registration System. Returns full name, DOB, gender, ID series, issuance date. |
| IPRS with Photo Match    | < 8 sec        | IPRS check plus facial biometric comparison between the government ID photo and a live selfie. Returns match: true/false with confidence score (0-100%).  |
| Alien ID Check           | < 5 sec        | Verifies foreign national identification against DRS records. Returns name, nationality, permit class, expiry.                                            |
| Passport Check           | < 5 sec        | Validates Kenyan passport details including issue/expiry dates and holder identity.                                                                       |
| Driver's License Check   | < 6 sec        | Validates driving licence via NTSA TIMS. Returns holder details, licence class, expiry, and endorsements.                                                 |
| PSV License Check        | < 6 sec        | Validates public service vehicle licence status for transport sector borrowers.                                                                           |

## **4.2 AML & Sanctions Screening Module**

| **Service**             | **SLA Target** | **Description & Output**                                                                                                                                          |
| ----------------------- | -------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| PEP Screening           | < 4 sec        | Screens applicant name and ID against Politically Exposed Persons databases (local and international). Returns match status, PEP category, and relationship tier. |
| Sanction List Check     | < 4 sec        | Screens against UN Security Council, OFAC, EU, and Kenya-specific sanction lists. Returns match type, list source, and listing date.                              |
| AML Risk Score          | < 6 sec        | Composite behavioural risk score (0-100) derived from transaction pattern analysis, geographic exposure, and adverse media signals.                               |
| Adverse Media Screening | < 10 sec       | NLP-driven scan of Kenyan and East African news sources for applicant name mentions linked to fraud, crime, or financial misconduct.                              |
| Ongoing Monitoring Flag | Async          | Registers an applicant for continuous monitoring post-disbursement. Triggers a webhook alert if the borrower subsequently appears on a sanction or PEP list.      |

## **4.3 Credit Bureau & Phone Verification Module**

| **Service**                   | **SLA Target** | **Description & Output**                                                                                                                           |
| ----------------------------- | -------------- | -------------------------------------------------------------------------------------------------------------------------------------------------- |
| CRB Check - Metropol          | < 8 sec        | Full credit report from Metropol CRB: credit score, active credit facilities, NPL history, days past due, and credit limit utilization.            |
| CRB Check - CreditInfo        | < 8 sec        | Full credit report from CreditInfo Kenya. Dual-bureau query option available.                                                                      |
| CRB Listing Check (Blacklist) | < 5 sec        | Quick check: is the applicant currently listed as a defaulter? Returns: listed/not listed, date listed, listing institution.                       |
| SIM Swap Detection            | < 4 sec        | Queries Safaricom to determine whether the applicant's registered M-Pesa number has been swapped in the past 30/60/90 days. Critical fraud signal. |
| M-Pesa KYC (Hakikisha)        | < 5 sec        | Validates that a phone number is registered to the person named by the applicant. Returns: name match, registration status.                        |
| Phone Number Unmasking        | < 6 sec        | Resolves a masked or partially-known phone number to a full registered number, subject to consent.                                                 |

## **4.4 Business & Asset Verification Module**

| **Service**                          | **SLA Target** | **Description & Output**                                                                                                                        |
| ------------------------------------ | -------------- | ----------------------------------------------------------------------------------------------------------------------------------------------- |
| Business Registration (BRS/eCitizen) | < 8 sec        | Verifies company registration via Business Registration Service. Returns company name, directors, registration date, status, and business type. |
| KRA PIN Validation                   | < 5 sec        | Validates that a KRA PIN is valid and belongs to the stated individual or company.                                                              |
| KRA Tax Compliance Certificate       | < 8 sec        | Checks whether a borrower or business holds a current, valid Tax Compliance Certificate.                                                        |
| NTSA Logbook Verification            | < 6 sec        | Validates vehicle ownership via NTSA TIMS. Returns registered owner, chassis/engine number, insurance status.                                   |
| DiMVIC Insurance Check               | < 6 sec        | Validates motor vehicle insurance policy status and coverage class. Returns insurer, policy number, validity dates.                             |
| KPLC Meter Location Check            | < 5 sec        | Uses KPLC prepaid meter number to verify a physical address.                                                                                    |
| Geolocation Verification             | < 3 sec        | Validates device location at point of loan application against stated borrower address.                                                         |

## **4.5 Financial Statement Analysis Module**

| **Service**                      | **SLA Target** | **Description & Output**                                                                                                                                              |
| -------------------------------- | -------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| M-Pesa Statement Analysis        | < 90 sec       | Ingests PDF M-Pesa statement. Returns monthly inflow/outflow breakdown, loan repayment activity, betting behaviour, and a derived credit score (0-900).               |
| Bank Statement Analysis          | < 90 sec       | Processes PDF bank statements from major Kenyan banks. Supports 20+ bank statement formats.                                                                           |
| Till/Paybill Statement Analysis  | < 90 sec       | Analyses business till or paybill transaction history to derive SME revenue patterns and business health indicators.                                                  |
| Combined Statement Analysis      | < 120 sec      | Processes multiple statement types simultaneously and produces a unified affordability report with cross-statement consistency checks.                                |
| Scanned Statement OCR Processing | < 150 sec      | Extracts data from scanned statements using OCR. Includes tamper/fraud detection.                                                                                     |
| Fraud Detection on Statements    | < 90 sec       | Analyses statement metadata and transaction patterns to detect fraudulently edited statements. Returns: authentic/suspicious/likely_fraudulent with confidence score. |

# **5\. LMS & SACCO Integration Specification**

## **5.1 Integration Philosophy**

The platform is designed to plug into an existing LMS or SACCO management system without requiring the host system to be rebuilt. Integration is achieved via a single API endpoint, a standardized response schema, lightweight SDKs, and a webhook-based event system for async results.

## **5.2 Core API Endpoints**

| **Method** | **Endpoint**                        | **Purpose**                                                                                      |
| ---------- | ----------------------------------- | ------------------------------------------------------------------------------------------------ |
| POST       | /v1/verify                          | Submit a verification request. Body includes applicant data and an array of module codes to run. |
| GET        | /v1/verify/{id}                     | Retrieve the result of a previously submitted verification request by request ID.                |
| POST       | /v1/statement/upload                | Upload a financial statement (PDF) for analysis. Returns a job ID.                               |
| GET        | /v1/statement/{jobId}               | Retrieve completed statement analysis results.                                                   |
| POST       | /v1/aml/screen                      | Run AML/PEP screening for one or more subjects.                                                  |
| POST       | /v1/aml/monitor                     | Register a borrower for ongoing AML monitoring post-disbursement.                                |
| GET        | /v1/graph/score/{applicantId}       | Retrieve the network risk score from the graph intelligence layer for an applicant.              |
| GET        | /v1/graph/connections/{applicantId} | Return the subgraph of flagged connections within N hops of an applicant.                        |
| GET        | /v1/audit/log                       | Retrieve the verification audit log for a specific borrower or date range.                       |
| GET        | /v1/account/usage                   | Retrieve query consumption and billing data for the current billing period.                      |

## **5.3 Authentication & Security**

- OAuth 2.0 client credentials flow for machine-to-machine API access
- API keys rotatable via the management portal without downtime
- All API traffic encrypted in transit via TLS 1.3 minimum
- Data at rest encrypted using AES-256
- IP allowlisting available for institutional clients
- All PII stripped from server logs; logs retained for 90 days in encrypted form

## **5.4 SACCO-Specific Requirements**

| **SACCO Requirement**      | **Platform Response**                                                                                                |
| -------------------------- | -------------------------------------------------------------------------------------------------------------------- |
| Member KYC on registration | Trigger full identity verification (IPRS + PEP) at member onboarding, not just at loan application                   |
| Guarantor verification     | Support KYC checks on guarantors in addition to the primary borrower - batch up to 5 guarantors per loan             |
| Annual KYC refresh         | Scheduled re-verification of member records; configurable trigger (annually or on threshold events)                  |
| Dividend payment AML       | Screen member lists before dividend disbursement to prevent payment to sanctioned/deceased members                   |
| SASRA reporting            | Generate pre-formatted compliance reports for SASRA submission including KYC completion rates and AML screening logs |

# **6\. Graph Intelligence Layer - Neo4j Knowledge Graph**

The Graph Intelligence Layer is the platform's most distinctive capability. While individual connector API calls verify one record at a time, the graph layer builds a continuously growing map of relationships between every entity that has ever passed through the platform - across all participating institutions. This map makes networked fraud patterns visible that are completely invisible to single-record checks.

| **Why a graph database?**                                                                                    |
| ------------------------------------------------------------------------------------------------------------ |
| Fraud in East African lending is almost never isolated. It is coordinated: rings of applicants share phones, |
| devices, guarantors, addresses, and employers across multiple lenders simultaneously. A single borrower      |
| with a clean IPRS record can be two hops from a confirmed fraud ring. Neo4j's native graph storage and       |
| traversal engine finds these connections in milliseconds - something a relational database cannot do at      |
| the required speed or depth.                                                                                 |

## **6.1 Knowledge Graph Data Model**

The graph is composed of node types (entities) and relationship types (edges). Every connector API response writes to or updates nodes in the graph. The following table defines the full data model:

| **Node Label** | **Key Properties**                                              | **Outgoing Relationships**                                                                              |
| -------------- | --------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------- |
| **Person**     | national_id, name, dob, gender, iprs_verified, risk_band        | USES → Phone LIVES_AT → Address ON → Device DIRECTOR_OF → Business APPLIED_FOR → Loan GUARANTEES → Loan |
| **Phone**      | msisdn, carrier, sim_swap_date, kyc_verified, last_seen         | REGISTERED_TO → Person                                                                                  |
| **Device**     | fingerprint, os, model, ip_hash, last_seen                      | USED_BY → Person                                                                                        |
| **Address**    | kplc_meter, geo_lat, geo_lng, county, sub_county, verified      | SHARED_BY → \[Person\]                                                                                  |
| **Business**   | reg_number, name, status, kra_pin, directors_count              | EMPLOYS → Person GUARANTEED_BY → Person                                                                 |
| **Loan**       | loan_id, institution_id, amount, status, npl_flag, disbursed_at | HELD_BY → Person GUARANTEED_BY → Person                                                                 |
| **Sanction**   | list_name, entry_date, category, source                         | MATCHES → Person                                                                                        |
| **FraudRing**  | ring_id, confirmed_at, member_count, pattern_type               | CONTAINS → Person                                                                                       |

## **6.2 Graph Ingest Pipeline**

**Entity Resolution Before Ingestion**

Raw connector responses must be deduplicated and normalised before graph ingestion to prevent phantom nodes. The entity resolution step:

- Canonicalises phone numbers to E.164 format (+254XXXXXXXXX)
- Standardises national ID numbers (strips leading zeros, validates check digit)
- Computes a stable device fingerprint hash from carrier-provided IMSI and device metadata
- Resolves address strings to geo-coordinates via KPLC meter lookup, then snaps to a 100m grid cell to merge nearby addresses
- Checks for an existing node before creating a new one - merges properties if found, creates if not (MERGE semantics in Cypher)

**Write Pattern**

On every successful connector response, the ingest service writes to Neo4j using Cypher MERGE statements to guarantee idempotency. Example - writing a verified person-phone relationship:

| MERGE (p:Person {national_id: })                     |
| ---------------------------------------------------- |
| ON CREATE SET p.name = , p.dob = ,                   |
| p.iprs_verified = true, p.created_at = timestamp()   |
| ON MATCH SET p.name = , p.iprs_verified = true,      |
| p.updated_at = timestamp()                           |
| MERGE (ph:Phone {msisdn: })                          |
| ON CREATE SET ph.carrier = , ph.kyc_verified = true, |
| ph.created_at = timestamp()                          |
| MERGE (p)-\[r:USES\]->(ph)                           |
| ON CREATE SET r.first_seen = timestamp()             |
| ON MATCH SET r.last_seen = timestamp()               |

## **6.3 Graph Algorithms (GDS Library)**

The platform uses the Neo4j Graph Data Science (GDS) library to run the following algorithms on demand at query time, and as scheduled background jobs for portfolio-level screening.

| **Algorithm**               | **GDS Procedure**           | **Fraud Signal Detected**                                                                                                                          |
| --------------------------- | --------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------- |
| Weakly Connected Components | gds.wcc.stream              | Identifies clusters of mutually connected entities. A new applicant inside a cluster of confirmed defaulters is a fraud ring signal.               |
| Louvain Community Detection | gds.louvain.stream          | Finds densely-connected communities. Unusually tight communities of loan applicants from different institutions indicate coordinated fraud.        |
| Betweenness Centrality      | gds.betweenness.stream      | Identifies bridge nodes (e.g., a guarantor used by many applicants). High betweenness on a Person node flags guarantor recycling.                  |
| PageRank                    | gds.pageRank.stream         | Ranks nodes by importance of connections. A person highly ranked because they connect to many NPL nodes is a strong default risk signal.           |
| Shortest Path (Dijkstra)    | gds.shortestPath.dijkstra   | Measures hop-distance from applicant to nearest confirmed bad actor (sanctioned, convicted, NPL). Returns hop count and path.                      |
| Node Similarity             | gds.nodeSimilarity.stream   | Finds persons who share similar sets of connections (same phone, device, address combos) - detects synthetic identity clusters.                    |
| Label Propagation           | gds.labelPropagation.stream | Propagates fraud labels through the graph. If a confirmed fraudster's close neighbours share the same community label, they inherit elevated risk. |

## **6.4 Network Risk Score**

The output of the graph layer is a normalised Network Risk Score (NRS) on a scale of 0-100, assembled from the weighted outputs of the algorithms above. This score is returned alongside the individual API verification results in a unified JSON payload.

| **Signal Component**                     | **Weight** | **Scoring Logic**                                                                   |
| ---------------------------------------- | ---------- | ----------------------------------------------------------------------------------- |
| Direct connection to confirmed bad actor | 35%        | Shortest path ≤ 1 hop to a sanctioned, NPL, or fraud-confirmed node scores maximum. |
| Community membership with defaulters     | 25%        | Louvain/WCC community contains ≥30% NPL or fraud nodes.                             |
| Guarantor centrality flag                | 20%        | Betweenness centrality of guarantor node exceeds threshold (guarantees ≥10 loans).  |
| Device/phone shared with known fraudster | 15%        | Phone or device node is also USED_BY a Person with a fraud_confirmed flag.          |
| Address velocity (applications count)    | 5%         | Address node linked to ≥5 loan applications in 90 days across institutions.         |

**Network Risk Score Bands**

| **NRS Range** | **Band** | **Recommended LMS Action**                                                                                    |
| ------------- | -------- | ------------------------------------------------------------------------------------------------------------- |
| 0 - 19        | CLEAN    | No graph-level risk signals. Proceed with standard individual scoring.                                        |
| 20 - 39       | LOW      | Weak indirect connections. Flag for loan officer awareness; no block.                                         |
| 40 - 59       | MODERATE | Connections to high-risk nodes detected. Require Enhanced Due Diligence before approval.                      |
| 60 - 79       | HIGH     | Strong links to fraud community or guarantor recycling. Escalate to compliance team.                          |
| 80 - 100      | CRITICAL | Direct connection to confirmed fraud ring or sanctioned entity. Automatically decline and log for STR review. |

## **6.5 Sample Cypher Queries**

**Query 1: Detect guarantor recycling**

Returns all guarantors connected to more than 8 active loans across any institution:

| MATCH (g:Person)-\[:GUARANTEES\]->(l:Loan)  |
| ------------------------------------------- |
| WHERE l.status IN \['active', 'disbursed'\] |
| WITH g, COUNT(l) AS loan_count              |
| WHERE loan_count >= 8                       |
| RETURN g.name AS guarantor,                 |
| g.national_id AS national_id,               |
| loan_count                                  |
| ORDER BY loan_count DESC                    |
| LIMIT 20                                    |

**Query 2: Find fraud ring membership within 2 hops**

Given a new applicant's national ID, find all confirmed fraud ring nodes reachable within 2 hops:

| MATCH path = (p:Person {national_id: })                            |
| ------------------------------------------------------------------ |
| \-\[\*1..2\]-(bad)                                                 |
| WHERE bad:FraudRing OR (bad:Person AND bad.fraud_confirmed = true) |
| OR (bad:Sanction)                                                  |
| RETURN path,                                                       |
| length(path) AS hops,                                              |
| labels(bad) AS bad_node_type,                                      |
| bad.national_id AS bad_actor_id                                    |
| LIMIT 50                                                           |

**Query 3: Address velocity check**

Identify addresses used by more than 4 applicants in the last 90 days across the consortium:

| MATCH (a:Address)&lt;-\[:LIVES_AT\]-(p:Person)-\[:APPLIED_FOR\]-&gt;(l:Loan) |
| ---------------------------------------------------------------------------- |
| WHERE l.applied_at > (timestamp() - 7776000000)                              |
| WITH a, COUNT(DISTINCT p) AS applicant_count,                                |
| COLLECT(DISTINCT p.name)\[0..5\] AS sample_names                             |
| WHERE applicant_count > 4                                                    |
| RETURN a.kplc_meter AS meter_number,                                         |
| a.county AS county,                                                          |
| applicant_count,                                                             |
| sample_names                                                                 |
| ORDER BY applicant_count DESC                                                |

## **6.6 Consortium Data Sharing Framework**

The graph layer derives its power from data contributed by multiple institutions. This cross-institution data sharing requires a carefully designed legal and technical framework to comply with the Kenya Data Protection Act 2019.

**The Consortium Model**

Each participating institution signs a Consortium Data Sharing Agreement (CDSA) that governs what is contributed to the shared graph and what can be queried from it. The key principle is that PII stays siloed; only relationship topology is shared.

| **What is shared vs. what stays private**                                              |
| -------------------------------------------------------------------------------------- |
| SHARED (written to consortium graph):                                                  |
| • Hashed/tokenised identifiers: SHA-256 of national_id, MSISDN, device fingerprint     |
| • Relationship type and timestamp: e.g., \[USES\] between Person token and Phone token |
| • Loan outcome flags: NPL (true/false), fraud_confirmed (true/false)                   |
| • Community risk labels propagated by algorithms                                       |
|                                                                                        |
| PRIVATE (stays in institution's own data store):                                       |
| • Full name, date of birth, gender                                                     |
| • Loan amount, interest rate, repayment schedule                                       |
| • Statement analysis content                                                           |
| • Any field not explicitly listed in the CDSA                                          |

**Tokenisation Layer**

Before any entity is written to the shared graph, its PII identifiers are replaced with deterministic tokens using HMAC-SHA256 with a per-institution secret key combined with a platform-level salt. This means:

- Two institutions that see the same national ID will produce the same token - so the graph can detect that the same person borrowed from both, without either institution exposing raw ID numbers to the other
- The platform operator cannot reverse a token back to a raw ID without the institution's secret key
- If an institution leaves the consortium, their secret key is rotated and historical tokens become unlinkable

**Consent Requirements**

Contribution of any borrower's data to the consortium graph requires explicit, purpose-specific consent captured in the institution's loan application form. The consent disclosure must state:

- That the institution participates in a fraud prevention data sharing consortium
- That hashed (non-reversible) identifiers and relationship data may be contributed to a shared fraud detection system
- That no raw personal data (name, ID number, loan amounts) is shared with other institutions
- The borrower's right to withdraw consent (which removes their tokenised data from the graph within 30 days)

**Governance Structure**

| **Governance Element** | **Detail**                                                                                                                                  |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------------------------- |
| Consortium Operator    | VerifyCore platform operator acts as Data Processor for the shared graph. Each institution remains Data Controller for its own member data. |
| Data Sharing Agreement | CDSA reviewed by each institution's legal counsel before onboarding. Template provided; amendments negotiable.                              |
| ODPC Registration      | Platform registered as Data Processor with the Office of the Data Protection Commissioner. Certificate shared with all consortium members.  |
| Audit Rights           | Each institution can request a log of all queries made against their contributed tokens in the past 12 months.                              |
| Breach Notification    | In the event of a graph data breach, all consortium members notified within 72 hours per KDPA requirements.                                 |
| Withdrawal             | An institution may withdraw from the consortium with 90 days' notice. Their contributed tokens are purged within 30 days of exit.           |

## **6.7 Graph Layer Technical Architecture**

**Infrastructure**

- Graph database: Neo4j Aura Enterprise (managed cloud, Kenya region via AWS af-south-1 for data residency)
- GDS Library: Neo4j Graph Data Science 2.x, deployed on the Aura cluster
- Ingest service: Python microservice using the neo4j-driver library, deployed on Kubernetes
- Query service: GraphQL API layer (Apollo Server) translating LMS requests to Cypher
- Scheduled jobs: Apache Airflow DAGs running community detection and PageRank nightly on the full graph

**Performance Targets**

| **Operation**                    | **Target SLA** | **Notes**                                                 |
| -------------------------------- | -------------- | --------------------------------------------------------- |
| 2-hop fraud ring traversal       | < 200ms        | Single applicant query; graph index on national_id token  |
| Network Risk Score computation   | < 500ms        | Combines 3 GDS procedures on projected subgraph           |
| Entity ingest (per application)  | Async < 2 sec  | Written after synchronous connector checks complete       |
| Nightly community detection      | < 30 min       | Full graph Louvain run; results cached as node properties |
| Graph node count (Year 1 target) | 5M nodes       | ~21M edges; well within Aura Enterprise capacity          |

# **7\. Compliance & Data Governance**

## **7.1 Kenya Data Protection Act 2019 Compliance**

All data processing activities must be designed around the requirements of the Kenya Data Protection Act 2019 (KDPA) and the Office of the Data Protection Commissioner (ODPC) guidelines. The platform must:

- Operate as a registered Data Processor on behalf of the lending institution (Data Controller)
- Require explicit, informed borrower consent before any personal data is submitted for verification
- Support a borrower's right to access: provide an endpoint for institutions to retrieve all verification data held on a specific subject
- Support data erasure requests: permanently delete all PII and graph tokens linked to a borrower within 30 days of a valid erasure request
- Maintain a data processing register accessible to the ODPC on request
- For the consortium graph specifically, follow the tokenisation and consent framework detailed in Section 6.6

## **7.2 CBK AML/CFT Compliance**

- Platform outputs must map to CBK's Customer Due Diligence (CDD) requirements under the Prudential Guideline CBK/PG/19
- Enhanced Due Diligence (EDD) workflow: automatically escalate all HIGH and CRITICAL AML risk scores (including NRS ≥ 60) to a human review queue within the LMS
- STR generation support: provide a pre-populated Suspicious Transaction Report template formatted for CBK submission
- Record-keeping: all KYC and AML records retained for minimum 7 years per CBK requirements, with tamper-evident audit trail

## **7.3 Data Residency**

| **Data Residency Policy**                                                                                  |
| ---------------------------------------------------------------------------------------------------------- |
| All personal data of Kenyan nationals must be stored and processed on servers physically located in Kenya. |
| The Neo4j Aura Enterprise graph cluster must be deployed in the AWS af-south-1 (Cape Town) region or       |
| equivalent Kenya-domiciled infrastructure when available. Tokenised (non-PII) graph data may reside in     |
| af-south-1 as an interim measure pending Kenya-region cloud availability, subject to a Transfer Impact     |
| Assessment under KDPA Section 48.                                                                          |

# **8\. Non-Functional Requirements**

| **Category**             | **Target**              | **Notes**                                                                                     |
| ------------------------ | ----------------------- | --------------------------------------------------------------------------------------------- |
| API Availability (SLA)   | 99.5% uptime            | Measured monthly excluding scheduled maintenance windows                                      |
| Synchronous Response SLA | < 30 seconds P95        | For all synchronous connector modules. P99 < 60 seconds.                                      |
| Graph Traversal SLA      | < 500ms P95             | 2-hop NRS query. P99 < 1 second.                                                              |
| Async Job Completion     | < 3 minutes             | For statement analysis jobs. Webhook callback triggered on completion.                        |
| Throughput               | 500 concurrent requests | Burst capacity with auto-scaling to 2,000 for enterprise tier                                 |
| Data Retention           | 7 years (regulatory)    | Verification results retained 7 years; raw statement files deleted after 90 days              |
| Graph Data Retention     | Indefinite (aggregated) | Tokenised graph nodes retained indefinitely for network analysis; erasure on request per KDPA |
| Disaster Recovery RTO    | < 4 hours               | Recovery Time Objective from declared disaster to restored service                            |
| Disaster Recovery RPO    | < 1 hour                | Recovery Point Objective - maximum data loss window acceptable                                |
| Audit Log Immutability   | Append-only logs        | Verification event logs are cryptographically signed and cannot be modified                   |

# **9\. Indicative Pricing & Commercial Structure**

## **9.1 Platform Access Tiers**

| **Tier**     | **Monthly Fee** | **Included Queries**       | **Best For**                                             |
| ------------ | --------------- | -------------------------- | -------------------------------------------------------- |
| Starter      | KES 15,000      | 500 queries/month          | Small SACCOs, community lenders (<1,000 members)         |
| Growth       | KES 45,000      | 2,500 queries/month        | Mid-size MFIs, SACCOs with 1,000-10,000 members          |
| Professional | KES 120,000     | 10,000 queries/month       | Large MFIs, MFBs, digital lenders                        |
| Enterprise   | Custom          | Unlimited / volume pricing | Banks, large SACCO federations, multi-country deployment |

## **9.2 Graph Intelligence Add-On Pricing**

The Graph Intelligence Layer is available as an add-on to any platform tier. Pricing reflects both the graph query and the institutional contribution to the consortium:

| **Graph Service**                         | **Rate (KES)**          | **Notes**                                                                               |
| ----------------------------------------- | ----------------------- | --------------------------------------------------------------------------------------- |
| Network Risk Score (per application)      | 80 standard / 55 volume | Returned alongside connector results. Includes 2-hop traversal and NRS.                 |
| Connection subgraph export (per query)    | 150                     | Returns the flagged node/edge subgraph for investigator review.                         |
| Consortium membership fee (monthly)       | KES 8,000               | Covers CDSA administration, token ingestion, and audit log access.                      |
| Portfolio screening (per 1,000 borrowers) | KES 2,500               | Batch NRS run against existing loan book. Useful for NPL early warning.                 |
| Fraud ring alert (webhook, per event)     | KES 200                 | Triggered when a previously clean borrower's NRS crosses a threshold post-disbursement. |

## **9.3 Per-Query Pricing (Connector APIs)**

| **Module**                                 | **Standard Rate (KES)** | **Volume Rate (>5k/mo)** |
| ------------------------------------------ | ----------------------- | ------------------------ |
| IPRS Check (without photo)                 | 25                      | 18                       |
| IPRS + Face Match                          | 75                      | 55                       |
| CRB Check (single bureau)                  | 120                     | 90                       |
| CRB Listing Check only                     | 45                      | 35                       |
| PEP / Sanction Screening                   | 35                      | 25                       |
| SIM Swap Check                             | 20                      | 15                       |
| M-Pesa KYC (Hakikisha)                     | 15                      | 10                       |
| KRA PIN Check                              | 20                      | 15                       |
| Business Registration (BRS)                | 40                      | 30                       |
| NTSA Logbook Verification                  | 50                      | 38                       |
| Statement Analysis (per statement)         | 350                     | 250                      |
| Combined Statement Analysis                | 500                     | 380                      |
| AML Ongoing Monitoring (per borrower/year) | 150                     | 110                      |

# **10\. Delivery Roadmap**

| **Phase**        | **Timeline** | **Scope**                                                                                                                                                         |
| ---------------- | ------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Phase 1          | Months 1-3   | Core identity APIs live: IPRS, Face Match, M-Pesa KYC, SIM Swap, KRA PIN. Basic LMS REST integration. Management dashboard.                                       |
| Phase 2          | Months 4-6   | CRB integrations (Metropol + CreditInfo). PEP/Sanction screening. Business Registration and NTSA. SACCO SDK release. KDPA compliance certification.               |
| Phase 3          | Months 7-9   | Statement analysis engine (M-Pesa + Bank). Fraud detection on statements. Ongoing AML monitoring. SASRA reporting module.                                         |
| Phase 4          | Months 10-12 | Graph Intelligence Layer launch: Neo4j cluster, entity resolution, ingest pipeline, NRS scoring. Consortium CDSA framework. First 5 consortium members onboarded. |
| Phase 5          | Months 13-18 | Combined statement analysis. White-label portal. Geolocation, KPLC, DiMVIC. Graph community detection nightly jobs. Portfolio screening product.                  |
| Phase 6 (Year 2) | Q3-Q4 Year 2 | Uganda and Tanzania market entry. TransUnion CRB. Social media screening. Graph expanded to cross-country nodes. AI predictive risk scoring on graph embeddings.  |

# **11\. Success Metrics & KPIs**

| **KPI**                                 | **Year 1 Target**    | **Year 2 Target**            |
| --------------------------------------- | -------------------- | ---------------------------- |
| Institutional clients onboarded         | 25                   | 100                          |
| Consortium members (graph contributors) | 10                   | 40                           |
| Graph nodes (persons + entities)        | 1M                   | 10M                          |
| API queries processed/month             | 50,000               | 500,000                      |
| Average loan TAT reduction              | 60% reduction        | 75% reduction                |
| Fraud detection rate (statements)       | \> 80% flagged       | \> 90% flagged               |
| Fraud rings detected via graph          | Baseline established | 25% uplift vs connector-only |
| Client NPL improvement                  | 5-8 pp reduction     | 10+ pp reduction             |
| API uptime                              | 99.5%                | 99.9%                        |
| ODPC compliance certification           | Achieved Month 4     | Maintained                   |

| **Competitive Differentiation Summary**                                                                 |
| ------------------------------------------------------------------------------------------------------- |
| Unlike standalone KYC portals (e.g., Spin Mobile's SpinCrunch web interface), this platform is designed |
| API-first with a graph intelligence backbone. Key differentiators:                                      |
|                                                                                                         |
| 1\. Native LMS/SACCO SDK - no portal-switching for loan officers                                        |
| 2\. Graph intelligence layer - network fraud signals invisible to single-record API checks              |
| 3\. Consortium fraud network - cross-institution shared graph with KDPA-compliant tokenisation          |
| 4\. SACCO-specific features - guarantor verification, dividend screening, SASRA reporting               |
| 5\. Modular licensing - institutions pay only for the APIs and graph tier they use                      |
| 6\. Kenya-first compliance design - built around KDPA and CBK AML frameworks                            |

_This document is confidential and intended for internal planning purposes only._