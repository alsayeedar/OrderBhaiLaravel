<?php

return [
    'button' => 'Take a tour',
    'skip' => 'Skip tour',
    'back' => 'Back',
    'next' => 'Next',
    'finish' => 'Done',

    'store' => [
        'owner_kpis_title' => 'Today at a glance',
        'owner_kpis_body' => 'Track orders created today, delivered sales this month, pending courier cash, and low-stock products.',
        'pipeline_title' => 'Order pipeline',
        'pipeline_body' => 'Click any stage to open filtered orders—from Pending confirmation through Delivered and Returned.',
        'new_order_title' => 'Create orders fast',
        'new_order_body' => 'Enter a buyer phone number to auto-fill returning customers, search products, and spot high-return buyers before shipping.',
        'cod_title' => 'COD reconciliation',
        'cod_body' => 'Match cash received from couriers against expected COD totals so any short payment stands out immediately.',
        'alerts_title' => 'Stock alerts & aging COD',
        'alerts_body' => 'Restock products hitting your threshold early and follow up on courier settlements pending over 7 days.',
        'staff_queue_title' => 'Daily fulfillment queue',
        'staff_queue_body' => 'See how many orders still need confirmation or packing before courier pickup.',
        'staff_pack_title' => 'Ready to pack',
        'staff_pack_body' => 'Open confirmed orders directly to print packing slips and prepare parcels.',
    ],

    'orders' => [
        'tabs_title' => 'Filter by order status',
        'tabs_body' => 'Switch quickly across Pending, Confirmed, Shipped, Delivered, Returned, and Cancelled orders.',
        'search_title' => 'Find any order',
        'search_body' => 'Search instantly by order number, customer name, or 11-digit BD mobile number.',
        'list_title' => 'Orders & storefront source',
        'list_body' => 'Orders placed from your public storefront show a Storefront badge. Click any order number to confirm, dispatch, or print.',
    ],

    'order_form' => [
        'customer_title' => 'Returning customer lookup',
        'customer_body' => 'Type the 11-digit BD mobile number to auto-fill returning buyer details and check high-return risk warnings.',
        'items_title' => 'Searchable product picker',
        'items_body' => 'Search by product name or SKU, preview thumbnails and stock counts, and add multiple line items.',
        'summary_title' => 'Live COD total',
        'summary_body' => 'Delivery fee, discount, and advance payments update the exact Cash on Delivery amount automatically.',
    ],

    'products' => [
        'search_title' => 'Search catalog',
        'search_body' => 'Filter products by name or SKU and monitor remaining plan product quota above.',
        'list_title' => 'Photos, stock & quick links',
        'list_body' => 'See product thumbnails, red Low stock / Out of stock alerts, and quick storefront order URLs when your storefront is live.',
        'link_title' => 'Multi-product order links',
        'link_body' => 'Build pre-filled storefront checkout links with custom quantities for Messenger and Facebook replies.',
    ],

    'customers' => [
        'search_title' => 'Search customer directory',
        'search_body' => 'Look up repeat buyers by name or mobile number across your shop history.',
        'list_title' => 'Return history & risk alerts',
        'list_body' => 'Buyers with frequent parcel returns are marked with a red High risk badge before you ship.',
        'new_title' => 'Add customers manually',
        'new_body' => 'Customers are created automatically during orders, or you can save a profile ahead of time here.',
    ],

    'cod' => [
        'summary_title' => 'COD settlement totals',
        'summary_body' => 'Compare total pending courier cash, short settlements, monthly received amounts, and oldest pending days.',
        'filters_title' => 'Filter settlements',
        'filters_body' => 'Filter courier settlements by status or delivery date range before recording received cash.',
    ],

    'team' => [
        'tabs_title' => 'Team seats & roles',
        'tabs_body' => 'Manage existing Manager, Staff, and Packer accounts or switch tabs to invite a new team member within your plan seat limit.',
    ],

    'settings' => [
        'tabs_title' => 'Shop configuration tabs',
        'tabs_body' => 'Configure Shop profile, monthly Store URL slug, Public storefront toggle/fees, Steadfast courier keys, and language.',
        'panel_title' => 'Shop details & controls',
        'panel_body' => 'Update fields for the active section and save changes without affecting your other settings tabs.',
    ],

    'billing' => [
        'usage_title' => 'Monthly plan quota',
        'usage_body' => 'See your current plan tier alongside monthly orders used and team member seats occupied.',
        'plans_title' => 'Compare plans',
        'plans_body' => 'Review monthly order limits, total product caps, courier dispatch, storefront access, and switch plans anytime.',
    ],

    'admin' => [
        'kpis_title' => 'Platform health metrics',
        'kpis_body' => 'Monitor total registered shops, monthly platform order volume, estimated recurring revenue, and platform GMV.',
        'modules_title' => 'Platform modules',
        'modules_body' => 'Jump straight into Plans, the Subscriptions billing ledger, the Platform Users directory, or System & Sync monitoring.',
        'plans_title' => 'Plan breakdown',
        'plans_body' => 'Compare shop adoption and recurring revenue across Free, Basic, Pro, and custom subscription tiers.',
        'shops_title' => 'Manage shops',
        'shops_body' => 'Inspect recent registrations, adjust shop plan overrides, or suspend/reactivate tenant access.',
    ],

    'admin_tenants' => [
        'filters_title' => 'Search & filter shops',
        'filters_body' => 'Find any seller workspace by shop name, slug, phone, status, or active subscription plan.',
        'list_title' => 'Workspace directory',
        'list_body' => 'Open any shop to inspect quota usage, apply a manual plan override, or suspend/reactivate access.',
    ],

    'admin_tenant_show' => [
        'metrics_title' => 'Shop summary',
        'metrics_body' => 'Review the current plan, monthly orders, team seats, and pending courier COD without editing shop orders.',
        'tabs_title' => 'Management actions',
        'tabs_body' => 'Switch tabs to view quota bars, override the shop plan, or suspend/reactivate workspace access.',
        'quotas_title' => 'Quota utilization',
        'quotas_body' => 'See exact monthly order, product catalog, and team seat consumption against plan limits.',
    ],

    'admin_plans' => [
        'tabs_title' => 'Plans & creation',
        'tabs_body' => 'Inspect existing tiers or switch to Create plan to launch custom pricing, order limits, and product caps.',
        'list_title' => 'Tier limits & feature gates',
        'list_body' => 'Compare order limits, product caps, user seats, and Courier / Reports / Storefront gates, or edit any tier.',
    ],

    'admin_subs' => [
        'kpis_title' => 'Subscription health',
        'kpis_body' => 'Monitor active, paid, expiring-soon, and expired/cancelled subscriptions across all shops.',
        'list_title' => 'Billing ledger',
        'list_body' => 'Track payment references and renewal dates across every shop subscription history record.',
        'expire_title' => 'Expiry sweep',
        'expire_body' => 'Trigger expired subscription sweeps manually alongside the scheduled daily check.',
    ],

    'admin_users' => [
        'kpis_title' => 'Platform user counts',
        'kpis_body' => 'See total shop users broken down between Shop Owners and operational staff across workspaces.',
        'filters_title' => 'Search shop users',
        'filters_body' => 'Filter the read-only directory by name, email, shop name, or role.',
    ],

    'admin_system' => [
        'kpis_title' => 'Shipments & queue status',
        'kpis_body' => 'Watch active courier shipments alongside pending and failed queue job counts.',
        'tabs_title' => 'Sync & queue tabs',
        'tabs_body' => 'Switch between courier shipment breakdowns and failed database queue job inspection/retry.',
        'sync_title' => 'Manual shipment sync',
        'sync_body' => 'Run courier sync manually whenever you want to pull updated delivery statuses immediately.',
    ],

    'admin_payments' => [
        'kpis_title' => 'Payment metrics',
        'kpis_body' => 'Track total collected subscription revenue alongside paid, pending, and failed checkout counts.',
        'tabs_title' => 'Credentials & transactions',
        'tabs_body' => 'Configure bKash and Stripe API credentials or inspect every checkout transaction attempt.',
        'forms_title' => 'Encrypted gateway keys',
        'forms_body' => 'Store bKash Tokenized Checkout and Stripe keys securely—existing saved keys remain unchanged when left blank.',
    ],
];
