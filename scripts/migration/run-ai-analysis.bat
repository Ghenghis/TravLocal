@echo off
echo TravianZ1 AI-Powered Code Analysis
echo ===================================

REM Set environment variables from .env.local - REPLACE WITH ACTUAL KEYS
set OPENAI_API_KEY=YOUR_OPENAI_API_KEY_HERE
set ANTHROPIC_API_KEY=YOUR_ANTHROPIC_API_KEY_HERE

REM Run the AI analysis using Docker PHP
docker compose exec web php /var/www/html/scripts/migration/ai-code-analyzer.php

echo.
echo AI analysis completed!
echo Check Migration_Reports/ai-analysis-report.md for results.
pause
