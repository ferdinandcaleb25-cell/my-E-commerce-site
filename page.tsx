import Link from "next/link";
import { requireUser } from "@/lib/auth";
import { adminClient } from "@/lib/supabase/admin";
import { logout } from "@/app/auth/actions";
import { deleteAddress, openTicket, saveProfile } from "./actions";
import { Field, button, input } from "@/components/AuthForm";
import { naira } from "@/lib/utils";

export const metadata = { title: "My account" };
const Section = ({ title, children }: { title: string; children: React.ReactNode }) => (
  <section className="space-y-3 rounded-2xl bg-white p-5 shadow-card">
    <h2 className="font-display text-xl font-bold">{title}</h2>{children}
  </section>
);

export default async function Account() {
  const { user, supabase } = await requireUser();
  const mine = { column: "user_id", id: user.id };
  const [profile, orders, access, wishes, addresses, tickets, role] = await Promise.all([
    supabase.from("profiles").select("full_name,phone").eq("id", user.id).single(),
    supabase.from("orders").select("id,status,total_kobo,created_at,order_items(title,quantity),shipments(carrier,tracking_number)").eq(mine.column, mine.id).order("created_at", { ascending: false }),
    supabase.from("product_access").select("product_id").eq(mine.column, mine.id),
    supabase.from("wishlists").select("products(title,slug)").eq(mine.column, mine.id),
    supabase.from("shipping_addresses").select("*").eq(mine.column, mine.id),
    supabase.from("support_tickets").select("id,subject,reply,status").eq(mine.column, mine.id).order("created_at", { ascending: false }),
    supabase.from("admin_roles").select("role").eq(mine.column, mine.id).maybeSingle(),
  ]);
  // File paths are private, so only fetch labels for products this user owns.
  const owned = (access.data ?? []).map((a) => a.product_id);
  const { data: library } = owned.length
    ? await adminClient().from("products").select("id,title,product_files(id,label)").in("id", owned)
    : { data: [] };

  return (
    <main className="mx-auto max-w-3xl space-y-5 px-4 py-10">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h1 className="font-display text-3xl font-extrabold">Hello, {profile.data?.full_name || user.email}</h1>
        <div className="flex gap-4">
          {role.data && <Link href="/admin" className="underline">Admin</Link>}
          <form action={logout}><button className="underline">Log out</button></form>
        </div>
      </div>

      <Section title="My library and downloads">
        {!library?.length && <p>Digital purchases appear here after payment.</p>}
        {library?.map((p: any) => (
          <div key={p.id}><p className="font-semibold">{p.title}</p>
            {p.product_files.map((f: any) => <a key={f.id} href={`/api/downloads/${f.id}`} className="mr-4 inline-block py-2 text-brand underline">Download {f.label}</a>)}
          </div>
        ))}
      </Section>

      <Section title="My orders">
        {!orders.data?.length && <p>No orders yet.</p>}
        {orders.data?.map((o: any) => {
          const ship = Array.isArray(o.shipments) ? o.shipments[0] : o.shipments;
          return (
            <div key={o.id} className="border-b pb-3 text-sm">
              <p className="font-semibold">{new Date(o.created_at).toLocaleDateString("en-NG")} · {naira(o.total_kobo)} · {o.status}</p>
              <p>{o.order_items.map((i: any) => `${i.title} × ${i.quantity}`).join(", ")}</p>
              {ship && <p>Tracking: {ship.carrier} {ship.tracking_number}</p>}
              <p className="opacity-60">Order {o.id}</p>
            </div>
          );
        })}
      </Section>

      <Section title="Wishlist">
        {!wishes.data?.length && <p>Nothing saved yet.</p>}
        {wishes.data?.map((w: any) => w.products && <Link key={w.products.slug} href={`/products/${w.products.slug}`} className="block underline">{w.products.title}</Link>)}
      </Section>

      <Section title="Saved addresses">
        {!addresses.data?.length && <p>Addresses are saved when you check out.</p>}
        {addresses.data?.map((a) => (
          <form key={a.id} action={deleteAddress} className="flex justify-between gap-3 text-sm">
            <input type="hidden" name="id" value={a.id} />
            <span>{a.full_name}, {a.line1}, {a.city}, {a.state}</span><button className="underline">Delete</button>
          </form>
        ))}
      </Section>

      <Section title="Account settings">
        <form action={saveProfile} className="space-y-3">
          <Field label="Full name" name="full_name" defaultValue={profile.data?.full_name} />
          <Field label="Phone" name="phone" defaultValue={profile.data?.phone ?? ""} />
          <button className={button}>Save</button>
        </form>
        <Link href="/reset-password" className="underline">Change password</Link>
      </Section>

      <Section title="Support">
        {tickets.data?.map((t) => <p key={t.id} className="text-sm"><b>{t.subject}</b> ({t.status}){t.reply && <> — {t.reply}</>}</p>)}
        <form action={openTicket} className="space-y-3">
          <Field label="Subject" name="subject" required />
          <textarea name="message" required aria-label="Message" rows={4} className={`${input} py-2`} />
          <button className={button}>Send</button>
        </form>
      </Section>
    </main>
  );
}
