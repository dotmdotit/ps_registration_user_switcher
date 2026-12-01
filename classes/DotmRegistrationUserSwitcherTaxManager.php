<?php
/**
 * Calcolatore senza imposte per le cessioni intracomunitarie in reverse charge
 * (cliente con partita IVA UE verificata nel VIES, consegna in un altro Paese UE).
 *
 * @author dotm.it
 * @license MIT (vedi LICENSE)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class DotmRegistrationUserSwitcherTaxManager implements TaxManagerInterface
{
    public static function isAvailableForThisAddress(Address $address)
    {
        return true;
    }

    public function getTaxCalculator()
    {
        return new TaxCalculator([]);
    }
}
