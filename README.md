
UNIVERSITETI “UKSHIN HOTI” – PRIZREN
FAKULTETI I SHKENCAVE KOMPJUTERIKE
DIZAJNIMI I SOFTUERËVE



RAPORTI 1 TEKNIK



Tema:
SISTEMI PËR MENAXHIMIN E QENDRAVE SPORTIVE
Lënda: Projekt






Studenti/ja: Fjolla Bajraktari-240329097                                                  Prof: Endrit Fetahi
                                





Prizren, 2027
1. HYRJE 
Qendrat sportive ofrojnë shërbime të ndryshme, si palestër, fusha sportive, kurse grupore dhe aktivitete individuale. Kur rezervimet, oraret, anëtarësimet dhe pagesat menaxhohen me shënime në letër, tabela të ndara ose komunikim jo të centralizuar, mund të paraqiten probleme si rezervime të dyfishta, paqartësi në orare, vështirësi në përcjelljen e anëtarësimeve dhe humbje kohe për stafin.
Projekti propozon një aplikacion ëeb për menaxhimin e qendrave sportive. Sistemi do t’i mbledhë në një vend të dhënat për anëtarët, hapësirat sportive, oraret, rezervimet, trajnerët dhe pagesat. Qëllimi është të lehtësojë punën administrative dhe t’u mundësojë përdoruesve të shohin disponueshmërinë dhe të menaxhojnë rezervimet sipas rolit të tyre.

2. PËRDORUESIT DHE ROLET
Roli	Përgjegjësitë kryesore
Administratori	Menaxhon përdoruesit, qendrat/hapësirat sportive, oraret, shërbimet dhe raportet.
Punonjësi/Recepsionisti	Regjistron anëtarë, krijon ose anulon rezervime dhe regjistron pagesa.
Anëtari/Klienti	Shikon shërbimet dhe oraret, rezervon hapësira ose aktivitete dhe sheh rezervimet e veta.
Trajneri	Shikon orarin dhe aktivitetet ku është caktuar; administron informacionin bazë të seancave të veta.

3. QËLLIMET DHE FUNKSIONALITETET KRYESORE
Regjistrimi dhe autentikimi i përdoruesve.
Menaxhimi i profileve të anëtarëve dhe roleve të tyre.
Regjistrimi dhe përditësimi i hapësirave sportive dhe shërbimeve.
Krijimi dhe menaxhimi i orareve për hapësirat, kurset dhe trajnerët.
Kontrollimi i disponueshmërisë para krijimit të rezervimit.
Krijimi, shikimi dhe anulimi i rezervimeve sipas rregullave të sistemit.
Regjistrimi i pagesave dhe shikimi i statusit të pagesës.
Gjenerimi i raporteve bazë për rezervime, anëtarësi dhe pagesa.

4. RRJEDHA KRYESORE E APLIKACIONIT (USER FLOË)
Përdoruesi hap aplikacionin dhe identifikohet me email dhe fjalëkalim.
Sistemi kontrollon të dhënat dhe rolin e përdoruesit.
Anëtari zgjedh shërbimin ose hapësirën sportive dhe datën/orën e dëshiruar.
Sistemi kontrollon nëse orari është i lirë dhe nëse nuk ka rezervim konfliktues.
Nëse ka disponueshmëri, sistemi ruan rezervimin dhe e shfaq në listën e rezervimeve.
Punonjësi/administratori mund të shohë rezervimin dhe të regjistrojë pagesën ose statusin e saj.

5. KËRKESAT FUNKSIONALE
ID	Kërkesa funksionale	Kriteri i pranimit / testimi
KF-01	Përdoruesi mund të regjistrohet me emër, email dhe fjalëkalim.	Regjistrimi me të dhëna valide krijon llogari; emaili i përdorur më parë refuzohet.
KF-02	Përdoruesi i regjistruar mund të kyçet dhe të çkyçet.	Të dhënat valide lejojnë hyrjen; fjalëkalimi i gabuar nuk lejon hyrjen.
KF-03	Administratori mund të krijojë, ndryshojë dhe çaktivizojë hapësira sportive.	Hapësira ruhet me emër, lloj dhe kapacitet; të dhënat e detyrueshme nuk mund të lihen bosh.
KF-04	Administratori ose punonjësi mund të krijojë dhe ndryshojë orare.	Orari ruhet vetëm nëse koha e fillimit është para kohës së përfundimit.
KF-05	Anëtari mund të shohë shërbimet dhe oraret e disponueshme.	Lista shfaq vetëm shërbimet aktive dhe oraret që nuk janë të zëna.
KF-06	Anëtari mund të krijojë rezervim për një hapësirë ose aktivitet.	Rezervimi ruhet vetëm kur hapësira/orari është i lirë.
KF-07	Sistemi nuk lejon dy rezervime aktive për të njëjtën hapësirë në intervale kohore që mbivendosen.	Dy kërkesa konfliktuese nuk mund të përfundojnë të dyja si rezervime aktive.
KF-08	Anëtari mund të shohë dhe të anulojë rezervimet e veta.	Anëtari nuk mund të shohë ose anulojë rezervime të një anëtari tjetër.
KF-09	Punonjësi mund të regjistrojë pagesën e një anëtari.	Pagesa ruhet me shumën, datën, metodën dhe statusin.
KF-10	Administratori mund të shohë raporte bazë për rezervimet dhe pagesat.	Raporti mund të filtrohet sipas periudhës dhe shfaq numrin e rezervimeve dhe shumën e pagesave të regjistruara.
KF-11	Administratori mund t’i caktojë një trajner një aktiviteti/orari.	Aktiviteti shfaq trajnerin e caktuar dhe nuk pranon caktim të paplotë.
KF-12	Sistemi ruan statusin e rezervimit.	Rezervimi mund të jetë të paktën 'Aktiv', 'Anuluar' ose 'Përfunduar'.

