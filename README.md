# CryptoMiner Demo (No-login Mining Site)

## Overview
This is a local mining-style demo site built for XAMPP. It simulates mining activity, lets users deposit and withdraw simulated coins, shows live crypto prices and crypto news, and stores session-specific balances and logs in MySQL. No login is required — each browser session gets an anonymous session stored in the database.

## Files
- `database.sql` — create DB and tables
- `config.php` — database connection
- `helpers.php` — session helper
- `index.php` — main mining dashboard
- `mine_action.php` — server actions for mining (start/stop/tick)
- `session_state.php` — returns session state
- `deposit.php` — deposit page (simulate)
- `withdraw.php` — withdraw page (simulate)
- `prices.php` — fetches crypto prices (CoinGecko)
- `news.php` — fetches crypto news (CoinDesk RSS)
- `deposit_simulate.php` — boost/spend simulation
- `reset_session.php` — clear session data
- `README.md` — this file

## Requirements
- XAMPP (Apache + PHP + MySQL)
- Internet connection for prices and news pages
- PHP `allow_url_fopen` enabled (default in XAMPP) for server-side fetch

## Install & Run (Windows / XAMPP)
1. Install XAMPP: https://www.apachefriends.org  
2. Start Apache and MySQL via XAMPP Control Panel.  
3. Copy the `crypto-miner` folder into `C:\xampp\htdocs\`.  
4. Open browser to `http://localhost/phpmyadmin` and import `database.sql` to create the `crypto_miner` DB and tables.  
5. Edit `config.php` if your DB username/password differs.  
6. Visit `http://localhost/crypto-miner/index.php` to use the app.

## How it works
- Each browser session is given a unique token and stored in the `sessions` table.
- Clicking **Start Mining** triggers repeated `tick` actions every second; each tick adds `mining_rate_per_sec * leverage` to session balance.
- Deposit page simulates buying coins and increases the balance.
- Withdraw page requests a withdrawal that is stored as pending and immediately reduces balance.
- Prices page fetches real-time prices from CoinGecko (no key required).
- News page fetches CoinDesk RSS feed to show headlines.

## Notes & Safety
- This is a simulation/demo. No real cryptocurrency operations occur.
- For production, add authentication, secure endpoints, proper input sanitization, and rate-limiting.
- News and price fetching rely on third-party endpoints; their availability is outside this demo.

## Next steps / Enhancements
- Persist boosts in DB and apply server-side expiry logic
- Add charts and historical mining graphs
- Add admin panel to process withdrawals (simulate)
- Add multi-coin mining and conversion rates
- Replace RSS news with a paid News API for better reliability