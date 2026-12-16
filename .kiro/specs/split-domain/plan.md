# แผนแยกโดเมนหน้าบ้านและหลังบ้าน (Plan / Design)

สถานะ: **ทำโค้ดและ test เสร็จแล้ว** (test ทั้งชุด 241 ตัว ผ่าน 240 ข้าม 1 ไม่มีที่ล้ม) ยังไม่ได้ commit ที่เหลือคืองาน server (vhost, DNS, SSL, `WEB_HOST` / `ADMIN_HOST` ใน `.env`) และการทดสอบมือตามหัวข้อ 7.3

ที่ทำจริง: `config/surface.php`, `App\Helpers\Surface`, middleware `EnsureSurface` (alias `surface`, ลำดับก่อน `auth` ใน `bootstrap/app.php`), `routes/web.php`, `HomeController::redirectToDefault`, `SeoController` (robots, sitemap), disk `public` เป็น `url` แบบ `/storage`, `tests/Feature/SplitDomainTest.php` (19 ตัว) และแก้ `AdminBusinessTest` ให้ไม่ขึ้นกับจำนวนข้อมูลใน DB

เกณฑ์ว่าเสร็จ: ทำตามแผนครบ และ **test ทั้งชุดผ่านทุกตัว** (ดูหัวข้อ 7.1)

## 1. เป้าหมาย

ลูกค้าต้องการให้หน้าบ้านและหลังบ้านใช้คนละ URL เช่น

| ฝั่ง | ตัวอย่างโดเมน | เนื้อหา |
|---|---|---|
| หน้าบ้าน | `www.egati.co.th` | `/{locale}/...`, `robots.txt`, `sitemap.xml` |
| หลังบ้าน | `admin.egati.co.th` | `/login`, `/logout`, `/admin/...`, `/lang/{locale}` |

โดเมนจริงรอลูกค้ายืนยัน (ดูหัวข้อ 8)

## 2. แนวทางที่เลือก

โค้ด Laravel ชุดเดียว, ฐานข้อมูลเดียว, โฟลเดอร์ `public/` เดียว มี 2 vhost ชี้มาที่เดียวกัน แล้วให้ Laravel แยกฝั่งด้วย middleware ที่เทียบ **host:port** ของ request กับค่าใน `.env`

ไม่ใช้ `Route::domain()` เพราะมันเทียบแค่ชื่อ host และไม่ดู port ทำให้เทสด้วย IP คนละ port ไม่ได้ แต่ middleware แบบ host:port ใช้ได้ทั้งโดเมนจริง, `*.localhost` และ IP กับ port ด้วยโค้ดชุดเดียว

เหตุผล: route ของสองฝั่งแยกกันอยู่แล้ว, ไฟล์อัปโหลด (`/storage`) และ build ของ Vite ใช้ร่วมกันได้โดยไม่ต้องซิงก์, ดูแล release ครั้งเดียว

ทางเลือกที่ไม่เลือก: แยกเป็น 2 แอป 2 ชุดโค้ดใช้ DB เดียวกัน ต้อง deploy สองที่, ซิงก์ไฟล์อัปโหลดและ `lang/*.json`, งานมากกว่าหลายเท่าโดยได้ประโยชน์เพิ่มไม่มาก

## 3. สิ่งที่พบจากการตรวจโค้ด

**โครงสร้าง route และ redirect**
- `routes/web.php` แยกกลุ่มชัด: `login`/`logout`/`admin` อยู่ต้นไฟล์, `/{locale}` อยู่ท้ายไฟล์ (ต้องอยู่ท้ายสุดเพื่อไม่ให้ชนกับ path คงที่)
- `/` (`web.root`) redirect ไปภาษาเริ่มต้นของหน้าบ้าน
- `/lang/{locale}` (`lang.switch`) ใช้เฉพาะในหลังบ้าน (header ของ admin และหน้า login)
- redirect ในระบบ login เป็น relative ทั้งหมด (`redirectGuestsTo('/login')`, `redirectUsersTo('/admin')`, `redirect()->intended('/admin')`, `route('login')`) ใช้บนโดเมนหลังบ้านได้โดยไม่ต้องแก้
- หน้าบ้านไม่มีลิงก์ไปหลังบ้าน (ตรวจ `route('login|admin.*|logout|lang.switch')` ใน `resources/views/web` ไม่พบ) และหลังบ้านไม่มี `route('web.*')` ลิงก์ไปหน้าบ้าน
- JS ของหลังบ้านเรียก `fetch('/admin/editor/image')` แบบ relative และ CSP เป็น `connect-src 'self'` จึงใช้ได้

