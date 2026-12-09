# 05. UI Design Guide

## Design direction

**Flat, black and white, minimal.** The interface looks like a well-set printed ledger: white paper, black ink, thin lines. Structure comes from spacing, rules, and type weight, never from shadows, color, or decoration.

The memorable element is **restraint**: confident black actions on a quiet white page, and numbers that are easy to read at a glance. Everything else stays out of the way.

### Hard rules

1. **No shadows.** No `box-shadow`, `drop-shadow`, `text-shadow`, or Tailwind `shadow-*` classes anywhere.
2. **No gradients, no blur, no glow, no transparency effects** (the only exception is the solid modal backdrop described below).
3. **No colors.** Only black, white, and neutral greys from the token list. Status, errors, and warnings are expressed through weight, borders, fills (black or grey), and words.
4. **No decorative illustrations or stock imagery.** Icons only where they help scanning.
5. **Borders are 1px.** Emphasis borders are 2px. Nothing thicker.
6. **One corner radius:** 4px for buttons, inputs, and badges. Tables, dividers, and page sections are square.
7. **Motion is minimal:** color and background changes in 120ms. No sliding, bouncing, or fading entrances. Respect `prefers-reduced-motion`.

## Color tokens

| Token | Hex | Use |
|---|---|---|
| `ink` | `#000000` | Text, primary buttons, active states, strong borders |
| `paper` | `#FFFFFF` | Page and component backgrounds |
| `surface` | `#F5F5F5` | Table row hover, sidebar hover, quiet panels, disabled fill |
| `line` | `#E0E0E0` | Dividers, table rules, card edges |
| `line-strong` | `#757575` | Input borders (meets 3:1 contrast on white) |
| `muted` | `#5C5C5C` | Secondary text, labels, helper text (about 6.8:1 on white) |
| `disabled` | `#A8A8A8` | Disabled text only |

Contrast: `ink` on `paper` is 21:1. Never put `muted` or `disabled` text on `surface` for essential information.

## Typography

- **Typeface:** Geist for Latin text and numbers, with **Noto Sans Bengali** as the fallback so Bangla text renders cleanly. Final fallback: `system-ui, sans-serif`.
- Load from Google Fonts (or self-host the files in `public/fonts` for production speed).
- Use `font-variant-numeric: tabular-nums` on all money, quantities, and table number columns so digits align.

```css
:root {
  --font: "Geist", "Noto Sans Bengali", system-ui, sans-serif;
}
body { font-family: var(--font); font-feature-settings: "tnum" 1; }
```

| Role | Size / line-height | Weight |
|---|---|---|
| Page title | 28px / 36px | 600 |
| Section title | 20px / 28px | 600 |
| Body | 16px / 24px | 400 |
| Table text, form text | 14px / 20px | 400 |
| Labels, helper text | 14px / 20px | 500 |
| Small meta | 12px / 16px | 400 |
| Big number (dashboard) | 32px / 40px | 600 |

- Sentence case everywhere. No all-caps labels, no letter-spaced eyebrow text above headings.
- Headings use slight negative tracking (`-0.01em`). Body text uses default tracking.
- Keep lines under 75 characters in prose areas; forms and tables use their natural width.

## Spacing and layout

- Base unit 4px. Scale: 4, 8, 12, 16, 24, 32, 48, 64.
- Desktop: fixed left sidebar 240px wide, content area with 32px padding and a maximum width of 1200px.
- Tablet and phone: the sidebar becomes a top bar with a menu button that opens a full-width white panel. Content padding 16px.
- Group content with whitespace and 1px rules. Avoid grids of boxed cards. Where a boundary is needed, use a 1px `line` border with 16 to 24px padding.
- Left-align everything. Numbers in tables are right-aligned.

## Component specifications

### Buttons

| Type | Style |
|---|---|
| Primary | Background `ink`, text `paper`, no border, 40px high, 16px horizontal padding, weight 500. Hover: background `paper`, text `ink`, 1px `ink` border. |
| Secondary | Background `paper`, text `ink`, 1px `ink` border. Hover: background `ink`, text `paper`. |
| Tertiary | Text `ink`, underline offset 3px, no border. Hover: weight 600. |
| Destructive | Same as secondary with a 2px border and a confirmation step; the label says what happens ("Cancel order"). |
| Disabled | Background `surface`, text `disabled`, no border, `cursor: not-allowed`. |

Use one primary button per screen section. Mobile: primary actions are full-width.

### Focus

Every interactive element shows a visible focus ring: `outline: 2px solid #000; outline-offset: 2px;`. Never remove it.

### Inputs

