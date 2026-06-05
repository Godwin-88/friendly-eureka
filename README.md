# VerifyCore API Gateway

VerifyCore is a high-performance, fault-tolerant API gateway designed for Kenyan PHP platforms (LMS, SACCOs). It orchestrates identity verification, credit checks, and SIM swap detection concurrently with a target turnaround time (TAT) of < 3 seconds.

## 🏗️ Architecture Overview

```mermaid
graph TD
    A[LMS / SACCO PHP Platforms] -->|OAuth 2.0| B(VerifyCore Laravel Gateway)
    B -->|Middleware| C{Audit & Rate Limit}
    C -->|Parallel Execution| D[Connector Engine]
    
    subgraph "Connector Engine (Guzzle Pool)"
        D --> IPRS[IPRS Connector]
        D --> CRB[Metropol CRB Connector]
        D --> SIM[Safaricom SIM Swap]
    end
    
    D --> E[Entity Resolution & Tokenization]
    
    subgraph "Graph Intelligence Layer"
        E --> F[Neo4j Community Store]
        F <--> G[Python Graph Engine]
        G --> NRS[NRS Score Calculator]
    end
    
    subgraph "Statement Analysis Layer (Async)"
        B --> H[Statement Jobs Queue]
        H --> I[Python Statement Engine]
        I --> Fraud[Fraud & Affordability Analysis]
        Fraud --> B
    end
    
    NRS --> J[Unified Result Aggregator]
    J -->|JSON Response| A
    
    B -->|Audit Log| K[(SQLite Audit Store)]
```

## 📂 File Index (Current State)

### Core Logic & Services
- `app/Http/Controllers/Api/V1/VerifyController.php`: Primary orchestration controller.
- `app/Http/Controllers/Api/V1/StatementController.php`: Handles PDF uploads and status polling.
- `app/Services/ConnectorOrchestrator.php`: Parallel execution engine.
- `app/Services/Normalizer.php`: Canonical formatting for Kenyan PII.
- `app/Services/TokenGenerator.php`: Privacy-preserving HMAC-SHA256 tokenization.
- `app/Services/EntityResolutionService.php`: Maps raw data to Graph DTOs.
- `app/Services/GraphEngineClient.php`: PHP client for the Python Graph Engine.
- `app/Services/StatementEngineClient.php`: PHP client for the Statement Engine.
- `app/Jobs/ProcessStatementJob.php`: Async queue worker for statement processing.

### Connectors
- `app/Connectors/AbstractConnector.php`: Base class for service integrations.
- `app/Connectors/IprsConnector.php`, `SimSwapConnector.php`, `CrbConnector.php`.

### External Engines (Python)
- `graph-engine/`: Neo4j algorithm equivalents (Louvain, PageRank).
- `statement-engine/`: PDF parsing, OCR, Benford's Law fraud detection.

### Data & Models
- `app/Data/VerifyResponseData.php`: Unified response DTO.
- `app/Models/AuditLog.php`, `Client.php`, `StatementJob.php`.

## 🚀 API Endpoints

### 1. Verify Applicant (Sync)
**POST** `/api/v1/verify`
Orchestrates IPRS, CRB, SIM Swap, and Graph NRS in parallel.

### 2. Upload Statement (Async)
**POST** `/api/v1/statement/upload`
Accepts PDF (M-Pesa/Bank). Returns a `job_id`.

### 3. Check Statement Status
**GET** `/api/v1/statement/{jobId}`
Returns analysis results including fraud verdict and affordability.

## 🛠️ Technical Implementation Notes

### Statement Analysis Pipeline
- **OCR Fallback**: Automatic Tesseract OCR if PDF text extraction fails.
- **Fraud Forensics**: Implements Benford's Law and metadata analysis to detect tampered statements.
- **Affordability**: Extracts cashflow patterns, betting activity, and existing loan repayments.

### Graph Intelligence
- **Hybrid Strategy**: Neo4j Community for storage + Python NetworkX for algorithms.
- **SLA**: Real-time NRS query < 500ms.

## ⚙️ Configuration
- `IPRS_API_KEY`, `SAFARICOM_API_KEY`, `METROPOL_API_KEY`
- `AUDIT_SECRET`, `GRAPH_SALT`
- `GRAPH_ENGINE_URL` (Port 8000), `STATEMENT_ENGINE_URL` (Port 8001)

## 🚧 Roadmap
- [x] Phase 1: API Gateway Foundation
- [x] Phase 2: Parallel Connector Engine
- [x] Phase 3: Entity Resolution & Tokenization
- [x] Phase 4: Graph Intelligence (Neo4j + Python)
- [x] Phase 5: Python Batch Worker & Statement Analysis
- [ ] Phase 6: End-to-End Integration & Hardening