**การสร้าง URL**
- `asset()`, `url()`, `route()` ใช้ host ของ request ปัจจุบัน (`ASSET_URL` เป็น null) ไม่ผูกกับ `APP_URL` จึงใช้ได้ทั้งสองโดเมน
- **ไฟล์อัปโหลดทุกชนิดผ่าน `web_file_url()` แล้วไปที่ `Storage::disk('public')->url()`** ซึ่งใช้ `APP_URL` + `/storage` จาก `config/filesystems.php` ได้ URL เต็มที่ผูกกับ `APP_URL` เสมอ (ทดสอบแล้วได้ `http://localhost:8000/storage/...`) ฟังก์ชันนี้ใช้ทั้งหน้าบ้าน (ธุรกิจ, ข่าว, เอกสารเผยแพร่, ผังองค์กร, โลโก้ภาษา, แบนเนอร์) และหลังบ้าน (พรีวิวรูป, ลิงก์ PDF ในฟอร์ม) รวมถึง `documentUrl()` ของ Publication ด้วย
- รูปที่แทรกในเนื้อข่าวผ่านตัวแก้ไข (`EditorImageController`) เก็บเป็น `/storage/...` แบบ relative อยู่แล้ว ไม่กระทบ
- `Seo::absolute()` แปลง path เป็น URL เต็มด้วย `url()` อยู่แล้ว (ยังไม่ได้ไล่ว่า `og:image` เรียกผ่านฟังก์ชันนี้ทุกจุด)

**robots / sitemap**
- `SeoController::robots()` เขียน `Disallow: /admin` และ `Disallow: /login` ไว้ในไฟล์ของหน้าบ้าน
- `SeoController::sitemap()` สร้าง URL จาก host ที่เรียก

**Session และ middleware**
- Session ใช้ database, `SESSION_DOMAIN` ว่าง จึงผูกกับ host อยู่แล้ว cookie ของสองโดเมนแยกกันเอง
- `SetAdminLocale`, `CheckIdleTimeout`, `EnsureSingleSession` ถูกต่อท้ายกลุ่ม `web` จึงทำงานกับทุก request รวมหน้าบ้าน
- `bootstrap/app.php` ยังไม่ได้ตั้ง trusted proxies

**สภาพเครื่อง dev ปัจจุบัน**
- ตรวจแล้วเครื่องนี้มี **config cache และ route cache** ค้างอยู่ (`bootstrap/cache/config.php`, `routes-v7.php`) ค่า `.env` ใหม่และ route ใหม่จะไม่ถูกอ่านจนกว่าจะล้าง
- ค่า `APP_URL` ในเครื่องนี้คือ `http://localhost:8000`

## 4. การออกแบบ

### 4.1 Config และ env

เพิ่มค่าใน `.env` / `.env.example` และ config (เช่น `config/app.php` หรือไฟล์ใหม่ตามที่ตกลงกัน)

```
WEB_HOST=
ADMIN_HOST=
```

- ค่าคือ host และ port (ถ้ามี) ตามที่เบราว์เซอร์เรียกจริง เช่น `www.egati.co.th` หรือ `egati.localhost:8000` หรือ `192.168.1.10:8001`
- ถ้า **ทั้งสองว่าง** ระบบทำงานเหมือนปัจจุบัน (ไม่จำกัดฝั่ง) เพื่อไม่ให้ test และเครื่อง dev พัง
- ถ้าตั้งแค่ตัวเดียว ให้ถือว่าไม่ได้เปิดโหมดแยก (ใช้ทั้งคู่ถึงจะเปิด) เพื่อกันตั้งค่าผิดแล้วล็อกตัวเองออก
- `APP_URL` ตั้งเป็นโดเมนหน้าบ้านของแต่ละ environment หลังแก้ข้อ 4.4 จะเหลือใช้กับงานที่ไม่มี request เช่น artisan command และ queue

