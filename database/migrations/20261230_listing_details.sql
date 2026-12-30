-- BSC 2026-12-30. Check the database backup first. UTF-8, one connection.
-- Editorial descriptions based on listing data and matching original photos.
-- Only unchanged rows with matching code, photo and previous copy can be updated.
-- No changes to SKU, part number, price, quantity, or order data.
SET NAMES utf8mb4;
START TRANSACTION;
UPDATE products SET description = '715G8132-M01-B00-005T Philips 43PUS6101/12 anakartın sol kenarında üst üste iki anten soketi bulunuyor.
Fotoğrafta kartın sağ yarısında iki gümüş renkli soğutucu görülüyor. Baskı kodunun sonundaki 005T bölümünü ve soket sırasını kontrol edin.', updated_at = CURRENT_TIMESTAMP
WHERE id = 1 AND BINARY image_path = 'storage/uploads/products/713de926b22ea8ff475f4f4a.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '715G8132-M01-B00-005T')
  AND BINARY TRIM(name) = '715G8132-M01-B00-005T, PHILIPS 43PUS6101/12 715G8132-M01-B00-005T ANAKART'
  AND BINARY TRIM(description) = '715G8132-M01-B00-005T kodlu Philips ana kart ilanı. İlan adındaki diğer bilgiler: PHILIPS 43PUS6101/12 715G8132-M01-B00-005T ANAKART. Kart etiketindeki tam kodu ve soket yerleşimini fotoğrafla karşılaştırın.';
UPDATE products SET description = '17IPS62 LUXOR LUX0132009/01 besleme kartının kodu üst kenarda basılı. Kartın ortasında büyük, sarı sargılı bir trafo var.
Kartınızda 17IPS62 baskısını bulun. Güç soketlerinin sayısını, konumunu ve montaj deliklerini fotoğrafla karşılaştırın.', updated_at = CURRENT_TIMESTAMP
WHERE id = 4 AND BINARY image_path = 'storage/uploads/products/fdcd082e585fd37f14ec7814.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '17IPS62')
  AND BINARY TRIM(name) = '17IPS62 , LUX0132009/01,'
  AND BINARY TRIM(description) = '17IPS62 kodlu LUXOR besleme kartı ilanı. İlan adındaki diğer bilgiler: LUX0132009/01. Besleme kartının tam kodunu ve bağlantı noktalarını fotoğrafla karşılaştırın.';
UPDATE products SET description = '17MB211S LUXOR LUX0132009/01 anakartın üzerinde VESTEL 17MB211S yazıyor. Sol kenarda kırmızı, beyaz ve sarı RCA girişleri var.
Kodun sonundaki S harfini ve barkod etiketini kontrol edin. Ürün kaydındaki diğer numaralar 23603033 ve 10122070.', updated_at = CURRENT_TIMESTAMP
WHERE id = 5 AND BINARY image_path = 'storage/uploads/products/11d085bcad753f3a993571fc.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '17MB211S')
  AND BINARY TRIM(name) = '17MB211S, 23603033 , 17MB211S , 10122070 , LUXOR LUX0132009/01 , MAIN BOARD , ANAKART'
  AND BINARY TRIM(description) = '17MB211S kodlu LUXOR ana kart ilanı. İlan adındaki diğer bilgiler: 23603033 , 17MB211S , 10122070 , LUXOR LUX0132009/01 , MAIN BOARD , ANAKART. Kart etiketindeki tam kodu ve soket yerleşimini fotoğrafla karşılaştırın.';
UPDATE products SET description = '17MB82S SEG 39226B anakartın beyaz barkod etiketinde 23176783 yazıyor. Fotoğrafta sol tarafta geniş beyaz şerit kablo görülüyor.
Aynı kart koduyla listelenen parçaları ayırt etmek için kendi kartınızdaki barkod numarası ve panel etiketini karşılaştırın.', updated_at = CURRENT_TIMESTAMP
WHERE id = 6 AND BINARY image_path = 'storage/uploads/products/dc6597c2ec580ecebad16d2a.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '17MB82S')
  AND BINARY TRIM(name) = '17MB82S , 39226B , VESTEL , SEG , Main Board , Ana Kart ,23176783'
  AND BINARY TRIM(description) = '17MB82S kodlu Seg ana kart ilanı. İlan adındaki diğer bilgiler: 39226B , VESTEL , SEG , Main Board , Ana Kart ,23176783. Kart etiketindeki tam kodu ve soket yerleşimini fotoğrafla karşılaştırın.';
UPDATE products SET description = '17IPS20 SEG 39226B besleme kartının sol alt köşesinde 17IPS20 baskısı, üst kenarında iki bakır sargılı halka bobin var.
Kendi kartınızın güç soketlerini ve bağlantı yönlerini fotoğraftaki yerleşimle karşılaştırın.', updated_at = CURRENT_TIMESTAMP
WHERE id = 7 AND BINARY image_path = 'storage/uploads/products/03e0fbf17502433befd3fcc5.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '17IPS20')
  AND BINARY TRIM(name) = '17IPS20 ,17ıps20,VESTEL , 39226B ,POWER BOARD ,SEG REGAL BESLEME POWER BOARD'
  AND BINARY TRIM(description) = '17IPS20 kodlu Seg besleme kartı ilanı. İlan adındaki diğer bilgiler: 17ıps20,VESTEL , 39226B ,POWER BOARD ,SEG REGAL BESLEME POWER BOARD. Besleme kartının tam kodunu ve bağlantı noktalarını fotoğrafla karşılaştırın.';
UPDATE products SET description = '17MB120 Vestel 49UB8300 anakartın sol alt bölümünde SCART ve iki sütuna dizilmiş altı renkli RCA soketi bulunuyor.
Ürün kaydındaki ek numara 10105816. Sipariş verirken kartın barkodunu ve panel kodunu birlikte kontrol edin.', updated_at = CURRENT_TIMESTAMP
WHERE id = 8 AND BINARY image_path = 'storage/uploads/products/657848517230837a316b69bf.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '17MB120')
  AND BINARY TRIM(name) = '17MB120, VESTEL 4K SMART 49UB8300 49" LED TV , 17MB120 , 10105816 ,'
  AND BINARY TRIM(description) = '17MB120 kodlu Vestel ana kart ilanı. İlan adındaki diğer bilgiler: VESTEL 4K SMART 49UB8300 49" LED TV , 17MB120 , 10105816. Kart etiketindeki tam kodu ve soket yerleşimini fotoğrafla karşılaştırın.';
