<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Webklex\PHPIMAP\ClientManager;
use Webklex\PHPIMAP\Client;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Carbon\Carbon;

class CorreoController extends Controller
{
    /**
     * Muestra el formulario para ingresar la contraseña del correo.
     */
    public function login()
    {
        if (Session::has('webmail_password')) {
            return redirect()->route('admin.webmail.index');
        }

        return view('admin.correo.login');
    }

    /**
     * Procesa la contraseña y valida la conexión IMAP.
     */
    public function connect(Request $request)
    {
        $request->validate([
            'email_password' => 'required|string',
        ]);

        $userEmail = auth()->user()->email;

        try {
            $client = $this->makeClient($userEmail, $request->email_password);
            $client->connect();

            Session::put('webmail_password', $request->email_password);
            Session::put('webmail_email', $userEmail);

            return redirect()->route('admin.webmail.index');

        } catch (\Exception $e) {
            return back()->withErrors(['email_password' => 'No se pudo conectar: ' . $e->getMessage()]);
        }
    }

    /**
     * Normaliza el asunto para agrupar conversaciones.
     * Remueve prefijos como Re:, Fwd:, etc.
     */
    protected function normalizeSubject($subject)
    {
        $subject = mb_decode_mimeheader($subject);
        // Remover prefijos de respuesta/reenvío en varios idiomas
        $patterns = [
            '/^(Re|RE|re|Fwd|FWD|fwd|Fw|FW|fw|RV|rv|Rv|AW|aw|Aw):\s*/i',
            '/^\[.*?\]\s*/', // Remover [tags]
        ];
        
        foreach ($patterns as $pattern) {
            $subject = preg_replace($pattern, '', $subject);
        }
        
        return trim($subject);
    }

    /**
     * Muestra la bandeja de entrada con correos agrupados por conversación.
     */
    public function index()
    {
        if (!Session::has('webmail_password')) {
            return redirect()->route('admin.webmail.login');
        }

        $email = Session::get('webmail_email');
        $password = Session::get('webmail_password');

        try {
            $client = $this->makeClient($email, $password);
            $client->connect();

            $folder = $client->getFolder('INBOX');
            // Obtener últimos 50 mensajes para mejor agrupación
            $rawMessages = $folder->messages()->all()->limit(50)->get(); 
            
            // Procesar mensajes y agrupar por conversación (asunto normalizado)
            $conversations = [];
            
            foreach ($rawMessages as $message) {
                $replyToArr = $message->getReplyTo();
                $replyTo = null;
                if ($replyToArr && isset($replyToArr[0])) {
                    $replyTo = $replyToArr[0]->mail;
                }
                
                $message->replyToEmail = $replyTo;
                $message->normalizedSubject = $this->normalizeSubject($message->getSubject());
                
                // Verificar si el mensaje está leído (flag Seen)
                $flags = $message->getFlags()->toArray();
                $isSeen = in_array('Seen', $flags) || in_array('\Seen', $flags);
                
                $key = Str::slug($message->normalizedSubject);
                
                if (!isset($conversations[$key])) {
                    $conversations[$key] = [
                        'subject' => $message->normalizedSubject,
                        'messages' => [],
                        'latestDate' => $message->getDate(),
                        'messageCount' => 0,
                        'participants' => [],
                        'latestUid' => $message->getUid(),
                        'hasUnread' => false,
                        'messageUids' => [],
                    ];
                }
                
                $conversations[$key]['messages'][] = $message;
                $conversations[$key]['messageCount']++;
                $conversations[$key]['messageUids'][] = $message->getUid();
                
                // Si cualquier mensaje no está leído, marcar conversación como no leída
                if (!$isSeen) {
                    $conversations[$key]['hasUnread'] = true;
                }
                
                // Actualizar la fecha más reciente
                if ($message->getDate() > $conversations[$key]['latestDate']) {
                    $conversations[$key]['latestDate'] = $message->getDate();
                    $conversations[$key]['latestUid'] = $message->getUid();
                }
                
                // Agregar participantes únicos
                $fromEmail = $message->getFrom()[0]->mail ?? '';
                if ($fromEmail && !in_array($fromEmail, $conversations[$key]['participants'])) {
                    $conversations[$key]['participants'][] = $fromEmail;
                }
            }
            
            // Ordenar conversaciones por fecha más reciente
            usort($conversations, function($a, $b) {
                return $b['latestDate'] <=> $a['latestDate'];
            });
            
            // Ordenar mensajes dentro de cada conversación por fecha ascendente
            foreach ($conversations as &$conv) {
                usort($conv['messages'], function($a, $b) {
                    return $a->getDate() <=> $b->getDate();
                });
            }

            return view('admin.correo.index', compact('conversations'));

        } catch (\Exception $e) {
            Session::forget(['webmail_password', 'webmail_email']);
            return redirect()->route('admin.webmail.login')
                ->withErrors(['global' => 'Error de conexión o sesión expirada.']);
        }
    }

