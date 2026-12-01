<p align="center"><img src="logo.svg" width="96" alt="dotmregistrationuserswitcher"></p>

# dotmregistrationuserswitcher — Tipo di cliente in registrazione per PrestaShop

Modulo PrestaShop che aggiunge al form cliente la domanda **«Sei: Privato / Rivenditore / Azienda»** e mostra i campi giusti per ciascun tipo. Per esempio, al rivenditore chiede ragione sociale e partita IVA, mentre al privato lascia solo i campi standard di PrestaShop.

> *English summary: PrestaShop module that adds a "You are: private customer / reseller / company" choice to the customer form (registration, personal information, checkout) and shows the right fields for each type: company name and VAT number (validated) only for the types that need them, and optional fields from other modules (e.g. e-invoicing) only for business types. Optional intra-EU reverse charge: for the chosen types, with a VAT number from another EU country verified in VIES and delivery to another EU country, no VAT is charged on products and shipping. The type is stored per customer, shown in the back-office customer list and customer page, and can assign a customer group at registration. Texts in Italian, English, German and French.*

## Funzionalità

- **Campo «Sei»** in cima al form cliente: in registrazione, nei dati personali dell'account e nel checkout. I tipi disponibili sono Privato, Rivenditore e Azienda; si sceglie quali offrire e quale preselezionare.
- **Ragione sociale e partita IVA** solo per i tipi configurati (di serie: Rivenditore), in un riquadro che compare quando si sceglie il tipo. Per quei tipi i campi sono obbligatori; per gli altri restano nascosti, non vengono inviati e vengono svuotati.
  - I dati vanno nei campi nativi del cliente (`company` e `siret`), visibili anche agli altri moduli.
- **Controllo della partita IVA**, disattivabile:
  - Italia: 11 cifre, con o senza «IT», con verifica della cifra di controllo;
  - altri Paesi UE: prefisso del Paese + 8-12 caratteri.

  Spazi, punti e trattini vengono tolti e le lettere passano in maiuscolo.
- **Verifica nel VIES** (archivio UE delle partite IVA), disattivabile, per le partite IVA di un Paese UE diverso da quello del negozio: se la partita IVA non risulta attiva, la registrazione viene rifiutata.
- **Reverse charge intracomunitario**, facoltativo e spento di serie. Per i tipi scelti, se la partita IVA è di un altro Paese UE ed è verificata nel VIES e la consegna è in un altro Paese UE, l'IVA non viene applicata a prodotti e spedizione. Gli altri clienti pagano l'IVA come da regole del negozio (per esempio quella del loro Paese).
- **Ragione sociale e partita IVA sugli indirizzi** dei tipi aziendali, copiate dal cliente quando crea un indirizzo, così finiscono in fattura.
- **Campi di altri moduli** (per esempio PEC e codice destinatario di un modulo di fatturazione elettronica): si indicano i nomi dei campi e il modulo li raggruppa in un riquadro, visibile solo ai tipi scelti (di serie: Rivenditore e Azienda).
- **Gruppo clienti per tipo**, facoltativo, assegnato alla registrazione.
- **Back office**: colonna «Tipo» nell'elenco clienti e riquadro con tipo, ragione sociale e partita IVA nella scheda cliente.
- **Aspetto neutro** (grigi), adatto a qualsiasi tema, con un colore d'accento configurabile.
- **Testi** in italiano, inglese, tedesco e francese; per le altre lingue si usa l'inglese.

## Requisiti

- PrestaShop 1.7.7 o superiore (provato su 8.2)
- PHP 7.2 o superiore

## Installazione

1. Scarica lo ZIP da GitHub (*Code → Download ZIP*).
2. Lo ZIP si scompatta in una cartella `ps_registration_user_switcher-main`: **rinominala in `dotmregistrationuserswitcher`** e rifai lo ZIP di quella cartella.
3. In back office: *Moduli → Gestione moduli → Carica un modulo* e scegli lo ZIP.

In alternativa copia la cartella `dotmregistrationuserswitcher` in `modules/` e installa il modulo dalla lista.

## Configurazione

In *Moduli → Gestione moduli → Registration user switcher → Configura*:

| Opzione | Di serie | Che cosa fa |
|---|---|---|
| Tipi disponibili | tutti e tre | i tipi tra cui il cliente può scegliere |
| Tipo preselezionato | nessuno | se vuoto, il cliente deve scegliere |
| Chiedono ragione sociale e partita IVA | Rivenditore | per questi tipi i due campi sono obbligatori |
| Controlla la partita IVA | sì | formato e cifra di controllo (vedi sopra) |
| Verifica nel VIES | sì | partite IVA di altri Paesi UE controllate nel VIES |
| Reverse charge per | nessuno | tipi a cui non si applica l'IVA nelle cessioni intracomunitarie (vedi sotto) |
| Campi di altri moduli | vuoto | nomi dei campi separati da virgola, es. `pec,codice_sdi` |
| Tipi che vedono i campi di altri moduli | Rivenditore, Azienda | per gli altri tipi restano nascosti |
| Gruppo clienti per tipo | nessuno | assegnato e reso predefinito alla registrazione |
| Colore d'accento | vuoto (grigio) | bordo dei riquadri |

