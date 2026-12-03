# CODINITY --- Texnik topshiriq (TZ)

**Loyiha nomi:** Codinity\
**Brend mazmuni:** Coding + Community\
**Slogan:** Code Together. Grow Together.\
**Platforma turi:** Dasturchilar uchun amaliy ta'lim, topshiriqlar,
loyihalar va hamjamiyat platformasi\
**Texnologik asos:** Laravel 10\
**Hujjat versiyasi:** 1.0\
**Hujjat holati:** Dastlabki texnik topshiriq\
**Asosiy bozor:** O'zbekiston; keyinchalik xalqaro bozorga kengaytirish
imkoniyati\
**Interfeys tillari:** O'zbek (uz), rus (ru)

------------------------------------------------------------------------

## 1. Loyiha haqida

### 1.1. Loyiha maqsadi

Codinity --- dasturchilarga nazariy bilimlarini amaliyotda sinash,
realistik topshiriqlarni bajarish, kichik va jamoaviy loyihalarda
qatnashish, kodlarini GitHub orqali namoyish etish hamda boshqa
dasturchilar bilan tajriba almashish imkonini beruvchi onlayn platforma.

Platforma faqat boshlang'ich darajadagi dasturchilar bilan cheklanmaydi.
Junior, Middle, Senior va tajribali mutaxassislar uchun ham foydali
bo'ladigan topshiriqlar, loyihalar, muhokamalar va bilim almashish
muhiti yaratiladi.

### 1.2. Asosiy vazifalar

-   Dasturchilarga daraja va texnologiya bo'yicha amaliy topshiriqlar
    taqdim etish.
-   Mustaqil va jamoaviy kichik loyihalarni tashkil etish.
-   Topshiriq natijalarini GitHub havolasi orqali topshirish va ko'rib
    chiqish.
-   Ekspertlar tomonidan topshiriqlar, loyihalar va kod tekshiruvlarini
    tashkil qilish.
-   GitHub va GitLab'dan foydalanish bo'yicha bepul o'quv materiallarini
    joylashtirish.
-   IT kompaniyalardagi suhbatlarga tayyorlanish uchun savollar va
    materiallar berish.
-   Dasturchilar o'rtasida savol-javob, forum va tajriba almashish
    muhitini yaratish.
-   Foydalanuvchining o'sishi, bajarilgan ishlari va yutuqlarini
    profilida ko'rsatish.
-   Freemium modeli orqali bepul va pullik imkoniyatlarni taklif etish.

### 1.3. Platforma tamoyillari

1.  **Amaliyot birinchi o'rinda** --- foydalanuvchi o'qigan bilimini
    topshiriq va loyiha orqali mustahkamlaydi.
2.  **Ochiq natija** --- kod foydalanuvchining GitHub repozitoriyasida
    saqlanadi.
3.  **Hamjamiyat** --- foydalanuvchilar savol beradi, javob beradi va
    bir-biriga yordam beradi.
4.  **Shaffof baholash** --- topshiriq talablari va baholash mezonlari
    oldindan ko'rsatiladi.
5.  **Bosqichma-bosqich rivojlanish** --- foydalanuvchi o'z darajasiga
    mos topshiriqlarni tanlaydi.
6.  **Kengayishga tayyor arxitektura** --- yangi tillar, rollar,
    modullar va mamlakatlarni qo'shish mumkin bo'ladi.

------------------------------------------------------------------------

## 2. Loyiha doirasi

### 2.1. MVP tarkibiga kiradigan modullar

-   Ro'yxatdan o'tish va autentifikatsiya.
-   Foydalanuvchi profili va dasturchi ma'lumotlari.
-   Rollar va ruxsatlar.
-   Topshiriqlar katalogi va topshiriq tafsilotlari.
-   Topshiriqqa yozilish/qatnashish va yechim topshirish.
-   GitHub havolasini biriktirish.
-   Ekspert yoki moderator tomonidan yechimni tekshirish.
-   Kichik loyihalar katalogi va loyiha ishtiroki.
-   O'quv materiallari katalogi.
-   IT intervyu savollari va tayyorgarlik materiallari.
-   Forum: mavzu, savol, javob va izohlar.
-   Bildirishnomalar.
-   Admin panel.
-   O'zbek va rus tillari.
-   Freemium uchun tarif va imkoniyatlarni boshqarishning boshlang'ich
    mexanizmi.

### 2.2. Keyingi relizlarga qoldiriladigan imkoniyatlar

-   GitHub API orqali repozitoriya va commitlarni chuqur integratsiya
    qilish.
-   Avtomatik kod tekshirish va testlarni ishga tushirish.
-   Jonli kod muharriri yoki brauzer ichida IDE.
-   Real vaqt chat va audio/video uchrashuvlar.
-   Jamoa ichidagi vazifalarni boshqarish (kanban).
-   Ish beruvchilar uchun alohida kabinet va vakansiyalar.
-   Sertifikatlarni avtomatik berish va tekshirish.
-   Mobil ilovalar.
-   Xalqaro to'lov tizimlari va ko'p valyutali billing.

------------------------------------------------------------------------

## 3. Foydalanuvchi rollari