### 4.1.1 ค่าตามสภาพแวดล้อม

| สภาพแวดล้อม | `WEB_HOST` | `ADMIN_HOST` | หมายเหตุ |
|---|---|---|---|
| Local (แนะนำ) | `egati.localhost:8000` | `admin.egati.localhost:8000` | `php artisan serve` ตัวเดียว เบราว์เซอร์ resolve `*.localhost` ให้เอง cookie แยกกันเพราะคนละ host |
| เทสด้วย IP ในวง LAN | `192.168.1.10:8000` | `192.168.1.10:8001` | รัน serve 2 ตัวคนละ port และต้องตั้ง `SESSION_COOKIE` ให้ต่างกัน (ดู 4.6) |
| UAT / Prod | `www.egati.co.th` | `admin.egati.co.th` | โดเมนจริงตามที่ลูกค้ายืนยัน |

### 4.2 Routes และ middleware

เพิ่ม middleware ใหม่ 1 ตัว (เช่น `surface:admin` และ `surface:web`) ที่เทียบ `$request->getHttpHost()` (มี port) กับ `ADMIN_HOST` / `WEB_HOST` ถ้าไม่ตรงให้ `abort(404)` ถ้าไม่ตั้งค่า env ให้ผ่านทั้งหมด ชื่อ route ทั้งหมดคงเดิม อ่านค่าจาก config ตอน request (ไม่อ่านตอนลงทะเบียน route) เพื่อให้ test ปรับค่าด้วย `config([...])` ได้

- กลุ่มหลังบ้านแปะ `surface:admin`: `login`, `logout`, `admin/*`, `lang/{locale}`
- กลุ่มหน้าบ้านแปะ `surface:web`: กลุ่ม `/{locale}` เดิมไว้ท้ายสุด
- **ลำดับ middleware:** `surface` ต้องรันก่อน `auth` ไม่งั้นผู้ใช้ที่ยังไม่ล็อกอินเปิด `/admin` บนโดเมนหน้าบ้านจะถูก redirect ไป `/login` แทนที่จะได้ 404 ต้องกำหนดลำดับให้ชัด (เช่นผ่าน priority list ใน `bootstrap/app.php`) และมี test ยืนยัน
- `GET /`, `robots.txt`, `sitemap.xml` เป็น URI เดียวกันของทั้งสองฝั่ง จึงต้องเป็น route เดียวที่ controller ดูว่าเป็นฝั่งไหน เพราะถ้าลงทะเบียนซ้ำ 2 กลุ่ม route แรกที่ match จะชนะและ middleware ที่ 404 จะไม่ปล่อยให้ตกไป route ถัดไป
  - `/` ฝั่งหน้าบ้าน: redirect ไปภาษาเริ่มต้น (`web.root` เดิม)
  - `/` ฝั่งหลังบ้าน: redirect ไป `/admin` (ล็อกอินแล้ว) หรือ `/login`
  - `robots.txt` ฝั่งหลังบ้าน: `Disallow: /`
  - `sitemap.xml` ฝั่งหลังบ้าน: 404

ผลที่ต้องได้:
- `/admin`, `/login` บนฝั่งหน้าบ้านได้ 404 (หรือ redirect ตามข้อ 8.2)
- `/th`, `/en` และ path หน้าบ้านบนฝั่งหลังบ้านได้ 404

### 4.3 robots.txt / SEO

- ฝั่งหลังบ้านไม่ถูก index: ตอบ `robots.txt` เป็น `Disallow: /` และใส่ header `X-Robots-Tag: noindex, nofollow` ที่ vhost หรือ middleware
- ฝั่งหน้าบ้าน: เอา `Disallow: /admin` และ `Disallow: /login` ออกจาก `robots.txt` (เพราะไม่ได้อยู่บนโดเมนนี้แล้ว และเป็นการบอกที่อยู่หลังบ้านเอง) เมื่ออยู่ในโหมดแยก ส่วนโหมดไม่แยกยังคงบรรทัดเดิม
- `sitemap.xml` ตอบ 404 ที่ฝั่งหลังบ้าน เพราะสร้าง URL จาก host ที่เรียก ถ้าเรียกที่หลังบ้านจะได้ลิสต์ URL ผิดโดเมน

