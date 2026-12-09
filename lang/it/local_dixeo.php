<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Language strings for the Dixeo plugin.
 *
 * @package    local_dixeo
 * @copyright  2025 Edunao SAS (contact@edunao.com)
 * @author     Pierre FACQ <pierre.facq@edunao.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['account_frozen_warning'] = 'Il tuo account è congelato per saldo crediti insufficiente. Aggiungi crediti per continuare a usare le funzionalità Dixeo AI.';
$string['account_suspended_warning'] = 'Il tuo account è stato sospeso. Contatta il supporto Dixeo per assistenza.';
$string['api_configuration'] = 'Configurazione API';
$string['api_configuration_desc'] = 'Configurare la connessione all\'API Dixeo AI.';
$string['api_error'] = 'Errore API: {$a}';
$string['api_key'] = 'Chiave API';
$string['api_key_desc'] = 'La tua chiave API Dixeo. Ottienila dalla dashboard Dixeo.';
$string['api_key_not_configured'] = 'La chiave API Dixeo non è configurata. Configurala nelle impostazioni del plugin.';
$string['api_url'] = 'URL API';
$string['api_url_desc'] = 'URL base per l\'API Dixeo. Deve usare HTTPS (predefinito: https://api.dixeo.com).';
$string['assign_submission_empty'] = 'Non c\'è ancora contenuto della consegna da analizzare.';
$string['assign_submission_no_readable_files'] = 'Non sono stati trovati file analizzabili. Formati supportati: PDF, testo semplice (.txt). Caricare file in uno di questi formati.';
$string['assign_submission_some_files_not_readable'] = 'Non è stato possibile analizzare i seguenti file (formato non supportato o errore di lettura): {$a}.';
$string['assign_submission_unsupported'] = 'Per l\'analisi sono supportate solo le consegne di testo online e di file. Questa attività non ha abilitato nessuna delle due.';
$string['assign_ux_authorship_final_incomplete'] = 'La valutazione finale di paternità richiede il punteggio di confidenza iniziale, le domande e le risposte.';
$string['assign_ux_authorship_mode_invalid'] = 'Modalità di paternità non valida. Usare confidence, quiz o final.';
$string['assign_ux_result_invalid'] = 'L\'IA ha proposto una valutazione che non corrisponde alla configurazione di valutazione di questo compito, quindi non è stata usata.';
$string['assign_ux_result_missing'] = 'La risposta dell\'IA era assente o incompleta.';
$string['assign_ux_submission_invalid'] = '{$a}';
$string['cachedef_coursetemplates'] = 'Modelli di struttura del corso memorizzati nella cache dall\'API Dixeo';
$string['cachedef_installedplugintypes'] = 'Tipi di plugin attività installati memorizzati nella cache per la generazione Dixeo';
$string['cachedef_moduletypes'] = 'Tipi di modulo memorizzati nella cache dall\'API Dixeo';
$string['configure_api'] = 'Configura API';
$string['consent_close'] = 'Chiudi';
$string['consent_continue'] = 'Continua';
$string['consent_error_terms_required'] = 'Seleziona entrambe le caselle prima di continuare.';
$string['consent_error_version'] = 'Queste condizioni sono state aggiornate. Leggi la versione attuale e continua di nuovo.';
$string['consent_exit'] = 'Esci';
$string['consent_manage'] = 'Condizioni e privacy di Dixeo';
$string['consent_manage_intro'] = 'Rileggi le condizioni d\'uso e l\'informativa sulla privacy, oppure revoca la tua accettazione.';
$string['consent_privacy_body'] = 'Questa informativa spiega come vengono usati i tuoi dati personali quando Dixeo è attivo, come richiesto dagli articoli 13 e 14 del GDPR. Leggerla non costituisce, di per sé, un consenso.

Chi è responsabile. {$a->sitename}, l\'organizzazione che gestisce questo sito, è il titolare del trattamento: decide perché e come vengono usati i tuoi dati personali. Contatto: {$a->contact}. Dixeo, che fornisce i plugin e i servizi di IA, è il responsabile del trattamento per conto del titolare. Questo sito invia dati all\'API Dixeo all\'indirizzo {$a->apiurl} affinché Dixeo possa fornire le funzioni descritte nelle condizioni d\'uso. Le copie remote sono conservate secondo il contratto tra {$a->sitename} e Dixeo. Questo sito non può eliminare quelle copie remote tramite gli strumenti privacy di Moodle. Per domande sui servizi di Dixeo, contatta contact@dixeo.com.

Dati che questo sito memorizza o invia, come dichiarati all\'API privacy di Moodle:

- Il tuo identificativo utente Moodle, inviato con le richieste che avvii
- I messaggi che scrivi al tutor, le istruzioni e il testo visibile della pagina, perché il tutor possa rispondere nel contesto della pagina
- Titoli e riassunti di corsi, sezioni e attività; prompt; immagini di origine; e file del corso, compreso il testo estratto dai pacchetti SCORM, caricati per la generazione, la modifica delle immagini o la sincronizzazione dei file
- Nomi, descrizioni e definizioni di struttura dei modelli di corso memorizzati sull\'API Dixeo
- Identificativi dei lavori, tipi di operazione, importi dei crediti e il corso o l\'attività a cui appartiene ogni lavoro
- Prompt delle immagini e stato del lavoro. I record locali dei lavori sulle immagini vengono eliminati 7 giorni dopo la fine del lavoro
- La lingua che scegli per i quiz e le lezioni generati dal tutor
- L\'identificativo utente e l\'ora registrati quando qualcuno attiva o disattiva la sincronizzazione dei file di un corso

Base giuridica. Fornire tutoraggio, generazione, immagini, sincronizzazione dei file, contabilità dei crediti e analisi d\'uso del tutor è necessario per eseguire le condizioni d\'uso (articolo 6, paragrafo 1, lettera b). Conservare registri operativi per sicurezza, supporto e contabilità dei crediti è nel legittimo interesse di {$a->sitename} (articolo 6, paragrafo 1, lettera f).

Destinatari. I tuoi dati sono condivisi con l\'API Dixeo e, per i report sui crediti, con il personale che questo sito ha autorizzato. I report sull\'uso del tutor sono visibili solo al personale autorizzato.

Trasferimenti internazionali. I dati sono inviati all\'API Dixeo indicata sopra. Qualsiasi trasferimento fuori dal tuo paese, e le garanzie applicabili, sono stabiliti nel contratto tra {$a->sitename} e Dixeo. Questo sito non può vedere né descrivere il meccanismo di trasferimento stesso.

Conservazione. I record locali dei lavori sulle immagini sono conservati per 7 giorni dopo la fine del lavoro. Gli altri record locali restano finché esiste il tuo account e vengono rimossi quando i tuoi dati personali sono cancellati in Moodle. La conservazione remota segue il contratto tra {$a->sitename} e Dixeo.

I tuoi diritti. Puoi chiedere a {$a->sitename} accesso, rettifica, cancellazione, limitazione o una copia portabile dei tuoi dati e puoi opporti al trattamento basato sul legittimo interesse. Puoi anche proporre reclamo a un\'autorità di controllo. Se questo sito ha gli strumenti privacy di Moodle, usali per contattare il responsabile della protezione dei dati.

Accettazione delle condizioni. Accetti le condizioni d\'uso per aprire un corso in cui Dixeo è attivo. Le analisi d\'uso del tutor saranno registrate. Se non accetti, scegli Esci.

Uso dell\'IA. Dixeo usa l\'IA per redigere risposte del tutor, contenuti del corso e immagini. Se un docente lo attiva, produce anche suggerimenti di revisione o valutazione dei compiti per le persone del corso. Qualsiasi voto che {$a->sitename} considera definitivo è controllato dal docente e dalle regole di valutazione proprie di questo sito.

I tuoi dati non sono usati per il marketing.';
$string['consent_privacy_contact_admin'] = 'l\'amministratore del sito';
$string['consent_privacy_dataprotection'] = 'Apri le tue richieste di privacy';
$string['consent_privacy_heading'] = 'Informativa sulla privacy';
$string['consent_processing_body'] = 'Dixeo registra analisi d\'uso del tutor: il numero di messaggi, quiz di esercitazione e lezioni che crei, la modalità del tutor, il corso, l\'attività e l\'ora. Il testo dei tuoi messaggi non è memorizzato in questi record. Il personale autorizzato può vedere le cifre nei report sull\'uso del tutor.';
$string['consent_processing_checkbox'] = 'Il mio uso del tutor (numero di messaggi, modalità, corsi, attività e orari, senza il testo dei messaggi) sarà registrato per analisi e report di utilizzo.';
$string['consent_processing_heading'] = 'Analisi d\'uso';
$string['consent_review'] = 'Rivedi';
$string['consent_save_processing'] = 'Salva';
$string['consent_saved_processing'] = 'La tua scelta sulle analisi è stata salvata.';
$string['consent_status_accepted'] = 'Hai accettato le condizioni d\'uso (versione {$a->version}) il {$a->time}. Le analisi d\'uso del tutor saranno registrate (versione {$a->processingversion}) dal {$a->processingtime}.';
$string['consent_status_processing_off'] = 'Le analisi d\'uso del tutor non vengono registrate.';
$string['consent_status_processing_on'] = 'Le analisi d\'uso del tutor saranno registrate (versione {$a->version}) dal {$a->time}.';
$string['consent_status_terms_accepted'] = 'Hai accettato le condizioni d\'uso (versione {$a->version}) il {$a->time}.';
$string['consent_status_terms_none'] = 'Non hai accettato le condizioni d\'uso attuali. Un corso in cui Dixeo è attivo te lo chiederà prima che tu possa continuare.';
$string['consent_terms_body'] = 'Queste condizioni sono un contratto tra te e {$a->sitename}, l\'organizzazione che gestisce questo sito. Si applicano ogni volta che usi Dixeo in un corso.