- 40px high, 1px `line-strong` border, `paper` background, 12px horizontal padding, 4px radius.
- Focus: border becomes 2px `ink` (adjust padding by 1px to avoid layout shift).
- Labels sit above the field, weight 500. Helper text below in `muted`.
- Error: 2px `ink` border, and below the field a message that starts with the word "Error:" and says how to fix it, for example "Error: Enter a phone number like 01712345678." Also mark the field with `aria-invalid="true"`.
- Selects, textareas, and checkboxes follow the same border rules. Checkboxes and radios are 20px squares or circles with a 1px `ink` border; checked state is a solid `ink` fill with a `paper` check mark.

### Status badges

Status is always shown as text, plus a small shape that works without color.

| Status | Badge style |
|---|---|
| Pending | Dashed 1px `ink` border, `paper` fill |
| Confirmed | Solid 1px `ink` border, `paper` fill |
| Shipped | Solid 1px `ink` border, `surface` fill |
| Delivered | `ink` fill, `paper` text |
| Returned | 2px `ink` border, `paper` fill, bold text |
| Cancelled | `surface` fill, `muted` text, no border |

Badge: 24px high, 8px horizontal padding, 12px text, weight 500, 4px radius. Settlement statuses use the same set: pending (dashed), settled (filled black), short (2px border, bold), excess (solid border).

### Tables

- No outer border and no zebra stripes. A 1px `line` rule under the header and under each row.
- Header text: 14px, weight 500, `muted`. Row height 52px. Row hover: `surface`.
- Money and quantity columns right-aligned with tabular numerals.
- On phones, each row becomes a stacked block: order number and status on the first line, then customer, total and date on the following lines, separated by a 1px rule.

### Navigation

- Sidebar: wordmark "OrderBhai" in weight 600 at the top (no logo graphic). Items are 40px high, 16px text, left-aligned. The active item has an `ink` background with `paper` text; hover uses `surface`.
- Items: Dashboard, Orders, Products, Customers, COD, Team, Settings, Billing. Hide items the role cannot use.
- Bottom of the sidebar: plan name and usage line ("Basic plan, 32 of 500 orders this month"), then the user name and a "Log out" tertiary button.

### Modals and confirmations

- Centered panel, `paper` background, 1px `ink` border, 24px padding, max width 480px, no shadow.
- Backdrop is a solid `rgba(0,0,0,0.6)` layer.
- Title, one short sentence, then buttons right-aligned: secondary on the left, primary on the right.

### Alerts and notices

Inline blocks with a 1px `ink` border and 16px padding. Important notices (limit reached, risky customer) use a 2px `ink` border and a bold first sentence. Critical blocking messages use an `ink` fill with `paper` text.

### Toasts

Bottom-left on desktop, full width at the bottom on phones. `ink` fill, `paper` text, 4px radius, disappears after 4 seconds. Message names the result: "Order OB-000123 confirmed."

### Icons

Lucide or Heroicons outline set, 20px, 1.5px stroke, `ink`. Use only in the sidebar, in buttons that benefit from one (print, add), and in empty states. Never as decoration.

### Charts (Chart.js)

- Orders per day: solid `ink` bars, no rounded corners, no gradient, grid lines `line` color, axis text `muted`, no legend when there is one series, no animation.
- Any comparison series uses `#A8A8A8`.

## Page layouts

### Dashboard

```
+-----------+--------------------------------------------------------+
| OrderBhai | Dashboard                                 [New order]  |
|           |--------------------------------------------------------|
| Dashboard | Orders today | Sales this month | Pending COD | Low stk |
| Orders    |      12      |    ৳ 84,500      |   ৳ 23,100  |    3    |
| Products  |--------------------------------------------------------|
| Customers | Orders in the last 14 days                              |
| COD       | [ bar chart ]                                           |
| Team      |--------------------------------------------------------|
| Settings  | Recent orders (table)          | Top products (list)    |
| Billing   |                                                        |
|-----------|                                                        |
| Basic plan|                                                        |
+-----------+--------------------------------------------------------+
```

The four headline metrics sit in one row separated by 1px vertical rules (not boxed cards). On phones they stack two by two.

### Orders list

Page title and primary button "New order" on one line. Below: status tabs (All, Pending, Confirmed, Shipped, Delivered, Returned, Cancelled) as text links with counts, the active one underlined with a 2px `ink` rule. Then a search field (order number, customer name, phone) and the table: Order, Customer, Items, Total, COD, Status, Date.

### Create order

Two columns on desktop:

```
+-------------------------------------+-------------------------+
| Customer                            | Summary                 |
|  Phone [______]  (notice if risky)  |  Subtotal      ৳ 2,400  |
|  Name  [______]                     |  Delivery      ৳ 100    |
|  Address [____________]             |  Discount      ৳ 0      |
|                                     |  Total         ৳ 2,500  |
| Items                               |  Advance paid  [ 0 ]    |
|  Product [select] Qty [1] ৳ 1,200 x |  To collect    ৳ 2,500  |
|  + Add item                         |  [ Save order ]         |
| Delivery charge [____] Discount [__]|                         |
| Notes [______]                      |                         |
+-------------------------------------+-------------------------+
```

