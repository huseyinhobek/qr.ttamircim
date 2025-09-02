<?php
function getTCMBDolarKuru() {
    $xml = simplexml_load_file('https://www.tcmb.gov.tr/kurlar/today.xml');
    if ($xml) {
        foreach ($xml->Currency as $currency) {
            if ((string) $currency['Kod'] === 'USD') {
                $dolar_satis = (float) $currency->BanknoteSelling;
                return $dolar_satis !== null ? number_format($dolar_satis, 2, '.', '') : false;
            }
        }
    }
    return false;
}
?>
