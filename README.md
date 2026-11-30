# VA Tracker

Dashboard personale per tracciare piani di accumulo in value averaging (VA).

Il progetto registra gli investimenti effettuati, calcola le quantità proposte dal VA e confronta il valore dei titoli con un obiettivo mensile cumulativo. Non prevede vendite: gli importi teorici negativi alimentano un contatore di **liquidità virtuale**, separato dal patrimonio e dai calcoli delle rate successive.

## Stato del progetto

Il repository contiene il backend Laravel e l’interfaccia Blade, Livewire e Tailwind CSS. L’app permette di consultare i PAC, gestire titoli e quotazioni e registrare gli acquisti mensili con un’anteprima del calcolo.

## Documentazione

- [Funzionamento concordato](docs/funzionamento.md): terminologia, calcoli, registrazioni, liquidità virtuale, avvio e prosecuzione dei PAC, vincoli sullo storico e dettagli ancora da definire.
- [Esempi e scenari funzionali](docs/scenari.md): casi numerici e comportamenti attesi da usare come riferimento durante la progettazione e l'implementazione.
- [Stack tecnico](docs/stack-tecnico.md): componenti, persistenza, precisione dei dati economici, convenzioni Laravel e strumenti di sviluppo.
- [Deploy sulla VPS](docs/stack-tecnico.md#deploy-sulla-vps).
- [Struttura dati](docs/struttura-dati.md): titolo condiviso, PAC, situazione di apertura, rilevazioni mensili e quotazioni.

La specifica funzionale è il riferimento per le regole del prodotto. Gli esempi la illustrano senza introdurre regole aggiuntive.

## Sviluppo

Servono PHP 8.4 o successivo compatibile con Composer e Node.js 22.12 o successivo per la build. Configurare il backend con `composer setup`, poi eseguire `npm ci` e `npm run build`. Usare `vendor/bin/pest` per i test.

## Percorso di lavoro

1. Usare la specifica funzionale e lo schema dati come riferimenti per le regole del dominio.
2. Evolvere il backend PHP mantenendo calcoli e operazioni applicative verificabili con i test.

## Riferimenti

Il brainstorming iniziale ha utilizzato il foglio personale `PAC - SWDA - Value Averaging.xlsx`. Il file è un riferimento per comprendere il metodo utilizzato: le regole concordate in seguito prevalgono sulle formule del foglio. Il file originale e i dati personali non sono inclusi nel repository.
