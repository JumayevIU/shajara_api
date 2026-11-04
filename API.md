# Shajara API v2.1 — mobil ilova uchun hujjat

Base URL: `https://xn--ajara-idb.uz` (brauzerda şajara.uz ko'rinishida)

Postman collection: [docs/Shajara.postman_collection.json](docs/Shajara.postman_collection.json)
(Postman → Import → shu faylni tanlang; `base_url`, `token` o'zgaruvchilari tayyor.)

**v2 — nima o'zgardi (backend-api-v2 hujjatiga ko'ra to'liq joriy qilindi):**

- Rollar: `owner | editor | viewer`. Havola bilan qo'shilgan odam har doim **viewer**.
- "Siz" belgisini (`my_person_id`) faqat **ega** beradi: `PATCH /api/tree/members/{id}`.
- `POST /api/persons/{id}/claim` **bekor qilindi** — har doim 403.
- Profil: `GET/PUT /api/me`. Moslik: `GET /api/me/matches`.
- Qo'shilish so'rovlari: `POST/DELETE /api/join-requests`, `approve`, `reject`.
- `invite_url`/`invite_code`/`members` endi **faqat egaga** (boshqalarga null / bo'sh).
- Shaxsiy havolalar (`KOD_p3`) va `?person=` endi e'tiborga olinmaydi.
- `POST /api/tree` va `POST /api/tree/join` "allaqachon daraxtda" holatida endi **409** (oldin 422).

**v2.1 — nima o'zgardi (backend-api-v2.1 hujjatiga ko'ra to'liq joriy qilindi):**

- **Huquq kartaga bog'liq**: a'zo kartaga birinchi marta bog'lansa (`person_id`) va `role`
  kelmasa — avtomatik **editor**; karta olib tashlansa (`clear_person`) — avtomatik **viewer**;
  kartasi bor a'zoni boshqa kartaga ko'chirish rolni o'zgartirmaydi.
- Kartasiz a'zoni `editor` qilib bo'lmaydi: `422 {"message":"Avval daraxtda kimligini belgilang"}`.
- `approve` (API ham, botdagi [Qabul qilish] ham): `role` kelmasa — karta bilan **editor**,
  kartasiz **viewer**.
- `persons` da yangi umumiy maydonlar: `birth_place`, `occupation` (state'da qaytadi,
  `PATCH /api/persons/{id}` qabul qiladi; kelmasa o'zgarmaydi, `""` tozalaydi, ≤120 belgi).

## Asosiy tamoyil: to'liq holat (full-state sync)

Har bir o'zgartiruvchi so'rov (POST/PATCH/DELETE) javobida **daraxtning to'liq holati**
qaytadi — mobil ilova javobni olib ekranni to'liq qayta chizsa kifoya. Lokal diff,
merge yoki sinxronlash logikasi kerak emas.

## Autentifikatsiya (mobil oqim)

Hisob — foydalanuvchining Telegram akkauntiga bog'lanadi (mini app bilan bitta hisob,
bitta daraxt). Parol yo'q.

```
1. POST /api/auth/request          {"device": "iPhone 15"}        (auth'siz)
   → 201 {"code":"AB2CD3EF", "deep_link":"https://t.me/shajaralarim_bot?start=auth_AB2CD3EF", "expires_in":600}

2. deep_link ni foydalanuvchiga oching (Telegram ochiladi, Start bosadi,
   bot "✅ Mobil ilova ulandi" deb javob beradi)

3. GET /api/auth/token?code=AB2CD3EF   har 2–3 soniyada so'rab turing (auth'siz)
   → 200 {"status":"pending"}                — hali bosilmagan
   → 200 {"status":"ok","token":"<48 belgi>"} — TOKEN FAQAT SHU BIR JAVOBDA!
   → 410                                      — token allaqachon olingan
   → 404                                      — kod eskirgan (10 daqiqa)

4. Tokenni xavfsiz saqlang (Keychain/Keystore). Keyin HAMMA so'rovlarda:
   Authorization: Bearer <token>
```

Token muddatsiz; noto'g'ri/bekor qilingan token → `401`.

## Rollar va huquqlar

`role` qiymatlari: `owner | editor | viewer`. Har daraxtda bitta owner (yaratgan odam).

| Amal | owner | editor | viewer |
|---|---|---|---|
| Daraxtni ko'rish (`GET /api/state`) | ✓ | ✓ | ✓ |
| Odam qo'shish/bog'lash/tahrirlash/o'chirish, rasm | ✓ | ✓ | 403 |
| `invite_url` / `invite_code` state'da | ✓ | null | null |
| `members`, `join_requests` state'da | to'liq | `[]` | `[]` |
| `POST /api/tree/rotate-code` | ✓ | 403 | 403 |
| `PATCH /api/tree/members/{id}` (rol, karta) | ✓ | 403 | 403 |
| `DELETE /api/tree/members/{id}` | ✓ | 403 | 403 |
| `join-requests` approve/reject | ✓ | 403 | 403 |
| `POST /api/persons/{id}/claim` | 403 — bekor qilingan (ega ham `PATCH members` ishlatadi) |||
| `POST /api/tree/leave` | yolg'iz bo'lsa daraxt o'chadi | ✓ | ✓ |

Huquqlar serverda tekshiriladi — viewer yozishga urinsa `403 {"message":"Sizda tahrirlash huquqi yo'q"}`.

### v2.1 qoidasi: huquq kartaga bog'liq

| A'zo holati | Rol | Nima qila oladi |
|---|---|---|
| Havola orqali kirdi, karta belgilanmagan (`person_id=null`) | `viewer` | Faqat ko'radi, daraxtda "Siz" yo'q |
| Ega kartaga bog'ladi (`person_id` bor) | `editor` (avtomatik) | O'zi va boshqalarni tahrirlaydi, odam qo'shadi, rasm yuklaydi |
| Ega kartani olib tashladi (`clear_person`) | `viewer` (avtomatik) | Yana faqat ko'radi |
| Ega "tahrirlay oladi"ni o'chirdi (`role:"viewer"` kartasi bor holda) | `viewer` | Kartasi bor, lekin faqat ko'radi — egasining qarori, server o'zi o'zgartirmaydi |

Kartasi yo'q a'zoni `editor` qilib bo'lmaydi — ilovada bu switch kartasiz a'zo uchun o'chirilgan
bo'lsin. Editor qilgan har bir o'zgarish umumiy daraxtga yoziladi va barcha a'zolarning
`GET /api/state` javobida qaytadi (ekran qayta ochilganda, ko'pi bilan ~15 soniyada bir marta yangilang).

## Profil — GET/PUT /api/me

```
GET /api/me →
{
  "profile": {                                // hali kiritilmagan bo'lsa null
    "first_name": "Ilhom", "last_name": "Jumayev", "patronymic": "Baxtiyor",
    "g": "m", "by": 1992, "birth_place": "Buxoro, G'ijduvon"
  },
  "pending_request": {"id": 7, "owner_name": "Baxtiyor Jumayev"}   // yoki null
}

PUT /api/me   body — profil obyektining o'zi (yoki {"profile":{...}} ham qabul qilinadi):
{"first_name":"...", "last_name":"...", "patronymic":"...", "g":"m", "by":1992, "birth_place":"..."}
→ 200, GET /api/me bilan bir xil javob
→ 422 {"message":"Familiyani kiriting", "field":"last_name"}   // message'ni UI'da ko'rsating
```

Majburiy: `first_name`, `last_name`, `patronymic`, `g` (m|f), `by` (1000–2100).
`birth_place` ixtiyoriy. Profil kartani avtomatik o'zgartirmaydi.

## Moslik — GET /api/me/matches

Profilga o'xshash, hali hech kimga bog'lanmagan kartasi bor shajaralar
(ko'pi bilan 5 ta, ishonchlilik bo'yicha). Profil bo'lmasa → 409.

```json
{
  "matches": [
    {
      "tree_id": 12,
      "owner_name": "Baxtiyor Jumayev",
      "persons_count": 48,
      "person": {"id": "p5", "name": "Ilhom Jumayev", "by": 1992, "relation": "o'g'li"}
    }
  ]
}
```

`relation` — kartaning daraxt egasiga kimligi (null bo'lishi mumkin). Algoritm:
ism + jins majburiy mos; yil (teng +40, ±1 +25, kartada yo'q +5), kartaning otasi
ismi = patronymic (+35), familiya (+20, -ov/-ev/-ova/-eva tenglashtiriladi, kirill/lotin
normallashtiriladi), tug'ilgan joy (+10); jami ≥60 bo'lganlar qaytadi.

## Qo'shilish so'rovlari

```
POST /api/join-requests            {"tree_id": 12, "person_id": "p5"}
  → 201, GET /api/me javobi (pending_request bilan)
  → 409 — allaqachon daraxtda / kutilayotgan so'rov bor / moslik topilmadi
  person_id faqat matches'da qaytgan karta bo'lishi mumkin (server qayta tekshiradi)

DELETE /api/join-requests/{id}     so'rovchi o'zi bekor qiladi → GET /api/me javobi

POST /api/join-requests/{id}/approve   faqat owner   {"person_id":"p5", "role":"editor"}
  → 200 to'liq state; karta band bo'lsa 409; so'rovchi boshqa daraxtga kirgan bo'lsa 409 (so'rov cancelled)
  v2.1: role kelmasa — person_id bor bo'lsa EDITOR, yo'q bo'lsa VIEWER
  {"person_id": null, "role": "viewer"} — kartasiz qabul ham mumkin
POST /api/join-requests/{id}/reject    faqat owner → 200 to'liq state
```

Kutish ekranida har ~10 soniyada `GET /api/state` so'rang: `in_tree=true` bo'lgach daraxt
ochiladi; rad etilgan bo'lsa `GET /api/me` da `pending_request=null` bo'ladi.

## Shaxs (person) obyekti

```json
{
  "id": "p12",
  "name": "Baxtiyor",
  "g": "m",                 // m | f
  "by": 1965,               // tug'ilgan yil (null bo'lishi mumkin)
  "dy": 2020,               // vafot yili (alive=false bo'lsa)
  "alive": false,
  "bio": "Matematika o'qituvchisi edi...",   // null bo'lishi mumkin
  "birth_place": "Buxoro, G'ijduvon",        // v2.1, null bo'lishi mumkin
  "occupation": "O'qituvchi",                // v2.1, null bo'lishi mumkin
  "photos": [ {"id": 4, "url": "https://.../storage/persons/12/abc.jpg"} ],
  "fatherId": "p2",         // null bo'lishi mumkin
  "motherId": null,
  "spouseIds": ["p4"],
  "claimed": true           // biror a'zoga biriktirilgan (ega biriktiradi)
}
```

## Holat javobi (GET /api/state va har yozuvdan keyin)

```json
{
  "in_tree": true,
  "role": "owner",                       // owner | editor | viewer
  "is_owner": true,                      // eski maydon, qoladi
  "state": {
    "persons": { "p1": { ... } },
    "root_id": "p1",                     // egasining kartasi
    "my_person_id": "p1"                 // FAQAT ega bog'lagan bo'lsa; aks holda null
  },
  "invite_url": "https://t.me/shajaralarim_bot/shajara?startapp=KOD",  // faqat owner, boshqalarga null
  "invite_code": "KOD",                  // faqat owner
  "members": [                           // faqat owner'ga to'liq; boshqalarga []
    {"id":1, "name":"Ilhom Jumayev", "person_id":"p1", "self":true, "role":"owner"}
  ],
  "join_requests": [                     // faqat owner'ga; faqat pending
    {"id":7, "name":"Akmal Jumayev",
     "profile": {"first_name":"Akmal","last_name":"Jumayev","patronymic":"Baxtiyor",
                 "g":"m","by":1988,"birth_place":"Buxoro"},
     "person_id": "p5"}
  ]
}
```

Daraxtda bo'lmasa: `{"in_tree": false}`.

## Endpointlar

Hammasi `Authorization: Bearer <token>` bilan (auth bo'limidagilardan tashqari).

| Metod | Yo'l | Vazifa |
|---|---|---|
| POST | `/api/auth/request` | Ulanish kodi olish (auth'siz) |
| GET  | `/api/auth/token?code=` | Tokenni olish — bir marta (auth'siz) |
| GET  | `/api/me` | Profil + kutilayotgan so'rov |
| PUT  | `/api/me` | Profilni saqlash |
| GET  | `/api/me/matches` | Moslik qidirish |
| POST | `/api/join-requests` | Qo'shilish so'rovi yuborish |
| DELETE | `/api/join-requests/{id}` | O'z so'rovini bekor qilish |
| POST | `/api/join-requests/{id}/approve` | Qabul qilish (faqat ega) |
| POST | `/api/join-requests/{id}/reject` | Rad etish (faqat ega) |
| GET  | `/api/state` | To'liq holat |
| POST | `/api/tree` | Daraxt yaratish (409 — allaqachon daraxtda) |
| GET  | `/api/invites/{code}` | Taklif preview (`?person=` endi yo'q) |
| POST | `/api/tree/join` | Qo'shilish `{code}` → **viewer** (person_id e'tiborsiz) |
| PATCH | `/api/tree/members/{id}` | Rol berish / kartaga bog'lash (faqat ega) |
| DELETE | `/api/tree/members/{id}` | A'zoni chiqarish (faqat ega) |
| POST | `/api/tree/leave` | Chiqish (yolg'iz ega — daraxtni o'chiradi) |
| POST | `/api/tree/rotate-code` | Yangi taklif kodi (faqat ega) |
| POST | `/api/persons` | Qarindosh qo'shish (owner/editor) |
| POST | `/api/persons/{id}/link` | Mavjud odamni ota/ona/juft qilib bog'lash |
| PATCH | `/api/persons/{id}` | Tahrirlash (bio, birth_place, occupation shu yerda) |
| DELETE | `/api/persons/{id}` | O'chirish (himoyalar bilan) |
| POST | `/api/persons/{id}/claim` | **BEKOR — har doim 403** |
| POST | `/api/persons/{id}/photos` | Rasm yuklash (multipart `photo`) |
| DELETE | `/api/photos/{id}` | Rasmni o'chirish |
| POST | `/api/export` | PDF saqlash → vaqtinchalik URL, 1 soat (ixtiyoriy) |

### A'zoni boshqarish — PATCH /api/tree/members/{id} (faqat ega)

Kelmagan maydon o'zgarmaydi:

```json
{"person_id": "p5", "role": "editor"}     // kartasi yo'q a'zo birinchi marta belgilanyapti
{"person_id": "p6"}                       // kartasi bor a'zo boshqa kartaga: rol o'zgarmaydi
{"clear_person": true, "role": "viewer"}  // karta olib tashlandi
{"role": "viewer"}                        // kartasi bor a'zodan tahrir huquqini olish
```

v2.1 qoidalari (`role` kelmasa ham server o'zi qo'llaydi):

- Kartasi yo'q a'zoga `person_id` berilsa va `role` kelmasa → rol **editor** bo'ladi.
- `clear_person: true` bo'lsa va `role` kelmasa → rol **viewer** bo'ladi.
- Kartasi bor a'zoni boshqa kartaga ko'chirishda rol o'zgarmaydi.
- Kartasiz a'zoga `{"role":"editor"}` → `422 {"message":"Avval daraxtda kimligini belgilang"}`.
- Egasining o'z yozuvida rol hech qachon o'zgarmaydi (`owner`); `"owner"` berish → 422.

Javob: to'liq state. Ega o'z kartasini ham shu endpoint bilan o'zgartiradi
(`id` — o'z member id'si). Boshqa daraxt kartasi → 404; band karta → 409.

### Qarindosh qo'shish — POST /api/persons

```json
{
  "role": "father",          // father | mother | spouse | child | sibling
  "base_id": "p1",           // kimga nisbatan
  "name": "Baxtiyor",
  "g": "m",                  // father/mother'da avtomatik to'g'rilanadi
  "by": 1965, "dy": null, "alive": true,
  "other_parent_id": "p4"    // faqat role=child: ikkinchi ota-ona (ixtiyoriy)
}
```

Qoidalar (422): ota/ona allaqachon kiritilgan bo'lsa qo'shib bo'lmaydi;
`sibling` uchun base'ning ota yoki onasi bo'lishi shart.

### Tahrirlash — PATCH /api/persons/{id} (owner/editor)

```json
{"name":"Baxtiyor", "g":"m", "by":1965, "dy":2020, "alive":false, "bio":"...",
 "birth_place":"Buxoro, G'ijduvon", "occupation":"O'qituvchi"}
```

- `bio`, `birth_place`, `occupation` — umumiy maydonlar (v2.1): hamma a'zo ko'radi.
- Maydon kelmasa o'zgarmaydi; `""` kelsa tozalanadi (`null` saqlanadi); bo'shliqlar kesiladi.
- `birth_place`/`occupation` ≤120 belgi, aks holda `422 {"message":"...", "field":"birth_place"}`.
- Viewer uchun 403.

### Rasmlar — POST /api/persons/{id}/photos

- `multipart/form-data`, maydon: **photo**
- Formatlar: **jpeg, png, webp** (iOS HEIC'ni avval JPEG'ga aylantiring)
- Hajm: **8 MB** gacha; bir odamga **ko'pi bilan 10 ta** (11-chisi 422)
- Javob: `201` + to'liq holat — `persons[id].photos` da `{id, url}`
- O'chirish: `DELETE /api/photos/{photoId}` (id — photos massividagi raqam)

## Bot xabarlari (backend avtomatik yuboradi)

| Hodisa | Kimga |
|---|---|
| Yangi qo'shilish so'rovi (+ inline [Qabul qilish]/[Rad etish] tugmalari) | owner |
| So'rov qabul qilindi / rad etildi | so'rovchi |
| Havola orqali qo'shildi — "uni daraxtda belgilang" | owner |
| Kartaga bog'landi — "«X» sifatida belgilandingiz, endi to'ldirishingiz mumkin" (v2.1) | a'zo |
| Karta olib tashlandi — "hozircha faqat ko'ra olasiz" (v2.1) | a'zo |
| Rol o'zgardi (tahrirlay olasiz / faqat ko'ra olasiz) | a'zo |

Botdagi tugmalar API `approve`/`reject` bilan bir xil ishlaydi (karta — so'rovdagi mos karta;
v2.1: karta bilan qabul qilingan a'zo **editor** bo'ladi).

## Faqat klientda: daraxt ko'rinishi (backend'ga tegmaydi)

Sozlamalarda "Kuyov va kelinlarning oilasini ko'rsatish" switch'i, standart **o'chiq**.
O'chiq bo'lsa chiziladiganlar: markaz (`my_person_id`, bo'lmasa `root_id`), uning barcha
ajdodlari, shu ajdodlarning barcha avlodlari (qon qarindoshlar) va har bir qon
qarindoshning er/xotini. Er/xotinning o'z oilasi (ota-onasi, aka-ukalari) chizilmaydi.
Mini app'da shunday qilingan — mobil ilova ham shu qoidani qo'llasin.

## Ilova oqimi (mini app'da ham xuddi shunday)

1. `GET /api/me` → `profile=null` bo'lsa profil formasi → `PUT /api/me`
2. `pending_request` bo'lsa — kutish ekrani (10 soniyada `GET /api/state` poll, "Bekor qilish" bor)
3. "Yaratish" bosilganda avval `GET /api/me/matches`: bo'sh → `POST /api/tree`;
   bor → kartalar ro'yxati, "So'rov yuborish" yoki "Bular men emas — yangi shajara yaratish"
4. Havola (`startapp=KOD`): profil → `GET /api/invites/KOD` preview → `POST /api/tree/join` → viewer
5. Daraxtda: `role` bo'yicha interfeys — viewer'da qo'shish/tahrirlash/rasm tugmalari yo'q;
   owner sozlamalarida havola, so'rovlar va a'zolar boshqaruvi

## Xato kodlari

| Kod | Ma'nosi |
|---|---|
| 401 | Token yo'q/noto'g'ri — auth oqimini qaytadan o'tkazing |
| 403 | Huquq yo'q: viewer tahrirlayapti, owner bo'lmagan boshqaruv, claim |
| 404 | Topilmadi (karta, kod, so'rov, rasm) |
| 409 | Holat ziddiyati: allaqachon daraxtda, kutilayotgan so'rov bor, karta band, profil yo'q |
| 410 | Auth token allaqachon olingan — qayta ulang |
| 422 | Validatsiya: `{"message":"...", "field":"..."}` (PUT /api/me, PATCH persons'dagi birth_place/occupation) yoki `{"message":"..."}`; kartasiz a'zoga editor berish ham 422 |
| 429 | Juda ko'p so'rov (auth endpointlarida throttle bor) |

Barcha xatolar: `{"message": "..."}` — matnlar o'zbekcha, UI'da bevosita ko'rsatish mumkin.

## Migratsiya / eski klientlar

- Mavjud daraxtlar: yaratgan odam → `owner`, qolgan a'zolar → `editor` (xatti-harakat o'zgarmagan).
- v2.1: `persons` ga `occupation` ustuni qo'shildi (eski qiymatlar `null`); kartasi yo'q
  `editor` a'zolar `viewer` qilindi (yangi qoidaga mos); kartasi bor `viewer`larga tegilmagan.
- Eski server bilan ishlayotgan klient `birth_place`/`occupation` yuborsa, server e'tiborsiz
  qoldiradi — ikkala tomon ham mos.
- Oldin claim qilingan `my_person_id` lar saqlangan.
- `role` kelmasa (juda eski javob keshlari): `is_owner=true` → owner, aks holda editor deb oling.
- Shajarada bo'lgan eski foydalanuvchilarga profil majburiy emas; shajarasiz foydalanuvchi
  onboarding'da profilni to'ldiradi.
