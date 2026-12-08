# Shopping Hub

Shopping Hub is a Laravel and Vue e-commerce application with product browsing, guest checkout, cash on delivery, order tracking, wishlists, and an admin area for managing orders and products.

## Requirements

- PHP 8.3 or later
- Composer
- Node.js 22
- MySQL

## Local setup

```bash
composer setup
composer run dev
```

Configure database, mail, and shop settings in your local `.env` file. Never commit `.env` or production credentials.

## Deployment

This project can be deployed through Wasmer's Laravel hosting by connecting the GitHub repository in Wasmer. Configure production environment variables and the managed database in Wasmer; keep secrets out of GitHub. Deployments should be checked in the Wasmer dashboard after each push.
