
# CampusEats — Order Management Integration Guide

## 1. Purpose

This document explains how the Order Management module connects with the other CampusEats modules.

The shared database is `food_ordering_system`.

All modules must use the shared database and the existing database schema.

## 2. Required PHP Session Variables

After successful login, the Authentication module must create these session variables:

```php
$_SESSION['user_id'] = $user['id'];
$_SESSION['role_name'] = $user['role_name'];
```

Supported roles:

- admin
- customer
- restaurant_owner
- delivery_person

The shared `includes/functions.php` provides:

- `isLoggedIn()`
- `currentUserRole()`
- `redirectTo()`
- `url()`
- `e()`

All modules should use these shared functions.

## 3. Database Tables Used by Order Management

### orders

Stores the main order information.

Important fields:

- id
- customer_id
- restaurant_id
- total_amount
- delivery_address
- order_status
- created_at

### order_items

Stores individual food items belonging to an order.

Important fields:

- id
- order_id
- food_item_id
- quantity
- unit_price
- subtotal

### Related tables

Order Management also depends on:

- users
- restaurants
- food_items
- carts
- cart_items

Do not create duplicate versions of these tables.

## 4. Order Status Workflow

The restaurant module handles:

1. pending
2. confirmed
3. preparing
4. ready

The delivery module takes over after the restaurant marks an order as ready.

The delivery module manages delivery progress through:

- assigned
- picked_up
- in_transit
- delivered
- failed

When delivery is completed, the delivery module must also update the related order status to `delivered`.

Cancelled orders must not be processed for delivery.

## 5. Customer Module Integration

The customer module should connect to these pages:

- `customer/cart.php`
- `customer/checkout.php`
- `customer/place_order.php`
- `customer/order_history.php`
- `customer/order_details.php`
- `customer/cancel_order.php`

The checkout form must submit:

- delivery_address
- csrf_token

It must use POST when submitting an order.

The customer must only view and manage their own orders.

## 6. Restaurant Module Integration

Restaurant owners must have:

- A valid login session.
- The `restaurant_owner` role.
- A restaurant record linked through `restaurants.owner_id`.

The restaurant module connects to:

- `restaurant/manage_orders.php`
- `restaurant/update_order_status.php`

Restaurant owners must only manage orders belonging to their own restaurant.

## 7. Menu Module Integration

The menu module must save food items into `food_items`.

Order Management expects:

- food_items.id
- food_items.restaurant_id
- food_items.food_name
- food_items.price
- food_items.availability

Availability must use the database values:

- available
- unavailable

Only available food items can be ordered.

Only food from an approved restaurant can be ordered.

## 8. Cart Module Integration

The cart module must use:

- carts
- cart_items

Each cart belongs to a customer through `carts.customer_id`.

Cart items must reference existing food items.

The checkout process reads cart items and creates an order with its corresponding order_items.

After successful order creation, the cart items are cleared.

## 9. Payment Module Integration

The payment module must use the existing `payments` table.

Expected fields:

- order_id
- payment_method
- payment_status
- amount
- transaction_reference
- paid_at

Supported payment methods:

- cash_on_delivery
- online

Supported payment statuses:

- pending
- completed
- failed

Payment records must reference the correct order.

## 10. Delivery Module Integration

The delivery module must use the existing `deliveries` table.

Expected fields:

- order_id
- delivery_person_id
- delivery_status
- assigned_at
- delivered_at

Each order can have one delivery record.

The delivery module should receive orders after the restaurant marks them as ready.

## 11. Shared Project Requirements

All team members must:

1. Use the shared database.
2. Use the existing table names and column names.
3. Use `config/db.php` for database connections.
4. Use the shared header, navbar, footer and CSS.
5. Check login and role permissions.
6. Use prepared SQL statements for user input.
7. Escape displayed user data using `e()`.
8. Avoid creating duplicate database tables.
9. Test their module before final integration.

## 12. Order Management Files

Customer files:

- `customer/cart.php`
- `customer/checkout.php`
- `customer/place_order.php`
- `customer/order_history.php`
- `customer/order_details.php`
- `customer/cancel_order.php`

Restaurant files:

- `restaurant/manage_orders.php`
- `restaurant/update_order_status.php`

Main database:

- `database/food_ordering_system_master.sql`

Shared functions:

- `includes/functions.php`

Shared layout:

- `includes/header.php`
- `includes/navbar.php`
- `includes/footer.php`

## 13. Important Integration Rule

Do not independently change the shared database structure or order status values without discussing the change with the group.

All modules must work with the same database relationships and order workflow.
