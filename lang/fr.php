<?php
/**
 * Testi del modulo (français).
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

return [
    'field_type' => 'Vous êtes',
    'type_private' => 'Particulier',
    'type_reseller' => 'Revendeur',
    'type_company' => 'Entreprise',
    'field_company' => 'Raison sociale',
    'field_vat' => 'N° de TVA',
    'title_company' => 'Données de l’entreprise',
    'help_company' => 'La raison sociale et le numéro de TVA sont obligatoires.',
    'title_extra' => 'Facturation',
    'help_extra' => 'Données de facturation facultatives.',
    'error_type' => 'Choisissez le type de client.',
    'error_company' => 'Saisissez la raison sociale.',
    'error_company_invalid' => 'La raison sociale contient des caractères non valides.',
    'error_vat' => 'Saisissez le numéro de TVA.',
    'error_vat_invalid' => 'Le numéro de TVA n’est pas valide. Indiquez-le avec le préfixe du pays (ex. FR12345678901).',
    'error_vat_vies' => 'Ce numéro de TVA n’est pas actif dans le VIES (base de données UE). Vérifiez le numéro et le préfixe du pays.',
];
