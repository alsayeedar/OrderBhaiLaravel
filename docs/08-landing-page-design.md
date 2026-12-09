# 08. Landing Page Design

The landing page is the first thing faculty, sellers, and reviewers see. It must explain the product in five seconds, prove it works, and make "Create your shop" the obvious next step. It follows `05-ui-design-guide.md` exactly: black and white, flat, no shadows, no gradients, no colors. Where this file is more specific than the design guide, this file wins for the landing page only.

## Design plan

**Subject:** OrderBhai, a multi-tenant order manager for Bangladeshi Facebook and Instagram sellers.
**Audience:** a seller with 20 to 500 orders a month, usually on a phone; secondarily a faculty reviewer judging a SaaS project.
**Primary job:** get the visitor to create a shop. The page also has to show that the product is real.

**The memorable element:** an interactive order card in the hero. The visitor steps one order through its whole life (confirm, send to courier, delivered, courier payment recorded) and watches the line "Courier owes you" change. It shows the product's headline feature in ten seconds, with no screenshot and no illustration. Everything else on the page stays quiet so this one thing stands out.

**Principles**
1. Say what the product does in plain words, in the seller's own vocabulary.
2. Show the real product (the working demo and true screenshots), never decoration.
3. Structure through whitespace and 1px rules, not boxed card grids.
4. One inverted (black) band on the whole page, used for the cash-on-delivery section, to give the page rhythm.
5. Every claim on the page must be true of the built product (see "Honesty rules").

## Page structure

```
Header           wordmark | How it works  Plans  FAQ | EN/বাংলা  Log in  [Create your shop]
Hero             headline + subline + CTAs  |  interactive order card
Problem          "Today" vs "With OrderBhai" comparison
How it works     4 steps (a real sequence, so numbering is correct)
Product views    3 real screenshots in 1px frames
Features         ruled list of 6 features (not cards)
COD section      black band: the reconciliation ledger
Who it's for     3 short lines
Plans            3-column plans table
FAQ              6 questions, native details/summary
Final call       one headline, one button
Footer           wordmark, links, course credit
```

Section spacing: 96px between sections on desktop, 64px on phones. Sections are separated by a 1px `line` rule, except the black COD band and the final call.

## Layout rules

- Container: max width 1120px, 24px side padding on phones, 32px on desktop. Left-aligned throughout (centering is allowed only for the final call).
- 12-column grid on desktop. Hero: text 6 columns, demo 5 columns, 1 column gap. On phones everything stacks: text first, then the demo.
- Header is 64px high, sticky, `paper` background, 1px `line` rule under it. No scroll effects.
- No full-bleed images and no background patterns.

## Typography (landing scale)

| Role | Size / line-height | Weight | Notes |
|---|---|---|---|
| Hero headline | `clamp(2.25rem, 5vw, 3.75rem)` / 1.08 | 600 | tracking `-0.02em`, max 16 words |
| Section headline | `clamp(1.75rem, 3vw, 2.5rem)` / 1.15 | 600 | tracking `-0.015em` |
| Lead paragraph | 20px / 30px | 400 | `muted` is not used here; use `ink` |
| Body | 16px / 26px | 400 | lines under 70 characters |
| Feature title | 18px / 26px | 600 | |
| Small | 14px / 20px | 400 | |

- Bangla text uses line-height 1.5 for headlines and 1.7 for body, because Bengali script needs more vertical room. Set `:lang(bn)` rules for this.
- Sentence case only. No all-caps labels, no small labels above headlines, no highlighting a single word of a headline.
- Do not use a monospace font anywhere on the page.

## Copy (English, ready to use)

Keep sentences short and plain. Replace nothing with marketing filler.

### Hero

- **Headline:** Know where every order is and what every courier owes you.
- **Subline:** OrderBhai helps Facebook and Instagram sellers in Bangladesh record orders, send parcels to couriers, and track cash on delivery. Start free with 50 orders a month.
- **Primary button:** Create your shop
- **Secondary button:** See how it works (scrolls to the steps section)
- **Under the buttons (small):** Built for sellers who take orders on Facebook, Messenger, and Instagram.

Bangla headline for the language switcher: **কোন অর্ডার কোথায়, আর কুরিয়ারের কাছে কত টাকা পাওনা, এক নজরে জানুন।**
Bangla subline: **ফেসবুক ও ইনস্টাগ্রাম বিক্রেতারা অর্ডার লিখে রাখতে, কুরিয়ারে পার্সেল পাঠাতে এবং ক্যাশ অন ডেলিভারির হিসাব রাখতে পারেন। মাসে ৫০টি অর্ডার পর্যন্ত বিনামূল্যে শুরু করুন।**

