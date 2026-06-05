import numpy as np
from scipy import stats
from typing import Dict, Any

class FraudDetector:
    def analyze(self, file_path: str, transactions: list) -> Dict[str, Any]:
        signals = []
        confidence = 0.0

        # 1. Benford's Law (First Digit Analysis)
        if transactions:
            benford_signal, benford_conf = self._benford_check(transactions)
            signals.extend(benford_signal)
            confidence = max(confidence, benford_conf)

        # Final classification
        if confidence >= 0.85:
            verdict = "likely_fraudulent"
        elif confidence >= 0.60:
            verdict = "suspicious"
        else:
            verdict = "authentic"

        return {
            "verdict": verdict,
            "confidence": round(confidence, 2),
            "flags": signals,
            "recommendation": "Reject & escalate" if verdict == "likely_fraudulent" else "Proceed"
        }

    def _benford_check(self, txns: list) -> tuple:
        amounts = [abs(t['amount']) for t in txns if t['amount'] != 0]
        if len(amounts) < 20: return [], 0.0
        
        first_digits = [int(str(a)[0]) for a in amounts]
        observed = np.bincount(first_digits, minlength=10)[1:] / len(first_digits)
        expected = np.log10(1 + 1/np.arange(1, 10))
        
        chi2, p_val = stats.chisquare(observed, expected)
        if p_val < 0.05:
            return ["benford_law_violation"], 0.75
        return [], 0.0
