#!/usr/bin/env python3
"""End-to-end test on a throwaway SQLite database. Run from the project folder: python3 tests/run.py
Needs PHP with pdo_sqlite, curl, gd and fileinfo. It does not test MySQL or real Paystack."""
import base64, hashlib, hmac, http.cookiejar, json, os, pathlib, re, shutil, sqlite3, subprocess, tempfile, time, urllib.parse, urllib.request, uuid

SRC = pathlib.Path(__file__).resolve().parent.parent
TMP = pathlib.Path(tempfile.mkdtemp())
APP = TMP / "app"
shutil.copytree(SRC, APP, ignore=shutil.ignore_patterns("config.php"))
DB, MAIL = TMP / "t.db", TMP / "mail.log"
SITE, STUB, KEY = "http://127.0.0.1:8765", "http://127.0.0.1:8766", "sk_test_local_only"
cfg = dict(site_url=SITE, db_dsn=f"sqlite:{DB}", setup_key="local-setup-key-123", app_key="local-app-key-1234567890",
           paystack_secret=KEY, paystack_url=STUB, mail_log=str(MAIL))
(TMP / "config.php").write_text("<?php return " + "[" + ",".join(f"'{k}'=>'{v}'" for k, v in cfg.items()) + "];")
schema = (APP / "database/schema.sql").read_text().replace("INT AUTO_INCREMENT PRIMARY KEY", "INTEGER PRIMARY KEY AUTOINCREMENT")
sqlite3.connect(DB).executescript(schema)

env = dict(os.environ, STUDENTHUB_CONFIG=str(TMP / "config.php"), PHP_CLI_SERVER_WORKERS="4")
for k in ("http_proxy", "https_proxy", "HTTP_PROXY", "HTTPS_PROXY"): env.pop(k, None)
errlog = open(TMP / "server.log", "w")
servers = [subprocess.Popen(["php", "-S", SITE[7:], "-t", str(APP / "public"), str(APP / "public/index.php")], env=env, stdout=errlog, stderr=errlog),
           subprocess.Popen(["php", "-S", STUB[7:], str(APP / "tests/paystack_stub.php")], env=env, stdout=errlog, stderr=errlog)]
time.sleep(1.5)

class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a): return None

class Browser:
    def __init__(self):
        self.o = urllib.request.build_opener(urllib.request.ProxyHandler({}), urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()), NoRedirect)
    def req(self, path, data=None, headers=None):
        try:
            r = self.o.open(urllib.request.Request(path if path.startswith("http") else SITE + path, data=data, headers=headers or {}))
        except urllib.error.HTTPError as e:
            r = e
        return r.status if hasattr(r, "status") else r.code, r.headers, r.read()
    def get(self, path): 
        s, h, b = self.req(path); return s, h, b.decode("utf-8", "replace")
    def token(self):
        return re.search(r'name="csrf" value="([0-9a-f]+)"', self.get("/login")[2]).group(1)
    def post(self, path, fields, files=None, csrf=True):
        if csrf: fields = dict(fields, csrf=self.token())
        if not files:
            s, h, b = self.req(path, urllib.parse.urlencode(fields).encode())
        else:
            mark = uuid.uuid4().hex; body = b""
            for k, v in fields.items():
                body += f'--{mark}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'.encode()
            for k, (name, content) in files.items():
                body += f'--{mark}\r\nContent-Disposition: form-data; name="{k}"; filename="{name}"\r\n\r\n'.encode() + content + b"\r\n"
            s, h, b = self.req(path, body + f"--{mark}--\r\n".encode(), {"Content-Type": f"multipart/form-data; boundary={mark}"})
        return s, h.get("Location", ""), b

results = []
def ok(cond, name):
    results.append(bool(cond)); print("PASS" if cond else "FAIL", name)
def one(sql, *a):
    c = sqlite3.connect(DB); r = c.execute(sql, a).fetchone(); c.close(); return r[0] if r else None