UPDATE products SET description = 'S100FAPC2LV0.2 Samsung LE32D550K1W T-Con kartının üst kenarında iki geniş şerit kablo soketi, alt ortasında bir soket var.
Baskının sonundaki V0.2 bölümünü ve şerit kabloların giriş yönünü karşılaştırın. Panel etiketini de kontrol edin.', updated_at = CURRENT_TIMESTAMP
WHERE id = 9 AND BINARY image_path = 'storage/uploads/products/8c9031d7a788f540e86900e4.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = 'S100FAPC2LV0.2')
  AND BINARY TRIM(name) = 'S100FAPC2LV0.2 , SAMSUNG LE32D550K1W , TCON BOARD'
  AND BINARY TRIM(description) = 'S100FAPC2LV0.2 kodlu Samsung T-Con kartı ilanı. İlan adındaki diğer bilgiler: SAMSUNG LE32D550K1W , TCON BOARD. T-Con kodunu, panel etiketini ve flex bağlantılarını fotoğrafla karşılaştırın.';
UPDATE products SET description = 'SST320_4UA01 Samsung LE32D550K1W inverter kartı. Ürün kaydında REV0.1 ve INV32T4UA kodları yer alıyor.
Fotoğraftaki uzun yeşil kartta birbirinden uzak iki siyah dikdörtgen parça ve solda beyaz bir soket görülüyor. Baskı ve soket düzenini karşılaştırın.', updated_at = CURRENT_TIMESTAMP
WHERE id = 10 AND BINARY image_path = 'storage/uploads/products/274ea00454886fa12a60fcb9.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = 'SST320_4UA01')
  AND BINARY TRIM(name) = 'SST320_4UA01 , REV0.1 , INV32T4UA , SAMSUNG , Inverter Board'
  AND BINARY TRIM(description) = 'SST320_4UA01 kodlu Samsung inverter kartı ilanı. İlan adındaki diğer bilgiler: REV0.1 , INV32T4UA , SAMSUNG , Inverter Board. İnverter kartının tam kodunu ve bağlantı noktalarını fotoğrafla karşılaştırın.';
UPDATE products SET description = 'BN44-00438C Samsung LE32D550K1W besleme kartında REV 1.1 baskısı ve ortada uzun bir metal soğutucu var.
Kart kodunu fotoğraftaki 26″/32″ yazısının altında bulabilirsiniz. Ürün kaydında I2632F1_BDY, LTF320HN01 ve LE32D551K2W de geçiyor. Tam kart kodu ile soketleri karşılaştırın.', updated_at = CURRENT_TIMESTAMP
WHERE id = 11 AND BINARY image_path = 'storage/uploads/products/f8783864f0f1845b1fba5eab.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = 'BN44-00438C')
  AND BINARY TRIM(name) = 'BN44-00438C, Samsung LTF320HN01 POWER Board, BN44-00438C, I2632F1_BDY, Samsung LE32D550K1W, LE32D551K2W'
  AND BINARY TRIM(description) = 'BN44-00438C kodlu Samsung besleme kartı ilanı. İlan adındaki diğer bilgiler: Samsung LTF320HN01 POWER Board, BN44-00438C, I2632F1_BDY, Samsung LE32D550K1W, LE32D551K2W. Besleme kartının tam kodunu ve bağlantı noktalarını fotoğrafla karşılaştırın.';
UPDATE products SET description = 'BN41-01751A Samsung LE32D550K1W anakartın sol üstündeki beyaz etikette BN94-05410F yazıyor.
Üst kenardaki kart baskısını ve barkod üzerindeki numarayı ayrı ayrı kontrol edin. Ürün kaydında LE32D550K1 ve LTF320HN01 bilgileri de yer alıyor.', updated_at = CURRENT_TIMESTAMP
WHERE id = 12 AND BINARY image_path = 'storage/uploads/products/2aa8977daf68fa120da7067c.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = 'BN41-01751A')
  AND BINARY TRIM(name) = 'BN41-01751A, BN94-05410F, Samsung LE32D550K1, LE32D550K1W , Main Board, Ana Kart, LTF320HN01'
  AND BINARY TRIM(description) = 'BN41-01751A kodlu Samsung ana kart ilanı. İlan adındaki diğer bilgiler: BN94-05410F, Samsung LE32D550K1, LE32D550K1W , Main Board, Ana Kart, LTF320HN01. Kart etiketindeki tam kodu ve soket yerleşimini fotoğrafla karşılaştırın.';
UPDATE products SET description = 'BN96-17116L Samsung LE32D550K1W flex kablonun panel ucunda PANEL REV.00 etiketi görülüyor.
Anakart ile T-Con arasındaki kablonun son harfini, uç yönünü ve genişliğini karşılaştırın. Kayıtta LE32D551K2W modeli de geçiyor.', updated_at = CURRENT_TIMESTAMP
WHERE id = 13 AND BINARY image_path = 'storage/uploads/products/fc4919d2c6520a9e8641f71a.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = 'BN96-17116L')
  AND BINARY TRIM(name) = 'BN96-17116L , REV.00 , LE32D550K1W , LE32D551K2W T CON ANAKART ARASI LVDS FLEX KABLO'
  AND BINARY TRIM(description) = 'BN96-17116L kodlu Samsung flex kablo ilanı. İlan adındaki diğer bilgiler: REV.00 , LE32D550K1W , LE32D551K2W T CON ANAKART ARASI LVDS FLEX KABLO. Kablodaki baskı kodunu, uç yönünü ve bağlantı düzenini fotoğrafla karşılaştırın.';
UPDATE products SET description = '17-INV02-4 Vestel 32800 inverter kartı üzerinde 17INV02-4 baskısı görülüyor. Sağ kenarda yedi açık sarı soket bulunuyor.
Millenium 32800 için parça ararken kart baskısının sonundaki 4 rakamını ve soket dizilimini karşılaştırın.', updated_at = CURRENT_TIMESTAMP
WHERE id = 14 AND BINARY image_path = 'storage/uploads/products/77f86c81c073e5667aaa353f.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '17-INV02-4')
  AND BINARY TRIM(name) = '17-INV02-4 , MILLENIUM 32800 32"TFT-LCD'
  AND BINARY TRIM(description) = '17-INV02-4 kodlu Vestel inverter kartı ilanı. İlan adındaki diğer bilgiler: MILLENIUM 32800 32"TFT-LCD. İnverter kartının tam kodunu ve bağlantı noktalarını fotoğrafla karşılaştırın.';
