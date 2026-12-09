# 01. Product Overview

## Vision

A simple, affordable order operations tool for small online sellers in Bangladesh. The seller records orders, sends parcels to couriers, tracks delivery, and knows exactly how much cash the couriers still owe them.

## Problem

Sellers take orders through Facebook pages, Messenger, and Instagram, then track them in notebooks, Excel, or chat history. This causes:

- Lost and duplicate orders, and typing mistakes in addresses and phone numbers
- Wrong COD amounts and unreconciled courier payments
- No clear view of returns and delivery success
- Repeated losses from customers who refuse parcels

## What makes OrderBhai different

- It focuses on the part where sellers lose the most money: **COD reconciliation and return tracking**
- A customer return history warning appears before a risky order ships
- Simple affordable plans for small sellers (20 to 500 orders per month)
- Mobile-first, because most sellers work from a phone

## Users and roles

**Tenant:** one seller shop. Every shop has a private workspace.

| Role | Who | Level |
|---|---|---|
| Owner | The seller who registered the shop | Tenant |
| Manager | Trusted staff running daily operations | Tenant |
| Staff | Order-entry person | Tenant |
| Packer | Prepares and packs parcels | Tenant |
| Super admin | The platform owner (the project team) | Platform |

## Permission matrix

| Action | Owner | Manager | Staff | Packer |
|---|---|---|---|---|
| Change plan and billing | Yes | No | No | No |
| Manage team members | Yes | No | No | No |
| Shop settings and courier credentials | Yes | No | No | No |
| Create, edit, delete products | Yes | Yes | View only | View only |
| Create and edit customers | Yes | Yes | Yes | No |
| Create and edit orders (pending only) | Yes | Yes | Yes | No |
| Confirm or cancel orders | Yes | Yes | Yes | No |
| Send an order to a courier | Yes | Yes | No | No |
| Mark packed, print invoice and slip | Yes | Yes | Yes | Yes (confirmed orders only) |
| View and record COD settlements | Yes | Yes | No | No |
| View dashboard and reports | Yes | Yes | No | No |

The super admin uses a separate `/admin` area and never works inside a shop.

## MVP scope (build these)

| ID | Feature |
|---|---|
| F1 | Registration that creates a shop workspace and an owner account |
| F2 | Roles and permissions per shop; owner manages team members |
| F3 | Product management with stock tracking and low-stock alerts |
| F4 | Customer records, unique per shop by phone number |
| F5 | Order entry with items, delivery charge, discount, advance payment, and COD amount |
| F6 | Order status flow with history and automatic stock handling |
| F7 | Courier dispatch through a unified driver layer (mock courier first) |
| F8 | Delivery status sync (scheduled job) and manual simulation for demos |
| F9 | COD reconciliation: expected vs. received cash per delivered parcel |
| F10 | Customer return history and risk warning |
| F11 | Dashboard with sales, delivery, return, and pending-cash metrics |
| F12 | Subscription plans (Free, Basic, Pro) with server-enforced limits and mock checkout |
| F13 | Printable invoice and packing slip |
| F14 | Super admin panel: tenants, plans, suspension, platform stats |

## Out of scope for the five-week MVP (stretch)

- Messenger or WhatsApp integration that turns chats into draft orders
- Real bKash or SSLCommerz billing for subscriptions
- Real courier APIs beyond one (Steadfast), including Pathao OAuth and RedX
- SMS notifications through a live gateway
- Shared cross-shop blacklist (needs hashed phone numbers and privacy review)
- Profit tracking (needs cost price per product)
- Bulk CSV import and public order-tracking page
- Full Bangla translation (key screens only, if time allows)

## Glossary

- **F-commerce:** selling through Facebook and other social media pages
- **COD (cash on delivery):** the courier collects payment from the buyer at the door and pays the seller later
- **Consignment / tracking code:** the courier's ID for a parcel
- **Settlement:** the courier paying the collected COD cash to the seller
- **Tenant:** one shop workspace and all its data
- **Dispatch:** creating a shipment with a courier for a confirmed order

## Demo story (five minutes)

1. Sign up as a new seller and land in an empty workspace.
2. Add two products, then create an order for a new customer.
3. Confirm the order; stock drops automatically.
4. Send it to the mock courier; a tracking code appears.
5. Simulate delivery; a COD settlement appears as pending.
6. Record the courier payment; the dashboard shows pending cash decrease.
7. Create a second order for a customer with past returns and show the risk warning.
8. Hit the Free plan limit, upgrade through the mock checkout, and continue.
9. Log in as super admin and show tenants and platform stats.
