# Stack tecnico di VA Tracker

VA Tracker usa Laravel per il dominio dei PAC, le Actions e la persistenza. Blade, Livewire e Tailwind CSS gestiscono la presentazione nella stessa applicazione. Composer e npm fissano le dipendenze nei rispettivi lockfile.

## 1. Runtime e dipendenze

| Componente | Versione bloccata | Ruolo |
| --- | --- | --- |
| PHP | 8.4 richiesto | Runtime di sviluppo locale. |
| Laravel | 13.40.0 | Framework, Eloquent, autenticazione, autorizzazioni e transazioni. |
| Filament | 5.11.1 | Dipendenza PHP mantenuta; i suoi provider non vengono scoperti. |
| Livewire | 4.4.8 | Gestioni interattive di PAC, investimenti, titoli e quotazioni. |
| Tailwind CSS | 4.3.4 | Token di tema e stili dell’interfaccia. |
| Vite | 8.3.6 | Build del CSS e del font locale. |
| `lorisleiva/laravel-actions` | 2.13.0 | Operazioni applicative riutilizzabili. |
| `spatie/laravel-data` | 4.23.1 | Input tipizzati delle operazioni e risultati del calcolo. |
| `cknow/laravel-money` | 8.5.0 | Oggetti monetari e cast degli importi interi. |
| Laravel AI | 1.3.0 | SDK per possibili funzionalità applicative future. |
| Laravel MCP | 1.1.2 | Base per eventuali strumenti MCP dell'applicazione. |
| Laravel Boost | 2.10.4, sviluppo | Strumenti e contesto MCP per lo sviluppo. |

Il provider Livewire è registrato in `bootstrap/providers.php`. I provider Filament restano esclusi dalla discovery. Il layout e i componenti condivisi si trovano in `resources/views/components`. Il tema in `resources/css/app.css` centralizza tipografia, colori e stati interattivi. I componenti Livewire usano le Actions e i servizi PHP del dominio e condividono la sessione Laravel.

La palette usa il cobalto (`#244ba9`) per azioni, collegamenti e focus e la grafite (`#292e37`) per la navigazione. Il verde evidenzia l’avanzamento verso l’obiettivo nella scheda della posizione. Il rame accompagna i riepiloghi di configurazione del PAC. Nel flusso di acquisto le schede sono bianche e l’azzurro chiaro (`#eaf0fd`) evidenzia la stima. Quotazioni, capitale e importi effettivi usano il testo scuro su fondi neutri. L’ambra segnala i mesi da registrare e gli avvisi del calcolo. Le ombre separano i pannelli dal fondo. Le transizioni brevi rispettano la preferenza per il movimento ridotto.

## 2. Operazioni applicative

Le operazioni del prodotto sono Actions Laravel distinte per gestione dei titoli e delle quotazioni, apertura di un PAC, registrazione mensile, correzione o eliminazione dell'ultima rilevazione, creazione del successore e gestione della configurazione. Ogni scrittura verifica nuovamente le regole sul server; input e risultati sono descritti con Data object.

Il calcolatore VA è indipendente dalla presentazione e riutilizzabile dalle operazioni. Le formule sono deterministiche e verificabili con gli [scenari documentati](scenari.md). Il salvataggio mensile rilegge lo stato prima di scrivere. Rilevazione, eventuale primo blocco della configurazione e aggiornamento ammesso della quotazione condivisa fanno parte della stessa transazione.

La correzione e l'eliminazione verificano in transazione che la rilevazione scelta sia ancora l'ultima di un PAC attivo. La correzione ricalcola la fotografia a partire dal saldo precedente senza cambiare la quotazione condivisa; l'eliminazione ripristina i saldi precedenti e conserva quotazione e blocco di configurazione. La creazione del successore chiude il predecessore e trasferisce i saldi nella stessa transazione. Vincoli univoci e rilettura dello stato impediscono successori duplicati o scritture basate su uno stato superato.

