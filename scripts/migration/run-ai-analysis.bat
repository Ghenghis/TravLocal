@echo off
echo TravianZ1 AI-Powered Code Analysis
echo ===================================

REM Set environment variables from .env.local
set OPENAI_API_KEY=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
set ANTHROPIC_API_KEY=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

REM Run the AI analysis using Docker PHP
docker compose exec web php /var/www/html/scripts/migration/ai-code-analyzer.php

echo.
echo AI analysis completed!
echo Check Migration_Reports/ai-analysis-report.md for results.
pause