Dixeo, il fornitore dei plugin e dei servizi di IA usati su questo sito, offre tutoraggio con IA, generazione di contenuti, generazione di immagini, sincronizzazione dei file del corso e contabilità dei crediti nei corsi in cui è attivo. Continuando, accetti di usare queste funzioni secondo queste condizioni.

Non devi inviare contenuti illeciti né contenuti che non hai il diritto di condividere. Il risultato dell\'IA può essere incompleto o inesatto. Sei responsabile di come lo usi, compreso qualsiasi lavoro che consegni per il corso.

Dixeo può non essere disponibile se il servizio è sospeso o se i crediti sono esauriti. La sincronizzazione dei file e i lavori di IA dipendono dalla disponibilità del servizio Dixeo.

Se non accetti, scegli Esci. Non potrai entrare in questo corso finché Dixeo è attivo. Puoi revocare la tua accettazione in qualsiasi momento nella configurazione di Dixeo, sotto Le mie preferenze, e il corso te la chiederà di nuovo. La revoca non elimina il lavoro del corso che hai già creato.

Versione del documento {$a->version}.';
$string['consent_terms_checkbox'] = 'Ho letto e accetto le condizioni d\'uso e prendo atto dell\'informativa sulla privacy.';
$string['consent_terms_heading'] = 'Condizioni d\'uso';
$string['consent_title'] = 'Condizioni d\'uso e informativa sulla privacy';
$string['consent_withdraw_confirm'] = 'La revoca ritira la tua accettazione delle condizioni d\'uso. Le analisi d\'uso del tutor già registrate vengono eliminate. Un corso in cui Dixeo è attivato te le chiederà di nuovo.';
$string['consent_withdraw_confirm_title'] = 'Revocare l\'accettazione?';
$string['consent_withdraw_terms'] = 'Revoca';
$string['consent_withdrawn_terms'] = 'La tua accettazione delle condizioni d\'uso è stata revocata. Un corso Dixeo te la chiederà di nuovo.';
$string['content_image_failed'] = 'Si è verificato un errore';
$string['content_image_generating'] = 'Generazione...';
$string['contentimagetitlefallback'] = 'Immagine di contenuto';
$string['credit_action_assign_authorship_confidence'] = 'Stima di autenticità compito';
$string['credit_action_assign_authorship_evaluation'] = 'Valutazione quiz di autenticità compito';
$string['credit_action_assign_authorship_quiz'] = 'Quiz di autenticità compito';
$string['credit_action_assign_grade'] = 'Valutazione compito con IA';
$string['credit_action_assign_review'] = 'Revisione compito';
$string['credit_action_course_structure'] = 'Struttura del corso';
$string['credit_action_edit_module'] = 'Modifica modulo';
$string['credit_action_fill_module'] = 'Compila modulo';
$string['credit_action_generate_module'] = 'Genera modulo';
$string['credit_action_image_edit'] = 'Modifica immagine';
$string['credit_action_image_generate'] = 'Genera immagine';
$string['credit_action_module_edit'] = 'Modifica modulo';
$string['credit_action_module_fill'] = 'Compila modulo';
$string['credit_action_module_generate'] = 'Genera modulo';
$string['credit_action_tutor'] = 'Messaggio tutor';
$string['credit_action_tutor_message'] = 'Messaggio tutor';
$string['credit_action_tutor_synthesis'] = 'Sintesi delle conversazioni degli studenti';
$string['credit_action_unknown'] = 'Azione sconosciuta';
$string['credit_balance'] = 'Saldo crediti';
$string['credit_component_block_dixeo_designer'] = 'Progettista corsi';
$string['credit_component_block_dixeo_modulegen'] = 'Generatore moduli';
$string['credit_component_block_dixeo_tutor'] = 'Tutor studenti';
$string['credit_component_filter_dixeo_imageeditor'] = 'Editor immagini';
$string['credit_component_local_dixeo'] = 'Nucleo Dixeo';
$string['credit_component_local_dixeo_editor'] = 'Editor contenuti';
$string['credit_component_plagiarism_dixeo'] = 'UX dei compiti';
$string['credit_component_unknown'] = 'Sconosciuto';
$string['credit_context_site'] = 'Sito';
$string['credit_information'] = 'Informazioni sui crediti';
$string['credit_moduletype_assign'] = 'Compito';
$string['credit_moduletype_glossary'] = 'Glossario';
$string['credit_moduletype_h5pactivity'] = 'Attività H5P';
$string['credit_moduletype_label'] = 'Etichetta';
$string['credit_moduletype_page'] = 'Pagina';
$string['credit_moduletype_quiz'] = 'Quiz';
$string['credit_moduletype_simplequiz2'] = 'Quiz semplice';
$string['credit_moduletype_slideshow'] = 'Presentazione';
$string['credit_report_apply_filters'] = 'Applica filtri';
$string['credit_report_breakdown'] = 'Crediti per modulo';
$string['credit_report_column_action'] = 'Azione';
$string['credit_report_column_course'] = 'Corso: Attività';
$string['credit_report_column_credits'] = 'Crediti';
$string['credit_report_column_date'] = 'Data';
$string['credit_report_column_module'] = 'Componente';
$string['credit_report_column_user'] = 'Utente';
$string['credit_report_filter_action'] = 'Azione';
$string['credit_report_filter_component'] = 'Componente';
$string['credit_report_filter_course'] = 'Corso';
$string['credit_report_filter_course_placeholder'] = 'Cerca corsi…';
$string['credit_report_filter_moduletype'] = 'Tipo attività';
$string['credit_report_filter_placeholder'] = 'Cerca o seleziona…';
$string['credit_report_filter_user'] = 'Utente';
$string['credit_report_filter_user_placeholder'] = 'Cerca utenti…';
$string['credit_report_filters'] = 'Filtri';
$string['credit_report_histogram'] = 'Crediti nel tempo';
$string['credit_report_kpi_courses'] = 'Totale corsi';
$string['credit_report_kpi_credits'] = 'Totale crediti';
$string['credit_report_kpi_rows'] = 'Totale transazioni';
$string['credit_report_kpi_users'] = 'Totale utenti';
$string['credit_report_last_synced'] = 'Ultima sincronizzazione: {$a}';
$string['credit_report_link_desc'] = 'Richiede la capacità local/dixeo:manage o local/dixeo:viewusage a livello di sito. Il report e l\'export includono nomi di utenti e corsi su tutto il sito.';
$string['credit_report_never_synced'] = 'Mai sincronizzato';
$string['credit_report_next_period'] = 'Periodo successivo';
$string['credit_report_no_rows'] = 'Nessun record di utilizzo crediti per il periodo e i filtri selezionati.';
$string['credit_report_period'] = 'Periodo';
$string['credit_report_prev_period'] = 'Periodo precedente';
$string['credit_report_range_too_long'] = 'Gli intervalli di date personalizzati non possono superare un anno.';
$string['credit_report_refresh'] = 'Aggiorna ora';
$string['credit_report_reset_filters'] = 'Reimposta';
$string['credit_report_summary'] = 'Riepilogo';
$string['credit_report_sync_busy'] = 'L\'utilizzo dei crediti è in fase di sincronizzazione. Ricarica la pagina tra un minuto per vedere i dati più recenti.';
$string['credit_report_sync_done'] = 'L\'utilizzo dei crediti è sincronizzato.';
$string['credit_report_sync_failed'] = 'Impossibile sincronizzare l\'utilizzo dei crediti. Il report mostra i dati salvati il {$a}.';
$string['credit_report_sync_failed_never'] = 'Impossibile sincronizzare l\'utilizzo dei crediti. Non è ancora stato sincronizzato alcun dato.';
$string['credit_report_sync_throttled'] = 'L\'utilizzo dei crediti è stato sincronizzato meno di un minuto fa.';
$string['credit_report_view_custom'] = 'Intervallo personalizzato';
$string['credit_report_view_month'] = 'Mese';
$string['credit_report_view_week'] = 'Settimana';
$string['credit_usage_report_nav'] = 'Utilizzo crediti Dixeo';
$string['credit_user_unknown'] = 'Sconosciuto';
$string['credits'] = 'crediti';
$string['current_balance'] = 'Saldo attuale';
$string['current_balance_desc'] = 'Il tuo saldo crediti Dixeo attuale. I crediti sono usati per le operazioni IA.';
$string['day_fri'] = 'Ven';
$string['day_mon'] = 'Lun';
$string['day_sat'] = 'Sab';
$string['day_sun'] = 'Dom';
$string['day_thu'] = 'Gio';
$string['day_tue'] = 'Mar';
$string['day_wed'] = 'Mer';
$string['description'] = 'Descrizione';
$string['designerstructurevalidate_aggregate_prefix_section'] = 'Sezione {$a->section}, attività {$a->module}:';
$string['designerstructurevalidate_aggregate_prefix_section_only'] = 'Sezione {$a->section}:';
$string['designerstructurevalidate_course_summary_too_long'] = 'Il riepilogo del corso è troppo lungo (massimo {$a->max} caratteri).';
$string['designerstructurevalidate_course_title_required'] = 'Il titolo del corso è un campo obbligatorio.';
$string['designerstructurevalidate_course_title_too_long'] = 'Il titolo del corso deve contenere al massimo {$a->max} caratteri.';
$string['designerstructurevalidate_fill_instructions_too_long'] = 'Le istruzioni inviate all\'IA sono troppo lunghe (massimo {$a->max} caratteri).';
$string['designerstructurevalidate_instructions_api_min'] = 'Le istruzioni devono contenere almeno {$a->min} caratteri.';
$string['designerstructurevalidate_invalid_root'] = 'I dati della struttura del corso non sono validi.';
$string['designerstructurevalidate_module_instructions_required'] = 'Le istruzioni per l\'IA sono obbligatorie (almeno {$a->min} caratteri).';
$string['designerstructurevalidate_module_instructions_too_long'] = 'Le istruzioni sono troppo lunghe (massimo {$a->max} caratteri).';
$string['designerstructurevalidate_module_invalid'] = 'Il modulo alla posizione {$a->module} nella sezione {$a->section} non è valido.';
$string['designerstructurevalidate_module_summary_placeholder'] = 'Sostituisci il riepilogo predefinito con una descrizione reale di ciò che copre questa attività.';
$string['designerstructurevalidate_module_summary_too_long'] = 'Il riepilogo dell\'attività è troppo lungo (massimo {$a->max} caratteri).';
$string['designerstructurevalidate_module_title_placeholder'] = 'Sostituisci il titolo predefinito «Nuova pagina» con un nome di attività reale.';
$string['designerstructurevalidate_module_title_required'] = 'Il titolo dell\'attività è un campo obbligatorio.';
$string['designerstructurevalidate_module_title_too_long'] = 'Il titolo dell\'attività è troppo lungo (massimo {$a->max} caratteri).';
$string['designerstructurevalidate_module_type_not_usable'] = 'Il tipo «{$a->type}» non può essere usato su questo sito (plugin mancante o libreria di contenuti richiesta).';
$string['designerstructurevalidate_module_type_required'] = 'Il tipo di attività è un campo obbligatorio.';
$string['designerstructurevalidate_modules_not_array'] = 'L\'elenco dei moduli nella sezione {$a} non è valido.';
$string['designerstructurevalidate_section_invalid'] = 'La sezione {$a} nella struttura non è valida.';
$string['designerstructurevalidate_section_summary_too_long'] = 'Il riepilogo della sezione è troppo lungo (massimo {$a->max} caratteri).';
$string['designerstructurevalidate_section_title_too_long'] = 'Il titolo della sezione è troppo lungo (massimo {$a->max} caratteri).';
$string['designerstructurevalidate_section_too_many_modules'] = 'La sezione {$a->section} contiene troppe attività (massimo {$a->max}).';
$string['designerstructurevalidate_sections_not_array'] = 'L\'elenco delle sezioni della struttura del corso non è valido.';
$string['designerstructurevalidate_too_many_modules'] = 'Il corso contiene troppe attività (massimo {$a}).';
$string['designerstructurevalidate_too_many_sections'] = 'Il corso contiene troppe sezioni (massimo {$a}).';
$string['disabled_block_course'] = 'Questo blocco non è disponibile perché Dixeo è stato disattivato per questo corso.';
$string['disabled_block_site'] = 'Questo blocco non è disponibile perché Dixeo è stato disattivato. Puoi chiedere a un amministratore di attivarlo.';
$string['dixeo:contentimageedit'] = 'Modificare immagini di contenuto incorporate con IA';
$string['dixeo:contentimagegenerate'] = 'Generare immagini di contenuto incorporate con IA';
$string['dixeo:create'] = 'Creare corsi con il Progettatore di Corsi';
$string['dixeo:edit'] = 'Modificare i moduli esistenti con IA';
$string['dixeo:generate'] = 'Generare nuovi moduli con IA (pagina, etichetta, quiz, glossario)';
$string['dixeo:manage'] = 'Gestire le impostazioni Dixeo e visualizzare i report';
$string['dixeo:syncfiles'] = 'Abilitare, disabilitare o avviare la sincronizzazione dei file del corso Dixeo verso l\'API esterna';
$string['dixeo:viewtutorusage'] = 'Visualizza report utilizzo tutor nei corsi';
$string['dixeo:viewtutorusagesite'] = 'Visualizza report utilizzo tutor a livello di sito';
$string['dixeo:viewusage'] = 'Visualizzare i report sull\'utilizzo dei crediti su tutto il sito ed esportare i dati';
$string['dixeo_course_image_unsupported_type'] = 'Tipo di immagine generata non supportato.';
$string['dixeo_image_generation_disabled'] = 'La generazione di immagini è disabilitata nelle impostazioni del sito.';
$string['dixeo_image_job_empty_result'] = 'Il job immagine non ha restituito dati immagine.';
$string['dixeo_image_job_failed'] = 'Generazione immagine non riuscita. Riprova.';
$string['dixeo_image_job_locked'] = 'È già in corso un job immagine per questa immagine.';
$string['dixeo_image_not_eligible'] = 'Questa immagine non può essere modificata.';
$string['dixeo_pluginfile_not_found'] = 'Impossibile leggere il file immagine dallo spazio di archiviazione.';
$string['dsl_error'] = 'Creazione del modulo non riuscita: {$a}';
$string['editorimageorphaned'] = 'Image removed from editor content before completion';
$string['enabled'] = 'Attiva Dixeo';
$string['enabled_help'] = 'Attiva o disattiva le funzioni Dixeo a livello globale.';
$string['error:activity_not_available'] = 'Il tipo di attività {$a} non è installato o non è abilitato.';
$string['error:api_url_https_required'] = 'L\'URL dell\'API Dixeo deve essere un indirizzo HTTPS assoluto (ad esempio https://api.dixeo.com).';
$string['error:authentication'] = 'Autenticazione fallita. Controlla la tua chiave API.';
$string['error:busy'] = 'Il servizio di IA è occupato. Riprovate tra qualche minuto.';
$string['error:consent_loggedinas'] = 'Hai effettuato l\'accesso come un altro utente. Solo quell\'utente può accettare o revocare le Condizioni d\'uso di Dixeo.';
$string['error:consent_not_current'] = 'Non è stato inviato a Dixeo perché le Condizioni d\'uso attuali di Dixeo non sono state accettate.';
$string['error:consent_subject_not_current'] = 'Questo studente non ha accettato le Condizioni d\'uso attuali di Dixeo, quindi il suo lavoro non può essere inviato a Dixeo.';
$string['error:consentrequired'] = 'Accetta le Condizioni d\'uso attuali di Dixeo nella pagina del corso per continuare.';
$string['error:content_rejected'] = 'Il modello ha rifiutato l\'istruzione. Riformulatela e riprovate.';
$string['error:content_too_long'] = 'Questo contenuto è troppo grande per essere modificato con Dixeo AI (massimo {$a}).';
$string['error:dixeo_disabled'] = 'Dixeo è disattivato.';
$string['error:generation_incomplete'] = 'Dixeo non è riuscito a generare un quiz valido da queste istruzioni. Riprovate, oppure controllate il numero di opzioni e di risposte corrette richiesto. Nessuna attività è stata creata.';
$string['error:generation_not_allowed'] = 'La persona che ha richiesto questa attività non può più generare attività in questo corso.';
$string['error:image_dimensions'] = 'L\'immagine è troppo grande. Ogni lato deve misurare al massimo {$a->dimension} pixel e l\'immagine non deve superare {$a->megapixels} megapixel.';
$string['error:image_edit_source'] = 'Questa immagine non può essere modificata con l\'IA di Dixeo. Deve essere un\'immagine PNG, JPEG o WebP di al massimo {$a->size} e {$a->dimension} pixel per lato.';
$string['error:instructions_too_long'] = 'Le istruzioni devono contenere al massimo {$a} caratteri.';
$string['error:job_not_found'] = 'Il lavoro richiesto non è stato trovato.';
$string['error:job_quota_exceeded'] = 'Hai inviato troppe richieste a Dixeo per questa attività di recente. Riprova più tardi.';
$string['error:module_type_mismatch'] = 'Il tipo di attività generato non corrisponde al tipo richiesto.';
$string['error:notslideshow'] = 'Il modulo del corso non è un\'attività presentazione.';
$string['error:payment_required'] = 'Crediti insufficienti. Aggiungi crediti per continuare.';
$string['error:prompt_too_long'] = 'La descrizione dell\'immagine deve contenere al massimo {$a} caratteri.';
$string['error:scope_unavailable'] = 'Questo argomento non è disponibile. Scegli un\'altra sezione o un\'altra attività.';
$string['error:slidenotinslideshow'] = 'La diapositiva richiesta non appartiene a questa presentazione.';
$string['error:tutor_synthesis_busy'] = 'Una sintesi è già in richiesta. Riprovare tra un momento.';
$string['error:tutor_synthesis_unavailable'] = 'Questo servizio non è disponibile. Contattare l\'amministratore.';
$string['error:unavailable'] = 'Il servizio di IA è temporaneamente non disponibile. Riprovate più tardi.';
$string['error:unexpected'] = 'Si è verificato un errore. Riprova o chiedi all\'amministratore di controllare i log del sito.';
$string['error:validation_failed'] = 'La richiesta non è valida. Controlla i valori e riprova.';
$string['error_connection'] = 'La connessione al server è stata persa. Controlla la rete e riprova.';
$string['error_connection_synthesis'] = 'La connessione è stata persa durante la richiesta della sintesi. Potrebbe essere stata avviata comunque: ricarica la pagina prima di richiederla di nuovo.';
$string['error_unexpected'] = 'Qualcosa è andato storto. Riprova o contatta l\'amministratore.';
$string['event_credit_usage_refreshed'] = 'Utilizzo dei crediti aggiornato';
$string['eventcreditreportexported'] = 'Report utilizzo crediti esportato';
$string['eventcreditreportexporteddesc'] = 'L\'utente con id \'{$a->userid}\' ha esportato il report utilizzo crediti (vista={$a->view}, formato={$a->dataformat}, righe={$a->rowcount}).';
$string['eventcreditreportviewed'] = 'Report utilizzo crediti visualizzato';
$string['eventcreditreportvieweddesc'] = 'L\'utente con id \'{$a->userid}\' ha visualizzato il report utilizzo crediti (vista={$a->view}, righe={$a->rowcount}).';
$string['eventfilesyncdisabled'] = 'Sincronizzazione file Dixeo del corso disabilitata';
$string['eventfilesyncdisableddesc'] = 'L\'utente con id \'{$a->userid}\' ha disabilitato la sincronizzazione file Dixeo per il corso con id \'{$a->courseid}\' (removefiles={$a->removefiles}, remotedelete={$a->remotedeletestatus}).';
$string['eventfilesyncenabled'] = 'Sincronizzazione file Dixeo del corso abilitata';
$string['eventfilesyncenableddesc'] = 'L\'utente con id \'{$a->userid}\' ha abilitato la sincronizzazione file Dixeo per il corso con id \'{$a->courseid}\'.';
$string['eventfilesynctriggered'] = 'Sincronizzazione file Dixeo del corso avviata';
$string['eventfilesynctriggereddesc'] = 'L\'utente con id \'{$a->userid}\' ha avviato la sincronizzazione file Dixeo per il corso con id \'{$a->courseid}\'.';
$string['eventjobcancelled'] = 'Job Dixeo annullato';
$string['eventjobcancelleddesc'] = 'L\'utente con id \'{$a->userid}\' ha annullato il job Dixeo \'{$a->jobid}\' per il corso con id \'{$a->courseid}\'.';
$string['eventprivacyrequestfailed'] = 'Richiesta di privacy Dixeo non riuscita';
$string['eventprivacyrequestfaileddesc'] = 'Una richiesta di privacy relativa a {$a->component} non è stata completata presso l\'API Dixeo per l\'utente con id \'{$a->userid}\' (errorcode=\'{$a->errorcode}\').';
$string['eventsettingupdated'] = 'Impostazione Dixeo aggiornata';
$string['eventsettingupdateddesc'] = 'L\'utente con id \'{$a->userid}\' ha aggiornato l\'impostazione Dixeo \'{$a->component}/{$a->name}\' nel contesto con id \'{$a->contextid}\'.';
$string['eventtutorusagereportexported'] = 'Report utilizzo tutor esportato';
$string['eventtutorusagereportexporteddesc'] = 'L\'utente {$a->userid} ha esportato il report di utilizzo del tutor (livello: {$a->level}, vista: {$a->view}, formato: {$a->dataformat}, righe: {$a->rowcount}).';
$string['eventtutorusagereportviewed'] = 'Report utilizzo tutor visualizzato';
$string['eventtutorusagereportvieweddesc'] = 'L\'utente {$a->userid} ha visualizzato il report di utilizzo del tutor (livello: {$a->level}, vista: {$a->view}, righe: {$a->rowcount}).';
$string['feedback_correct'] = 'Ottimo lavoro, hai scelto la risposta giusta. Continua così!';
$string['feedback_incorrect'] = 'Non proprio questa volta. Ripassare l\'argomento ti aiuterà a migliorare.';
$string['feedback_partial'] = 'Sei sulla strada giusta. Ripassa il materiale e ce la farai.';
$string['file_synchronization'] = 'Sincronizzazione dei file';
$string['files'] = 'file';
$string['filesync_disable_remove'] = 'Disattiva e cancella dati di sincronizzazione';
$string['filesync_enable'] = 'Abilita sincronizzazione';
$string['filesync_enabled'] = 'Sincronizzazione file';
$string['filesync_enabled_default'] = 'Sincronizzazione file per i nuovi corsi';
$string['filesync_enabled_default_help'] = 'Attiva la sincronizzazione dei file per i nuovi corsi (i corsi esistenti non sono interessati). Il Progettatore di Corsi deve sincronizzare i file durante la generazione del corso; se questa impostazione è disattivata, la sincronizzazione automatica viene messa in pausa quando il corso è pronto.';
$string['filesync_enabled_help'] = 'Attiva o metti in pausa la sincronizzazione dei file di questo corso. La pausa conserva i file già sincronizzati.';
$string['filesync_failed'] = 'Sincronizzazione file non riuscita: {$a}';
$string['filesync_file_empty'] = 'Questo file è vuoto e non è stato sincronizzato.';
$string['filesync_file_error'] = 'Non è stato possibile sincronizzare questo file.';
$string['filesync_file_notext'] = 'Questo file non contiene testo leggibile e non è stato sincronizzato.';
$string['filesync_file_notext_pdf'] = 'Questo PDF contiene solo immagini e nessun testo leggibile, quindi non è stato sincronizzato.';
$string['filesync_file_retry'] = 'Non è stato possibile inviare questo file a Dixeo. Verrà inviato di nuovo in una prossima sincronizzazione.';
$string['filesync_file_too_large'] = 'Questo file supera i 20 MB e non è stato sincronizzato.';
$string['filesync_file_unmanaged'] = 'Questo file non viene sincronizzato.';
$string['filesync_file_unsupported'] = 'Questo tipo di file non viene sincronizzato. Dixeo sincronizza i file PDF, DOCX, TXT e PPTX.';
$string['filesync_files_count'] = '{$a} file sincronizzati';
$string['filesync_files_count_partial'] = 'File sincronizzati: {$a->synced}, esclusi: {$a->skipped}';
$string['filesync_pause'] = 'Metti in pausa sincronizzazione';
$string['filesync_pending_deletion'] = 'L\'eliminazione remota dei file di questo corso è ancora in sospeso';
$string['filesync_pill'] = 'Posizione dell\'indicatore di stato';
$string['filesync_pill_coursetitle'] = 'Titolo del corso';
$string['filesync_pill_footer'] = 'Piè di pagina';
$string['filesync_pill_help'] = 'Dove viene mostrato l\'indicatore di stato Dixeo nella pagina del corso.';
$string['filesync_pill_hidden'] = 'Nascosto';
$string['filesync_progress'] = '{$a}% completato';
$string['filesync_resync'] = 'Sincronizza ora';
$string['filesync_status_disabled'] = 'Sincronizzazione disabilitata';
$string['filesync_status_error'] = 'Errore di sincronizzazione';
$string['filesync_status_none'] = 'Nessun file sincronizzato';
$string['filesync_status_outdated'] = 'Contenuto modificato, sincronizzazione necessaria';
$string['filesync_status_partial'] = 'File sincronizzati, alcuni file esclusi';
$string['filesync_status_paused'] = 'Sincronizzazione in pausa';
$string['filesync_status_pending_deletion'] = 'Eliminazione remota dei file in sospeso';
$string['filesync_status_synchronized'] = 'File sincronizzati';
$string['filesync_status_syncing'] = 'Sincronizzazione in corso...';
$string['filesync_timeout'] = 'Timeout della sincronizzazione file prima dell\'indicizzazione dei file del corso';
$string['filesync_title'] = 'Sincronizzazione file Dixeo';
$string['filesync_uptodate'] = 'Corso già aggiornato';
$string['generation_language'] = 'Lingua di generazione';
$string['generation_language_desc'] = 'Lingua dei quiz e delle lezioni generati dal tutor. Per impostazione predefinita, la lingua preferita.';
$string['generation_output_language'] = 'LINGUA: Genera tutti i contenuti per gli studenti (domande, risposte, testo della lezione e titoli) in {$a->language}.';
$string['image_generation'] = 'Generazione di immagini';
$string['image_generation_content_mode'] = 'Immagini di contenuto';
$string['image_generation_content_mode_disabled'] = 'Disabilitato';
$string['image_generation_content_mode_generate'] = 'Genera';
$string['image_generation_content_mode_generate_edit'] = 'Genera e modifica';
$string['image_generation_content_mode_help'] = 'Controlla le azioni IA sulle immagini nel contenuto delle attività, come Pagine e Libri.';
$string['image_generation_course_mode'] = 'Immagini del corso';
$string['image_generation_course_mode_disabled'] = 'Disabilitato';
$string['image_generation_course_mode_generate'] = 'Genera';
$string['image_generation_course_mode_generate_edit'] = 'Genera e modifica';
$string['image_generation_course_mode_help'] = 'Controlla le azioni IA sulle immagini per l\'immagine di riepilogo del corso.';
$string['image_generation_mode_disabled'] = 'Disabilitato';
$string['image_generation_mode_generate'] = 'Genera';
$string['image_generation_mode_generate_edit'] = 'Genera e modifica';
$string['image_generation_section_mode'] = 'Immagini delle sezioni';
$string['image_generation_section_mode_disabled'] = 'Disabilitato';
$string['image_generation_section_mode_generate'] = 'Genera';
$string['image_generation_section_mode_generate_edit'] = 'Genera e modifica';
$string['image_generation_section_mode_help'] = 'Controlla le azioni IA sulle immagini per i capitoli o le sezioni.';
$string['last_sync'] = 'Ultima sincronizzazione';
$string['messageprovider:privacyfailure'] = 'Richieste di privacy Dixeo non riuscite';
$string['namespace'] = 'Namespace';
$string['namespace_desc'] = 'Necessario solo quando più siti Moodle condividono la stessa chiave API. Ogni sito deve usare un namespace diverso (es. "production", "staging", "site1") per mantenere i dati separati. Lascia "default" se questo è l\'unico sito che usa questa chiave API.';
$string['overview'] = 'Panoramica Dixeo';
$string['pagination'] = 'Navigazione pagine';
$string['period'] = 'Periodo';
$string['pluginname'] = 'Dixeo AI';
$string['practice_quiz_default_title'] = 'Quiz di esercitazione';
$string['practice_quiz_difficulty_easy'] = 'facile (richiamo di base, concetti semplici, adatto ai principianti)';
$string['practice_quiz_difficulty_hard'] = 'difficile (applicazione impegnativa, analisi o sintesi di concetti avanzati)';
$string['practice_quiz_difficulty_medium'] = 'medio (profondità moderata che richiede comprensione oltre il semplice richiamo)';
$string['practice_quiz_error_invalid_result'] = 'Risultato del lavoro non valido.';
$string['practice_quiz_error_job_not_completed'] = 'Il lavoro non è completato. Stato: {$a->status}';
$string['practice_quiz_error_no_questions'] = 'Nessuna domanda nel risultato del lavoro.';
$string['practice_quiz_error_wrong_module_type'] = 'Il lavoro non è una generazione simplequiz2.';
$string['practice_quiz_instructions'] = 'Genera un quiz di esercitazione per {$a->scopedescription}.

