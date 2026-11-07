<?php

function str_to_MysqlDate(string $strDate): string
{
    $strDate = trim($strDate);

    if ($strDate !== '') {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $strDate) === 1) {
            return $strDate;
        }

        $date = explode('/', $strDate);
        if (count($date) === 3) {
            return $date[2] . '-' . $date[1] . '-' . $date[0];
        }
    }

    return '1900-01-01';
}

function str_to_MysqlDateTime(string $strDate, string $strTime = ''): string
{
    $mysqlDate = str_to_MysqlDate($strDate);
    
    // Validate and format time (HH:MM)
    $strTime = trim($strTime);
    if ($strTime === '') {
        $strTime = '00:00:00';
    } elseif (preg_match('/^\d{2}:\d{2}$/', $strTime) === 1) {
        $strTime = $strTime . ':00';
    } elseif (!preg_match('/^\d{2}:\d{2}:\d{2}$/', $strTime)) {
        $strTime = '00:00:00';
    }
    
    if ($mysqlDate === '1900-01-01') {
        return '1900-01-01 00:00:00';
    }
    
    return $mysqlDate . ' ' . $strTime;
}

function MysqlDate_to_str(?string $strDate): string
{
    if ($strDate === null || $strDate === '') {
        return '';
    }

    $date = explode('-', $strDate);
    if (count($date) !== 3) {
        return '';
    }

    return $date[2] . '/' . $date[1] . '/' . $date[0];
}

function radio_checked($rvalue, $dvalue): string
{
    return ((string) $rvalue === (string) $dvalue) ? 'checked' : '';
}

function combo_checked($rvalue, $dvalue): string
{
    return (strtoupper((string) $rvalue) === strtoupper((string) $dvalue)) ? 'selected' : '';
}

function checkbox_checked($value): string
{
    return ((int) $value > 0) ? 'checked' : '';
}

function Doc_Value($doc_id): string
{
    return 'Hello';
}

function number_to_word($number): string
{
    $no = round((float) $number);
    $point = round($number - $no, 2) * 100;
    $hundred = null;
    $digits_1 = strlen((string) $no);
    $i = 0;
    $str = [];
    $words = [
        '0' => '', '1' => 'one', '2' => 'two',
        '3' => 'three', '4' => 'four', '5' => 'five', '6' => 'six',
        '7' => 'seven', '8' => 'eight', '9' => 'nine',
        '10' => 'ten', '11' => 'eleven', '12' => 'twelve',
        '13' => 'thirteen', '14' => 'fourteen',
        '15' => 'fifteen', '16' => 'sixteen', '17' => 'seventeen',
        '18' => 'eighteen', '19' => 'nineteen', '20' => 'twenty',
        '30' => 'thirty', '40' => 'forty', '50' => 'fifty',
        '60' => 'sixty', '70' => 'seventy',
        '80' => 'eighty', '90' => 'ninety',
    ];
    $digits = ['', 'hundred', 'thousand', 'lakh', 'crore'];

    while ($i < $digits_1) {
        $divider = ($i == 2) ? 10 : 100;
        $number = floor($no % $divider);
        $no = floor($no / $divider);
        $i += ($divider == 10) ? 1 : 2;
        if ($number) {
            $counter = count($str);
            $plural = null;
            $hundred = ($counter == 1 && $str[0]) ? ' and ' : null;
            $str[] = ($number < 21)
                ? $words[$number] . ' ' . $digits[$counter] . $plural . ' ' . $hundred
                : $words[floor($number / 10) * 10]
                . ' ' . $words[$number % 10] . ' '
                . $digits[$counter] . $plural . ' ' . $hundred;
        } else {
            $str[] = null;
        }
    }

    $str = array_reverse($str);
    $result = implode('', $str);
    $points = ($point)
        ? '.' . $words[$point / 10] . ' ' . $words[$point = $point % 10]
        : '';

    return (string) ucwords($result) . ' Only' . $points;
}