Il nome di un campo si trova nell'attributo `name` dell'input, nel codice della pagina di registrazione.

## Reverse charge

Quando lo attivi per un tipo (per esempio Rivenditore), il modulo azzera l'IVA, cioè applica un calcolatore senza imposte attraverso l'hook `actionTaxManager` di PrestaShop, solo se valgono tutte e quattro le condizioni:

1. il cliente è di quel tipo;
2. la sua partita IVA è di un Paese UE diverso da quello del negozio (*Internazionale → Localizzazione → Paese predefinito*);
3. la partita IVA è stata verificata nel VIES alla registrazione o all'ultimo salvataggio dei dati personali;
4. l'indirizzo usato per le tasse (di solito quello di consegna) è in un Paese UE diverso da quello del negozio.

In tutti gli altri casi valgono le regole di tassazione del negozio.

Va bene se le regole di tassazione del negozio applicano già l'aliquota del Paese di destinazione (OSS) per i privati.

Se alla registrazione il VIES non risponde, la registrazione passa ma il reverse charge resta sospeso, e il back office lo segnala. Basta che il cliente risalvi i suoi dati personali per ripetere la verifica.

> È una scelta fiscale: le diciture in fattura (per esempio «inversione contabile», art. 41 D.L. 331/1993 o art. 138 Direttiva 2006/112/CE) e gli elenchi Intrastat sono da concordare con il commercialista. Il modulo si occupa solo del calcolo dell'IVA nel negozio.

## Dopo l'installazione

- Apri la pagina di registrazione e prova i tre tipi.
- I clienti registrati prima dell'installazione non hanno un tipo: nella scheda cliente compare «Non indicato». Quando aprono i dati personali vedono preselezionato «Privato», oppure il primo tipo con ragione sociale se il loro account ha già una ragione sociale; il tipo viene salvato al primo salvataggio.
- **Gruppi e prezzi riservati:** il tipo lo dichiara il cliente. Se il gruppo di un tipo dà prezzi o sconti riservati, controlla i nuovi clienti di quel gruppo. Il gruppo viene assegnato solo alla registrazione: se in seguito il cliente cambia tipo dal suo account, i gruppi restano quelli che sono.

## Personalizzazione

- Classi CSS: `.drus-type` (gruppo del campo «Sei»), `.drus-box` (riquadri), `.drus-box--company`, `.drus-box--extra`, `.drus-box__title`, `.drus-box__help`.
- Variabile CSS: `--drus-accent` (colore d'accento).
- Il campo del tipo si chiama `drus_type`; i valori sono `private`, `reseller` e `company`.
- Testi: `lang/it.php` (riferimento), `lang/en.php`, `lang/de.php`, `lang/fr.php`. Per aggiungere una lingua crea `lang/<iso>.php` con le stesse chiavi; le chiavi mancanti vengono prese dall'inglese.

## Struttura

```
dotmregistrationuserswitcher/
├── dotmregistrationuserswitcher.php   modulo: hook del form cliente, validazione, VIES, reverse charge, configurazione, back office
├── classes/DotmRegistrationUserSwitcherTaxManager.php   calcolatore senza imposte (reverse charge)
├── lang/                              testi (it, en, de, fr)
├── views/js/front.js                  riquadri e campi visibili secondo il tipo
├── views/css/front.css                stile neutro
├── views/templates/hook/admin_customer.tpl   riquadro nella scheda cliente
├── upgrade/                           script di aggiornamento
├── logo.svg, logo.png
└── LICENSE
```

Dati: tabella `ps_dotmregistrationuserswitcher_customer` (cliente → tipo, esito e data della verifica VIES). Ragione sociale e partita IVA sono nei campi `company` e `siret` della tabella dei clienti.

## Aggiornamento e disinstallazione

- **Aggiornamento**: carica lo ZIP della nuova versione. Le modifiche al database o alla configurazione sono in `upgrade/upgrade-x.y.z.php` e partono da sole. Non serve reinstallare.
- **Disinstallazione**: cancella la tabella del modulo e la sua configurazione. Ragione sociale e partita IVA restano sui clienti.

## Licenza

Rilasciato con licenza [MIT](LICENSE).

## Autore

Sviluppato da [dotm.it](https://dotm.it)