6. KËRKESAT JOFUNKSIONALE
ID	Kërkesa jofunksionale	Si verifikohet
KJF-01	Fjalëkalimet ruhen vetëm si hash i sigurt, jo si tekst i lexueshëm.	Kontrollohet databaza dhe konfirmohet se nuk përmban fjalëkalime në tekst të thjeshtë.
KJF-02	Faqet private dhe backend-it-të përkatëse kërkojnë autentikim dhe kontroll të rolit.	Kërkesa pa sesion/sesion valid refuzohet; roli pa leje merr përgjigje 403 ose ekuivalente.
KJF-03	Sistemi duhet të jetë i përdorshëm në ekran desktop dhe mobil.	Testohen faqet kryesore në gjerësi ekrani 360 px dhe 1366 px pa humbje të funksioneve kryesore.
KJF-04	Për veprimet e zakonshme, përgjigjja e sistemit duhet të jetë brenda 3 sekondave në kushte normale testimi.	Kryhen të paktën 10 kërkesa testuese dhe matet koha e përgjigjes.
KJF-05	Të dhënat e futura nga përdoruesi validohen në backend.	Vlerat e pavlefshme, fushat e detyrueshme bosh dhe formatet e gabuara refuzohen.
KJF-06	Sistemi duhet të ruajë integritetin e të dhënave përmes çelësave primarë dhe të huaj.	Nuk lejohet pagesë/rezervim që lidhet me anëtar ose orar që nuk ekziston.
KJF-07	Mesazhet e gabimit duhet të jenë të kuptueshme dhe të mos ekspozojnë detaje teknike ose fjalëkalime.	Testohen gabimet e kyçjes, rezervimit dhe ruajtjes së të dhënave.
KJF-08	Kodi burimor dhe konfigurimet dokumentohen në repository; sekretet nuk ruhen në Git.	Kontrollohet repository për README dhe mungesë të fjalëkalimeve/backend-it keys.

7. TEKNOLOGJITË E PROPOZUARA (TECH STACK)
Shtresa	Teknologjia	Arsyeja e zgjedhjes
Frontend	HTML + CSS	HTML dhe CSS përdoren për strukturën dhe pamjen e faqeve; janë të përshtatshme për ndërfaqe të thjeshtë ëeb.
Backend	PHP	PHP përpunon formularët, kontrollon të dhënat, zbaton rregullat e rezervimit dhe komunikon me MySQL.
Database	MySQL	Databazë relacionale e përshtatshme për anëtarë, rezervime, orare dhe pagesa me relacione të qarta.
Komunikimi	HTTP/HTTPS dhe forma HTML	Përdoruesi dërgon të dhëna përmes formularëve HTML; në publikim përdoret HTTPS për të mbrojtur komunikimin.
Kontrolli i versioneve	Git + GitHub	Ruajtje e historikut të kodit, bashkëpunim dhe demonstrim i progresit.
Testimi	Teste manuale dhe kontrolle në PHP	Testohen formularët, autentikimi, validimet dhe rregullat e rezervimit në shfletues dhe në backend.

8. DIAGRAMI I ARKITEKTURËS SË SISTEMIT
PËRDORUESI (Admin / Punonjës / Anëtar / Trajner)
FRONTEND – HTML + CSS (faqet dhe formularët)
HTTP/HTTPS – dërgimi i të dhënave nga formularët
BACKEND – PHP (autentikim, role, rezervime, pagesa)
DATABASE – MySQL (tabelat dhe relacionet)



9. MODELI FILLESTAR I DATABAZËS
Modeli përdor databazë relacionale. Çdo tabelë ka primary key (PK); foreign key (FK) lidh të dhënat që varen nga entitete të tjera.
Tabela	Fushat kryesore	Shpjegimi
Users	user_id (PK), full_name, email (UNIQUE), passëord_hash, role, created_at, is_active	Llogaritë e të gjithë përdoruesve dhe roli i tyre.
Members	member_id (PK), user_id (FK, UNIQUE), phone, membership_start, membership_end, status	Të dhënat e anëtarësisë; user_id lidhet me Users.
SportsFacilities	facility_id (PK), name, facility_type, capacity, location, is_active	Hapësirat sportive, p.sh. fusha, sallë ose palestër.
Trainers	trainer_id (PK), user_id (FK, UNIQUE), specialization	Të dhënat e trajnerëve; llogaria lidhet me Users.
Activities	activity_id (PK), name, description, capacity, trainer_id (FK, NULL)	Aktivitete/kurse dhe trajneri i caktuar, nëse ka.
Schedules	schedule_id (PK), facility_id (FK, NULL), activity_id (FK, NULL), start_at, end_at, status	Orari i një hapësire ose aktiviteti. Njëri prej facility_id/activity_id duhet të jetë i plotësuar sipas llojit të orarit.
Bookings	booking_id (PK), member_id (FK), schedule_id (FK), booked_at, status	Rezervimi i anëtarit për një orar.
Payments	payment_id (PK), member_id (FK), booking_id (FK, NULL), amount, currency, method, status, paid_at	Pagesat e anëtarit; mund të lidhen me rezervim ose anëtarësi.








10. RELACIONET KRYESORE DHE ARSYETIMI
Relacioni	Kardinaliteti	Arsyetimi
Users – Members	1 : 0..1	Një llogari mund të ketë maksimumi një profil anëtari; profili i anëtarit i përket një llogarie.
Users – Trainers	1 : 0..1	Një llogari mund të ketë maksimumi një profil trajneri.
Members – Bookings	1 : N	Një anëtar mund të bëjë shumë rezervime, por çdo rezervim i përket një anëtari.
Schedules – Bookings	1 : N	Një orar mund të ketë shumë rezervime nëse është aktivitet grupor; kapaciteti duhet të respektohet. Për hapësira me përdorim individual, lejohet vetëm një rezervim aktiv në të njëjtin interval.
SportsFacilities – Schedules	1 : N	Një hapësirë mund të ketë shumë orare në kohë të ndryshme; çdo orar i hapësirës lidhet me një hapësirë.
Activities – Schedules	1 : N	Një aktivitet mund të zhvillohet në shumë orare.
Trainers – Activities	1 : N	Një trajner mund të udhëheqë disa aktivitete; për modelin fillestar, çdo aktivitet ka maksimumi një trajner.
Members – Payments	1 : N	Një anëtar mund të kryejë shumë pagesa; çdo pagesë lidhet me një anëtar.
Bookings – Payments	1 : 0..N	Një rezervim mund të mos ketë pagesë të regjistruar ose mund të ketë disa regjistrime pagese, p.sh. pagesë dhe rimbursim, nëse kjo mbështetet.






