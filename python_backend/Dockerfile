FROM python:3.11-slim

# Install system dependencies (including build tools for pandas)
RUN apt-get update && apt-get install -y \
    tesseract-ocr \
    poppler-utils \
    gcc \
    g++ \
    python3-dev \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

COPY python_backend/requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt

COPY python_backend/ .

# Set PYTHONPATH to the current directory
ENV PYTHONPATH=/app

CMD ["uvicorn", "main:app", "--host", "0.0.0.0", "--port", "8000"]
