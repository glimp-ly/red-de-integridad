<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        // Solo publicaciones publicadas (published_at no nulo)
        $publicationsCount = Publication::whereNotNull('published_at')->count();
        
        // Recientes: publicaciones publicadas en las últimas 24 horas
        $recentUploadsCount = Publication::whereNotNull('published_at')
            ->where('published_at', '>=', now()->subDay())
            ->count();
        
        // Solo usuarios con rol 'admin'
        $usersCount = User::role('admin')->count();

        return view('admin.dashboard', compact('publicationsCount', 'recentUploadsCount', 'usersCount'));
    }
}
