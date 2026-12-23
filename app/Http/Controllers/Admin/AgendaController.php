<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AgendaDataRequest;
use App\Models\Agenda;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgendaController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Agenda::query()->latest('tanggal_kegiatan')->paginate(25));
    }

    public function store(AgendaDataRequest $request): JsonResponse
    {
        $agenda = Agenda::create([
            ...$request->validated(),
            'created_by' => $request->user()->getAuthIdentifier(),
        ]);

        activity()
            ->causedBy($request->user())
            ->performedOn($agenda)
            ->log('agenda.created');

        return response()->json([
            'message' => 'Agenda berhasil dibuat.',
            'data' => $agenda,
        ], 201);
    }

    public function show(Agenda $agenda): JsonResponse
    {
        return response()->json(['data' => $agenda]);
    }

    public function update(AgendaDataRequest $request, Agenda $agenda): JsonResponse
    {
        $agenda->update($request->validated());

        activity()
            ->causedBy($request->user())
            ->performedOn($agenda)
            ->log('agenda.updated');

        return response()->json([
            'message' => 'Agenda berhasil diperbarui.',
            'data' => $agenda->refresh(),
        ]);
    }

    public function destroy(Request $request, Agenda $agenda): JsonResponse
    {
        $agenda->delete();

        activity()
            ->causedBy($request->user())
            ->performedOn($agenda)
            ->log('agenda.deleted');

        return response()->json(['message' => 'Agenda berhasil dihapus.']);
    }
}