11. DIAGRAMI TEKSTUAL I RELACIONEVE TË DATABAZËS
Users(user_id PK)
  | 1                 | 1
  |                   |
  | 0..1              | 0..1
Members (member_id PK)   Trainers (trainer_id PK)
  | 1                         | 1
  |                           |
  | N                         | N
Bookings (booking_id PK)   Activities (activity_id PK)
  | N                         | 1
  |                           |
  | 0..N                      | N
Payments (payment_id PK)  Schedules (schedule_id PK)
                              |
                              | N
                              |
                              | 1
                       SportsFacilities (facility_id PK)

FK links:
Members.user_id -> Users.user_id
Trainers.user_id -> Users.user_id
Bookings.member_id -> Members.member_id
Bookings.schedule_id -> Schedules.schedule_id
Payments.member_id -> Members.member_id
Payments.booking_id -> Bookings.booking_id
Schedules.facility_id -> SportsFacilities.facility_id
Schedules.activity_id -> Activities.activity_id
Activities.trainer_id -> Trainers.trainer_id
Bookings.member_id -> Members.member_id
Bookings.schedule_id -> Schedules.schedule_id
Payments.member_id -> Members.member_id
Payments.booking_id -> Bookings.booking_id
Schedules.facility_id -> SportsFacilities.facility_id
Schedules.activity_id -> Activities.activity_id
Activities.trainer_id -> Trainers.trainer_id

12. ÇFARË PËRFSHIHET DHE ÇFARË NUK PËRFSHIHET NË PROJEKT
Menaxhimi i llogarive dhe roleve bazë.
Menaxhimi i hapësirave, aktiviteteve dhe orareve.
Rezervimet dhe kontrolli i konflikteve të orareve.
Regjistrimi manual i pagesave dhe statusit të tyre.
Raporte të thjeshta për përdorim administrativ.

13. PLANI I PUNËS DERI NË RAPORTIN TEKNIK 2
Faza	Detyrat	Rezultati i pritshëm
Java 1	Krijimi i repository-t, README dhe strukturës së frontend/backend.	Krijimi i repository-t, README dhe strukturës së frontend/backend.
Java 2	Krijimi i skemës së databazës dhe lidhjeve kryesore.	Tabelat fillestare dhe diagrami ER.

Java 3	Implementimi i regjistrimit, kyçjes dhe roleve bazë.	Autentikim fillestar dhe mbrojtje e faqeve private.
Java 4	Implementimi i CRUD për hapësirat, aktivitetet dhe oraret.	Administratori mund të menaxhojë të dhënat kryesore.
Java 5	Implementimi i listimit të orareve dhe krijimit/anulimit të rezervimeve.	Rrjedha kryesore e rezervimit funksionon.
Java 6	Testimi i konflikteve, validimeve dhe përmirësimi i ndërfaqes.	Demonstrim i një prototipi funksional dhe listë testesh.


14. PËRFUNDIM
Raporti përcakton problemin, prdoruesit, funksionalitetet, kërkesat e testueshme, teknologjitë, arkitekturën dhe modelin fillestar të të dhënave për Sistemin e Menaxhimit të Qendrave Sportive. Në fazën e parë synohet të vërtetohet se zgjidhja është e planifikuar dhe e realizueshme. Implementimi do të zhvillohet gradualisht, duke filluar nga databaza dhe autentikimi e më pas duke kaluar te oraret, rezervimet dhe raportet.


RAPORTI TEKNIK 2
Nga Dizajni në Implementim Real: Databaza, Backend Logjika dhe API Endpoints

1. HYRJE DHE OBJEKTIVAT E RAPORTIT TË DYTË
Në vazhdimësi të Raportit të Parë, ku u përcaktuan kërkesat funksionale, rolet e përdoruesve dhe
arkitektura fillestare, Raporti i Dytë shënon kalimin nga faza e dizajnit dhe planifikimit konceptual
në implementimin real të sistemit. Fokusi kryesor i kësaj faze është zhvillimi i shtresës së të
dhënave (Data Layer) dhe logjikës së backend-it për Sistemin e Menaxhimit të Qendrave Sportive.
Gjatë kësaj faze është realizuar krijimi fizikisht i databazës në MySQL (përmes phpMyAdmin), lidhjae sigurt me backend-in e zhvilluar në PHP përmes mekanizmit PDO (PHP Data Objects), si dhendërtimi i logjikës për kontrollin e konflikteve të orareve (Double Booking), validimin e të dhënavedhe autentikimin e përdoruesve.