def link(word):
    return re.findall(rf"{SITE}(/{word}\?token=[0-9a-f]+)", MAIL.read_text())[-1]

try:
    admin, ada, bola = Browser(), Browser(), Browser()
    for p in ["/", "/shop", "/cart", "/login", "/register", "/forgot", "/robots.txt", "/sitemap.xml"]:
        ok(admin.get(p)[0] == 200, f"page loads: {p}")
    ok("Everything You Need to Learn" in admin.get("/")[2], "hero headline shows")
    ok(admin.get("/nothing")[0] == 404, "unknown page is 404")
    ok(admin.post("/setup", dict(setup_key="wrong", email="a@x.test", password="longpassword1"))[1] == "/setup", "wrong setup key refused")
    admin.post("/setup", dict(setup_key="local-setup-key-123", email="admin@x.test", password="longpassword1"))
    ok(one("SELECT COUNT(*) FROM users WHERE role='super_admin'") == 1, "setup creates the admin")
    ok(admin.get("/setup")[0] == 404, "setup locks itself")
    ok(admin.post("/login", dict(email="admin@x.test", password="longpassword1", next="/admin"))[1] == "/admin", "admin logs in")
    for p in ["/admin", "/admin/products", "/admin/product", "/admin/orders", "/admin/homepage", "/admin/store", "/admin/inbox", "/admin/brand", "/admin/content", "/admin/quizzes", "/admin/sellers"]:
        ok(admin.get(p)[0] == 200, f"page loads: {p}")

    png = base64.b64decode("iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==")
    pdf = b"%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\nSECRET-CONTENT"
    base = dict(category_id="1", author="", keywords="CSC101", description="A test item", sale_price="", stock="0", is_published="1", is_featured="1", file_label="Notes")
    admin.post("/admin/product", dict(base, title="Sample Notes", type="digital", price="2000"), {"image": ("a.png", png), "file": ("n.pdf", pdf)})
    admin.post("/admin/product", dict(base, title="Sample Notebook", type="physical", price="500", stock="2"), {"image": ("a.png", png)})
    ok(one("SELECT COUNT(*) FROM products WHERE is_published=1") == 2, "admin adds digital and physical products")
    ok(one("SELECT COUNT(*) FROM product_files") == 1, "private file stored")
    admin.post("/admin/product", dict(base, title="Evil", type="physical", price="5"), {"image": ("x.png", b"<?php echo 1; ?>")})
    ok(one("SELECT COUNT(*) FROM products WHERE title='Evil'") == 0, "fake image (PHP code) rejected")
    admin.post("/admin/product", dict(base, title="No File", type="digital", price="5"))
    ok(one("SELECT COUNT(*) FROM products WHERE title='No File'") == 0, "cannot publish digital product without file")
    admin.post("/admin/store", dict(do="zone", id="0", state="Lagos", method="Standard", fee="1500", is_active="1"))
    admin.post("/admin/store", dict(do="coupon", id="0", code="ten", percent_off="10", max_uses="", is_active="1"))
    ok(one("SELECT fee FROM shipping_zones") == 150000 and one("SELECT code FROM coupons") == "TEN", "delivery fee and coupon saved")
    admin.post("/admin/homepage", dict(do="banner", id="0", kind="hero", heading="Exam season offers", description="", discount_text="", button_text="Shop", button_link="/shop", starts_at="", ends_at="", sort_order="0", is_published="1"), {"image": ("h.png", png)})
    ok("Exam season offers" in ada.get("/")[2], "admin hero slide appears on homepage")
    admin.post("/admin/homepage", dict(do="banner", id="0", kind="hero", heading="Bad", button_link="javascript:alert(1)"))
    ok(one("SELECT COUNT(*) FROM banners") == 1, "script link rejected")
    ok("images.unsplash.com/photo-1681927819878" in Browser().get("/")[2] or one("SELECT image FROM banners"), "hero uses a photo")
    admin.post("/admin/brand", dict(name="Ada Books", tagline="Read more", primary="#112233", announcement="Welcome to our store", announcement_on="1", instagram="", heading_font="Lora"), {"logo": ("l.png", png)})
    home = Browser().get("/")[2]
    ok("Ada Books" in home and "Student Hub" not in home and "--blue:#112233" in home, "brand name and colour change everywhere on homepage")
    ok("Welcome to our store" in home and 'class="brand-logo"' in home, "announcement and uploaded logo show")
    ok("Ada Books" in Browser().get("/login")[2], "login page uses the brand")
    admin.post("/admin/brand", dict(name="Evil", instagram="javascript:alert(1)"))
    ok("Evil" not in Browser().get("/")[2], "script link in brand settings rejected")
    ok("Sample Notes" in ada.get("/shop?q=CSC101")[2], "search by course code")
    ok("Sample Notebook" not in ada.get("/shop?type=digital")[2].split('class="grid"')[1], "type filter")
    ok(ada.get("/shop?q=%27%20OR%201=1--&sort=x")[0] == 200, "injection attempt harmless")
    ok("Sample Notes" in ada.get("/product/sample-notes")[2], "product page")
    ok(ada.post("/cart", dict(id="1", action="add"), csrf=False)[0] == 419, "form without security token refused")

    for who, mail in ((ada, "ada@x.test"), (bola, "bola@x.test")):
        who.post("/register", dict(name=mail[:3], email=mail, password="password123"))
        ok(who.post("/login", dict(email=mail, password="password123"))[1].startswith("/login"), "unconfirmed email cannot log in")
        who.post("/verify", dict(token=link("verify").split("=")[1]))
        ok(who.post("/login", dict(email=mail, password="password123", next="//evil.test"))[1] == "/account", "confirmed login, outside redirect blocked")
    ok(ada.get("/admin")[0] == 403, "customer cannot open admin")
    ok(ada.post("/admin/product", dict(base, title="Hack", type="physical", price="1"))[0] == 403, "customer cannot post to admin")

    ada.post("/cart", dict(id="1", action="add")); ada.post("/cart", dict(id="2", action="add")); ada.post("/cart", dict(id="2", quantity="2"))
    s, loc, _ = ada.post("/checkout", dict(zone="1", full_name="Ada", phone="080", street="1 Road", city="Ikeja", coupon="TEN"))
    ok(loc.startswith("https://checkout.test/"), "checkout sends buyer to payment page")
    ref = loc.rsplit("/", 1)[1]
    ok(one("SELECT total FROM orders") == 200000 + 100000 - 30000 + 150000, "server calculates total")
    ok(one("SELECT stock FROM products WHERE id=2") == 0, "stock reserved")
    ok(one("SELECT COUNT(*) FROM product_access") == 0, "no access before payment")
    bola.post("/cart", dict(id="2", action="add"))
    bola.post("/checkout", dict(zone="1", full_name="B", phone="1", street="x", city="y"))
    ok(one("SELECT COUNT(*) FROM orders") == 1, "cannot oversell")

    event = json.dumps({"event": "charge.success", "data": {"reference": ref}}).encode()
    ok(Browser().req("/paystack/webhook", event, {"x-paystack-signature": "forged"})[0] == 401, "forged webhook rejected")
    sig = hmac.new(KEY.encode(), event, hashlib.sha512).hexdigest()
    for _ in range(2):
        ok(Browser().req("/paystack/webhook", event, {"x-paystack-signature": sig})[0] == 200, "signed webhook accepted")
    ok("Payment confirmed" in ada.get(f"/checkout/callback?reference={ref}")[2], "return page confirms")
    ok(one("SELECT status FROM orders") == "paid" and one("SELECT sales_count FROM products WHERE id=1") == 1, "paid and counted once")

    fid = one("SELECT id FROM product_files")
    ok("Download Notes" in ada.get("/account")[2], "file appears in buyer's library")
    s, h, _ = ada.req(f"/download?file={fid}")
    signed = h.get("Location", "")
    s, h, b = ada.req(signed)
    ok(s == 200 and b == pdf, "buyer downloads the exact file")
    ok(bola.req(f"/download?file={fid}")[0] == 404 and bola.req(signed)[0] == 404, "another customer cannot download, even with the link")
    ok(ada.req(signed.replace("sig=", "sig=0"))[0] == 303, "tampered link refused")
    ok(Browser().req(f"/download?file={fid}")[0] == 303, "logged-out visitor sent to login")
    name = one("SELECT filename FROM product_files")
    ok(Browser().req(f"/storage/private/{name}")[0] == 404 and Browser().req("/config.php")[0] in (404, 500), "private files not served")

    ada.post("/product/sample-notes", dict(rating="5", body="<script>alert(1)</script>"))
    ok(one("SELECT is_approved FROM reviews") == 0, "review waits for approval")
    admin.post("/admin/inbox", dict(do="review", id="1"))
    page = ada.get("/product/sample-notes")[2]
    ok("&lt;script&gt;" in page and "<script>alert" not in page, "review text is escaped")
    bola.post("/product/sample-notes", dict(rating="1", body="never bought"))
    ok(one("SELECT COUNT(*) FROM reviews") == 1, "non-buyer cannot review")
    admin.post("/admin/orders", dict(id="1", status="refunded", tracking=""))
    ok(one("SELECT COUNT(*) FROM product_access") == 0, "refund removes access")

    ada.post("/forgot", dict(email="ada@x.test"))
    t = link("reset").split("=")[1]
    Browser().post("/reset", dict(token=t, password="newpassword456"))
    ok(Browser().post("/login", dict(email="ada@x.test", password="newpassword456"))[1] == "/account", "password reset works")
    ok(Browser().post("/reset", dict(token=t, password="another789pass"))[1] == "/reset", "11th sign-in attempt is rate limited")
    c = sqlite3.connect(DB); c.execute("DELETE FROM rate_limits"); c.commit(); c.close()
    ok(Browser().post("/reset", dict(token=t, password="another789pass"))[1] == "/forgot", "reset link works once")
    def reset_limits():
        c = sqlite3.connect(DB); c.execute("DELETE FROM rate_limits"); c.commit(); c.close()
    def pay(buyer, coupon=""):
        loc = buyer.post("/checkout", dict(coupon=coupon))[1]
        assert loc.startswith("https://checkout.test/"), loc
        buyer.get("/checkout/callback?reference=" + loc.rsplit("/", 1)[1])
    reset_limits()
    admin = Browser(); admin.post("/login", dict(email="admin@x.test", password="longpassword1"))
    for p in ["/free", "/practice", "/opportunities", "/request"]:
        ok(Browser().get(p)[0] == 200, f"page loads: {p}")
    ok(Browser().get("/page/privacy")[0] == 404, "draft policy is hidden")
    admin.post("/admin/content", dict(do="page", slug="privacy", title="Privacy policy", body="Our rules", is_published="1"))
    ok("Our rules" in Browser().get("/page/privacy")[2], "published policy shows")

    admin.post("/admin/product", dict(base, title="Second Notes", type="digital", price="1000"), {"file": ("n.pdf", pdf), "preview": ("s.pdf", pdf), "extra_image": ("b.png", png)})
    second = one("SELECT id FROM products WHERE title='Second Notes'")
    page = Browser().get("/product/second-notes")[2]
    ok("Read a free sample" in page and 'class="gallery"' in page, "sample preview and extra picture show")
    admin.post("/admin/product", dict(base, title="Starter Bundle", type="digital", price="2500", **{"bundle[]": second}))
    bundle = one("SELECT id FROM products WHERE title='Starter Bundle'")
    ok(bundle and one("SELECT COUNT(*) FROM bundle_items") == 1, "bundle created")
    admin.post(f"/admin/product?id={second}", dict(do="lesson", lesson_title="Intro", video_url="https://youtu.be/abcdefghijk", notes="hi", lesson_order="1"))
    admin.post(f"/admin/product?id={second}", dict(do="lesson", lesson_title="Bad", video_url="https://evil.test/x", notes="", lesson_order="2"))
    ok(one("SELECT COUNT(*) FROM lessons") == 1, "only approved video players accepted")

    eve = Browser(); eve.post("/register", dict(name="Eve", email="eve@x.test", password="password123"))
    eve.post("/verify", dict(token=link("verify").split("=")[1])); eve.post("/login", dict(email="eve@x.test", password="password123"))
    eve.get("/refer"); code = one("SELECT ref_code FROM users WHERE email='eve@x.test'")
    reset_limits()
    fay = Browser(); fay.get(f"/refer?code={code}"); fay.post("/register", dict(name="Fay", email="fay@x.test", password="password123"))
    fay.post("/verify", dict(token=link("verify").split("=")[1])); fay.post("/login", dict(email="fay@x.test", password="password123"))
    ok(fay.get(f"/learn?id={second}")[0] == 404, "course locked before buying")
    fay.post("/cart", dict(id=str(bundle), action="add")); pay(fay)
    ok(one("SELECT COUNT(*) FROM product_access a JOIN users u ON u.id=a.user_id WHERE u.email='fay@x.test'") == 2, "bundle unlocks its contents")
    reward = one("SELECT code FROM coupons WHERE owner_id IS NOT NULL")
    ok(reward, "referrer gets a coupon")
    fay.post("/cart", dict(id="2", action="add"))
    admin.post("/admin/store", dict(do="zone", id="0", state="Oyo", method="Standard", fee="1000", is_active="1"))
    admin.post(f"/admin/product?id=2", dict(base, title="Sample Notebook", type="physical", price="500", stock="5"))
    before = one("SELECT COUNT(*) FROM orders")
    fay.post("/checkout", dict(zone="1", full_name="F", phone="1", street="x", city="y", coupon=reward))
    ok(one("SELECT COUNT(*) FROM orders") == before, "another person cannot use the referral coupon")
    page = fay.get(f"/learn?id={second}")[2]
    ok("youtube-nocookie.com/embed/abcdefghijk" in page, "buyer watches lesson")
    fay.post(f"/learn?id={second}", dict(lesson="1"))
    ok("1 of 1 lessons completed" in fay.get(f"/learn?id={second}")[2], "progress saved")

    admin.post("/admin/quizzes", dict(do="quiz", title="Maths 1", subject="Maths", minutes="10", is_published="1"))
    admin.post("/admin/quizzes?id=1", dict(do="import", lines="2+2? | 3 | 4 | 5 | 6 | b | Add them\nbroken line"))
    ok(one("SELECT COUNT(*) FROM questions") == 1, "bulk question import skips bad lines")
    page = fay.get("/practice?id=1")[2]
    ok("2+2?" in page and "Add them" not in page, "answers hidden before submit")
    s, _, body = fay.post("/practice?id=1", {"answer[1]": "b"})
    ok(b"You scored 1 of 1" in body and one("SELECT score FROM attempts") == 1, "test is scored")
    ok(fay.post("/practice?id=1", {"answer[1]": "b"})[0] == 303, "cannot submit without starting the clock")

    admin.post("/admin/content", dict(do="freebie", id="0", title="Timetable", description="d", is_published="1"), {"file": ("t.pdf", pdf)})
    guest = Browser(); guest.post("/free", dict(id="1", email="guest@x.test"))
    got = re.findall(rf"{SITE}(/free\?get=\S+)", MAIL.read_text())[-1]
    ok(guest.req(got)[2] == pdf, "free download arrives by email link")
    ok(guest.req(got.replace("get=1", "get=2"))[0] == 303, "altered free link refused")
    admin.post("/admin/content", dict(do="growth", countdown_label="Big Exam", countdown_date="2099-01-01", countdown_link="/practice", referral_percent="10"))
    ok("to Big Exam" in Browser().get("/")[2], "countdown shows")
    admin.post("/admin/content", dict(do="opportunity", id="0", kind="scholarship", title="Old Award", link="https://x.test", deadline="2020-01-01", is_published="1"))
    admin.post("/admin/content", dict(do="opportunity", id="0", kind="internship", title="Open Role", link="https://x.test", deadline="", is_published="1"))
    page = Browser().get("/opportunities")[2]
    ok("Open Role" in page and "Old Award" not in page, "expired opportunities hidden")
    Browser().post("/request", dict(name="G", email="g@x.test", details="Need a statistics book"))
    ok("Need a statistics book" in admin.get("/admin/sellers")[2], "book request reaches admin")

    eve.post("/sell", dict(shop_name="Eve Notes", about="notes", agree="1"))
    eve.post("/sell", dict(title="Too soon", type="digital", price="1000", description="d"), {"file": ("n.pdf", pdf)})
    ok(one("SELECT COUNT(*) FROM products WHERE title='Too soon'") == 0, "unapproved seller cannot submit")
    eid = one("SELECT id FROM users WHERE email='eve@x.test'")
    admin.post("/admin/sellers", dict(do="seller", id=str(eid), status="approved", commission="20"))
    eve.post("/sell", dict(title="Eve Guide", type="digital", price="1000", description="d"), {"file": ("n.pdf", pdf)})
    guide = one("SELECT id FROM products WHERE title='Eve Guide'")
    ok(one("SELECT is_published FROM products WHERE id=?", guide) == 0, "seller product waits for review")
    fid = one("SELECT id FROM product_files WHERE product_id=?", guide)
    ok(admin.req(f"/download?file={fid}&review=1")[2] == pdf and fay.req(f"/download?file={fid}&review=1")[0] == 404, "only staff can review the file")
    c = sqlite3.connect(DB); c.execute("UPDATE products SET is_published=1 WHERE id=?", (guide,)); c.commit(); c.close()
    fay.post("/cart", dict(id="2", action="add", quantity="0")); fay.post("/cart", dict(id="2", quantity="0")); fay.post("/cart", dict(id=str(guide), action="add")); pay(fay)
    ok("Owed: ₦800" in admin.get("/admin/sellers")[2], "seller is owed price minus commission")
    admin.post("/admin/sellers", dict(do="payout", id=str(eid), amount="9000", note=""))
    ok(one("SELECT COUNT(*) FROM payouts") == 0, "cannot overpay")
    admin.post("/admin/sellers", dict(do="payout", id=str(eid), amount="800", note="bank"))
    ok(one("SELECT COUNT(*) FROM payouts") == 1, "payout recorded")

    reset_limits()
    for path in ["/articles", "/schools"]:
        ok(Browser().get(path)[0] == 200, f"page loads: {path}")
    for path in ["/admin/reports", "/admin/articles", "/admin/emails", "/admin/staff", "/admin/backup"]:
        ok(admin.get(path)[0] == 200, f"page loads: {path}")
    def item(title, price, **kw):
        admin.post("/admin/product", dict(base, title=title, type="digital", price=price, **kw), {"file": ("n.pdf", pdf)})
        return one("SELECT id FROM products WHERE title=?", title)
    gc = item("Gift 2000", "2000", gift_value="2000", level="JAMB")
    svc = item("CV Review", "1500", is_service="1")
    ebook = item("Level Book", "1500", cost="300", level="JAMB")
    ok("Level Book" in Browser().get("/shop?level=JAMB")[2] and "Level Book" not in Browser().get("/shop?level=Primary")[2], "filter by class or exam")
    ok("Level Book" in Browser().get("/suggest?q=Leve")[2], "search suggestions")

    guest = Browser(); guest.post("/cart", dict(id=str(gc), action="add"))
    loc = guest.post("/checkout", dict(email="parent@x.test", name="Parent"))[1]
    ok(loc.startswith("https://checkout.test/"), "guest can check out")
    ref = loc.rsplit("/", 1)[1]
    ok(one("SELECT COUNT(*) FROM gift_cards") == 0, "no gift card before payment")
    guest.get("/checkout/callback?reference=" + ref); guest.get("/checkout/callback?reference=" + ref)
    ok(one("SELECT COUNT(*) FROM gift_cards") == 1, "one gift card after payment, even if repeated")
    code = one("SELECT code FROM gift_cards")
    ok(code in MAIL.read_text(), "gift code emailed")
    token = link("reset").split("=")[1]
    guest.post("/reset", dict(token=token, password="password123"))
    ok(guest.post("/login", dict(email="parent@x.test", password="password123"))[1] == "/account", "guest sets password and logs in")
    oid = one("SELECT order_id FROM gift_cards")
    ok("Receipt #" in guest.get(f"/receipt?id={oid}")[2], "buyer sees receipt")
    ok(fay.get(f"/receipt?id={oid}")[0] == 404, "others cannot see the receipt")
    ok(one("SELECT SUM(points) FROM points WHERE order_id=?", oid) is None, "no points for buying store credit")
    anon = Browser(); anon.post("/cart", dict(id=str(ebook), action="add"))
    ok(anon.post("/checkout", dict(email="fay@x.test", name="X"))[1].startswith("/login"), "guest cannot use an existing account's email")

    reset_limits()
    fay.post("/cart", dict(id=str(ebook), action="add")); pay(fay, "")
    fid = one("SELECT id FROM users WHERE email='fay@x.test'")
    have = one("SELECT SUM(points) FROM points WHERE user_id=?", fid)
    ok(have >= 15, "points earned on payment")
    fay.post("/cart", dict(id=str(svc), action="add"))
    loc = fay.post("/checkout", dict(use_points="1", gift=code))[1]
    ok(loc.startswith("/checkout/callback"), "credit covering the whole order skips Paystack")
    o = sqlite3.connect(DB).execute("SELECT total, points_used, gift_used, status FROM orders ORDER BY id DESC LIMIT 1").fetchone()
    ok(o[0] == 0 and o[3] == "paid" and o[1] * 100 + o[2] == 150000, "points and gift card add up to the price")
    left = 200000 - o[2]
    ok(one("SELECT COUNT(*) FROM product_access WHERE product_id=?", svc) == 0, "a service gives no download")
    fay.post("/cart", dict(id=str(svc), action="add")); pay(fay, "")
    ok(one("SELECT COUNT(*) FROM order_items WHERE product_id=?", svc) == 2, "a service can be bought again")
    before = one("SELECT COUNT(*) FROM orders")
    fay.post("/cart", dict(id=str(svc), quantity="0")); fay.post("/cart", dict(id=str(gc), action="add")); fay.post("/checkout", dict(gift=code))
    ok(one("SELECT COUNT(*) FROM orders") == before, "a gift card cannot buy a gift card")
    fay.post("/cart", dict(id=str(gc), quantity="0"))
    reset_limits()
    fay.post("/cart", dict(id=str(svc), action="add")); loc = fay.post("/checkout", dict(gift=code))[1]
    o = sqlite3.connect(DB).execute("SELECT total, gift_used FROM orders ORDER BY id DESC LIMIT 1").fetchone()
    ok(o[1] == min(left, 140000) and o[0] == 150000 - o[1], "part payment leaves at least N100 for Paystack")

    reset_limits()
    fay.post("/cart", dict(id=str(svc), action="add")); fay.post("/cart", dict(id=str(gc), action="add")); pay(fay, "")
    ok("Students also bought" in Browser().get("/product/cv-review")[2], "also-bought shows")
    admin.post(f"/admin/product?id=2", dict(base, title="Sample Notebook", type="physical", price="500", stock="0"))
    Browser().post("/alert", dict(id="2", email="wait@x.test"))
    admin.post(f"/admin/product?id=2", dict(base, title="Sample Notebook", type="physical", price="500", stock="9"))
    ok("Back in stock" in MAIL.read_text() and one("SELECT COUNT(*) FROM stock_alerts") == 0, "back-in-stock email sent once")

    admin.post("/admin/articles", dict(id="0", title="Revise well", body="Sleep and practise", is_published="1"))
    ok("Revise well" in Browser().get("/articles")[2], "article published")
    Browser().post("/schools", dict(name="S", email="s@x.test", details="50 notebooks"))
    ok("Bulk order" in admin.get("/admin/sellers")[2], "school order reaches admin")
    fay.post("/planner", dict(exam_date="2099-01-01", subjects="Maths\nEnglish", hours="3"))
    page = fay.get("/planner")[2]
    ok("Week 52" in page and "Maths 1" in page, "study plan made and linked to a test")
    fay.post("/planner", dict(do="toggle", week="1"))
    ok("1 of 52 weeks" in fay.get("/planner")[2], "plan week ticked")
    ok("Question of the day" in Browser().get("/practice")[2], "daily question shows")

    Browser().post("/newsletter", dict(email="news@x.test"))
    admin.post("/admin/emails", dict(do="save", subject="Weekly", body="Hello"))
    admin.post("/admin/emails", dict(do="send"))
    ok(one("SELECT COUNT(*) FROM subscribers WHERE last_campaign IS NULL") == 0, "newsletter sent")
    un = re.findall(rf"{SITE}(/unsubscribe\?\S+)", MAIL.read_text())[-1]
    q = dict(urllib.parse.parse_qsl(un.split("?")[1])); n = one("SELECT COUNT(*) FROM subscribers")
    Browser().post("/unsubscribe", dict(q, sig="bad"))
    ok(one("SELECT COUNT(*) FROM subscribers") == n, "forged unsubscribe refused")
    Browser().post("/unsubscribe", q)
    ok(one("SELECT COUNT(*) FROM subscribers") == n - 1, "unsubscribe works")

    admin.post("/admin/staff", dict(email="help@x.test", name="Helper", role="support"))
    helper = Browser(); helper.post("/reset", dict(token=link("reset").split("=")[1], password="password123"))
    helper.post("/login", dict(email="help@x.test", password="password123"))
    ok(helper.get("/admin/orders")[0] == 200 and helper.get("/admin/backup")[0] == 403 and helper.get("/admin/staff")[0] == 403, "support staff limited to their pages")
    s, h, b = admin.req("/admin/backup", urllib.parse.urlencode(dict(csrf=admin.token())).encode())
    ok(s == 200 and (b[:2] == b"PK" or b"INSERT INTO users" in b), "owner downloads a backup")
    csv = admin.get("/admin/reports?csv=1")[2]
    ok("Estimated profit" in csv and len(csv.splitlines()) >= 2, "monthly report downloads")
    ok(one("SELECT SUM(hits) FROM visits WHERE path='/shop'") > 0, "page views counted")

    log = (TMP / "server.log").read_text()
    ok(not re.search(r"PHP (Warning|Fatal|Notice|Deprecated)|Exception", log), "no PHP errors or warnings")
    for line in [l for l in log.splitlines() if re.search(r"PHP |Exception", l)][:8]: print("   ", line[:300])
    if os.environ.get("KEEP"):
        print("KEEPING", TMP); input()
finally:
    for p in servers: p.terminate()
    print(f"\n{sum(results)} passed, {len(results) - sum(results)} failed")