Platformada quyidagi rollar bo'lishi kerak. Bir foydalanuvchiga bir
nechta rol berilishi mumkin; ruxsatlar rol va permission asosida
boshqariladi.

  -----------------------------------------------------------------------
  Rol                     Tavsif                  Asosiy imkoniyatlar
  ----------------------- ----------------------- -----------------------
  Mehmon                  Tizimga kirmagan        Ochiq sahifalar,
                          foydalanuvchi           topshiriqlar va
                                                  materiallarni ko'rish

  A'zo / Developer        Ro'yxatdan o'tgan       Profil, topshiriqlar,
                          dasturchi               loyihalar, forum va
                                                  yechim yuborish

  Expert                  Tasdiqlangan mutaxassis Topshiriq yaratish,
                                                  yechimlarni ko'rib
                                                  chiqish, fikr bildirish

  Moderator               Hamjamiyat tartibini    Kontentni moderatsiya
                          nazorat qiluvchi        qilish, shikoyatlarni
                                                  ko'rib chiqish

  Administrator           Platforma               Foydalanuvchilar,
                          boshqaruvchisi          rollar, kontent,
                                                  sozlamalar va
                                                  hisobotlarni boshqarish
  -----------------------------------------------------------------------

### 3.1. Ruxsatlar

-   Foydalanuvchi faqat o'z profilining tahrirlash mumkin bo'lgan
    maydonlarini o'zgartiradi.
-   Yechimni faqat topshiriq qatnashchisi yuborishi va yangilashi
    mumkin.
-   Yechimni tekshirish vakolati tegishli ekspert, moderator yoki
    administratorga beriladi.
-   Topshiriq yaratish huquqi tasdiqlangan ekspertlarga beriladi.
-   Moderator va administrator harakatlari audit jurnalida qayd etiladi.
-   Administrator barcha modullarga kirish huquqiga ega bo'ladi.

------------------------------------------------------------------------

## 4. Funksional talablar

### 4.1. Ro'yxatdan o'tish va autentifikatsiya

Tizim quyidagi imkoniyatlarni ta'minlashi kerak:

-   E-mail va parol orqali ro'yxatdan o'tish.
-   E-mail manzilini tasdiqlash.
-   Tizimga kirish va xavfsiz chiqish.
-   Parolni tiklash.
-   Profil sozlamalaridan parolni almashtirish.
-   Bir xil e-mail bilan takroriy akkaunt ochilishining oldini olish.
-   Login urinishlarini cheklash va shubhali faollikni qayd etish.
-   Zarurat bo'lsa, keyingi relizda Google/GitHub orqali kirishni
    qo'shish.

Ro'yxatdan o'tishda foydalanuvchidan ism, familiya, e-mail va parol
olinadi. Username noyob bo'lishi kerak.

### 4.2. Foydalanuvchi profili

Har bir foydalanuvchida ommaviy profil sahifasi bo'ladi.

**Profil maydonlari:**

-   Avatar.
-   Ism va familiya.
-   Noyob username.
-   Qisqa bio.
-   Joylashuv (ixtiyoriy).
-   Dasturchilik darajasi: Beginner, Junior, Middle, Senior, Expert.
-   Mutaxassislik yo'nalishlari.
-   Biladigan dasturlash tillari va texnologiyalar.
-   GitHub, GitLab, LinkedIn va portfolio havolalari.
-   Qatnashgan loyihalari.
-   Bajarilgan topshiriqlari.
-   Olingan baholar, badge va yutuqlar.
-   Profil yaratilgan sana.

**Profil bo'limlari:**

-   Overview --- umumiy ma'lumot.
-   Tasks --- bajarilgan va jarayondagi topshiriqlar.
-   Projects --- qatnashgan loyihalar.
-   Achievements --- yutuqlar va badge'lar.
-   Certificates --- sertifikatlar (MVP'da oddiy ro'yxat, keyingi
    bosqichda tekshiriladigan sertifikat).

Foydalanuvchi profilining ommaviy yoki cheklangan ko'rinishini sozlashi
mumkin.

### 4.3. Topshiriqlar moduli (Challenges)

Topshiriqlar platformaning asosiy modullaridan biri hisoblanadi.

**Topshiriq maydonlari:**

-   Nomi.
-   Slug.
-   Qisqa tavsif.
-   To'liq shart va texnik talablar.
-   Kategoriya.
-   Dasturlash tili va texnologiyalar.
-   Qiyinlik darajasi.
-   Taxminiy bajarish vaqti.
-   Topshiriq formati.
-   Muallif ekspert.
-   Baholash mezonlari.
-   Boshlanish va yakunlanish sanasi (ixtiyoriy).
-   Holat: Draft, Published, Archived.
-   Bepul yoki Premium belgisi.
-   Qo'shimcha fayllar yoki resurs havolalari.

**Topshiriq formatlari:**