On phones, the summary moves below the form and the Save button is full width. Totals update live with Alpine.js, and the server recomputes them on save.

### Order detail

Header: order number, status badge, action buttons that depend on status and role. Sections separated by 1px rules: Customer, Items, Shipment (courier, tracking code, status, simulate buttons for the mock courier), COD (expected, received, status), and a Timeline (vertical 1px line with small square markers, one entry per history row with time and user).

### COD page

A four-figure summary strip (pending, short, settled this month, oldest pending age), then the settlements table. Row action "Record payment" opens a modal with received amount, courier fee, date, and note.

### Products, customers, team

Simple table plus a create/edit form page. Product rows show a "Low stock" label in bold text (not color) when stock is at or below the threshold. Customer rows show "Risk" in bold when the return count meets the threshold.

### Billing

Three plans in a three-column table (stacked on phones): name, price in BDT per month, order limit, users, features. The current plan is marked with a 2px `ink` border and the word "Current plan". Other plans have a primary "Choose plan" button.

### Auth and landing

Centered single column, 400px wide, wordmark above the form, no illustration. The landing page is a single column: a plain headline stating what the product does, one sentence, a primary "Create your shop" button, then the plans table.

### Print pages

Black on white, no navigation, 12pt text, 1px black rules, and a clear "Amount to collect" line. Hide the Print button with `@media print`.

## Writing the interface

- Name things as the seller would say them: "Orders", "To collect", "Courier", "Returned". Avoid system words like "entity" or "record".
- Buttons name the result: "Save order", "Confirm order", "Send to courier", "Record payment".
- The same action keeps the same name everywhere, and the toast repeats it: "Confirm order" leads to "Order OB-000123 confirmed."
- Errors say what happened and what to do, never apologize, and never blame the user.
- Empty states state the next action: "No orders yet. Create your first order."
- Currency format: `৳ 1,250` (symbol, space, number with thousands separators, no decimals when zero). Dates: `10 Dec 2026`.

## Tailwind setup

If the project uses **Tailwind v4**, put this in `resources/css/app.css`:

```css
@import "tailwindcss";

@theme {
  --color-ink: #000000;
  --color-paper: #ffffff;
  --color-surface: #f5f5f5;
  --color-line: #e0e0e0;
  --color-line-strong: #757575;
  --color-muted: #5c5c5c;
  --color-disabled: #a8a8a8;
  --font-sans: "Geist", "Noto Sans Bengali", system-ui, sans-serif;
  --radius-*: initial;
  --radius: 4px;
  --shadow-*: initial;
}
```

If the project uses **Tailwind v3**, set this in `tailwind.config.js`:

```js
theme: {
  colors: {
    transparent: 'transparent',
    ink: '#000000', paper: '#ffffff', surface: '#f5f5f5',
    line: '#e0e0e0', 'line-strong': '#757575', muted: '#5c5c5c', disabled: '#a8a8a8',
  },
  boxShadow: { DEFAULT: 'none', sm: 'none', md: 'none', lg: 'none', xl: 'none', '2xl': 'none', inner: 'none' },
  borderRadius: { none: '0', DEFAULT: '4px' },
  fontFamily: { sans: ['Geist', 'Noto Sans Bengali', 'system-ui', 'sans-serif'] },
}
```

Because the palette is restricted, any use of a color utility like `bg-blue-500` produces nothing. That is intentional.

## Blade components to build first

`<x-button>`, `<x-input>`, `<x-select>`, `<x-textarea>`, `<x-label>`, `<x-field-error>`, `<x-badge>` (takes a status), `<x-table>`, `<x-modal>`, `<x-notice>`, `<x-stat>` (label and value), `<x-page-header>`, `<x-empty-state>`, `<x-money>` (formats BDT). Build every page from these so the style stays consistent.

## Accessibility and responsiveness

- All text meets WCAG AA contrast with the token list above.
- Touch targets are at least 44px on phones.
- Every input has a visible label, and every icon-only button has an `aria-label`.
- Status is never conveyed by shape or fill alone; the word is always present.
- Test every page at 375px, 768px, and 1280px wide.

## Design QA checklist (run before every phase is approved)

Run these searches in `resources/` and `app/`. Each must return nothing:

```
grep -rnE "shadow|gradient|backdrop-blur|text-(red|blue|green|yellow|orange|purple|pink|indigo|teal|emerald|rose|amber)" resources/ app/ --include=*.php --include=*.css --include=*.js
```

Then confirm by eye: no colored pixels anywhere, no boxed card grids, one primary button per section, every page readable at 375px.
