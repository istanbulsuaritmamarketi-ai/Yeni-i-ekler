<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Türkiye Mahalle, Semt, Hastane, AVM, Okul, Plaza & Meydan İndeksi
    |--------------------------------------------------------------------------
    | Her kayıt gerçek `Region` (ilçe/il) adına eşlenmiştir; böylece kullanıcı
    | Google Places API anahtarı olmadan da mahalle, hastane, AVM ve okul
    | aramasında milisaniyede hiyerarşik konum seçebilir.
    */
    'entries' => [
        // İSTANBUL — KADIKÖY
        ['label' => 'Caferağa Mah.', 'subtitle' => 'Kadıköy / İstanbul (Anadolu)', 'district' => 'Kadıköy', 'city' => 'İstanbul', 'type' => 'Mahalle'],
        ['label' => 'Moda, Caferağa Mah.', 'subtitle' => 'Kadıköy / İstanbul (Anadolu)', 'district' => 'Kadıköy', 'city' => 'İstanbul', 'type' => 'Semt'],
        ['label' => 'Moda Caddesi', 'subtitle' => 'Caferağa, Kadıköy / İstanbul', 'district' => 'Kadıköy', 'city' => 'İstanbul', 'type' => 'Cadde'],
        ['label' => 'Moda Sahnesi', 'subtitle' => 'Osmanağa, General Asım Gündüz Cad., Kadıköy', 'district' => 'Kadıköy', 'city' => 'İstanbul', 'type' => 'Kültür / Nokta'],
        ['label' => 'Moda Sahil Yolu', 'subtitle' => 'Kadıköy / İstanbul (Anadolu)', 'district' => 'Kadıköy', 'city' => 'İstanbul', 'type' => 'Semt'],
        ['label' => 'Altıyol Meydanı & Boğa Heykeli', 'subtitle' => 'Osmanağa, Söğütlüçeşme Cad., Kadıköy', 'district' => 'Kadıköy', 'city' => 'İstanbul', 'type' => 'Meydan'],
        ['label' => 'Kadıköy Rıhtım & İskele', 'subtitle' => 'Caferağa, Kadıköy / İstanbul', 'district' => 'Kadıköy', 'city' => 'İstanbul', 'type' => 'Ulaşım / Nokta'],
        ['label' => 'Kadıköy Belediyesi Evlendirme Dairesi', 'subtitle' => 'Zühtüpaşa, Kadıköy / İstanbul', 'district' => 'Kadıköy', 'city' => 'İstanbul', 'type' => 'Evlendirme'],
        ['label' => 'Fenerbahçe Mah.', 'subtitle' => 'Kadıköy / İstanbul (Anadolu)', 'district' => 'Kadıköy', 'city' => 'İstanbul', 'type' => 'Mahalle'],
        ['label' => 'Bostancı Mah.', 'subtitle' => 'Kadıköy / İstanbul (Anadolu)', 'district' => 'Kadıköy', 'city' => 'İstanbul', 'type' => 'Mahalle'],
        ['label' => 'Suadiye Mah. & Bağdat Caddesi', 'subtitle' => 'Kadıköy / İstanbul (Anadolu)', 'district' => 'Kadıköy', 'city' => 'İstanbul', 'type' => 'Mahalle'],
        ['label' => 'Erenköy Mah.', 'subtitle' => 'Kadıköy / İstanbul (Anadolu)', 'district' => 'Kadıköy', 'city' => 'İstanbul', 'type' => 'Mahalle'],
        ['label' => 'Caddebostan Mah. & Sahil', 'subtitle' => 'Kadıköy / İstanbul (Anadolu)', 'district' => 'Kadıköy', 'city' => 'İstanbul', 'type' => 'Mahalle'],
        ['label' => 'Kozyatağı Mah. & Plazalar', 'subtitle' => 'Kadıköy / İstanbul (Anadolu)', 'district' => 'Kadıköy', 'city' => 'İstanbul', 'type' => 'İş Merkezi'],
        ['label' => 'Acıbadem Mah.', 'subtitle' => 'Kadıköy / İstanbul (Anadolu)', 'district' => 'Kadıköy', 'city' => 'İstanbul', 'type' => 'Mahalle'],
        ['label' => 'Acıbadem Kadıköy Hastanesi', 'subtitle' => 'Tekin Sokak, Acıbadem, Kadıköy / İstanbul', 'district' => 'Kadıköy', 'city' => 'İstanbul', 'type' => 'Hastane'],
        ['label' => 'Göztepe Eğitim ve Araştırma Hastanesi', 'subtitle' => 'Mandıra Cad., Merdivenköy, Kadıköy / İstanbul', 'district' => 'Kadıköy', 'city' => 'İstanbul', 'type' => 'Hastane'],
        ['label' => 'Tepe Nautilus AVM', 'subtitle' => 'Acıbadem, Fatih Sokak, Kadıköy / İstanbul', 'district' => 'Kadıköy', 'city' => 'İstanbul', 'type' => 'AVM'],
        ['label' => 'Fikirtepe Mah.', 'subtitle' => 'Kadıköy / İstanbul (Anadolu)', 'district' => 'Kadıköy', 'city' => 'İstanbul', 'type' => 'Mahalle'],
        ['label' => '19 Mayıs Mah.', 'subtitle' => 'Kadıköy / İstanbul (Anadolu)', 'district' => 'Kadıköy', 'city' => 'İstanbul', 'type' => 'Mahalle'],

        // İSTANBUL — BEŞİKTAŞ
        ['label' => 'Bebek Mah. & Sahil', 'subtitle' => 'Beşiktaş / İstanbul (Avrupa)', 'district' => 'Beşiktaş', 'city' => 'İstanbul', 'type' => 'Semt'],
        ['label' => 'Etiler Mah.', 'subtitle' => 'Beşiktaş / İstanbul (Avrupa)', 'district' => 'Beşiktaş', 'city' => 'İstanbul', 'type' => 'Semt'],
        ['label' => 'Levent Mah. & İş Kuleleri', 'subtitle' => 'Beşiktaş / İstanbul (Avrupa)', 'district' => 'Beşiktaş', 'city' => 'İstanbul', 'type' => 'Plaza / İş Merkezi'],
        ['label' => 'Zorlu Center AVM & Rezidans', 'subtitle' => 'Levazım, Beşiktaş / İstanbul', 'district' => 'Beşiktaş', 'city' => 'İstanbul', 'type' => 'AVM'],
        ['label' => 'Ortaköy Mah. & Meydan', 'subtitle' => 'Beşiktaş / İstanbul (Avrupa)', 'district' => 'Beşiktaş', 'city' => 'İstanbul', 'type' => 'Semt'],
        ['label' => 'Ulus & Akatlar Mah.', 'subtitle' => 'Beşiktaş / İstanbul (Avrupa)', 'district' => 'Beşiktaş', 'city' => 'İstanbul', 'type' => 'Mahalle'],
        ['label' => 'Arnavutköy Mah.', 'subtitle' => 'Beşiktaş / İstanbul (Avrupa)', 'district' => 'Beşiktaş', 'city' => 'İstanbul', 'type' => 'Semt'],
        ['label' => 'Sinanpaşa & Beşiktaş Çarşı', 'subtitle' => 'Beşiktaş / İstanbul (Avrupa)', 'district' => 'Beşiktaş', 'city' => 'İstanbul', 'type' => 'Meydan'],
        ['label' => 'Beşiktaş Evlendirme Dairesi', 'subtitle' => 'Akatlar / Barbaros, Beşiktaş / İstanbul', 'district' => 'Beşiktaş', 'city' => 'İstanbul', 'type' => 'Evlendirme'],
        ['label' => 'Boğaziçi Üniversitesi (Hisarüstü)', 'subtitle' => 'Bebek, Beşiktaş / İstanbul', 'district' => 'Beşiktaş', 'city' => 'İstanbul', 'type' => 'Okul / Kampüs'],
        ['label' => 'Bahçeşehir Üniversitesi Beşiktaş Kampüsü', 'subtitle' => 'Yıldız, Çırağan Cad., Beşiktaş / İstanbul', 'district' => 'Beşiktaş', 'city' => 'İstanbul', 'type' => 'Okul / Kampüs'],

        // İSTANBUL — ŞİŞLİ & KAĞITHANE & BEYOĞLU
        ['label' => 'Nişantaşı & Teşvikiye Mah.', 'subtitle' => 'Şişli / İstanbul (Avrupa)', 'district' => 'Şişli', 'city' => 'İstanbul', 'type' => 'Semt'],
        ['label' => 'Mecidiyeköy & Fulya Mah.', 'subtitle' => 'Şişli / İstanbul (Avrupa)', 'district' => 'Şişli', 'city' => 'İstanbul', 'type' => 'Mahalle'],
        ['label' => 'Bomonti (Cumhuriyet Mah.)', 'subtitle' => 'Şişli / İstanbul (Avrupa)', 'district' => 'Şişli', 'city' => 'İstanbul', 'type' => 'Semt'],
        ['label' => 'İstanbul Cevahir AVM', 'subtitle' => 'Büyükdere Cad., Şişli / İstanbul', 'district' => 'Şişli', 'city' => 'İstanbul', 'type' => 'AVM'],
        ['label' => 'Amerikan Hastanesi', 'subtitle' => 'Güzelbahçe Sk., Nişantaşı, Şişli / İstanbul', 'district' => 'Şişli', 'city' => 'İstanbul', 'type' => 'Hastane'],
        ['label' => 'Memorial Şişli Hastanesi', 'subtitle' => 'Kaptanpaşa, Şişli / İstanbul', 'district' => 'Şişli', 'city' => 'İstanbul', 'type' => 'Hastane'],
        ['label' => 'Kanyon & ÖzdilekPark AVM', 'subtitle' => 'Esentepe, Büyükdere Cad., Şişli / İstanbul', 'district' => 'Şişli', 'city' => 'İstanbul', 'type' => 'AVM'],
        ['label' => 'Çağlayan İstanbul Adliyesi', 'subtitle' => 'Kağıthane / İstanbul', 'district' => 'Kağıthane', 'city' => 'İstanbul', 'type' => 'Resmi Kurum'],
        ['label' => 'Taksim Meydanı & Cihangir', 'subtitle' => 'Beyoğlu / İstanbul (Avrupa)', 'district' => 'Beyoğlu', 'city' => 'İstanbul', 'type' => 'Meydan'],
        ['label' => 'Galata & Karaköy', 'subtitle' => 'Beyoğlu / İstanbul (Avrupa)', 'district' => 'Beyoğlu', 'city' => 'İstanbul', 'type' => 'Semt'],

        // İSTANBUL — ÜSKÜDAR & ATAŞEHİR & ÜMRANİYE
        ['label' => 'Acıbadem Altunizade Hastanesi', 'subtitle' => 'Yurtcan Sokak, Altunizade, Üsküdar / İstanbul', 'district' => 'Üsküdar', 'city' => 'İstanbul', 'type' => 'Hastane'],
        ['label' => 'Çengelköy & Beylerbeyi', 'subtitle' => 'Üsküdar / İstanbul (Anadolu)', 'district' => 'Üsküdar', 'city' => 'İstanbul', 'type' => 'Semt'],
        ['label' => 'Kuzguncuk Mah.', 'subtitle' => 'Üsküdar / İstanbul (Anadolu)', 'district' => 'Üsküdar', 'city' => 'İstanbul', 'type' => 'Semt'],
        ['label' => 'Capitol & Akasya AVM', 'subtitle' => 'Altunizade / Acıbadem, Üsküdar - Kadıköy', 'district' => 'Üsküdar', 'city' => 'İstanbul', 'type' => 'AVM'],
        ['label' => 'Ataşehir Finans Merkezi (Batı Ataşehir)', 'subtitle' => 'Barbaros Mah., Ataşehir / İstanbul', 'district' => 'Ataşehir', 'city' => 'İstanbul', 'type' => 'Plaza / İş Merkezi'],
        ['label' => 'Watergarden & Palladium AVM', 'subtitle' => 'Barbaros Mah., Ataşehir / İstanbul', 'district' => 'Ataşehir', 'city' => 'İstanbul', 'type' => 'AVM'],
        ['label' => 'İçerenköy & Küçükbakkalköy', 'subtitle' => 'Ataşehir / İstanbul (Anadolu)', 'district' => 'Ataşehir', 'city' => 'İstanbul', 'type' => 'Mahalle'],
        ['label' => 'Ümraniye Meydan & Canpark AVM', 'subtitle' => 'Yamanevler, Ümraniye / İstanbul', 'district' => 'Ümraniye', 'city' => 'İstanbul', 'type' => 'AVM'],
        ['label' => 'Buyaka & Meydan İstanbul AVM', 'subtitle' => 'Fatih Sultan Mehmet Mah., Ümraniye', 'district' => 'Ümraniye', 'city' => 'İstanbul', 'type' => 'AVM'],

        // İSTANBUL — SARIYER, BAKIRKÖY, MALTEPE, KARTAL, PENDİK, BEYLİKDÜZÜ, BAŞAKŞEHİR
        ['label' => 'Maslak Plazalar Bölgesi', 'subtitle' => 'Maslak Mah., Sarıyer / İstanbul', 'district' => 'Sarıyer', 'city' => 'İstanbul', 'type' => 'Plaza / İş Merkezi'],
        ['label' => 'İstinyePark AVM & Tarabya', 'subtitle' => 'Pınar Mah., Sarıyer / İstanbul', 'district' => 'Sarıyer', 'city' => 'İstanbul', 'type' => 'AVM'],
        ['label' => 'Acıbadem Maslak Hastanesi', 'subtitle' => 'Büyükdere Cad., Darüşşafaka, Sarıyer', 'district' => 'Sarıyer', 'city' => 'İstanbul', 'type' => 'Hastane'],
        ['label' => 'İTÜ Ayazağa Kampüsü', 'subtitle' => 'Maslak, Sarıyer / İstanbul', 'district' => 'Sarıyer', 'city' => 'İstanbul', 'type' => 'Okul / Kampüs'],
        ['label' => 'Ataköy & Bakırköy Sahil', 'subtitle' => 'Bakırköy / İstanbul (Avrupa)', 'district' => 'Bakırköy', 'city' => 'İstanbul', 'type' => 'Semt'],
        ['label' => 'Florya & Yeşilköy', 'subtitle' => 'Bakırköy / İstanbul (Avrupa)', 'district' => 'Bakırköy', 'city' => 'İstanbul', 'type' => 'Semt'],
        ['label' => 'Capacity & Carousel AVM', 'subtitle' => 'Zeytinlik, Bakırköy / İstanbul', 'district' => 'Bakırköy', 'city' => 'İstanbul', 'type' => 'AVM'],
        ['label' => 'Acıbadem Bakırköy Hastanesi', 'subtitle' => 'Halit Ziya Uşaklıgil Cad., Bakırköy', 'district' => 'Bakırköy', 'city' => 'İstanbul', 'type' => 'Hastane'],
        ['label' => 'Maltepe Piazza & Küçükyalı', 'subtitle' => 'Maltepe / İstanbul (Anadolu)', 'district' => 'Maltepe', 'city' => 'İstanbul', 'type' => 'AVM'],
        ['label' => 'Anadolu Adliyesi & Kartal Sahil', 'subtitle' => 'Cevizli, Kartal / İstanbul', 'district' => 'Kartal', 'city' => 'İstanbul', 'type' => 'Resmi Kurum'],
        ['label' => 'Viaport Asia & Pendik Marina', 'subtitle' => 'Yenişehir, Pendik / İstanbul', 'district' => 'Pendik', 'city' => 'İstanbul', 'type' => 'AVM'],
        ['label' => 'Başakşehir Çam ve Sakura Şehir Hastanesi', 'subtitle' => 'Başakşehir Mah., Başakşehir (Merkez) / İstanbul', 'district' => 'Başakşehir (Merkez / Etaplar)', 'city' => 'İstanbul', 'type' => 'Hastane'],
        ['label' => 'Başakşehir 1., 2., 4. & 5. Etaplar (Başak Mah.)', 'subtitle' => 'Başakşehir Merkez / İstanbul (Avrupa)', 'district' => 'Başakşehir (Merkez / Etaplar)', 'city' => 'İstanbul', 'type' => 'Semt'],
        ['label' => 'Metrokent, Onurkent & Oyakkent', 'subtitle' => 'Başakşehir Merkez / İstanbul (Avrupa)', 'district' => 'Başakşehir (Merkez / Etaplar)', 'city' => 'İstanbul', 'type' => 'Site / Bölge'],
        ['label' => 'Bahçeşehir 1. & 2. Kısım Mah.', 'subtitle' => 'Bahçeşehir, Başakşehir / İstanbul (Avrupa)', 'district' => 'Başakşehir - Bahçeşehir (1. & 2. Kısım / Gölet)', 'city' => 'İstanbul', 'type' => 'Semt'],
        ['label' => 'Bahçeşehir Gölet, Pazartürk & Akbatı Çevresi', 'subtitle' => 'Bahçeşehir, Başakşehir / İstanbul (Avrupa)', 'district' => 'Başakşehir - Bahçeşehir (1. & 2. Kısım / Gölet)', 'city' => 'İstanbul', 'type' => 'Meydan / Semt'],
        ['label' => 'Eston Şehir & Vaditepe (Bahçeşehir)', 'subtitle' => 'Bahçeşehir, Başakşehir / İstanbul (Avrupa)', 'district' => 'Başakşehir - Bahçeşehir (1. & 2. Kısım / Gölet)', 'city' => 'İstanbul', 'type' => 'Site / Bölge'],
        ['label' => 'Boğazköy İstiklal Mah. & Boğazköy Cad.', 'subtitle' => 'Boğazköy, Başakşehir / İstanbul (Avrupa)', 'district' => 'Başakşehir - Boğazköy', 'city' => 'İstanbul', 'type' => 'Mahalle'],
        ['label' => 'Kayaşehir Merkez & Kayabaşı Mah.', 'subtitle' => 'Kayaşehir, Başakşehir / İstanbul (Avrupa)', 'district' => 'Başakşehir - Kayaşehir / Kayabaşı & Şamlar', 'city' => 'İstanbul', 'type' => 'Semt'],
        ['label' => 'Fenertepe, Kuzey Yakası & Şamlar Mah.', 'subtitle' => 'Kayaşehir, Başakşehir / İstanbul (Avrupa)', 'district' => 'Başakşehir - Kayaşehir / Kayabaşı & Şamlar', 'city' => 'İstanbul', 'type' => 'Semt'],
        ['label' => 'İbn Haldun Üniversitesi (Kayaşehir)', 'subtitle' => 'Kayabaşı, Başakşehir / İstanbul', 'district' => 'Başakşehir - Kayaşehir / Kayabaşı & Şamlar', 'city' => 'İstanbul', 'type' => 'Okul / Kampüs'],
        ['label' => 'Mall of İstanbul AVM', 'subtitle' => 'Ziya Gökalp Mah., İkitelli / Başakşehir / İstanbul', 'district' => 'Başakşehir - İkitelli OSB / Mall of İstanbul', 'city' => 'İstanbul', 'type' => 'AVM'],
        ['label' => 'İkitelli OSB & Masko Mobilya Kenti', 'subtitle' => 'İkitelli OSB / Ziya Gökalp, Başakşehir / İstanbul', 'district' => 'Başakşehir - İkitelli OSB / Mall of İstanbul', 'city' => 'İstanbul', 'type' => 'İş Merkezi'],
        ['label' => 'Altınşehir, Güvercintepe & Şahintepe Mah.', 'subtitle' => 'Başakşehir / İstanbul (Avrupa)', 'district' => 'Başakşehir - Altınşehir / Güvercintepe / Şahintepe', 'city' => 'İstanbul', 'type' => 'Mahalle'],
        ['label' => 'Beylikdüzü Marmara Park & Adnan Kahveci', 'subtitle' => 'Beylikdüzü / İstanbul (Avrupa)', 'district' => 'Beylikdüzü', 'city' => 'İstanbul', 'type' => 'AVM'],
        ['label' => 'Esenyurt Meydan & Cumhuriyet Mah.', 'subtitle' => 'Esenyurt / İstanbul (Merkez Ücretsiz Bölge)', 'district' => 'Esenyurt', 'city' => 'İstanbul', 'type' => 'Meydan / Merkez'],
        ['label' => 'Küçükçekmece Merkez (Cennet, Halkalı, Atakent)', 'subtitle' => 'Küçükçekmece / İstanbul (Avrupa)', 'district' => 'Küçükçekmece (Merkez)', 'city' => 'İstanbul', 'type' => 'Semt'],
        ['label' => 'Sefaköy (Kartaltepe, Kemalpaşa, Tevfikbey)', 'subtitle' => 'Sefaköy, Küçükçekmece / İstanbul (Avrupa)', 'district' => 'Küçükçekmece - Sefaköy', 'city' => 'İstanbul', 'type' => 'Semt'],
        ['label' => 'Sefaköy ArmoniPark AVM & Metrobüs', 'subtitle' => 'Sefaköy, Küçükçekmece / İstanbul', 'district' => 'Küçükçekmece - Sefaköy', 'city' => 'İstanbul', 'type' => 'AVM'],
        ['label' => 'Büyükçekmece Merkez & Atirus Çevresi', 'subtitle' => 'Büyükçekmece / İstanbul (Avrupa)', 'district' => 'Büyükçekmece (Merkez)', 'city' => 'İstanbul', 'type' => 'Semt'],
        ['label' => 'Mimaroba Mah. & Çarşı', 'subtitle' => 'Mimaroba, Büyükçekmece / İstanbul (Avrupa)', 'district' => 'Büyükçekmece - Mimaroba', 'city' => 'İstanbul', 'type' => 'Semt'],
        ['label' => 'Sinanoba Mah. & Sahil', 'subtitle' => 'Sinanoba, Büyükçekmece / İstanbul (Avrupa)', 'district' => 'Büyükçekmece - Sinanoba', 'city' => 'İstanbul', 'type' => 'Semt'],
        ['label' => 'Kumburgaz, Celaliye & Kamiloba', 'subtitle' => 'Kumburgaz, Büyükçekmece / İstanbul (Avrupa)', 'district' => 'Büyükçekmece - Kumburgaz', 'city' => 'İstanbul', 'type' => 'Semt'],

        // DİĞER BÜYÜKŞEHİRLER (ANKARA, İZMİR, BURSA, ANTALYA)
        ['label' => 'Kızılay & Tunalı Hilmi', 'subtitle' => 'Çankaya / Ankara', 'district' => 'Çankaya', 'city' => 'Ankara', 'type' => 'Semt'],
        ['label' => 'Çayyolu & Ümitköy', 'subtitle' => 'Çankaya / Ankara', 'district' => 'Çankaya', 'city' => 'Ankara', 'type' => 'Semt'],
        ['label' => 'Bilkent & ODTÜ Kampüsü', 'subtitle' => 'Çankaya / Ankara', 'district' => 'Çankaya', 'city' => 'Ankara', 'type' => 'Okul / Kampüs'],
        ['label' => 'Alsancak & Kordon', 'subtitle' => 'Konak / İzmir', 'district' => 'Konak', 'city' => 'İzmir', 'type' => 'Semt'],
        ['label' => 'Bostanlı & Mavişehir', 'subtitle' => 'Karşıyaka / İzmir', 'district' => 'Karşıyaka', 'city' => 'İzmir', 'type' => 'Semt'],
        ['label' => 'Bornova Küçükpark & Ege Ünv.', 'subtitle' => 'Bornova / İzmir', 'district' => 'Bornova', 'city' => 'İzmir', 'type' => 'Okul / Kampüs'],
        ['label' => 'FSM Bulvarı & Özlüce', 'subtitle' => 'Nilüfer / Bursa', 'district' => 'Nilüfer', 'city' => 'Bursa', 'type' => 'Semt'],
        ['label' => 'Lara & Şirinyalı', 'subtitle' => 'Muratpaşa / Antalya', 'district' => 'Muratpaşa', 'city' => 'Antalya', 'type' => 'Semt'],
    ],
];
