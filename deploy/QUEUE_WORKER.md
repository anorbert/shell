# SHELL queue worker deployment

The announcement feature writes recipient jobs to Laravel's database queue. A long-running worker is required to process them automatically.

## Production environment

Set these values in the production .env. Use real values from your SMTP provider; never commit credentials.

    QUEUE_CONNECTION=database
    MAIL_MAILER=smtp
    MAIL_HOST=your-smtp-host
    MAIL_PORT=587
    MAIL_USERNAME=your-smtp-username
    MAIL_PASSWORD=your-smtp-password
    MAIL_ENCRYPTION=tls
    MAIL_FROM_ADDRESS=verified-sender@example.com
    MAIL_FROM_NAME="SHELL Financial Terminal"

Do not leave MAIL_MAILER=log or array in production when actual email delivery is expected.

## Install and start the supervised worker

From the application directory:

    sudo apt-get update
    sudo apt-get install -y supervisor
    sudo cp deploy/supervisor/shell-queue-worker.conf /etc/supervisor/conf.d/shell-queue-worker.conf
    sudo supervisorctl reread
    sudo supervisorctl update
    sudo supervisorctl start shell-queue-worker:*
    sudo supervisorctl status shell-queue-worker:*

After deployments that change queued job code:

    cd /var/www/shell
    php artisan queue:restart

Supervisor restarts the worker after it exits. The worker must run under the same release and PHP runtime as the web application.

## Verify

    cd /var/www/shell
    php artisan queue:monitor database:default --max=100
    php artisan queue:failed
    tail -f storage/logs/queue-worker.log
    tail -f storage/logs/laravel.log

A campaign moves from QUEUED to SENDING when the first recipient job starts, then to SENT or COMPLETED WITH ERRORS after every recipient reaches a terminal state. In-app and email delivery counts are independent.

## Local development

With QUEUE_CONNECTION=database, run this in a separate terminal while testing announcements:

    php artisan queue:work database --queue=default --sleep=1 --tries=3 --timeout=120

This local command is not a production substitute for Supervisor.

## Delivery semantics

In-app notifications are idempotent per campaign and recipient. Laravel retries temporary job failures. SMTP cannot guarantee exactly-once delivery if a provider accepts a message but the connection fails before the application receives confirmation; in that rare ambiguous case a retry may send a duplicate email.
