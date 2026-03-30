# Asynchronous Email Delivery System with Retry & Monitoring

A lightweight background email processing system built with PHP and MySQL.  
Designed as a proof-of-concept for moving email sending out of the HTTP request cycle.

## What It Does

- Accepts email requests via a simple API endpoint
- Stores them in a MySQL queue table (`email_jobs`)
- A background worker picks up pending jobs, attempts delivery via SMTP
- Failed deliveries are retried up to 3 times with exponential backoff
- A basic dashboard shows the status of all email jobs

## Architecture

```
[API Request] --> [email_jobs table] --> [Worker Process] --> [SMTP / Mailtrap]
                                              |
                                        [Retry on fail]
                                        [Log to email_logs]
```

## Setup

### Prerequisites
- PHP 8.1+
- MySQL 5.7+ or MariaDB 10.x
- Composer (for PHPMailer)

### Install

```bash
cd email-queue-prototype
composer install
```

### Database

```bash
mysql -u root -p < database/schema.sql
```

Copy and edit config:
```bash
cp config/config.example.php config/config.php
# Edit with your DB + SMTP credentials
```

### Run the Worker

```bash
php worker/process_queue.php
```

The worker runs in a loop, checking for pending emails every 5 seconds.

### View Dashboard

Point your local PHP server at the project root:
```bash
php -S localhost:8080 -t public/
```

Then visit `http://localhost:8080/dashboard.php`

## Project Structure

```
email-queue-prototype/
├── config/
│   ├── config.example.php
│   └── database.php
├── database/
│   └── schema.sql
├── public/
│   ├── index.php          # API: POST /enqueue
│   └── dashboard.php      # Status dashboard
├── src/
│   ├── EmailQueue.php     # Queue logic (enqueue, fetch, update)
│   ├── EmailSender.php    # Actual SMTP sending via PHPMailer
│   └── RetryStrategy.php  # Backoff calculation
├── worker/
│   └── process_queue.php  # Background worker loop
├── composer.json
└── README.md
```

## Tech Decisions

- **MySQL over Redis for queue**: Simpler for a prototype, no extra infrastructure.  
  In production (like CDLI), Redis is better for throughput — and CDLI already has Redis.
- **PHPMailer**: Standard PHP mail library. CakePHP's built-in Mailer wraps similar logic.
- **Exponential backoff**: 30s, 120s, 480s. Prevents hammering a down SMTP server.
- **No external queue library**: Keeps it understandable and transparent.

## License

MIT
