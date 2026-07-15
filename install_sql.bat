@echo off
chcp 65001 >nul
title Installation Base de Donnees Marelle

echo ================================================
echo   Installation Base de Donnees - Marelle
echo ================================================
echo.

REM ================================================
REM CONFIGURATION - Modifiez ces valeurs si besoin
REM ================================================
set MYSQL_HOST=localhost
set MYSQL_USER=root
set MYSQL_PASSWORD=
set MYSQL_PORT=3306
set MYSQL_BIN=C:\xampp\mysql\bin

REM ================================================
REM Verification de XAMPP MySQL
REM ================================================
echo [1/5] Verification de MySQL...
"%MYSQL_BIN%\mysql.exe" --version >nul 2>&1
if errorlevel 1 (
    echo ERREUR: MySQL non trouve!
    echo Verifiez que XAMPP est installe et que le chemin est correct.
    echo Chemin actuel configure: %MYSQL_BIN%
    echo.
    echo Appuyez sur une touche pour quitter...
    pause >nul
    exit /b 1
)
echo OK: MySQL trouve

REM ================================================
REM Demarrage de MySQL si necessaire
REM ================================================
echo.
echo [2/5] Verification du service MySQL...
net start | findstr /i "mysql" >nul
if errorlevel 1 (
    echo Le service MySQL ne semble pas demarre.
    echo Veuillez demarrer MySQL via le panneau de controle XAMPP.
    echo.
    set /p CHOIX="Voulez-vous continuer quand meme? (O/N): "
    if /i not "%CHOIX%"=="O" exit /b 1
)

REM ================================================
REM Creation de la base de donnees marelle
REM ================================================
echo.
echo [3/5] Creation de la base de donnees 'marelle'...
"%MYSQL_BIN%\mysql.exe" -h%MYSQL_HOST% -P%MYSQL_PORT% -u%MYSQL_USER% -p%MYSQL_PASSWORD% -e "CREATE DATABASE IF NOT EXISTS marelle CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
if errorlevel 1 (
    echo ERREUR: Impossible de creer la base marelle
    pause >nul
    exit /b 1
)
echo OK: Base 'marelle' creee

REM ================================================
REM Import du fichier SQL marelle_database.sql
REM ================================================
echo.
echo [4/5] Import des tables dans 'marelle'...
"%MYSQL_BIN%\mysql.exe" -h%MYSQL_HOST% -P%MYSQL_PORT% -u%MYSQL_USER% -p%MYSQL_PASSWORD% marelle < "%~dp0marelle_database.sql"
if errorlevel 1 (
    echo ERREUR: Impossible d'importer marelle_database.sql
    pause >nul
    exit /b 1
)
echo OK: Tables importees dans 'marelle'

REM ================================================
REM Creation de la base educator_platform
REM ================================================
echo.
echo [5/5] Creation de la base de donnees 'educator_platform'...
"%MYSQL_BIN%\mysql.exe" -h%MYSQL_HOST% -P%MYSQL_PORT% -u%MYSQL_USER% -p%MYSQL_PASSWORD% -e "CREATE DATABASE IF NOT EXISTS educator_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
if errorlevel 1 (
    echo ERREUR: Impossible de creer la base educator_platform
    pause >nul
    exit /b 1
)
echo OK: Base 'educator_platform' creee

REM ================================================
REM Import du fichier SQL educator_platform.sql
REM ================================================
echo.
echo Import des tables dans 'educator_platform'...
"%MYSQL_BIN%\mysql.exe" -h%MYSQL_HOST% -P%MYSQL_PORT% -u%MYSQL_USER% -p%MYSQL_PASSWORD% educator_platform < "%~dp0sql\educator_platform.sql"
if errorlevel 1 (
    echo ERREUR: Impossible d'importer educator_platform.sql
    pause >nul
    exit /b 1
)
echo OK: Tables importees dans 'educator_platform'

REM ================================================
REM Import du fichier SQL supplementaire pour les quiz
REM ================================================
echo.
echo Import des tables supplementaires pour les quiz...
"%MYSQL_BIN%\mysql.exe" -h%MYSQL_HOST% -P%MYSQL_PORT% -u%MYSQL_USER% -p%MYSQL_PASSWORD% marelle < "%~dp0sql\quiz_tables.sql"
if errorlevel 1 (
    echo ERREUR: Impossible d'importer quiz_tables.sql
) else (
    echo OK: Tables supplementaires importees
)

REM ================================================
REM Creation d'un utilisateur admin par defaut
REM ================================================
echo.
echo Creation de l'utilisateur administrateur par defaut...
"%MYSQL_BIN%\mysql.exe" -h%MYSQL_HOST% -P%MYSQL_PORT% -u%MYSQL_USER% -p%MYSQL_PASSWORD% marelle -e "INSERT IGNORE INTO users (nom, prenom, email, mot_de_passe, role) VALUES ('Admin', 'System', 'admin@marelle.com', '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ADMIN');"
echo OK: Administrateur cree (email: admin@marelle.com, mot de passe: password)

REM ================================================
REM Fin de l'installation
REM ================================================
echo.
echo ================================================
echo   Installation terminee avec succes!
echo ================================================
echo.
echo Bases de donnees creees:
echo   - marelle
echo   - educator_platform
echo.
echo Utilisateur administrateur:
echo   Email: admin@marelle.com
echo   Mot de passe: password
echo.
echo Appuyez sur une touche pour quitter...
pause >nul