### 4.4 URL ไฟล์อัปโหลด (กระทบจริงจุดเดียว)

ปัญหา: `web_file_url()` ได้ URL เต็มของ `APP_URL` ทำให้หลังบ้านโหลดรูปจากโดเมนหน้าบ้าน แล้ว CSP (`img-src 'self'`, `frame-src 'self'`) บล็อก พรีวิวรูปในหลังบ้านจะไม่ขึ้น ปัญหาแบบเดียวกันเกิดได้ตอนนี้ถ้า `APP_URL` ไม่ตรงกับ host ที่เปิดอยู่ (เช่นเปิด `egati.localhost:8000` แต่ `APP_URL=http://localhost:8000`)

แนวทางแก้: เปลี่ยน `url` ของ disk `public` ใน `config/filesystems.php` เป็น `'/storage'` แบบ relative ที่เดียว ทุกจุดที่เรียก `web_file_url()` จะได้ path ที่ตามโดเมนที่เปิดอยู่เสมอ

ต้องตรวจตามมา:
- จุดที่ต้องใช้ URL เต็ม (`og:image`, JSON-LD, ลิงก์ที่ส่งออกนอกเว็บ) ต้องผ่าน `Seo::absolute()` หรือ `url()` ไม่ใช้ผลจาก `Storage::url()` ตรง ๆ
- test ที่ตรวจ URL ของไฟล์ (หลายตัวใช้ `Storage::fake('public')` ซึ่งคืน `/storage/...` อยู่แล้ว) ต้องยังผ่าน
- ถ้าต้องการปุ่ม "ดูหน้าเว็บ" จากหลังบ้านในอนาคต ให้สร้าง helper ที่คืน URL หน้าบ้านจาก `WEB_HOST` (ตอนนี้ยังไม่มี จึงไม่ต้องทำ)

### 4.5 Web server (Apache)

- vhost 1: `ServerName www.egati.co.th` ชี้ `DocumentRoot .../public`
- vhost 2: `ServerName admin.egati.co.th` ชี้ `DocumentRoot .../public` เดียวกัน
- ทั้งสองมี SSL certificate (หรือใช้ wildcard) และ redirect http เป็น https
- `public/.htaccess` เดิมใช้ร่วมกัน: header ด้านความปลอดภัยและ CSP ไม่ต้องแก้เพราะรูป/สคริปต์เป็น `'self'` ในโดเมนตัวเอง (เมื่อทำข้อ 4.4 แล้ว) HSTS ส่งเฉพาะตอนเป็น HTTPS จึงเทสด้วย HTTP บน IP ได้
- `public/storage` ต้องมีบน server และใช้ร่วมกันทั้งสอง vhost
- ถ้ามี reverse proxy หรือ load balancer คั่น ต้องตั้ง trusted proxies ใน `bootstrap/app.php` เพื่อให้ `getHttpHost()` ได้ host เดิมจากเบราว์เซอร์
- ตัวเลือกเสริม: จำกัด IP ที่เข้าโดเมนหลังบ้านใน vhost (allowlist สำนักงาน/VPN)

### 4.6 Session cookie

- คนละ host (โดเมนจริง หรือ `egati.localhost` กับ `admin.egati.localhost`): cookie แยกกันเองโดยไม่ต้องตั้งอะไร
- host เดียวกันแต่คนละ port (เช่น `192.168.1.10:8000` กับ `192.168.1.10:8001`): **cookie ไม่แยกตาม port** session จะปนกันและ logout ฝั่งหนึ่งกระทบอีกฝั่ง ต้องรัน 2 process ด้วย `SESSION_COOKIE` ต่างกัน (เช่นส่งค่าตอนสตาร์ท `serve` ของแต่ละตัว หรือ `SetEnv` ใน vhost ซึ่งต้องทดสอบว่า Laravel อ่านค่าได้)
- `SESSION_DOMAIN` คงเป็นค่าว่างเพื่อไม่ให้ cookie ถูกแชร์ข้ามโดเมนย่อย