2. SHTRESA E TË DHËNAVE (DATABASE IMPLEMENTATION)
Databaza e sistemit është emërtuar qendra_sportive dhe është implementuar me sukses në MySQL
Server. Të gjitha tabelat përmbajnë çelësat primarë (PRIMARY KEY), çelësat e huaj (FOREIGN KEY)me rregullat e integritetit referencial, si dhe llojet e duhura të të dhënave dhe constraints.
Tabela	Fushat kryesore &Constraints	Lidhje(FK)	Rëndësia &amp; Logjika
users	user_id (PK, AUTO_INC)
full_name (NOT NULL)
email (UNIQUE, NOT NULL)
password_hash (VARCHAR
255)
role (ENUM: admin, staff,
member, trainer)
created_at, is_active	--	Llogaritë e përdoruesve.
Emaili është UNIQUE për të
parandaluar duplikimet.
sportsfacilities	facility_id (PK)
name (VARCHAR 100)
facility_type (VARCHAR 50)
capacity (INT)
is_active (TINYINT)	--	Hapësirat sportive (fusha
futbolli, tenisi, sallë, etj.).
schedules	schedule_id (PK)
facility_id (FK)
start_at (DATETIME)
end_at (DATETIME)
status (VARCHAR)	facility_id -&gt;
sportsfacilities.facility_
id	Oraret e caktuara për
hapësirat ose aktivitetet.
bookings	booking_id (PK)
user_id (FK)
schedule_id (FK)
booked_at (TIMESTAMP)
status (ENUM: Aktiv,
Anuluar, Përfunduar)	user_id -&gt; users.user_id
schedule_id -&gt;
schedules.schedule_id	Rezervimet e anëtarëve.
Lidh përdoruesin me orarin
e zgjedhur.
members 	member_id (PK)
user_id (FK, UNIQUE)
phone, status	user_id -&gt; users.user_id	Profili plotësues i
anëtarësisë për përdoruesit
me rol member.
payments	payment_id (PK)
member_id (FK)
booking_id (FK, NULL)
amount, paid_at	member_id -&gt;
members.member_id
booking_id -&gt;
bookings.booking_id	Regjistrimi i pagesave të
anëtarëve.

2.2 Ndryshimet nga Versioni Fillestar dhe Arsyetimi i Constraints
• Emërtimi i Databazës: Databaza u zyrtarizua me emrin qendra_sportive për t’u përputhur
saktësisht me konfigurimet e lokaleve të serverit Apache/MySQL në XAMPP.
• Integrity Constraints: U përdor ON DELETE CASCADE te Foreign Keys për të siguruar fshirjen
ose përditësimin konsistent të të dhënave relacionale.
• Indeksimi dhe Uniciteti: Fusha email është caktuar UNIQUE për të mos lejuar regjistrimin e
shumëfishtë. Fusha schedule_id është indeksuar automatikisht përmes Foreign Key për të lehtësuar
kërkimet e shpejta gjatë kontrollit të mbivendosjes së orareve.


3. BACKEND LOGJIKA DHE LIDHJA ME DATABAZËN
Logjika e backend-it është ndërtuar në PHP duke përdorur PDO (PHP Data Objects). PDO u zgjodh
sepse ofron mbrojtje maksimale ndaj SQL Injection përmes Prepared Statements dhe e bën
menaxhimin e përjashtimeve (Exceptions) shumë eficient.
3.1 Lidhja me Databazën (db.php)
Fajli db.php realizon lidhjen me MySQL serverin në localhost dhe vendos modalitetin e gabimeve në ERRMODE_EXCEPTION.
 

4. API ENDPOINTS DHE TRAJTIMI I GABIMEVE (REST API &AMP; ERROR HANDLING)
Sistemi komunikon me klientin (browser/frontend ose Postman) përmes kërkesave HTTP dhe
përgjigjeve të strukturuara në formatin JSON. Më poshtë paraqiten endpoint-et kryesore të sistemit:
Method	Endpoint	Qëllimi	Status Code &amp; Output
Post	/login.php	Autentikimi i përdoruesit
(kontrolli i fjalëkalimit me
password_verify)	HTTP 200 (Success) / HTTP
401 (Unauthorized)
Get	/facilities.php	Kthen listën e hapësirave
sportive aktive në
dispozicion	HTTP 200 OK (JSON Array
of Facilities)
Post	/create_booking.php	Krijon një rezervim të ri
duke kontrolluar
disponueshmërinë	HTTP 201 Created / HTTP
409 Conflict
Get	/errorHandling.php	Testimi i kontrollit të
konflikteve të orarit
(Double Booking)	HTTP 200 (Lirë) ose JSON
Error Response


4.1 LOGJIKA E VALIDIMIT DHE VALIDIMI I KONFLIKTEVE 
Në përputhje me kërkesën funksionale KF-07, sistemi nuk lejon rezervimin e dyfishtë të së njëjtës hapësirë në të njëjtën fashë orare. Skripti errorHandling.php analizon nëse ekziston një rezervim me status ‘Aktiv’ për schedule_id përkatëse.
 

4.2 REZULTATI I TESTIMIT NË SHFLETUES (PRETTY-PRINT JSON OUTPUT)
Gjatë testimit real në shfletues (localhost/sport_db/errorHandling.php), në rast se fusha është e
zënë, API kthen përgjigjen standarde JSON me header &#39;application/json&#39;, e cila nga shfletuesi shfaqet si Pretty-print:
 


5. SIGURIA DHE AUTENTIKIMI
1. Enkriptimi i Fjalëkalimeve (KJF-01): Të gjitha fjalëkalimet e përdoruesve ruhen në databazë
me hash të sigurt duke përdorur funksionin password_hash($password, PASSWORD_DEFAULT).Fjalëkalimet nuk ruhen asnjëherë si plain text.
2. Kontrolli i Aksesit dhe Sesioneve (KJF-02): Sistemi menaxhon të drejtat e hyrjes përmes
$_SESSION. Pas verifikimit të fjalëkalimit me password_verify(), përdoruesi ridrejtohet te paneli përkatës sipas rolit (admin, staff, member, trainer).

6. MENAXHIMI I PROJEKTIT DHE HISTORIKU I GIT (GIT HISTORY &AMP; PROGRESS)
Projekti është vendosur në repository në GitHub. Të gjitha ndryshimet nga faza e dizajnit (Raporti1) e deri te krijimi i databazës reale, lidhjes PDO dhe ndërtimit të API-së për Raportin 2 janë dokumentuar përmes committ-eve të rregullta në Git. Dosja e projektit është e vendosur në mjedisin lokal të punës në C:/xampp/htdocs/sport_db/.

