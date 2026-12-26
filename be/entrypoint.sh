#!/bin/bash
set -e

echo "データベースのマイグレーションを実行しています..."
alembic upgrade head

echo "シードデータを投入しています..."
python seed.py

echo "サーバーを起動しています..."
exec uvicorn app.main:app --host 0.0.0.0 --port 8000
