{**
 * @author dotm.it
 * @license MIT (vedi LICENSE)
 *}
<div class="card customer-dotmregistrationuserswitcher">
  <h3 class="card-header"><i class="material-icons">badge</i> {$drus_title|escape:'html':'UTF-8'}</h3>
  <div class="card-body">
    <div class="row mb-1">
      <div class="col-4 text-right">{$drus_title|escape:'html':'UTF-8'}</div>
      <div class="col-8"><strong>{$drus_type|escape:'html':'UTF-8'}</strong></div>
    </div>
    {if $drus_company}
    <div class="row mb-1">
      <div class="col-4 text-right">{$drus_company_label|escape:'html':'UTF-8'}</div>
      <div class="col-8">{$drus_company|escape:'html':'UTF-8'}</div>
    </div>
    {/if}
    {if $drus_vat}
    <div class="row mb-1">
      <div class="col-4 text-right">{$drus_vat_label|escape:'html':'UTF-8'}</div>
      <div class="col-8">{$drus_vat|escape:'html':'UTF-8'}</div>
    </div>
    {/if}
    {if $drus_vies}
    <div class="row mb-1">
      <div class="col-4 text-right">{$drus_vies_label|escape:'html':'UTF-8'}</div>
      <div class="col-8">{$drus_vies|escape:'html':'UTF-8'}</div>
    </div>
    {/if}
  </div>
</div>
