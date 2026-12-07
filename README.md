# NexaBill

**A SaaS Subscription & Billing Management Platform**

NexaBill is a Laravel-based SaaS platform designed to manage teams, subscriptions, plans, billing, invoices, feature limits, and usage tracking through a centralized workspace.

## Features

### Subscription Management
- Monthly and yearly subscription plans.
- Subscription lifecycle management.
- Trial periods and grace-period handling.
- Subscription cancellation and resumption.
- Feature-based plan restrictions and usage limits.

### Billing & Payments
- Stripe integration for subscription billing and webhook processing.
- Manual PayPal.me payment requests with administrator review.
- Invoice generation and PDF downloads.
- Payment status tracking.
- Billing history and audit logging.

### Team Management
- Team workspaces and member management.
- Role-based permissions.
- Ownership transfer.
- Team-level resource isolation.

### Usage Monitoring
- Feature usage tracking.
- Metered and boolean features.
- Usage limits and threshold warnings.
- Separate billing-period and grace-period usage tracking.

### Platform Administration
- Platform administration dashboard.
- User, team, subscription, and invoice statistics.
- Manual payment approval and rejection.
- Administrative audit trail.

### User Experience
- Arabic-first interface with RTL support.
- Responsive dashboard.
- Dark mode support.
- Notifications center.

## Technology Stack

- **Backend:** Laravel 13, PHP 8.5
- **Frontend:** Blade, Tailwind CSS, Alpine.js, Vite
- **Database:** MySQL / SQLite (depending on environment)
- **Authentication:** Laravel Sanctum
- **Payments:** Stripe, PayPal.me manual payment workflow
- **PDF Generation:** mPDF
- **Testing:** PHPUnit / Laravel Testing

## Requirements

- PHP 8.3 or later
- Composer
- Node.js and npm
- MySQL or SQLite
- PHP extensions required by Laravel and project dependencies

## Installation

Clone the repository:

```bash
git clone YOUR_REPOSITORY_URL
cd saas-subscription
```

Install PHP dependencies:

```bash
composer install
```

Install frontend dependencies:

```bash
npm install
```

Create the environment file:

```bash
cp .env.example .env
```

Generate the application key:

```bash
php artisan key:generate
```

Configure your database and payment environment variables in `.env`.

Run migrations:

```bash
php artisan migrate
```

Build frontend assets:

```bash
npm run build
```

Start the development server:

```bash
php artisan serve
```

## Environment Configuration

Configure the following variables in your `.env` file as needed:

```env
APP_NAME=NexaBill
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

STRIPE_KEY=
STRIPE_SECRET=
STRIPE_WEBHOOK_SECRET=

PAYPAL_ME_URL=
```

Never commit your `.env` file or expose production credentials.

## Payment Workflows

### Stripe

NexaBill supports Stripe-based billing and webhook processing. Stripe credentials and webhook configuration must be configured before enabling Stripe payments.

### PayPal.me

NexaBill also supports a manual PayPal.me payment workflow:

1. A team billing manager selects a paid plan.
2. A payment request is created with a pending status.
3. The user is redirected to the configured PayPal.me link.
4. A platform administrator verifies the payment externally.
5. The administrator approves or rejects the request.
6. Subscription activation and invoice creation happen only after approval.

**Important:** PayPal.me payments are manually verified. This workflow does not provide automatic PayPal payment verification.

## Testing

Run the test suite:

```bash
php artisan test
```

For environments with limited PHP memory:

```bash
php -d memory_limit=512M artisan test --compact
```

## Security Notes

- Keep `.env` and all credentials private.
- Use HTTPS in production.
- Set `APP_DEBUG=false` in production.
- Configure secure session and cookie settings.
- Configure Stripe webhooks using the production endpoint.
- Review administrator access and permissions before deployment.

## Project Status

NexaBill is under active development. Production deployment, hosting configuration, and domain setup should be completed before public launch.

## License

A project license has not yet been specified. All rights and permissions are reserved unless a license is added to this repository.