REQUISITI OBBLIGATORI — devi seguirli esattamente:
1. NUMERO DI DOMANDE: L\'array "questions" DEVE contenere esattamente {$a->count} domande. Non produrre {$a->count} meno uno, {$a->count} più uno o qualsiasi altro numero — esattamente {$a->count}.
2. LIVELLO DI DIFFICOLTÀ: Ogni domanda DEVE essere di difficoltà {$a->difficultylabel}.
3. FORMATO: Ogni domanda DEVE essere a scelta multipla con 3 o 4 opzioni di risposta ed esattamente una risposta corretta.

Prima di terminare, verifica che la lunghezza dell\'array questions sia {$a->count} e che tutte le domande corrispondano al livello di difficoltà {$a->difficulty}.
Concentrati sul contesto del corso fornito.';
$string['practice_quiz_scope_activity_description'] = 'l\'attività «{$a->name}»';
$string['practice_quiz_scope_course_description'] = 'l\'intero corso «{$a->name}»';
$string['practice_quiz_scope_section_description'] = 'la sezione «{$a->name}»';
$string['preferences_delete_conversation'] = 'Elimina la conversazione del tutor';
$string['preferences_delete_conversation_desc'] = 'Elimina solo la conversazione con il tutor in questo corso. Le conversazioni negli altri corsi restano invariate.';
$string['preferences_link'] = 'Preferenze Dixeo';
$string['privacy:metadata:consent'] = 'Registrazioni dell\'accettazione delle condizioni d\'uso, con l\'utente, l\'ora e l\'avviso che è stato mostrato.';
$string['privacy:metadata:consent:action'] = 'Se l\'utente ha concesso o revocato l\'accettazione.';
$string['privacy:metadata:consent:documentid'] = 'L\'avviso archiviato a cui si riferisce questa decisione.';
$string['privacy:metadata:consent:timecreated'] = 'Quando l\'utente ha concesso o revocato la scelta.';
$string['privacy:metadata:consent:userid'] = 'Utente a cui appartiene il record.';
$string['privacy:metadata:course_ai'] = 'Configurazione e stato della sincronizzazione file AI per corso.';
$string['privacy:metadata:course_ai:courseid'] = 'Il corso a cui appartiene questa configurazione di sincronizzazione.';
$string['privacy:metadata:course_ai:disabledat'] = 'L\'ora in cui è stata disabilitata la sincronizzazione dei file.';
$string['privacy:metadata:course_ai:disabledby'] = 'L\'utente che ha disabilitato la sincronizzazione dei file per il corso.';
$string['privacy:metadata:course_ai:enabled'] = 'Se la sincronizzazione dei file è abilitata per il corso.';
$string['privacy:metadata:course_ai:enabledat'] = 'L\'ora in cui è stata abilitata la sincronizzazione dei file.';
$string['privacy:metadata:course_ai:enabledby'] = 'L\'utente che ha abilitato la sincronizzazione dei file per il corso.';
$string['privacy:metadata:course_ai:errormessage'] = 'L\'ultimo messaggio di errore di sincronizzazione, se presente.';
$string['privacy:metadata:course_ai:syncstatus'] = 'Lo stato attuale della sincronizzazione.';
$string['privacy:metadata:course_ai:timecreated'] = 'L\'ora di creazione del record di sincronizzazione.';
$string['privacy:metadata:course_ai:timemodified'] = 'L\'ora dell\'ultima modifica del record di sincronizzazione.';
$string['privacy:metadata:credit_usage'] = 'Record di utilizzo crediti Dixeo sincronizzati, arricchiti con il contesto Moodle.';
$string['privacy:metadata:credit_usage:amount'] = 'L\'importo firmato della transazione.';
$string['privacy:metadata:credit_usage:cmid'] = 'L\'ID del modulo del corso quando noto.';
$string['privacy:metadata:credit_usage:component'] = 'Il componente Dixeo di origine.';
$string['privacy:metadata:credit_usage:contextid'] = 'Il contesto Moodle quando noto.';
$string['privacy:metadata:credit_usage:courseid'] = 'Il corso quando noto.';
$string['privacy:metadata:credit_usage:credits'] = 'L\'importo normalizzato di utilizzo crediti.';
$string['privacy:metadata:credit_usage:description'] = 'La descrizione della transazione API.';
$string['privacy:metadata:credit_usage:jobid'] = 'L\'identificatore remoto del job Dixeo quando disponibile.';
$string['privacy:metadata:credit_usage:jobtype'] = 'Il tipo di job API quando disponibile.';
$string['privacy:metadata:credit_usage:moduletype'] = 'Il tipo di attività Moodle quando noto.';
$string['privacy:metadata:credit_usage:operation'] = 'Il fallback dell\'operazione locale.';
$string['privacy:metadata:credit_usage:timecreated'] = 'Il timestamp della transazione.';
$string['privacy:metadata:credit_usage:timesynced'] = 'Quando la riga è stata sincronizzata l\'ultima volta.';
$string['privacy:metadata:credit_usage:transactionid'] = 'L\'identificatore remoto della transazione Dixeo.';
$string['privacy:metadata:credit_usage:type'] = 'Il tipo di transazione.';
$string['privacy:metadata:credit_usage:userid'] = 'L\'utente che ha avviato l\'operazione quando noto.';
$string['privacy:metadata:external:context'] = 'Contesto di corso, sezione o modulo fornito per generazione o modifica.';
$string['privacy:metadata:external:courseid'] = 'L\'ID del corso Moodle associato alla richiesta.';
$string['privacy:metadata:external:description'] = 'Descrizione leggibile di un modello di struttura del corso memorizzato sull\'API Dixeo.';
$string['privacy:metadata:external:files'] = 'File del corso, testo SCORM estratto e manifesti di file correlati caricati per sincronizzazione o RAG.';
$string['privacy:metadata:external:images'] = 'Immagini di origine (ad esempio del corso o della sezione) inviate quando si richiede una modifica immagine con IA.';
$string['privacy:metadata:external:instructions'] = 'Istruzioni o prompt usati per guidare l\'elaborazione IA.';
$string['privacy:metadata:external:message'] = 'Messaggi del tutor o dell\'utente inviati per l\'elaborazione IA.';
$string['privacy:metadata:external:moduletype'] = 'Il tipo di modulo attività richiesto per la generazione.';
$string['privacy:metadata:external:name'] = 'Nome visualizzato di un modello di struttura del corso memorizzato sull\'API Dixeo.';
$string['privacy:metadata:external:namespace'] = 'Lo spazio dei nomi del sito usato per separare i dati di questa istanza Moodle sull\'API Dixeo.';
$string['privacy:metadata:external:pagecontext'] = 'Testo o contesto visibile della pagina inviato con i messaggi del tutor per fondare la risposta dell\'IA.';
$string['privacy:metadata:external:summary'] = 'Riepilogo del corso o della sezione usato come input per la generazione di immagini.';
$string['privacy:metadata:external:templatedefinition'] = 'Definizione strutturata di un modello di corso (sezioni e slot attività) inviata o memorizzata sull\'API Dixeo.';
$string['privacy:metadata:external:templateid'] = 'Identificatore di un modello di struttura del corso usato nella generazione di uno schema di corso.';
$string['privacy:metadata:external:title'] = 'Titolo del corso o della sezione usato come input per la generazione di immagini.';
$string['privacy:metadata:external:userid'] = 'L\'ID utente Moodle associato alla richiesta (ad esempio conversazioni del tutor).';
$string['privacy:metadata:externalpurpose'] = 'I dati sono inviati all\'API Dixeo AI per generazione di contenuti, tutoring, immagini, report crediti e sincronizzazione file. Conservazione ed eliminazione remote sono gestite da Dixeo secondo il contratto istituzionale; questo plugin non può eliminare copie remote tramite i flussi privacy di Moodle.';
$string['privacy:metadata:image_job'] = 'Async image generation and editing jobs for course content and structure.';
$string['privacy:metadata:image_job:courseid'] = 'The course the image job belongs to.';
$string['privacy:metadata:image_job:errormessage'] = 'Il codice o il messaggio di errore quando il job immagine non è riuscito.';
$string['privacy:metadata:image_job:jobid'] = 'The remote Dixeo job identifier.';
$string['privacy:metadata:image_job:prompt'] = 'The image generation or edit prompt.';
$string['privacy:metadata:image_job:status'] = 'The current status of the image job.';
$string['privacy:metadata:image_job:timecreated'] = 'The time when the image job record was created.';
$string['privacy:metadata:image_job:timemodified'] = 'The time when the image job record was last modified.';
$string['privacy:metadata:image_job:userid'] = 'The user who started the image job.';
$string['privacy:metadata:jobs'] = 'Record locali che collegano i job remoti di Dixeo AI a corsi e utenti Moodle.';
$string['privacy:metadata:jobs:accessmode'] = 'Se il lavoro è limitato all\'iniziatore o condiviso nel corso per il controllo degli accessi.';
$string['privacy:metadata:jobs:cmid'] = 'L\'ID del modulo del corso quando noto.';
$string['privacy:metadata:jobs:component'] = 'Il componente Dixeo di origine per il job.';
$string['privacy:metadata:jobs:contextid'] = 'Il contesto Moodle quando noto.';
$string['privacy:metadata:jobs:courseid'] = 'Il corso a cui è vincolato il job.';
$string['privacy:metadata:jobs:jobid'] = 'L\'identificatore remoto del job Dixeo.';
$string['privacy:metadata:jobs:moduletype'] = 'Il tipo di attività Moodle quando noto.';
$string['privacy:metadata:jobs:namespace'] = 'Il namespace dell\'API Dixeo usato per il job.';
$string['privacy:metadata:jobs:operation'] = 'Il tipo di operazione logica del job.';
$string['privacy:metadata:jobs:timecreated'] = 'L\'ora di creazione del binding locale del job.';
$string['privacy:metadata:jobs:userid'] = 'L\'utente che ha avviato il job.';
$string['privacy:metadata:preference:generation_language'] = 'La lingua scelta per i quiz e le lezioni generati dal tutor.';
$string['privacy:metadata:tutor_synthesis'] = 'Sintesi del corso delle conversazioni degli studenti con il tutor. Il testo è un aggregato e non è legato a uno studente.';
$string['privacy:metadata:tutor_synthesis:courseid'] = 'Il corso a cui appartiene la sintesi';
$string['privacy:metadata:tutor_synthesis:status'] = 'Se la sintesi è in attesa, pronta o non riuscita';
$string['privacy:metadata:tutor_synthesis:timecreated'] = 'Quando è stata richiesta la sintesi';
$string['privacy:metadata:tutor_synthesis:userid'] = 'Il docente che ha richiesto la sintesi';
$string['privacy:metadata:tutor_usage_daily'] = 'Totali giornalieri di utilizzo del tutor per corso e utente';
$string['privacy:metadata:tutor_usage_daily:courseid'] = 'L\'id del corso';
$string['privacy:metadata:tutor_usage_daily:daystart'] = 'Il giorno coperto dall\'aggregato';
$string['privacy:metadata:tutor_usage_daily:lastactive'] = 'Timestamp dell\'ultima attività';
$string['privacy:metadata:tutor_usage_daily:lessoncreated'] = 'Lezioni Teach create';
$string['privacy:metadata:tutor_usage_daily:messages'] = 'Conteggio messaggi del giorno';
$string['privacy:metadata:tutor_usage_daily:msgguide'] = 'Messaggi inviati in modalità guida';
$string['privacy:metadata:tutor_usage_daily:msgnormal'] = 'Messaggi inviati in modalità normale';
$string['privacy:metadata:tutor_usage_daily:msgquiz'] = 'Messaggi inviati in modalità quiz';
$string['privacy:metadata:tutor_usage_daily:msgteach'] = 'Messaggi inviati in modalità Teach';
$string['privacy:metadata:tutor_usage_daily:quizcreated'] = 'Quiz di pratica creati';
$string['privacy:metadata:tutor_usage_daily:slot'] = 'Messaggi inviati in una fascia di tre ore della giornata';
$string['privacy:metadata:tutor_usage_daily:userid'] = 'L\'id dell\'utente';
$string['privacy:metadata:tutor_usage_event'] = 'Eventi di utilizzo del tutor';
$string['privacy:metadata:tutor_usage_event:cmid'] = 'L\'id del modulo del corso quando noto';
$string['privacy:metadata:tutor_usage_event:courseid'] = 'Il corso in cui si è verificato l\'evento';
$string['privacy:metadata:tutor_usage_event:eventtype'] = 'Il tipo di evento di utilizzo del tutor';
$string['privacy:metadata:tutor_usage_event:mode'] = 'La modalità di interazione del tutor';
$string['privacy:metadata:tutor_usage_event:timecreated'] = 'Quando l\'evento è stato registrato';
$string['privacy:metadata:tutor_usage_event:userid'] = 'L\'utente che ha attivato l\'evento del tutor';
$string['privacy:metadata:tutor_usage_open'] = 'Sessioni tutor aperte';
$string['privacy:metadata:tutor_usage_open:courseid'] = 'L\'id del corso';
$string['privacy:metadata:tutor_usage_open:lastmessage'] = 'Timestamp dell\'ultimo messaggio';
$string['privacy:metadata:tutor_usage_open:messagecount'] = 'Messaggi finora nella sessione';
$string['privacy:metadata:tutor_usage_open:timestart'] = 'Ora di inizio della sessione';
$string['privacy:metadata:tutor_usage_open:userid'] = 'L\'id dell\'utente';
$string['privacy:metadata:tutor_usage_session'] = 'Sessioni di utilizzo del tutor chiuse';
$string['privacy:metadata:tutor_usage_session:courseid'] = 'L\'id del corso';
$string['privacy:metadata:tutor_usage_session:duration'] = 'Durata della sessione in secondi';
$string['privacy:metadata:tutor_usage_session:messagecount'] = 'Messaggi nella sessione';
$string['privacy:metadata:tutor_usage_session:timeend'] = 'Ora di fine della sessione';
$string['privacy:metadata:tutor_usage_session:timestart'] = 'Ora di inizio della sessione';
$string['privacy:metadata:tutor_usage_session:userid'] = 'L\'id dell\'utente';
$string['privacy:path:consent'] = 'Scelte su condizioni e privacy';
$string['privacy:path:conversation'] = 'Conversazione del tutor';
$string['privacy:path:course_ai'] = 'Sincronizzazione AI del corso';
$string['privacy:path:credit_usage'] = 'Utilizzo crediti';
$string['privacy:path:image_jobs'] = 'Dixeo image jobs';
$string['privacy:path:jobs'] = 'Job Dixeo AI';
$string['privacy:path:tutor_synthesis'] = 'Sintesi delle conversazioni degli studenti';
$string['privacy:path:tutor_usage'] = 'Analitiche di utilizzo del tutor';
$string['privacyfailure_body_abandoned'] = 'Una cancellazione in coda dei dati di {$a->component} presso Dixeo relativi a {$a->user} non è riuscita all\'ultimo tentativo e non verrà ripetuta. Correggi la connessione o la chiave dell\'API Dixeo, quindi ripeti la richiesta di eliminazione dei dati.';
$string['privacyfailure_body_nokey'] = 'La richiesta di privacy di {$a->component} relativa a {$a->user} non è andata a buon fine: dei dati sono stati inviati all\'API Dixeo da questo sito, ma la chiave dell\'API Dixeo non è più configurata. Ripristina la chiave, quindi ripeti la richiesta. Le cancellazioni in coda vengono ripetute automaticamente.';
$string['privacyfailure_body_unreachable'] = 'La richiesta di privacy di {$a->component} relativa a {$a->user} non è andata a buon fine: l\'API Dixeo non era raggiungibile. Ripeti la richiesta quando l\'API sarà di nuovo disponibile.';
$string['privacyfailure_everyone'] = 'tutti gli utenti';
$string['privacyfailure_subject'] = 'Richiesta di privacy Dixeo non completata';
$string['recent_transactions'] = 'Cronologia transazioni';
$string['settings_badge_customised'] = 'Personalizzata';
$string['settings_badge_dixeo'] = 'Predefinito Dixeo';
$string['settings_badge_site'] = 'Predefinito del sito';
$string['settings_button'] = 'Impostazioni';
$string['settings_category'] = 'Dixeo';
$string['settings_category_designer'] = 'Progettatore di corsi';
$string['settings_category_dixeo_core'] = 'Dixeo';
$string['settings_category_dixeo_designer'] = 'Progettatore di Corsi';
$string['settings_category_dixeo_tutor'] = 'Tutor studenti';
$string['settings_category_filesync'] = 'Sincronizzazione file';
$string['settings_category_imagegeneration'] = 'Generazione di immagini';
$string['settings_category_tutor'] = 'Tutor';
$string['settings_column_activity'] = 'Compito';
$string['settings_column_course'] = 'Corso';
$string['settings_column_dixeo'] = 'Dixeo';
$string['settings_column_setting'] = 'Impostazione';
$string['settings_column_site'] = 'Predefinito del sito';
$string['settings_group_feature'] = 'Funzione';
$string['settings_group_plugin'] = 'Plugin';
$string['settings_grouping'] = 'Raggruppa per';
$string['settings_modal_advanced'] = 'Avanzato';
$string['settings_modal_all_features'] = 'Tutte le funzioni';
$string['settings_modal_all_plugins'] = 'Tutti i plugin';
$string['settings_modal_breadcrumb'] = 'Sito / Dixeo / Corso: {$a}';
$string['settings_modal_breadcrumb_activity'] = 'Sito / Dixeo / Corso: {$a->course} / Compito: {$a->activity}';
$string['settings_modal_categories'] = 'Categorie';
$string['settings_modal_count'] = '{$a} impostazioni';
$string['settings_modal_customised'] = 'Solo personalizzate';
$string['settings_modal_empty'] = 'Cancella la ricerca, disattiva Solo personalizzate o scegli un\'altra area.';
$string['settings_modal_error'] = 'Impossibile caricare le impostazioni Dixeo.';
$string['settings_modal_loading'] = 'Caricamento delle impostazioni';
$string['settings_modal_preferences'] = 'Le mie preferenze';
$string['settings_modal_save_course'] = 'Salva il corso prima di caricare le impostazioni Dixeo.';
$string['settings_modal_save_error'] = 'Impossibile salvare le impostazioni Dixeo.';
$string['settings_modal_saving'] = 'Salvataggio delle modifiche...';
$string['settings_modal_search'] = 'Cerca impostazioni';
$string['settings_modal_search_placeholder'] = 'Cerca per nome, chiave o plugin';
$string['settings_modal_status'] = 'Stato';
$string['settings_modal_title'] = 'Impostazioni Dixeo';
$string['settings_modal_unsaved_close'] = 'Chiudi senza salvare';
$string['settings_modal_unsaved_confirm'] = 'Chiudere senza salvare queste modifiche?';
$string['settings_modal_unsaved_count'] = '{$a} modifiche non salvate';
$string['settings_modal_unsaved_none'] = 'Nessuna modifica non salvata';
$string['settings_modal_unsaved_title'] = 'Modifiche non salvate';
$string['settings_number_range'] = 'Inserisci un numero intero compreso tra {$a->min} e {$a->max}.';
$string['settings_readonly'] = 'Questa impostazione non può essere modificata';
$string['settings_revert'] = 'Annulla le modifiche a {$a}';
$string['settings_value_empty'] = 'vuoto';
$string['settings_value_off'] = 'Disattivo';
$string['settings_value_on'] = 'Attivo';
$string['sitesettings_conn_https'] = 'L\'URL deve iniziare con https://';
$string['sitesettings_conn_intro'] = 'Trova l\'URL e la chiave API nella dashboard di Dixeo.';
$string['sitesettings_conn_key'] = 'Chiave API';
$string['sitesettings_conn_namespace'] = 'Namespace';
$string['sitesettings_conn_namespace_hint'] = 'Lascia «default» a meno che più siti Moodle condividano questa chiave API. In quel caso, assegna a ogni sito il proprio, ad esempio «production» o «staging».';
$string['sitesettings_conn_nokey'] = 'Inserisci la tua chiave API.';
$string['sitesettings_conn_ok'] = 'Connesso';
$string['sitesettings_conn_ok_credits'] = '{$a} crediti rimanenti';
$string['sitesettings_conn_optional'] = '(facoltativo)';
$string['sitesettings_conn_rejected'] = 'Dixeo non ha accettato questa chiave.';
$string['sitesettings_conn_rejected_desc'] = 'Controlla la chiave e riprova.';
$string['sitesettings_conn_testsave'] = 'Verifica e salva';
$string['sitesettings_conn_title'] = 'Connetti a Dixeo';
$string['sitesettings_conn_unreachable'] = 'Dixeo non ha risposto a questo URL.';
$string['sitesettings_conn_unreachable_desc'] = 'Controlla l\'URL e riprova.';
$string['sitesettings_conn_url'] = 'URL di Dixeo';
$string['sitesettings_conn_url_hint'] = 'Deve iniziare con https://';
$string['sitesettings_conn_warning'] = '<strong>Modificare la connessione sposta questo sito in uno spazio separato in Dixeo.</strong> Quando verifichi e salvi:';
$string['sitesettings_conn_warning_file'] = 'I file del corso che li sincronizza vengono inviati di nuovo. Il tutor e i generatori non possono usare quei file finché l\'invio non è terminato.';
$string['sitesettings_conn_warning_files'] = 'I file dei {$a} corsi che li sincronizzano vengono inviati di nuovo. Il tutor e i generatori non possono usare quei file finché l\'invio non è terminato.';
$string['sitesettings_conn_warning_kept'] = 'Tutto ciò che è memorizzato in «{$a}» resta in Dixeo, ma questo sito non può più accedervi.';
$string['sitesettings_conn_warning_tutor'] = 'Le conversazioni degli studenti con il tutor in «{$a}» non vengono più mostrate.';
$string['sitesettings_connect'] = 'Connetti';
$string['sitesettings_connected'] = 'Connesso';
$string['sitesettings_connectfirst'] = 'Connettiti prima a Dixeo.';
$string['sitesettings_credits'] = 'Crediti rimanenti';
$string['sitesettings_creditsunavailable'] = 'Non disponibile';
$string['sitesettings_discard'] = 'Annulla modifiche';
$string['sitesettings_features'] = 'Funzionalità Dixeo';
$string['sitesettings_features_desc'] = 'Disattivato interrompe tutte le funzionalità Dixeo sul sito.';
$string['sitesettings_global'] = 'Impostazioni globali';
$string['sitesettings_global_desc'] = 'Si applicano a tutti i corsi in cui Dixeo è attivo.';
$string['sitesettings_global_filesync'] = 'Sincronizzazione file';
$string['sitesettings_global_image_content'] = 'Immagini dei contenuti';
$string['sitesettings_global_image_content_desc'] = 'Immagini all\'interno di pagine, libri e altre attività.';
$string['sitesettings_global_image_course'] = 'Immagine del corso';
$string['sitesettings_global_image_course_desc'] = 'L\'immagine mostrata sulla scheda del corso.';
$string['sitesettings_global_image_generate'] = 'Genera';
$string['sitesettings_global_image_generate_edit'] = 'Genera e modifica';
$string['sitesettings_global_image_none'] = 'Nessuna';
$string['sitesettings_global_image_section'] = 'Immagini delle sezioni';
$string['sitesettings_global_image_section_desc'] = 'Immagini mostrate sul riquadro o sulla scheda della sezione (richiede un formato di corso compatibile).';
$string['sitesettings_global_images'] = 'Immagini';
$string['sitesettings_global_live'] = 'Live';
$string['sitesettings_global_pill'] = 'Posizione dell\'indicatore';
$string['sitesettings_global_pill_coursetitle'] = 'Accanto al titolo';
$string['sitesettings_global_pill_desc'] = 'Mostra ai docenti se i file del corso sono sincronizzati e apre le impostazioni del corso.';
$string['sitesettings_global_pill_footer'] = 'Nel piè di pagina';
$string['sitesettings_global_pill_hidden'] = 'Nascosto';
$string['sitesettings_global_tutor'] = 'Tutor';
$string['sitesettings_global_tutor_hide'] = 'Nascondi il tutor su';
$string['sitesettings_global_tutor_hide_add'] = 'Aggiungi un tipo di attività';
$string['sitesettings_global_tutor_hide_desc'] = 'Non mostrare il tutor su questi tipi di attività.';
$string['sitesettings_global_tutor_opens'] = 'Dove si apre il tutor';
$string['sitesettings_global_tutor_opens_desc'] = 'In una finestra popup o in un pannello laterale.';
$string['sitesettings_global_tutor_opens_drawer'] = 'Pannello laterale';
$string['sitesettings_global_tutor_opens_popup'] = 'Popup';
$string['sitesettings_heading'] = 'Dixeo';
$string['sitesettings_manage'] = 'Gestisci';
$string['sitesettings_nocredits'] = 'Crediti esauriti';
$string['sitesettings_nocredits_desc'] = 'Le funzionalità Dixeo sono sospese su questo sito finché non vengono aggiunti crediti. I docenti vedono solo che Dixeo è in pausa.';
$string['sitesettings_notconnected'] = 'Non connesso';
$string['sitesettings_notconnected_desc'] = 'Inserisci l\'URL e la chiave API per iniziare a usare Dixeo e tutte le sue funzionalità.';
$string['sitesettings_pending_many'] = '<b>{$a} modifiche</b> in attesa di salvataggio';
$string['sitesettings_pending_one'] = '<b>1 modifica</b> in attesa di salvataggio';
$string['sitesettings_viewusage'] = 'Visualizza il report di utilizzo dei crediti';
$string['state_active'] = 'Attivo';
$string['state_frozen'] = 'Congelato';
$string['state_suspended'] = 'Sospeso';
$string['task_aggregate_tutor_usage'] = 'Calcola le statistiche di utilizzo del tutor Dixeo';
$string['task_cleanup_image_jobs'] = 'Pulire i record dei job immagine Dixeo';
$string['task_cleanup_settings'] = 'Pulire le impostazioni Dixeo memorizzate';
$string['task_erase_tutor_conversations'] = 'Cancellare le conversazioni del tutor presso Dixeo';
$string['task_poll_image'] = 'Interrogare il job immagine Dixeo';
$string['task_poll_image_generation'] = 'Interrogare il job di generazione immagini Dixeo';
$string['task_process_file_sync'] = 'Elaborare la sincronizzazione file Dixeo';
$string['task_process_remote_file_deletion'] = 'Riprovare eliminazione remota file Dixeo';
$string['task_sync_credit_usage'] = 'Sincronizza l\'utilizzo dei crediti Dixeo';
$string['teach_lesson_default_title'] = 'Lezione personalizzata';
$string['teach_lesson_error_invalid_result'] = 'Risultato del lavoro non valido.';
$string['teach_lesson_error_job_not_completed'] = 'Il lavoro non è completato. Stato: {$a->status}';
$string['teach_lesson_error_no_content'] = 'Nessun contenuto nel risultato del lavoro.';
$string['teach_lesson_error_wrong_module_type'] = 'Il lavoro non è una generazione di pagina.';
$string['teach_lesson_instructions'] = 'Genera una lezione di modulo Page personalizzata per {$a->scopedescription}.

