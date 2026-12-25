# FreeNetly launch kit: Product Hunt and Trustpilot

This file has the text and the steps for both platforms. The website badges
link to `PRODUCTHUNT_URL` and `TRUSTPILOT_URL` in `config/billing.php`.
The default values are placeholders until the pages are live.

---

## 1. Product Hunt

### Listing details

- **Name:** FreeNetly
- **Tagline (47 chars, limit 60):** Web control panel for Debian and Ubuntu servers
- **Alternate tagline (56 chars):** Run websites, email, DNS and backups from one dashboard
- **Website:** https://freenetly.com
- **Pricing:** Free plan with an optional paid Pro plan
- **Categories / topics:** Developer Tools, Web Hosting, Linux, SaaS, Tech
- **Logo:** use `public/brand/icon-512.png` (square, 240x240 or larger)

### Short description (about 235 chars)

FreeNetly is a web control panel for Debian and Ubuntu servers. Manage Apache
websites, MariaDB databases, email, DNS, FTP and backups in one clean dashboard.
Free plan for one server; Pro adds five server IPs, API access and priority support.

### Maker's first comment (post this right after launch)

> Hi Product Hunt! I'm the maker of FreeNetly.
>
> Setting up a fresh Debian or Ubuntu server usually means editing Apache
> configs, MariaDB users, DNS zones, FTP accounts and backup scripts by hand.
> FreeNetly puts all of that in one clean web dashboard so you can get a server
> online in minutes.
>
> What it does today:
> - Apache websites, MariaDB databases, email, DNS, FTP and backups from one panel
> - License activation bound to your server IP
> - Change your server IP yourself when you move servers, no support ticket needed
> - A License API for your own automations
>
> Pricing is simple: the Free plan covers one server IP for personal use. Pro is
> $20 per month (or $216 per year) and covers five server IPs, API access and
> priority support. Payments and invoices are handled by Polar.
>
> I'd love your feedback: which feature would make FreeNetly useful for your
> servers, and what is missing for your first install?
>
> Thanks for checking it out!

### Screenshots to upload (1270x760 or wider, PNG)

1. Home page hero: https://freenetly.com
2. Pricing page with Free and Pro cards: https://freenetly.com/pricing
3. A control panel dashboard screenshot from your own server
4. My Account page with an active license and order
5. Docs page: https://freenetly.com/docs

### Steps

1. Sign in at https://www.producthunt.com with your personal account.
2. Open https://www.producthunt.com/posts/new and connect the FreeNetly website.
3. Fill in the name, tagline, short description, topics and pricing from above.
4. Upload the logo and screenshots. Add the maker comment in the "Maker comment" box.
5. Schedule the launch for 12:01 AM Pacific Time, on a Tuesday, Wednesday or Thursday.
6. On launch day, share the post link, reply to every comment and thank voters.
7. Copy the public post URL (for example
   `https://www.producthunt.com/posts/freenetly`). Put it in `PRODUCTHUNT_URL`,
   or tell me the link and I will update the website.
8. Optional: replace the home page link with the official Product Hunt "Upvote"
   badge when the post is live.

---

## 2. Trustpilot

### Steps

1. Go to https://business.trustpilot.com and create a free business account for
   FreeNetly.
2. Add the company domain: `freenetly.com`.
3. Verify the domain. Trustpilot sends a verification email to an address on the
   domain, or gives you a DNS TXT record. Add it to your DNS panel.
4. Set the company details:
   - **Company name:** FreeNetly
   - **Website:** https://freenetly.com
   - **Category:** Web hosting company (or Software company)
   - **Support email:** support@freenetly.com
   - **Description:** FreeNetly is a web control panel for Debian and Ubuntu
     servers. Manage Apache websites, MariaDB databases, email, DNS, FTP and
     backups from one dashboard. Licenses activate on your server IP and can be
     moved to a new IP from your account.
5. Open "Invite customers" in the dashboard and copy your review link.
6. Paste the review link in the website settings (see below).
7. Reply to every review from the Trustpilot dashboard, including negative ones.

### Review invite email template

**Subject:** How is FreeNetly working for you?

**Body:**

> Hi {{customer_name}},
>
> Thanks for using FreeNetly on your server. We would like to know how it is
> going for you.
>
> Could you take one minute to write a review? Your honest feedback helps us
> improve the panel and helps other server admins choose it.
>
> Leave a review: {{review_link}}
>
> If something is not working, reply to this email or open a support ticket in
> your account and we will help you first.
>
> Thanks,
> The FreeNetly team

### Trustpilot rules and tips

- Invite all customers the same way. Do not pick only happy customers.
- Do not offer gifts, discounts or money in return for a review.
- Do not ask for positive reviews only. Ask for honest feedback.
- Send invites after a successful activation or after you solve a support ticket.
- Trustpilot's review invite widgets and TrustBox scripts depend on your
  Trustpilot plan and business unit ID. The site works with a plain review link
  today. If you want the TrustBox star widget later, give me the business unit
  ID and the embed code from your Trustpilot dashboard.

---

## 3. Where to put the links

Both links are set in `config/billing.php`:

```php
'producthunt_url' => env('PRODUCTHUNT_URL', 'https://www.producthunt.com/products/freenetly'),
'trustpilot_url' => env('TRUSTPILOT_URL', 'https://www.trustpilot.com/review/freenetly.com'),
```

On the live server, set `PRODUCTHUNT_URL` and `TRUSTPILOT_URL` in `.env`, or
tell me the real links and I will change the defaults in the code.