1.  **Independent task** --- foydalanuvchi mustaqil bajaradi.
2.  **Project task** --- kichik loyiha yoki funksional modul yaratadi.
3.  **Team task** --- bir nechta foydalanuvchi jamoa bo'lib bajaradi
    (MVP'da soddalashtirilgan qatnashish).

**Topshiriq katalogida filtrlash:**

-   Dasturlash tili.
-   Texnologiya.
-   Qiyinlik darajasi.
-   Kategoriya.
-   Topshiriq formati.
-   Bepul/Premium.
-   Yangi yoki ommabop.

**Topshiriq holatlari:**

-   Not started --- boshlanmagan.
-   In progress --- bajarilmoqda.
-   Submitted --- yechim yuborilgan.
-   In review --- tekshirilmoqda.
-   Revision requested --- tuzatish talab qilingan.
-   Accepted --- qabul qilingan.
-   Rejected --- rad etilgan.
-   Completed --- yakunlangan.

**Asosiy jarayon:**

1.  Ekspert topshiriq yaratadi va admin/moderator tasdig'idan so'ng
    e'lon qiladi (sozlamaga qarab avtomatik yoki qo'lda tasdiqlash).
2.  Foydalanuvchi topshiriqni ko'radi va qatnashishni boshlaydi.
3.  Tizim foydalanuvchi uchun topshiriq ishtirokini yaratadi.
4.  Foydalanuvchi kodni o'z GitHub repozitoriyasiga joylaydi.
5.  Platformada GitHub repository yoki pull request havolasini yuboradi.
6.  Ekspert yechimni ko'rib chiqadi.
7.  Ekspert qabul qiladi, rad etadi yoki tuzatish so'raydi.
8.  Yakuniy natija foydalanuvchi profilida va topshiriq tarixida
    ko'rsatiladi.

Bir foydalanuvchi bitta topshiriq uchun bir nechta submission yuborishi
mumkin; avvalgi yuborilgan variantlar tarixi saqlanadi.

### 4.4. Kod yechimini tekshirish

MVP'da ikki xil tekshiruv usuli qo'llab-quvvatlanadi:

-   **Manual review:** ekspert GitHub havolasini va kodni qo'lda
    tekshiradi.
-   **Checklist/rubric review:** oldindan belgilangan mezonlar asosida
    ball yoki status beradi.

Ekspert quyidagilarni kiritishi mumkin:

-   Umumiy izoh.
-   Kuchli tomonlar.
-   Yaxshilash kerak bo'lgan jihatlar.
-   Mezонlar bo'yicha ball.
-   Yakuniy qaror.
-   Qayta topshirish uchun tavsiyalar.

Avtomatik test bajarish MVP doirasiga kirmaydi. Keyingi relizda xavfsiz
izolyatsiyalangan muhitda test runner qo'shilishi mumkin.

### 4.5. Loyihalar moduli (Projects)

Bu modul kichik, amaliy va jamoaviy loyihalarni e'lon qilish uchun
ishlatiladi.

**Loyiha maydonlari:**

