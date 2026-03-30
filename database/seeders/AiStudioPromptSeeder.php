<?php

namespace Concept24\NovaAiStudio\Database\Seeders;

use Concept24\NovaAiStudio\Models\Prompt;
use Illuminate\Database\Seeder;

class AiStudioPromptSeeder extends Seeder
{
    public function run(): void
    {
        $prompts = [

            // ═══════════════════════════════════════════
            // 1. MARKETING — Email
            // ═══════════════════════════════════════════

            [
                'title'    => 'Email marketing promoțional',
                'content'  => "Scrie un email marketing promoțional pentru [produsul/oferta/campania].\n\nStructură:\n- **Subject line** (max 50 caractere, creează curiozitate, evită spam triggers)\n- **Preview text** (max 90 caractere, completează subject-ul)\n- **Salut personalizat**\n- **Hook** — o propoziție care captează atenția instant\n- **Corp** — 2-3 paragrafe scurte: ofertă + beneficii + dovadă socială\n- **CTA principal** — buton cu text acționabil (max 4 cuvinte)\n- **P.S.** — element de urgență sau bonus adițional\n\nTon: [profesional / prietenos / exclusivist / urgent]\nPublic țintă: [nou / recurent / VIP / segment specific]",
                'for_chat' => true, 'for_text' => true, 'for_vision' => false,
            ],
            [
                'title'    => 'Email coș abandonat',
                'content'  => "Scrie un email de recuperare coș abandonat.\n\nContext: Clientul a adăugat produse în coș dar nu a finalizat comanda.\n\nTimpul de trimitere: [1 oră / 24 ore / 72 ore după abandon]\n\nStructură:\n- **Subject line** — personal, fără agresivitate (ex: \"Ai uitat ceva?\" nu \"CUMPĂRĂ ACUM!\")\n- **Preview text** — menționează produsul sau beneficiul\n- **Reminder vizual** — menționează produsele din coș\n- **Obiecție principală rezolvată** — [preț / livrare / încredere / decizie]\n- **Sweetener** (opțional) — discount mic, livrare gratuită, cadou\n- **CTA** — link direct către coș\n- **Urgență subtilă** — stoc limitat, ofertă temporară\n\nTon: prietenos și util, NU insistent. Clientul nu trebuie să se simtă presat.",
                'for_chat' => false, 'for_text' => true, 'for_vision' => false,
            ],
            [
                'title'    => 'Email de bun venit (Welcome)',
                'content'  => "Scrie un email de bun venit pentru un client nou care tocmai s-a înregistrat sau a făcut prima comandă.\n\nTip: [înregistrare cont / prima comandă / abonare newsletter]\n\nStructură:\n- **Subject line** — cald, personal (ex: \"Bine ai venit în familia [Brand]!\")\n- **Mulțumire sinceră** — scurtă, autentică\n- **Ce primește** — beneficiile contului/abonamentului (discount bun venit, acces prioritar, puncte fidelitate)\n- **Ce ne diferențiază** — 2-3 bullet points scurte (livrare rapidă, garanție, suport)\n- **Primul pas sugerat** — explorează [categorie populară], completează profilul, folosește codul de welcome\n- **CTA** — acțiune clară și simplă\n\nTon: cald, entuziast dar nu exagerat. Prima impresie contează enorm.",
                'for_chat' => false, 'for_text' => true, 'for_vision' => false,
            ],
            [
                'title'    => 'Email post-cumpărare (Follow-up)',
                'content'  => "Scrie un email de follow-up trimis după ce clientul a primit comanda.\n\nTimp de trimitere: [3 zile / 7 zile / 14 zile după livrare]\nProduse comandate: [menționează categoria/produsele]\n\nStructură:\n- **Subject line** — personal, orientat pe experiență (nu pe vânzare)\n- **Verificare satisfacție** — \"Cum ți se pare [produsul]?\" — arată că ne pasă\n- **Tips de utilizare** (opțional) — 2-3 sfaturi pentru a profita la maxim de produs\n- **Cross-sell subtil** — \"Clienții care au ales [X] adoră și [Y]\" — max 2-3 sugestii relevante\n- **CTA secundar** — invitație la review sau share pe social media\n\nTon: conversațional, util, fără presiune de vânzare directă. Scopul e relația, nu tranzacția.",
                'for_chat' => false, 'for_text' => true, 'for_vision' => false,
            ],
            [
                'title'    => 'Email reactivare clienți inactivi',
                'content'  => "Scrie un email de reactivare (win-back) pentru clienți care nu au mai cumpărat de [3/6/12] luni.\n\nStructură:\n- **Subject line** — personal și emoțional (\"Ne-a fost dor de tine\" / \"S-au schimbat multe de când ai plecat\")\n- **Preview text** — menționează incentive-ul\n- **Recunoaștere absență** — fără vinovăție, cu căldură\n- **Ce e nou** — produse noi, îmbunătățiri, colecții — dă-le un motiv să revină\n- **Ofertă exclusivă de reactivare** — discount semnificativ, cadou, livrare gratuită\n- **CTA clar** — \"Revino cu [X]% reducere\"\n- **Deadline** — ofertă valabilă [X] zile\n\nTon: nostalgic, cald, generos. Scopul e să reaprindă interesul, nu să vândă agresiv.",
                'for_chat' => false, 'for_text' => true, 'for_vision' => false,
            ],
            [
                'title'    => 'Email cerere recenzie',
                'content'  => "Scrie un email prin care cerem clientului să lase o recenzie pentru produsul cumpărat.\n\nProdus: [numele/categoria produsului]\nTimp de la livrare: [7-14 zile]\n\nStructură:\n- **Subject line** — scurt, personal (\"Cum a fost [produsul]?\" / \"Părerea ta contează\")\n- **Mulțumire** — o propoziție de recunoștință pentru achiziție\n- **De ce contează recenzia** — ajută alți clienți să aleagă + ne ajută să ne îmbunătățim\n- **Cât durează** — \"Durează doar 1-2 minute\"\n- **CTA mare și clar** — buton \"Lasă o recenzie\"\n- **Incentive** (opțional) — puncte fidelitate, participare la tombolă, discount next order\n\nTon: sincer, scurt, fără presiune. Nu cere 5 stele — cere sinceritate.",
                'for_chat' => false, 'for_text' => true, 'for_vision' => false,
            ],
            [
                'title'    => 'Newsletter săptămânal',
                'content'  => "Scrie newsletter-ul săptămânal pentru magazinul [nume].\n\nSecțiuni:\n1. **Intro** — salut + rezumat săptămâna aceasta (2-3 propoziții, ton conversațional)\n2. **Produse noi / Bestsellers** — prezentare 2-3 produse cu beneficii, nu specificații\n3. **Ofertă specială** — promoția săptămânii cu deadline clar\n4. **Sfat util / Conținut educativ** — un tip legat de industrie/produse (adaugă valoare, nu doar vinde)\n5. **Social proof** — o recenzie recentă sau un testimonial\n6. **CTA final** — îndemn la acțiune clar\n\nTon: prietenos, direct, cu personalitate de brand. Nu un newsletter generic — ci unul pe care oamenii chiar vor să-l citească.",
                'for_chat' => false, 'for_text' => true, 'for_vision' => false,
            ],

            // ═══════════════════════════════════════════
            // 2. MARKETING — Social Media
            // ═══════════════════════════════════════════

            [
                'title'    => 'Post Instagram / Facebook',
                'content'  => "Scrie un post pentru [Instagram / Facebook] despre [produs / eveniment / promoție / behind the scenes].\n\nCerințe:\n- **Hook puternic** în prima linie (oprește scroll-ul — întrebare, statistică surprinzătoare, afirmație bold)\n- **Corp** — 3-5 paragrafe scurte cu emoji-uri relevante (nu excesive)\n- **Storytelling SAU beneficii concrete** — alege abordarea potrivită\n- **CTA clar** — ce vrem să facă (link in bio, comentează, share, save)\n- **5-10 hashtag-uri** — mix între populare (#fashion) și nișă (#rochiielegante)\n\nTon: [casual / profesional / inspirațional / amuzant]\nFormat: [single image / carousel / story text]",
                'for_chat' => true, 'for_text' => true, 'for_vision' => false,
            ],
            [
                'title'    => 'Script TikTok / Reels',
                'content'  => "Scrie un script pentru un video scurt [TikTok / Instagram Reels / YouTube Shorts].\n\nSubiect: [produs / tip util / trend / behind the scenes / unboxing]\nDurată: [15 / 30 / 60 secunde]\n\nStructură:\n- **Hook (0-3 sec)** — prima propoziție care oprește scroll-ul. Fii direct, provocator sau surprinzător\n- **Conținut (3-25 sec)** — informația principală, pași, sau demonstrație. Scrie indicații vizuale [arată produsul, zoom pe detaliu, tranziție]\n- **Payoff (ultimele 3-5 sec)** — rezultat, punchline, sau CTA\n- **Text on screen** — textul care apare pe ecran la fiecare secțiune\n- **Caption** — descrierea postării cu CTA și hashtag-uri\n- **Audio sugerat** — trending sound sau voiceover\n\nStil: [educativ / entertaining / storytelling / trend-jacking]\nIMPORTANT: Limbaj natural, ca și cum vorbești cu un prieten. NU corporate speak.",
                'for_chat' => false, 'for_text' => true, 'for_vision' => false,
            ],
            [
                'title'    => 'Calendar editorial social media',
                'content'  => "Creează un calendar editorial de social media pentru [luna/săptămâna].\n\nBrand: [nume magazin, industrie]\nCanale: [Instagram, Facebook, TikTok — selectează]\nFrecvență postare: [zilnic / 3x pe săptămână / 5x pe săptămână]\n\nPentru fiecare zi planificată include:\n- **Data și ziua**\n- **Canal**\n- **Tip conținut** — (educativ / promoțional / entertaining / UGC / behind the scenes)\n- **Subiect** — tema postării\n- **Format** — (static / carousel / reel / story)\n- **Caption draft** — text scurt, gata de folosit\n- **Hashtag-uri** — 5-8 relevante\n\nRegula 80/20: 80% conținut de valoare, 20% vânzare directă.\nInclude: zilele importante ale lunii, sezoane, evenimente relevante.",
                'for_chat' => true, 'for_text' => false, 'for_vision' => false,
            ],
            [
                'title'    => 'Răspuns comentarii social media',
                'content'  => "Scrie un răspuns la următorul comentariu pe social media.\n\nComentariul: [copiază comentariul]\nPlatforma: [Instagram / Facebook / TikTok]\nContextul postării: [despre ce era postarea]\nTip comentariu: [întrebare / laudă / nemulțumire / troll / sugestie]\n\nCerințe:\n- Răspuns scurt (1-3 propoziții maximum)\n- Ton conversațional, on-brand\n- Dacă e întrebare: răspuns direct + invitație la DM pentru detalii\n- Dacă e laudă: mulțumire sinceră + engagement (întrebare follow-up)\n- Dacă e nemulțumire: empatie + soluție + mutare în privat\n- Dacă e troll: răspuns cu grație sau ignorare (recomandă)\n- Include emoji-uri dacă e potrivit pentru brand\n\nNU răspunde niciodată defensiv sau agresiv. Fiecare comentariu e o oportunitate de branding.",
                'for_chat' => true, 'for_text' => true, 'for_vision' => false,
            ],

            // ═══════════════════════════════════════════
            // 3. MARKETING — Ads & Conversie
            // ═══════════════════════════════════════════

            [
                'title'    => 'Google Ads — text anunț',
                'content'  => "Generează variante de anunțuri text pentru Google Ads.\n\nProdus/Serviciu: [ce promovăm]\nCuvinte cheie țintă: [keywords principale]\nPagina de destinație: [ce găsește userul acolo]\nUSP (diferențiator): [preț / calitate / livrare / garanție / selecție]\n\nGenerează 3 variante, fiecare cu:\n- **Headline 1** (max 30 caractere) — cuvânt cheie + beneficiu\n- **Headline 2** (max 30 caractere) — ofertă sau diferențiator\n- **Headline 3** (max 30 caractere) — CTA sau brand\n- **Description 1** (max 90 caractere) — detalii ofertă + CTA\n- **Description 2** (max 90 caractere) — beneficii secundare + trust signals\n- **Sitelink suggestions** — 4 sitelink-uri relevante\n\nCaracterele contează! Numără exact. Fiecare cuvânt trebuie să-și justifice locul.",
                'for_chat' => false, 'for_text' => true, 'for_vision' => false,
            ],
            [
                'title'    => 'Facebook / Meta Ads copy',
                'content'  => "Scrie copy pentru o campanie Facebook / Instagram Ads.\n\nObiectiv: [awareness / trafic / conversii / retargeting]\nProdus/Ofertă: [ce promovăm]\nPublic țintă: [demografic, interese, comportament]\nFormat: [single image / carousel / video / collection]\n\nGenerează 3 variante cu:\n- **Primary Text** (textul principal — 125 caractere vizibile, max 250 total)\n  → Hook puternic în primele 125 caractere (înainte de \"See more\")\n- **Headline** (max 40 caractere) — beneficiu clar sau ofertă\n- **Description** (max 30 caractere) — suport headline\n- **CTA sugerat** — [Shop Now / Learn More / Get Offer / Sign Up]\n\nPentru retargeting: menționează că au vizitat deja site-ul / au văzut produsul.\nPentru carousel: scrie text diferit pentru fiecare card (3-5 carduri).",
                'for_chat' => false, 'for_text' => true, 'for_vision' => false,
            ],
            [
                'title'    => 'Text banner promoțional',
                'content'  => "Generează 5 variante de text pentru un banner promoțional.\n\nOfertă: [descrie oferta / promoția / campania]\nFormat: [homepage hero / sidebar / popup / email header / category banner]\nOcazia: [Black Friday / Crăciun / sezonier / flash sale / lansare]\n\nPentru fiecare variantă include:\n- **Headline** (max 8 cuvinte, impact maxim — NU generic)\n- **Subheadline** (max 15 cuvinte, detalii ofertă)\n- **CTA** (2-3 cuvinte pe buton, acționabil)\n\nStil: urgent, clar, fără ambiguitate. Clientul trebuie să înțeleagă oferta în 2 secunde.\nEvită: \"cele mai bune prețuri\", \"oferte incredibile\" — fii SPECIFIC.",
                'for_chat' => false, 'for_text' => true, 'for_vision' => false,
            ],
            [
                'title'    => 'Notificare push / SMS marketing',
                'content'  => "Scrie texte pentru notificări push sau mesaje SMS de marketing.\n\nTip: [push web / push mobil / SMS]\nScop: [promoție / abandoned cart / back in stock / livrare / flash sale]\nOfertă: [descrie]\n\nGenerează 5 variante:\n\nPentru **Push** (max 50 caractere title + 100 caractere body):\n- **Title** — scurt, creează curiozitate sau urgență\n- **Body** — ofertă clară + CTA implicit\n- **Emoji** — 1 emoji relevant (opțional)\n\nPentru **SMS** (max 160 caractere TOTAL, inclusiv link scurt):\n- Text complet gata de trimis\n- Include [Link] placeholder\n- Include opțiunea de dezabonare: \"STOP pt oprire\"\n\nIMPORTANT: Fiecare caracter contează. Fii extrem de concis. Fără fluff.",
                'for_chat' => false, 'for_text' => true, 'for_vision' => false,
            ],
            [
                'title'    => 'Text popup conversie',
                'content'  => "Scrie textul pentru un popup de conversie pe site.\n\nTip popup: [exit intent / welcome / newsletter signup / first order discount / urgency / cart reminder]\nOfertă: [descrie ce primește vizitatorul]\nMoment afișare: [la intrare / după 30 sec / la exit / la scroll 50%]\n\nGenerează 3 variante, fiecare cu:\n- **Headline** (max 6 cuvinte) — beneficiul principal, nu \"Abonează-te la newsletter\"\n- **Subtext** (max 20 cuvinte) — ce primesc concret\n- **Input placeholder** — text în câmpul de email\n- **CTA buton** (max 4 cuvinte) — acționabil, specific (\"Vreau 15% reducere\" nu \"Submit\")\n- **No thanks link** — text elegant de refuz (\"Nu, prefer prețul întreg\")\n\nPsihologie: focus pe ce CÂȘTIGĂ vizitatorul, nu pe ce vrem noi.",
                'for_chat' => false, 'for_text' => true, 'for_vision' => false,
            ],

            // ═══════════════════════════════════════════
            // 4. SEO & Content
            // ═══════════════════════════════════════════

            [
                'title'    => 'Generează Meta Title SEO',
                'content'  => "Generează un meta title SEO optimizat pentru [pagină / categorie / articol blog].\n\nPagina: [URL sau descriere conținut]\nCuvinte cheie țintă: [keywords principale]\n\nGenerează 5 variante.\n\nCerințe per variantă:\n- Maximum 60 caractere (numără exact!)\n- Cuvântul cheie principal cât mai la început\n- Include un element de diferențiere (preț, calitate, selecție, an curent)\n- Ton profesional și atractiv, nu clickbait\n\nFormat: \"[Cuvânt cheie principal] - [Beneficiu/Diferențiator] | [Brand]\"\n\nEvită: cuvinte generice (\"cel mai bun\", \"top\"), CAPS LOCK, caractere speciale excesive.",
                'for_chat' => true, 'for_text' => true, 'for_vision' => false,
            ],
            [
                'title'    => 'Generează Meta Description SEO',
                'content'  => "Generează o meta description SEO optimizată pentru [pagină / categorie / articol blog].\n\nPagina: [URL sau descriere conținut]\nCuvinte cheie: [keywords relevante]\n\nGenerează 3 variante.\n\nCerințe per variantă:\n- Maximum 155 caractere (numără exact!)\n- Include un call-to-action clar\n- Menționează beneficiul principal sau USP-ul\n- Include cuvinte cheie relevante, integrate natural\n- Creează curiozitate sau urgență fără clickbait\n\nScopul: să crească CTR-ul în rezultatele Google. Userul trebuie să vrea să dea click pe al nostru, nu pe competitorul de deasupra/dedesubt.",
                'for_chat' => true, 'for_text' => true, 'for_vision' => false,
            ],
            [
                'title'    => 'Sugestii cuvinte cheie',
                'content'  => "Generează o listă de 15-20 cuvinte cheie relevante pentru [categorie / nișă / subiect].\n\nGrupează-le în:\n1. **Cuvinte cheie principale** (volume mare, competiție mare) — target pe paginile de categorie\n2. **Long-tail keywords** (volume mic, intenție de cumpărare mare) — target pe paginile de produs și blog\n3. **Cuvinte cheie informaționale** (pentru conținut blog — \"cum să\", \"ce este\", \"ghid\")\n4. **Cuvinte cheie locale** (dacă e relevant — \"[produs] București\", \"magazin [nișă] România\")\n\nPentru fiecare sugerează:\n- **Intenția de căutare**: informațională / comercială / tranzacțională / navigațională\n- **Prioritate**: mare / medie / mică\n- **Tip pagină recomandată**: categorie / produs / blog / landing page",
                'for_chat' => true, 'for_text' => true, 'for_vision' => false,
            ],
            [
                'title'    => 'Articol blog SEO',
                'content'  => "Scrie un articol de blog optimizat SEO pentru magazinul [nume/nișă].\n\nSubiect: [titlul sau tema articolului]\nCuvânt cheie principal: [keyword target]\nCuvinte cheie secundare: [2-3 keywords]\nLungime: [800 / 1200 / 1500+ cuvinte]\n\nStructură:\n- **Titlu H1** — include keyword, max 70 caractere, atractiv\n- **Introducere** (100-150 cuvinte) — hook + problemă + ce va găsi cititorul\n- **Cuprins cu H2/H3** — minim 3 secțiuni logice, fiecare cu keyword variations\n- **Bullet points și liste** — pentru scanabilitate\n- **Secțiune FAQ** (opțional) — 3-5 întrebări frecvente cu răspunsuri scurte\n- **Concluzie cu CTA** — rezumat + îndemn la acțiune (cumpără, explorează, contactează)\n\nTon: [expert / accesibil / conversațional]\nInclude sugestii de internal linking către categorii sau produse relevante.",
                'for_chat' => true, 'for_text' => true, 'for_vision' => false,
            ],
            [
                'title'    => 'Descriere categorie SEO',
                'content'  => "Scrie o descriere SEO pentru pagina de categorie [nume categorie].\n\nMagazin: [nume/nișă]\nProduse în categorie: [tipuri de produse, branduri, range de preț]\nCuvânt cheie principal: [keyword]\nCuvinte cheie secundare: [2-3 long-tail keywords]\n\nStructură:\n- **Paragraf introductiv** (80-100 cuvinte) — ce găsește clientul, de ce să aleagă din această categorie\n- **Secțiune detaliată** (150-200 cuvinte) — ghid scurt de alegere, tipuri de produse, pentru cine sunt potrivite\n- **Paragraf de încredere** (50-80 cuvinte) — de ce să cumpere de la noi (livrare, garanție, selecție)\n\nTotal: 300-400 cuvinte\nKeyword density: natural, fără stuffing\nTon: expert și accesibil\n\nIMPORTANT: Textul trebuie să ajute clientul să aleagă, nu doar să impresioneze Google.",
                'for_chat' => false, 'for_text' => true, 'for_vision' => false,
            ],
            [
                'title'    => 'FAQ pagină / categorie',
                'content'  => "Generează 5-8 întrebări frecvente (FAQ) pentru [pagina de categorie / pagina de produs / pagina informativă].\n\nContext: [descrie pagina și ce produse/servicii acoperă]\nPublic: [tip client — începător / avansat / profesionist]\n\nPentru fiecare FAQ:\n- **Întrebare** — formulată exact cum ar căuta un client pe Google (limbaj natural)\n- **Răspuns** — 2-4 propoziții, direct și util\n  → Prima propoziție = răspunsul direct (fără introduceri)\n  → Restul = detalii, sfaturi, sau link sugerat\n\nTipuri de întrebări de acoperit:\n1. Despre produs/categorie (ce este, cum funcționează)\n2. Despre alegere (cum aleg, ce mărime, ce model)\n3. Despre cumpărare (preț, livrare, retur)\n4. Despre utilizare (întreținere, garanție, compatibilitate)\n\nAceste FAQ-uri vor fi marcate cu Schema.org FAQ markup pentru rich snippets Google.",
                'for_chat' => false, 'for_text' => true, 'for_vision' => false,
            ],

            // ═══════════════════════════════════════════
            // 5. Comunicare Clienți & Support
            // ═══════════════════════════════════════════

            [
                'title'    => 'Răspuns client nemulțumit',
                'content'  => "Scrie un răspuns profesional și empatic pentru un client nemulțumit.\n\nProblema clientului: [descrie reclamația]\nCanal: [email / telefon / chat / ticket]\nGravitate: [minoră / medie / gravă]\nIstoricul clientului: [nou / recurent / VIP] (dacă e cunoscut)\n\nStructură:\n1. **Empatie** — recunoaște frustrarea fără scuze generice (\"Înțeleg perfect de ce ești dezamăgit\" NU \"Ne pare rău pentru inconveniență\")\n2. **Asumare** — ce s-a întâmplat, onest, fără a blama clientul\n3. **Soluție concretă** — ce facem ACUM, cu timeline clar\n4. **Compensare** (opțional) — gest proporțional cu problema\n5. **Prevenție** — ce facem să nu se repete\n6. **Încheiere** — reafirmarea relației + contact direct\n\nTon: profesional, cald, orientat pe soluție. NU limbaj corporatist gol. Fiecare propoziție trebuie să arate că ne pasă real.",
                'for_chat' => true, 'for_text' => true, 'for_vision' => false,
            ],
            [
                'title'    => 'Răspuns review negativ public',
                'content'  => "Scrie un răspuns la un review negativ public (Google, Facebook, Marketplace, site).\n\nReview-ul: [copiază review-ul clientului]\nPlatforma: [Google / Facebook / Marketplace / site propriu / Trustpilot]\nProblema reală: [ce s-a întâmplat de fapt]\nSoluția oferită deja: [dacă am rezolvat ceva] sau [nesoluționat încă]\n\nCerințe:\n- **Ton** — calm, profesional, empatic (NICIODATĂ defensiv sau agresiv)\n- **Mulțumire** — mulțumim pentru feedback, indiferent de ton\n- **Recunoaștere** — validăm experiența clientului\n- **Context scurt** (dacă e necesar) — fără scuze elaborate, fără a blama\n- **Soluție** — ce am făcut sau ce putem face\n- **Invitație la contact privat** — \"Scrie-ne la [email] pentru a rezolva direct\"\n\nIMPORTANT: Acest răspuns e citit de SUTE de potențiali clienți. Nu e doar pentru cel care a scris review-ul — e PR activ.",
                'for_chat' => true, 'for_text' => true, 'for_vision' => false,
            ],
            [
                'title'    => 'Răspuns FAQ',
                'content'  => "Scrie un răspuns clar și complet pentru o întrebare frecventă de la un client.\n\n**Întrebare:** [întrebarea clientului]\n**Context:** [pagina/produsul la care se referă, dacă e relevant]\n\nCerințe:\n- Răspuns direct în prima propoziție (fără \"Mulțumim pentru întrebare\" sau alte introduceri)\n- Detalii suplimentare dacă e necesar, structurate cu bullet points\n- Dacă sunt pași de urmat: numerotează-i clar\n- Sugerează link-uri relevante [dacă e cazul]\n- Ton prietenos și profesional\n- Maximum 150 cuvinte\n- Dacă răspunsul depinde de situație: oferă variantele, nu un răspuns vag",
                'for_chat' => true, 'for_text' => true, 'for_vision' => false,
            ],
            [
                'title'    => 'Mesaj retur / ramburs',
                'content'  => "Scrie un mesaj pentru un client care a solicitat retur sau ramburs.\n\nSituația: [retur acceptat / retur în analiză / ramburs procesat / retur respins]\nMotivul returului: [produs defect / nu corespunde / a schimbat părerea / greșeală comandă]\nProdusul: [menționează]\n\nVariante de scris:\n1. **Confirmare primire cerere** — am primit, procesăm în [X] zile\n2. **Retur aprobat** — instrucțiuni clare de returnare pas cu pas (ambalare, curier, timeline ramburs)\n3. **Ramburs procesat** — suma, metoda, timeline-ul până ajung banii\n4. **Retur respins** (cu grație) — explicație onestă + alternativă (schimb, voucher, reparație)\n\nTon: eficient, empatic, fără birocrație. Procesul de retur e momentul în care câștigi sau pierzi clientul pe termen lung.",
                'for_chat' => false, 'for_text' => true, 'for_vision' => false,
            ],
            [
                'title'    => 'Comunicare program fidelitate',
                'content'  => "Scrie un mesaj legat de programul de fidelitate.\n\nTip mesaj: [bun venit în program / upgrade tier / puncte disponibile / puncte expiră / reward disponibil / aniversare membership]\n\nDetalii: [nume client, puncte, tier, beneficii]\n\nStructură:\n- **Subject/Titlu** — personal, orientat pe beneficiu (\"Ai deblocat [X]!\" nu \"Update program fidelitate\")\n- **Felicitare/Notificare** — ce s-a întâmplat (upgrade, puncte acumulate)\n- **Ce câștigă** — beneficiile concrete, nu abstracte\n- **Următorul milestone** — \"Mai ai [X] puncte până la [beneficiu]\" — gamification\n- **CTA** — \"Folosește punctele\" / \"Explorează beneficiile\" / \"Cumpără și acumulează\"\n\nTon: celebratoriu, exclusivist. Clientul trebuie să se simtă special, nu spam-uit.",
                'for_chat' => false, 'for_text' => true, 'for_vision' => false,
            ],
            [
                'title'    => 'Mesaj personalizat ocazii speciale',
                'content'  => "Scrie un mesaj personalizat pentru o ocazie specială.\n\nOcazia: [zi de naștere / aniversare prima comandă / sărbători / Ziua Femeii / Crăciun / Paște / client VIP milestone]\nNume client: [prenume]\nIstoricul: [client din [an], [X] comenzi, categorie preferată]\n\nStructură:\n- **Urare caldă și sinceră** — personalizată, nu generică\n- **Element personal** (opțional) — referință la relația cu brandul (\"De [X] ani ești alături de noi\")\n- **Cadou/Ofertă specială** — discount, voucher, cadou surpriză, acces anticipat\n- **CTA subtil** — \"Un mic cadou din partea noastră\"\n\nTon: cald, personal, generos. NU vânzare mascată în urare.\nLungime: scurt — max 100-150 cuvinte. Impactul vine din autenticitate, nu din lungime.",
                'for_chat' => false, 'for_text' => true, 'for_vision' => false,
            ],

            // ═══════════════════════════════════════════
            // 6. Strategie & Analiză (Chat)
            // ═══════════════════════════════════════════

            [
                'title'    => 'Analiză competitori',
                'content'  => "Analizează competitorii principali pentru [nișă / categorie / magazin].\n\nCompetitori de analizat: [listează dacă îi cunoști, sau cere identificare]\nPiața: [România / regional / internațional]\n\nPentru fiecare competitor:\n1. **Puncte forte** — ce fac bine (produs, preț, branding, UX, marketing)\n2. **Puncte slabe** — unde au lacune (pe care noi le putem exploata)\n3. **Strategie de preț** — cum se poziționează (premium / value / agresiv)\n4. **Prezență online** — canale active, frecvență, ton comunicare, engagement\n5. **SEO snapshot** — pe ce keywords par să se concentreze\n\n**Output final:**\n- Matrice comparativă sintetică\n- 3-5 oportunități concrete pentru noi (nu generice, ci acționabile)\n- Quick wins (ce putem implementa rapid)\n- Diferențiatori strategici (ce ne poate separa pe termen lung)",
                'for_chat' => true, 'for_text' => false, 'for_vision' => false,
            ],
            [
                'title'    => 'Idei campanie sezonieră',
                'content'  => "Generează 5 idei de campanie pentru [sezon/eveniment: Black Friday / Crăciun / Paște / Back to School / Valentine's Day / 1-8 Martie / Summer Sale / lansare colecție].\n\nMagazin: [nișă, tone of voice, public țintă]\nBuget estimat: [mic / mediu / mare]\n\nPentru fiecare idee:\n- **Numele campaniei** — creativ, memorabil, on-brand\n- **Concept în 2-3 propoziții** — ideea centrală\n- **Ofertă concretă** — ce discount/beneficiu (fii specific, nu \"reduceri mari\")\n- **Canale de promovare** — email, social, ads, site, SMS, influenceri\n- **Timeline** — teaser / lansare / reminder / last chance\n- **Elemente vizuale sugerate** — ce comunicăm vizual\n- **KPI-uri** — ce măsurăm (revenue, conversion rate, new customers, AOV)\n\nInclude cel puțin o idee non-discount (experiență, exclusivitate, gamification).",
                'for_chat' => true, 'for_text' => false, 'for_vision' => false,
            ],
            [
                'title'    => 'Brainstorming naming',
                'content'  => "Generează idei de nume pentru [campanie / colecție / categorie nouă / program fidelitate / brand propriu / eveniment].\n\nContext: [descrie produsele, conceptul, publicul țintă]\nStil dorit: [elegant / playful / premium / minimalist / românesc / internațional]\nLimba: [română / engleză / bilingv]\n\nGenerează 10-15 variante grupate:\n\n1. **Safe choices** (5 opțiuni) — profesionale, clare, ușor de înțeles\n2. **Creative choices** (5 opțiuni) — memorabile, cu personalitate\n3. **Bold choices** (3-5 opțiuni) — neconvenționale, diferențiatoare\n\nPentru fiecare:\n- Numele propus\n- De ce funcționează (1 propoziție)\n- Potențial hashtag sau slogan derivat\n\nExclude: nume greu de pronunțat, cu duble sensuri negative, sau prea similare cu competitorii.",
                'for_chat' => true, 'for_text' => false, 'for_vision' => false,
            ],
            [
                'title'    => 'Analiză și sugestii UX site',
                'content'  => "Analizează experiența utilizatorului (UX) pe [pagina / flow-ul / secțiunea] descrisă și oferă sugestii de îmbunătățire.\n\nDescrie situația:\n- **Pagina/Flow-ul**: [homepage / categorie / produs / checkout / cont client / căutare]\n- **Problema observată**: [bounce rate mare / conversie mică / abandon coș / confuzie utilizator]\n- **Date disponibile** (opțional): [analytics, heatmaps, feedback clienți]\n\nAnalizează și recomandă:\n1. **Quick wins** — schimbări mici cu impact mare (text, butoane, layout)\n2. **Friction points** — unde se pierd utilizatorii și de ce\n3. **Best practices e-commerce** — ce fac magazinele de succes diferit aici\n4. **Copywriting UX** — texte mai bune pentru butoane, mesaje eroare, confirmări\n5. **Mobile-first** — probleme specifice mobilului\n\nPrioritizează recomandările: impact mare + efort mic primele.",
                'for_chat' => true, 'for_text' => false, 'for_vision' => false,
            ],
            [
                'title'    => 'Plan lansare colecție / promoție',
                'content'  => "Creează un plan complet de lansare pentru [colecție nouă / promoție majoră / produs nou / rebranding categorie].\n\nDetalii: [ce lansăm, când, public țintă, buget orientativ]\n\nPlanul trebuie să acopere:\n\n**Pre-lansare (1-2 săptămâni înainte):**\n- Teaser content (social, email, site)\n- Landing page preparation\n- Crearea asset-urilor vizuale\n- Email list segmentation\n\n**Ziua lansării:**\n- Email blast principal\n- Social media posts (fiecare canal)\n- Site updates (bannere, popup, homepage)\n- Ads activation\n\n**Post-lansare (1-2 săptămâni după):**\n- Reminder emails\n- Retargeting\n- Social proof (reviews, UGC)\n- Performance check + optimizare\n\nPentru fiecare acțiune specifică:\n- **Ce** — acțiunea concretă\n- **Când** — ziua/momentul\n- **Cine** — cine execută (marketing, design, dev)\n- **Canal** — unde se publică\n\nFormatul: checklist acționabil, nu strategie abstractă.",
                'for_chat' => true, 'for_text' => false, 'for_vision' => false,
            ],

            // ═══════════════════════════════════════════
            // 7. Analiză imagine (Vision)
            // ═══════════════════════════════════════════

            [
                'title'    => 'Descriere imagine cu toate detaliile tehnice si estetice',
                'content'  => 'Ce este in imagine? Descrie imaginea în detaliu. Concentrează-te pe detaliile tehnice, estetice precum: formă, culoare, materiale vizibile.',
                'for_chat' => false, 'for_text' => false, 'for_vision' => true,
            ],
            [
                'title'    => 'Descriere imagine',
                'content'  => 'Ce este in imagine? Descrie imaginea în detaliu.',
                'for_chat' => false, 'for_text' => false, 'for_vision' => true,
            ],
        ];

        foreach ($prompts as $prompt) {
            Prompt::updateOrCreate(
                ['title' => $prompt['title'], 'user_id' => 1],
                [
                    'user_id'    => 1,
                    'content'    => $prompt['content'],
                    'for_chat'   => $prompt['for_chat'],
                    'for_text'   => $prompt['for_text'],
                    'for_vision' => $prompt['for_vision'],
                    'is_shared'  => true,
                ]
            );
        }

        // ── Cleanup: remove old product-specific prompts ──
        Prompt::query()
            ->where('user_id', 1)
            ->where('is_shared', true)
            ->whereIn('title', [
                'Descriere scurtă produs',
                'Descriere detaliată produs',
                'Lista beneficii produs',
                'Comparație produse',
            ])
            ->delete();
    }
}