### Problem section

- **Headline:** Orders in chats and notebooks get lost.
- **Left pane, "Today":** a plain list that looks like a seller's notes, in muted text, with the gaps real notes have:
  - `Rahima apu, 2 red kurti, Mirpur, paid?`
  - `01712... sent yesterday?`
  - `Karim, returned? who pays delivery?`
  - `Courier said 14,500 pending, I think 17,200`
- **Right pane, "With OrderBhai":** a small clean table (three rows) with order number, customer, total, and a status badge, followed by the line "Courier owes you ৳ 17,200".
- **Closing sentence under both panes:** The same shop, with every order, parcel, and payment in one place.

### How it works (numbered, because it is a sequence)

1. **Add the order.** Type the customer's phone and address, pick the products, and enter the delivery charge. OrderBhai works out how much the courier should collect.
2. **Confirm and pack.** Confirming checks and updates your stock. Print the invoice and packing slip for your packer.
3. **Send to the courier.** Send the parcel to your courier and track it. Delivered and returned parcels update by themselves.
4. **Collect your money.** When a parcel is delivered, the cash the courier owes you appears. Record the payment and see at once if any amount is short.

Under the steps, link: "Create your shop" (tertiary button).

### Product views (three real screenshots)

Captions in sentence case:
- "The dashboard shows today's orders, sales, and cash still owed."
- "The order page shows the whole story, from pending to delivered."
- "The cash on delivery page lists every payment you are waiting for."

### Features (ruled list, two columns on desktop)

| Title | Description |
|---|---|
| Cash on delivery tracking | See what each courier owes you, record payments, and spot shortfalls. |
| Return history | Get a warning before you ship to a customer who often returns parcels. |
| Courier dispatch | Send confirmed orders to your courier and follow delivery status. |
| Stock that updates itself | Stock drops when you confirm and comes back when you cancel. |
| Your whole team | Give owners, managers, staff, and packers the access each one needs. |
| Invoices and packing slips | Print a clean invoice and a slip with the amount to collect. |

Each feature is a row: title in weight 600 on the left, description on the right, 1px rule under the row. No icons required (optional: one 20px outline icon per row, nothing larger).

### Cash on delivery band (black background, white text)

- **Headline:** Stop guessing what the courier owes you.
- **Body:** After every delivery, OrderBhai records the cash to collect. When the courier pays, enter the amount and the courier fee. If the numbers do not match, the order is marked short.
- **Ledger (right side or below on phones):** a ruled list on the black background with white text and white 1px rules:

```
Expected from courier        ৳ 2,500
Courier fee                  ৳ 120
You should receive           ৳ 2,380
You received                 ৳ 2,380
Difference                   ৳ 0       Settled
```

Use tabular numerals, right-aligned amounts. Inside the band, buttons invert (white fill, black text).

### Who it's for

Three short lines separated by 1px rules:
- Page sellers who take orders in Messenger and comments.
- Home-based businesses that deliver by courier.
- Small teams that share the work of entering, packing, and shipping.

### Plans

Pull plan data from the database (the `plans` table), so the page can never disagree with the product.

| | Free | Basic | Pro |
|---|---|---|---|
| Price | ৳0 per month | ৳499 per month | ৳999 per month |
| Orders per month | 50 | 500 | Unlimited |
| Team members | 1 | 3 | 10 |
| Courier dispatch | Not included | Included | Included |
| Dashboard charts and top products | Not included | Not included | Included |
| Button | Start free | Choose Basic | Choose Pro |

- Show Basic with a 2px `ink` border and the words "Good for growing shops". Do not use "Most popular", because there is no data behind it.
- All buttons link to `/register?plan={slug}`; registration pre-selects the plan (paid plans go through the mock checkout after registration).
- Under the table: "No card needed to start. Change your plan any time."

### FAQ (native `<details>` and `<summary>`, no JavaScript)

1. **Do I need a website?** No. OrderBhai is for sellers who take orders through Facebook, Messenger, or Instagram.
2. **Which couriers can I use?** List only what is built. If only the demo courier works, write: "Courier dispatch is available with our built-in demo courier, and real courier connections are being added, starting with Steadfast."
3. **Is my shop's data private?** Yes. Every shop has its own workspace, and one shop can never see another shop's orders, customers, or products.
4. **Can my team use it?** Yes. Add managers, staff, and packers, each with their own login and access.
5. **What happens when I reach my order limit?** You can keep viewing everything. To add more orders that month, upgrade your plan.
6. **Can I use it on my phone?** Yes. Every page works on a phone screen.