-   Nomi va tavsifi.
-   Maqsad va kutilayotgan natija.
-   Texnologiyalar steki.
-   Qiyinlik darajasi.
-   Loyiha turi: Individual yoki Team.
-   Kerakli ishtirokchilar soni.
-   Kerakli rollar (Frontend, Backend, Designer, QA va boshqalar).
-   Muallif/mentor.
-   GitHub repository yoki loyiha havolasi (mavjud bo'lsa).
-   Qatnashish muddati.
-   Holat: Draft, Open, In progress, Completed, Archived.

**Imkoniyatlar:**

-   Loyihalar katalogini ko'rish va filtrlash.
-   Loyihaga qatnashish uchun ariza yuborish.
-   Loyiha egasi arizani qabul qilish yoki rad etishi.
-   Jamoa a'zolarini ko'rish.
-   Loyiha tavsifi va natijasini yangilash.
-   Yakuniy GitHub havolasini biriktirish.

MVP'da loyiha ichidagi murakkab vazifa boshqaruvi va real vaqt chat
talab qilinmaydi.

### 4.6. Academy --- o'quv materiallari

Academy bo'limi dasturchilarning amaliy ko'nikmalarini oshirishga xizmat
qiladi.

**Boshlang'ich mavzular:**

-   Git va GitHub asoslari.
-   GitHub repository yaratish.
-   Branch, commit, merge va pull request.
-   GitHub bilan jamoaviy ishlash.
-   GitLab asoslari.
-   README yozish va portfolio tayyorlash.
-   Kod sifati va dasturlash standartlari.

**Material turlari:**

-   Maqola.
-   Video havola.
-   Qo'llanma.
-   Amaliy dars.
-   Tashqi resurs.

Materiallar kategoriya, til va daraja bo'yicha tasniflanadi. Har bir
materialda muallif, qisqa tavsif, kontent, teglar va e'lon holati
bo'ladi.

### 4.7. Interview preparation --- IT suhbatlariga tayyorgarlik

Modul IT kompaniyalardagi texnik suhbatlarga tayyorlanishga yordam
beradi.

**Funksiyalar:**

-   Savollar katalogi.
-   Yo'nalish bo'yicha kategoriya: PHP, Laravel, JavaScript, Python,
    SQL, Algorithms, OOP va boshqalar.
-   Qiyinlik darajasi.
-   Savolga javob va tushuntirish.
-   Foydalanuvchining savolni saqlab qo'yishi.
-   Test formatidagi savollar (keyingi bosqichda kengaytiriladi).

Kontent administrator yoki vakolatli ekspert tomonidan boshqariladi.

### 4.8. Community va Forum

Hamjamiyat foydalanuvchilarning savol berishi, bilim almashishi va
muhokama olib borishi uchun xizmat qiladi.

**Forum imkoniyatlari:**

-   Mavzu yaratish.
-   Mavzu sarlavhasi, matni va teglarini kiritish.
-   Kategoriya tanlash.
-   Savolga javob yozish.
-   Javobga izoh qoldirish.
-   Javobni foydali deb belgilash.
-   Mavzuni kuzatish.
-   Mavzuni qidirish va filtrlash.
-   Shikoyat yuborish.
-   Moderator tomonidan mavzuni yashirish, yopish yoki o'chirish.

**Boshlang'ich kategoriyalar:**

-   General Programming.
-   Backend.
-   Frontend.
-   Mobile Development.
-   DevOps.
-   Databases.
-   Career & Interview.
-   Help / Q&A.
-   Open Source.

Forumda spam, haqorat, noqonuniy kontent va zararli havolalarga qarshi
moderatsiya mexanizmi bo'lishi shart.

### 4.9. Bildirishnomalar

Tizim ichki bildirishnomalarni taqdim etadi.

Bildirishnoma sabablari:

-   Topshiriqqa qabul qilinish.
-   Yechim holati o'zgarishi.
-   Ekspert izoh qoldirishi.
-   Loyihaga ariza holati o'zgarishi.
-   Forumdagi mavzuga javob yozilishi.
-   Foydalanuvchiga murojaat yoki eslatma yuborilishi.

Foydalanuvchi bildirishnomalarni ko'rishi va o'qilgan deb belgilashi
mumkin. E-mail xabarnomalar sozlamalar orqali boshqariladi.

### 4.10. Qidiruv

Platformada umumiy qidiruv bo'lishi kerak. Qidiruv quyidagi obyektlarni
qamrab oladi:

-   Foydalanuvchilar.
-   Topshiriqlar.
-   Loyihalar.
-   Academy materiallari.
-   Interview savollari.
-   Forum mavzulari.

Natijalar tur bo'yicha ajratiladi va tegishli sahifaga yo'naltiriladi.

### 4.11. Tariflar va Freemium modeli

Platforma Freemium modeli asosida ishlaydi.

**Free tarif:**

-   Ochiq topshiriqlarni ko'rish va ularda qatnashish.
-   Ochiq Academy materiallaridan foydalanish.
-   Forumda qatnashish.
-   Profil yaratish.
-   GitHub havolasini topshirish.

**Premium tarif uchun taklif etiladigan imkoniyatlar:**

-   Maxsus topshiriqlar va loyihalarga kirish.
-   Kengaytirilgan kod review.
-   Qo'shimcha o'quv materiallari.
-   Shaxsiy o'sish statistikasi.
-   Premium badge va sertifikatlar.
-   Mentorlik yoki ekspert sessiyalari.

Tariflar, narxlar va limitlar admin panel orqali boshqarilishi kerak.
MVP'da to'lov integratsiyasi majburiy emas; dastlab tarif va ruxsatlarni
boshqarish mexanizmi ishlab chiqiladi. To'lov provayderi tanlangach,
billing alohida texnik bosqich sifatida qo'shiladi.

------------------------------------------------------------------------

## 5. Sahifalar va navigatsiya

### 5.1. Ommaviy sahifalar

-   Bosh sahifa.
-   About / Platforma haqida.
-   Challenges katalogi.
-   Challenge detail.
-   Projects katalogi.
-   Project detail.
-   Academy katalogi.
-   Academy material detail.
-   Interview savollari.
-   Community / Forum.
-   Forum mavzusi.
-   Developer profili.
-   Login / Register.
-   Tariflar.
-   FAQ.
-   Contact.
-   Foydalanish shartlari.
-   Maxfiylik siyosati.

### 5.2. Shaxsiy kabinet

-   Dashboard.
-   Profilni tahrirlash.
-   Mening topshiriqlarim.
-   Mening submission'larim.
-   Mening loyihalarim.
-   Saqlangan materiallar.
-   Saqlangan interview savollari.
-   Bildirishnomalar.
-   Tarif va obuna.
-   Hisob sozlamalari.

### 5.3. Admin panel

-   Dashboard va umumiy statistika.
-   Foydalanuvchilar.
-   Rollar va ruxsatlar.
-   Ekspert arizalari/tasdiqlash.
-   Topshiriqlar.
-   Submission va review jarayonlari.
-   Loyihalar.
-   Academy kontenti.
-   Interview savollari.
-   Forum kategoriyalari va moderatsiya.
-   Shikoyatlar.
-   Tariflar.
-   Tillar va tarjimalar.
-   Sayt sozlamalari.
-   Audit log.
-   Hisobotlar.

------------------------------------------------------------------------

## 6. Asosiy biznes qoidalari

1.  Username va e-mail platforma bo'yicha noyob bo'lishi kerak.
2.  Foydalanuvchi topshiriqni boshlaganda uning ishtiroki alohida yozuv
    sifatida yaratiladi.
3.  Yechim topshirish uchun haqiqiy HTTP/HTTPS GitHub yoki GitLab
    havolasi qabul qilinadi; havola formati serverda tekshiriladi.
4.  Platforma MVP'da foydalanuvchining GitHub kodini o'z serverida
    saqlamaydi.
5.  Submission tarixi o'chirilmaydi; yangilanishlar yangi versiya
    sifatida saqlanadi.
6.  Ekspert faqat o'ziga biriktirilgan yoki ko'rib chiqish vakolati
    berilgan topshiriq submission'larini baholaydi.
7.  Topshiriq yakuniy holatga o'tgach, foydalanuvchiga natija va izoh
    ko'rsatiladi.
8.  Forumdagi kontent moderatsiya qilinishi va shikoyat qilish
    imkoniyati bo'lishi kerak.
9.  Premium kontentga kirish server tomonida tarif/obuna holati orqali
    tekshiriladi.
10. Foydalanuvchi o'ziga tegishli bo'lmagan ma'lumotlarni o'zgartira
    olmaydi.
11. O'chirilgan kontent zarur holatlarda soft delete orqali arxivlanadi.
12. Muhim admin va moderator harakatlari audit log'da saqlanadi.

------------------------------------------------------------------------

## 7. Texnik talablar

### 7.1. Backend

-   PHP 8.1 yoki Laravel 10 bilan mos PHP versiyasi.
-   Laravel 10.
-   Laravel Blade --- server-rendered sahifalar uchun.
-   Zaruratga qarab Livewire yoki Alpine.js kabi yengil interaktiv
    qatlam.
-   REST API --- kelajakdagi mobil ilova va tashqi integratsiyalar uchun
    versiyalangan holda.
-   Laravel Validation va Form Request orqali kiritmalarni tekshirish.
-   Laravel Policies/Gates yoki role-permission paketi orqali
    ruxsatlarni boshqarish.
-   Laravel Queue --- e-mail va fon vazifalari uchun.
-   Laravel Scheduler --- rejalashtirilgan vazifalar uchun.

### 7.2. Frontend

-   HTML5, CSS3.
-   Bootstrap 5 yoki Tailwind CSS (loyiha boshlanishida bittasi
    tanlanadi).
-   JavaScript.
-   Responsive dizayn: desktop, tablet va mobile.
-   UI komponentlari yagona dizayn tizimi asosida ishlab chiqiladi.
-   Interfeys o'zbek va rus tillarida ishlaydi.

### 7.3. Ma'lumotlar bazasi

-   MySQL 8.0 yoki Laravel 10 bilan mos MariaDB versiyasi.
-   Jadval va ustunlar uchun izchil nomlash standarti.
-   Foreign key, index va unique constraint'lardan foydalanish.
-   Migratsiyalar orqali schema boshqarish.
-   Muhim jadvallarda `created_at` va `updated_at`.
-   Zarur jadvallarda `deleted_at` (soft delete).
-   Sana-vaqt qiymatlarini bazada UTC formatida saqlash, interfeysda
    tegishli vaqt zonasida ko'rsatish.

### 7.4. Fayllar

-   Avatar va ruxsat etilgan qo'shimcha fayllar Laravel Storage orqali
    saqlanadi.
-   Fayl turi, hajmi va MIME turi tekshiriladi.
-   Fayl nomlari xavfsiz generatsiya qilinadi.
-   Ommaviy va maxfiy fayllar alohida disk/papkalarda boshqariladi.
-   MVP'da kod repozitoriyalari platformaga yuklanmaydi; GitHub/GitLab
    havolalari ishlatiladi.

### 7.5. Tashqi integratsiyalar

MVP:

-   E-mail jo'natish uchun SMTP.
-   GitHub/GitLab URL'larini saqlash va ko'rsatish.

Keyingi bosqich:

-   GitHub OAuth.
-   GitHub API.
-   GitLab API.
-   To'lov provayderi.
-   Telegram yoki boshqa xabarnoma kanallari.

### 7.6. Muhitlar

-   Local development.
-   Staging/test.
-   Production.

Har bir muhit uchun alohida `.env` sozlamalari ishlatiladi. Maxfiy
kalitlar Git repozitoriyasiga joylanmaydi.

------------------------------------------------------------------------

## 8. Xavfsizlik talablari

-   Parollar Laravel'ning xavfsiz hashing mexanizmi bilan saqlanishi
    kerak.
-   HTTPS production muhitida majburiy.
-   CSRF himoyasi yoqilgan bo'lishi kerak.
-   XSS'dan himoyalanish uchun foydalanuvchi kiritgan kontent xavfsiz
    chiqariladi.
-   SQL injection'ga qarshi Eloquent/Query Builder parametrizatsiyasidan
    foydalaniladi.
-   Har bir muhim amal uchun server tomonida authorization tekshiruvi
    bo'ladi.
-   Login va forma endpoint'larida rate limiting qo'llanadi.
-   Fayl yuklashda MIME, hajm va kengaytma tekshiriladi.
-   Admin panelga kuchli autentifikatsiya va qat'iy ruxsatlar
    qo'llanadi.
-   Parol tiklash tokenlari muddati cheklangan bo'ladi.
-   Production'da `APP_DEBUG=false`.
-   Xatolar va xavfsizlikka oid hodisalar log qilinadi, lekin parol va
    maxfiy tokenlar log'ga yozilmaydi.
-   Ma'lumotlar bazasi va fayllar uchun muntazam backup siyosati
    belgilanadi.
-   GitHub/GitLab havolalari qabul qilinganda faqat ruxsat etilgan
    domenlar va URL sxemalari qabul qilinadi.
-   Foydalanuvchi kontentini ko'rsatishda HTML sanitizatsiyasi yoki
    xavfsiz Markdown renderer ishlatiladi.
-   Admin va moderator harakatlari audit qilinadi.

------------------------------------------------------------------------

## 9. Nofunksional talablar

### 9.1. Ishlash tezligi

-   Oddiy sahifalar odatiy yuklama sharoitida 3 soniyadan kam vaqt
    ichida ochilishi maqsad qilinadi.
-   Katalog sahifalarida pagination va kerakli indekslardan
    foydalaniladi.
-   Og'ir vazifalar queue orqali bajariladi.
-   Kerakli joylarda cache qo'llanadi.

### 9.2. Moslashuvchanlik

-   Platforma mobil qurilmalarda qulay ishlashi kerak.
-   Asosiy foydalanuvchi jarayonlari mobil ekranda ham bajarilishi
    kerak.
-   UI elementlari yagona komponentlar tizimidan foydalanadi.

### 9.3. Kengayuvchanlik

-   Modullar mantiqan ajratilgan bo'lishi kerak.
-   Biznes logika Controller ichida haddan tashqari jamlanmasligi kerak.
-   Service/Action qatlamidan foydalanish tavsiya etiladi.
-   API versiyalash uchun `/api/v1` prefiksi qo'llanadi.
-   Yangi til va yangi rol qo'shish mavjud modullarni qayta yozishni
    talab qilmasligi kerak.

### 9.4. Qo'llab-quvvatlash

-   Xatolar log qilinadi.
-   Backup va tiklash jarayoni hujjatlashtiriladi.
-   Muhim biznes jarayonlari uchun avtomatlashtirilgan testlar yoziladi.
-   Production deploy jarayoni takrorlanuvchi bo'lishi kerak.

------------------------------------------------------------------------

## 10. Tavsiya etiladigan ma'lumotlar bazasi obyektlari

Quyidagi ro'yxat dastlabki ma'lumotlar modeli uchun mo'ljallangan.
Yakuniy ERD loyihalash bosqichida aniqlashtiriladi.

  Jadval                        Vazifasi
  ----------------------------- --------------------------------------
  users                         Foydalanuvchi akkauntlari
  profiles                      Profil ma'lumotlari
  roles                         Foydalanuvchi rollari
  permissions                   Ruxsatlar
  model_has_roles / role_user   Rollarni foydalanuvchiga biriktirish
  technologies                  Dasturlash tillari va texnologiyalar
  user_technologies             Foydalanuvchi ko'nikmalari
  categories                    Umumiy kategoriyalar
  challenges                    Topshiriqlar
  challenge_technologies        Topshiriq texnologiyalari
  challenge_participants        Topshiriq ishtiroklari
  submissions                   Yechim topshirishlar
  submission_reviews            Ekspert tekshiruvlari
  projects                      Loyihalar
  project_members               Loyiha ishtirokchilari
  project_applications          Loyihaga qatnashish arizalari
  learning_categories           Academy kategoriyalari
  learning_materials            O'quv materiallari
  interview_categories          Intervyu savollari kategoriyalari
  interview_questions           Intervyu savollari
  forum_categories              Forum kategoriyalari
  forum_topics                  Forum mavzulari
  forum_replies                 Forum javoblari
  forum_comments                Izohlar (agar alohida zarur bo'lsa)
  tags                          Teglar
  taggables                     Polimorf teg bog'lanishlari
  bookmarks                     Saqlangan materiallar va savollar
  notifications                 Bildirishnomalar
  reports                       Shikoyatlar
  plans                         Tariflar
  subscriptions                 Obunalar
  achievements                  Yutuqlar
  user_achievements             Foydalanuvchi yutuqlari
  certificates                  Sertifikatlar
  settings                      Platforma sozlamalari
  audit_logs                    Muhim amallar tarixi

Rollar va ruxsatlar uchun Spatie Laravel Permission kabi yechimdan
foydalanish mumkin. Bunda paket jadvallari alohida qo'lda
takrorlanmasligi kerak.

------------------------------------------------------------------------

## 11. Asosiy foydalanuvchi ssenariylari

### 11.1. Developer topshiriq bajaradi

1.  Foydalanuvchi ro'yxatdan o'tadi va e-mailini tasdiqlaydi.
2.  Profilini to'ldiradi.
3.  Challenges sahifasiga kiradi.
4.  Til, texnologiya va daraja bo'yicha topshiriq tanlaydi.
5.  "Start challenge" tugmasini bosadi.
6.  Kodni GitHub'da ishlab chiqadi.
7.  GitHub havolasini submission shaklida yuboradi.
8.  Ekspert tekshiradi.
9.  Foydalanuvchi natija va tavsiyalarni oladi.
10. Qabul qilingan topshiriq profilidagi bajarilgan ishlar ro'yxatida
    ko'rinadi.

### 11.2. Ekspert topshiriq joylaydi

1.  Ekspert kabinetga kiradi.
2.  Yangi topshiriq yaratadi.
3.  Tavsif, texnologiyalar, qiyinlik va baholash mezonlarini kiritadi.
4.  Saqlaydi va nashrga yuboradi.
5.  Vakolatli shaxs tasdiqlaydi yoki qayta ishlashga qaytaradi.
6.  Topshiriq katalogda e'lon qilinadi.

### 11.3. Ekspert yechimni tekshiradi

1.  Ekspert tekshirilishi kerak bo'lgan submission'lar ro'yxatini
    ochadi.
2.  GitHub havolasini ko'rib chiqadi.
3.  Baholash mezonlari bo'yicha fikr bildiradi.
4.  Accepted, Revision requested yoki Rejected holatini belgilaydi.
5.  Tizim foydalanuvchiga bildirishnoma yuboradi.

### 11.4. Foydalanuvchi forumda savol beradi

1.  Foydalanuvchi forum kategoriyasini tanlaydi.
2.  Sarlavha, savol matni va teglarni kiritadi.
3.  Mavzuni e'lon qiladi.
4.  Boshqa foydalanuvchilar javob yozadi.
5.  Muallif foydali javobni belgilashi mumkin.
6.  Moderator zarur bo'lsa mavzuni boshqaradi.

------------------------------------------------------------------------

## 12. Admin panel talablari

Administrator quyidagilarni boshqara olishi kerak:

-   Foydalanuvchini ko'rish, tahrirlash, bloklash va blokdan chiqarish.
-   Rol va ruxsatlarni boshqarish.
-   Ekspert maqomini tasdiqlash yoki bekor qilish.
-   Topshiriq va loyihalarni yaratish, tahrirlash, tasdiqlash va
    arxivlash.
-   Submission va review holatlarini kuzatish.
-   Academy va Interview kontentini boshqarish.
-   Forum kategoriyalari va shikoyatlarni boshqarish.
-   Tarif va obuna qoidalarini boshqarish.
-   Platforma tillari va tarjimalarini boshqarish.
-   Umumiy statistika va hisobotlarni ko'rish.
-   Audit log'ni ko'rish.

Admin paneldagi xavfli amallar tasdiqlash oynasi bilan himoyalanishi
kerak.

------------------------------------------------------------------------

## 13. Dizayn va UX talablari

### 13.1. Brend identiteti

-   Brend: Codinity.
-   Asosiy slogan: **Code Together. Grow Together.**
-   Asosiy rang: Electric Blue `#2878FF`.
-   Ikkinchi rang: Deep Purple `#792EFF`.
-   Fon rangi: Midnight Navy `#080D2B`.
-   Oq rang: `#FFFFFF`.
-   Logo konsepsiyasi: `C` harfi va kod belgilarining (`< >`)
    uyg'unligi.

### 13.2. Dizayn tamoyillari

-   Zamonaviy, minimalistik va developer auditoriyasiga mos interfeys.
-   O'qilishi oson shriftlar va aniq vizual ierarxiya.
-   Ortiqcha animatsiyalardan qochish.
-   Desktop va mobil uchun alohida qulay navigatsiya.
-   Formlarda aniq validatsiya va tushunarli xatolik xabarlari.
-   Bo'sh holatlar (empty states), yuklanish va muvaffaqiyat holatlari
    loyihalanadi.
-   Rang kontrasti va klaviatura orqali boshqarish imkoniyatlariga
    e'tibor beriladi.

------------------------------------------------------------------------

## 14. Testlash va qabul qilish mezonlari

Platforma quyidagi mezonlar bajarilganda MVP sifatida qabul qilinadi:

1.  Foydalanuvchi ro'yxatdan o'tishi, e-mailini tasdiqlashi, tizimga
    kirishi va parolini tiklashi mumkin.
2.  Foydalanuvchi profilini yaratishi va tahrirlashi mumkin.
3.  Administrator rollar va ruxsatlarni boshqara oladi.
4.  Ekspert topshiriq yaratishi, tasdiqlatishi va e'lon qilishi mumkin.
5.  Developer topshiriqni boshlashi va GitHub havolasini yuborishi
    mumkin.
6.  Ekspert submission'ni ko'rib chiqib, izoh va status bera oladi.
7.  Foydalanuvchi o'z submission tarixini ko'ra oladi.
8.  Loyiha yaratish, ariza yuborish va a'zolarni boshqarishning MVP
    jarayoni ishlaydi.
9.  Academy materiallari va interview savollari admin paneldan
    boshqariladi.
10. Forumda mavzu va javob yaratish, shikoyat yuborish mumkin.
11. Bildirishnomalar tegishli hodisalarda yaratiladi.
12. O'zbek va rus tillari o'rtasida almashish ishlaydi.
13. Premium kontentga kirish server tomonida cheklanadi.
14. Asosiy sahifalar mobil va desktop ekranlarda to'g'ri ishlaydi.
15. Ruxsatsiz foydalanuvchi himoyalangan amallarni bajara olmaydi.
16. Muhim jarayonlar uchun feature testlar mavjud.
17. Production muhitida debug rejimi o'chirilgan va HTTPS yoqilgan.

### 14.1. Test turlari

-   Unit test.
-   Feature test.
-   Authorization test.
-   Form validation test.
-   Asosiy foydalanuvchi ssenariylari bo'yicha end-to-end test.
-   Responsive UI tekshiruvi.
-   Xavfsizlik tekshiruvi.
-   Yuklama testi (foydalanuvchilar soni va hosting imkoniyatiga mos
    ravishda).

------------------------------------------------------------------------

## 15. Amalga oshirish bosqichlari

  -----------------------------------------------------------------------
  Bosqich                 Ishlar                  Natija
  ----------------------- ----------------------- -----------------------
  1\. Tahlil va dizayn    Talablarni              Tasdiqlangan UX/UI
                          aniqlashtirish, user    
                          flow, wireframe, UI kit 

  2\. Texnik poydevor     Laravel 10, DB,         Ishlaydigan asos
                          autentifikatsiya,       
                          rollar, tillar          

  3\. Profil va dashboard Profil, ko'nikmalar,    Developer profili
                          shaxsiy kabinet         

  4\. Challenges          Topshiriq katalogi,     Amaliy topshiriqlar
                          qatnashish, submission  moduli

  5\. Review              Ekspert kabineti,       Kod review jarayoni
                          baholash, statuslar     

  6\. Projects            Loyiha katalogi,        Loyiha moduli
                          arizalar, jamoa         

  7\. Academy va          Materiallar va savollar O'quv modullari
  Interview               katalogi                

  8\. Community           Forum, javoblar,        Hamjamiyat moduli
                          moderatsiya             

  9\. Admin va            Admin panel, tariflar,  Boshqaruv moduli
  monetizatsiya           ruxsatlar               

  10\. Test va ishga      QA, xavfsizlik, deploy, MVP production
  tushirish               backup                  
  -----------------------------------------------------------------------

Bosqichlar ketma-ketligi jamoa hajmi va yakuniy dizayn qarorlariga qarab
o'zgartirilishi mumkin.

------------------------------------------------------------------------

## 16. MVP doirasidagi ustuvorliklar

### Must-have

-   Autentifikatsiya va profil.
-   Rollar va ruxsatlar.
-   Challenges katalogi va submission.
-   GitHub havolasini yuborish.
-   Manual/rubric review.
-   Admin panel.
-   O'zbek va rus tillari.
-   Responsive interfeys.
-   Forumning asosiy funksiyalari.

### Should-have

-   Projects va loyiha arizalari.
-   Academy.
-   Interview savollari.
-   Bildirishnomalar.
-   Foydalanuvchi yutuqlari.
-   Tarif va Premium kontent cheklovlari.

### Could-have

-   GitHub OAuth va API integratsiyasi.
-   Avtomatik test runner.
-   Sertifikat generatori.
-   Kengaytirilgan analitika.
-   Telegram bildirishnomalari.
-   Jamoaviy task board.

------------------------------------------------------------------------

## 17. Topshiriladigan natijalar

Ishlab chiqish yakunida quyidagilar topshirilishi kerak:

-   Laravel 10 asosidagi ishlaydigan web-platforma.
-   Source code Git repozitoriyada.
-   Ma'lumotlar bazasi migratsiyalari va seed'lar.
-   `.env.example` namunasi.
-   O'rnatish va deploy bo'yicha README.
-   Admin akkauntini xavfsiz yaratish yo'riqnomasi.
-   Asosiy modullar bo'yicha testlar.
-   Foydalanuvchi va administrator uchun qisqa qo'llanma.
-   Backup va tiklash bo'yicha yo'riqnoma.

------------------------------------------------------------------------

## 18. Taxminlar va ochiq qarorlar

Quyidagi masalalar dasturlash boshlanishidan oldin yakuniy tasdiqlanishi
kerak:

1.  Frontend: Blade + Bootstrap 5 yoki Blade + Tailwind CSS.
2.  Admin panel: tayyor admin panel paketi yoki maxsus UI.
3.  GitHub integratsiyasi: MVP'da oddiy havola yoki birinchi relizdayoq
    OAuth.
4.  Ekspertlarni tasdiqlash: admin qo'lda tasdiqlaydimi yoki taklifnoma
    orqali qo'shiladimi.
5.  Premium obuna: dastlab faqat tarif/huquq boshqaruvi yoki real to'lov
    integratsiyasi.
6.  Forumda Markdown ishlatiladimi yoki rich-text editor.
7.  Jamoaviy loyihalarda chat va vazifa taqsimoti qaysi relizda
    qo'shiladi.
8.  Sertifikatlar platforma tomonidan beriladimi va ularni tekshirish
    sahifasi bo'ladimi.
9.  Platformaning dastlabki hosting va server resurslari.
10. Kontentni nashr qilishdan oldin moderator tasdig'i talab qilinadimi.

------------------------------------------------------------------------

## 19. Yakuniy ta'rif

Codinity --- dasturchilar o'rganadigan, amaliy topshiriqlarni
bajaradigan, loyihalarda qatnashadigan, GitHub orqali ishlarini namoyish
qiladigan va hamjamiyat bilan birga rivojlanadigan platforma.

**Codinity --- Code Together. Grow Together.**