UPDATE products SET description = 'T315XW02 V9 T-Con kartında T260XW02 VA ve 06A53-1C baskıları da görülüyor. Solda iki geniş şerit kablo soketi var.
Vestel 32800 için kart seçerken panel etiketini ve V9 ibaresini kontrol edin. İlanın diğer referansları 5531T03072, 55.31T03.072, PV320TVM ve Arçelik F82-503 B HD.', updated_at = CURRENT_TIMESTAMP
WHERE id = 15 AND BINARY image_path = 'storage/uploads/products/7639b14248f01c780a358fd4.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = 'T315XW02 V9')
  AND BINARY TRIM(name) = 'T315XW02 V9, T260XW02 VA CTRL BD, 06A53-1C, 5531T03072, T315XW02 VE 55.31T03.072, Arçelik F82-503 B HD, TCON Board, PV320TVM , VESTEL MILLENIUM 32800 32"TFT-LCD'
  AND BINARY TRIM(description) = 'T315XW02 V9 kodlu Vestel T-Con kartı ilanı. İlan adındaki diğer bilgiler: T260XW02 VA CTRL BD, 06A53-1C, 5531T03072, T315XW02 VE 55.31T03.072, Arçelik F82-503 B HD, TCON Board, PV320TVM , VESTEL MILLENIUM 32800 32"TFT-LCD. T-Con kodunu, panel etiketini ve flex bağlantılarını fotoğrafla karşılaştırın.';
UPDATE products SET description = '17PW20.1 Vestel Millenium 32800 besleme kartı için ürün kaydındaki diğer numaralar 20382960 ve 20383008.
Fotoğrafta sağ üstteki sarı trafonun etiketinde 30036822 okunuyor. Kartı seçerken ana baskı kodunu ve güç soketlerini birlikte karşılaştırın.', updated_at = CURRENT_TIMESTAMP
WHERE id = 16 AND BINARY image_path = 'storage/uploads/products/d1f88c07d7918122f815a1dd.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '17PW20.1')
  AND BINARY TRIM(name) = '17PW20.1 , 20382960 , 20383008 , VESTEL , POWER BOAR , MILLENIUM 32800 32"TFT-LCDD , BESLEME KARTI ,'
  AND BINARY TRIM(description) = '17PW20.1 kodlu Vestel besleme kartı ilanı. İlan adındaki diğer bilgiler: 20382960 , 20383008 , VESTEL , POWER BOAR , MILLENIUM 32800 32"TFT-LCDD , BESLEME KARTI. Besleme kartının tam kodunu ve bağlantı noktalarını fotoğrafla karşılaştırın.';
UPDATE products SET description = '17MB12-2 Vestel 32800 anakartın sol kenarında mavi VGA soketinin hemen altında HDMI girişi var. Ürün kaydındaki ek numara 20380890.
Kart baskısındaki son rakamı ve girişlerin sırasını kendi parçanızla karşılaştırın.', updated_at = CURRENT_TIMESTAMP
WHERE id = 17 AND BINARY image_path = 'storage/uploads/products/a940f61b5ea0ec8bb920f50b.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '17MB12-2')
  AND BINARY TRIM(name) = '17MB12-2 , VESTEL 32800 , MAIN BOARD , ANAKART , 20380890'
  AND BINARY TRIM(description) = '17MB12-2 kodlu Vestel ana kart ilanı. İlan adındaki diğer bilgiler: VESTEL 32800 , MAIN BOARD , ANAKART , 20380890. Kart etiketindeki tam kodu ve soket yerleşimini fotoğrafla karşılaştırın.';
UPDATE products SET description = 'V460HJ1-C01 Samsung UE46D5000 T-Con kartının sol kenarında kod basılı. Üst kenarda iki geniş mavi uçlu şerit kablo görülüyor.
Ürün kaydında 35-D064822, LD400BGC-C1, LD400BGC-C2, V400H1-LH3 ve T400HW04 referansları geçiyor. UE40D5000PW veya UE40D5003BW için panel etiketini ayrıca teyit edin.', updated_at = CURRENT_TIMESTAMP
WHERE id = 18 AND BINARY image_path = 'storage/uploads/products/75efbb3bb564c7c80cef22ab.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = 'V460HJ1-C01')
  AND BINARY TRIM(name) = 'V460HJ1-C01, 35-D064822, LD400BGC-C1, LD400BGC-C2, V400H1-LH3, T400HW04, Samsung UE40D5000PW, Samsung UE40D5003BW, SAMSUNG UE46D5000'
  AND BINARY TRIM(description) = 'V460HJ1-C01 kodlu Samsung T-Con kartı ilanı. İlan adındaki diğer bilgiler: 35-D064822, LD400BGC-C1, LD400BGC-C2, V400H1-LH3, T400HW04, Samsung UE40D5000PW, Samsung UE40D5003BW, SAMSUNG UE46D5000. T-Con kodunu, panel etiketini ve flex bağlantılarını fotoğrafla karşılaştırın.';
UPDATE products SET description = 'BN44-00422A Samsung UE46D5000 besleme kartında dört gümüş renkli soğutucu ve üst bölümde iki bakır sargılı halka bobin görülüyor.
PD46A0_BSM, PD46A1_BSM, LTJ460HN01-J ve UE46D5500 ürün kaydındaki ek referanslardır. Baskı kodunu, soketleri ve panel etiketini karşılaştırın.', updated_at = CURRENT_TIMESTAMP
WHERE id = 19 AND BINARY image_path = 'storage/uploads/products/8602e7f9de73e39e5be26db6.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = 'BN44-00422A')
  AND BINARY TRIM(name) = 'BN44-00422A, SAMSUNG UE46D5500 Power Board , BN44-00422A , PD46A0_BSM , PD46A1_BSM , LTJ460HN01-J, SAMSUNG UE46D5000'
  AND BINARY TRIM(description) = 'BN44-00422A kodlu Samsung besleme kartı ilanı. İlan adındaki diğer bilgiler: SAMSUNG UE46D5500 Power Board , BN44-00422A , PD46A0_BSM , PD46A1_BSM , LTJ460HN01-J, SAMSUNG UE46D5000. Besleme kartının tam kodunu ve bağlantı noktalarını fotoğrafla karşılaştırın.';