### 4.7 สิ่งที่ไม่เปลี่ยน และพฤติกรรมที่เปลี่ยนโดยตั้งใจ

ไม่เปลี่ยน: ฐานข้อมูล, ระบบสิทธิ์เมนู, audit log, session แบบ database, Vite build, การอัปโหลดไฟล์

เปลี่ยนโดยตั้งใจ:
- **Idle timeout และ single session:** ตอนนี้การท่องหน้าบ้านขณะล็อกอินอยู่นับเป็น activity เพราะ middleware ทำงานกับทุก request หลังแยก cookie ไม่ไปที่หน้าบ้าน การดูหน้าบ้านจะไม่ต่ออายุ session หลังบ้านอีก
- **`robots.txt` ของหน้าบ้าน:** ไม่มีบรรทัด `/admin` และ `/login` (ในโหมดแยก)
- **ผู้ใช้หลังบ้านทุกคนต้องล็อกอินใหม่หนึ่งครั้ง** ตอนย้ายโดเมน

## 5. ผลกระทบ

| ส่วน | ผลกระทบ |
|---|---|
| `routes/web.php` | แก้ (หลัก) |
| config / `.env.example` | เพิ่มค่า 2 ตัว (`WEB_HOST`, `ADMIN_HOST`) |
| Middleware ใหม่ | เพิ่ม 1 ตัว (`surface`) ลงทะเบียนและกำหนดลำดับใน `bootstrap/app.php` |
| controller ของ `/` และ `robots.txt` | แยกพฤติกรรมตามฝั่ง |
| `SeoController` | แก้ robots และ sitemap |
| `config/filesystems.php` | disk `public` ใช้ `url` แบบ relative (ข้อ 4.4) |
| `web_file_url()` และ `Seo::absolute()` | ตรวจจุดที่ต้องใช้ URL เต็ม |
| Test | เพิ่มชุดทดสอบการแยกฝั่ง และตรวจ test เดิมทั้งชุดให้ผ่าน |
| ผู้ใช้หลังบ้านเดิม | bookmark `/admin` เดิมใช้ไม่ได้ ต้องแจ้งโดเมนใหม่ และต้องล็อกอินใหม่หนึ่งครั้ง |
| Infra | DNS, SSL, vhost เพิ่ม, trusted proxies ถ้ามี proxy |

## 6. ขั้นตอนทำงาน

1. ล้าง cache ของเครื่อง dev (`optimize:clear`) แล้วรัน test ทั้งชุดเพื่อจดสถานะเริ่มต้น (ดู 7.1)
2. เพิ่ม config `WEB_HOST` / `ADMIN_HOST` และ `.env.example`
3. สร้าง middleware `surface` (ใช้ `php artisan make:middleware`) กำหนดลำดับให้รันก่อน `auth` และจัดกลุ่ม route ใน `routes/web.php` ตาม 4.2 (ไม่ตั้งค่า = พฤติกรรมเดิม)
4. ทำ `/`, `robots.txt`, `sitemap.xml` ให้แยกพฤติกรรมตามฝั่ง และเพิ่ม header `X-Robots-Tag` ฝั่งหลังบ้าน (4.3)
5. เปลี่ยน disk `public` เป็น `url` แบบ relative และตรวจจุดที่ต้องใช้ URL เต็ม (4.4)
6. เขียน test ใหม่ (7.2) ด้วย `php artisan make:test --phpunit`
7. รัน `vendor/bin/pint --dirty --format agent` และรัน test ทั้งชุดให้ผ่านทุกตัว (7.1)
8. อัปเดต `DEPLOY.md`: vhost 2 ตัว, DNS/SSL, ค่า env, ขั้นตรวจก่อนขึ้นจริง (ดู 9.1) (`DEPLOY.md` ไม่ commit ขึ้น git)
9. ทดสอบมือบน local ด้วย `egati.localhost:8000` / `admin.egati.localhost:8000` (และแบบ IP กับ port ถ้าต้องให้เครื่องอื่นในวง LAN ลอง)
10. ทดสอบบน UAT ด้วยโดเมนจริงก่อน แล้วค่อยขึ้น Prod

