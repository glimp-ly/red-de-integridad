<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Observatory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class ObservatoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $observatorios = Observatory::orderBy('created_at', 'desc')->paginate(10);
        return view('admin.observatorios.index', compact('observatorios'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.observatorios.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'tipo' => 'required|in:estadisticas,fiscalizacion,legal,instituciones,denuncias,sociedad-civil,regional',
            'titulo' => 'required|string|max:255',
            'descripcion' => 'required|string|max:1000',
            'url' => 'required|url|max:500',
            'imagen' => 'required|image|mimes:jpeg,jpg,png,webp|max:2048',
        ]);

        // Handle image upload
        if ($request->hasFile('imagen')) {
            $image = $request->file('imagen');
            $imageName = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
            $image->move(public_path('observatorio_Img'), $imageName);
            $validated['imagen'] = $imageName;
        }

        Observatory::create($validated);

        return redirect()->route('admin.observatorios.index')
            ->with('success', 'Recurso del observatorio creado exitosamente.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Observatory $observatorio)
    {
        return view('admin.observatorios.edit', compact('observatorio'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Observatory $observatorio)
    {
        $validated = $request->validate([
            'tipo' => 'required|in:estadisticas,fiscalizacion,legal,instituciones,denuncias,sociedad-civil,regional',
            'titulo' => 'required|string|max:255',
            'descripcion' => 'required|string|max:1000',
            'url' => 'required|url|max:500',
            'imagen' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
        ]);

        // Handle image upload
        if ($request->hasFile('imagen')) {
            // Delete old image
            if ($observatorio->imagen && File::exists(public_path('observatorio_Img/' . $observatorio->imagen))) {
                File::delete(public_path('observatorio/' . $observatorio->imagen));
            }

            $image = $request->file('imagen');
            $imageName = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
            $image->move(public_path('observatorio'), $imageName);
            $validated['imagen'] = $imageName;
        }

        $observatorio->update($validated);

        return redirect()->route('admin.observatorios.index')
            ->with('success', 'Recurso del observatorio actualizado exitosamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Observatory $observatorio)
    {
        // Delete image file
        if ($observatorio->imagen && File::exists(public_path('observatorio_Img/' . $observatorio->imagen))) {
            File::delete(public_path('observatorio/' . $observatorio->imagen));
        }

        $observatorio->delete();

        return redirect()->route('admin.observatorios.index')
            ->with('success', 'Recurso del observatorio eliminado exitosamente.');
    }
}