UPDATE products SET description = 'BN94-05074A Samsung UE46D5000 anakartın beyaz etiketinde model ve parça numarası, kart üzerinde BN41-01661B baskısı bulunuyor.
Kartınızın beyaz barkod etiketindeki BN94 numarasını karşılaştırın. Yeşil kartın alt kenarındaki BN41-01661 baskısının son harfini ve soket düzenini de kontrol edin.', name = 'BN94-05074A, BN41-01661B, Samsung UE46D5000 Anakart', updated_at = CURRENT_TIMESTAMP
WHERE id = 20 AND BINARY image_path = 'storage/uploads/products/6d1817c47d1e6be21ffc0558.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = 'BN94-05074A')
  AND BINARY TRIM(name) = 'BN94-05074A, BN41-01661,BN94-05074A, SAMSUNG UE46D5000 ANAKART'
  AND BINARY TRIM(description) = 'BN94-05074A kodlu Samsung ana kart ilanı. İlan adındaki diğer bilgiler: BN41-01661,BN94-05074A, SAMSUNG UE46D5000 ANAKART. Kart etiketindeki tam kodu ve soket yerleşimini fotoğrafla karşılaştırın.';
UPDATE products SET description = 'BN96-17116G Samsung UE46D5000 flex kablonun fotoğrafındaki PANEL etiketinde Rev.00 okunuyor. Siparişten önce stoktaki revizyonu teyit edin.
T-Con ile anakart arasındaki kablonun G ile biten parça kodunu ve soket yönünü karşılaştırın. LTJ460HN06-J ve UE46ES5700S ürün kaydında geçen diğer referanslardır.', name = 'BN96-17116G, LTJ460HN06-J, UE46ES5700S T-Con anakart arası flex kablo, Samsung UE46D5000', updated_at = CURRENT_TIMESTAMP
WHERE id = 21 AND BINARY image_path = 'storage/uploads/products/245be303155af49c7c0e6842.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = 'BN96-17116G')
  AND BINARY TRIM(name) = 'BN96-17116G , REV.03 , LTJ460HN06-J , UE46ES5700S T CON ANAKART ARASI FLEX KABLO, SAMSUNG UE46D5000'
  AND BINARY TRIM(description) = 'BN96-17116G kodlu Samsung flex kablo ilanı. İlan adındaki diğer bilgiler: REV.03 , LTJ460HN06-J , UE46ES5700S T CON ANAKART ARASI FLEX KABLO, SAMSUNG UE46D5000. Kablodaki baskı kodunu, uç yönünü ve bağlantı düzenini fotoğrafla karşılaştırın.';
UPDATE products SET description = '715G6353-P01-001-002H Philips 40PFK4509 besleme kartının alt kenarında kart kodu ve iki ayrı beyaz soket görülüyor.
PLTVEP331XAS1, FSP400008 ve TPT400LA-J6PE1 ürün kaydındaki diğer kodlardır. 40PFK5300/12 için kart arıyorsanız tam kodu ve soketleri karşılaştırın.', updated_at = CURRENT_TIMESTAMP
WHERE id = 22 AND BINARY image_path = 'storage/uploads/products/872f51f05457d7d081358258.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '715G6353-P01-001-002H')
  AND BINARY TRIM(name) = '715G6353-P01-001-002H, PLTVEP331XAS1, FSP400008, PHILIPS 40PFK5300/12, Power Board, Besleme, TPT400LA-J6PE1 PHILIPS'
  AND BINARY TRIM(description) = '715G6353-P01-001-002H kodlu Philips besleme kartı ilanı. İlan adındaki diğer bilgiler: PLTVEP331XAS1, FSP400008, PHILIPS 40PFK5300/12, Power Board, Besleme, TPT400LA-J6PE1 PHILIPS. Besleme kartının tam kodunu ve bağlantı noktalarını fotoğrafla karşılaştırın.';
UPDATE products SET description = '715G6165-M02-000-005N Philips 40PFK4509 anakartın kodu sağ kenarda basılı. Solda dikey bir SCART soketi var.
CBPFD7WBBOCT, 703TQEPL049, E0A02B46T ve LC420DUN-PGP1 ürün kaydında geçiyor. 42PFK6309/12 için panel etiketini ve 005N son ekini ayrıca doğrulayın.', updated_at = CURRENT_TIMESTAMP
WHERE id = 23 AND BINARY image_path = 'storage/uploads/products/5337326f5f99e7326c2b66b1.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '715G6165-M02-000-005N')
  AND BINARY TRIM(name) = '715G6165-M02-000-005N, CBPFD7WBBOCT, 703TQEPL049, E0A02B46T, Philips 42PFK6309/12, Main Board, Ana Kart, LC420DUN-PGP1 40PFK4509'
  AND BINARY TRIM(description) = '715G6165-M02-000-005N kodlu Philips ana kart ilanı. İlan adındaki diğer bilgiler: CBPFD7WBBOCT, 703TQEPL049, E0A02B46T, Philips 42PFK6309/12, Main Board, Ana Kart, LC420DUN-PGP1 40PFK4509. Kart etiketindeki tam kodu ve soket yerleşimini fotoğrafla karşılaştırın.';
UPDATE products SET description = '17IPS12 SEG 48SCF7620 besleme kartının fotoğrafında VESTEL 17IPS12 baskısıyla birlikte siyah ve beyaz çok pinli soketler görülüyor.
Aynı 17IPS12 baskısı farklı televizyonlarda görülebilir. SEG model etiketinizle birlikte kartınızın barkod numarasını ve soketlerini karşılaştırın.', updated_at = CURRENT_TIMESTAMP
WHERE id = 24 AND BINARY image_path = 'storage/uploads/products/f1c704a496e0936c2e08a69a.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '17IPS12')
  AND BINARY TRIM(name) = '17IPS12, SEG,48SCF7620,17IPS12 POWER BOARD, VESTEL UYUMLU'
  AND BINARY TRIM(description) = '17IPS12 kodlu Seg besleme kartı ilanı. İlan adındaki diğer bilgiler: SEG,48SCF7620,17IPS12 POWER BOARD, VESTEL UYUMLU. Besleme kartının tam kodunu ve bağlantı noktalarını fotoğrafla karşılaştırın.';