## 3. Importi e prezzi unitari

Gli importi in EUR sono memorizzati in interi `BIGINT` nelle unità minime della valuta, usando `cknow/laravel-money` e `MoneyIntegerCast`. Gli importi che possono essere negativi, come il risultato teorico VA, usano interi con segno. La conversione tra euro ricevuti e centesimi persistiti è esplicita.

Il prezzo unitario conserva sei decimali come intero `BIGINT` con scala `1.000.000`, distinto dai cast monetari a centesimi.

| Valore | Intero persistito |
| --- | ---: |
| 750,00 € | 75000 centesimi |
| −200,00 € | −20000 centesimi |
| 93,53 € | 93530000, scala prezzo |
| 123,318456 € | 123318456, scala prezzo |

I calcoli usano interi e controllo preventivo di overflow tramite `App\Support\Decimal`, senza conversioni intermedie a `float`. La precisione a sei decimali viene mantenuta fino ai risultati monetari finali. Le quote si arrotondano all'intero più vicino, con metà all'intero superiore per i valori non negativi; gli importi finali si arrotondano ai centesimi con metà verso l'alto.

## 4. Database

Lo sviluppo locale usa SQLite; la produzione usa MySQL. Eloquent e le migration Laravel gestiscono la persistenza. Lo [schema fisico concordato](struttura-dati.md#6-schema-fisico-dellmvp) usa le tabelle `instruments`, `plans` e `investments` insieme a `users` e alle tabelle tecniche.

Lo schema applica chiavi esterne restrittive, ticker univoco, unicità di PAC/periodo e del successore, indici per le query principali e controlli locali ai record. `plans.configuration_locked_at` conserva il blocco della configurazione. Quote e costo correnti si ricavano dall’ultima operazione o dall’apertura. La liquidità virtuale si ricava dall’ultima rilevazione o dall’apertura. I saldi non sono duplicati su `plans`. Le registrazioni conservano le fotografie dei risultati, incluse le segnalazioni determinate prima dell'arrotondamento.

Un eventuale passaggio tra database comprende schema, trasferimento dei dati e verifica dei saldi; non è la sola modifica della connessione. Il database locale e i dati personali restano fuori dal versionamento. Backup e ripristino tecnico sono distinti dalle funzioni applicative di esportazione.

## 5. Coerenza e storico

L'applicazione e il database applicano insieme questi vincoli:

- una sola rilevazione per PAC e periodo;
- modifica ammessa soltanto per l'ultima rilevazione cronologica di un PAC attivo;
- storico dei PAC chiusi in sola lettura;
- creazione del successore e chiusura del predecessore nella stessa transazione;
- continuità dei saldi senza doppio conteggio;
- sostituzione del contributo alla liquidità virtuale durante la correzione dell'ultima rilevazione.

Ogni rilevazione conserva gli input e una fotografia dei risultati necessari allo storico. Gli aggiornamenti del solo prezzo restano distinti dalle registrazioni e non contribuiscono alla liquidità virtuale. La concorrenza SQLite usa transazioni `IMMEDIATE` con attesa fino a cinque secondi; lo stato viene riletto dopo l'acquisizione del blocco di scrittura.

## 6. Convenzioni Laravel

Il provider applicativo configura date immutabili, controlli Eloquent in ambiente non produttivo, protezione dai comandi distruttivi in produzione e messaggi estesi per le eccezioni HTTP. Le Actions preparano esplicitamente i campi da salvare; validazione e autorizzazioni rimangono responsabilità delle operazioni applicative.

## 7. Strumenti e verifiche

Pest è il framework dei test; Laravel Pint formatta il PHP. I test coprono calcoli VA, precisione economica, vincoli e autorizzazioni, continuità dei saldi, transazioni e assenza di scritture parziali. Le verifiche dei dati usano SQLite; in caso di modifica del database di produzione, i comportamenti rilevanti vanno verificati anche su MySQL.

Laravel Boost resta una dipendenza di sviluppo. Laravel AI SDK e Laravel MCP sono mantenuti per eventuali funzioni future; provider AI, modelli e credenziali verranno configurati solo quando saranno introdotte le relative funzioni.

## 8. Setup locale

Servono PHP 8.4 o successivo compatibile con Composer e Node.js 22.12 o successivo per gli asset.

```bash
composer install
npm ci
npm run build
```

`composer setup` prepara `.env`, genera la chiave applicativa e applica le migrazioni locali. Eseguire i test con:

```bash
php artisan test
```

L’accesso rapido «Accedi come admin» è disponibile in locale fuori produzione. Usa l’account di sviluppo esistente `test@example.com`. Impostare `DEV_ADMIN_EMAIL` in `.env` per scegliere un account diverso.

## 9. Deploy sulla VPS

Il branch `main` di `daveersn/Va-Tracker` è la fonte del deploy. Un timer `systemd` sulla VPS controlla gli aggiornamenti circa ogni 30 secondi quando il servizio è inattivo. Il deploy gira con l'utente di sistema `va-tracker`. La produzione usa PHP 8.5, PHP-FPM 8.5 e MySQL; PHP 8.4 è richiesto dal progetto per lo sviluppo locale.

| Componente | Percorso sulla VPS |
| --- | --- |
| Script di deploy | `/home/va-tracker/deploy.sh` |
| Servizio e timer | `/etc/systemd/system/va-tracker-deploy.service` e `/etc/systemd/system/va-tracker-deploy.timer` |
| Directory dell'applicazione | `/home/va-tracker/va-tracker.daviderosina.com/app` |
| Configurazione e file persistenti | `.env`, `app/` e `logs/` nella directory `shared/` accanto ad `app/` |
| Commit pubblicato | `.deploy/deployed` accanto ad `app/` |
| Virtual host Nginx | `/etc/nginx/sites-available/va-tracker.daviderosina.com.conf` |
| Pool PHP-FPM | `/etc/php/8.5/fpm/pool.d/va-tracker.conf` |

La copia del progetto è [`deploy.sh`](../deploy.sh). Lo script estrae il commit, installa le dipendenze Composer, genera una chiave temporanea ed esegue Pest. Poi installa le dipendenze PHP di produzione e compila gli asset con `npm ci` e `npm run build` prima di mettere il sito in manutenzione. Sincronizza l’app, il CSS e i font compilati, applica le migrazioni e rigenera le cache prima di riaprire il sito. Node.js e npm devono essere disponibili sulla VPS per la build.

Se la copia, una migrazione o la rigenerazione delle cache fallisce, il sito resta in manutenzione fino a un deploy riuscito. Il journal contiene il commit e il punto di errore:

```bash
journalctl -u va-tracker-deploy.service -f
systemctl list-timers --all va-tracker-deploy.timer
```

Per installare o aggiornare lo script sulla VPS:

```bash
scp ./deploy.sh va-tracker@188.245.249.97:deploy.sh.new && \
  ssh va-tracker@188.245.249.97 \
    'bash -n "$HOME/deploy.sh.new" && chmod 700 "$HOME/deploy.sh.new" && mv -fT -- "$HOME/deploy.sh.new" "$HOME/deploy.sh"'
```

### Backup e ripristino del database

Lo scheduler Laravel prevede un backup la domenica alle 03:30 UTC, ogni 14 giorni a partire dal 13 dicembre 2026. Spatie scrive uno ZIP con schema e dati MySQL nel prefisso `va-tracker/prod/` del bucket R2 privato. Dopo un upload riuscito, `backup:clean` rimuove le copie più vecchie di 49 giorni e conserva sempre la più recente. Con esecuzioni regolari rimangono quattro copie. Gli errori di backup o pulizia usano il mailer dell'applicazione.

#### Attivazione sulla VPS

1. Verificare che il PHP CLI del deploy abbia l'estensione ZIP, che `mysqldump` sia disponibile e compatibile con il server e che le tabelle dell'app usino InnoDB. Annotare fuori dalla VPS le versioni esatte del server e del client MySQL, il charset e la collation del database.
2. Nel file `shared/.env` impostare `BACKUP_R2_BUCKET`, `BACKUP_R2_ENDPOINT` (per un bucket UE, `https://<account-id>.eu.r2.cloudflarestorage.com`), `BACKUP_R2_ACCESS_KEY_ID` e `BACKUP_R2_SECRET_ACCESS_KEY`. Usare un token limitato al bucket, con accesso per scrivere, elencare e cancellare gli archivi. Impostare `BACKUP_NOTIFICATION_EMAIL` e un trasporto mail che invii realmente le notifiche. Impostare `DB_BACKUP_ENABLED=true` e rigenerare la cache della configurazione con il PHP del deploy.
3. Installare le unità seguenti. Il servizio usa lo stesso lock del deploy, così le migrazioni non si sovrappongono al dump. Se il lock rimane occupato per più di dieci secondi nel minuto previsto, l'esecuzione di quel minuto viene saltata.

`/etc/systemd/system/va-tracker-schedule.service`

```ini
[Unit]
Description=VA Tracker Laravel scheduler

[Service]
Type=oneshot
User=va-tracker
UMask=0077
WorkingDirectory=/home/va-tracker/va-tracker.daviderosina.com/app
ExecStart=/usr/bin/flock -w 10 -E 75 /home/va-tracker/va-tracker.daviderosina.com/.deploy/deploy.lock /usr/bin/php8.5 artisan schedule:run --no-interaction
SuccessExitStatus=75
```

`/etc/systemd/system/va-tracker-schedule.timer`

```ini
[Unit]
Description=Run the VA Tracker Laravel scheduler each minute

[Timer]
OnCalendar=*-*-* *:*:00
AccuracySec=1s

[Install]
WantedBy=timers.target
```

```bash
sudo systemctl daemon-reload
sudo systemctl enable --now va-tracker-schedule.timer
systemctl list-timers --all va-tracker-schedule.timer
journalctl -u va-tracker-schedule.service
```

Il controllo è locale alla VPS. Se il server è spento o Artisan non si avvia, Spatie non può spedire l'email.

#### Ripristino su un MySQL separato

1. Da un altro computer accedere al bucket attraverso l'account Cloudflare o un token di sola lettura conservato fuori dalla VPS. Scaricare lo ZIP più recente, oppure quello precedente alla modifica da recuperare.
2. Estrarre il file SQL e importarlo in un database vuoto su un MySQL separato della versione annotata all'attivazione, con charset e collation compatibili. Creare il database e l'utente applicativo prima dell'import. Il comando `mysql -h HOST_SEPARATO -u UTENTE -p DATABASE_VUOTO < dump.sql` chiede la password senza metterla sulla riga di comando.
3. Riprendere da GitHub un commit compatibile con le migrazioni presenti nella copia e ricostruire l'app con i lockfile e il setup di deploy descritto sopra. Recuperare gli accessi e i valori necessari di `shared/.env`, inclusa `APP_KEY`, dal gestore password. Configurare il nuovo database, lasciare il backup disattivato nell'ambiente di recupero e verificare che siano leggibili PAC, storico e movimenti, incluso SWDA se presente nella copia.

## 10. Riferimenti tecnici

- [Release e supporto Laravel 13](https://laravel.com/docs/13.x/releases).
- [Laravel Actions](https://packagist.org/packages/lorisleiva/laravel-actions) e [Laravel Data](https://packagist.org/packages/spatie/laravel-data).
- [Laravel Money e relativi cast](https://github.com/cknow/laravel-money#casts).
- [Laravel AI SDK](https://laravel.com/docs/13.x/ai-sdk), [Laravel Boost](https://laravel.com/docs/13.x/boost) e [Laravel MCP](https://laravel.com/docs/13.x/mcp).
