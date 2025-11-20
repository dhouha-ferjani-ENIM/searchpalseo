@echo off
REM Quick Test Suite for SearchPal
REM Run this to verify system is working

echo ========================================
echo   SearchPal Quick Test Suite
echo ========================================
echo.

REM 1. System Verification
echo [1/5] Running System Verification...
php tests\verify_system.php
if %ERRORLEVEL% NEQ 0 (
    echo.
    echo ERROR: System verification failed!
    echo Please fix the issues above before continuing.
    pause
    exit /b 1
)
echo.

REM 2. Check if services are running
echo [2/5] Checking Services...
echo.

REM Check FastAPI
echo Checking FastAPI (port 8000)...
curl -s http://localhost:8000/health >nul 2>&1
if %ERRORLEVEL% EQU 0 (
    echo   [32m✅ FastAPI is running[0m
) else (
    echo   [33m⚠️  FastAPI not responding[0m
    echo   Start with: cd ti-service ^&^& uvicorn app.main:app
)
echo.

REM Check Laravel
echo Checking Laravel (port 8001)...
curl -s http://localhost:8001 >nul 2>&1
if %ERRORLEVEL% EQU 0 (
    echo   [32m✅ Laravel is running[0m
) else (
    echo   [33m⚠️  Laravel not responding[0m
    echo   Start with: php artisan serve --port=8001
)
echo.

REM 3. Database Check
echo [3/5] Checking Database...
php -r "require 'vendor/autoload.php'; $app = require 'bootstrap/app.php'; $app->make('Illuminate\Contracts\Console\Kernel')->bootstrap(); echo 'Generated Content: ' . \App\Models\GeneratedContent::count() . PHP_EOL; echo 'TI Jobs: ' . \App\Models\TIJob::count() . PHP_EOL; echo 'Websites: ' . \App\Models\Website::count() . PHP_EOL;"
echo.

REM 4. Test Claude API (if configured)
echo [4/5] Testing Claude API Integration...
if exist test_claude.php (
    echo Running Claude API test...
    REM Don't run actual test by default (costs money)
    echo   [33mSkipped (would incur API costs)[0m
    echo   To run: php test_claude.php
) else (
    echo   [33mtest_claude.php not found[0m
)
echo.

REM 5. Test Report
echo [5/5] Generating Test Report...
if exist tests\generate_report.php (
    php tests\generate_report.php
) else (
    echo   [33mgenerate_report.php not found[0m
)
echo.

REM Summary
echo ========================================
echo   TEST SUMMARY
echo ========================================
echo.
echo NEXT STEPS:
echo.
echo 1. Manual Testing:
echo    Open: http://localhost:8001/app/generated-content
echo    Guide: tests\MANUAL_TESTING_GUIDE.md
echo.
echo 2. Run Full E2E Test (costs money!):
echo    php artisan test --filter=E2EContentGeneration
echo.
echo 3. Test Single Article Generation:
echo    php test_claude.php
echo.
echo 4. Check Queue Jobs:
echo    php artisan queue:work --verbose
echo.
echo ========================================

pause
