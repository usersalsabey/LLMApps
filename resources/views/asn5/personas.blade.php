@extends('adminlte::page')

@section('title', 'Persona AI')

@section('content')
    @if (session('status')) <div class="alert alert-success">{{ session('status') }}</div> @endif
    @if ($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif

    <form method="POST" class="card card-body"
          action="{{ $persona->exists ? route('asn5.personas.update', $persona) : route('asn5.personas.store') }}">
        @csrf
        @if ($persona->exists) @method('PUT') @endif

        @foreach (['name' => 'Nama', 'description' => 'Deskripsi', 'default_model' => 'Model', 'temperature' => 'Temperature', 'top_p' => 'Top P', 'num_ctx' => 'Num Ctx', 'max_tokens' => 'Max Tokens'] as $field => $label)
            <label>{{ $label }}</label>
            <input class="form-control mb-2" name="{{ $field }}"
                   value="{{ old($field, $persona->$field ?? ['temperature' => 0.7, 'top_p' => 0.9, 'num_ctx' => 4096][$field] ?? '') }}">
        @endforeach

        <label>System Prompt</label>
        <textarea class="form-control mb-2" name="system_prompt" rows="6">{{ old('system_prompt', $persona->system_prompt) }}</textarea>
        <button class="btn btn-primary">Simpan</button>
    </form>

    <table class="table bg-white">
        @foreach ($personas as $item)
            <tr>
                <td>{{ $item->name }}</td>
                <td>{{ $item->description }}</td>
                <td class="text-right">
                    <a class="btn btn-sm btn-warning" href="{{ route('asn5.personas.edit', $item) }}">Ubah</a>
                    <form class="d-inline" method="POST" action="{{ route('asn5.personas.destroy', $item) }}">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-danger">Hapus</button>
                    </form>
                </td>
            </tr>
        @endforeach
    </table>
@endsection
