<?php
class fatturapa_viewer extends rcube_plugin
{
    public $task = 'mail';

    function init()
    {
        $this->add_hook('message_objects', array($this, 'add_invoice_button'));
        $this->register_action('plugin.view_fatturapa', array($this, 'render_invoice_page'));
        $this->register_action('plugin.download_fatturapa', array($this, 'download_invoice_file'));
    }

    function add_invoice_button($args)
    {
        $rcmail = rcmail::get_instance();
        $message = $args['message'];

        $has_valid_invoice = false;

        if (!empty($message->attachments)) {
            foreach ($message->attachments as $attach) {
                $filename_lc = strtolower($attach->filename);

                $is_xml = str_ends_with($filename_lc, '.xml');
                $is_p7m = str_ends_with($filename_lc, '.p7m');
                $is_not_daticert = strpos($filename_lc, 'daticert') === false;
                $is_not_postacert = strpos($filename_lc, 'postacert') === false;
                $is_metadata = strpos($filename_lc, '_mt_') !== false;

                // Controllo con parole intere tramite confini di parola (\b)
				$has_sdi_naming = (
					str_starts_with($filename_lc, 'it') ||
					str_starts_with($filename_lc, 'sm') ||
					preg_match('/(^|[^a-z])sm([0-9]|_|-|$)/', $filename_lc) ||
					preg_match('/([0-9]|_)sm([^a-z]|$)/', $filename_lc) ||
					preg_match('/\bfattura\b/', $filename_lc) ||
					preg_match('/\bricevuta\b/', $filename_lc) ||
					preg_match('/\bnotifica\b/', $filename_lc) ||
					strpos($filename_lc, '_rc_') !== false ||
					strpos($filename_lc, '_ns_') !== false ||
					strpos($filename_lc, '_mc_') !== false
				);

                if (($is_xml or $is_p7m) and $is_not_daticert and $is_not_postacert and !$is_metadata and $has_sdi_naming) {
                    $has_valid_invoice = true;

                    $url_view = $rcmail->url(array(
                        '_task' => 'mail',
                        '_action' => 'plugin.view_fatturapa',
                        '_mbox' => $rcmail->output->get_env('mailbox'),
                        '_uid' => $message->uid,
                        '_part' => $attach->mime_id,
                        '_filename' => $attach->filename
                    ));

                    $url_download = $rcmail->url(array(
                        '_task' => 'mail',
                        '_action' => 'plugin.download_fatturapa',
                        '_mbox' => $rcmail->output->get_env('mailbox'),
                        '_uid' => $message->uid,
                        '_part' => $attach->mime_id,
                        '_filename' => $attach->filename
                    ));

                    $is_scarto = (strpos($filename_lc, '_ns_') !== false || strpos($filename_lc, 'scarto') !== false);
                    $is_impossibilita = (strpos($filename_lc, '_mc_') !== false || strpos($filename_lc, 'impossibilita') !== false);
                    $is_receipt = (preg_match('/\bricevuta\b/', $filename_lc) || preg_match('/\bnotifica\b/', $filename_lc) || strpos($filename_lc, '_rc_') !== false);

                    if ($is_scarto) {
                        $label = 'NOTIFICA DI SCARTO';
                        $bg_color = '#d9534f';
                    } elseif ($is_impossibilita) {
                        $label = 'RECAPITO IMPOSSIBILE';
                        $bg_color = '#f0ad4e';
                    } elseif ($is_receipt) {
                        $label = 'RICEVUTA DI CONSEGNA';
                        $bg_color = '#5cb85c';
                    } else {
                        $label = 'FATTURA ELETTRONICA';
                        $bg_color = '#0275d8';
                    }

                    $download_tooltip = 'Scarica file originale';
                    $fullscreen_tooltip = 'Schermo intero';

                    $html_preview = '<div class="fatturapa-embedded-container" style="margin-bottom: 25px; border: 1px solid #ccd0d4; border-radius: 6px; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,0.05); font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, sans-serif;">';
                    
                    $html_preview .= '<div style="background: #f8f9fa; padding: 10px 15px; border-bottom: 1px solid #ccd0d4; display: flex; justify-content: space-between; align-items: center; border-top-left-radius: 6px; border-top-right-radius: 6px;">';
                    
                    // Sezione Sinistra: Download
                    $html_preview .= '<div style="display: flex; align-items: center;">';
                    $html_preview .= '<a href="' . $url_download . '" title="' . htmlspecialchars($download_tooltip) . '" style="background: ' . $bg_color . '; color: #fff; width: 28px; height: 28px; text-decoration: none; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; box-sizing: border-box; flex-shrink: 0;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M19 12l-7 7-7-7"/></svg></a>';
                    $html_preview .= '</div>';

                    // Sezione Centrale: Blocco unificato (Descrizione Tipo Documento prima, Nome File poi)
                    $html_preview .= '<div style="display: inline-flex; align-items: center; height: 28px; border: 1px solid #ccd0d4; border-radius: 4px; background: #fff; overflow: hidden; box-sizing: border-box;">';
                    $html_preview .= '<span style="background: ' . $bg_color . '; color: #fff; padding: 0 12px; font-size: 11px; font-weight: bold; height: 100%; display: inline-flex; align-items: center;">' . $label . '</span>';
                    $html_preview .= '<span style="padding: 0 12px; font-size: 13px; color: #333; height: 100%; display: inline-flex; align-items: center;">' . htmlspecialchars($attach->filename) . '</span>';
                    $html_preview .= '</div>';

                    // Sezione Destra: Pulsante Schermo Intero ad icona
                    $html_preview .= '<div style="display: flex; align-items: center;">';
                    $html_preview .= '<a href="' . $url_view . '" target="_blank" title="' . htmlspecialchars($fullscreen_tooltip) . '" style="background: ' . $bg_color . '; color: #fff; width: 28px; height: 28px; text-decoration: none; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; box-sizing: border-box;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/></svg></a>';
                    $html_preview .= '</div>';
                    
                    $html_preview .= '</div>';

                    $html_preview .= '<div style="padding: 0; background: #fff;">';
                    $html_preview .= '<iframe src="' . $url_view . '" style="width: 100%; height: 600px; border: none; display: block;" sandbox="allow-same-origin allow-scripts allow-popups"></iframe>';
                    $html_preview .= '</div>';
                    
                    $html_preview .= '</div>';

                    // Script JavaScript per nascondere il div .rcmBody e posizionare la nostra anteprima
                    $rcmail->output->add_script('
                        $(document).ready(function(){
                            function hideRcmBodyAndInsert() {
                                $(".rcmBody").hide();
                                
                                var $target = $(".rcmBody").first().parent();
                                if ($target.length && !$target.find(".fatturapa-embedded-container").length) {
                                    $target.prepend(\'' . addslashes($html_preview) . '\');
                                }
                            }

                            hideRcmBodyAndInsert();
                            setTimeout(hideRcmBodyAndInsert, 200);

                            var observer = new MutationObserver(function(mutations) {
                                hideRcmBodyAndInsert();
                            });
                            observer.observe(document.body, { childList: true, subtree: true });
                        });
                    ', 'docready');

                    break;
                }
            }
        }

        if ($has_valid_invoice) {
            $rcmail->output->add_header('<style>
                .rcmBody { display: none !important; }
                #attachmentslist, .attachmentslist, .message-attachments { display: none !important; }
            </style>');
        }

        return $args;
    }

    function download_invoice_file()
    {
        try {
            $rcmail = rcmail::get_instance();
            
            $uid = rcube_utils::get_input_value('_uid', rcube_utils::INPUT_GET);
            $part = rcube_utils::get_input_value('_part', rcube_utils::INPUT_GET);
            $filename = rcube_utils::get_input_value('_filename', rcube_utils::INPUT_GET);
            $mbox = rcube_utils::get_input_value('_mbox', rcube_utils::INPUT_GET);
            
            $rcmail->storage->set_folder($mbox);
            $file_content = $rcmail->storage->get_message_part($uid, $part);

            if (empty($file_content)) {
                header('Content-Type: text/html; charset=utf-8');
                echo "<h3>Errore Allegato</h3>Impossibile leggere il file dal server IMAP.";
                exit;
            }

            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . strlen($file_content));
            echo $file_content;
            exit;

        } catch (Exception $e) {
            header('Content-Type: text/html; charset=utf-8');
            echo "<h3>Errore durante il download</h3>" . htmlspecialchars($e->getMessage());
            exit;
        }
    }

    function render_invoice_page()
    {
        try {
            $rcmail = rcmail::get_instance();
            
            $uid = rcube_utils::get_input_value('_uid', rcube_utils::INPUT_GET);
            $part = rcube_utils::get_input_value('_part', rcube_utils::INPUT_GET);
            $filename = rcube_utils::get_input_value('_filename', rcube_utils::INPUT_GET);
            $mbox = rcube_utils::get_input_value('_mbox', rcube_utils::INPUT_GET);
            
            $rcmail->storage->set_folder($mbox);
            $file_content = $rcmail->storage->get_message_part($uid, $part);

            if (empty($file_content)) {
                header('Content-Type: text/html; charset=utf-8');
                echo "<h3>Errore Allegato</h3>Impossibile leggere il file dal server IMAP.";
                exit;
            }

            $filename_lc = strtolower($filename);
            $xmlRaw = '';

            if (strpos($filename_lc, '.p7m') !== false) {
                if (strpos($file_content, 'Content-Type:') !== false) {
                    $parts = explode("\r\n\r\n", $file_content, 2);
                    $file_content = isset($parts[1]) ? $parts[1] : $file_content;
                }

                $dirTemp = sys_get_temp_dir() . DIRECTORY_SEPARATOR;
                $xmlRaw = $this->stripP7MData($file_content, $dirTemp);

                if (empty($xmlRaw)) {
                    $raw_bin = $file_content;
                    if (base64_decode($raw_bin, true)) {
                        $raw_bin = base64_decode($raw_bin);
                    }
                    
                    $pos = stripos($raw_bin, '<?xml');
                    if ($pos === false) { $pos = stripos($raw_bin, '<p:FatturaElettronica'); }
                    if ($pos === false) { $pos = stripos($raw_bin, '<FatturaElettronica'); }
                    if ($pos !== false) {
                        $xmlRaw = substr($raw_bin, $pos);
                    }
                }
            } else {
                $xmlRaw = $file_content;
            }

            $xmlRaw = preg_replace('/^[\xEF\xBB\xBF\x1A\x20\r\n\t]+/', '', $xmlRaw);
            $xmlRaw = preg_replace('/<\?.*?\?>/ms', '', $xmlRaw);

            $end_tags = array('</p:FatturaElettronica>', '</FatturaElettronica>', '</RicevutaConsegna>', '</RicevutaScarto>', '</NotificaScarto>', '</NotificaEsito>', '</RicevutaImpossibilitaRecapito>');
            foreach ($end_tags as $end_tag) {
                $end_pos = stripos($xmlRaw, $end_tag);
                if ($end_pos !== false) {
                    $xmlRaw = substr($xmlRaw, 0, $end_pos + strlen($end_tag));
                    break;
                }
            }

            $is_scarto_file = (strpos($xmlRaw, 'RicevutaScarto') !== false || strpos($xmlRaw, 'NotificaScarto') !== false || strpos($filename_lc, 'scarto') !== false || strpos($filename_lc, '_ns_') !== false);
            $is_impossibilita_file = (strpos($xmlRaw, 'RicevutaImpossibilitaRecapito') !== false || strpos($filename_lc, '_mc_') !== false || strpos($filename_lc, 'impossibilita') !== false);
            $is_consegna_file = (strpos($xmlRaw, 'RicevutaConsegna') !== false || preg_match('/\bricevuta\b/', $filename_lc) || strpos($filename_lc, '_rc_') !== false);

            header('Content-Type: text/html; charset=utf-8');

            // ==========================================
            // 1. GESTIONE NOTIFICA DI SCARTO
            // ==========================================
            if ($is_scarto_file) {
                preg_match('/<IdentificativoSdI>(.*?)<\/IdentificativoSdI>/', $xmlRaw, $m1);
                preg_match('/<NomeFile>(.*?)<\/NomeFile>/', $xmlRaw, $m2);
                preg_match('/<Hash>(.*?)<\/Hash>/', $xmlRaw, $m_hash);
                preg_match('/<DataOraRicezione>(.*?)<\/DataOraRicezione>/', $xmlRaw, $m3);
                preg_match('/<Codice>(.*?)<\/Codice>/', $xmlRaw, $m4);
                preg_match('/<Descrizione>(.*?)<\/Descrizione>/', $xmlRaw, $m5);
                preg_match('/<MessageId>(.*?)<\/MessageId>/', $xmlRaw, $m_msg);
                preg_match('/<PecMessageId>(.*?)<\/PecMessageId>/', $xmlRaw, $m_pec);

                $data_ricezione = !empty($m3[1]) ? str_replace('T', ' ', $m3[1]) : '';

                echo '<div style="font-family:sans-serif; padding:30px; max-width:850px; margin:30px auto; background:#fff; border:1px solid #f5c6cb; border-left:6px solid #dc3545; border-radius:6px; box-shadow:0 4px 10px rgba(0,0,0,0.08);">';
                echo '<h2 style="margin-top:0; color:#dc3545; font-size:24px; border-bottom:2px solid #dc3545; padding-bottom:10px;">🛑 Notifica di Scarto</h2>';
                echo '<p style="color:#555; font-size:15px; margin-top:15px;">Il file <b>' . htmlspecialchars($filename) . '</b> attesta che la fattura trasmessa è stata scartata dal Sistema di Interscambio.</p>';
                echo '<table style="width:100%; border-collapse:collapse; margin-top:20px; font-size:14px; color:#333;">';
                if (!empty($m1[1])) echo '<tr style="border-bottom:1px solid #eee;"><td style="padding:12px; font-weight:bold; width:30%; background:#fcfcfc;">Identificativo SdI:</td><td style="padding:12px;">' . htmlspecialchars($m1[1]) . '</td></tr>';
                if (!empty($m2[1])) echo '<tr style="border-bottom:1px solid #eee;"><td style="padding:12px; font-weight:bold; background:#fcfcfc;">Nome File:</td><td style="padding:12px;">' . htmlspecialchars($m2[1]) . '</td></tr>';
                if (!empty($m_hash[1])) echo '<tr style="border-bottom:1px solid #eee;"><td style="padding:12px; font-weight:bold; background:#fcfcfc;">Hash:</td><td style="padding:12px; word-break:break-all; font-family:monospace; font-size:12px;">' . htmlspecialchars($m_hash[1]) . '</td></tr>';
                if (!empty($data_ricezione)) echo '<tr style="border-bottom:1px solid #eee;"><td style="padding:12px; font-weight:bold; background:#fcfcfc;">Data e Ora Ricezione:</td><td style="padding:12px;">' . htmlspecialchars($data_ricezione) . '</td></tr>';
                if (!empty($m4[1])) echo '<tr style="border-bottom:1px solid #eee;"><td style="padding:12px; font-weight:bold; background:#fcfcfc; color:#dc3545;">Codice Errore:</td><td style="padding:12px; font-weight:bold; color:#dc3545;">' . htmlspecialchars($m4[1]) . '</td></tr>';
                if (!empty($m5[1])) echo '<tr style="border-bottom:1px solid #eee;"><td style="padding:12px; font-weight:bold; background:#fcfcfc;">Motivazione:</td><td style="padding:12px; color:#721c24; background:#fff5f5; font-weight:500;">' . htmlspecialchars($m5[1]) . '</td></tr>';
                if (!empty($m_msg[1])) echo '<tr style="border-bottom:1px solid #eee;"><td style="padding:12px; font-weight:bold; background:#fcfcfc;">Message ID:</td><td style="padding:12px;">' . htmlspecialchars($m_msg[1]) . '</td></tr>';
                if (!empty($m_pec[1])) echo '<tr style="border-bottom:1px solid #eee;"><td style="padding:12px; font-weight:bold; background:#fcfcfc;">PEC Message ID:</td><td style="padding:12px; word-break:break-all; font-size:12px;">' . htmlspecialchars($m_pec[1]) . '</td></tr>';
                echo '</table></div>';
                exit;
            }

            // ==========================================
            // 2. GESTIONE RECAPITO IMPOSSIBILE
            // ==========================================
            elseif ($is_impossibilita_file) {
                preg_match('/<IdentificativoSdI>(.*?)<\/IdentificativoSdI>/', $xmlRaw, $m1);
                preg_match('/<NomeFile>(.*?)<\/NomeFile>/', $xmlRaw, $m2);
                preg_match('/<Hash>(.*?)<\/Hash>/', $xmlRaw, $m_hash);
                preg_match('/<DataOraRicezione>(.*?)<\/DataOraRicezione>/', $xmlRaw, $m3);
                preg_match('/<MessageId>(.*?)<\/MessageId>/', $xmlRaw, $m_msg);
                preg_match('/<PecMessageId>(.*?)<\/PecMessageId>/', $xmlRaw, $m_pec);

                $data_ricezione = !empty($m3[1]) ? str_replace('T', ' ', $m3[1]) : '';

                echo '<div style="font-family:sans-serif; padding:30px; max-width:850px; margin:30px auto; background:#fff; border:1px solid orange; border-left:6px solid orange; border-radius:6px; box-shadow:0 4px 10px rgba(0,0,0,0.08);">';
                echo '<h2 style="margin-top:0; color:#856404; font-size:24px; border-bottom:2px solid orange; padding-bottom:10px;">⚠️ Recapito Impossibile</h2>';
                echo '<p style="color:#555; font-size:15px; margin-top:15px;">Il file <b>' . htmlspecialchars($filename) . '</b> attesta che il SdI <b>non è riuscito a recapitare la fattura</b> al destinatario (canale telematico o PEC non raggiungibili/errati). La fattura è comunque legalmente emessa, ma è necessario informare il cliente.</p>';
                
                echo '<table style="width:100%; border-collapse:collapse; margin-top:20px; font-size:14px; color:#333;">';
                if (!empty($m1[1])) echo '<tr style="border-bottom:1px solid #eee;"><td style="padding:12px; font-weight:bold; width:30%; background:#fcfcfc;">Identificativo SdI:</td><td style="padding:12px;">' . htmlspecialchars($m1[1]) . '</td></tr>';
                if (!empty($m2[1])) echo '<tr style="border-bottom:1px solid #eee;"><td style="padding:12px; font-weight:bold; background:#fcfcfc;">Nome File:</td><td style="padding:12px;">' . htmlspecialchars($m2[1]) . '</td></tr>';
                if (!empty($m_hash[1])) echo '<tr style="border-bottom:1px solid #eee;"><td style="padding:12px; font-weight:bold; background:#fcfcfc;">Hash:</td><td style="padding:12px; word-break:break-all; font-family:monospace; font-size:12px;">' . htmlspecialchars($m_hash[1]) . '</td></tr>';
                if (!empty($data_ricezione)) echo '<tr style="border-bottom:1px solid #eee;"><td style="padding:12px; font-weight:bold; background:#fcfcfc;">Data e Ora Ricezione:</td><td style="padding:12px;">' . htmlspecialchars($data_ricezione) . '</td></tr>';
                if (!empty($m_msg[1])) echo '<tr style="border-bottom:1px solid #eee;"><td style="padding:12px; font-weight:bold; background:#fcfcfc;">Message ID:</td><td style="padding:12px;">' . htmlspecialchars($m_msg[1]) . '</td></tr>';
                if (!empty($m_pec[1])) echo '<tr style="border-bottom:1px solid #eee;"><td style="padding:12px; font-weight:bold; background:#fcfcfc;">PEC Message ID:</td><td style="padding:12px; word-break:break-all; font-size:12px;">' . htmlspecialchars($m_pec[1]) . '</td></tr>';
                echo '</table></div>';
                exit;
            }

            // ==========================================
            // 3. GESTIONE RICEVUTA DI CONSEGNA
            // ==========================================
            elseif ($is_consegna_file) {
                preg_match('/<IdentificativoSdI>(.*?)<\/IdentificativoSdI>/', $xmlRaw, $m1);
                preg_match('/<NomeFile>(.*?)<\/NomeFile>/', $xmlRaw, $m2);
                preg_match('/<Hash>(.*?)<\/Hash>/', $xmlRaw, $m_hash);
                preg_match('/<DataOraRicezione>(.*?)<\/DataOraRicezione>/', $xmlRaw, $m3);
                preg_match('/<DataOraConsegna>(.*?)<\/DataOraConsegna>/', $xmlRaw, $m_consegna);
                preg_match('/<Codice>(.*?)<\/Codice>/', $xmlRaw, $m_codice);
                preg_match('/<Descrizione>(.*?)<\/Descrizione>/', $xmlRaw, $m_desc);
                preg_match('/<MessageId>(.*?)<\/MessageId>/', $xmlRaw, $m_msg);
                preg_match('/<PecMessageId>(.*?)<\/PecMessageId>/', $xmlRaw, $m_pec);

                $data_ricezione = !empty($m3[1]) ? str_replace('T', ' ', $m3[1]) : '';
                $data_consegna = !empty($m_consegna[1]) ? str_replace('T', ' ', $m_consegna[1]) : '';

                echo '<div style="font-family:sans-serif; padding:30px; max-width:850px; margin:30px auto; background:#fff; border:1px solid green; border-left:6px solid green; border-radius:6px; box-shadow:0 4px 10px rgba(0,0,0,0.08);">';
                echo '<h2 style="margin-top:0; color:#28a745; font-size:24px; border-bottom:2px solid green; padding-bottom:10px;">✅ Ricevuta di Consegna</h2>';
                echo '<p style="color:#555; font-size:15px; margin-top:15px;">Dettagli della ricevuta telematica per il file: <b>' . htmlspecialchars($filename) . '</b></p>';
                
                echo '<table style="width:100%; border-collapse:collapse; margin-top:20px; font-size:14px; color:#333;">';
                if (!empty($m1[1])) echo '<tr style="border-bottom:1px solid #eee;"><td style="padding:12px; font-weight:bold; width:30%; background:#fcfcfc;">Identificativo SdI:</td><td style="padding:12px;">' . htmlspecialchars($m1[1]) . '</td></tr>';
                if (!empty($m2[1])) echo '<tr style="border-bottom:1px solid #eee;"><td style="padding:12px; font-weight:bold; background:#fcfcfc;">Nome File:</td><td style="padding:12px;">' . htmlspecialchars($m2[1]) . '</td></tr>';
                if (!empty($m_hash[1])) echo '<tr style="border-bottom:1px solid #eee;"><td style="padding:12px; font-weight:bold; background:#fcfcfc;">Hash:</td><td style="padding:12px; word-break:break-all; font-family:monospace; font-size:12px;">' . htmlspecialchars($m_hash[1]) . '</td></tr>';
                if (!empty($data_ricezione)) echo '<tr style="border-bottom:1px solid #eee;"><td style="padding:12px; font-weight:bold; background:#fcfcfc;">Data e Ora Ricezione SdI:</td><td style="padding:12px;">' . htmlspecialchars($data_ricezione) . '</td></tr>';
                if (!empty($data_consegna)) echo '<tr style="border-bottom:1px solid #eee;"><td style="padding:12px; font-weight:bold; background:#fcfcfc;">Data e Ora Consegna:</td><td style="padding:12px;">' . htmlspecialchars($data_consegna) . '</td></tr>';
                if (!empty($m_codice[1])) echo '<tr style="border-bottom:1px solid #eee;"><td style="padding:12px; font-weight:bold; background:#fcfcfc;">Codice Canale:</td><td style="padding:12px;">' . htmlspecialchars($m_codice[1]) . '</td></tr>';
                if (!empty($m_desc[1])) echo '<tr style="border-bottom:1px solid #eee;"><td style="padding:12px; font-weight:bold; background:#fcfcfc;">Descrizione Canale:</td><td style="padding:12px;">' . htmlspecialchars($m_desc[1]) . '</td></tr>';
                if (!empty($m_msg[1])) echo '<tr style="border-bottom:1px solid #eee;"><td style="padding:12px; font-weight:bold; background:#fcfcfc;">Message ID:</td><td style="padding:12px;">' . htmlspecialchars($m_msg[1]) . '</td></tr>';
                if (!empty($m_pec[1])) echo '<tr style="border-bottom:1px solid #eee;"><td style="padding:12px; font-weight:bold; background:#fcfcfc;">PEC Message ID:</td><td style="padding:12px; word-break:break-all; font-size:12px;">' . htmlspecialchars($m_pec[1]) . '</td></tr>';
                echo '</table></div>';
                exit;
            }

            // ==========================================
            // 4. GESTIONE FATTURA ORDINARIA (XSLT)
            // ==========================================
            else {
                $xmlDoc = new DOMDocument();
                libxml_use_internal_errors(true);
                if (!@$xmlDoc->loadXML("<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n" . ltrim($xmlRaw))) {
                    echo "<h3>Errore Struttura XML</h3>Il contenuto estratto non corrisponde a un XML valido.";
                    exit;
                }

                $xslName = 'FatturaOrdinaria.xsl';
                $xsl_path = __DIR__ . DIRECTORY_SEPARATOR . 'stylesheets' . DIRECTORY_SEPARATOR . $xslName;

                if (!file_exists($xsl_path)) {
                    echo "<h3>Errore File XSLT Mancante</h3>";
                    exit;
                }

                $xsl_doc = new DOMDocument();
                if (@$xsl_doc->load($xsl_path) and class_exists('XSLTProcessor')) {
                    $proc = new XSLTProcessor();
                    if (@$proc->importStyleSheet($xsl_doc)) {
                        header('Content-Disposition: inline;');
                        echo $proc->transformToXML($xmlDoc);
                        exit;
                    }
                }

                echo "<h3>Errore di Elaborazione</h3>";
                exit;
            }

        } catch (Exception $e) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<div style="font-family:sans-serif; padding:20px; color:#721c24; background:#f8d7da; border:1px solid #f5c6cb; border-radius:5px; margin:20px;">';
            echo '<h3>Errore imprevisto</h3><p>' . htmlspecialchars($e->getMessage()) . '</p></div>';
            exit;
        }
    }

    private function stripP7MData($string, $dirTemp) {
        $uid = uniqid('tmp_', true);
        $fileP7M = $dirTemp . $uid . '.p7m';
        $filePem = $dirTemp . $uid . '.pem';
        $fileXml = $dirTemp . $uid . '.xml';

        if (base64_decode($string, true)) {
            $string = base64_decode($string);
        }
        
        file_put_contents($fileP7M, $string);
        $this->DerToSmime($fileP7M);

        $content = null;
        if (function_exists('openssl_cms_verify')) {
            @openssl_cms_verify($fileP7M, OPENSSL_CMS_NOVERIFY + OPENSSL_CMS_NOSIGS, $filePem);
            if (file_exists($filePem)) {
                @openssl_cms_verify($fileP7M, OPENSSL_CMS_NOVERIFY + OPENSSL_CMS_NOSIGS, $filePem, [], $filePem, $fileXml);
                if (file_exists($fileXml)) {
                    $content = file_get_contents($fileXml);
                    @unlink($fileXml);
                }
                @unlink($filePem);
            }
        }
        
        @unlink($fileP7M);
        return $content;
    }

    private function DerToSmime($filePath) {
        $from = file_get_contents($filePath);
        $to_data = "MIME-Version: 1.0\r\n" .
                   "Content-Disposition: attachment; filename=\"smime.p7m\"\r\n" .
                   "Content-Type: application/pkcs7-mime; smime-type=signed-data; name=\"smime.p7m\"\r\n" .
                   "Content-Transfer-Encoding: base64\r\n\r\n";
        $to_data .= chunk_split(base64_encode($from));
        return file_put_contents($filePath, $to_data);
    }
}