UPDATE products SET description = '17MB211 SEG 48SCF7620 anakartta VESTEL 17MB211 baskısı ve VGA soketinin altında yan yana iki HDMI girişi bulunuyor.
Ürün kaydındaki 23466745 ve VES430UNDL-2D kodlarını kendi kart ve panel etiketlerinizle karşılaştırın.', updated_at = CURRENT_TIMESTAMP
WHERE id = 25 AND BINARY image_path = 'storage/uploads/products/3466d97e5439f1dcaf0a94c2.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '17MB211')
  AND BINARY TRIM(name) = '17MB211, 23466745, SEG 48SCF7620, Main Board, Ana Kart, VES430UNDL-2D'
  AND BINARY TRIM(description) = '17MB211 kodlu Seg ana kart ilanı. İlan adındaki diğer bilgiler: 23466745, SEG 48SCF7620, Main Board, Ana Kart, VES430UNDL-2D. Kart etiketindeki tam kodu ve soket yerleşimini fotoğrafla karşılaştırın.';
UPDATE products SET description = '715G5784-M0A-000-005K Philips 40PFL3107K/02 anakartta üst kenarda iki HDMI girişi, SCART soketinin sağında mavi VGA girişi var.
Ürün kaydında XCCB02B039002Q/QCSCM03002 ve LTA400HM23 kodları geçiyor. 40PFL3107K/12 için arıyorsanız model son ekini ve paneli ayrıca kontrol edin.', updated_at = CURRENT_TIMESTAMP
WHERE id = 26 AND BINARY image_path = 'storage/uploads/products/9e8c47147d1a2fdccff9b811.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '715G5784-M0A-000-005K')
  AND BINARY TRIM(name) = '715G5784-M0A-000-005K, XCCB02B039002Q/QCSCM03002, Philips 40PFL3107K/12, Main Board, Ana Kart, LTA400HM23'
  AND BINARY TRIM(description) = '715G5784-M0A-000-005K kodlu Philips ana kart ilanı. İlan adındaki diğer bilgiler: XCCB02B039002Q/QCSCM03002, Philips 40PFL3107K/12, Main Board, Ana Kart, LTA400HM23. Kart etiketindeki tam kodu ve soket yerleşimini fotoğrafla karşılaştırın.';
UPDATE products SET description = '715G5246-P01-000-002S Philips 40PFL3107K/02 besleme kartının sağ kenarında kod baskısı, alt kenarında farklı genişlikte iki beyaz soket var.
Ürün kaydındaki PLTV1Q656GAD1 ve LC420EUE-SEM2 kodlarını kontrol edin. 42PFL507H/12 için kart ararken soket dizilimini ve model etiketini karşılaştırın.', updated_at = CURRENT_TIMESTAMP
WHERE id = 27 AND BINARY image_path = 'storage/uploads/products/fa6791d0f45b0a4c457df881.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '715G5246-P01-000-002S')
  AND BINARY TRIM(name) = '715G5246-P01-000-002S, PLTV1Q656GAD1 , 715G5246-P01-000-002S , Philips 42PFL507H/12 Power Board , LC420EUE-SEM2 40pfl3107K/02'
  AND BINARY TRIM(description) = '715G5246-P01-000-002S kodlu Philips besleme kartı ilanı. İlan adındaki diğer bilgiler: PLTV1Q656GAD1 , 715G5246-P01-000-002S , Philips 42PFL507H/12 Power Board , LC420EUE-SEM2 40pfl3107K/02. Besleme kartının tam kodunu ve bağlantı noktalarını fotoğrafla karşılaştırın.';
UPDATE products SET description = '17MB82S Vestel 42FA5100 anakartın beyaz barkod etiketinde 23244683 yazıyor. Solda uzun bir şerit kablo soketi görülüyor.
Aynı baskı koduna sahip anakartları barkod numarasından ayırt edebilirsiniz. Ürün kaydında 23243316 da geçiyor. Panel etiketini ayrıca kontrol edin.', updated_at = CURRENT_TIMESTAMP
WHERE id = 28 AND BINARY image_path = 'storage/uploads/products/13c6998b99d9a5cd0ac9abe7.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '17MB82S')
  AND BINARY TRIM(name) = '17MB82S, 23244683 , 23243316 , 17MB82S , VESTEL 42FA5100 , MAIN BOARD , ANAKART'
  AND BINARY TRIM(description) = '17MB82S kodlu Vestel ana kart ilanı. İlan adındaki diğer bilgiler: 23244683 , 23243316 , 17MB82S , VESTEL 42FA5100 , MAIN BOARD , ANAKART. Kart etiketindeki tam kodu ve soket yerleşimini fotoğrafla karşılaştırın.';
UPDATE products SET description = '17IPS71 Vestel 42FA5100 besleme kartında 190814R4 baskısı sol kenarda, VESTEL 17IPS71 baskısı sol altta bulunuyor.
Ürün kaydındaki diğer referanslar 23309016 ve VES430UNSL-3D-U01. Soket yerleşimini ve baskı sürümünü karşılaştırın.', updated_at = CURRENT_TIMESTAMP
WHERE id = 29 AND BINARY image_path = 'storage/uploads/products/6d1e4e758002ecc4ad56c34a.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '17IPS71')
  AND BINARY TRIM(name) = '17IPS71, 23309016, 190814R4, VESTEL 42FA5100, Power Board, Besleme, VES430UNSL-3D-U01'
  AND BINARY TRIM(description) = '17IPS71 kodlu Vestel besleme kartı ilanı. İlan adındaki diğer bilgiler: 23309016, 190814R4, VESTEL 42FA5100, Power Board, Besleme, VES430UNSL-3D-U01. Besleme kartının tam kodunu ve bağlantı noktalarını fotoğrafla karşılaştırın.';
UPDATE products SET description = '6870C-0469A Vestel 42FA5100 T-Con kartında üstte tek geniş şerit kablo, altta iki ayrı mavi uçlu şerit kablo görülüyor.
Ürün kaydındaki 42 6871L ve V14 42 DRD TM120 bilgilerini panel etiketiyle birlikte inceleyin. Bağlantı yönünü fotoğrafla karşılaştırın.', updated_at = CURRENT_TIMESTAMP
WHERE id = 30 AND BINARY image_path = 'storage/uploads/products/772b764d7475c5a772d9f4d8.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '6870C-0469A')
  AND BINARY TRIM(name) = '6870C-0469A , 42 6871L , V14 42 DRD TM120 Control , 42FA5100 T-CON BOARD VESTEL 42FA5100'
  AND BINARY TRIM(description) = '6870C-0469A kodlu Vestel T-Con kartı ilanı. İlan adındaki diğer bilgiler: 42 6871L , V14 42 DRD TM120 Control , 42FA5100 T-CON BOARD VESTEL 42FA5100. T-Con kodunu, panel etiketini ve flex bağlantılarını fotoğrafla karşılaştırın.';