function ExportExcel(string $table, string $filename): void
{
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="' . $filename . '_' . date('dMy') . '.xls"');
    header('Cache-Control: max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo $table;
}

function objectToArray($d)
{
    if (is_object($d)) {
        $d = get_object_vars($d);
    }

    if (is_array($d)) {
        return array_map(__FUNCTION__, $d);
    }

    return $d;
}

function compare_arrays(array $data1, array $data2): string
{
    $data_change = '';

    foreach ($data2 as $key => $value) {
        if (isset($data1[$key]) && strtoupper((string) $key) !== 'LOG') {
            if ($value != $data1[$key]) {
                $data_change .= 'Field :' . $key . ' Old Value:{' . $data1[$key]
                    . '} => New Value:{' . $value . '}' . PHP_EOL;
            }
        }
    }

    return $data_change;
}

function cal_exp(string $exp)
{
    $string = $exp;
    $result = 'Not Valid';
    $pattern = '~^[0-9()+\-*\/.]+$~';
    if (preg_match($pattern, $string)) {
        $math_string = 'return (' . $string . ');';
        $result = floatval(@eval($math_string));
    }

    if (is_numeric($result)) {
        round($result, 2);
    }

    return $result;
}

if (! function_exists('hospital_setting_value')) {
    function hospital_setting_value(string $name, string $default = ''): string
    {
        static $settings = null;

        if ($settings === null) {
            $settings = [];

            try {
                $db = db_connect();
                if ($db && method_exists($db, 'tableExists') && $db->tableExists('hospital_setting')) {
                    $fields = $db->getFieldNames('hospital_setting') ?? [];
                    $nameCol = in_array('s_name', $fields, true) ? 's_name' : (in_array('title', $fields, true) ? 'title' : '');
                    $valCol = in_array('s_value', $fields, true) ? 's_value' : (in_array('value', $fields, true) ? 'value' : '');

                    if ($nameCol !== '' && $valCol !== '') {
                        $rows = $db->table('hospital_setting')
                            ->select("{$nameCol}, {$valCol}")
                            ->get()
                            ->getResultArray();

                        foreach ($rows as $row) {
                            $key = trim((string) ($row[$nameCol] ?? ''));
                            if ($key === '') {
                                continue;
                            }

                            $settings[$key] = trim((string) ($row[$valCol] ?? ''));
                        }
                    }
                }
            } catch (\Throwable $e) {
                $settings = [];
            }
        }

        return array_key_exists($name, $settings) ? (string) $settings[$name] : $default;
    }
}

if (! function_exists('hms_footer_version')) {
    function hms_default_version_id(): string
    {
        return date('y') . '.' . str_pad((string) ((int) date('z') + 1), 3, '0', STR_PAD_LEFT);
    }
}

if (! function_exists('hms_footer_version')) {
    function hms_footer_version(string $default = ''): string
    {
        foreach (['HMS_UPDATE_ID', 'HMS_VERSION_NO', 'APP_VERSION_NO'] as $key) {
            $value = hospital_setting_value($key, '');
            if ($value !== '') {
                return $value;
            }
        }

        return $default !== '' ? $default : hms_default_version_id();
    }
}

// ============================================================================
// HMS Global Local Language (Hindi) Dictionary & Translation Helpers
// ============================================================================

if (! function_exists('hms_when_code_desc_map')) {
    /**
     * Canonical English display map for medicine timing / relation to food codes.
     *
     * @return array<string, string>
     */
    function hms_when_code_desc_map(): array
    {
        return [
            'BF'                    => 'BF (BEFORE FOOD)',
            'BEFORE FOOD'           => 'BF (BEFORE FOOD)',
            'BEFORE MEAL'           => 'BF (BEFORE FOOD)',
            'AC'                    => 'AC (BEFORE MEAL)',
            'AC (BEFORE MEAL)'      => 'AC (BEFORE MEAL)',
            'AF'                    => 'AF (AFTER FOOD)',
            'AFTER FOOD'            => 'AF (AFTER FOOD)',
            'AFTER MEAL'            => 'AF (AFTER FOOD)',
            'PC'                    => 'PC (AFTER MEAL)',
            'PC (AFTER MEAL)'       => 'PC (AFTER MEAL)',
            'WF'                    => 'WF (WITH FOOD)',
            'WITH FOOD'             => 'WF (WITH FOOD)',
            'WITH MEAL'             => 'WF (WITH FOOD)',
            'ES'                    => 'ES (EMPTY STOMACH)',
            'EMPTY STOMACH'         => 'ES (EMPTY STOMACH)',
            'MORNING EMPTY STOMACH' => 'ES (EMPTY STOMACH)',
            'BB'                    => 'BB (BEFORE BREAKFAST)',
            'BBF'                   => 'BBF (BEFORE BREAKFAST)',
            'BEFORE BREAKFAST'      => 'BB (BEFORE BREAKFAST)',
            'AB'                    => 'AB (AFTER BREAKFAST)',
            'ABF'                   => 'ABF (AFTER BREAKFAST)',
            'AFTER BREAKFAST'       => 'AB (AFTER BREAKFAST)',
            'BL'                    => 'BL (BEFORE LUNCH)',
            'BEFORE LUNCH'          => 'BL (BEFORE LUNCH)',
            'AL'                    => 'AL (AFTER LUNCH)',
            'AFTER LUNCH'           => 'AL (AFTER LUNCH)',
            'BD'                    => 'BD (BEFORE DINNER)',
            'BEFORE DINNER'         => 'BD (BEFORE DINNER)',
            'AD'                    => 'AD (AFTER DINNER)',
            'AFTER DINNER'          => 'AD (AFTER DINNER)',
            'BT'                    => 'BT (BED TIME)',
            'BED TIME'              => 'BT (BED TIME)',
            'BEDTIME'               => 'BT (BED TIME)',
            'AT BED TIME'           => 'BT (BED TIME)',
            'AT BEDTIME'            => 'BT (BED TIME)',
            'AT SLEEP'              => 'BT (AT SLEEP)',
            'WT'                    => 'WT (WITH TEA)',
            'WITH TEA'              => 'WT (WITH TEA)',
            'BBATH'                 => 'BBATH (BEFORE BATH)',
            'BEFORE BATH'           => 'BBATH (BEFORE BATH)',
            'ABATH'                 => 'ABATH (AFTER BATH)',
            'AFTER BATH'            => 'ABATH (AFTER BATH)',
            'BS'                    => 'BS (BEFORE SUN)',
            'BEFORE SUN'            => 'BS (BEFORE SUN)',
            'AS'                    => 'AS (AFTER SUN)',
            'AFTER SUN'             => 'AS (AFTER SUN)',
        ];
    }
}

if (! function_exists('hms_normalize_when_label')) {
    function hms_normalize_when_label(string $when): string
    {
        $trimmed = trim($when);
        if ($trimmed === '') {
            return '';
        }
        $map = hms_when_code_desc_map();
        $upper = strtoupper((string) preg_replace('/\s+/', ' ', $trimmed));

        return $map[$upper] ?? $trimmed;
    }
}

if (! function_exists('hms_when_local_map')) {
    /**
     * Hindi map for relation-to-food / timing (When).
     *
     * @return array<string, string>
     */
    function hms_when_local_map(): array
    {
        return [
            'BF'                        => 'भोजन से पहले',
            'BEFORE FOOD'               => 'भोजन से पहले',
            'BF (BEFORE FOOD)'          => 'भोजन से पहले',
            'AC'                        => 'भोजन से पहले',
            'BEFORE MEAL'               => 'भोजन से पहले',
            'AC (BEFORE MEAL)'          => 'भोजन से पहले',
            'AF'                        => 'भोजन के बाद',
            'AFTER FOOD'                => 'भोजन के बाद',
            'AF (AFTER FOOD)'           => 'भोजन के बाद',
            'PC'                        => 'भोजन के बाद',
            'AFTER MEAL'                => 'भोजन के बाद',
            'PC (AFTER MEAL)'           => 'भोजन के बाद',
            'WF'                        => 'भोजन के साथ',
            'WITH FOOD'                 => 'भोजन के साथ',
            'WITH MEAL'                 => 'भोजन के साथ',
            'WF (WITH FOOD)'            => 'भोजन के साथ',
            'ES'                        => 'सुबह खाली पेट',
            'EMPTY STOMACH'             => 'सुबह खाली पेट',
            'MORNING EMPTY STOMACH'     => 'सुबह खाली पेट',
            'ES (EMPTY STOMACH)'        => 'सुबह खाली पेट',
            'BB'                        => 'नाश्ते से पहले',
            'BBF'                       => 'नाश्ते से पहले',
            'BEFORE BREAKFAST'          => 'नाश्ते से पहले',
            'BB (BEFORE BREAKFAST)'     => 'नाश्ते से पहले',
            'BBF (BEFORE BREAKFAST)'    => 'नाश्ते से पहले',
            'AB'                        => 'नाश्ते के बाद',
            'ABF'                       => 'नाश्ते के बाद',
            'AFTER BREAKFAST'           => 'नाश्ते के बाद',
            'AB (AFTER BREAKFAST)'      => 'नाश्ते के बाद',
            'ABF (AFTER BREAKFAST)'     => 'नाश्ते के बाद',
            'BL'                        => 'दोपहर के भोजन से पहले',
            'BEFORE LUNCH'              => 'दोपहर के भोजन से पहले',
            'BL (BEFORE LUNCH)'         => 'दोपहर के भोजन से पहले',
            'AL'                        => 'दोपहर के भोजन के बाद',
            'AFTER LUNCH'               => 'दोपहर के भोजन के बाद',
            'AL (AFTER LUNCH)'          => 'दोपहर के भोजन के बाद',
            'BD'                        => 'रात के भोजन से पहले',
            'BEFORE DINNER'             => 'रात के भोजन से पहले',
            'BD (BEFORE DINNER)'        => 'रात के भोजन से पहले',
            'AD'                        => 'रात के भोजन के बाद',
            'AFTER DINNER'              => 'रात के भोजन के बाद',
            'AD (AFTER DINNER)'         => 'रात के भोजन के बाद',
            'BT'                        => 'रात को सोते समय',
            'BED TIME'                  => 'रात को सोते समय',
            'BEDTIME'                   => 'रात को सोते समय',
            'AT BED TIME'               => 'रात को सोते समय',
            'AT BEDTIME'                => 'रात को सोते समय',
            'AT SLEEP'                  => 'रात को सोते समय',
            'BT (BED TIME)'             => 'रात को सोते समय',
            'BT (AT SLEEP)'             => 'रात को सोते समय',
            'WT'                        => 'चाय के साथ',
            'WITH TEA'                  => 'चाय के साथ',
            'WT (WITH TEA)'             => 'चाय के साथ',
            'BBATH'                     => 'स्नान से पहले',
            'BEFORE BATH'               => 'स्नान से पहले',
            'BBATH (BEFORE BATH)'       => 'स्नान से पहले',
            'ABATH'                     => 'स्नान के बाद',
            'AFTER BATH'                => 'स्नान के बाद',
            'ABATH (AFTER BATH)'        => 'स्नान के बाद',
            'BS'                        => 'धूप में जाने से पहले',
            'BEFORE SUN'                => 'धूप में जाने से पहले',
            'BS (BEFORE SUN)'           => 'धूप में जाने से पहले',
            'AS'                        => 'दोपहर के बाद',
            'AFTER SUN'                 => 'दोपहर के बाद',
            'AS (AFTER SUN)'            => 'दोपहर के बाद',
            'ONCE A DAY'                => 'दिन में एक बार',
            'ONCE A WEEK'               => 'सप्ताह में एक बार',
            'ONCE A FIFTEN DAY'         => 'पन्द्रह दिन में एक बार',
            'ONCE A FIFTEEN DAY'        => 'पन्द्रह दिन में एक बार',
            'ONLY NOW'                  => 'केवल अभी',
            'SOS'                       => 'आपात स्थिति में',
            'MORNING 8 UNIT--- EVENING 5 UNIT' => 'सुबह 8 यूनिट - शाम 5 यूनिट',
        ];
    }
}

if (! function_exists('hms_freq_local_map')) {
    /**
     * Hindi map for medicine frequency / schedule.
     *
     * @return array<string, string>
     */
    function hms_freq_local_map(): array
    {
        return [
            'OD'                        => 'दिन में एक बार (OD)',
            'OD (ONCE DAILY)'           => 'दिन में एक बार (OD)',
            'OD (ONE TIME A DAY)'       => 'दिन में एक बार (OD)',
            'ONCE DAILY'                => 'दिन में एक बार',
            'ONCE A DAY'                => 'दिन में एक बार',
            'ONE TIME A DAY'            => 'दिन में एक बार',
            'BD'                        => 'दिन में दो बार (BD)',
            'BD (TWICE DAILY)'          => 'दिन में दो बार (BD)',
            'BID'                       => 'दिन में दो बार (BID)',
            'BID (TWO TIME A DAY)'      => 'दिन में दो बार (BID)',
            'BID (TWICE DAILY)'         => 'दिन में दो बार (BID)',
            'TWICE DAILY'               => 'दिन में दो बार',
            'TWICE A DAY'               => 'दिन में दो बार',
            'TWO TIMES A DAY'           => 'दिन में दो बार',
            'TWO TIME A DAY'            => 'दिन में दो बार',
            'TDS'                       => 'दिन में तीन बार (TDS)',
            'TDS (THRICE DAILY)'        => 'दिन में तीन बार (TDS)',
            'TID'                       => 'दिन में तीन बार (TID)',
            'TID (THREE TIME A DAY)'    => 'दिन में तीन बार (TID)',
            'TID (THRICE DAILY)'        => 'दिन में तीन बार (TID)',
            'THRICE DAILY'              => 'दिन में तीन बार',
            'THRICE A DAY'              => 'दिन में तीन बार',
            'THREE TIMES A DAY'         => 'दिन में तीन बार',
            'THREE TIME A DAY'          => 'दिन में तीन बार',
            'QID'                       => 'दिन में चार बार (QID)',
            'QID (FOUR TIMES DAILY)'    => 'दिन में चार बार (QID)',
            'QID (FOUR TIME A DAY)'     => 'दिन में चार बार (QID)',
            'FOUR TIMES DAILY'          => 'दिन में चार बार',
            'FOUR TIMES A DAY'          => 'दिन में चार बार',
            'FOUR TIME A DAY'           => 'दिन में चार बार',
            'HS'                        => 'रात को सोते समय (HS)',
            'HS (AT BEDTIME)'           => 'रात को सोते समय (HS)',
            'HS (BEFORE SLEEP)'         => 'रात को सोते समय (HS)',
            'HS (AFTER DINNER)'         => 'रात को भोजन के बाद (HS)',
            'AT BEDTIME'                => 'रात को सोते समय',
            'AT BEDTIME / NIGHT'        => 'रात को सोते समय',
            'SOS'                       => 'ज़रूरत पड़ने पर (SOS)',
            'SOS (AS NEEDED)'           => 'ज़रूरत पड़ने पर (SOS)',
            'SOS (AS WHEN REQUIRED)'    => 'ज़रूरत पड़ने पर (SOS)',
            'PRN'                       => 'ज़रूरत के मुताबिक (PRN)',
            'PRN (AS PER NEED)'         => 'ज़रूरत के मुताबिक (PRN)',
            'AS NEEDED'                 => 'ज़रूरत पड़ने पर',
            'AS REQUIRED'               => 'ज़रूरत पड़ने पर',
            'WHEN REQUIRED'             => 'ज़रूरत पड़ने पर',
            'STAT'                      => 'तुरंत एक बार (STAT)',
            'IMMEDIATELY'               => 'तुरंत एक बार',
            'Q4H'                       => 'हर 4 घंटे में (Q4H)',
            'Q4H (EVERY FOUR HOUR)'     => 'हर 4 घंटे में (Q4H)',
            'EVERY 4 HOURS'             => 'हर 4 घंटे में',
            'Q6H'                       => 'हर 6 घंटे में (Q6H)',
            'EVERY 6 HOURS'             => 'हर 6 घंटे में',
            'Q8H'                       => 'हर 8 घंटे में (Q8H)',
            'EVERY 8 HOURS'             => 'हर 8 घंटे में',
            'Q12H'                      => 'हर 12 घंटे में (Q12H)',
            'EVERY 12 HOURS'            => 'हर 12 घंटे में',
            'QH'                        => 'हर घंटे',
            'QH (EVERY HOUR)'           => 'हर घंटे',
            'EVERY HOUR'                => 'हर घंटे',
            'Q (EVERY)'                 => 'प्रत्येक',
            'QD'                        => 'प्रतिदिन',
            'QD (EVERDAY)'              => 'प्रतिदिन',
            'QD (EVERYDAY)'             => 'प्रतिदिन',
            'DAILY'                     => 'प्रतिदिन',
            'EVERYDAY'                  => 'प्रतिदिन',
            'EVERY DAY'                 => 'प्रतिदिन',
            'ALT DAY'                   => 'एक दिन छोड़कर',
            'ALTERNATE DAY'             => 'एक दिन छोड़कर',
            'ALTERNATE DAYS'            => 'एक दिन छोड़कर',
            'QOD'                       => 'हर एक दिन छोड़कर',
            'QOD (ALTERNATE DAY)'       => 'हर एक दिन छोड़कर',
            'WEEKLY'                    => 'हफ़्ते में एक बार',
            'ONCE A WEEK'               => 'हफ़्ते में एक बार',
            'TW'                        => 'हफ़्ते में दो बार',
            'TW (TWO TIME A WEEK)'      => 'हफ़्ते में दो बार',
            'WEEKLY TWICE'              => 'हफ़्ते में दो बार',
            'TWICE A WEEK'              => 'हफ़्ते में दो बार',
            'WEEKLY THRICE'             => 'हफ़्ते में तीन बार',
            'THRICE A WEEK'             => 'हफ़्ते में तीन बार',
            'FORT NIGHT'                => '15 दिन में एक बार',
            'FORTNIGHT'                 => '15 दिन में एक बार',
            'ONCE A FIFTEN DAY'         => '15 दिन में एक बार',
            'ONCE A FIFTEEN DAY'        => '15 दिन में एक बार',
            'MONTHLY'                   => 'महीने में एक बार',
            'ONCE A MONTH'              => 'महीने में एक बार',
            'CONTINUOUS INFUSION'       => 'लगातार ड्रिप (Continuous Infusion)',
            'ONLY NOW'                  => 'केवल अभी',
            'QAM'                       => 'हर सुबह',
            'QAM (EVERY MORNING)'       => 'हर सुबह',
            'EVERY MORNING'             => 'हर सुबह',
            'QPM'                       => 'हर रात',
            'QPM (EVERY NIGHT)'         => 'हर रात',
            'EVERY NIGHT'               => 'हर रात',
            'MON'                       => 'सोमवार',
            'TUE'                       => 'मंगलवार',
            'WED'                       => 'बुधवार',
            'THU'                       => 'गुरुवार',
            'FRI'                       => 'शुक्रवार',
            'SAT'                       => 'शनिवार',
            'SUN'                       => 'रविवार',
        ];
    }
}

if (! function_exists('hms_dose_local_map')) {
    /**
     * Hindi map for standard medicine dosage / strength / application presets across HMS.
     *
     * @return array<string, string>
     */
    function hms_dose_local_map(): array
    {
        return [
            // Topical / Application
            'APPLY THINLY'                  => 'पतली परत लगाएं',
            'APPLY GENEROUSLY'              => 'अच्छी तरह लगाएं',
            'APPLY LOCALLY'                 => 'प्रभावित स्थान पर लगाएं',
            'APPLY LOCALLY TWICE DAILY'     => 'दिन में दो बार लगाएं',
            '1 APPLICATION'                 => '1 बार लगाएं',
            '2 APPLICATIONS'                => '2 बार लगाएं',
            '1 FINGERTIP UNIT (FTU)'        => '1 उंगली के पोर के बराबर (1 FTU)',
            '1 FTU'                         => '1 उंगली के पोर के बराबर (1 FTU)',
            'FEW DROPS'                     => 'कुछ बूंदें',
            '1 PATCH'                       => '1 पैच',
            '2 PATCHES'                     => '2 पैच',

            // Tablet / Capsule
            '1 TAB'                         => '1 गोली',
            '1 TABLET'                      => '1 गोली',
            '1/2 TAB'                       => 'आधी गोली (1/2)',
            '0.5 TAB'                       => 'आधी गोली (1/2)',
            'HALF TAB'                      => 'आधी गोली (1/2)',
            '1/4 TAB'                       => 'चौथाई गोली (1/4)',
            '0.25 TAB'                      => 'चौथाई गोली (1/4)',
            '1.5 TAB'                       => 'डेढ़ गोली (1.5)',
            '1 1/2 TAB'                     => 'डेढ़ गोली (1.5)',
            '2 TAB'                         => '2 गोली',
            '2 TABLETS'                     => '2 गोली',
            '2.5 TAB'                       => 'ढाई गोली (2.5)',
            '2 1/2 TAB'                     => 'ढाई गोली (2.5)',
            '3 TAB'                         => '3 गोली',
            '4 TAB'                         => '4 गोली',
            '1 CAP'                         => '1 कैप्सूल',
            '1 CAPSULE'                     => '1 कैप्सूल',
            '1/2 CAP'                       => 'आधा कैप्सूल (1/2)',
            '2 CAP'                         => '2 कैप्सूल',
            '2 CAPSULES'                    => '2 कैप्सूल',

            // Syrup / Liquid
            '5 ML (1 TSP)'                  => '5 ml (1 छोटा चम्मच)',
            '1 TSP (5 ML)'                  => '1 छोटा चम्मच (5 ml)',
            '10 ML (2 TSP)'                 => '10 ml (2 छोटे चम्मच)',
            '2 TSP (10 ML)'                 => '2 छोटे चम्मच (10 ml)',
            '2.5 ML (1/2 TSP)'              => '2.5 ml (आधा छोटा चम्मच)',
            '1/2 TSP (2.5 ML)'              => 'आधा छोटा चम्मच (2.5 ml)',
            '1.25 ML (1/4 TSP)'             => '1.25 ml (चौथाई छोटा चम्मच)',
            '1/4 TSP (1.25 ML)'             => 'चौथाई छोटा चम्मच (1.25 ml)',
            '7.5 ML (1.5 TSP)'              => '7.5 ml (डेढ़ छोटा चम्मच)',
            '1.5 TSP (7.5 ML)'              => 'डेढ़ छोटा चम्मच (7.5 ml)',
            '15 ML (1 TBSP)'                => '15 ml (1 बड़ा चम्मच)',
            '1 TBSP (15 ML)'                => '1 बड़ा चम्मच (15 ml)',
            '1 TSP'                         => '1 छोटा चम्मच',
            '2 TSP'                         => '2 छोटे चम्मच',
            '1/2 TSP'                       => 'आधा छोटा चम्मच',
            '1 TBSP'                        => '1 बड़ा चम्मच',
            '2 TBSP'                        => '2 बड़े चम्मच',
            '10 ML WITH WARM WATER'         => '10 ml गुनगुने पानी के साथ',
            '15 ML WITH EQUAL PARTS WATER'  => '15 ml बराबर पानी के साथ',
            '10 ML IN HALF CUP WARM WATER'  => '10 ml आधे कप गुनगुने पानी में',

            // Drops / Inhaler / Respules / Spray
            '1 DROP'                        => '1 बूंद',
            '2 DROPS'                       => '2 बूंदें',
            '3 DROPS'                       => '3 बूंदें',
            '4 DROPS'                       => '4 बूंदें',
            '5 DROPS'                       => '5 बूंदें',
            '1-2 DROPS'                     => '1-2 बूंदें',
            '2-3 DROPS'                     => '2-3 बूंदें',
            '3-4 DROPS'                     => '3-4 बूंदें',
            '4-5 DROPS'                     => '4-5 बूंदें',
            '1 PUFF'                        => '1 पफ (कश)',
            '2 PUFFS'                       => '2 पफ (कश)',
            '1-2 PUFFS'                     => '1-2 पफ (कश)',
            '3 PUFFS'                       => '3 पफ (कश)',
            '1 RESPULE'                     => '1 रेस्प्यूल',
            '1/2 RESPULE'                   => 'आधा रेस्प्यूल (1/2)',
            '2 RESPULES'                    => '2 रेस्प्यूल',
            '1 RESPULE IN 2.5 ML SALINE'    => '1 रेस्प्यूल 2.5 ml सलाइन के साथ',
            '1 SPRAY EACH NOSTRIL'          => 'दोनों नाक में 1-1 स्प्रे',
            '2 SPRAYS EACH NOSTRIL'         => 'दोनों नाक में 2-2 स्प्रे',
            '1 SPRAY'                       => '1 स्प्रे',
            '2 SPRAYS'                      => '2 स्प्रे',

            // Sachet / Powder / Injection / Suppository
            '1 SACHET IN HALF GLASS WATER'  => '1 पाउच आधे गिलास पानी में',
            '1 SACHET'                      => '1 पाउच',
            '1/2 SACHET'                    => 'आधा पाउच (1/2)',
            '2 SACHETS'                     => '2 पाउच',
            '1 SCOOP'                       => '1 स्कूप (चम्मच)',
            '2 SCOOPS'                      => '2 स्कूप (चम्मच)',
            '1 AMP'                         => '1 एम्प्यूल',
            '2 AMP'                         => '2 एम्प्यूल',
            '1 VIAL'                        => '1 वायल',
            '2 VIAL'                        => '2 वायल',
            '1 SUPPOSITORY'                 => '1 सपोजिटरी',
            '1 PESSARY'                     => '1 पेसरी',
            '1 ENEMA'                       => '1 एनीमा',

            // Numeric schedule signs (opd_dose_shed_1)
            '1 - 0 - 0'                     => 'सुबह',
            '1 — 0 — 0'                     => 'सुबह',
            '0 - 0 - 1'                     => 'रात को',
            '0 — 0 — 1'                     => 'रात को',
            '1 - 0 - 1'                     => 'सुबह - शाम',
            '1 — 0 — 1'                     => 'सुबह - शाम',
            '1 - 1 - 1'                     => 'सुबह - दोपहर - शाम',
            '1 — 1 — 1'                     => 'सुबह - दोपहर - शाम',
            '1 - 1 - 0'                     => 'सुबह - दोपहर',
            '1 — 1 — 0'                     => 'सुबह - दोपहर',
            '0 - 1 - 0'                     => 'दोपहर',
            '0 — 1 — 0'                     => 'दोपहर',
            '0 - 1 - 1'                     => 'दोपहर - शाम',
            '0 — 1 — 1'                     => 'दोपहर - शाम',
        ];
    }
}

if (! function_exists('hms_where_local_map')) {
    /**
     * Hindi map for route of administration / site of application (Where).
     *
     * @return array<string, string>
     */
    function hms_where_local_map(): array
    {
        return [
            'ORAL'                              => 'मुँह द्वारा (Oral)',
            'ORAL (PO)'                         => 'मुँह द्वारा (Oral)',
            'SUBLINGUAL'                        => 'जीभ के नीचे (Sublingual)',
            'SUBLINGUAL (SL)'                   => 'जीभ के नीचे (Sublingual)',
            'BUCCAL'                            => 'गाल और मसूड़े के बीच (Buccal)',
            'INTRAVENOUS'                       => 'नस में (IV)',
            'INTRAVENOUS (IV)'                  => 'नस में (IV)',
            'IV'                                => 'नस में (IV)',
            'IV / INJ'                          => 'नस में (IV)',
            'INTRAMUSCULAR'                     => 'मांसपेशी में (IM)',
            'INTRAMUSCULAR (IM)'                => 'मांसपेशी में (IM)',
            'IM'                                => 'मांसपेशी में (IM)',
            'SUBCUTANEOUS'                      => 'त्वचा के नीचे (SC)',
            'SUBCUTANEOUS (SC)'                 => 'त्वचा के नीचे (SC)',
            'SC'                                => 'त्वचा के नीचे (SC)',
            'INTRADERMAL'                       => 'त्वचा में (ID)',
            'INTRADERMAL (ID)'                  => 'त्वचा में (ID)',
            'TOPICAL'                           => 'त्वचा की सतह पर (Topical)',
            'LOCAL APPLICATION'                 => 'प्रभावित स्थान पर लगाएं',
            'LOCALLY'                           => 'प्रभावित स्थान पर लगाएं',
            'EXTERNAL USE'                      => 'बाहरी उपयोग हेतु',
            'FOR EXTERNAL USE'                  => 'केवल बाहरी उपयोग हेतु',
            'TRANSDERMAL'                       => 'ट्रांसडर्मल पैच (Transdermal)',
            'INHALATION'                        => 'सांस द्वारा (Inhalation)',
            'INTRANASAL'                        => 'नाक के द्वारा (Intranasal)',
            'NASAL'                             => 'नाक के द्वारा (Intranasal)',
            'OPHTHALMIC'                        => 'आंख में (Ophthalmic)',
            'IN EYE'                            => 'आंख में',
            'BOTH EYES'                         => 'दोनों आंखों में',
            'AFFECTED EYE'                      => 'प्रभावित आंख में',
            'OTIC'                              => 'कान में (Otic)',
            'IN EAR'                            => 'कान में',
            'BOTH EARS'                         => 'दोनों कानों में',
            'AFFECTED EAR'                      => 'प्रभावित कान में',
            'RECTAL'                            => 'गुदा मार्ग द्वारा (Rectal)',
            'VAGINAL'                           => 'योनि मार्ग द्वारा (Vaginal)',
            'INTRATHECAL'                       => 'रीढ़ की हड्डी के द्रव में (Intrathecal)',
            'EPIDURAL'                          => 'एपिड्यूरल स्थान में (Epidural)',
            'ON SCALP'                          => 'खोपड़ी पर',
            'ON FACE'                           => 'चेहरे पर',
            'ON BURNS'                          => 'जले हुए जगह पर',
            'ON WOUNDS'                         => 'घावों पर',
            'ON WARTS'                          => 'मस्से पर',
            'ON PIMPLES'                        => 'पिंपल्स पर',
            'ON ACNE'                           => 'मुँहासे पर',
            'ON SCARS'                          => 'निशान पर',
            'ON SCABIES'                        => 'खुजली पर',
            'ON ITCHY AREAS'                    => 'खुजली वाले क्षेत्रों पर',
            'ON RASHES'                         => 'चकत्ते पर',
            'ON DARK AREAS'                     => 'काले क्षेत्रों पर',
            'ON DRY SKIN'                       => 'सूखी त्वचा पर',
            'ON WET SKIN'                       => 'गीली त्वचा पर',
            'ON RINGWORM'                       => 'दाद पर',
            'ON WRINKLES'                       => 'झुर्रियों पर',
            'ON STRETCH MARKS'                  => 'खिंचाव के निशान पर',
            'ON AFFECTED AREA'                  => 'प्रभावित स्थान पर',
            'AFFECTED AREA'                     => 'प्रभावित स्थान पर',
        ];
    }
}

if (! function_exists('hms_remark_local_map')) {
    /**
     * Hindi map for standard medicine remarks / instructions across HMS.
     *
     * @return array<string, string>
     */
    function hms_remark_local_map(): array
    {
        return [
            'TAKE WITH MILK'                            => 'दूध के साथ लें',
            'WITH MILK'                                 => 'दूध के साथ',
            'TAKE WITH WARM WATER'                      => 'गुनगुने पानी के साथ लें',
            'WITH WARM WATER'                           => 'गुनगुने पानी के साथ',
            'TAKE WITH LUKEWARM WATER'                  => 'गुनगुने पानी के साथ लें',
            'TAKE WITH WATER'                           => 'पानी के साथ लें',
            'WITH WATER'                                => 'पानी के साथ',
            '1/2 GLASS WATER'                           => 'आधे गिलास पानी के साथ',
            'HALF GLASS WATER'                          => 'आधे गिलास पानी के साथ',
            'AVOID SOUR FOOD AND DAIRY PRODUCTS'        => 'खट्टा और डेयरी उत्पाद न लें',
            'TAKE AFTER MEALS'                          => 'भोजन के बाद लें',
            'TAKE BEFORE MEALS'                         => 'भोजन से पहले लें',
            'TAKE ON AN EMPTY STOMACH EARLY MORNING'    => 'सुबह खाली पेट लें',
            'CHEW WELL BEFORE SWALLOWING'               => 'चबाकर खाएं',
            'DISSOLVE IN HALF GLASS OF WATER'           => 'आधे गिलास पानी में घोलकर लें',
            'APPLY LOCALLY TWICE DAILY'                 => 'दिन में दो बार लगाएं',
            'APPLY THINLY'                              => 'पतली परत लगाएं',
            'APPLY GENEROUSLY'                          => 'अच्छी तरह लगाएं',
            'INSTILL 1-2 DROPS IN AFFECTED EYE'         => 'प्रभावित आंख में 1-2 बूंद डालें',
            'INSTILL 1-2 DROPS IN AFFECTED EAR'         => 'प्रभावित कान में 1-2 बूंद डालें',
            'USE VIA NEBULIZER'                         => 'नेबुलाइज़र द्वारा उपयोग करें',
            'STORE IN REFRIGERATOR (2-8°C)'             => 'फ्रिज में रखें (2-8°C)',
            'SHAKE WELL BEFORE USE'                     => 'उपयोग से पहले अच्छी तरह हिलाएं',
            'DO NOT CRUSH OR CHEW TABLET'               => 'गोली को तोड़े या चबाएं नहीं',
            'AVOID ALCOHOL WHILE TAKING THIS MEDICINE'  => 'शराब का सेवन न करें',
            'COMPLETE FULL COURSE OF ANTIBIOTICS'       => 'एंटीबायोटिक का पूरा कोर्स लें',
            'AVOID HEAVY AND SPICY FOOD'                => 'भारी और मसालेदार भोजन से बचें',
            'DRINK PLENTY OF FLUIDS / WATER'            => 'प्रचुर मात्रा में पानी पिएं',
            'DRINK PLENTY OF WATER'                     => 'प्रचुर मात्रा में पानी पिएं',
        ];
    }
}

if (! function_exists('hms_db_dose_local_maps')) {
    /**
     * Load and cache Hindi maps from DB tables (opd_dose_when, opd_dose_frequency, opd_dose_shed, opd_dose_where).
     *
     * @return array{when: array<string,string>, freq: array<string,string>, shed: array<string,string>, where: array<string,string>}
     */
    function hms_db_dose_local_maps(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $cache = [
            'when'  => [],
            'freq'  => [],
            'shed'  => [],
            'where' => [],
        ];

        try {
            $db = db_connect();
            if (! $db || ! method_exists($db, 'tableExists')) {
                return $cache;
            }

            $loadTable = static function (string $table, array $keyCandidates, array $valCandidates) use ($db): array {
                $out = [];
                if (! $db->tableExists($table)) {
                    return $out;
                }
                $fields = $db->getFieldNames($table) ?? [];
                $keyCol = null;
                foreach ($keyCandidates as $c) {
                    if (in_array($c, $fields, true)) {
                        $keyCol = $c;
                        break;
                    }
                }
                $valCol = null;
                foreach ($valCandidates as $c) {
                    if (in_array($c, $fields, true) && $c !== $keyCol) {
                        $valCol = $c;
                        break;
                    }
                }
                if ($keyCol === null || $valCol === null) {
                    return $out;
                }

                $descCol = in_array('dose_sign_desc', $fields, true) && $keyCol !== 'dose_sign_desc' && $valCol !== 'dose_sign_desc'
                    ? 'dose_sign_desc'
                    : null;
                $select = $keyCol . ' as k, ' . $valCol . ' as v' . ($descCol !== null ? (', ' . $descCol . ' as d') : '');
                $q = $db->table($table)->select($select)->get();
                $rows = is_object($q) ? $q->getResultArray() : [];
                foreach ($rows as $r) {
                    $k = strtoupper(trim((string) ($r['k'] ?? '')));
                    $v = trim((string) ($r['v'] ?? ''));
                    if ($k !== '' && $v !== '' && $v !== '-') {
                        $out[$k] = $v;
                    }
                    if ($descCol !== null) {
                        $d = strtoupper(trim((string) ($r['d'] ?? '')));
                        if ($d !== '' && $v !== '' && $v !== '-' && ! isset($out[$d])) {
                            $out[$d] = $v;
                        }
                    }
                }

                return $out;
            };

            $cache['when']  = $loadTable('opd_dose_when', ['dose_sign', 'dose_sign_desc', 'name'], ['dose_sign_hindi', 'dose_sign_desc']);
            $cache['freq']  = $loadTable('opd_dose_frequency', ['dose_sign', 'dose_sign_desc', 'name'], ['dose_sign_hindi', 'dose_sign_desc']);
            $cache['shed']  = $loadTable('opd_dose_shed', ['dose_show_sign', 'dose_sign'], ['dose_show_desc', 'dose_sign_hindi', 'dose_sign_desc']);
            $cache['where'] = $loadTable('opd_dose_where', ['dose_sign', 'dose_sign_desc', 'name'], ['dose_sign_hindi', 'dose_sign_desc']);
        } catch (\Throwable $e) {
            // Ignore DB errors and rely on static maps
        }

        return $cache;
    }
}

if (! function_exists('hms_to_local_when')) {
    function hms_to_local_when(string $when, ?string $dbLocal = null): string
    {
        $dbLocalClean = trim((string) $dbLocal);
        if ($dbLocalClean !== '' && $dbLocalClean !== '-') {
            return $dbLocalClean;
        }

        $trimmed = trim($when);
        if ($trimmed === '') {
            return '';
        }

        $upper = strtoupper((string) preg_replace('/\s+/', ' ', $trimmed));
        $staticMap = hms_when_local_map();
        if (isset($staticMap[$upper])) {
            return $staticMap[$upper];
        }

        // Check code before parenthesis e.g. "BB (Before Breakfast)" or "BB - Before Breakfast"
        if (preg_match('/^([A-Z]+)\s*[\(\-–—]/', $upper, $m) === 1) {
            $code = trim($m[1]);
            if (isset($staticMap[$code])) {
                return $staticMap[$code];
            }
        }

        $dbMaps = hms_db_dose_local_maps();
        if (isset($dbMaps['when'][$upper])) {
            return $dbMaps['when'][$upper];
        }

        return '';
    }
}

if (! function_exists('hms_to_local_freq')) {
    function hms_to_local_freq(string $freq, ?string $dbLocal = null): string
    {
        $dbLocalClean = trim((string) $dbLocal);
        if ($dbLocalClean !== '' && $dbLocalClean !== '-') {
            return $dbLocalClean;
        }

        $trimmed = trim($freq);
        if ($trimmed === '') {
            return '';
        }

        $upper = strtoupper((string) preg_replace('/\s+/', ' ', $trimmed));
        $staticMap = hms_freq_local_map();
        if (isset($staticMap[$upper])) {
            return $staticMap[$upper];
        }

        if (preg_match('/^([A-Z0-9]+)\s*[\(\-–—]/', $upper, $m) === 1) {
            $code = trim($m[1]);
            if (isset($staticMap[$code])) {
                return $staticMap[$code];
            }
        }

        $dbMaps = hms_db_dose_local_maps();
        if (isset($dbMaps['freq'][$upper])) {
            return $dbMaps['freq'][$upper];
        }
        if (isset($dbMaps['shed'][$upper])) {
            return $dbMaps['shed'][$upper];
        }

        return '';
    }
}

if (! function_exists('hms_to_local_dose')) {
    function hms_to_local_dose(string $dose, ?string $dbLocal = null): string
    {
        $dbLocalClean = trim((string) $dbLocal);
        if ($dbLocalClean !== '' && $dbLocalClean !== '-') {
            return $dbLocalClean;
        }

        $trimmed = trim($dose);
        if ($trimmed === '') {
            return '';
        }

        $upper = strtoupper((string) preg_replace('/\s+/', ' ', $trimmed));
        $staticMap = hms_dose_local_map();
        if (isset($staticMap[$upper])) {
            return $staticMap[$upper];
        }

        $dbMaps = hms_db_dose_local_maps();
        if (isset($dbMaps['shed'][$upper])) {
            return $dbMaps['shed'][$upper];
        }

        // Dynamic numeric/unit dosage patterns across HMS categories
        if (preg_match('/^(\d+(?:\.\d+)?)\s*TAB(?:LET)?S?$/i', $trimmed, $m) === 1) {
            return $m[1] . ' गोली';
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*CAP(?:SULE)?S?$/i', $trimmed, $m) === 1) {
            return $m[1] . ' कैप्सूल';
        }
        if (preg_match('/^(\d+(?:\.\d+)?(?:\s*-\s*\d+(?:\.\d+)?)?)\s*DROPS?$/i', $trimmed, $m) === 1) {
            return $m[1] . ($m[1] === '1' ? ' बूंद' : ' बूंदें');
        }
        if (preg_match('/^(\d+(?:\.\d+)?(?:\s*-\s*\d+(?:\.\d+)?)?)\s*PUFFS?$/i', $trimmed, $m) === 1) {
            return $m[1] . ' पफ (कश)';
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*RESPULES?$/i', $trimmed, $m) === 1) {
            return $m[1] . ' रेस्प्यूल';
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*SPRAYS?\s+EACH\s+NOSTRIL$/i', $trimmed, $m) === 1) {
            return 'दोनों नाक में ' . $m[1] . '-' . $m[1] . ' स्प्रे';
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*SPRAYS?$/i', $trimmed, $m) === 1) {
            return $m[1] . ' स्प्रे';
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*SACHETS?$/i', $trimmed, $m) === 1) {
            return $m[1] . ' पाउच';
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*SCOOPS?$/i', $trimmed, $m) === 1) {
            return $m[1] . ' स्कूप (चम्मच)';
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*APPLICATIONS?$/i', $trimmed, $m) === 1) {
            return $m[1] . ' बार लगाएं';
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*PATCH(?:ES)?$/i', $trimmed, $m) === 1) {
            return $m[1] . ' पैच';
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*AMP(?:OULE)?S?$/i', $trimmed, $m) === 1) {
            return $m[1] . ' एम्प्यूल';
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*VIALS?$/i', $trimmed, $m) === 1) {
            return $m[1] . ' वायल';
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*SUPPOSITOR(?:Y|IES)$/i', $trimmed, $m) === 1) {
            return $m[1] . ' सपोजिटरी';
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*PESSAR(?:Y|IES)$/i', $trimmed, $m) === 1) {
            return $m[1] . ' पेसरी';
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*ENEMAS?$/i', $trimmed, $m) === 1) {
            return $m[1] . ' एनीमा';
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*TSP\s*\((\d+(?:\.\d+)?)\s*ML\)$/i', $trimmed, $m) === 1) {
            return $m[1] . ' छोटा चम्मच (' . $m[2] . ' ml)';
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*ML\s*\((\d+(?:\.\d+)?)\s*TSP\)$/i', $trimmed, $m) === 1) {
            return $m[1] . ' ml (' . $m[2] . ' छोटा चम्मच)';
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*TBSP\s*\((\d+(?:\.\d+)?)\s*ML\)$/i', $trimmed, $m) === 1) {
            return $m[1] . ' बड़ा चम्मच (' . $m[2] . ' ml)';
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*ML\s*\((\d+(?:\.\d+)?)\s*TBSP\)$/i', $trimmed, $m) === 1) {
            return $m[1] . ' ml (' . $m[2] . ' बड़ा चम्मच)';
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*ML\s+IN\s+HALF\s+CUP\s+WARM\s+WATER$/i', $trimmed, $m) === 1) {
            return $m[1] . ' ml आधे कप गुनगुने पानी में';
        }

        // Check if remarks map or timing map covers this text
        $remarkMap = hms_remark_local_map();
        if (isset($remarkMap[$upper])) {
            return $remarkMap[$upper];
        }

        return '';
    }
}

if (! function_exists('hms_to_local_where')) {
    function hms_to_local_where(string $where, ?string $dbLocal = null): string
    {
        $dbLocalClean = trim((string) $dbLocal);
        if ($dbLocalClean !== '' && $dbLocalClean !== '-') {
            return $dbLocalClean;
        }

        $trimmed = trim($where);
        if ($trimmed === '') {
            return '';
        }

        $upper = strtoupper((string) preg_replace('/\s+/', ' ', $trimmed));
        $staticMap = hms_where_local_map();
        if (isset($staticMap[$upper])) {
            return $staticMap[$upper];
        }

        // Handle long descriptions like "Topical – Applied to skin surface..." or "Intravenous (IV) - Directly..."
        if (preg_match('/^([A-Z\s\(\)]+?)\s*[\-–—]/', $upper, $m) === 1) {
            $prefix = trim($m[1]);
            if (isset($staticMap[$prefix])) {
                return $staticMap[$prefix];
            }
        }

        $dbMaps = hms_db_dose_local_maps();
        if (isset($dbMaps['where'][$upper])) {
            return $dbMaps['where'][$upper];
        }

        return '';
    }
}

if (! function_exists('hms_to_local_days')) {
    function hms_to_local_days(string $days): string
    {
        $trimmed = trim($days);
        if ($trimmed === '') {
            return '';
        }
        if (is_numeric($trimmed)) {
            $n = (int) $trimmed;
            return $n > 0 ? ($n . ' दिन') : '';
        }
        if (preg_match('/^(\d+)\s*day/i', $trimmed, $m) === 1) {
            return $m[1] . ' दिन';
        }
        if (preg_match('/^(\d+)\s*week/i', $trimmed, $m) === 1) {
            return $m[1] . ' हफ़्ता';
        }
        if (stripos($trimmed, 'week') !== false) {
            return '1 हफ़्ता';
        }
        if (preg_match('/^(\d+)\s*month/i', $trimmed, $m) === 1) {
            return $m[1] . ' महीना';
        }
        if (stripos($trimmed, 'month') !== false) {
            return '1 महीना';
        }
        if (preg_match('/^(\d+)\s*year/i', $trimmed, $m) === 1) {
            return $m[1] . ' साल';
        }

        return '';
    }
}

if (! function_exists('hms_to_local_remark')) {
    function hms_to_local_remark(string $remark): string
    {
        $trimmed = trim($remark);
        if ($trimmed === '') {
            return '';
        }

        $upper = strtoupper((string) preg_replace('/\s+/', ' ', $trimmed));
        $remarkMap = hms_remark_local_map();
        if (isset($remarkMap[$upper])) {
            return $remarkMap[$upper];
        }

        $doseLocal = hms_to_local_dose($trimmed);
        if ($doseLocal !== '') {
            return $doseLocal;
        }

        $whenLocal = hms_to_local_when($trimmed);
        if ($whenLocal !== '') {
            return $whenLocal;
        }

        $whereLocal = hms_to_local_where($trimmed);
        if ($whereLocal !== '') {
            return $whereLocal;
        }

        $freqLocal = hms_to_local_freq($trimmed);
        if ($freqLocal !== '') {
            return $freqLocal;
        }

        $fallback = hms_to_local_text($trimmed);
        if ($fallback !== '' && mb_strtolower($fallback) !== mb_strtolower($trimmed)) {
            return $fallback;
        }

        return '';
    }
}

if (! function_exists('hms_to_local_text')) {
    /**
     * Phrase-level English-to-Hindi translator used across HMS for advice, remarks, and directions.
     */
    function hms_to_local_text(string $input): string
    {
        $text = trim($input);
        if ($text === '') {
            return '';
        }

        $upper = strtoupper((string) preg_replace('/\s+/', ' ', $text));
        $remarkMap = hms_remark_local_map();
        if (isset($remarkMap[$upper])) {
            return $remarkMap[$upper];
        }
        $doseMap = hms_dose_local_map();
        if (isset($doseMap[$upper])) {
            return $doseMap[$upper];
        }
        $whenMap = hms_when_local_map();
        if (isset($whenMap[$upper])) {
            return $whenMap[$upper];
        }
        $freqMap = hms_freq_local_map();
        if (isset($freqMap[$upper])) {
            return $freqMap[$upper];
        }
        $whereMap = hms_where_local_map();
        if (isset($whereMap[$upper])) {
            return $whereMap[$upper];
        }

        static $phraseMap = null;
        if ($phraseMap === null) {
            $phraseMap = [
                'take on an empty stomach early morning' => 'सुबह खाली पेट लें',
                'avoid sour food and dairy products'     => 'खट्टा और डेयरी उत्पाद न लें',
                'avoid alcohol while taking this medicine' => 'शराब का सेवन न करें',
                'complete full course of antibiotics'    => 'एंटीबायोटिक का पूरा कोर्स लें',
                'instill 1-2 drops in affected eye'      => 'प्रभावित आंख में 1-2 बूंद डालें',
                'instill 1-2 drops in affected ear'      => 'प्रभावित कान में 1-2 बूंद डालें',
                'dissolve in half glass of water'        => 'आधे गिलास पानी में घोलकर लें',
                '1 sachet in half glass water'           => '1 पाउच आधे गिलास पानी में',
                'do not crush or chew tablet'            => 'गोली को तोड़े या चबाएं नहीं',
                'drink plenty of fluids / water'         => 'प्रचुर मात्रा में पानी पिएं',
                'avoid heavy and spicy food'             => 'भारी और मसालेदार भोजन से बचें',
                'chew well before swallowing'            => 'चबाकर खाएं',
                'apply locally twice daily'              => 'दिन में दो बार लगाएं',
                '1 fingertip unit (ftu)'                 => '1 उंगली के पोर के बराबर (1 FTU)',
                'take with warm water'                   => 'गुनगुने पानी के साथ लें',
                'shake well before use'                  => 'उपयोग से पहले अच्छी तरह हिलाएं',
                'take medicine regularly'                => 'नियमित दवाई लें',
                'review warning signs'                   => 'चेतावनी के संकेतों पर ध्यान दें',
                'if symptoms persist'                    => 'यदि लक्षण बने रहें',
                'if symptoms worsen'                     => 'यदि लक्षण बिगड़ें',
                'use via nebulizer'                      => 'नेबुलाइज़र द्वारा उपयोग करें',
                'exercise regularly'                     => 'नियमित व्यायाम करें',
                'three times a day'                      => 'दिन में तीन बार',
                'four times a day'                       => 'दिन में चार बार',
                'two times a day'                        => 'दिन में दो बार',
                'one time a day'                         => 'दिन में एक बार',
                'before breakfast'                       => 'नाश्ते से पहले',
                'after breakfast'                        => 'नाश्ते के बाद',
                'apply generously'                       => 'अच्छी तरह लगाएं',
                'take after meals'                       => 'भोजन के बाद लें',
                'take with milk'                         => 'दूध के साथ लें',
                'plenty of fluids'                       => 'पर्याप्त तरल पदार्थ',
                'plenty of water'                        => 'पर्याप्त पानी पियें',
                'avoid oily food'                        => 'तैलीय भोजन से बचें',
                'low sugar diet'                         => 'कम चीनी का भोजन',
                'Warning signs'                          => 'चेतावनी के संकेत',
                'low salt diet'                          => 'कम नमक का भोजन',
                'empty stomach'                          => 'सुबह खाली पेट',
                'alternate day'                          => 'एक दिन छोड़कर',
                'before dinner'                          => 'रात के भोजन से पहले',
                'after dinner'                           => 'रात के भोजन के बाद',
                'before lunch'                           => 'दोपहर के भोजन से पहले',
                'after lunch'                            => 'दोपहर के भोजन के बाद',
                'every 4 hours'                          => 'हर 4 घंटे',
                'every 6 hours'                          => 'हर 6 घंटे',
                'every 8 hours'                          => 'हर 8 घंटे',
                'every 12 hours'                         => 'हर 12 घंटे',
                'apply thinly'                           => 'पतली परत लगाएं',
                'apply locally'                          => 'प्रभावित स्थान पर लगाएं',
                'avoid alcohol'                          => 'शराब से बचें',
                'when required'                          => 'जरूरत पड़ने पर',
                'before meal'                            => 'भोजन से पहले',
                'before food'                            => 'भोजन से पहले',
                'before bath'                            => 'स्नान से पहले',
                'twice daily'                            => 'दिन में दो बार',
                'thrice daily'                           => 'दिन में तीन बार',
                'twice a day'                            => 'दिन में दो बार',
                'thrice a day'                           => 'दिन में तीन बार',
                'at bed time'                            => 'सोते समय',
                'at bedtime'                             => 'सोते समय',
                'after meal'                             => 'भोजन के बाद',
                'after food'                             => 'भोजन के बाद',
                'after bath'                             => 'स्नान के बाद',
                'once daily'                             => 'दिन में एक बार',
                'as required'                            => 'जरूरत पड़ने पर',
                'drink water'                            => 'पानी पियें',
                'avoid cold'                             => 'ठंड से बचें',
                'no smoking'                             => 'धूम्रपान न करें',
                'avoid stress'                           => 'तनाव से बचें',
                'wash hands'                             => 'हाथ धोएं',
                'light diet'                             => 'हल्का भोजन',
                'with water'                             => 'पानी के साथ',
                'with milk'                              => 'दूध के साथ',
                'with food'                              => 'भोजन के साथ',
                'with tea'                               => 'चाय के साथ',
                'as needed'                              => 'जरूरत पड़ने पर',
                'few drops'                              => 'कुछ बूंदें',
                'follow up'                              => 'फॉलो-अप करें',
                'follow-up'                              => 'फॉलो-अप',
                'wear mask'                              => 'मास्क पहनें',
                'at sleep'                               => 'सोते समय',
                'bed time'                               => 'रात को सोते समय',
                'bed rest'                               => 'बिस्तर पर आराम',
                'afternoon'                              => 'दोपहर',
                'continue'                               => 'जारी रखें',
                'morning'                                => 'सुबह',
                'evening'                                => 'शाम',
                'hydrate'                                => 'पर्याप्त पानी लें',
                'topical'                                => 'त्वचा की सतह पर',
                'weekly'                                 => 'साप्ताहिक',
                'monthly'                                => 'मासिक',
                'review'                                 => 'पुनः जांच',
                'night'                                  => 'रात',
                'daily'                                  => 'रोज',
                'apply'                                  => 'लगाएं',
                'days'                                   => 'दिन',
                'day'                                    => 'दिन',
                'rest'                                   => 'आराम करें',
                'for'                                    => 'के लिए',
                'tab'                                    => 'गोली',
                'cap'                                    => 'कैप्सूल',
                'syp'                                    => 'सिरप',
                'inj'                                    => 'इंजेक्शन',
            ];
            uksort($phraseMap, static function ($a, $b) {
                return strlen((string) $b) <=> strlen((string) $a);
            });
        }

        $translated = $text;
        foreach ($phraseMap as $en => $local) {
            $translated = preg_replace('/\b' . preg_quote((string) $en, '/') . '\b/i', $local, $translated) ?? $translated;
        }

        return $translated;
    }
}
