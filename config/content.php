<?php

/*
| Ochiq sahifalar. Yangi sahifa: shu yerga yozuv + resources/views/content/<manzil>.blade.php.
| Sitemap, /kr (kirillcha) nusxa va ichki havolalar o'zi qo'shiladi.
| Matn o'zgarsa, "updated" sanasini ham yangilang.
*/

return [
    'telegram' => 'https://t.me/shajaralarim_bot/shajara',

    'home' => [
        'title' => 'Shajara tuzish onlayn: oila daraxtingizni bepul yarating',
        'description' => "Oilangiz shajarasini telefonda bepul tuzing: ota-ona, bobo-buvi, farzandlar bitta daraxtda. Qarindoshlar havola orqali qo'shiladi, tayyor shajara PDF bo'lib chiqadi.",
        'updated' => '2026-12-26',
        'faq' => [
            ['q' => 'Shajara tuzish pullikmi?', 'a' => "Yo'q, ilova bepul. Telegram ichida ochiladi, alohida o'rnatish shart emas."],
            ['q' => "Ma'lumotlarimni begonalar ko'radimi?", 'a' => "Daraxtni faqat unga qo'shilganlar ko'radi. Qo'shilish uchun taklif havolasi yoki daraxt egasining roziligi kerak. Batafsil «Ilova va maxfiylik» sahifasida."],
            ['q' => 'Qarindoshlarim ham shajarani to\'ldira oladimi?', 'a' => "Ha. Ularga havola yuborasiz. Har kimga tahrirlash yoki faqat ko'rish huquqini berish mumkin."],
            ['q' => 'Shajarani chop etsa bo\'ladimi?', 'a' => "Ha. Tayyor daraxt PDF bo'lib yuklanadi: yorug' yoki to'q rangda. Uni A4 qog'ozga chiqarish mumkin. Qo'lda to'ldirish uchun bo'sh namunalar ham bor."],
            ['q' => 'Telegramsiz ishlatsa bo\'ladimi?', 'a' => "Brauzerda sinab ko'rish mumkin, lekin unda ma'lumot faqat o'sha qurilmada saqlanadi. Oila bilan birga to'ldirish uchun Telegram kerak."],
        ],
    ],

    'pages' => [
        'shajara-tuzish' => [
            'type' => 'Article',
            'title' => 'Shajara qanday tuziladi: noldan bosqichma-bosqich',
            'nav' => 'Shajara tuzish',
            'description' => "Shajara nima va uni qanday tuzish kerak: nimadan boshlash, kattalardan nimalarni so'rash, ma'lumotni qayerdan topish va qanday yozib borish.",
            'published' => '2026-12-26',
            'updated' => '2026-12-26',
            'faq' => [
                ['q' => 'Shajara nima degani?', 'a' => "Shajara — bir urug' yoki oila avlodlarining kelib chiqishi va o'zaro qarindoshligini tartib bilan ko'rsatadigan ro'yxat yoki daraxt. So'z arabchadan olingan, ma'nosi «daraxt»."],
                ['q' => 'Shajarani kimdan boshlash kerak?', 'a' => "O'zingizdan. Keyin ota-ona, bobo-buvi, ularning aka-uka va opa-singillariga o'tasiz. Shunda har bir yangi odam allaqachon ma'lum kishiga bog'lanadi."],
                ['q' => 'Shajarada nechta avlod bo\'lishi kerak?', 'a' => "Qat'iy qoida yo'q. Boshlash uchun uch avlod yetadi: siz, ota-onangiz, bobo-buvilaringiz. Ko'pchilik yetti pushtni bilishga harakat qiladi."],
                ['q' => 'Sana aniq bo\'lmasa nima qilaman?', 'a' => "Taxminiy yilni yozing va yoniga taxminiy ekanini belgilang. Bo'sh qoldirgandan ko'ra foydaliroq: keyin aniqlashtirish oson bo'ladi."],
            ],
        ],
        'yetti-pusht' => [
            'type' => 'Article',
            'title' => "Yetti pusht nima va uni qanday yozib chiqish kerak?",
            'nav' => 'Yetti pusht',
            'description' => "Yetti pusht — yetti avlod ajdod. Har avlodda nechta ajdod bor, ular qancha yilni qamraydi va yetti pushtni qanday to'plash mumkin: jadval bilan.",
            'published' => '2026-12-26',
            'updated' => '2026-12-26',
            'faq' => [
                ['q' => 'Yetti pushtda nechta ajdod bo\'ladi?', 'a' => "Ota-onadan sanaganda 254 ta: 2 + 4 + 8 + 16 + 32 + 64 + 128. Faqat ota tomondan erkaklar sanalsa, 7 kishi."],
                ['q' => 'Yetti pusht necha yil?', 'a' => "Avlodlar orasini 25–30 yil deb olsak, taxminan 175–210 yil. Bu hisob taxminiy, har oilada farq qiladi."],
                ['q' => 'Evara va chevara kim?', 'a' => "Evara — nevaraning farzandi. Chevara — evaraning farzandi."],
            ],
        ],
        'qarindoshlik-atamalari' => [
            'type' => 'Article',
            'title' => "Kim kimga kim bo'ladi? Qarindoshlik atamalari",
            'nav' => 'Qarindoshlik atamalari',
            'description' => "Otaning akasi kim, xotinning singlisi kim, boja va ovsin kim? Tugmalarni bosib qarindoshingiz nima deb atalishini bilib oling. To'liq jadval bilan.",
            'published' => '2026-12-26',
            'updated' => '2026-12-26',
            'faq' => [
                ['q' => 'Boja kim?', 'a' => "Opa-singillarning erlari bir-biriga boja bo'ladi. Ya'ni xotiningiz opasi yoki singlisining eri sizga boja."],
                ['q' => 'Ovsin kim?', 'a' => "Aka-ukalarning xotinlari bir-biriga ovsin bo'ladi."],
                ['q' => 'Amaki bilan tog\'aning farqi nima?', 'a' => "Amaki — otaning aka-ukasi, tog'a — onaning aka-ukasi."],
                ['q' => 'Quda kim?', 'a' => "Kuyov va kelinning ota-onalari bir-biriga quda bo'ladi."],
                ['q' => 'Xotinning akasi kim bo\'ladi?', 'a' => "Qaynog'a (qaynag'a). Ukasi — qayni, opasi — qaynegachi, singlisi — qaynsingil. Erning aka-uka va opa-singillari ham xuddi shunday ataladi."],
            ],
        ],
        'shajara-namunasi' => [
            'type' => 'Article',
            'title' => "Shajara namunasi: chop etish uchun bo'sh shakllar",
            'nav' => 'Shajara namunasi',
            'description' => "Tayyor shajara namunasi: to'rt avlod uchun oila daraxti va yetti pusht jadvali. Bepul chop eting yoki PDF qilib saqlang va qo'lda to'ldiring.",
            'published' => '2026-12-26',
            'updated' => '2026-12-26',
            'faq' => [
                ['q' => 'Namunani PDF qilib qanday saqlayman?', 'a' => "«Chop etish» tugmasini bosing, ochilgan oynada printer o'rniga «PDF sifatida saqlash»ni tanlang."],
                ['q' => 'Aka-uka va opa-singillarni qayerga yozaman?', 'a' => "Bu shakl faqat to'g'ri ajdodlar uchun. Aka-uka, opa-singil va ularning farzandlarini orqa tomonga ro'yxat qilib yozing yoki butun daraxtni ilovada tuzing."],
            ],
        ],
        'haqida' => [
            'type' => 'AboutPage',
            'title' => "Shajara haqida: ilova va ma'lumotlaringiz maxfiyligi",
            'nav' => 'Ilova va maxfiylik',
            'description' => "Shajara ilovasi nima qiladi, oila ma'lumotlari qayerda saqlanadi, ularni kim ko'radi va qanday o'chiriladi.",
            'published' => '2026-12-26',
            'updated' => '2026-12-26',
            'faq' => [
                ['q' => 'Kiritgan odamni o\'chirsa bo\'ladimi?', 'a' => "Ha. Tahrirlash huquqi bo'lsa, kartani ochib o'chirasiz. Boshqa foydalanuvchiga biriktirilgan yoki daraxtni ikkiga bo'lib qo'yadigan kartalar himoyalangan."],
                ['q' => 'Taklif havolasi begona qo\'lga tushsa-chi?', 'a' => "Sozlamalarda havolani yangilang. Eski havola ishlamay qoladi."],
            ],
        ],
    ],
];