## 7. การทดสอบ

### 7.1 เกณฑ์ test ทั้งชุดต้องผ่าน

- รัน `$env:DB_CONNECTION='pgsql'; $env:DB_DATABASE='db_egati'; C:\php-8.5.13\php.exe artisan test --compact` แล้วต้องผ่านทุกตัว
- สถานะเริ่มต้นตอนเขียนแผน: 220 จาก 222 ผ่าน ที่ไม่ผ่านคือ `AdminBusinessTest` 2 ตัว (`test_the_seeded_businesses_show_on_the_list_and_their_pages_in_both_languages` และ `test_admin_creates_edits_hides_and_deletes_a_business`) เพราะ DB กลางมี business 4 รายการ แต่ test คาดว่ามี 3 ไม่เกี่ยวกับงานนี้ แต่เพื่อให้ "ผ่านทุก test" ต้องแก้ 2 ตัวนี้ให้ไม่ขึ้นกับจำนวนข้อมูลใน DB (นับจากข้อมูลที่ test สร้างเอง หรือเทียบกับจำนวนก่อนเริ่ม) โดยไม่ลบข้อมูลของคนอื่นใน DB กลาง
- test ที่ใช้ `Storage::fake('public')` และตรวจ URL ของไฟล์ ต้องผ่านหลังเปลี่ยน disk `public` เป็น relative
- ถ้า test ใดล้มเพราะงานนี้ ให้แก้โค้ดหรือแก้ test ที่ผิดตามเจตนา ไม่ข้ามหรือลบ test

### 7.2 test ใหม่ที่ต้องเพิ่ม

ตั้งค่า `WEB_HOST` และ `ADMIN_HOST` ด้วย `config([...])` ใน test แล้วตรวจ (host ที่ใช้ใน test ใส่ port ได้ เพื่อให้ครอบคลุมกรณี IP กับ port)

- `GET admin.<domain>/login` ได้ 200 และ `GET www.<domain>/login` ได้ 404
- `GET admin.<domain>/admin` ต้องล็อกอิน (redirect ไป `/login` ของหลังบ้าน) และ `GET www.<domain>/admin` ได้ 404 **ทั้งตอนล็อกอินแล้วและยังไม่ล็อกอิน** (ยืนยันลำดับ `surface` ก่อน `auth`)
- `GET www.<domain>/th` ได้ 200 และ `GET admin.<domain>/th` ได้ 404
- `GET admin.<domain>/robots.txt` มี `Disallow: /` และ `www.<domain>/robots.txt` ไม่มี `/admin` กับ `/login`
- `GET admin.<domain>/sitemap.xml` ได้ 404 และ `www.<domain>/sitemap.xml` ได้ 200
- `GET admin.<domain>/` redirect ถูกตามสถานะล็อกอิน และ `GET www.<domain>/` redirect ไปภาษาเริ่มต้น
- host เดียวกันแต่ port ต่างกัน (`host:8000` เทียบ `host:8001`) แยกฝั่งถูกต้อง
- ตั้งค่าแค่ตัวเดียว (`WEB_HOST` หรือ `ADMIN_HOST`) แล้วไม่เปิดโหมดแยก
- ไม่ตั้งค่าทั้งสอง: ทุก route ทำงานเหมือนเดิม (รวม `robots.txt` ที่ยังมี `/admin` และ `/login`)
- `Storage::disk('public')->url('x')` และ `web_file_url('x')` คืน path แบบ relative `/storage/x`
- URL ของ `og:image` ในหน้าหน้าบ้านที่มีรูปอัปโหลดเป็น URL เต็มของโดเมนหน้าบ้าน
- response ฝั่งหลังบ้านมี header `X-Robots-Tag: noindex, nofollow`

### 7.3 ทดสอบมือ

- local และ UAT: อัปโหลดรูป/PDF แล้วเห็นพรีวิวในหลังบ้านและเปิดได้ในหน้าบ้าน, ล็อกอิน/ล็อกเอาต์, สลับภาษา admin
- ล็อกอินที่โดเมนหลังบ้านแล้ว cookie ไม่ถูกส่งไปโดเมนหน้าบ้าน (ดูใน DevTools)