UPDATE products SET description = '17MB180E Vestel 65U9600 anakart üzerinde VESTEL 17MB180E baskısı var. Ürün kaydındaki ek numara 10133008.
Fotoğrafta kartın sol orta bölümünde siyah kanatlı bir soğutucu görülüyor. Kodun sonundaki E harfini ve panel etiketini kontrol edin.', updated_at = CURRENT_TIMESTAMP
WHERE id = 32 AND BINARY image_path = 'storage/uploads/products/47a9e0642ad60d6a41527d1d.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '17MB180E')
  AND BINARY TRIM(name) = '17MB180E, 65U9600 ANAKART, 17MB180E, 10133008 3800_,'
  AND BINARY TRIM(description) = '17MB180E kodlu Vestel ana kart ilanı. İlan adındaki diğer bilgiler: 65U9600 ANAKART, 17MB180E, 10133008 3800_. Kart etiketindeki tam kodu ve soket yerleşimini fotoğrafla karşılaştırın.';
UPDATE products SET description = '17IPS72 Vestel 65U9500 besleme kartının ürün kaydında 23626489 numarası yer alıyor. Sağ altta üst üste iki halka bobin var.
Fotoğrafta sol ortadaki büyük sarı trafoyu ve güç soketlerinin konumlarını kendi kartınızla karşılaştırın.', updated_at = CURRENT_TIMESTAMP
WHERE id = 33 AND BINARY image_path = 'storage/uploads/products/4556972c8895ec47020c1934.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '17IPS72')
  AND BINARY TRIM(name) = '17IPS72 , 23626489 , VESTEL 65U9500 65” 4K SMART TV , POWER BOARD'
  AND BINARY TRIM(description) = '17IPS72 kodlu Vestel besleme kartı ilanı. İlan adındaki diğer bilgiler: 23626489 , VESTEL 65U9500 65” 4K SMART TV , POWER BOARD. Besleme kartının tam kodunu ve bağlantı noktalarını fotoğrafla karşılaştırın.';
UPDATE products SET description = '17IPS12 Vestel 50FD7300 besleme kartı. Ürün kaydında 23321119 ve VES490UNDS-2D-N13 referansları geçiyor.
Fotoğrafta VESTEL 17IPS12 baskısı sağ üstte görülüyor. 48FD7300 için de arama yapıyorsanız siparişten önce kart barkodunu ve panel etiketini teyit edin.', updated_at = CURRENT_TIMESTAMP
WHERE id = 34 AND BINARY image_path = 'storage/uploads/products/1a6af70aad007e7f88310cd5.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '17IPS12')
  AND BINARY TRIM(name) = '17IPS12, VESTEL 48FD7300 POWER BOARD , 17IPS12 , 23321119 , VES490UNDS-2D-N13, 50FD7300'
  AND BINARY TRIM(description) = '17IPS12 kodlu Vestel besleme kartı ilanı. İlan adındaki diğer bilgiler: VESTEL 48FD7300 POWER BOARD , 17IPS12 , 23321119 , VES490UNDS-2D-N13, 50FD7300. Besleme kartının tam kodunu ve bağlantı noktalarını fotoğrafla karşılaştırın.';
UPDATE products SET description = '17MB110S Vestel 50FD7300 anakartın beyaz barkod etiketinde 23493441 ve 28050866 numaraları okunuyor.
Kartın üzerindeki 17MB110S baskısıyla birlikte barkod numarasını ve panel etiketini karşılaştırın. Ürün kaydındaki diğer numara 10115761.', updated_at = CURRENT_TIMESTAMP
WHERE id = 35 AND BINARY image_path = 'storage/uploads/products/c08de17462fe514cac170d6f.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '17MB110S')
  AND BINARY TRIM(name) = '17MB110S, 50FD7300, VESTEL MAİN BOARD, 17MB110S, 10115761, 23493441, 28050866'
  AND BINARY TRIM(description) = '17MB110S kodlu Vestel ana kart ilanı. İlan adındaki diğer bilgiler: 50FD7300, VESTEL MAİN BOARD, 17MB110S, 10115761, 23493441, 28050866. Kart etiketindeki tam kodu ve soket yerleşimini fotoğrafla karşılaştırın.';
UPDATE products SET description = 'BN44-00523B Samsung UE55ES8000 besleme kartı. Ürün kaydındaki ek kod PD55B2Q_CDY. Sol kenarda üst üste iki beyaz soket var.
Fotoğraftaki iki uzun yatay soğutucunun ve güç soketlerinin konumunu kartınızla karşılaştırın. Parça kodunun sonundaki B harfini kontrol edin.', updated_at = CURRENT_TIMESTAMP
WHERE id = 37 AND BINARY image_path = 'storage/uploads/products/99b391827489644a6c29431a.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = 'BN44-00523B')
  AND BINARY TRIM(name) = 'BN44-00523B, UE55ES8000, SAMSUNG POWER KART, BN44-00523B, PD55B2Q_CDY'
  AND BINARY TRIM(description) = 'BN44-00523B kodlu Samsung besleme kartı ilanı. İlan adındaki diğer bilgiler: UE55ES8000, SAMSUNG POWER KART, BN44-00523B, PD55B2Q_CDY. Besleme kartının tam kodunu ve bağlantı noktalarını fotoğrafla karşılaştırın.';
UPDATE products SET description = '6632L-0520A Vestel 42PF7014 inverter kartında solda LC420WU ve 6632L-0520A, sağda PNEL-T805A Rev-0.6 baskıları görülüyor.
İki kenardaki baskıları, revizyonu ve panel etiketini karşılaştırarak kartı ayırt edebilirsiniz.', updated_at = CURRENT_TIMESTAMP
WHERE id = 39 AND BINARY image_path = 'storage/uploads/products/7b8872b59a2df1e9d877f82e.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '6632L-0520A')
  AND BINARY TRIM(name) = '6632L-0520A, PNEL-T805A, REV-0.6, Vestel 42PF7014, Inverter Board, LC420WU'
  AND BINARY TRIM(description) = '6632L-0520A kodlu Vestel inverter kartı ilanı. İlan adındaki diğer bilgiler: PNEL-T805A, REV-0.6, Vestel 42PF7014, Inverter Board, LC420WU. İnverter kartının tam kodunu ve bağlantı noktalarını fotoğrafla karşılaştırın.';
