<?php
/**
 * Registration user switcher — nel form cliente chiede se si è privato, rivenditore o azienda
 * e mostra i campi giusti per ciascun tipo (ragione sociale, partita IVA, campi di altri moduli).
 * Facoltativo: reverse charge intracomunitario (IVA a zero su prodotti e spedizione) per i tipi scelti,
 * con partita IVA di un altro Paese UE verificata nel VIES e consegna in un altro Paese UE.
 *
 * @author dotm.it
 * @license MIT (vedi LICENSE)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/DotmRegistrationUserSwitcherTaxManager.php';

class Dotmregistrationuserswitcher extends Module
{
    const TYPES = ['private', 'reseller', 'company'];

    /** Paesi UE (codice ISO del Paese; il prefisso IVA della Grecia è EL) */
    const EU = ['AT', 'BE', 'BG', 'CY', 'CZ', 'DE', 'DK', 'EE', 'ES', 'FI', 'FR', 'GR', 'HR', 'HU', 'IE', 'IT', 'LT', 'LU', 'LV', 'MT', 'NL', 'PL', 'PT', 'RO', 'SE', 'SI', 'SK'];

    const FIELD_TYPE = 'drus_type';

    const CFG_TYPES = 'DOTMREGISTRATIONUSERSWITCHER_TYPES';
    const CFG_DEFAULT = 'DOTMREGISTRATIONUSERSWITCHER_DEFAULT';
    const CFG_COMPANY_TYPES = 'DOTMREGISTRATIONUSERSWITCHER_COMPANY_TYPES';
    const CFG_VAT_CHECK = 'DOTMREGISTRATIONUSERSWITCHER_VAT_CHECK';
    const CFG_EXTRA_FIELDS = 'DOTMREGISTRATIONUSERSWITCHER_EXTRA_FIELDS';
    const CFG_EXTRA_TYPES = 'DOTMREGISTRATIONUSERSWITCHER_EXTRA_TYPES';
    const CFG_GROUP = 'DOTMREGISTRATIONUSERSWITCHER_GROUP_';
    const CFG_COLOR = 'DOTMREGISTRATIONUSERSWITCHER_COLOR';
    const CFG_VIES = 'DOTMREGISTRATIONUSERSWITCHER_VIES';
    const CFG_REVERSE_TYPES = 'DOTMREGISTRATIONUSERSWITCHER_REVERSE_TYPES';

    /** esito VIES della partita IVA appena validata (null: non verificata) */
    protected $lastVies = null;

    /** @var array<int, array|false> */
    protected static $customerCache = [];

    /** @var array<string, array> */
    protected $strings = [];

    public function __construct()
    {
        $this->name = 'dotmregistrationuserswitcher';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'dotm.it';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '1.7.7.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = $this->t('module_name');
        $this->description = $this->t('module_description');
        $this->confirmUninstall = $this->t('confirm_uninstall');
    }

    /* ------------------------------------------------------------------
     * Installazione
     * ------------------------------------------------------------------ */

    public function install()
    {
        $ok = parent::install()
            && $this->installDb()
            && $this->registerHook([
                'additionalCustomerFormFields',
                'validateCustomerFormFields',
                'actionCustomerAccountAdd',
                'actionCustomerAccountUpdate',
                'actionFrontControllerSetMedia',
                'displayAdminCustomers',
                'actionCustomerGridDefinitionModifier',
                'actionCustomerGridQueryBuilderModifier',
                'actionObjectCustomerDeleteAfter',
                'actionTaxManager',   // alias storico: taxManager (TaxManagerFactory chiama hookTaxManager)
                'actionObjectAddressAddBefore',
                'actionObjectAddressUpdateBefore',
            ])
            && Configuration::updateValue(self::CFG_TYPES, implode(',', self::TYPES))
            && Configuration::updateValue(self::CFG_DEFAULT, '')
            && Configuration::updateValue(self::CFG_COMPANY_TYPES, 'reseller')
            && Configuration::updateValue(self::CFG_VAT_CHECK, 1)
            && Configuration::updateValue(self::CFG_EXTRA_FIELDS, '')
            && Configuration::updateValue(self::CFG_EXTRA_TYPES, 'reseller,company')
            && Configuration::updateValue(self::CFG_COLOR, '')
            && Configuration::updateValue(self::CFG_VIES, 1)
            && Configuration::updateValue(self::CFG_REVERSE_TYPES, '');
        foreach (self::TYPES as $type) {
            $ok = $ok && Configuration::updateValue(self::CFG_GROUP . strtoupper($type), 0);
        }

        return $ok;
    }

    protected function installDb()
    {
        return Db::getInstance()->execute('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'dotmregistrationuserswitcher_customer` (
            `id_customer` INT UNSIGNED NOT NULL,
            `type` VARCHAR(16) NOT NULL,
            `vies_valid` TINYINT(1) NOT NULL DEFAULT 0,
            `vies_checked` DATETIME NULL,
            `date_add` DATETIME NOT NULL,
            `date_upd` DATETIME NOT NULL,
            PRIMARY KEY (`id_customer`),
            KEY `type` (`type`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4');
    }

    public function uninstall()
    {
        foreach ([self::CFG_TYPES, self::CFG_DEFAULT, self::CFG_COMPANY_TYPES, self::CFG_VAT_CHECK, self::CFG_EXTRA_FIELDS, self::CFG_EXTRA_TYPES, self::CFG_COLOR, self::CFG_VIES, self::CFG_REVERSE_TYPES] as $key) {
            Configuration::deleteByName($key);
        }
        foreach (self::TYPES as $type) {
            Configuration::deleteByName(self::CFG_GROUP . strtoupper($type));
        }

        return Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'dotmregistrationuserswitcher_customer`')
            && parent::uninstall();
    }

    /* ------------------------------------------------------------------
     * Testi (lang/<iso>.php; per le lingue senza file: inglese, poi italiano)
     * ------------------------------------------------------------------ */

    public function getStrings($idLang = null)
    {
        $iso = $idLang ? Language::getIsoById((int) $idLang) : (isset($this->context->language->iso_code) ? $this->context->language->iso_code : 'en');
        $iso = preg_replace('/[^a-z]/', '', strtolower((string) $iso));
        if (!isset($this->strings[$iso])) {
            $strings = include __DIR__ . '/lang/it.php';
            if ($iso !== 'it') {
                $file = __DIR__ . '/lang/' . $iso . '.php';
                foreach (array_unique([__DIR__ . '/lang/en.php', is_file($file) ? $file : __DIR__ . '/lang/en.php']) as $path) {
                    $local = include $path;
                    $strings = array_merge($strings, is_array($local) ? $local : []);
                }
            }
            $this->strings[$iso] = $strings;
        }

        return $this->strings[$iso];
    }

    public function t($key, $idLang = null)
    {
        $strings = $this->getStrings($idLang);

        return isset($strings[$key]) ? $strings[$key] : $key;
    }

    /* ------------------------------------------------------------------
     * Configurazione
     * ------------------------------------------------------------------ */

    protected function csv($key, $allowed = null)
    {
        $values = array_values(array_filter(array_map('trim', explode(',', (string) Configuration::get($key))), 'strlen'));
        if ($allowed !== null) {
            $values = array_values(array_intersect($values, $allowed));
        }

        return $values;
    }

    public function getEnabledTypes()
    {
        $types = $this->csv(self::CFG_TYPES, self::TYPES);

        return $types ?: self::TYPES;
    }

    public function getCompanyTypes()
    {
        return array_values(array_intersect($this->csv(self::CFG_COMPANY_TYPES, self::TYPES), $this->getEnabledTypes()));
    }

    public function getExtraTypes()
    {
        return array_values(array_intersect($this->csv(self::CFG_EXTRA_TYPES, self::TYPES), $this->getEnabledTypes()));
    }

    public function getExtraFields()
    {
        return array_values(array_filter($this->csv(self::CFG_EXTRA_FIELDS), function ($name) {
            return (bool) preg_match('/^[A-Za-z0-9_\-\[\]]+$/', $name);
        }));
    }

    public function getReverseTypes()
    {
        return array_values(array_intersect($this->csv(self::CFG_REVERSE_TYPES, self::TYPES), $this->getCompanyTypes()));
    }

    /** Paese del negozio (ISO) */
    public static function homeIso()
    {
        return (string) Country::getIsoById((int) Configuration::get('PS_COUNTRY_DEFAULT'));
    }

    public function getColor()
    {
        $color = (string) Configuration::get(self::CFG_COLOR);

        return preg_match('/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', $color) ? $color : '';
    }

    public function getContent()
    {
        $output = '';
        if (Tools::isSubmit('submitDotmregistrationuserswitcher')) {
            $types = [];
            $company = [];
            $extra = [];
            $reverse = [];
            foreach (self::TYPES as $type) {
                if (Tools::getValue('REVERSE_' . $type)) {
                    $reverse[] = $type;
                }
                if (Tools::getValue('TYPES_' . $type)) {
                    $types[] = $type;
                }
                if (Tools::getValue('COMPANY_' . $type)) {
                    $company[] = $type;
                }
                if (Tools::getValue('EXTRA_' . $type)) {
                    $extra[] = $type;
                }
                Configuration::updateValue(self::CFG_GROUP . strtoupper($type), (int) Tools::getValue('GROUP_' . $type));
            }
            if (!$types) {
                $output .= $this->displayError($this->t('error_no_types'));
                $types = self::TYPES;
            }
            $default = (string) Tools::getValue(self::CFG_DEFAULT);
            $color = trim((string) Tools::getValue(self::CFG_COLOR));
            Configuration::updateValue(self::CFG_TYPES, implode(',', $types));
            Configuration::updateValue(self::CFG_DEFAULT, in_array($default, $types, true) ? $default : '');
            Configuration::updateValue(self::CFG_COMPANY_TYPES, implode(',', $company));
            Configuration::updateValue(self::CFG_EXTRA_TYPES, implode(',', $extra));
            Configuration::updateValue(self::CFG_VAT_CHECK, (int) Tools::getValue(self::CFG_VAT_CHECK));
            Configuration::updateValue(self::CFG_VIES, (int) Tools::getValue(self::CFG_VIES));
            Configuration::updateValue(self::CFG_REVERSE_TYPES, implode(',', array_intersect($reverse, $company)));
            Configuration::updateValue(self::CFG_EXTRA_FIELDS, preg_replace('/[^A-Za-z0-9_\-\[\],]/', '', str_replace(' ', '', (string) Tools::getValue(self::CFG_EXTRA_FIELDS))));
            Configuration::updateValue(self::CFG_COLOR, preg_match('/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', $color) ? $color : '');
            $output .= $this->displayConfirmation($this->t('saved'));
        }

        return $output . $this->renderForm();
    }

    protected function renderForm()
    {
        $typeOptions = [];
        foreach (self::TYPES as $type) {
            $typeOptions[] = ['id' => $type, 'name' => $this->t('type_' . $type)];
        }
        $groups = [['id_group' => 0, 'name' => $this->t('cfg_group_none')]];
        foreach (Group::getGroups((int) $this->context->language->id) as $group) {
            $groups[] = ['id_group' => (int) $group['id_group'], 'name' => $group['name']];
        }
        $defaults = [['id' => '', 'name' => $this->t('cfg_default_none')]];
        foreach ($typeOptions as $option) {
            $defaults[] = $option;
        }

        $inputs = [
            ['type' => 'checkbox', 'label' => $this->t('cfg_types'), 'name' => 'TYPES', 'desc' => $this->t('cfg_types_desc'),
                'values' => ['query' => $typeOptions, 'id' => 'id', 'name' => 'name']],
            ['type' => 'select', 'label' => $this->t('cfg_default'), 'name' => self::CFG_DEFAULT, 'desc' => $this->t('cfg_default_desc'),
                'options' => ['query' => $defaults, 'id' => 'id', 'name' => 'name']],
            ['type' => 'checkbox', 'label' => $this->t('cfg_company'), 'name' => 'COMPANY', 'desc' => $this->t('cfg_company_desc'),
                'values' => ['query' => $typeOptions, 'id' => 'id', 'name' => 'name']],
            ['type' => 'switch', 'label' => $this->t('cfg_vat_check'), 'name' => self::CFG_VAT_CHECK, 'is_bool' => true, 'desc' => $this->t('cfg_vat_check_desc'),
                'values' => [['id' => 'vat_on', 'value' => 1, 'label' => $this->t('yes')], ['id' => 'vat_off', 'value' => 0, 'label' => $this->t('no')]]],
            ['type' => 'switch', 'label' => $this->t('cfg_vies'), 'name' => self::CFG_VIES, 'is_bool' => true, 'desc' => $this->t('cfg_vies_desc'),
                'values' => [['id' => 'vies_on', 'value' => 1, 'label' => $this->t('yes')], ['id' => 'vies_off', 'value' => 0, 'label' => $this->t('no')]]],
            ['type' => 'checkbox', 'label' => $this->t('cfg_reverse'), 'name' => 'REVERSE', 'desc' => $this->t('cfg_reverse_desc'),
                'values' => ['query' => $typeOptions, 'id' => 'id', 'name' => 'name']],
            ['type' => 'text', 'label' => $this->t('cfg_extra_fields'), 'name' => self::CFG_EXTRA_FIELDS, 'desc' => $this->t('cfg_extra_fields_desc')],
            ['type' => 'checkbox', 'label' => $this->t('cfg_extra_types'), 'name' => 'EXTRA', 'desc' => $this->t('cfg_extra_types_desc'),
                'values' => ['query' => $typeOptions, 'id' => 'id', 'name' => 'name']],
        ];
        foreach (self::TYPES as $type) {
            $inputs[] = ['type' => 'select', 'label' => sprintf($this->t('cfg_group'), $this->t('type_' . $type)), 'name' => 'GROUP_' . $type,
                'desc' => $type === 'private' ? '' : $this->t('cfg_group_desc'),
                'options' => ['query' => $groups, 'id' => 'id_group', 'name' => 'name']];
        }
        $inputs[] = ['type' => 'color', 'label' => $this->t('cfg_color'), 'name' => self::CFG_COLOR, 'desc' => $this->t('cfg_color_desc')];

        $values = [
            self::CFG_DEFAULT => (string) Configuration::get(self::CFG_DEFAULT),
            self::CFG_VAT_CHECK => (int) Configuration::get(self::CFG_VAT_CHECK),
            self::CFG_VIES => (int) Configuration::get(self::CFG_VIES),
            self::CFG_EXTRA_FIELDS => (string) Configuration::get(self::CFG_EXTRA_FIELDS),
            self::CFG_COLOR => $this->getColor(),
        ];
        $enabled = $this->getEnabledTypes();
        $company = $this->csv(self::CFG_COMPANY_TYPES, self::TYPES);
        $extra = $this->csv(self::CFG_EXTRA_TYPES, self::TYPES);
        $reverse = $this->csv(self::CFG_REVERSE_TYPES, self::TYPES);
        foreach (self::TYPES as $type) {
            $values['REVERSE_' . $type] = in_array($type, $reverse, true);
            $values['TYPES_' . $type] = in_array($type, $enabled, true);
            $values['COMPANY_' . $type] = in_array($type, $company, true);
            $values['EXTRA_' . $type] = in_array($type, $extra, true);
            $values['GROUP_' . $type] = (int) Configuration::get(self::CFG_GROUP . strtoupper($type));
        }

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->default_form_language = (int) $this->context->language->id;
        $helper->submit_action = 'submitDotmregistrationuserswitcher';
        $helper->fields_value = $values;

        return $helper->generateForm([['form' => [
            'legend' => ['title' => $this->t('cfg_title'), 'icon' => 'icon-user'],
            'input' => $inputs,
            'submit' => ['title' => $this->t('save')],
        ]]]);
    }

    /* ------------------------------------------------------------------
     * Dati
     * ------------------------------------------------------------------ */

    public function getCustomerType($idCustomer)
    {
        if (!(int) $idCustomer) {
            return '';
        }
        $type = Db::getInstance()->getValue('SELECT `type` FROM `' . _DB_PREFIX_ . 'dotmregistrationuserswitcher_customer` WHERE `id_customer` = ' . (int) $idCustomer);

        return in_array($type, self::TYPES, true) ? $type : '';
    }

    protected function saveCustomerType($idCustomer, $type)
    {
        if (!(int) $idCustomer || !in_array($type, self::TYPES, true)) {
            return false;
        }
        $now = date('Y-m-d H:i:s');
        // esito VIES: aggiornato solo se la partita IVA è stata appena verificata
        $vies = $this->lastVies === null ? '' : ', `vies_valid` = ' . (int) $this->lastVies . ', `vies_checked` = \'' . pSQL($now) . '\'';
        if (!in_array($type, $this->getCompanyTypes(), true)) {
            $vies = ', `vies_valid` = 0';
        }
        unset(self::$customerCache[(int) $idCustomer]);

        return Db::getInstance()->execute('INSERT INTO `' . _DB_PREFIX_ . 'dotmregistrationuserswitcher_customer` (`id_customer`, `type`, `vies_valid`, `vies_checked`, `date_add`, `date_upd`)
            VALUES (' . (int) $idCustomer . ', \'' . pSQL($type) . '\', ' . (int) $this->lastVies . ', ' . ($this->lastVies === null ? 'NULL' : '\'' . pSQL($now) . '\'') . ', \'' . pSQL($now) . '\', \'' . pSQL($now) . '\')
            ON DUPLICATE KEY UPDATE `type` = VALUES(`type`), `date_upd` = VALUES(`date_upd`)' . $vies);
    }

    /** riga del modulo per il cliente (tipo + esito VIES), con cache per richiesta */
    protected function getCustomerRow($idCustomer)
    {
        $idCustomer = (int) $idCustomer;
        if (!$idCustomer) {
            return false;
        }
        if (!array_key_exists($idCustomer, self::$customerCache)) {
            self::$customerCache[$idCustomer] = Db::getInstance()->getRow('SELECT `type`, `vies_valid`, `vies_checked` FROM `' . _DB_PREFIX_ . 'dotmregistrationuserswitcher_customer` WHERE `id_customer` = ' . $idCustomer) ?: false;
        }

        return self::$customerCache[$idCustomer];
    }

    /** il cliente ha diritto al reverse charge (tipo configurato + partita IVA UE verificata nel VIES) */
    public function isReverseChargeCustomer($idCustomer)
    {
        $row = $this->getCustomerRow($idCustomer);

        return $row && in_array($row['type'], $this->getReverseTypes(), true) && (int) $row['vies_valid'] === 1;
    }

    /** Paese della partita IVA dal prefisso (EL = Grecia); senza prefisso: Paese del negozio */
    public static function vatCountry($vat)
    {
        if (!preg_match('/^[A-Z]{2}/', $vat)) {
            return self::homeIso();
        }
        $cc = substr($vat, 0, 2);

        return $cc === 'EL' ? 'GR' : $cc;
    }

    /**
     * Verifica nel VIES (servizio della Commissione UE).
     * true = valida, false = non valida, null = servizio non raggiungibile.
     */
    public static function checkVies($vat)
    {
        $url = 'https://ec.europa.eu/taxation_customs/vies/rest-api/ms/' . rawurlencode(substr($vat, 0, 2)) . '/vat/' . rawurlencode(substr($vat, 2));
        $body = false;
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_HTTPHEADER => ['Accept: application/json']]);
            $body = curl_exec($ch);
            if ((int) curl_getinfo($ch, CURLINFO_HTTP_CODE) !== 200) {
                $body = false;
            }
            curl_close($ch);
        } else {
            $body = @Tools::file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8, 'header' => "Accept: application/json\r\n"]]));
        }
        $data = $body ? json_decode($body, true) : null;
        if (!is_array($data) || !array_key_exists('isValid', $data)) {
            return null;
        }
        if (!$data['isValid'] && isset($data['userError']) && !in_array($data['userError'], ['VALID', 'INVALID', 'INVALID_INPUT'], true)) {
            return null;   // MS_UNAVAILABLE, TIMEOUT, ...: lo Stato membro non risponde
        }

        return (bool) $data['isValid'];
    }

    protected function submittedType()
    {
        $type = (string) Tools::getValue(self::FIELD_TYPE);

        return in_array($type, $this->getEnabledTypes(), true) ? $type : '';
    }

    /** partita IVA senza spazi, punti e trattini, in maiuscolo */
    public static function normalizeVat($vat)
    {
        return strtoupper(preg_replace('/[\s.\-\/]+/', '', (string) $vat));
    }

    /**
     * Partita IVA: per l'Italia (11 cifre, con o senza "IT") anche la cifra di controllo;
     * per gli altri Paesi UE il formato generico (prefisso di 2 lettere + 8-12 caratteri).
     */
    public static function isValidVat($vat)
    {
        if (preg_match('/^(IT)?(\d{11})$/', $vat, $m)) {
            $d = $m[2];
            $sum = 0;
            for ($i = 0; $i < 10; ++$i) {
                $n = (int) $d[$i];
                if ($i % 2) {
                    $n *= 2;
                    if ($n > 9) {
                        $n -= 9;
                    }
                }
                $sum += $n;
            }

            return $d !== '00000000000' && (10 - $sum % 10) % 10 === (int) $d[10];
        }

        return strlen($vat) <= 14 && (bool) preg_match('/^[A-Z]{2}[0-9A-Z]{8,12}$/', $vat);
    }

    /* ------------------------------------------------------------------
     * Form cliente (registrazione, dati personali, checkout)
     * ------------------------------------------------------------------ */

    public function hookAdditionalCustomerFormFields($params)
    {
        $types = $this->getEnabledTypes();
        $customer = $this->context->customer;
        $current = '';
        if (Validate::isLoadedObject($customer) && !$customer->is_guest) {
            $current = $this->getCustomerType($customer->id);
            if (!$current) {
                $current = trim((string) $customer->company) !== '' && $this->getCompanyTypes() ? $this->getCompanyTypes()[0] : 'private';
            }
        }
        if (!$current && count($types) === 1) {
            $current = $types[0];
        }
        if (!$current) {
            $current = (string) Configuration::get(self::CFG_DEFAULT);
        }

        $type = (new FormField())
            ->setName(self::FIELD_TYPE)
            ->setType('select')
            ->setLabel($this->t('field_type'))
            ->setRequired(true);
        foreach ($types as $value) {
            $type->addAvailableValue($value, $this->t('type_' . $value));
        }
        if (in_array($current, $types, true)) {
            $type->setValue($current);
        }

        $mine = [$type];
        if ($this->getCompanyTypes()) {
            // stessi nomi dei campi del cliente: PrestaShop li legge e li salva da solo
            $company = (new FormField())
                ->setName('company')
                ->setType('text')
                ->setLabel($this->t('field_company'))
                ->setMaxLength(255);
            $vat = (new FormField())
                ->setName('siret')
                ->setType('text')
                ->setLabel($this->t('field_vat'))
                ->setMaxLength(14);
            if (method_exists($company, 'setAutocompleteAttribute')) {
                $company->setAutocompleteAttribute('organization');
            }
            $mine[] = $company;
            $mine[] = $vat;
        }

        $keyed = [];
        foreach ($mine as $field) {
            $field->moduleName = $this->name;
            $keyed[$this->name . '_' . $field->getName()] = $field;
        }

        // PrestaShop 8 passa i campi per riferimento: i nostri vanno in cima al form
        if (isset($params['fields']) && is_array($params['fields'])) {
            if ($this->getCompanyTypes()) {
                unset($params['fields']['company'], $params['fields']['siret']);   // modalità B2B: restano solo i nostri
            }
            $params['fields'] = $keyed + $params['fields'];

            return [];
        }

        // versioni precedenti: vengono aggiunti in fondo, il JavaScript li sposta in cima
        return array_values($keyed);
    }

    public function hookValidateCustomerFormFields($params)
    {
        $fields = [];
        foreach ($params['fields'] as $field) {
            $fields[$field->getName()] = $field;
        }
        if (!isset($fields[self::FIELD_TYPE])) {
            return $params['fields'];
        }
        $type = (string) $fields[self::FIELD_TYPE]->getValue();
        if (!in_array($type, $this->getEnabledTypes(), true)) {
            $fields[self::FIELD_TYPE]->addError($this->t('error_type'));

            return $params['fields'];
        }

        $needsCompany = in_array($type, $this->getCompanyTypes(), true);
        if (isset($fields['company'])) {
            $value = trim((string) $fields['company']->getValue());
            if (!$needsCompany) {
                $fields['company']->setValue('');
            } elseif ($value === '') {
                $fields['company']->addError($this->t('error_company'));
            } elseif (!Validate::isGenericName($value)) {
                $fields['company']->addError($this->t('error_company_invalid'));
            } else {
                $fields['company']->setValue($value);
            }
        }
        if (isset($fields['siret'])) {
            $value = self::normalizeVat($fields['siret']->getValue());
            if (!$needsCompany) {
                $fields['siret']->setValue('');
            } elseif ($value === '') {
                $fields['siret']->addError($this->t('error_vat'));
            } elseif (strlen($value) > 14 || (Configuration::get(self::CFG_VAT_CHECK) && !self::isValidVat($value))) {
                $fields['siret']->addError($this->t('error_vat_invalid'));
            } else {
                $fields['siret']->setValue($value);
                // partita IVA di un altro Paese UE: verifica nel VIES (serve per il reverse charge)
                $country = self::vatCountry($value);
                $this->lastVies = false;
                if (Configuration::get(self::CFG_VIES) && $country !== self::homeIso() && in_array($country, self::EU, true)) {
                    $vies = self::checkVies($value);
                    if ($vies === false) {
                        $this->lastVies = null;
                        $fields['siret']->addError($this->t('error_vat_vies'));
                    } else {
                        $this->lastVies = $vies === true;
                        if ($vies === null) {
                            PrestaShopLogger::addLog($this->name . ': VIES non raggiungibile per ' . $value . ', reverse charge sospeso fino alla prossima verifica', 2);
                        }
                    }
                }
            }
        }

        return $params['fields'];
    }

    public function hookActionCustomerAccountAdd($params)
    {
        if (empty($params['newCustomer']) || !($type = $this->submittedType())) {
            return;
        }
        $customer = $params['newCustomer'];
        $this->saveCustomerType($customer->id, $type);

        // gruppo clienti del tipo: solo alla registrazione, mai quando il cliente cambia tipo da solo
        $idGroup = (int) Configuration::get(self::CFG_GROUP . strtoupper($type));
        if ($idGroup && !$customer->is_guest && Validate::isLoadedObject(new Group($idGroup))) {
            $customer->addGroups([$idGroup]);
            $customer->id_default_group = $idGroup;
            $customer->update();
        }
    }

    public function hookActionCustomerAccountUpdate($params)
    {
        if (!empty($params['customer']) && ($type = $this->submittedType())) {
            $this->saveCustomerType($params['customer']->id, $type);
        }
    }

    public function hookActionObjectCustomerDeleteAfter($params)
    {
        if (!empty($params['object']->id)) {
            Db::getInstance()->delete('dotmregistrationuserswitcher_customer', 'id_customer = ' . (int) $params['object']->id);
        }
    }

    /** IVA a zero per il cliente in reverse charge, con consegna in un altro Paese UE */
    public function hookTaxManager($params)
    {
        $address = isset($params['address']) ? $params['address'] : null;
        if (!($address instanceof Address) || !(int) $address->id_customer || !(int) $address->id_country || !$this->getReverseTypes()) {
            return false;
        }
        $iso = Country::getIsoById((int) $address->id_country);
        if (!$iso || $iso === self::homeIso() || !in_array($iso, self::EU, true) || !in_array(self::homeIso(), self::EU, true)) {
            return false;
        }
        if (!$this->isReverseChargeCustomer($address->id_customer)) {
            return false;
        }

        return new DotmRegistrationUserSwitcherTaxManager();
    }

    public function hookActionTaxManager($params)
    {
        return $this->hookTaxManager($params);
    }

    /** indirizzi dei tipi aziendali: ragione sociale e partita IVA prese dal cliente, per le fatture */
    public function hookActionObjectAddressAddBefore($params)
    {
        $this->fillAddressCompany(isset($params['object']) ? $params['object'] : null);
    }

    public function hookActionObjectAddressUpdateBefore($params)
    {
        $this->fillAddressCompany(isset($params['object']) ? $params['object'] : null);
    }

    protected function fillAddressCompany($address)
    {
        if (!($address instanceof Address) || !(int) $address->id_customer || !($this->context->controller instanceof FrontController)) {
            return;
        }
        $row = $this->getCustomerRow($address->id_customer);
        if (!$row || !in_array($row['type'], $this->getCompanyTypes(), true)) {
            return;
        }
        $customer = new Customer((int) $address->id_customer);
        if (trim((string) $address->company) === '' && $customer->company) {
            $address->company = $customer->company;
        }
        if (trim((string) $address->vat_number) === '' && $customer->siret) {
            $address->vat_number = $customer->siret;
        }
    }

    public function hookActionFrontControllerSetMedia()
    {
        $page = isset($this->context->controller->php_self) ? $this->context->controller->php_self : '';
        if (!in_array($page, ['registration', 'authentication', 'identity', 'order', 'order-confirmation'], true)) {
            return;
        }
        $boxes = [];
        if ($this->getCompanyTypes()) {
            $boxes[] = ['fields' => ['company', 'siret'], 'types' => $this->getCompanyTypes(), 'required' => true,
                'title' => $this->t('title_company'), 'help' => $this->t('help_company'), 'cls' => 'drus-box--company'];
        }
        if ($this->getExtraFields() && $this->getExtraTypes()) {
            $boxes[] = ['fields' => $this->getExtraFields(), 'types' => $this->getExtraTypes(), 'required' => false,
                'title' => $this->t('title_extra'), 'help' => $this->t('help_extra'), 'cls' => 'drus-box--extra'];
        }
        Media::addJsDef(['dotmregistrationuserswitcher' => ['field' => self::FIELD_TYPE, 'boxes' => $boxes, 'color' => $this->getColor()]]);
        $this->context->controller->registerStylesheet('dotmregistrationuserswitcher', 'modules/' . $this->name . '/views/css/front.css', ['media' => 'all', 'priority' => 150]);
        $this->context->controller->registerJavascript('dotmregistrationuserswitcher', 'modules/' . $this->name . '/views/js/front.js', ['position' => 'bottom', 'priority' => 150]);
    }

    /* ------------------------------------------------------------------
     * Back office
     * ------------------------------------------------------------------ */

    public function hookDisplayAdminCustomers($params)
    {
        $idCustomer = (int) $params['id_customer'];
        $customer = new Customer($idCustomer);
        $type = $this->getCustomerType($idCustomer);
        $this->context->smarty->assign([
            'drus_title' => $this->t('admin_title'),
            'drus_type' => $type ? $this->t('type_' . $type) : $this->t('admin_unknown'),
            'drus_company_label' => $this->t('field_company'),
            'drus_vat_label' => $this->t('field_vat'),
            'drus_company' => (string) $customer->company,
            'drus_vat' => (string) $customer->siret,
            'drus_vies_label' => $this->t('admin_vies'),
            'drus_vies' => $this->adminViesText($idCustomer),
        ]);

        return $this->display(__FILE__, 'views/templates/hook/admin_customer.tpl');
    }

    protected function adminViesText($idCustomer)
    {
        $row = $this->getCustomerRow($idCustomer);
        if (!$row || !$this->getReverseTypes() || !in_array($row['type'], $this->getReverseTypes(), true)) {
            return '';
        }
        if ((int) $row['vies_valid'] === 1) {
            return $this->t('admin_vies_ok') . ($row['vies_checked'] ? ' (' . Tools::displayDate($row['vies_checked']) . ')' : '');
        }

        return $row['vies_checked'] ? $this->t('admin_vies_ko') : $this->t('admin_vies_none');
    }

    public function hookActionCustomerGridDefinitionModifier($params)
    {
        $class = 'PrestaShop\\PrestaShop\\Core\\Grid\\Column\\Type\\DataColumn';
        if (!class_exists($class)) {
            return;
        }
        $columns = $params['definition']->getColumns();
        $column = (new $class('drus_type'))
            ->setName($this->t('admin_column'))
            ->setOptions(['field' => 'drus_type']);
        try {
            $columns->addAfter('email', $column);
        } catch (Exception $e) {
            $columns->add($column);
        }
    }

    public function hookActionCustomerGridQueryBuilderModifier($params)
    {
        $case = 'CASE drus.`type`';
        foreach (self::TYPES as $value) {
            $case .= ' WHEN \'' . pSQL($value) . '\' THEN \'' . pSQL($this->t('type_' . $value)) . '\'';
        }
        $case .= ' ELSE \'\' END';
        $params['search_query_builder']
            ->addSelect($case . ' AS drus_type')
            ->leftJoin('c', _DB_PREFIX_ . 'dotmregistrationuserswitcher_customer', 'drus', 'drus.id_customer = c.id_customer');
    }
}
