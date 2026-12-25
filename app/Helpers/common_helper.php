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
    if ($strDate === null || trim($strDate) === '') {
        return '';
    }

    $parts = preg_split('/[\sT]+/', trim($strDate));
    $datePart = $parts[0] ?? '';

    $date = explode('-', $datePart);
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

                        // Auto-seed default HMS_LOCAL_LANGUAGE = 'hi' (Hindi) and HMS_PRINT_LOCAL_LANGUAGE = '1'
                        // into hospital_setting if missing on this HMS database.
                        if (! array_key_exists('HMS_LOCAL_LANGUAGE', $settings) || trim((string) $settings['HMS_LOCAL_LANGUAGE']) === '') {
                            $settings['HMS_LOCAL_LANGUAGE'] = 'hi';
                            try {
                                $existing = $db->table('hospital_setting')->where($nameCol, 'HMS_LOCAL_LANGUAGE')->countAllResults();
                                if ((int) $existing === 0) {
                                    $db->table('hospital_setting')->insert([
                                        $nameCol => 'HMS_LOCAL_LANGUAGE',
                                        $valCol  => 'hi',
                                    ]);
                                } else {
                                    $db->table('hospital_setting')->where($nameCol, 'HMS_LOCAL_LANGUAGE')->update([
                                        $valCol => 'hi',
                                    ]);
                                }
                            } catch (\Throwable $ignore) {
                            }
                        }
                        if (! array_key_exists('HMS_PRINT_LOCAL_LANGUAGE', $settings) || trim((string) $settings['HMS_PRINT_LOCAL_LANGUAGE']) === '') {
                            $settings['HMS_PRINT_LOCAL_LANGUAGE'] = '1';
                            try {
                                $existing = $db->table('hospital_setting')->where($nameCol, 'HMS_PRINT_LOCAL_LANGUAGE')->countAllResults();
                                if ((int) $existing === 0) {
                                    $db->table('hospital_setting')->insert([
                                        $nameCol => 'HMS_PRINT_LOCAL_LANGUAGE',
                                        $valCol  => '1',
                                    ]);
                                }
                            } catch (\Throwable $ignore) {
                            }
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

if (! function_exists('hms_setting_value')) {
    function hms_setting_value(string $name, string $default = ''): string
    {
        return hospital_setting_value($name, $default);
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
// HMS Global Local Language Dictionary, Hospital Setting & Translation Helpers
// ============================================================================

if (! function_exists('hms_supported_local_languages')) {
    /**
     * Supported local languages for hospital prescriptions, discharge summaries, and advice.
     *
     * @return array<string, string>
     */
    function hms_supported_local_languages(): array
    {
        return [
            'hi' => 'Hindi (हिन्दी)',
            'mr' => 'Marathi (मराठी)',
            'gu' => 'Gujarati (गुजराती / ગુજરાતી)',
            'pa' => 'Punjabi (पंजाबी / ਪੰਜਾਬੀ)',
            'bn' => 'Bengali (बंगाली / বাংলা)',
            'ta' => 'Tamil (तमिल / தமிழ்)',
            'te' => 'Telugu (तेलुगू / తెలుగు)',
            'kn' => 'Kannada (कन्नड़ / ಕನ್ನಡ)',
            'ml' => 'Malayalam (मलयालम / മലയാളം)',
            'or' => 'Odia (ओड़िया / ଓଡ଼ିଆ)',
            'as' => 'Assamese (असमिया / অসমীয়া)',
            'ur' => 'Urdu (उर्दू / اردو)',
            'en' => 'English Only (Do Not Print Local Language)',
        ];
    }
}

if (! function_exists('hms_local_language_code')) {
    /**
     * Returns the configured local language code from hospital_setting (HMS_LOCAL_LANGUAGE).
     * Defaults to 'hi' (Hindi).
     */
    function hms_local_language_code(): string
    {
        $raw = strtolower(trim(hms_setting_value('HMS_LOCAL_LANGUAGE', 'hi')));
        if ($raw === '' || $raw === 'hindi') {
            return 'hi';
        }
        if ($raw === 'none' || $raw === 'off' || $raw === 'disabled' || $raw === 'english') {
            return 'en';
        }
        $supported = hms_supported_local_languages();

        return isset($supported[$raw]) ? $raw : 'hi';
    }
}

if (! function_exists('hms_is_local_language_enabled')) {
    /**
     * Returns true when local language printing on prescriptions/discharge is enabled.
     */
    function hms_is_local_language_enabled(): bool
    {
        $toggle = strtolower(trim(hms_setting_value('HMS_PRINT_LOCAL_LANGUAGE', '1')));
        if (in_array($toggle, ['0', 'false', 'no', 'off'], true)) {
            return false;
        }
        $lang = hms_local_language_code();

        return $lang !== 'en' && $lang !== 'none';
    }
}

if (! function_exists('hms_local_advice_heading')) {
    /**
     * Localized heading for "Advice" section on prescriptions.
     */
    function hms_local_advice_heading(?string $lang = null): string
    {
        $code = $lang !== null && trim($lang) !== '' ? strtolower(trim($lang)) : hms_local_language_code();
        $map = [
            'hi' => 'सलाह',
            'mr' => 'सल्ला',
            'gu' => 'સલાહ',
            'pa' => 'ਸਲਾਹ',
            'bn' => 'পরামর্শ',
            'ta' => 'ஆலோசனை',
            'te' => 'సలహా',
            'kn' => 'ಸಲಹೆ',
            'ml' => 'ഉപദേശം',
            'or' => 'ପରାମର୍ଶ',
            'as' => 'পৰামৰ্শ',
            'ur' => 'مشورہ',
            'en' => 'Advice',
        ];

        return $map[$code] ?? 'सलाह';
    }
}

if (! function_exists('hms_convert_hindi_medical_to_lang')) {
    /**
     * Converts standard Hindi medical instructions/phrases to the hospital's configured
     * regional language (mr, gu, pa, bn, ta, te, kn, ml, or, as, ur), or returns ''
     * when local language printing is disabled.
     */
    function hms_convert_hindi_medical_to_lang(string $hiText, ?string $lang = null): string
    {
        $trimmed = trim($hiText);
        if ($trimmed === '') {
            return '';
        }

        if ($lang === null && ! hms_is_local_language_enabled()) {
            return '';
        }

        $code = $lang !== null && trim($lang) !== '' ? strtolower(trim($lang)) : hms_local_language_code();
        if ($code === 'en' || $code === 'none') {
            return '';
        }
        if ($code === 'hi') {
            return $trimmed;
        }

        static $langPhraseMaps = null;
        if ($langPhraseMaps === null) {
            $langPhraseMaps = [
                'mr' => [
                    'दोपहर के भोजन से पहले' => 'दुपारच्या जेवणापूर्वी',
                    'दोपहर के भोजन के बाद'  => 'दुपारच्या जेवणानंतर',
                    'रात के भोजन से पहले'   => 'रात्रीच्या जेवणापूर्वी',
                    'रात के भोजन के बाद'    => 'रात्रीच्या जेवणानंतर',
                    'रात को भोजन के बाद'    => 'रात्री जेवणानंतर',
                    'भोजन से पहले'          => 'जेवणापूर्वी',
                    'भोजन के बाद'           => 'जेवणानंतर',
                    'भोजन के साथ'           => 'जेवणासोबत',
                    'नाश्ते से पहले'         => 'नाश्त्यापूर्वी',
                    'नाश्ते के बाद'          => 'नाश्त्यानंतर',
                    'सुबह खाली पेट'          => 'सकाळी उपाशीपोटी',
                    'रात को सोते समय'       => 'रात्री झोपताना',
                    'दिन में एक बार'         => 'दिवसातून एकदा',
                    'दिन में दो बार'         => 'दिवसातून दोनदा',
                    'दिन में तीन बार'        => 'दिवसातून तीनदा',
                    'दिन में चार बार'        => 'दिवसातून चार वेळा',
                    'दिन में पांच बार'       => 'दिवसातून पाच वेळा',
                    'एक दिन छोड़कर'          => 'एक दिवस आड',
                    'सप्ताह में एक बार'      => 'आठवड्यातून एकदा',
                    'सप्ताह में दो बार'      => 'आठवड्यातून दोनदा',
                    'सप्ताह में तीन बार'     => 'आठवड्यातून तीनदा',
                    'महीने में एक बार'       => 'महिन्यातून एकदा',
                    'जरूरत पड़ने पर'         => 'गरज पडल्यास',
                    'तुरंत एक खुराक'         => 'तातडीने एक डोस',
                    'पतली परत लगाएं'        => 'पातळ थर लावा',
                    'त्वचा की सतह पर'       => 'त्वचेवर लावण्यासाठी',
                    'प्रभावित स्थान पर लगाएं' => 'प्रभावित भागावर लावा',
                    'प्रभावित स्थान पर'      => 'प्रभावित भागावर',
                    'मुंह से लेने के लिए'    => 'तोंडावाटे घेण्यासाठी',
                    'जीभ के नीचे रखें'       => 'जिभेखाली ठेवा',
                    'चाय के साथ'            => 'चहासोबत',
                    'दूध के साथ'            => 'दुधासोबत',
                    'गुनगुने पानी के साथ'    => 'कोमट पाण्यासोबत',
                    'पानी के साथ'           => 'पाण्यासोबत',
                    'स्नान से पहले'          => 'आंघोळीपूर्वी',
                    'स्नान के बाद'           => 'आंघोळीनंतर',
                    'सोते समय'              => 'झोपताना',
                    'छोटा चम्मच'            => 'लहान चमचा',
                    'बड़ा चम्मच'             => 'मोठा चमचा',
                    'चम्मच'                 => 'चमचा',
                    'गोलियां'               => 'गोळ्या',
                    'गोली'                  => 'गोळी',
                    'कैप्सूल'               => 'कॅप्सूल',
                    'बूंदें'                => 'थेंब',
                    'बूंद'                  => 'थेंब',
                    'हफ़्ता'                 => 'आठवडा',
                    'महीना'                 => 'महिना',
                    'साल'                   => 'वर्ष',
                    'दिन'                   => 'दिवस',
                    'सुबह'                  => 'सकाळी',
                    'दोपहर'                 => 'दुपारी',
                    'शाम'                   => 'संध्याकाळी',
                    'रात'                   => 'रात्री',
                    'लगाएं'                 => 'लावा',
                ],
                'gu' => [
                    'दोपहर के भोजन से पहले' => 'બપોરના જમ્યા પહેલા',
                    'दोपहर के भोजन के बाद'  => 'બપોરના જમ્યા પછી',
                    'रात के भोजन से पहले'   => 'રાત્રે જમ્યા પહેલા',
                    'रात के भोजन के बाद'    => 'રાત્રે જમ્યા પછી',
                    'रात को भोजन के बाद'    => 'રાત્રે જમ્યા પછી',
                    'भोजन से पहले'          => 'જમ્યા પહેલા',
                    'भोजन के बाद'           => 'જમ્યા પછી',
                    'भोजन के साथ'           => 'જમતી વખતે',
                    'नाश्ते से पहले'         => 'નાસ્તા પહેલા',
                    'नाश्ते के बाद'          => 'નાસ્તા પછી',
                    'सुबह खाली पेट'          => 'સવારે ભૂખ્યા પેટે',
                    'रात को सोते समय'       => 'રાત્રે સૂતી વખતે',
                    'दिन में एक बार'         => 'દિવસમાં એક વાર',
                    'दिन में दो बार'         => 'દિવસમાં બે વાર',
                    'दिन में तीन बार'        => 'દિવસમાં ત્રણ વાર',
                    'दिन में चार बार'        => 'દિવસમાં ચાર વાર',
                    'एक दिन छोड़कर'          => 'એક દિવસ છોડીને',
                    'सप्ताह में एक बार'      => 'અઠવાડિયામાં એક વાર',
                    'महीने में एक बार'       => 'મહિનામાં એક વાર',
                    'जरूरत पड़ने पर'         => 'જરૂર પડે ત્યારે',
                    'तुरंत एक खुराक'         => 'તરત જ એક ડોઝ',
                    'पतली परत लगाएं'        => 'પાતળું પડ લગાવો',
                    'त्वचा की सतह पर'       => 'ચામડી પર લગાવવા',
                    'प्रभावित स्थान पर लगाएं' => 'અસરગ્રસ્ત ભાગ પર લગાવો',
                    'प्रभावित स्थान पर'      => 'અસરગ્રસ્ત ભાગ પર',
                    'मुंह से लेने के लिए'    => 'મોઢેથી લેવા માટે',
                    'जीभ के नीचे रखें'       => 'જીભ નીચે મૂકો',
                    'चाय के साथ'            => 'ચા સાથે',
                    'दूध के साथ'            => 'દૂધ સાથે',
                    'गुनगुने पानी के साथ'    => 'હૂંફાળા પાણી સાથે',
                    'पानी के साथ'           => 'પાણી સાથે',
                    'सोते समय'              => 'સૂતી વખતે',
                    'छोटा चम्मच'            => 'નાની ચમચી',
                    'बड़ा चम्मच'             => 'મોટી ચમચી',
                    'चम्मच'                 => 'ચમચી',
                    'गोलियां'               => 'ગોળીઓ',
                    'गोली'                  => 'ગોળી',
                    'कैप्सूल'               => 'કેપ્સ્યુલ',
                    'बूंदें'                => 'ટીપાં',
                    'बूंद'                  => 'ટીપું',
                    'हफ़्ता'                 => 'અઠવાડિયું',
                    'महीना'                 => 'મહિનો',
                    'साल'                   => 'વર્ષ',
                    'दिन'                   => 'દિવસ',
                    'सुबह'                  => 'સવારે',
                    'दोपहर'                 => 'બપોરે',
                    'शाम'                   => 'સાંજે',
                    'रात'                   => 'રાત્રે',
                    'लगाएं'                 => 'લગાવો',
                ],
                'pa' => [
                    'दोपहर के भोजन से पहले' => 'ਦੁਪਹਿਰ ਦੇ ਖਾਣੇ ਤੋਂ ਪਹਿਲਾਂ',
                    'दोपहर के भोजन के बाद'  => 'ਦੁਪਹਿਰ ਦੇ ਖਾਣੇ ਤੋਂ ਬਾਅਦ',
                    'रात के भोजन से पहले'   => 'ਰਾਤ ਦੇ ਖਾਣੇ ਤੋਂ ਪਹਿਲਾਂ',
                    'रात के भोजन के बाद'    => 'ਰਾਤ ਦੇ ਖਾਣੇ ਤੋਂ ਬਾਅਦ',
                    'रात को भोजन के बाद'    => 'ਰਾਤ ਦੇ ਖਾਣੇ ਤੋਂ ਬਾਅਦ',
                    'भोजन से पहले'          => 'ਖਾਣੇ ਤੋਂ ਪਹਿਲਾਂ',
                    'भोजन के बाद'           => 'ਖਾਣੇ ਤੋਂ ਬਾਅਦ',
                    'भोजन के साथ'           => 'ਖਾਣੇ ਦੇ ਨਾਲ',
                    'नाश्ते से पहले'         => 'ਨਾਸ਼ਤੇ ਤੋਂ ਪਹਿਲਾਂ',
                    'नाश्ते के बाद'          => 'ਨਾਸ਼ਤੇ ਤੋਂ ਬਾਅਦ',
                    'सुबह खाली पेट'          => 'ਸਵੇਰੇ ਖਾਲੀ ਪੇਟ',
                    'रात को सोते समय'       => 'ਰਾਤ ਨੂੰ ਸੌਣ ਵੇਲੇ',
                    'दिन में एक बार'         => 'ਦਿਨ ਵਿੱਚ ਇੱਕ ਵਾਰ',
                    'दिन में दो बार'         => 'ਦਿਨ ਵਿੱਚ ਦੋ ਵਾਰ',
                    'दिन में तीन बार'        => 'ਦਿਨ ਵਿੱਚ ਤਿੰਨ ਵਾਰ',
                    'दिन में चार बार'        => 'ਦਿਨ ਵਿੱਚ ਚਾਰ ਵਾਰ',
                    'एक दिन छोड़कर'          => 'ਇੱਕ ਦਿਨ ਛੱਡ ਕੇ',
                    'सप्ताह में एक बार'      => 'ਹਫ਼ਤੇ ਵਿੱਚ ਇੱਕ ਵਾਰ',
                    'महीने में एक बार'       => 'ਮਹੀਨੇ ਵਿੱਚ ਇੱਕ ਵਾਰ',
                    'जरूरत पड़ने पर'         => 'ਲੋੜ ਪੈਣ ਤੇ',
                    'तुरंत एक खुराक'         => 'ਤੁਰੰਤ ਇੱਕ ਖੁਰਾਕ',
                    'पतली परत लगाएं'        => 'ਪਤਲੀ ਪਰਤ ਲਗਾਓ',
                    'त्वचा की सतह पर'       => 'ਚਮੜੀ ਉੱਤੇ ਲਗਾਉਣ ਲਈ',
                    'प्रभावित स्थान पर लगाएं' => 'ਪ੍ਰਭਾਵਿਤ ਥਾਂ ਤੇ ਲਗਾਓ',
                    'प्रभावित स्थान पर'      => 'ਪ੍ਰਭਾਵਿਤ ਥਾਂ ਤੇ',
                    'मुंह से लेने के लिए'    => 'ਮੂੰਹ ਰਾਹੀਂ ਲੈਣ ਲਈ',
                    'जीभ के नीचे रखें'       => 'ਜੀਭ ਹੇਠਾਂ ਰੱਖੋ',
                    'चाय के साथ'            => 'ਚਾਹ ਦੇ ਨਾਲ',
                    'दूध के साथ'            => 'ਦੁੱਧ ਦੇ ਨਾਲ',
                    'गुनगुने पानी के साथ'    => 'ਕੋਸੇ ਪਾਣੀ ਨਾਲ',
                    'पानी के साथ'           => 'ਪਾਣੀ ਨਾਲ',
                    'सोते समय'              => 'ਸੌਣ ਵੇਲੇ',
                    'छोटा चम्मच'            => 'ਛੋਟਾ ਚਮਚ',
                    'बड़ा चम्मच'             => 'ਵੱਡਾ ਚਮਚ',
                    'चम्मच'                 => 'ਚਮਚ',
                    'गोलियां'               => 'ਗੋਲੀਆਂ',
                    'गोली'                  => 'ਗੋਲੀ',
                    'कैप्सूल'               => 'ਕੈਪਸੂਲ',
                    'बूंदें'                => 'ਬੂੰਦਾਂ',
                    'बूंद'                  => 'ਬੂੰਦ',
                    'हफ़्ता'                 => 'ਹਫ਼ਤਾ',
                    'महीना'                 => 'ਮਹੀਨਾ',
                    'साल'                   => 'ਸਾਲ',
                    'दिन'                   => 'ਦਿਨ',
                    'सुबह'                  => 'ਸਵੇਰੇ',
                    'दोपहर'                 => 'ਦੁਪਹਿਰ',
                    'शाम'                   => 'ਸ਼ਾਮ',
                    'रात'                   => 'ਰਾਤ',
                    'लगाएं'                 => 'ਲਗਾਓ',
                ],
                'bn' => [
                    'दोपहर के भोजन से पहले' => 'দুপুরের খাবারের আগে',
                    'दोपहर के भोजन के बाद'  => 'দুপুরের খাবারের পরে',
                    'रात के भोजन से पहले'   => 'রাতের খাবারের আগে',
                    'रात के भोजन के बाद'    => 'রাতের খাবারের পরে',
                    'रात को भोजन के बाद'    => 'রাতের খাবারের পরে',
                    'भोजन से पहले'          => 'খাবারের আগে',
                    'भोजन के बाद'           => 'খাবারের পরে',
                    'भोजन के साथ'           => 'খাবারের সাথে',
                    'नाश्ते से पहले'         => 'নাস্তার আগে',
                    'नाश्ते के बाद'          => 'নাস্তার পরে',
                    'सुबह खाली पेट'          => 'সকালে খালি পেটে',
                    'रात को सोते समय'       => 'রাতে ঘুমানোর সময়',
                    'दिन में एक बार'         => 'দিনে একবার',
                    'दिन में दो बार'         => 'দিনে দুইবার',
                    'दिन में तीन बार'        => 'দিনে তিনবার',
                    'दिन में चार बार'        => 'দিনে চারবার',
                    'एक दिन छोड़कर'          => 'একদিন পর পর',
                    'सप्ताह में एक बार'      => 'সপ্তাহে একবার',
                    'महीने में एक बार'       => 'মাসে একবার',
                    'जरूरत पड़ने पर'         => 'প্রয়োজনে',
                    'पतली परत लगाएं'        => 'পাতলা করে লাগান',
                    'त्वचा की सतह पर'       => 'ত্বকের উপরে',
                    'प्रभावित स्थान पर लगाएं' => 'আক্রান্ত স্থানে লাগান',
                    'प्रभावित स्थान पर'      => 'আক্রান্ত স্থানে',
                    'मुंह से लेने के लिए'    => 'মুখে খাওয়ার জন্য',
                    'छोटा चम्मच'            => 'চা চামচ',
                    'बड़ा चम्मच'             => 'টেবিল চামচ',
                    'चम्मच'                 => 'চামচ',
                    'गोलियां'               => 'টি ট্যাবলেট',
                    'गोली'                  => 'টি ট্যাবলেট',
                    'कैप्सूल'               => 'টি ক্যাপসুল',
                    'बूंदें'                => 'ফোঁটা',
                    'बूंद'                  => 'ফোঁটা',
                    'हफ़्ता'                 => 'সপ্তাহ',
                    'महीना'                 => 'মাস',
                    'साल'                   => 'বছর',
                    'दिन'                   => 'দিন',
                    'सुबह'                  => 'সকাল',
                    'दोपहर'                 => 'দুপুর',
                    'शाम'                   => 'সন্ধ্যা',
                    'रात'                   => 'রাত',
                ],
                'ta' => [
                    'भोजन से पहले'          => 'உணவுக்கு முன்',
                    'भोजन के बाद'           => 'உணவுக்குப் பின்',
                    'भोजन के साथ'           => 'உணவுடன்',
                    'नाश्ते से पहले'         => 'காலை உணவுக்கு முன்',
                    'नाश्ते के बाद'          => 'காலை உணவுக்குப் பின்',
                    'दोपहर के भोजन से पहले' => 'மதிய உணவுக்கு முன்',
                    'दोपहर के भोजन के बाद'  => 'மதிய உணவுக்குப் பின்',
                    'रात के भोजन से पहले'   => 'இரவு உணவுக்கு முன்',
                    'रात के भोजन के बाद'    => 'இரவு உணவுக்குப் பின்',
                    'सुबह खाली पेट'          => 'காலை வெறும் வயிற்றில்',
                    'रात को सोते समय'       => 'இரவு தூங்கும் முன்',
                    'दिन में एक बार'         => 'நாளொன்றுக்கு ஒரு முறை',
                    'दिन में दो बार'         => 'நாளொன்றுக்கு இரு முறை',
                    'दिन में तीन बार'        => 'நாளொன்றுக்கு மூன்று முறை',
                    'दिन में चार बार'        => 'நாளொன்றுக்கு நான்கு முறை',
                    'जरूरत पड़ने पर'         => 'தேவைப்படும்போது',
                    'पतली परत लगाएं'        => 'மெல்லியதாக தடவவும்',
                    'त्वचा की सतह पर'       => 'தோலின் மேல் தடவ',
                    'गोली'                  => 'மாத்திரை',
                    'कैप्सूल'               => 'கேப்சூல்',
                    'बूंदें'                => 'சொட்டுகள்',
                    'बूंद'                  => 'சொட்டு',
                    'दिन'                   => 'நாட்கள்',
                    'हफ़्ता'                 => 'வாரம்',
                    'महीना'                 => 'மாதம்',
                ],
                'te' => [
                    'भोजन से पहले'          => 'భోజనానికి ముందు',
                    'भोजन के बाद'           => 'భోజనం తర్వాత',
                    'भोजन के साथ'           => 'భోజనంతో పాటు',
                    'नाश्ते से पहले'         => 'అల్పాహారానికి ముందు',
                    'नाश्ते के बाद'          => 'అల్పాహారం తర్వాత',
                    'दोपहर के भोजन से पहले' => 'మధ్యాహ్న భోజనానికి ముందు',
                    'दोपहर के भोजन के बाद'  => 'మధ్యాహ్న భోజనం తర్వాత',
                    'रात के भोजन से पहले'   => 'రాత్రి భోజనానికి ముందు',
                    'रात के भोजन के बाद'    => 'రాత్రి భోజనం తర్వాత',
                    'सुबह खाली पेट'          => 'ఉదయం ఖాళీ కడుపుతో',
                    'रात को सोते समय'       => 'రాత్రి పడుకునే ముందు',
                    'दिन में एक बार'         => 'రోజుకు ఒకసారి',
                    'दिन में दो बार'         => 'రోజుకు రెండుసార్లు',
                    'दिन में तीन बार'        => 'రోజుకు మూడుసార్లు',
                    'दिन में चार बार'        => 'రోజుకు నాలుగుసార్లు',
                    'जरूरत पड़ने पर'         => 'అవసరమైనప్పుడు',
                    'पतली परत लगाएं'        => 'పలుచగా రాయండి',
                    'त्वचा की सतह पर'       => 'చర్మంపై రాయడానికి',
                    'गोली'                  => 'మాత్ర',
                    'कैप्सूल'               => 'క్యాప్సూల్',
                    'बूंदें'                => 'చుక్కలు',
                    'बूंद'                  => 'చుక్క',
                    'दिन'                   => 'రోజులు',
                    'हफ़्ता'                 => 'వారం',
                    'महीना'                 => 'నెల',
                ],
                'kn' => [
                    'भोजन से पहले'          => 'ಊಟಕ್ಕೆ ಮುಂಚೆ',
                    'भोजन के बाद'           => 'ಊಟದ ನಂತರ',
                    'भोजन के साथ'           => 'ಊಟದೊಂದಿಗೆ',
                    'नाश्ते से पहले'         => 'ತಿಂಡಿಗೆ ಮುಂಚೆ',
                    'नाश्ते के बाद'          => 'ತಿಂಡಿಯ ನಂತರ',
                    'दोपहर के भोजन से पहले' => 'ಮಧ್ಯಾಹ್ನ ಊಟಕ್ಕೆ ಮುಂಚೆ',
                    'दोपहर के भोजन के बाद'  => 'ಮಧ್ಯಾಹ್ನ ಊಟದ ನಂತರ',
                    'रात के भोजन से पहले'   => 'ರಾತ್ರಿ ಊಟಕ್ಕೆ ಮುಂಚೆ',
                    'रात के भोजन के बाद'    => 'ರಾತ್ರಿ ಊಟದ ನಂತರ',
                    'सुबह खाली पेट'          => 'ಬೆಳಿಗ್ಗೆ ಖಾಲಿ ಹೊಟ್ಟೆಯಲ್ಲಿ',
                    'रात को सोते समय'       => 'ರಾತ್ರಿ ಮಲಗುವ ಮುನ್ನ',
                    'दिन में एक बार'         => 'ದಿನಕ್ಕೆ ಒಂದು ಬಾರಿ',
                    'दिन में दो बार'         => 'ದಿನಕ್ಕೆ ಎರಡು ಬಾರಿ',
                    'दिन में तीन बार'        => 'ದಿನಕ್ಕೆ ಮೂರು ಬಾರಿ',
                    'दिन में चार बार'        => 'ದಿನಕ್ಕೆ ನಾಲ್ಕು ಬಾರಿ',
                    'जरूरत पड़ने पर'         => 'ಅಗತ್ಯವಿದ್ದಾಗ',
                    'पतली परत लगाएं'        => 'ತೆಳುವಾಗಿ ಹಚ್ಚಿ',
                    'त्वचा की सतह पर'       => 'ಚರ್ಮದ ಮೇಲೆ ಹಚ್ಚಲು',
                    'गोली'                  => 'ಮಾತ್ರೆ',
                    'कैप्सूल'               => 'ಕ್ಯಾಪ್ಸೂಲ್',
                    'बूंदें'                => 'ಹನಿಗಳು',
                    'बूंद'                  => 'ಹನಿ',
                    'दिन'                   => 'ದಿನಗಳು',
                    'हफ़्ता'                 => 'ವಾರ',
                    'महीना'                 => 'ತಿಂಗಳು',
                ],
                'ml' => [
                    'भोजन से पहले'          => 'ഭക്ഷണത്തിന് മുമ്പ്',
                    'भोजन के बाद'           => 'ഭക്ഷണത്തിന് ശേഷം',
                    'भोजन के साथ'           => 'ഭക്ഷണത്തോടൊപ്പം',
                    'नाश्ते से पहले'         => 'പ്രഭാതഭക്ഷണത്തിന് മുമ്പ്',
                    'नाश्ते के बाद'          => 'പ്രഭാതഭക്ഷണത്തിന് ശേഷം',
                    'सुबह खाली पेट'          => 'രാവിലെ വെറും വയറ്റിൽ',
                    'रात को सोते समय'       => 'രാത്രി ഉറങ്ങുന്നതിന് മുമ്പ്',
                    'दिन में एक बार'         => 'ദിവസത്തിൽ ഒരു തവണ',
                    'दिन में दो बार'         => 'ദിവസത്തിൽ രണ്ട് തവണ',
                    'दिन में तीन बार'        => 'ദിവസത്തിൽ മൂന്ന് തവണ',
                    'दिन में चार बार'        => 'ദിവസത്തിൽ നാല് തവണ',
                    'जरूरत पड़ने पर'         => 'ആവശ്യമുള്ളപ്പോൾ',
                    'पतली परत लगाएं'        => 'നേർത്തതായി പുരട്ടുക',
                    'त्वचा की सतह पर'       => 'ചർമ്മത്തിൽ പുരട്ടാൻ',
                    'गोली'                  => 'ഗുളിക',
                    'कैप्सूल'               => 'ക്യാപ്സ്യൂൾ',
                    'बूंदें'                => 'തുള്ളികൾ',
                    'बूंद'                  => 'തുള്ളി',
                    'दिन'                   => 'ദിവസം',
                    'हफ़्ता'                 => 'ആഴ്ച',
                    'महीना'                 => 'മാസം',
                ],
                'or' => [
                    'भोजन से पहले'          => 'খାଇବା ପୂର୍ବରୁ',
                    'भोजन के बाद'           => 'ଖାଇବା ପରେ',
                    'भोजन के साथ'           => 'ଖାଇବା ସହିତ',
                    'नाश्ते से पहले'         => 'ଜଳଖିଆ ପୂର୍ବରୁ',
                    'नाश्ते के बाद'          => 'ଜଳଖିଆ ପରେ',
                    'सुबह खाली पेट'          => 'ସକାଳେ ଖାଲି ପେଟରେ',
                    'रात को सोते समय'       => 'ରାତିରେ ଶୋଇବା ସମୟରେ',
                    'दिन में एक बार'         => 'ଦିନକୁ ଥରେ',
                    'दिन में दो बार'         => 'ଦିନକୁ ଦୁଇଥର',
                    'दिन में तीन बार'        => 'ଦିନକୁ ତିନିଥର',
                    'दिन में चार बार'        => 'ଦିନକୁ ଚାରିଥର',
                    'जरूरत पड़ने पर'         => 'ଆବଶ୍ୟକ ପଡ଼ିଲେ',
                    'पतली परत लगाएं'        => 'ପତଳା କରି ଲଗାନ୍ତୁ',
                    'त्वचा की सतह पर'       => 'ଚର୍ମ ଉପରେ ଲଗାଇବା ପାଇଁ',
                    'गोली'                  => 'ବଟିକା',
                    'दिन'                   => 'ଦିନ',
                    'हफ़्ता'                 => 'ସପ୍ତାହ',
                    'महीना'                 => 'ମାସ',
                ],
                'as' => [
                    'भोजन से पहले'          => 'আহাৰৰ আগত',
                    'भोजन के बाद'           => 'আহাৰৰ পিছত',
                    'भोजन के साथ'           => 'আহাৰৰ সৈতে',
                    'नाश्ते से पहले'         => 'ব্ৰেকফাষ্টৰ আগত',
                    'नाश्ते के बाद'          => 'ব্ৰেকফাষ্টৰ পিছত',
                    'सुबह खाली पेट'          => 'ৰাতিপুৱা খালী পেটত',
                    'रात को सोते समय'       => 'ৰাতি শোৱাৰ সময়ত',
                    'दिन में एक बार'         => 'দিনত এবাৰ',
                    'दिन में दो बार'         => 'দিনত দুবাৰ',
                    'दिन में तीन बार'        => 'দিনত তিনিবাৰ',
                    'दिन में चार बार'        => 'দিনত চাৰিবাৰ',
                    'जरूरत पड़ने पर'         => 'প্ৰয়োজন হ’লে',
                    'पतली परत लगाएं'        => 'পাতলকৈ লগাওক',
                    'त्वचा की सतह पर'       => 'ছালৰ ওপৰত লগোৱা',
                    'गोली'                  => 'টেবলেট',
                    'दिन'                   => 'দিন',
                    'हफ़्ता'                 => 'সপ্তাহ',
                    'महीना'                 => 'মাহ',
                ],
                'ur' => [
                    'दोपहर के भोजन से पहले' => 'دوپہر کے کھانے سے پہلے',
                    'दोपहर के भोजन के बाद'  => 'دوپہر کے کھانے کے بعد',
                    'रात के भोजन से पहले'   => 'رات کے کھانے سے پہلے',
                    'रात के भोजन के बाद'    => 'رات کے کھانے کے بعد',
                    'रात को भोजन के बाद'    => 'رات کے کھانے کے بعد',
                    'भोजन से पहले'          => 'کھانے سے پہلے',
                    'भोजन के बाद'           => 'کھانے کے بعد',
                    'भोजन के साथ'           => 'کھانے کے ساتھ',
                    'नाश्ते से पहले'         => 'ناشتے سے پہلے',
                    'नाश्ते के बाद'          => 'ناشتے کے بعد',
                    'सुबह खाली पेट'          => 'صبح خالی پیٹ',
                    'रात को सोते समय'       => 'رات کو سوتے وقت',
                    'दिन में एक बार'         => 'دن میں ایک بار',
                    'दिन में दो बार'         => 'دن میں دو بار',
                    'दिन में तीन बार'        => 'دن میں تین بار',
                    'दिन में चार बार'        => 'دن میں چار بار',
                    'एक दिन छोड़कर'          => 'ایک دن چھوڑ کر',
                    'सप्ताह में एक बार'      => 'ہفتے میں ایک بار',
                    'महीने में एक बार'       => 'مہینے میں ایک بار',
                    'जरूरत पड़ने पर'         => 'ضرورت پڑنے پر',
                    'पतली परत लगाएं'        => 'پتلی تہہ لگائیں',
                    'त्वचा की सतह पर'       => 'جلد کی سطح پر',
                    'प्रभावित स्थान पर लगाएं' => 'متاثرہ جگہ پر لگائیں',
                    'प्रभावित स्थान पर'      => 'متاثرہ جگہ پر',
                    'मुंह से लेने के लिए'    => 'منہ کے ذریعے لینے کے لیے',
                    'छोटा चम्मच'            => 'چھوٹا چمچ',
                    'बड़ा चम्मच'             => 'بڑا چمچ',
                    'चम्मच'                 => 'چمچ',
                    'गोलियां'               => 'گولیاں',
                    'गोली'                  => 'گولی',
                    'कैप्सूल'               => 'کیپسول',
                    'बूंदें'                => 'قطرے',
                    'बूंद'                  => 'قطرہ',
                    'हफ़्ता'                 => 'ہفتہ',
                    'महीना'                 => 'مہینہ',
                    'साल'                   => 'سال',
                    'दिन'                   => 'دن',
                    'सुबह'                  => 'صبح',
                    'दोपहर'                 => 'دوپہر',
                    'शाम'                   => 'شام',
                    'रात'                   => 'رات',
                ],
            ];
        }

        if (! isset($langPhraseMaps[$code])) {
            return $trimmed;
        }

        return strtr($trimmed, $langPhraseMaps[$code]);
    }
}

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
    function hms_to_local_when(string $when, ?string $dbLocal = null, ?string $lang = null): string
    {
        if ($lang === null && ! hms_is_local_language_enabled()) {
            return '';
        }

        $dbLocalClean = trim((string) $dbLocal);
        if ($dbLocalClean !== '' && $dbLocalClean !== '-') {
            return hms_convert_hindi_medical_to_lang($dbLocalClean, $lang);
        }

        $trimmed = trim($when);
        if ($trimmed === '') {
            return '';
        }

        $upper = strtoupper((string) preg_replace('/\s+/', ' ', $trimmed));
        $staticMap = hms_when_local_map();
        if (isset($staticMap[$upper])) {
            return hms_convert_hindi_medical_to_lang($staticMap[$upper], $lang);
        }

        // Check code before parenthesis e.g. "BB (Before Breakfast)" or "BB - Before Breakfast"
        if (preg_match('/^([A-Z]+)\s*[\(\-–—]/', $upper, $m) === 1) {
            $code = trim($m[1]);
            if (isset($staticMap[$code])) {
                return hms_convert_hindi_medical_to_lang($staticMap[$code], $lang);
            }
        }

        $dbMaps = hms_db_dose_local_maps();
        if (isset($dbMaps['when'][$upper])) {
            return hms_convert_hindi_medical_to_lang($dbMaps['when'][$upper], $lang);
        }

        return '';
    }
}

if (! function_exists('hms_to_local_freq')) {
    function hms_to_local_freq(string $freq, ?string $dbLocal = null, ?string $lang = null): string
    {
        if ($lang === null && ! hms_is_local_language_enabled()) {
            return '';
        }

        $dbLocalClean = trim((string) $dbLocal);
        if ($dbLocalClean !== '' && $dbLocalClean !== '-') {
            return hms_convert_hindi_medical_to_lang($dbLocalClean, $lang);
        }

        $trimmed = trim($freq);
        if ($trimmed === '') {
            return '';
        }

        $upper = strtoupper((string) preg_replace('/\s+/', ' ', $trimmed));
        $staticMap = hms_freq_local_map();
        if (isset($staticMap[$upper])) {
            return hms_convert_hindi_medical_to_lang($staticMap[$upper], $lang);
        }

        if (preg_match('/^([A-Z0-9]+)\s*[\(\-–—]/', $upper, $m) === 1) {
            $code = trim($m[1]);
            if (isset($staticMap[$code])) {
                return hms_convert_hindi_medical_to_lang($staticMap[$code], $lang);
            }
        }

        $dbMaps = hms_db_dose_local_maps();
        if (isset($dbMaps['freq'][$upper])) {
            return hms_convert_hindi_medical_to_lang($dbMaps['freq'][$upper], $lang);
        }
        if (isset($dbMaps['shed'][$upper])) {
            return hms_convert_hindi_medical_to_lang($dbMaps['shed'][$upper], $lang);
        }

        return '';
    }
}

if (! function_exists('hms_to_local_dose')) {
    function hms_to_local_dose(string $dose, ?string $dbLocal = null, ?string $lang = null): string
    {
        if ($lang === null && ! hms_is_local_language_enabled()) {
            return '';
        }

        $dbLocalClean = trim((string) $dbLocal);
        if ($dbLocalClean !== '' && $dbLocalClean !== '-') {
            return hms_convert_hindi_medical_to_lang($dbLocalClean, $lang);
        }

        $trimmed = trim($dose);
        if ($trimmed === '') {
            return '';
        }

        $upper = strtoupper((string) preg_replace('/\s+/', ' ', $trimmed));
        $staticMap = hms_dose_local_map();
        if (isset($staticMap[$upper])) {
            return hms_convert_hindi_medical_to_lang($staticMap[$upper], $lang);
        }

        $dbMaps = hms_db_dose_local_maps();
        if (isset($dbMaps['shed'][$upper])) {
            return hms_convert_hindi_medical_to_lang($dbMaps['shed'][$upper], $lang);
        }

        $hiOut = '';
        // Dynamic numeric/unit dosage patterns across HMS categories
        if (preg_match('/^(\d+(?:\.\d+)?)\s*TAB(?:LET)?S?$/i', $trimmed, $m) === 1) {
            $hiOut = $m[1] . ' गोली';
        } elseif (preg_match('/^(\d+(?:\.\d+)?)\s*CAP(?:SULE)?S?$/i', $trimmed, $m) === 1) {
            $hiOut = $m[1] . ' कैप्सूल';
        } elseif (preg_match('/^(\d+(?:\.\d+)?(?:\s*-\s*\d+(?:\.\d+)?)?)\s*DROPS?$/i', $trimmed, $m) === 1) {
            $hiOut = $m[1] . ($m[1] === '1' ? ' बूंद' : ' बूंदें');
        } elseif (preg_match('/^(\d+(?:\.\d+)?(?:\s*-\s*\d+(?:\.\d+)?)?)\s*PUFFS?$/i', $trimmed, $m) === 1) {
            $hiOut = $m[1] . ' पफ (कश)';
        } elseif (preg_match('/^(\d+(?:\.\d+)?)\s*RESPULES?$/i', $trimmed, $m) === 1) {
            $hiOut = $m[1] . ' रेस्प्यूल';
        } elseif (preg_match('/^(\d+(?:\.\d+)?)\s*SPRAYS?\s+EACH\s+NOSTRIL$/i', $trimmed, $m) === 1) {
            $hiOut = 'दोनों नाक में ' . $m[1] . '-' . $m[1] . ' स्प्रे';
        } elseif (preg_match('/^(\d+(?:\.\d+)?)\s*SPRAYS?$/i', $trimmed, $m) === 1) {
            $hiOut = $m[1] . ' स्प्रे';
        } elseif (preg_match('/^(\d+(?:\.\d+)?)\s*SACHETS?$/i', $trimmed, $m) === 1) {
            $hiOut = $m[1] . ' पाउच';
        } elseif (preg_match('/^(\d+(?:\.\d+)?)\s*SCOOPS?$/i', $trimmed, $m) === 1) {
            $hiOut = $m[1] . ' स्कूप (चम्मच)';
        } elseif (preg_match('/^(\d+(?:\.\d+)?)\s*APPLICATIONS?$/i', $trimmed, $m) === 1) {
            $hiOut = $m[1] . ' बार लगाएं';
        } elseif (preg_match('/^(\d+(?:\.\d+)?)\s*PATCH(?:ES)?$/i', $trimmed, $m) === 1) {
            $hiOut = $m[1] . ' पैच';
        } elseif (preg_match('/^(\d+(?:\.\d+)?)\s*AMP(?:OULE)?S?$/i', $trimmed, $m) === 1) {
            $hiOut = $m[1] . ' एम्प्यूल';
        } elseif (preg_match('/^(\d+(?:\.\d+)?)\s*VIALS?$/i', $trimmed, $m) === 1) {
            $hiOut = $m[1] . ' वायल';
        } elseif (preg_match('/^(\d+(?:\.\d+)?)\s*SUPPOSITOR(?:Y|IES)$/i', $trimmed, $m) === 1) {
            $hiOut = $m[1] . ' सपोजिटरी';
        } elseif (preg_match('/^(\d+(?:\.\d+)?)\s*PESSAR(?:Y|IES)$/i', $trimmed, $m) === 1) {
            $hiOut = $m[1] . ' पेसरी';
        } elseif (preg_match('/^(\d+(?:\.\d+)?)\s*ENEMAS?$/i', $trimmed, $m) === 1) {
            $hiOut = $m[1] . ' एनीमा';
        } elseif (preg_match('/^(\d+(?:\.\d+)?)\s*TSP\s*\((\d+(?:\.\d+)?)\s*ML\)$/i', $trimmed, $m) === 1) {
            $hiOut = $m[1] . ' छोटा चम्मच (' . $m[2] . ' ml)';
        } elseif (preg_match('/^(\d+(?:\.\d+)?)\s*ML\s*\((\d+(?:\.\d+)?)\s*TSP\)$/i', $trimmed, $m) === 1) {
            $hiOut = $m[1] . ' ml (' . $m[2] . ' छोटा चम्मच)';
        } elseif (preg_match('/^(\d+(?:\.\d+)?)\s*TBSP\s*\((\d+(?:\.\d+)?)\s*ML\)$/i', $trimmed, $m) === 1) {
            $hiOut = $m[1] . ' बड़ा चम्मच (' . $m[2] . ' ml)';
        } elseif (preg_match('/^(\d+(?:\.\d+)?)\s*ML\s*\((\d+(?:\.\d+)?)\s*TBSP\)$/i', $trimmed, $m) === 1) {
            $hiOut = $m[1] . ' ml (' . $m[2] . ' बड़ा चम्मच)';
        } elseif (preg_match('/^(\d+(?:\.\d+)?)\s*ML\s+IN\s+HALF\s+CUP\s+WARM\s+WATER$/i', $trimmed, $m) === 1) {
            $hiOut = $m[1] . ' ml आधे कप गुनगुने पानी में';
        }

        if ($hiOut !== '') {
            return hms_convert_hindi_medical_to_lang($hiOut, $lang);
        }

        // Check if remarks map or timing map covers this text
        $remarkMap = hms_remark_local_map();
        if (isset($remarkMap[$upper])) {
            return hms_convert_hindi_medical_to_lang($remarkMap[$upper], $lang);
        }

        return '';
    }
}

if (! function_exists('hms_to_local_where')) {
    function hms_to_local_where(string $where, ?string $dbLocal = null, ?string $lang = null): string
    {
        if ($lang === null && ! hms_is_local_language_enabled()) {
            return '';
        }

        $dbLocalClean = trim((string) $dbLocal);
        if ($dbLocalClean !== '' && $dbLocalClean !== '-') {
            return hms_convert_hindi_medical_to_lang($dbLocalClean, $lang);
        }

        $trimmed = trim($where);
        if ($trimmed === '') {
            return '';
        }

        $upper = strtoupper((string) preg_replace('/\s+/', ' ', $trimmed));
        $staticMap = hms_where_local_map();
        if (isset($staticMap[$upper])) {
            return hms_convert_hindi_medical_to_lang($staticMap[$upper], $lang);
        }

        // Handle long descriptions like "Topical – Applied to skin surface..." or "Intravenous (IV) - Directly..."
        if (preg_match('/^([A-Z\s\(\)]+?)\s*[\-–—]/', $upper, $m) === 1) {
            $prefix = trim($m[1]);
            if (isset($staticMap[$prefix])) {
                return hms_convert_hindi_medical_to_lang($staticMap[$prefix], $lang);
            }
        }

        $dbMaps = hms_db_dose_local_maps();
        if (isset($dbMaps['where'][$upper])) {
            return hms_convert_hindi_medical_to_lang($dbMaps['where'][$upper], $lang);
        }

        return '';
    }
}

if (! function_exists('hms_to_local_days')) {
    function hms_to_local_days(string $days, ?string $lang = null): string
    {
        if ($lang === null && ! hms_is_local_language_enabled()) {
            return '';
        }

        $trimmed = trim($days);
        if ($trimmed === '') {
            return '';
        }
        $hiOut = '';
        if (is_numeric($trimmed)) {
            $n = (int) $trimmed;
            $hiOut = $n > 0 ? ($n . ' दिन') : '';
        } elseif (preg_match('/^(\d+)\s*day/i', $trimmed, $m) === 1) {
            $hiOut = $m[1] . ' दिन';
        } elseif (preg_match('/^(\d+)\s*week/i', $trimmed, $m) === 1) {
            $hiOut = $m[1] . ' हफ़्ता';
        } elseif (stripos($trimmed, 'week') !== false) {
            $hiOut = '1 हफ़्ता';
        } elseif (preg_match('/^(\d+)\s*month/i', $trimmed, $m) === 1) {
            $hiOut = $m[1] . ' महीना';
        } elseif (stripos($trimmed, 'month') !== false) {
            $hiOut = '1 महीना';
        } elseif (preg_match('/^(\d+)\s*year/i', $trimmed, $m) === 1) {
            $hiOut = $m[1] . ' साल';
        }

        return $hiOut !== '' ? hms_convert_hindi_medical_to_lang($hiOut, $lang) : '';
    }
}

if (! function_exists('hms_to_local_remark')) {
    function hms_to_local_remark(string $remark, ?string $lang = null): string
    {
        if ($lang === null && ! hms_is_local_language_enabled()) {
            return '';
        }

        $trimmed = trim($remark);
        if ($trimmed === '') {
            return '';
        }

        $upper = strtoupper((string) preg_replace('/\s+/', ' ', $trimmed));
        $remarkMap = hms_remark_local_map();
        if (isset($remarkMap[$upper])) {
            return hms_convert_hindi_medical_to_lang($remarkMap[$upper], $lang);
        }

        $doseLocal = hms_to_local_dose($trimmed, null, $lang);
        if ($doseLocal !== '') {
            return $doseLocal;
        }

        $whenLocal = hms_to_local_when($trimmed, null, $lang);
        if ($whenLocal !== '') {
            return $whenLocal;
        }

        $whereLocal = hms_to_local_where($trimmed, null, $lang);
        if ($whereLocal !== '') {
            return $whereLocal;
        }

        $freqLocal = hms_to_local_freq($trimmed, null, $lang);
        if ($freqLocal !== '') {
            return $freqLocal;
        }

        $fallback = hms_to_local_text($trimmed, $lang);
        if ($fallback !== '' && mb_strtolower($fallback) !== mb_strtolower($trimmed)) {
            return $fallback;
        }

        return '';
    }
}

if (! function_exists('hms_to_local_text')) {
    /**
     * Phrase-level English-to-Local translator used across HMS for advice, remarks, and directions.
     */
    function hms_to_local_text(string $input, ?string $lang = null): string
    {
        if ($lang === null && ! hms_is_local_language_enabled()) {
            return '';
        }

        $text = trim($input);
        if ($text === '') {
            return '';
        }

        $upper = strtoupper((string) preg_replace('/\s+/', ' ', $text));
        $remarkMap = hms_remark_local_map();
        if (isset($remarkMap[$upper])) {
            return hms_convert_hindi_medical_to_lang($remarkMap[$upper], $lang);
        }
        $doseMap = hms_dose_local_map();
        if (isset($doseMap[$upper])) {
            return hms_convert_hindi_medical_to_lang($doseMap[$upper], $lang);
        }
        $whenMap = hms_when_local_map();
        if (isset($whenMap[$upper])) {
            return hms_convert_hindi_medical_to_lang($whenMap[$upper], $lang);
        }
        $freqMap = hms_freq_local_map();
        if (isset($freqMap[$upper])) {
            return hms_convert_hindi_medical_to_lang($freqMap[$upper], $lang);
        }
        $whereMap = hms_where_local_map();
        if (isset($whereMap[$upper])) {
            return hms_convert_hindi_medical_to_lang($whereMap[$upper], $lang);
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

        if ($translated === $text) {
            return $translated;
        }

        return hms_convert_hindi_medical_to_lang($translated, $lang);
    }
}