UPDATE products SET description = '17PW26-4 Vestel 42PF7014 besleme kartının fotoğrafında 20453122 numarası ve 17PW26-4 V.1 baskısı okunuyor.
Kendi güç kartınızın etiketindeki sekiz haneli numarayı karşılaştırın. Baskı sürümünü ve soketlerin konumunu da kontrol edin.', updated_at = CURRENT_TIMESTAMP
WHERE id = 40 AND BINARY image_path = 'storage/uploads/products/be0cfd3aa2e65295ed4640db.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '17PW26-4')
  AND BINARY TRIM(name) = '17PW26-4 , 20453122 , VESTEL 42PF7014, POWER KART'
  AND BINARY TRIM(description) = '17PW26-4 parça kodlu Vestel 42PF7014 Power Board (güç kartı). İlan başlığında 20453122 kodu da yer alır. Ürün fotoğrafını, güncel fiyatını ve stok durumunu bu sayfada inceleyin.';
UPDATE products SET description = 'SSI320_4UG01 REV:1.0 Sony KDL-32BX300 inverter kartının fotoğrafında SAMSUNG baskısı ve sağ kenarda dört mavi çıkıntı görülüyor.
Ürün kaydındaki LTY320AP04, LTF320AP05 ve LTA320AP21 kodlarını panel etiketiyle karşılaştırın. Baskıdaki sürümü ve bağlantı noktalarını da kontrol edin.', updated_at = CURRENT_TIMESTAMP
WHERE id = 41 AND BINARY image_path = 'storage/uploads/products/7dd88e8fe587314cf35046d6.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = 'SSI320_4UG01 REV:1.0')
  AND BINARY TRIM(name) = 'SSI320_4UG01 REV:1.0 , LTY320AP04 , LTF320AP05 , LTA320AP21 , KDL-32BX300 , SONY , Inverter Board'
  AND BINARY TRIM(description) = 'SSI320_4UG01 REV:1.0 kodlu Sony inverter kartı ilanı. İlan adındaki diğer bilgiler: LTY320AP04 , LTF320AP05 , LTA320AP21 , KDL-32BX300 , SONY , Inverter Board. İnverter kartının tam kodunu ve bağlantı noktalarını fotoğrafla karşılaştırın.';
UPDATE products SET description = 'PSC10308D M Sony KDL-32EX403 ve KDL-32BX300 besleme kartı kaydında 147420811 ve G2LSD kodları geçiyor. Kartta 3L314W ve Sanken yazıyor.
Fotoğrafın alt bölümünde karşılıklı iki uzun beyaz soket görülüyor. Soket yönünü ve kartın tam baskı kodunu kendi parçanızla karşılaştırın.', updated_at = CURRENT_TIMESTAMP
WHERE id = 42 AND BINARY image_path = 'storage/uploads/products/7dc878b794f46f8a09955fa0.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = 'PSC10308D M')
  AND BINARY TRIM(name) = 'PSC10308D M , 147420811 , G2LSD 3L314W , SONY , KDL-32EX403 , KDL-32BX300 , Power Board , Besleme Kartı , PSU'
  AND BINARY TRIM(description) = 'PSC10308D M kodlu Sony besleme kartı ilanı. İlan adındaki diğer bilgiler: 147420811 , G2LSD 3L314W , SONY , KDL-32EX403 , KDL-32BX300 , Power Board , Besleme Kartı , PSU. Besleme kartının tam kodunu ve bağlantı noktalarını fotoğrafla karşılaştırın.';
UPDATE products SET description = '1-881-019-13 Sony KDL-32BX300 anakartın ürün kaydında A-1738-304-C numarası geçiyor. Fotoğrafta iki SCART ve üç HDMI girişi görülüyor.
Kart köşesindeki baskının 13 ile bittiğini kontrol edin. VGA ve USB girişlerinin yerini kendi kartınızla karşılaştırın.', updated_at = CURRENT_TIMESTAMP
WHERE id = 43 AND BINARY image_path = 'storage/uploads/products/70104cb27e6df8f121654b2a.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '1-881-019-13')
  AND BINARY TRIM(name) = '1-881-019-13, A-1738-304-C, Sony KDL-32BX300, Main Board'
  AND BINARY TRIM(description) = '1-881-019-13 kodlu Sony ana kart ilanı. İlan adındaki diğer bilgiler: A-1738-304-C, Sony KDL-32BX300, Main Board. Kart etiketindeki tam kodu ve soket yerleşimini fotoğrafla karşılaştırın.';
UPDATE products SET description = '1-880-417-11 Sony KDL-32BX300 tuş takımında yedi yuvarlak tuş tek sıra hâlinde dizili. Ürün kaydındaki ek kod 1-731-166-11.
Fotoğraftaki beyaz soket CH− ile CH+ tuşları arasında. Soketin yerini ve montaj noktalarını kendi parçanızla karşılaştırın.', updated_at = CURRENT_TIMESTAMP
WHERE id = 44 AND BINARY image_path = 'storage/uploads/products/ff755631434ef0ca7835886e.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = '1-880-417-11')
  AND BINARY TRIM(name) = '1-880-417-11, 1-731-166-11, KDL-32BX300 ,MODEL TUŞ TAKIMI'
  AND BINARY TRIM(description) = '1-880-417-11 kodlu Sony tuş takımı ilanı. İlan adındaki diğer bilgiler: 1-731-166-11, KDL-32BX300 ,MODEL TUŞ TAKIMI. Tuş kartının tam kodunu ve soket düzenini fotoğrafla karşılaştırın.';
UPDATE products SET description = 'TP.MS3463S.PB801 AWOX AWX3282 anakartta kod baskısı gümüş renkli soğutucunun altında. Sağ kenarda iki HDMI soketi var.
Ürün kaydında VVH32H147G022LTY, KM032DLDRH0095 ve CV315PW055 kodları da yer alıyor. Panel etiketi ve PB801 son ekini kontrol edin.', updated_at = CURRENT_TIMESTAMP
WHERE id = 45 AND BINARY image_path = 'storage/uploads/products/2b0657e1557be0cfbccf4ea5.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = 'TP.MS3463S.PB801')
  AND BINARY TRIM(name) = 'TP.MS3463S.PB801, Awox AWX3282 Main Board , TP.MS3463S.PB801 , VVH32H147G022LTY , KM032DLDRH0095 , CV315PW055'
  AND BINARY TRIM(description) = 'TP.MS3463S.PB801 kodlu AWOX ana kart ilanı. İlan adındaki diğer bilgiler: Awox AWX3282 Main Board , TP.MS3463S.PB801 , VVH32H147G022LTY , KM032DLDRH0095 , CV315PW055. Kart etiketindeki tam kodu ve soket yerleşimini fotoğrafla karşılaştırın.';
