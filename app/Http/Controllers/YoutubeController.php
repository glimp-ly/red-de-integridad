<?php

namespace App\Http\Controllers;

use App\Services\YoutubeRss;
use Illuminate\Http\Request;

class YoutubeController extends Controller
{
    public function index(Request $request, YoutubeRss $yt)
    {
        $limit   = $request->integer('limit', 12);
        $refresh = $request->boolean('refresh', false);

        $videos = $yt->latest(limit: $limit, refresh: $refresh);

        return view('youtube.index', compact('videos'));
    }



    //    /videos?refresh=1 PONER ENTO EN EL NAVEGADOR PARA ACTUALIZAR CUANDO SE SUBE NUEVO VIDEO EN YOUTUBE
}