    public function logout()
    {
        Session::forget(['webmail_password', 'webmail_email']);
        return redirect()->route('dashboard');
    }

    /**
     * Muestra una conversación completa (todos los mensajes del hilo).
     */
    public function show($uid)
    {
        if (!Session::has('webmail_password')) return redirect()->route('admin.webmail.login');

        try {
            $client = $this->makeClient(Session::get('webmail_email'), Session::get('webmail_password'));
            $client->connect();
            
            $userEmail = Session::get('webmail_email');
            
            // Buscar mensaje principal por UID en INBOX
            $inboxFolder = $client->getFolder('INBOX');
            $mainMessage = $inboxFolder->query()->getMessage($uid);
            $normalizedSubject = $this->normalizeSubject($mainMessage->getSubject());
            
            $threadMessages = [];
            
            // Obtener mensajes de INBOX
            $inboxMessages = $inboxFolder->messages()->all()->limit(100)->get();
            foreach ($inboxMessages as $msg) {
                $msgNormalizedSubject = $this->normalizeSubject($msg->getSubject());
                if (Str::slug($msgNormalizedSubject) === Str::slug($normalizedSubject)) {
                    $threadMessages[] = $this->formatMessageForThread($msg, $userEmail, false);
                }
            }
            
            // Intentar obtener mensajes de SENT (diferentes nombres posibles)
            $sentFolderNames = ['Sent', 'SENT', 'Sent Items', 'Sent Messages', 'Enviados', 'INBOX.Sent'];
            foreach ($sentFolderNames as $sentFolderName) {
                try {
                    $sentFolder = $client->getFolder($sentFolderName);
                    if ($sentFolder) {
                        $sentMessages = $sentFolder->messages()->all()->limit(100)->get();
                        foreach ($sentMessages as $msg) {
                            $msgNormalizedSubject = $this->normalizeSubject($msg->getSubject());
                            if (Str::slug($msgNormalizedSubject) === Str::slug($normalizedSubject)) {
                                $threadMessages[] = $this->formatMessageForThread($msg, $userEmail, true);
                            }
                        }
                        break; // Si encontramos una carpeta SENT válida, no buscar más
                    }
                } catch (\Exception $e) {
                    // Carpeta no existe, continuar con la siguiente
                    continue;
                }
            }
            
            // Ordenar por fecha ascendente (más antiguo primero)
            usort($threadMessages, function($a, $b) {
                return $a['date'] <=> $b['date'];
            });
            
            // Eliminar duplicados (por uid puede haber diferentes en diferentes carpetas)
            $uniqueMessages = [];
            $seenDates = [];
            foreach ($threadMessages as $msg) {
                $key = $msg['date']->format('Y-m-d H:i:s') . '-' . $msg['from'];
                if (!in_array($key, $seenDates)) {
                    $seenDates[] = $key;
                    $uniqueMessages[] = $msg;
                }
            }
            $threadMessages = $uniqueMessages;

            $conversationSubject = $normalizedSubject;
            $messageCount = count($threadMessages);

            return view('admin.correo.show', compact('threadMessages', 'conversationSubject', 'messageCount'));

        } catch (\Exception $e) {
            return back()->withErrors(['global' => 'No se pudo cargar el mensaje: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Formatea un mensaje para el hilo de conversación.
     */
    protected function formatMessageForThread($msg, $userEmail, $isSentFolder)
    {
        $replyToArr = $msg->getReplyTo();
        $replyTo = null;
        if ($replyToArr && isset($replyToArr[0])) {
            $replyTo = $replyToArr[0]->mail;
        }
        
        $fromEmail = $msg->getFrom()[0]->mail;
        
        // Determinar si es mensaje enviado por el usuario
        // Es "mío" si está en la carpeta SENT o si el from es mi email
        $isFromMe = $isSentFolder || (strtolower($fromEmail) === strtolower($userEmail));
        
        return [
            'uid' => $msg->getUid(),
            'subject' => mb_decode_mimeheader($msg->getSubject()),
            'from' => $fromEmail,
            'fromName' => mb_decode_mimeheader($msg->getFrom()[0]->personal ?? $fromEmail),
            'replyTo' => $replyTo ?? $fromEmail,
            'to' => $msg->getTo()[0]->mail ?? 'destinatario',
            'date' => Carbon::parse($msg->getDate()),
            'body' => $msg->getHTMLBody() ?: $msg->getTextBody(),
            'hasHtml' => (bool) $msg->getHTMLBody(),
            'isFromMe' => $isFromMe,
        ];
    }

    /**
     * Formulario de redacción.
     */
    public function compose()
    {
        if (!Session::has('webmail_password')) return redirect()->route('admin.webmail.login');
        return view('admin.correo.compose');
    }

    /**
     * Envía un correo usando SMTP dinámico.
     */
    public function send(Request $request)
    {
        if (!Session::has('webmail_password')) return redirect()->route('admin.webmail.login');

        $request->validate([
            'to' => 'required|email',
            'subject' => 'required|string',
            'body' => 'required|string'
        ]);

        $email = Session::get('webmail_email');
        $password = Session::get('webmail_password');

        try {
            // Crear el mensaje de correo
            $emailMessage = (new \Symfony\Component\Mime\Email())
                ->from($email)
                ->to($request->to)
                ->subject($request->subject)
                ->html($request->body);

            // Enviar por SMTP
            $transport = new \Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport(
                env('IMAP_HOST'),
                465,
                true
            );
            $transport->setUsername($email);
            $transport->setPassword($password);

            $mailer = new \Symfony\Component\Mailer\Mailer($transport);
            $mailer->send($emailMessage);

            // Guardar copia en carpeta Enviados vía IMAP
            try {
                $this->saveToSentFolder($email, $password, $request->to, $request->subject, $request->body);
            } catch (\Exception $e) {
                // Si falla guardar en Enviados, el correo ya se envió, solo loguear
                \Log::warning('No se pudo guardar en Enviados: ' . $e->getMessage());
            }

            return redirect()->route('admin.webmail.index')->with('success', 'Correo enviado correctamente.');

        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['global' => 'Error al enviar: ' . $e->getMessage()]);
        }
    }

    /**
     * Guarda una copia del correo enviado en la carpeta Enviados.
     */
    protected function saveToSentFolder($fromEmail, $password, $toEmail, $subject, $htmlBody)
    {
        // Verificar que la extensión imap esté disponible
        if (!function_exists('imap_append')) {
            \Log::warning('Extensión IMAP no disponible para guardar en Enviados');
            return false;
        }
        
        // Construir mensaje en formato MIME/RFC822
        $date = date('r');
        
        $rawMessage = "From: {$fromEmail}\r\n";
        $rawMessage .= "To: {$toEmail}\r\n";
        $rawMessage .= "Subject: {$subject}\r\n";
        $rawMessage .= "Date: {$date}\r\n";
        $rawMessage .= "MIME-Version: 1.0\r\n";
        $rawMessage .= "Content-Type: text/html; charset=UTF-8\r\n";
        $rawMessage .= "Content-Transfer-Encoding: quoted-printable\r\n";
        $rawMessage .= "\r\n";
        $rawMessage .= quoted_printable_encode($htmlBody);

        // Intentar guardar en diferentes nombres de carpeta Enviados
        $sentFolderNames = ['Sent', 'SENT', 'Sent Items', 'Enviados', 'INBOX.Sent'];
        $host = env('IMAP_HOST');
        $port = env('IMAP_PORT', 993);
        
        foreach ($sentFolderNames as $folderName) {
            try {
                $mailbox = "{" . $host . ":" . $port . "/imap/ssl/novalidate-cert}" . $folderName;
                $imapStream = @imap_open($mailbox, $fromEmail, $password, 0, 1, ['DISABLE_AUTHENTICATOR' => 'GSSAPI']);
                
                if ($imapStream) {
                    $result = imap_append($imapStream, $mailbox, $rawMessage, "\\Seen");
                    imap_close($imapStream);
                    
                    if ($result) {
                        \Log::info("Correo guardado en carpeta: {$folderName}");
                        return true;
                    }
                }
            } catch (\Exception $e) {
                \Log::debug("No se pudo guardar en {$folderName}: " . $e->getMessage());
                continue;
            }
        }
        
        \Log::warning('No se encontró carpeta Enviados válida');
        return false;
    }

    /**
     * Elimina un mensaje.
     */
    public function delete($uid)
    {
        if (!Session::has('webmail_password')) return redirect()->route('admin.webmail.login');

        try {
            $client = $this->makeClient(Session::get('webmail_email'), Session::get('webmail_password'));
            $client->connect();
            $folder = $client->getFolder('INBOX');
            
            $message = $folder->query()->getMessage($uid);
            $message->delete();

            return redirect()->route('admin.webmail.index')->with('success', 'Mensaje eliminado.');

        } catch (\Exception $e) {
            return back()->with('error', 'No se pudo eliminar: ' . $e->getMessage());
        }
    }

    /**
     * Elimina todos los mensajes de una conversación.
     */
    public function deleteConversation(Request $request)
    {
        if (!Session::has('webmail_password')) return redirect()->route('admin.webmail.login');

        $uids = $request->input('uids', []);
        
        if (empty($uids)) {
            return back()->with('error', 'No se especificaron mensajes para eliminar.');
        }

        try {
            $client = $this->makeClient(Session::get('webmail_email'), Session::get('webmail_password'));
            $client->connect();
            $folder = $client->getFolder('INBOX');
            
            $deletedCount = 0;
            foreach ($uids as $uid) {
                try {
                    $message = $folder->query()->getMessage($uid);
                    $message->delete();
                    $deletedCount++;
                } catch (\Exception $e) {
                    // Continuar con el siguiente mensaje
                    \Log::warning("No se pudo eliminar mensaje UID {$uid}: " . $e->getMessage());
                }
            }

            $message = $deletedCount > 1 
                ? "{$deletedCount} mensajes eliminados de la conversación."
                : "Mensaje eliminado.";

            return redirect()->route('admin.webmail.index')->with('success', $message);

        } catch (\Exception $e) {
            return back()->with('error', 'No se pudo eliminar la conversación: ' . $e->getMessage());
        }
    }

    /**
     * Helper para crear el cliente IMAP dinámicamente.
     */
    protected function makeClient($email, $password)
    {
        $cm = new ClientManager();
        return $cm->make([
            'host'          => env('IMAP_HOST'),
            'port'          => env('IMAP_PORT'),
            'encryption'    => env('IMAP_ENCRYPTION'),
            'validate_cert' => false, 
            'username'      => $email,
            'password'      => $password,
            'protocol'      => 'imap'
        ]);
    }
}
