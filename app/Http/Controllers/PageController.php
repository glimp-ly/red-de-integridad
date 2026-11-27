<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Publication;
use App\Models\Actividad;
use App\Services\YoutubeRss;
use App\Models\Observatory;
use Illuminate\Support\Facades\Mail;

class PageController extends Controller
{
    // Página HOME
    public function home() {
        return view('home');
    }

    // Buscador de Obras Públicas - INFOBRAS
    public function buscadorObras() {
        return view('pages.buscador-infobras');
    }

    // Página ¿QUIÉNES SOMOS?
    public function about() {
        return view('pages.about');
    }

    // Página ¿QUÉ HACEMOS?
    public function services() {
        return view('pages.services');
    }

    // Página PUBLICACIONES
    public function publications(YoutubeRss $yt)
    {
        // Obtener publicaciones ordenadas por fecha de publicación (más recientes primero)
        // Si hay varias del mismo día, ordenar por hora de creación
        $publications = Publication::orderBy('published_at', 'desc')
                                   ->orderBy('created_at', 'desc')
                                   ->get();
        
        // Obtener videos de YouTube
        $videos = $yt->latest();
        
        return view('pages.publications', compact('publications', 'videos'));
    }

    // Página ACTIVIDADES
    public function actividades()
    {
        $actividades = Actividad::orderBy('activity_date', 'desc')->paginate(9);
        return view('pages.actividades', compact('actividades'));
    }

    // Página OBSERVATORIO
    public function observatory() {
        $observatorios = Observatory::orderBy('created_at', 'desc')->paginate(9);
        return view('pages.observatory', compact('observatorios'));
    }

    // Página VEEDURÍA
    public function veeduria()
    {
        return view('pages.veeduria');
    }

    // Página CONTACTO
    public function contact() {
        return view('pages.contact');
    }

    // Procesar formulario de contacto
    public function processContact(Request $request) {
        $request->validate([
            'firstName' => 'required|string',
            'lastName'  => 'required|string',
            'email'     => 'required|email',
            'subject'   => 'required|string',
            'message'   => 'required|string',
            'agreeTerms'=> 'required',
        ]);

        // Destinatario fijo solicitado
        $to = 'contacto@reddeintegridadlambayeque.org';

        // Datos para el correo
        $data = $request->only('firstName', 'lastName', 'email', 'subject', 'message');

        // Enviar correo (usando facade Mail)
        // Nota: MAIL_FROM_ADDRESS debe estar configurado en .env para que funcione el envío real.
        try {
            Mail::send([], [], function ($message) use ($data, $to) {
                $message->to($to)
                        ->from($to, $data['firstName'] . ' ' . $data['lastName']) // "Nombre Apellido" <contacto@...>
                        ->subject('Nuevo mensaje web: ' . $data['subject'])
                        ->replyTo($data['email']) // Para que al dar "Responder" responda al usuario
                        ->html("
                            <h3>Nuevo mensaje de contacto web</h3>
                            <p><strong>De:</strong> {$data['firstName']} {$data['lastName']} ({$data['email']})</p>
                            <p><strong>Asunto:</strong> {$data['subject']}</p>
                            <hr>
                            <p><strong>Mensaje:</strong></p>
                            <p>{$data['message']}</p>
                        ");
            });

            return back()->with('success', '¡Mensaje enviado correctamente! Nos pondremos en contacto pronto.');

        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['global' => 'Error al enviar el mensaje. Por favor, intenta más tarde o contáctanos por redes sociales.']);
        }
    }
}
