"use server";
import { redirect } from "next/navigation";
import { revalidatePath } from "next/cache";
import { z } from "zod";
import { requireUser } from "@/lib/auth";

const text = (f: FormData, k: string, max = 200) => String(f.get(k) ?? "").trim().slice(0, max);

export async function toggleWishlist(form: FormData) {
  const { user, supabase } = await requireUser("/shop");
  const id = z.string().uuid().parse(form.get("product_id"));
  const match = { user_id: user.id, product_id: id };
  const { data } = await supabase.from("wishlists").select("product_id").match(match).maybeSingle();
  if (data) await supabase.from("wishlists").delete().match(match);
  else await supabase.from("wishlists").insert(match);
  revalidatePath("/account");
}

export async function saveProfile(form: FormData) {
  const { user, supabase } = await requireUser();
  await supabase.from("profiles").update({ full_name: text(form, "full_name", 100), phone: text(form, "phone", 20) }).eq("id", user.id);
  revalidatePath("/account");
}

export async function deleteAddress(form: FormData) {
  const { supabase } = await requireUser();
  await supabase.from("shipping_addresses").delete().eq("id", text(form, "id"));
  revalidatePath("/account");
}

export async function openTicket(form: FormData) {
  const { user, supabase } = await requireUser();
  const subject = text(form, "subject"), message = text(form, "message", 2000);
  if (subject && message) await supabase.from("support_tickets").insert({ user_id: user.id, subject, message });
  revalidatePath("/account");
}

export async function writeReview(form: FormData) {
  const slug = text(form, "slug");
  const { user, supabase } = await requireUser(`/products/${slug}`);
  const row = { rating: Number(form.get("rating")), body: text(form, "body", 2000) };
  const product_id = text(form, "product_id");
  const existing = await supabase.from("reviews").select("id").match({ user_id: user.id, product_id }).maybeSingle();
  const { error } = existing.data
    ? await supabase.from("reviews").update(row).eq("id", existing.data.id)
    : await supabase.from("reviews").insert({ ...row, user_id: user.id, product_id });
  redirect(`/products/${encodeURIComponent(slug)}?review=${error ? "refused" : "sent"}`);
}
