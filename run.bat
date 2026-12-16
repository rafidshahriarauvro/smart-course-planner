@echo off
rem One-click setup and run for Smart Course Planner (XAMPP).
rem Double-click this file. It starts MySQL + Apache, loads the database,
rem copies app/ and demo/ into htdocs, and opens the browser.
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0run.ps1" %*
if errorlevel 1 pause
