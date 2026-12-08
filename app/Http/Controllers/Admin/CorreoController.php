<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Webklex\PHPIMAP\ClientManager;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Symfony\Component\Mime\Email;

class CorreoController extends Controller
{
    /**
     * Muestra el formulario para ingresar la contraseña del correo.
     */
    public function login()
    {
        if ($this->webmailPassword() !== null) {
            return redirect()->route('admin.webmail.index');
        }

        return view('admin.correo.login');
    }

    /**
     * Procesa la contraseña y valida la conexión IMAP.
     */
    public function connect(Request $request)
    {
        $validated = $request->validate([
            'email_password' => 'required|string|max:1024',
        ]);

        $userEmail = auth()->user()->email;

        try {
            $client = $this->makeClient($userEmail, $validated['email_password']);
            $client->connect();
            $client->disconnect();

            $this->forgetWebmail();
            Session::put('webmail_credentials', Crypt::encrypt([
                'email' => $userEmail,
                'password' => $validated['email_password'],
                'expires_at' => now()->addMinutes(config('services.webmail.session_minutes'))->timestamp,
            ]));

            return redirect()->route('admin.webmail.index');

        } catch (\Exception $e) {
            Log::warning('No se pudo conectar al webmail.', ['exception_type' => $e::class]);

            return back()->withErrors(['email_password' => 'No se pudo conectar al correo. Verifica la contraseña o vuelve a intentarlo más tarde.']);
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
        $password = $this->webmailPassword();
        if ($password === null) {
            return redirect()->route('admin.webmail.login');
        }

        $email = auth()->user()->email;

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
            $this->forgetWebmail();
            return redirect()->route('admin.webmail.login')
                ->withErrors(['global' => 'Error de conexión o sesión expirada.']);
        }
    }

    public function logout()
    {
        $this->forgetWebmail();
        return redirect()->route('dashboard');
    }

