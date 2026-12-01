<?php
/**
 * Testi del modulo (Deutsch).
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

return [
    'field_type' => 'Sie sind',
    'type_private' => 'Privatkunde',
    'type_reseller' => 'Händler',
    'type_company' => 'Unternehmen',
    'field_company' => 'Firmenname',
    'field_vat' => 'USt-IdNr.',
    'title_company' => 'Firmendaten',
    'help_company' => 'Firmenname und USt-IdNr. sind Pflichtfelder.',
    'title_extra' => 'Rechnungsstellung',
    'help_extra' => 'Optionale Rechnungsdaten.',
    'error_type' => 'Bitte wählen Sie den Kundentyp.',
    'error_company' => 'Bitte geben Sie den Firmennamen ein.',
    'error_company_invalid' => 'Der Firmenname enthält ungültige Zeichen.',
    'error_vat' => 'Bitte geben Sie die USt-IdNr. ein.',
    'error_vat_invalid' => 'Die USt-IdNr. ist ungültig. Bitte mit Länderkennung angeben (z. B. DE123456789).',
    'error_vat_vies' => 'Diese USt-IdNr. ist im VIES (EU-Datenbank) nicht aktiv. Bitte Nummer und Länderkennung prüfen.',
];
