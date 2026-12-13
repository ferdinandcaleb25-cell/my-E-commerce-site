# Student Hub

## Status
Tested: database rules and payment logic on PostgreSQL (with a stand-in for Supabase), and a few security helpers.
**Not yet run:** the website itself, and real Supabase, Paystack and Resend connections.

## 1. Create the app
    npx create-next-app@16 student-hub --yes --use-npm --no-cache-components --no-agent-feedback
    cd student-hub
    npm install @supabase/supabase-js @supabase/ssr framer-motion lucide-react zod
Copy everything from this zip into that folder, replacing files.

## 2. Supabase (database, login, file storage)
1. Create a project at supabase.com.
2. SQL Editor: run `supabase/migrations/0001_init.sql`, then `0002_storage.sql`. Do NOT run anything in `supabase/tests` there.
3. Copy `.env.example` to `.env.local`. Fill in the project URL, the anon (publishable) key and the service_role (secret) key.
4. Authentication > URL Configuration: set Site URL to http://localhost:3000.
5. Authentication > Email templates, change the links:
   - Confirm signup: `{{ .SiteURL }}/auth/confirm?token_hash={{ .TokenHash }}&type=email`
   - Reset password: `{{ .SiteURL }}/auth/confirm?token_hash={{ .TokenHash }}&type=recovery`

## 3. Run
    npm run dev
    npm run build     (must finish without errors before deploying)

## 4. Make yourself admin
Register on the site, confirm the email, then run in the SQL Editor:

    insert into admin_roles (user_id, role) select id, 'super_admin' from profiles where email = 'YOUR_EMAIL';

Then open /admin.

Other staff: same command with 'administrator', 'product_manager' or 'customer_support'.

## 5. Paystack
Put your TEST secret key (sk_test_...) in `PAYSTACK_SECRET_KEY`. After deploying, set the webhook URL in Paystack to
`https://YOUR-DOMAIN/api/paystack/webhook`. Use the live key only after the checklist passes.

## 6. Resend (email)
Add `RESEND_API_KEY`, verify your domain in Resend, and set `EMAIL_FROM`. Also set Resend as the SMTP server in Supabase
Authentication settings so confirmation and reset emails carry your brand.

## 7. GitHub and Vercel
    git add . && git commit -m "Student Hub" 
Create an empty GitHub repository, push to it, and import it at vercel.com. Add every variable from `.env.local`,
with `NEXT_PUBLIC_SITE_URL` set to your live address. Redeploy after changing variables. Update Supabase's Site URL.

## Test before selling (use Paystack test mode)
- [ ] Register, confirm email, log in, reset password
- [ ] Add a delivery area, a physical product with stock and a digital product with a file
- [ ] Buy both; the order shows "paid" once and stock drops once
- [ ] Download works for the buyer; the same link fails for another account
- [ ] Close the browser right after paying: the webhook still marks it paid
- [ ] A normal account cannot open /admin
- [ ] Check every page on an Android phone

## Not built yet
Video course player and progress, Stripe, product bundles, product variants, referrals, loyalty points, affiliate and
third-party sellers, newsletter campaigns, search suggestions, recommended/trending rails, featured authors,
review and profile photos, staff management screen, privacy/terms/refund pages.