7. PËRFUNDIM
Raporti i Dytë provon plotësisht kalimin me sukses nga planifikimi te prototipi funksional. Shtresa e të dhënave ekziston realisht në MySQL me të gjitha relacionet e nevojshme, backend-i në PHP përpunon me sukses kërkesat dhe validon gabimet/konflikteve të orareve, si dhe komunikimi përmes API JSON është testuar dhe konfirmuar me sukses. Sistemi është gati për integrim të mëtejshëm me ndërfaqen e përdoruesit në faqet e frontend-it.

RAPORTI 3 TEKNIK
Frontend, integrimi dhe progresi funksional

1.HYRJE
Në këtë fazë të zhvillimit, aplikacioni Sistemi për Menaxhimin e Qendrave Sportive kalon nga komponentë të izoluar në një sistem funksional të integruar, ku përdoruesi mund të shfletojë fushat sportive me fotografi dhe parapamje (hover preview), të regjistrohet ose të kyçet në llogari, të kontrollojë disponueshmërinë e orareve dhe të kryejë ose anulojë rezervime me ruajtje të menjëhershme në databazën MySQL.
Fokusi kryesor i këtij raporti është:
	Organizimi i frontend-it dhe strukturimi i skedarëve të projektit.
	Demonstrimi i flow-ve kryesore nga ndërveprimi në UI deri te databaza.
	Trajtimi i gjendjeve loading, empty state dhe error state.
	Rishikimi i shkurtër i kodit (code review) dhe historiku i zhvillimit në Git.

2. FRONTEND-I DHE ORGANIZIMI I KODIT
Frontend-i i projektit është organizuar në mënyrë të qartë dhe të kuptueshme, duke ndarë pamjet (PHP), shiritin e navigimit, stilizimin (style.php), logjikën e ndërfaqes dhe komunikimin asinkron (app.php), si dhe skedarët e imazheve (img/), në bashkëveprim me endpoint-et (facilities.php, login.php, register.php, logout.php) dhe shtresën e databazës (db.php).
Struktura e projektit dhe përputhja me organizimin logjik të frontend-it paraqitet në tabelën më poshtë:
Shtresa / Folderi logjik	Skedarët përkatës në projekt	Përshkrimi i rolit në sistem
Pages (Faqet)	index.php, login.php, register.php	Faqja kryesore e rezervimeve dhe faqe të dedikuara për kyçje dhe regjistrim të përdoruesve
Components (Komponentët)	navbar.php, style.php	Shiriti global i navigimit (Menu, Fushat, Login, gjendja e sesionit, menu mobile) dhe rregullat vizuale CSS
Services & State	app.php	Menaxhimi i state-it në frontend (facilitiesData, selectedFacilityId, selectedDate, selectedTime, bookedSlots), thirrjet fetch() dhe hover preview
Routes / Endpoints	facilities.php, login.php, register.php, logout.php	Përpunimi i kërkesave HTTP (GET/POST), validimi, autentikimi me sesione dhe operacioni CRUD/rezervime
Data & Assets	db.php, img/	Lidhja PDO me databazën qendra_sportive dhe fotografitë e fushave sportive

