<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Publication;
use App\Services\YoutubeRss;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PublicationController extends Controller
{
    public function index()
    {
        $publications = Publication::orderBy('published_at', 'desc')
                                   ->orderBy('created_at', 'desc')
                                   ->paginate(6);
        return view('admin.publications.index', compact('publications'));
    }

    public function create()
    {
        return view('admin.publications.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|string',
            'file' => 'required|file|max:51200', // 50MB max
            'published_at' => 'required|date',
        ]);

        $file = $request->file('file');
        // Use original filename
        $filename = $file->getClientOriginalName();
        // Ensure unique filename to avoid overwrites if needed, or just overwrite. 
        // User asked for "same name", so we try to keep it. 
        // If we want to avoid collisions we might prepend timestamp, but user specifically asked for "same name".
        // Let's stick to storeAs with original name.
        $path = $file->storeAs('publications', $filename, 'public');
        
        // Format size
        $size = $file->getSize();
        $formattedSize = $this->formatBytes($size);

        Publication::create([
            'title' => $request->title,
            'description' => $request->description,
            'type' => $request->type,
            'file_path' => $path,
            'file_size' => $formattedSize,
            'published_at' => $request->published_at,
        ]);

        return redirect()->route('admin.publications.index')->with('success', 'Publicación creada correctamente.');
    }

    public function edit(Publication $publication)
    {
        return view('admin.publications.edit', compact('publication'));
    }

    public function update(Request $request, Publication $publication)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|string',
            'file' => 'nullable|file|max:51200', // Optional on update
            'published_at' => 'required|date',
        ]);

        $data = [
            'title' => $request->title,
            'description' => $request->description,
            'type' => $request->type,
            'published_at' => $request->published_at,
        ];

        if ($request->hasFile('file')) {
            // Delete old file
            if ($publication->file_path) {
                Storage::disk('public')->delete($publication->file_path);
            }

            $file = $request->file('file');
            $filename = $file->getClientOriginalName();
            $path = $file->storeAs('publications', $filename, 'public');
            
            $size = $file->getSize();
            $formattedSize = $this->formatBytes($size);

            $data['file_path'] = $path;
            $data['file_size'] = $formattedSize;
        }

        $publication->update($data);

        return redirect()->route('admin.publications.index')->with('success', 'Publicación actualizada correctamente.');
    }

    public function destroy(Publication $publication)
    {
        if ($publication->file_path) {
            Storage::disk('public')->delete($publication->file_path);
        }
        $publication->delete();
        return redirect()->route('admin.publications.index')->with('success', 'Publicación eliminada.');
    }

    public function refreshVideos(YoutubeRss $yt)
    {
        $yt->latest(refresh: true);
        return redirect()->route('admin.publications.index')->with('success', 'Videos de YouTube sincronizados.');
    }

    private function formatBytes($bytes, $precision = 2) { 
        $units = array('B', 'KB', 'MB', 'GB', 'TB'); 
    
        $bytes = max($bytes, 0); 
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024)); 
        $pow = min($pow, count($units) - 1); 
    
        // Uncomment one of the following alternatives
        $bytes /= pow(1024, $pow);
        // $bytes /= (1 << (10 * $pow)); 
    
        return round($bytes, $precision) . ' ' . $units[$pow]; 
    }
}
