#!/bin/bash

# VerifyCore Orchestration Script

case "$1" in
  up)
    echo "Starting VerifyCore services..."
    docker compose -f docker-compose.production.yml up -d
    ;;
  down)
    echo "Stopping VerifyCore services..."
    docker compose -f docker-compose.production.yml down
    ;;
  restart)
    $0 down
    $0 up
    ;;
  *)
    echo "Usage: $0 {up|down|restart}"
    exit 1
    ;;
esac
