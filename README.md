# Payment Task API

## Overview

Simple Laravel API for users, orders, and payments with JWT
authentication.

## Setup

git clone <your-repo-url>
cd payment_task
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
php artisan migrate --seed
php artisan serve

## Features

-   JWT authentication
-   Order CRUD
-   Payment for confirmed orders only
-   Flexible payment gateways
-   Validation & testing


## Endpoints

Auth: /api/register, /api/login\
Orders: /api/orders\
Payments: /api/payments

## Payment Rules

- Payment is only allowed for orders with status `confirmed`
- Payment amount is taken from the order total (not user input)
- The order must belong to the authenticated user
- The selected payment gateway must exist and be active
- Orders with existing payments cannot be deleted

## Postman
https://documenter.getpostman.com/view/37979971/2sBXinJWRT