Lo studente ha chiesto:
"{$a->learnerrequest}"

REQUISITI OBBLIGATORI — DEVI seguirli esattamente:
1. TIPO DI MODULO: Produci un modulo Page con un nome chiaro e descrittivo, un breve riepilogo introduttivo (intro) e un contenuto principale ricco (content).
2. STRUTTURA: Organizza la lezione con titoli chiari e sezioni logiche. Usa esempi dove utile.
3. RICHIESTA DELLO STUDENTE: Rispondi direttamente alla richiesta dello studente — approfondisci l\'argomento o spiegalo in termini più semplici come ha chiesto.
4. ALLINEAMENTO: Basa la lezione sul contesto del corso fornito. Non inventare fatti che contraddicono il materiale di origine.
5. SOLO TESTO: Produci solo testo. Non includere immagini, illustrazioni, tag <img> o segnaposto [img-gen ...]. Le lezioni personalizzate non elaborano i segnaposto delle immagini.

Prima di terminare, verifica che il campo content sia sostanzioso, solo testo, e risponda direttamente alla richiesta dello studente.';
$string['total_used'] = 'Totale utilizzato';
$string['tutor_usage_duration_days'] = '{$a->days}g {$a->hours}h {$a->minutes}m';
$string['tutor_usage_duration_hours'] = '{$a->hours}h {$a->minutes}m';
$string['tutor_usage_duration_minutes'] = '{$a} min';
$string['tutor_usage_duration_seconds'] = '{$a}s';
$string['tutor_usage_mode_guide'] = 'Guide';
$string['tutor_usage_mode_normal'] = 'Standard';
$string['tutor_usage_mode_quiz'] = 'Quiz';
$string['tutor_usage_mode_teach'] = 'Teach';
$string['tutor_usage_report_breadcrumb'] = 'Navigazione del report';
$string['tutor_usage_report_cell_tooltip_adoption'] = '{$a->active} su {$a->total} utenti';
$string['tutor_usage_report_change_since_month'] = 'dal mese scorso';
$string['tutor_usage_report_change_since_week'] = 'dalla settimana scorsa';
$string['tutor_usage_report_column_guide'] = 'Guide';
$string['tutor_usage_report_column_lastactive'] = 'Ultima attività';
$string['tutor_usage_report_column_messages'] = 'Messaggi';
$string['tutor_usage_report_column_moduletype'] = 'Tipo di attività';
$string['tutor_usage_report_column_name'] = 'Nome';
$string['tutor_usage_report_column_quiz'] = 'Quiz';
$string['tutor_usage_report_column_standard'] = 'Standard';
$string['tutor_usage_report_column_teach'] = 'Teach';
$string['tutor_usage_report_course_page'] = 'Pagina del corso';
$string['tutor_usage_report_filter_roles'] = 'Utenti';
$string['tutor_usage_report_heatmap'] = 'Mappa di calore dell\'attività';
$string['tutor_usage_report_heatmap_info'] = 'Numero totale di messaggi inviati in ogni fascia di tre ore, per giorno della settimana.';
$string['tutor_usage_report_kpi_adoption'] = 'Adozione';
$string['tutor_usage_report_kpi_adoption_info'] = 'Quota di utenti nell\'ambito che hanno usato il tutor almeno una volta nel periodo.';
$string['tutor_usage_report_kpi_adoption_secondary'] = '{$a->active} attivi / {$a->inactive} inattivi / {$a->total} totali';
$string['tutor_usage_report_kpi_duration'] = 'Durata';
$string['tutor_usage_report_kpi_duration_info'] = 'Tempo totale trascorso interagendo con il tutor durante il periodo.';
$string['tutor_usage_report_kpi_duration_secondary'] = 'Mediana {$a->median} / Media {$a->average}';
$string['tutor_usage_report_kpi_engagement'] = 'Coinvolgimento';
$string['tutor_usage_report_kpi_engagement_info'] = 'Il totale del numero di giorni in cui gli utenti hanno interagito con il tutor durante il periodo';
$string['tutor_usage_report_kpi_engagement_info_user'] = 'Numero di giorni distinti in cui questo utente ha usato il tutor nel periodo.';
$string['tutor_usage_report_kpi_engagement_secondary'] = 'Ultima attività: {$a}';
$string['tutor_usage_report_kpi_engagement_secondary_aggregate'] = 'Mediana {$a->median} / Media {$a->average} giorni attivi per utente attivo';
$string['tutor_usage_report_kpi_engagement_value'] = '{$a} giorni';
$string['tutor_usage_report_kpi_messages'] = 'Messaggi';
$string['tutor_usage_report_kpi_messages_info'] = 'Numero totale di messaggi inviati al tutor durante il periodo.';
$string['tutor_usage_report_kpi_messages_secondary'] = 'Mediana {$a->median} / Media {$a->average}';
$string['tutor_usage_report_kpi_mode_desc_lesson'] = 'lezioni create';
$string['tutor_usage_report_kpi_mode_desc_messages'] = 'messaggi inviati';
$string['tutor_usage_report_kpi_mode_desc_quiz'] = 'quiz inviati';
$string['tutor_usage_report_kpi_mode_info_guide'] = 'Messaggi inviati in modalità Guida, dove il tutor porta lo studente alla risposta invece di darla.';
$string['tutor_usage_report_kpi_mode_info_normal'] = 'Messaggi inviati in modalità Standard, dove il tutor risponde direttamente alle domande.';
$string['tutor_usage_report_kpi_mode_info_quiz'] = 'Messaggi inviati in modalità Quiz, i risultati del quiz sono inviati al tutor per l\'analisi.';
$string['tutor_usage_report_kpi_mode_info_teach'] = 'Messaggi inviati in modalità Insegna, le lezioni generate diventano parte della conversazione.';
$string['tutor_usage_report_kpi_mode_secondary_quiz'] = 'Quiz creati: {$a}';
$string['tutor_usage_report_kpi_sessions'] = 'Sessioni';
$string['tutor_usage_report_kpi_sessions_info'] = 'Numero di sessioni con il tutor. Una sessione inizia col primo messaggio e si chiude dopo {$a} senza nuovi messaggi.';
$string['tutor_usage_report_kpi_sessions_secondary'] = 'Mediana {$a->median} / Media {$a->average}';
$string['tutor_usage_report_level_site'] = 'Tutti i corsi';
$string['tutor_usage_report_nav'] = 'Utilizzo tutor Dixeo';
$string['tutor_usage_report_next_period'] = 'Periodo successivo';
$string['tutor_usage_report_no_courses'] = 'Nessun corso ha attività del tutor in questo periodo.';
$string['tutor_usage_report_no_rows'] = 'Nessun record di utilizzo del tutor trovato per il periodo e i filtri selezionati.';
$string['tutor_usage_report_performance'] = 'Prestazioni';
$string['tutor_usage_report_performance_activities'] = 'Attività valutate';
$string['tutor_usage_report_performance_axis_grade'] = 'Valutazione (%)';
$string['tutor_usage_report_performance_axis_usage'] = 'Messaggi (sempre)';
$string['tutor_usage_report_performance_column_average'] = 'Valutazione media';
$string['tutor_usage_report_performance_column_user_vs_average'] = 'Utente / media';
$string['tutor_usage_report_performance_course_total'] = 'Totale del corso';
$string['tutor_usage_report_performance_mean_grade'] = 'Valutazione media';
$string['tutor_usage_report_performance_mean_usage'] = 'Utilizzo medio';
$string['tutor_usage_report_performance_na'] = '—';
$string['tutor_usage_report_performance_scatter'] = 'Utilizzo vs valutazione';
$string['tutor_usage_report_performance_scatter_empty'] = 'Nessuno studente valutato da mostrare ancora.';
$string['tutor_usage_report_performance_user_vs_average'] = '{$a->user} / {$a->average}';
$string['tutor_usage_report_period'] = 'Periodo';
$string['tutor_usage_report_prev_period'] = 'Periodo precedente';
$string['tutor_usage_report_range_too_long'] = 'Gli intervalli di date personalizzati non possono superare i sei mesi.';
$string['tutor_usage_report_rolescope_all'] = 'Tutti';
$string['tutor_usage_report_rolescope_students'] = 'Studenti';
$string['tutor_usage_report_rolescope_teachers'] = 'Docenti';
$string['tutor_usage_report_stacked_bar'] = 'Messaggi per modalità nel tempo';
$string['tutor_usage_report_summary'] = 'Riepilogo';
$string['tutor_usage_report_synthesis_button'] = 'Genera la sintesi';
$string['tutor_usage_report_synthesis_coverage'] = '{$a->students} / {$a->enrolled} studenti iscritti hanno usato il tutor';
$string['tutor_usage_report_synthesis_coverage_low'] = 'Meno della metà degli studenti iscritti ha usato il tutor, quindi la sintesi potrebbe non rappresentare il gruppo.';
$string['tutor_usage_report_synthesis_coverage_students'] = '{$a} studenti hanno usato il tutor';
$string['tutor_usage_report_synthesis_failed'] = 'Non è stato possibile generare la sintesi.';
$string['tutor_usage_report_synthesis_generate_period'] = 'Genera per questo periodo';
$string['tutor_usage_report_synthesis_generating'] = 'Generazione della sintesi…';
$string['tutor_usage_report_synthesis_intro'] = 'Genera una sintesi di ciò che gli studenti hanno chiesto al tutor nel periodo del report.';
$string['tutor_usage_report_synthesis_messages'] = '{$a} messaggi degli studenti nel periodo';
$string['tutor_usage_report_synthesis_nostudent'] = 'Nessuno studente ha usato il tutor nel periodo coperto.';
$string['tutor_usage_report_synthesis_pending_other'] = 'È in corso la generazione di una sintesi per il periodo dal {$a->from} al {$a->to}.';
$string['tutor_usage_report_synthesis_stale'] = 'Questa sintesi copre dal {$a->from} al {$a->to}.';
$string['tutor_usage_report_synthesis_title'] = 'Sintesi delle conversazioni degli studenti';
$string['tutor_usage_report_synthesis_toofew'] = 'Troppo pochi studenti hanno usato il tutor nel periodo coperto per una sintesi anonima. Scegli un periodo più lungo.';
$string['tutor_usage_report_synthesis_truncated'] = 'La sintesi ha letto un campione degli scambi più recenti di ogni studente.';
$string['tutor_usage_report_synthesis_unchanged'] = 'Nessun nuovo messaggio dall\'ultima sintesi.';
$string['tutor_usage_report_synthesis_update'] = 'Aggiorna';
$string['tutor_usage_report_table_courses'] = 'Corsi';
$string['tutor_usage_report_table_modules'] = 'Attività';
$string['tutor_usage_report_table_users'] = 'Utenti';
$string['tutor_usage_report_timezone_note'] = 'Date e orari usano il fuso orario del sito ({$a}).';
$string['tutor_usage_report_view_custom'] = 'Intervallo personalizzato';
$string['tutor_usage_report_view_month'] = 'Mese';
$string['tutor_usage_report_view_week'] = 'Settimana';
$string['type'] = 'Tipo';
$string['view_credit_report'] = 'Visualizza report utilizzo crediti';
$string['viewtutorusage'] = 'Visualizza report utilizzo tutor nei corsi';
$string['viewtutorusage_desc'] = 'Consente di visualizzare analisi sull\'utilizzo del tutor e dettagli per utente nei corsi in cui è assegnata questa capability. Report ed export includono nomi utente.';
$string['viewtutorusagesite'] = 'Visualizza report utilizzo tutor a livello di sito';
$string['viewtutorusagesite_desc'] = 'Consente analisi sull\'utilizzo del tutor su tutti i corsi, inclusi export con nomi di utenti e corsi. Assegnare solo a ruoli fidati.';
$string['viewusage_desc'] = 'Consente l\'accesso alla panoramica, al report dettagliato e alle esportazioni dell\'utilizzo crediti su tutto il sito. Il report include nomi di utenti e corsi. Assegnare solo a ruoli fidati; i manager la ricevono per impostazione predefinita. Gli utenti con local/dixeo:manage possono aprire il report.';
