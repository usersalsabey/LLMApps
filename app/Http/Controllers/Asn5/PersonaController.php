<?php

namespace App\Http\Controllers\Asn5;

use App\Http\Controllers\Controller;
use App\Models\AiPersona;
use Illuminate\Http\Request;

class PersonaController extends Controller
{
    public function index(Request $request)
    {
        return $this->page($request, new AiPersona());
    }

    public function create(Request $request)
    {
        return $this->page($request, new AiPersona());
    }

    public function edit(Request $request, AiPersona $persona)
    {
        $this->owner($request, $persona);

        return $this->page($request, $persona);
    }

    public function store(Request $request)
    {
        $persona = $request->user()->aiPersonas()->create($this->validated($request));

        return $request->expectsJson()
            ? response()->json($persona, 201)
            : to_route('asn5.personas.index')->with('status', 'Persona disimpan.');
    }

    public function update(Request $request, AiPersona $persona)
    {
        $this->owner($request, $persona);
        $persona->update($this->validated($request));

        return $request->expectsJson()
            ? response()->json($persona)
            : to_route('asn5.personas.index')->with('status', 'Persona diperbarui.');
    }

    public function destroy(Request $request, AiPersona $persona)
    {
        $this->owner($request, $persona);
        $persona->delete();

        return $request->expectsJson()
            ? response()->noContent()
            : to_route('asn5.personas.index')->with('status', 'Persona dihapus.');
    }

    private function page(Request $request, AiPersona $persona)
    {
        $personas = $request->user()->aiPersonas()->latest()->get();

        return $request->expectsJson()
            ? response()->json($persona->exists ? $persona : $personas)
            : view('asn5.personas', compact('personas', 'persona'));
    }

    private function owner(Request $request, AiPersona $persona): void
    {
        abort_unless((int) $persona->user_id === (int) $request->user()->id, 403);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'system_prompt' => 'required|string|max:5000',
            'default_model' => 'nullable|string|max:100',
            'temperature' => 'required|numeric|between:0,2',
            'top_p' => 'required|numeric|between:0,1',
            'num_ctx' => 'required|integer|min:512|max:32768',
            'max_tokens' => 'nullable|integer|min:1',
            'is_default' => 'sometimes|boolean',
        ]);
    }
}