### Final call

- **Headline:** Start with 50 free orders a month.
- **Button:** Create your shop
- Centered, on `paper` background, with a 1px rule above.

### Footer

Wordmark, links (Plans, FAQ, Log in, Create your shop), and a credit line: "A Software Development III project at Northern University Bangladesh." Add the team name and member names once decided. No social icons.

## Hero interactive demo

A bordered order card that moves one order through its life. User-triggered only; nothing animates by itself.

### Behavior

| Step | Status shown | Button | What changes |
|---|---|---|---|
| 0 | Pending | Confirm order | Note: "Stock is checked when you confirm." |
| 1 | Confirmed | Send to courier | Note: "Stock updated: 6 left." |
| 2 | Shipped | Mark delivered | Tracking code appears. Note: "The courier will collect ৳ 2,500." |
| 3 | Delivered | Record payment | "Courier owes you" shows ৳ 2,500 |
| 4 | Settled | Start over | Shows received ৳ 2,380 after a ৳ 120 courier fee; "Courier owes you" returns to ৳ 0 |

The status badge uses the badge styles from the design guide (dashed, solid, grey fill, black fill). When the step changes, update the text instantly; no transition. The button gets focus again so keyboard users can keep pressing Enter. Announce each change to screen readers with `aria-live="polite"` on the status and owed-amount regions.

### Reference implementation (Blade with Alpine.js)

Place in `resources/views/landing/partials/order-demo.blade.php`. Define `.badge`, `.badge-pending`, `.badge-confirmed`, `.badge-shipped`, `.badge-delivered`, and `.badge-settled` in `app.css` using the status rules from the design guide.

```html
<div x-data="orderDemo()" class="border border-ink bg-paper text-ink">
  <div class="flex items-start justify-between gap-4 border-b border-line p-4">
    <div>
      <p class="font-semibold">Order OB-000124</p>
      <p class="text-sm text-muted">Rahima Akter, Mirpur 10, Dhaka</p>
    </div>
    <span class="badge" :class="current.badge" aria-live="polite" x-text="current.label"></span>
  </div>

  <dl class="divide-y divide-line px-4 text-sm">
    <div class="flex justify-between py-3"><dt>Cotton kurti, red, 2 pieces</dt><dd class="tabular-nums">৳ 2,400</dd></div>
    <div class="flex justify-between py-3"><dt>Delivery charge</dt><dd class="tabular-nums">৳ 100</dd></div>
    <div class="flex justify-between py-3 font-semibold"><dt>To collect from the buyer</dt><dd class="tabular-nums">৳ 2,500</dd></div>
  </dl>

  <p class="border-t border-line px-4 py-3 text-sm" x-text="current.note"></p>

  <div class="flex items-end justify-between gap-4 border-t border-ink p-4">
    <div aria-live="polite">
      <p class="text-sm font-medium">Courier owes you</p>
      <p class="text-3xl font-semibold tabular-nums" x-text="'৳ ' + owed.toLocaleString('en-US')"></p>
    </div>
    <button type="button" x-ref="next" @click="advance()" class="btn-primary" x-text="current.action"></button>
  </div>
</div>

<script>
  function orderDemo() {
    return {
      step: 0,
      steps: [
        { label: 'Pending',   badge: 'badge-pending',   action: 'Confirm order',    note: 'Stock is checked when you confirm.', owed: 0 },
        { label: 'Confirmed', badge: 'badge-confirmed', action: 'Send to courier',  note: 'Stock updated: 6 left.', owed: 0 },
        { label: 'Shipped',   badge: 'badge-shipped',   action: 'Mark delivered',   note: 'Tracking code BD48210377. The courier will collect ৳ 2,500.', owed: 0 },
        { label: 'Delivered', badge: 'badge-delivered', action: 'Record payment',   note: 'Delivered. The cash is now waiting for you.', owed: 2500 },
        { label: 'Settled',   badge: 'badge-settled',   action: 'Start over',       note: 'Received ৳ 2,380 after a ৳ 120 courier fee. Nothing is short.', owed: 0 },
      ],
      get current() { return this.steps[this.step]; },
      get owed() { return this.current.owed; },
      advance() {
        this.step = this.step === this.steps.length - 1 ? 0 : this.step + 1;
        this.$nextTick(() => this.$refs.next.focus());
      },
    };
  }
</script>
```