## 8. คำถามที่ต้องถามลูกค้าก่อนเริ่ม

1. ชื่อโดเมนจริงของหน้าบ้านและหลังบ้าน และมี UAT กับ Prod แยกกันหรือไม่
2. เปิด `/admin` จากโดเมนหน้าบ้านต้องได้ 404 หรือ redirect ไปโดเมนหลังบ้าน (แผนนี้ตั้งต้นที่ 404)
3. ต้องจำกัด IP ของโดเมนหลังบ้านหรือไม่
4. ใครดูแล DNS และ SSL
5. server อยู่หลัง reverse proxy หรือ load balancer หรือไม่ (มีผลกับ trusted proxies)

## 9. ข้อควรระวังและความเสี่ยง

- **cache ของ Laravel:** เครื่อง dev นี้มี config cache และ route cache ค้างอยู่ ต้องรัน `php artisan optimize:clear` ทุกครั้งที่เปลี่ยน `.env` หรือ route ไม่งั้นค่าใหม่ไม่ถูกอ่าน บน server หลังเปลี่ยน `.env` ต้องรัน `config:cache` และ `route:cache` ใหม่
- ลืมตั้ง `WEB_HOST` / `ADMIN_HOST` บน server จะกลายเป็นทำงานแบบเดิม (ไม่พัง แต่ยังไม่แยก) จึงต้องเพิ่มขั้นตรวจใน `DEPLOY.md`
- ตั้งค่า host ผิด (สะกดไม่ตรงกับที่เบราว์เซอร์เรียก หรือ host ภายในของ proxy) จะได้ 404 ทั้งสองฝั่ง รวมถึงหน้า login ถ้าล็อกตัวเองออกให้ล้างค่าทั้งสองใน `.env` แล้วล้าง cache
- **ลำดับ middleware:** ถ้า `surface` รันหลัง `auth` ผู้ใช้ที่ยังไม่ล็อกอินจะถูก redirect ไป `/login` บนโดเมนหน้าบ้านแทนที่จะได้ 404 ต้องมี test ยืนยัน
- **ข้อมูลเก่าใน DB:** เนื้อหาที่บรรณาธิการเคยพิมพ์ลิงก์แบบ absolute (เช่น `http://localhost:8000/...`) จะชี้ไปโดเมนเก่า ต้องสแกนเนื้อหา (ข่าว, บล็อกหน้าแรก, ฯลฯ) ก่อนขึ้นจริง
- **ไฟล์อัปโหลด:** ถ้าบางจุดยังได้ URL absolute จาก `APP_URL` รูปในหลังบ้านจะถูก CSP บล็อก จึงต้องทดสอบพรีวิวรูปในหลังบ้านบน UAT
- ผู้ใช้ที่ล็อกอินค้างอยู่ตอนย้ายโดเมนจะถูกบังคับล็อกอินใหม่ (คาดการณ์ได้ ไม่กระทบข้อมูล)

### 9.1 ขั้นตรวจก่อนขึ้นจริง (ใส่ใน `DEPLOY.md`)

1. ตั้ง `WEB_HOST`, `ADMIN_HOST`, `APP_URL` ตรงกับโดเมนจริง แล้วรัน `php artisan optimize:clear` และ cache ใหม่
2. ตรวจ `public/storage` และ vhost ทั้งสองชี้ `public/` เดียวกัน
3. ตรวจ trusted proxies ถ้ามี proxy
4. สแกน URL เก่าใน DB
5. เปิด 3 URL: หน้าบ้าน, หลังบ้าน, `/admin` บนโดเมนหน้าบ้าน (ต้องได้ 404)
6. ทดสอบอัปโหลดรูปแล้วเห็นพรีวิวในหลังบ้านและหน้าบ้าน

## 10. ประมาณการ

แก้โค้ดและ test ราว 0.5 ถึง 1 วัน (รวมแก้ test ที่ขึ้นกับข้อมูลใน DB 2 ตัว) ไม่รวมงาน DNS/SSL/vhost และการทดสอบบน UAT