    /**
     * Muestra una conversación completa (todos los mensajes del hilo).
     */
    public function show($uid)
    {
        $password = $this->webmailPassword();
        if ($password === null) {
            return redirect()->route('admin.webmail.login');
        }

        try {
            $userEmail = auth()->user()->email;
            $client = $this->makeClient($userEmail, $password);
            $client->connect();
            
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
            Log::warning('No se pudo cargar el mensaje del webmail.', ['exception_type' => $e::class]);

            return back()->withErrors(['global' => 'No se pudo cargar el mensaje.']);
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
            'body' => $msg->getTextBody() ?: html_entity_decode(strip_tags($msg->getHTMLBody()), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'isFromMe' => $isFromMe,
        ];
    }

    /**
     * Formulario de redacción.
     */
    public function compose()
    {
        if ($this->webmailPassword() === null) {
            return redirect()->route('admin.webmail.login');
        }
        return view('admin.correo.compose');
    }

    /**
     * Envía un correo usando SMTP dinámico.
     */
    public function send(Request $request)
    {
        $password = $this->webmailPassword();
        if ($password === null) {
            return redirect()->route('admin.webmail.login');
        }

        $request->validate([
            'to' => 'required|email',
            'subject' => 'required|string',
            'body' => 'required|string'
        ]);

        $email = auth()->user()->email;

        try {
            // Crear el mensaje de correo
            $emailMessage = (new Email())
                ->from($email)
                ->to($request->to)
                ->subject($request->subject)
                ->html($request->body);

            // Enviar por SMTP
            $transport = new \Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport(
                config('services.webmail.smtp_host'),
                config('services.webmail.smtp_port'),
                true
            );
            $transport->setUsername($email);
            $transport->setPassword($password);

            $mailer = new \Symfony\Component\Mailer\Mailer($transport);
            $mailer->send($emailMessage);

            // Guardar copia en carpeta Enviados vía IMAP
            try {
                $this->saveToSentFolder($email, $password, $emailMessage);
            } catch (\Exception $e) {
                // Si falla guardar en Enviados, el correo ya se envió, solo loguear
                Log::warning('No se pudo guardar en Enviados.', ['exception_type' => $e::class]);
            }

            return redirect()->route('admin.webmail.index')->with('success', 'Correo enviado correctamente.');

        } catch (\Exception $e) {
            Log::warning('No se pudo enviar el mensaje del webmail.', ['exception_type' => $e::class]);

            return back()->withInput()->withErrors(['global' => 'No se pudo enviar el mensaje.']);
        }
    }

    /**
     * Guarda una copia del correo enviado en la carpeta Enviados.
     */
    protected function saveToSentFolder(string $email, string $password, Email $message): void
    {
        $client = $this->makeClient($email, $password);
        $client->connect();

        try {
            foreach (['Sent', 'Sent Items', 'Sent Messages', 'Enviados', 'INBOX.Sent'] as $name) {
                $folder = $client->getFolder($name);
                if ($folder !== null) {
                    $folder->appendMessage($message->toString(), ['\\Seen']);

                    return;
                }
            }

            Log::warning('No se encontró la carpeta Enviados.');
        } finally {
            $client->disconnect();
        }
    }

    /**
     * Elimina un mensaje.
     */
    public function delete($uid)
    {
        $password = $this->webmailPassword();
        if ($password === null) {
            return redirect()->route('admin.webmail.login');
        }

        try {
            $client = $this->makeClient(auth()->user()->email, $password);
            $client->connect();
            $folder = $client->getFolder('INBOX');
            
            $message = $folder->query()->getMessage($uid);
            $message->delete();

            return redirect()->route('admin.webmail.index')->with('success', 'Mensaje eliminado.');

        } catch (\Exception $e) {
            Log::warning('No se pudo eliminar el mensaje del webmail.', ['exception_type' => $e::class]);

            return back()->with('error', 'No se pudo eliminar el mensaje.');
        }
    }

    /**
     * Elimina todos los mensajes de una conversación.
     */
    public function deleteConversation(Request $request)
    {
        $password = $this->webmailPassword();
        if ($password === null) {
            return redirect()->route('admin.webmail.login');
        }

        $uids = $request->input('uids', []);
        
        if (empty($uids)) {
            return back()->with('error', 'No se especificaron mensajes para eliminar.');
        }

        try {
            $client = $this->makeClient(auth()->user()->email, $password);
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
                    Log::warning('No se pudo eliminar un mensaje del webmail.', ['exception_type' => $e::class]);
                }
            }

            $message = $deletedCount > 1 
                ? "{$deletedCount} mensajes eliminados de la conversación."
                : "Mensaje eliminado.";

            return redirect()->route('admin.webmail.index')->with('success', $message);

        } catch (\Exception $e) {
            Log::warning('No se pudo eliminar la conversación del webmail.', ['exception_type' => $e::class]);

            return back()->with('error', 'No se pudo eliminar la conversación.');
        }
    }

    private function webmailPassword(): ?string
    {
        $encrypted = Session::get('webmail_credentials');
        if (is_string($encrypted)) {
            try {
                $credentials = Crypt::decrypt($encrypted);
                if ($credentials['email'] === auth()->user()->email && $credentials['expires_at'] > now()->timestamp) {
                    return $credentials['password'];
                }
            } catch (DecryptException) {
                // La conexión requiere autenticar el buzón de nuevo.
            }
        }

        $this->forgetWebmail();

        return null;
    }

    private function forgetWebmail(): void
    {
        Session::forget(['webmail_credentials', 'webmail_email', 'webmail_password']);
    }

    protected function makeClient($email, $password)
    {
        $encryption = config('services.webmail.encryption');
        if (! in_array($encryption, ['ssl', 'tls', 'starttls'], true)) {
            throw new \RuntimeException('El webmail requiere una conexión IMAP cifrada.');
        }

        return (new ClientManager())->make([
            'host' => config('services.webmail.host'),
            'port' => config('services.webmail.port'),
            'encryption' => $encryption,
            'validate_cert' => true,
            'username' => $email,
            'password' => $password,
            'protocol' => 'imap',
        ]);
    }
}
