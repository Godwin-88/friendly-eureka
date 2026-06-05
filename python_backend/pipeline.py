import pdfplumber
import pandas as pd
from pdf2image import convert_from_path
import pytesseract
from fraud_detector import FraudDetector
from typing import Dict, Any

class StatementPipeline:
    def __init__(self):
        self.detector = FraudDetector()

    def execute(self, file_path: str, statement_type: str) -> Dict[str, Any]:
        # 1. Extract text & tables
        text_content, tables = self._extract_pdf(file_path)
        
        # 2. OCR fallback if scanned/low text density
        if len(text_content) < 500:
            text_content = self._run_ocr(file_path)
            
        # 3. Parse transactions (Simplified for MVP)
        transactions = self._parse_transactions(text_content, tables, statement_type)
        
        # 4. Run fraud detection
        fraud_result = self.detector.analyze(file_path, transactions)
        
        # 5. Generate affordability & scoring
        affordability = self._calculate_affordability(transactions)
        
        return {
            "fraud_assessment": fraud_result,
            "affordability_report": affordability,
            "derived_credit_score": self._map_to_credit_score(affordability, fraud_result),
            "metadata": {
                "statement_type": statement_type,
                "transaction_count": len(transactions),
            }
        }

    def _extract_pdf(self, path: str) -> tuple:
        with pdfplumber.open(path) as pdf:
            text = "\n".join([page.extract_text() or "" for page in pdf.pages])
            tables = [page.extract_tables() for page in pdf.pages]
        return text, tables

    def _run_ocr(self, path: str) -> str:
        images = convert_from_path(path, dpi=300)
        return "\n".join([pytesseract.image_to_string(img) for img in images])

    def _parse_transactions(self, text: str, tables: list, stype: str) -> list:
        # Placeholder for real parsing logic
        return []

    def _calculate_affordability(self, txns: list) -> dict:
        if not txns: return {"monthly_inflow": 0, "monthly_outflow": 0, "net_cashflow": 0}
        df = pd.DataFrame(txns)
        return {
            "monthly_inflow": 0,
            "monthly_outflow": 0,
            "net_cashflow": 0,
        }

    def _map_to_credit_score(self, aff: dict, fraud: dict) -> int:
        base = 600
        if fraud['confidence'] > 0.7: base -= 200
        return max(300, min(900, base))