UPDATE products SET description = 'Z02190R-5 Grundig anakartın üst bölümünde parça kodu, sol altta Ethernet soketinin üzerinde GRUNDIG baskısı var.
Ürün kaydında 49CLX7820BP, Beko B49L 8860 5S ve LC490EGY-SKM3 geçiyor. Kendi kartınızın etiketini ve panel kodunu sipariş öncesi doğrulayın.', updated_at = CURRENT_TIMESTAMP
WHERE id = 46 AND BINARY image_path = 'storage/uploads/products/f8fd928f93c636f3ed5b0455.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = 'Z02190R-5')
  AND BINARY TRIM(name) = 'Z02190R-5 , SLAAJZ, Beko B49L 8860 5S, Main Board, Ana Kart, LC490EGY-SKM3 , GRUNDİG'
  AND BINARY TRIM(description) = 'Z02190R-5 kodlu Grundig ana kart ilanı. İlan adındaki diğer bilgiler: SLAAJZ, Beko B49L 8860 5S, Main Board, Ana Kart, LC490EGY-SKM3 , GRUNDİG. Kart etiketindeki tam kodu ve soket yerleşimini fotoğrafla karşılaştırın.';
UPDATE products SET description = 'DNUR-A60 Arçelik Wi-Fi modülünün beyaz etiketinde WNC parça numarası DNUR-A60 ve Arçelik parça numarası ZZX920R görülüyor.
Kayıtta 48DHUR01.0GB ve AL55L 8960 5B bilgileri de yer alıyor. Modül etiketindeki iki kodu ve soket tipini karşılaştırın.', name = 'DNUR-A60, ZZX920R, 48DHUR01.0GB, AL55L 8960 5B Wi-Fi Kartı', updated_at = CURRENT_TIMESTAMP
WHERE id = 47 AND BINARY image_path = 'storage/uploads/products/1d76b077f11b7c6b2936e1a1.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = 'DNUR-A60')
  AND BINARY TRIM(name) = 'DNUR-A60 , 48DHUR01.0GB , AL55L 8960 5B Wi-Fi Kartı'
  AND BINARY TRIM(description) = 'DNUR-A60 kodlu Arçelik Wi-Fi kartı ilanı. İlan adındaki diğer bilgiler: 48DHUR01.0GB , AL55L 8960 5B Wi-Fi Kartı. Modül üzerindeki parça kodunu ve bağlantı tipini fotoğrafla karşılaştırın.';
UPDATE products SET description = 'AP-P125AM Grundig 49CLX7820BP besleme kartının sağ üst kenarında 2955046703 numarası, sağ altta DELTA logosu görülüyor.
APP125AM olarak da kayıtlı bu kart için ZWK910R ve 49VLX 7810BP referansları geçiyor. Etiketi ve güç soketlerini karşılaştırın.', updated_at = CURRENT_TIMESTAMP
WHERE id = 48 AND BINARY image_path = 'storage/uploads/products/8e53fbf8bbb0e8111738d602.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = 'APP125AM')
  AND BINARY TRIM(name) = 'APP125AM, AP-P125AM, 2955046703, ZWK910R, Grundig 49VLX 7810BP, Power Board, Besleme, 49CLX7820BP'
  AND BINARY TRIM(description) = 'APP125AM kodlu Grundig besleme kartı ilanı. İlan adındaki diğer bilgiler: AP-P125AM, 2955046703, ZWK910R, Grundig 49VLX 7810BP, Power Board, Besleme, 49CLX7820BP. Besleme kartının tam kodunu ve bağlantı noktalarını fotoğrafla karşılaştırın.';
UPDATE products SET description = 'DPS-139DP Arçelik A40-LB-5333 besleme kartının sol kenarında üst üste iki beyaz soket var. Ürün kaydında XTT910R ve 2950293804 geçiyor.
DPS139DP için kayıttaki diğer referanslar 139DP A, LTA400HM23 ve LTA400HN23. Beko B40-LB-4320 veya B40-LB-5333 için kartı panel etiketiyle birlikte teyit edin.', updated_at = CURRENT_TIMESTAMP
WHERE id = 50 AND BINARY image_path = 'storage/uploads/products/e4fef0be0416680a9f94a3e1.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = 'DPS139DP')
  AND BINARY TRIM(name) = 'DPS139DP, DPS-139DP , 139DP A , 2950293804 , XTT910R , BEKO , B40-LB-4320 , B40-LB-5333 , A40-LB-5333 , LTA400HM23 , LTA400HN23 , Power Board , Besleme Kartı , PSU , ARÇELİK , A40-LB-5333'
  AND BINARY TRIM(description) = 'DPS139DP kodlu Arçelik besleme kartı ilanı. İlan adındaki diğer bilgiler: DPS-139DP , 139DP A , 2950293804 , XTT910R , BEKO , B40-LB-4320 , B40-LB-5333 , A40-LB-5333 , LTA400HM23 , LTA400HN23 , Power Board , Besleme Kartı , PSU , ARÇELİK , A40-LB-5333. Besleme kartının tam kodunu ve bağlantı noktalarını fotoğrafla karşılaştırın.';
UPDATE products SET description = 'ELMT6886-FG95 ONVO OV50F900 anakart L biçiminde. Fotoğrafta iki siyah kanatlı soğutucu ve sola uzanan siyah bir şerit kablo görülüyor.
Etiketteki FG95 son ekini, kartın şeklini ve bağlantı noktalarının konumunu karşılaştırın. Panel kodunuzu da kontrol edin.', updated_at = CURRENT_TIMESTAMP
WHERE id = 55 AND BINARY image_path = 'storage/uploads/products/b805f1e768a51329142c786c.webp'
  AND part_code_id IN (SELECT id FROM part_codes WHERE BINARY code = 'ELMT6886-FG95')
  AND BINARY TRIM(name) = 'ELMT6886-FG95 , ONVO OV50F900 MAİN BOARD'
  AND BINARY TRIM(description) = 'ELMT6886-FG95 kodlu ONVO ana kart ilanı. İlan adındaki diğer bilgiler: ONVO OV50F900 MAİN BOARD. Kart etiketindeki tam kodu ve soket yerleşimini fotoğrafla karşılaştırın.';
COMMIT;
SELECT id, LEFT(description, 55) AS preview FROM products WHERE id IN (1, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 32, 33, 34, 35, 37, 39, 40, 41, 42, 43, 44, 45, 46, 47, 48, 50, 55) ORDER BY id;