The demo uses sample data only and never calls the server. The sample figures must stay consistent with the ledger in the black band (৳ 2,500 expected, ৳ 120 fee, ৳ 2,380 received).

## Screenshots

- After Phase 5, take screenshots of the real seeded demo shop at a 1440px-wide window: dashboard, an order detail page, and the COD page.
- Show them in a 1px `ink` frame with no browser chrome, no device frame, and no shadow. Add a caption below each (see the copy above).
- Provide a 2x image, compressed (WebP with PNG fallback), with width and height attributes to prevent layout shift, and meaningful `alt` text describing what the screen shows.
- On phones the screenshots scroll horizontally inside their frame (`overflow-x: auto`) or are cropped to the most important region; never shrink them until the text is unreadable.

## Language switcher

- Toggle in the header: "EN" and "বাংলা". Store the choice in the session and use Laravel localization (`lang/en/landing.php`, `lang/bn/landing.php`).
- All landing copy goes through `__('landing.key')`. The Bangla strings above are the starting point; have a Bangla speaker review the final text.
- The active language is shown with an underline (2px `ink` rule), the inactive one as plain text.

## Optional: demo access for reviewers

A "Try the demo" tertiary button next to "Create your shop" that logs the visitor into the seeded Demo Boutique as the owner, so a reviewer can explore without registering.

- Enable only when `DEMO_MODE=true` in `.env`, and never in a real production setup.
- Implement as a `POST /demo-login` route (not a GET link) that logs in the seeded owner account.
- Add a scheduled command that re-seeds the demo shop nightly, so reviewers always see clean data.
- Show a notice inside the app while demo mode is on: "You are using the demo shop. Changes are reset every night."

## Honesty rules

- No fake testimonials, customer logos, user counts, ratings, or "trusted by" claims. A course project does not have them, and invented ones damage credibility.
- Mention a courier by name only if that driver is really built and tested. Do not show other courier logos.
- Do not claim SMS, Messenger import, or real payment gateways unless they exist.
- Plan prices and limits come from the database, never typed by hand.

## SEO and sharing

- `<title>`: OrderBhai: order and cash-on-delivery manager for online sellers
- Meta description (under 160 characters): Record orders, send parcels to couriers, and track cash on delivery. Built for Facebook and Instagram sellers in Bangladesh.
- One `<h1>` (the hero headline), then `<h2>` per section, in order.
- Open Graph image: a flat 1200 by 630 image, white background, black wordmark and the hero headline. No shadow or color.
- Add a favicon that is a black square with a white "O" (flat, no effects).

## Performance and accessibility targets

- Lighthouse on mobile: Performance 90+, Accessibility 100, Best Practices 95+, SEO 100.
- JavaScript on this page: Alpine.js and the demo only. No carousels, no animation libraries.
- Preload the one Geist weight used above the fold, set `font-display: swap`, and keep the hero free of images so the headline paints first.
- Keyboard: every control reachable in a logical order, visible 2px focus ring, "skip to content" link as the first focusable element.
- `prefers-reduced-motion`: the page has no motion, so nothing extra is needed. Keep it that way.
- Test at 375px, 768px, and 1280px wide. No horizontal scrolling except inside the screenshot frames.

## Build instructions for the agent

1. Create `resources/views/landing/index.blade.php` and one partial per section under `resources/views/landing/partials/`.
2. Route `/` to a `LandingController@index` that passes the active plans from the database to the view.
3. Build the hero demo first and get it working before the other sections.
4. Add `lang/en/landing.php` and `lang/bn/landing.php`, and the language switch route.
5. Build the plans table from the `plans` model; add the `?plan=` handling to registration.
6. Add the screenshots last, after the app is complete and seeded.
7. Run the design QA grep from `05-ui-design-guide.md` and the Lighthouse checks above.

## Acceptance criteria

- The headline, subline, and "Create your shop" button are visible without scrolling on a 375px by 667px screen.
- The hero demo runs all five steps with mouse and keyboard, and the "Courier owes you" figure matches the table above.
- The black COD band is the only dark section on the page.
- No shadows, gradients, or colors anywhere (QA grep returns nothing).
- Plans shown on the page match the database; changing a price in the seeder changes the page.
- English and Bangla versions both render without broken characters or overflow.
- No claim on the page describes a feature that is not built.
- Lighthouse targets are met on mobile.