3. DEMONSTRIMI I FLOW-VE TË PLOTA (END-TO-END)
3.1. Flow kryesor: Rezervimi i një termini sportiv
Flow-i i plotë i krijimit të një rezervimi ndjek këta hapa:
1.	Veprimi i përdoruesit (User action): Përdoruesi hap index.php, përzgjedh një fushë sportive nga kartelat ose nga lista përzgjedhëse (#fusha_id), cakton datën (#data_rezervimit), zgjedh një orë të lirë nga slot-et e ditës (ose plotëson orën dhe minutat), shkruan emrin dhe klikon Konfirmo Rezervimin.
2.	Validimi në frontend (Form validation): app.php kap ngjarjen submit të formularit (#bookingForm) dhe verifikon që emri, fusha, data dhe ora të jenë plotësuar. Nëse mungon ndonjë fushë, shfaq njoftim gabimi dhe ndalon dërgimin.
3.	Kërkesa API (API request): Dërgohet kërkesa POST te facilities.php?action=book me format JSON (emri_perdorusit, fusha_id, data_rezervimit, ora_rezervimit).
4.	Logjika në backend (Backend logic): facilities.php deshifron të dhënat JSON, kontrollon vlefshmërinë e parametrave, normalizon orën (HH:MM:SS) dhe gjeneron një kod unik rezervimi (REZ-...).
5.	Operacioni në databazë (Database operation): Nëpërmjet PDO (db.php), kryhet kontroll paraprak në tabelën rezervime për të siguruar që orari nuk është i zënë nga një rezervim aktiv (jo i anuluar). Më pas ekzekutohet INSERT INTO rezervime ....
6.	Përgjigjja API (API response): Serveri kthen përgjigjen JSON me statusin e suksesit dhe kodin e rezervimit (kodi_rezervimit), ose status gabimi (400 / 409) në rast konflikti/mungese të dhënash.
7.	Përditësimi i UI-së (UI update): app.php përditëson kuponin e rezervimit (#confirmCodeBadge, #sumStatus), shfaq mesazhin e konfirmimit, rifreskon oraret e lira/të zëna (loadAvailability()) dhe përditëson tabelën e rezervimeve (loadReservations()).
3.2. Flow-e të tjera funksionale të integruara
	Shfaqja e fushave, imazheve dhe hover preview: loadFacilities() lexon fushat nga facilities.php?action=list, gjeneron kartelat me foto nga folderi img/ (duke përdorur encodeURI() për emrat me hapësira) dhe lidh ngjarjet mouseenter/mousemove/mouseleave për shfaqjen dinamike të imazhit dhe detajeve të fushës.
	Kontrolli i disponueshmërisë dhe anulimi: Ndryshimi i fushës ose datës rifreskon slot-et e orareve nga facilities.php?action=availability, ndërsa butoni Anulo në tabelë dërgon kërkesë te facilities.php?action=cancel për ta kaluar statusin në 'Anuluar'.
	Regjistrimi dhe kyçja e përdoruesve (register.php, login.php, navbar.php): register.php validon fushat, kontrollon nëse email-i ekziston në tabelën users, ruan fjalëkalimin të kriptuar me password_hash(..., PASSWORD_DEFAULT) dhe vendos variablat e sesionit që pasqyrohen në navbar.php dhe te forma e rezervimit.
4. TRAJTIMI I GJENDJEVE (LOADING, EMPTY STATE, ERROR STATE)
Për të ofruar një përvojë të qartë dhe të besueshme për përdoruesin, ndërfaqja trajton këto gjendje:
Loading state: Gjatë ngarkimit fillestar të të dhënave, seksioni i fushave shfaq treguesin "Duke u ngarkuar..." dhe tabela e rezervimeve shfaq "Duke u ngarkuar rezervimet..." derisa të përfundojnë kërkesat asinkrone.
Te parapamja e imazhit (hover preview), fotoja shfaqet butësisht pas ngarkimit (onload) me sfond mbështetës në rast pritjeje.
Empty state: Kur nuk ka fusha në databazë, shfaqet njoftimi "Nuk ka fusha të regjistruara."
Kur nuk është zgjedhur fusha ose data, paneli i orareve udhëzon përdoruesin të zgjedhë të dyja për të parë disponueshmërinë.
Kur nuk ka rezervime për datën e përzgjedhur ose tabela është bosh, shfaqet rreshti "Nuk ka rezervime për t’u shfaqur."
Error state: Në frontend, gabimet e validimit, gabimet HTTP (400, 409, 500) ose problemet e rrjetit kapen me try/catch dhe shfaqen qartë te kontejneri #message ose brenda listës, duke përdorur escapeHtml() për shmangien e XSS.
Në backend, blloqet try/catch (Throwable $e) parandalojnë shfaqjen e gabimeve të pakontrolluara dhe kthejnë mesazhe të strukturuara JSON ose njoftime të qarta në formular.
5. CODE REVIEW I SHKURTËR
Pjesa e analizuar: Ngarkimi dhe renderimi i fushave në app.php
 
Çfarë u përmirësua gjatë rishikimit të kodit:
1.	Siguria (XSS & path me hapësira): Të gjitha vlerat dinamike që futen në HTML kalojnë përmes escapeHtml(), ndërsa shtigjet e fotove me hapësira (p.sh. img/Fusha e Futbollit A.jpg) enkodohen me encodeURI().
2.	Rezilienca ndaj gabimeve të sintaksës dhe përgjigjeve HTTP: Kontrollohet si res.ok ashtu edhe data.error, ndërsa sintaksa e funksioneve dhe event listener-ave u unifikua për të shmangur gabime SyntaxError që bllokonin ngarkimin fillestar të faqes.
3.	Përputhshmëria me skemën e databazës: Në backend (facilities.php dhe register.php), u adresuan mospërputhjet e emrave të çelësave primarë (id vs fusha_id / user_id) dhe u verifikua parandalimi i rezervimit të dyfishtë në të njëjtin slot kohor.

Pika për përmirësim të mëtejshëm (Next steps):
	Shtimi i validimit të rolit/sesionit në endpoint-et e rezervimeve (facilities.php) sipas nevojës së biznesit, si dhe mbrojtje shtesë (p.sh. CSRF token për formularët POST).

HISTORIKU I ZHVILLIMIT NË GITHUB
Gjatë zhvillimit të projektit nëGithub, puna ka ecur në faza të qarta — nga dokumentacioni fillestar dhe testimi në Postman, te ndërtimi i API-së dhe i ndërfaqes së rezervimeve, deri te rivendosja dhe rifreskimi i skedarëve të sport_system: 
	Dokumentacioni fillestar dhe testimi API:
o	Add technical report for sports management system (README.md)
o	Postman (My Collection.postman_collection.json)
o	Shtimi i Raportit 2 (backend/document-sport)
	Rivendosja, integrimi dhe përditësimi i kodeve:
o	Rivendosja e file-ve riperditesimi i kodeve sport_system — përditësimi i strukturës dhe kodeve të sport_system, skedarit api.php, dokumentacionit (READ.me, Sistemi per menaxhimin e qendrave sportive.docx) dhe zgjidhja e problemeve të integrimit, sintaksës dhe pyetjeve mbi databazën.

PËRFUNDIM
Në këtë fazë të tretë, projekti Sistemi për Menaxhimin e Qendrave Sportive (sport_system) filloi të punojë si një sistem i plotë dhe i lidhur mirë nga pamja e përdoruesit deri te databaza MySQL.
Gjatë kësaj pune:
	Ndamë më qartë faqet, menunë e navigimit (navbar.php), stilet (style.php) dhe logjikën e faqeve me JavaScript (app.php).
	Lidhëm veprimet e përdoruesit (zgjedhja e fushës, datës dhe orës, rezervimet dhe anulimet) me backend-in PHP (facilities.php, login.php, register.php) dhe databazën.
	Shtuam mesazhe dhe pamje të qarta kur të dhënat po ngarkohen, kur nuk ka të dhëna ose kur ndodh ndonjë gabim.
	Rishikuam kodin kryesor (loadFacilities()), rregulluam gabimet që bllokonin faqen dhe përditësuam gjendjen e punës në GitHub.
RAPORTI 4 TEKNIK
Testimi, siguria, deployment dhe
versioni final

1.HYRJE
Në këtë fazë fokusi nuk ka qenë shtimi i moduleve të reja eksperimentale, por garantimi që kërkesat funksionale dhe kërkesat jofunksionale të përcaktuara në Raportin 1 të jenë të stabilizuara, të testuara dhe të mbrojtura në të gjitha shtresat e sistemit:
Unifikimi i ndërfaqes dhe komponentëve: Të gjitha faqet kryesore (index.php, trainers.php, rezervo.php, login.php, register.php) përdorin një sistem të përbashkët dizajni përmes style.php dhe shiritit të navigimit navbar.php, me pamje të ngrohtë, të pastër dhe të përshtatshme për desktop dhe mobil.
Stabilizimi i logjikës së rezervimeve: Fluksi i rezervimit në rezervo.php dhe facilities.php verifikon disponueshmërinë në kohë reale, parandalon rezervimet e dyfishta në të njëjtin orar dhe mundëson përzgjedhjen opsionale të trajnerit.
Integriteti i të dhënave dhe lidhja PDO: Komunikimi me databazën qendra_sportive kryhet përmes db.php me prepared statements, duke ruajtur integritetin referencial dhe trajtimin e kontrolluar të përjashtimeve.

2. STRATEGJIA E TESTIMIT DHE RASTET TESTUESE (TEST CASES)
Për të verifikuar përmbushjen e kritereve të pranimit (KF-01 deri KF-12 dhe KJF-01 deri KJF-07), është kryer testim i strukturuar manual dhe testim i formularëve/endpoint-eve në backend. Testet mbulojnë si rrjedhat normale të përdorimit, ashtu edhe rastet kufitare dhe tentimet për veprime të paautorizuara.

ID	Skenari i Testimit	Veprimi / Të dhënat hyrëse	Rezultati i Pritur	Statusi
T01	Login me kredenciale të sakta (KF-02)	Email i regjistruar dhe fjalëkalim i saktë në login.php	Përdoruesi autentikohet me password_verify(), krijohet sesioni dhe ridrejtohet sipas rolit.	PASS
T02	Login me fjalëkalim të gabuar (KF-02, KJF-07)	Email valid + fjalëkalim i pasaktë në login.php	Kthehet gabim i kontrolluar; nuk krijohet sesion aktiv dhe nuk ekspozohen detaje teknike.	PASS
T03	Regjistrim me email ekzistues ose fusha bosh (KF-01)	Dërgimi i formës në register.php me email të përdorur më parë ose fushë të zbrazët	Kërkesa refuzohet nga validimi në backend; shfaqet njoftim i qartë për përdoruesin.	PASS
T04	Krijim rezervimi pa emër ose orar të plotësuar (KF-06, KJF-05)	Submit në rezervo.php / facilities.php me fushën e emrit ose datës bosh	Request refuzohet nga validimi; asnjë regjistrim i paplotë nuk ruhet në databazë.	PASS
T05	Parandalimi i rezervimit të dyfishtë (KF-07)	Tentim rezervimi për të njëjtën fushë, datë dhe orë që ka një rezervim 'Aktiv'	Sistemi refuzon rezervimin konfliktues (HTTP 409 / mesazh paralajmërues) dhe ruan integritetin.	PASS
T06	Rezervim i suksesshëm me dhe pa trajner (KF-06, KF-11)	Zgjedhja e fushës, datës/orës dhe testim me 'Pa trajner' dhe me trajner të caktuar	Rezervimi ruhet me kod unik REZ-..., slot-i kalon si i zënë dhe kuponi përditësohet.	PASS
T07	Anulimi i rezervimit dhe lirimi i orarit (KF-08, KF-12)	Klikimi i butonit 'Anulo' për një rezervim aktiv	Statusi kalon në 'Anuluar' dhe orari rishfaqet i disponueshëm për rezervime të reja.	PASS
T08	Autorizimi sipas rolit – Klient vs Admin (KJF-02)	Përdorues me rol Klient tenton të hapë panelin administrativ ose veprime të tjera	Kërkesa refuzohet si e paautorizuar në backend.	PASS
T09	Rast kufitar: Filtrim me sport ose datë pa rezultate	Filtrimi në index.php?sport=SportInexistent ose datë pa rezervime	Nuk shfaqet gabim PHP/SQL; shfaqet gjendja e pastër Empty State me mesazh informues.	PASS
T10	Rast kufitar: Përshtatja në ekran mobil (KJF-03)	Testimi i faqeve kryesore në gjerësi 360px dhe 1366px	Menuja dhe formularët përshtaten pa prerje teksti dhe pa humbje të funksioneve.	PASS

3. GABIMET REALE TË ZBULUARA GJATË TESTIMIT DHE RREGULLIMET
Gjatë testimit integrues (nga Raporti 3 në Raportin 4) u zbuluan disa gabime konkrete në përputhshmërinë e databazës, validimin dhe ndërfaqen e përdoruesit, të cilat u analizuan dhe u rregulluan plotësisht:
ID	Gabimi i Zbuluar (Bug)	Analiza e Shkakut	Zgjidhja e Implementuar
B01	Gabim SQL: Unknown column 'lloji_sportit' gjatë hapjes së trainers.php	Struktura e kolonave në tabelën trainers përdorte emërtime të ndryshme për llojin e sportit dhe përvojën krahasuar me tabelën facilities.	U shtua inspektimi dinamik i skemës (DESCRIBE trainers) në trainers.php për të lexuar emrat realë të kolonave (sporti / lloji_sportit / specializimi) pa shkaktuar gabim fatal.
B02	Deformimi i kornizave të përzgjedhjes së rolit (Klient / Admin) në register.php	Elementi <span class="role-box"> brenda CSS Grid sillej si element inline dhe nuk merrte gjerësinë e plotë të kolonës, duke nxjerrë tekstin jashtë kornizës.	U rregullua CSS Grid me repeat(2, minmax(0, 1fr)) dhe .role-box u konfigurua me display: flex; flex-direction: column; width: 100%;, duke eliminuar deformimin.
B03	Mungesa e kontrastit (tekst i bardhë mbi kartë të bardhë) në trainers.php dhe rezervo.php	Pas migrimit të dizajnit në temën e çelët të ngrohtë, rregullat e vjetra të stilit të errët mbishkruanin ngjyrën e tekstit të kartave dhe etiketave.	U unifikua paleta e ngjyrave në style.php (#f6f3ec sfond krem, #ffffff kartë, #1f6f54 smerald, #292524 tekst) dhe u pastruan rregullat konfliktuese.
B04	Mospërputhje e emrave të çelësave primarë dhe fushave të POST-it në auth/booking	Disa forma dërgonin emrin e fushës si password ose fjalekalimi, ndërsa tabelat përdornin id ose user_id / fusha_id.	U standardizua pranimi i parametrave në backend (login.php, register.php, facilities.php) dhe u rregullua renditja e linqeve në navbar.php.

4. SIGURIA DHE KONFIGURIMI I SISTEMIT
Në përputhje me kërkesat jofunksionale, janë aplikuar kontrollet themelore të sigurisë në nivel të kodit, sesioneve dhe konfigurimit të projektit:
Fusha e Sigurisë	Statusi	Mekanizmi i Zbatuar në Projekt
Fjalëkalimet (KJF-01)	Zbatuar	Fjalëkalimet nuk ruhen asnjëherë në plain text. Gjatë regjistrimit përdoret password_hash($password, PASSWORD_DEFAULT) dhe gjatë kyçjes password_verify().
Mbrojtja nga SQL Injection (KJF-06)	Zbatuar	Të gjitha pyetësorët SQL në db.php, login.php, register.php, rezervo.php dhe facilities.php përdorin PDO Prepared Statements me parametra të lidhur.
Mbrojtja nga XSS	Zbatuar	Çdo vlerë e futur nga përdoruesi ose e lexuar nga databaza pastrohet me htmlspecialchars(..., ENT_QUOTES, 'UTF-8') në PHP dhe escapeHtml() në JavaScript.
Validimi i Input-it (KJF-05)	Zbatuar	Validimi nuk mbështetet vetëm në HTML5, por verifikohet në PHP (fushat e detyrueshme bosh, formati i email-it me filter_var, gjatësia e fjalëkalimit dhe formati i orës/datës).
Autorizimi dhe Sesionet (KJF-02)	Zbatuar	Pas kyçjes thirret session_regenerate_id(true). Faqet dhe veprimet e mbrojtura verifikojnë në backend $_SESSION['user_id'] dhe rolin ($_SESSION['roli']).
Secrets & Konfigurimi (KJF-08)	Zbatuar	Parametrat e lidhjes me MySQL izolohen në skedarin db.php (i përjashtuar nga Git përmes .gitignore); projekti nuk përdor API keys të jashtme të ekspozuara në kod.

5. DEPLOYMENT, AMBIENTI I EKZEKUTIMIT DHE UDHËZIMET E INSTALIMIT
Aplikacioni “Sistemi për Menaxhimin e Qendrave Sportive” (sport_system) është ndërtuar mbi arkitekturën standarde PHP 8 + MySQL/MariaDB pa varësi nga librari të jashtme të rënda, çka e bën të gatshëm si për publikim në hosting web, ashtu edhe për ekzekutim të riprodhueshëm në mjedisin e vlerësimit.
Dokumentimi i Deployment-it dhe Riprodhueshmërisë
	Publikimi në Hosting Web (URL Live): Projekti është strukturuar me shtigje relative dhe lidhje të konfigurueshme në db.php, duke mundësuar ngarkimin e drejtpërdrejtë në public_html të çdo hosting-u PHP/MySQL dhe importimin e databazës qendra_sportive përmes phpMyAdmin.
	Ekzekutimi i Riprodhueshëm (në rast demonstrimi offline ose në server lokal): Për vlerësim të menjëhershëm pa varësi nga interneti, sistemi ekzekutohet plotësisht përmes paketës XAMPP (Apache + MySQL) sipas hapave më poshtë.
5.1 Varësitë dhe Kërkesat e Sistemit
	Server Web & PHP: Apache 2.4+ me PHP 8.0 ose më të ri (ekstensionet pdo, pdo_mysql dhe session të aktivizuara).
	Sistemi i Bazës së të Dhënave: MySQL 8.0+ ose MariaDB 10.4+ (databaza e emërtuar qendra_sportive).
	Shfletuesi & Frontend: HTML5, CSS3 dhe JavaScript (ES6+), të testuara në Google Chrome dhe Microsoft Edge.

6. LISTA E FUNDIT E PUNËVE PARA PREZANTIMIT FINAL
Para dorëzimit përfundimtar dhe mbrojtjes së projektit janë planifikuar vetëm kontrollet e fundit përmbyllëse, pa prekur stabilitetin e moduleve ekzistuese:
Prioriteti	Detyra e Mbetur	Përshkrimi	Statusi
I lartë	Rishikimi final i panelit administrativ	Verifikimi i shfaqjes së listës së rezervimeve dhe statusit të pagesave për rolin Admin/Punonjës.	Në përfundim
I lartë	Testimi përfundimtar i konflikteve të orarit	Kryerja e testimit final me dy shfletues njëkohësisht për rezervimin e të njëjtës fushë në të njëjtin orar.	Në përfundim
I mesëm	Përgatitja e të dhënave demonstruese	Regjistrimi i llogarive shembull (Admin dhe Klient) dhe disa rezervimeve reale për demonstrim gjatë prezantimit.	Planifikuar
I mesëm	Përditësimi final i README.md & GitHub	Dokumentimi i URL-së së deployment-it, kredencialeve testuese dhe skemës përfundimtare të databazës në GitHub.	Planifikuar

7. PËRFUNDIM
Në këtë fazë të katërt, aplikacioni “Sistemi për Menaxhimin e Qendrave Sportive” (sport_system) ka arritur nivelin e versionit beta të stabilizuar dhe të gatshëm për dorëzim final. Të gjitha rrjedhat kryesore autentikimi dhe regjistrimi me role, shfletimi i hapësirave sportive dhe trajnerëve, kontrolli i disponueshmërisë së orareve dhe krijimi/anulimi i rezervimeve janë verifikuar përmes rasteve testuese, gabimet e zbuluara janë rregulluar dhe kontrollet themelore të sigurisë janë zbatuar në backend dhe në databazën MySQL.
