<?php
// Kasa kategorileri
define('KASA_KATEGORI', [
    'SERVIS' => [
        'ad' => 'Teknik Servis',
        'tip' => 'GELIR'
    ],
    'SATIS' => [
        'ad' => 'Ürün Satışı',
        'tip' => 'GELIR'
    ],
    'VERESIYE' => [
        'ad' => 'Veresiye Tahsilat',
        'tip' => 'GELIR'
    ],
    'MANUEL' => [
        'ad' => 'Manuel İşlem',
        'tip' => 'HEPSI'
    ],
    'PRIM' => [
        'ad' => 'Personel Prim',
        'tip' => 'GIDER'
    ],
    'MAAS' => [
        'ad' => 'Personel Maaş',
        'tip' => 'GIDER'
    ],
    'YEMEK' => [
        'ad' => 'Yemek Gideri',
        'tip' => 'GIDER'
    ],
    'FATURA' => [
        'ad' => 'Faturalar',
        'tip' => 'GIDER'
    ],
    'MARKET' => [
        'ad' => 'Market Alışverişi',
        'tip' => 'GIDER'
    ],
    'TOPTANCI' => [
        'ad' => 'Toptancı Ödemesi',
        'tip' => 'GIDER'
    ],
    'KIRA' => [
        'ad' => 'Kira Ödemesi',
        'tip' => 'GIDER'
    ],
    'DIGER_GELIR' => [
        'ad' => 'Diğer Gelirler',
        'tip' => 'GELIR'
    ],
    'DIGER_GIDER' => [
        'ad' => 'Diğer Giderler',
        'tip' => 'GIDER'
    ]
]);

// Kasa referans tipleri
define('KASA_REFERANS', [
    'SERVIS' => 'Servis Kaydı',
    'SATIS' => 'Satış',
    'VERESIYE' => 'Veresiye',
    'PERSONEL_MAAS' => 'Personel Maaş',
    'PRIM' => 'Personel Prim',
    'MANUEL' => 'Manuel İşlem',
    'DIGER' => 'Diğer'
]);
?> 