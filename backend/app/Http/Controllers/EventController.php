<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Support\LogKonteks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EventController extends Controller
{
    public function index()
    {
        return response()->json(Event::withCount('registrations')->get(), 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'location' => 'required|string|max:255',
            'event_date' => 'required|date',
            'quota' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
        ]);

        $event = Event::create($validated);

        Log::info('Event berhasil disimpan', LogKonteks::buat(
            aksi: 'menyimpan event baru',
            sebab: 'input lolos validasi',
            tambahan: ['event_id' => $event->id],
        ));

        return response()->json([
            'message' => 'Event berhasil dibuat',
            'data' => $event
        ], 201);
    }

    public function show($id)
    {
        $event = Event::find($id);

        if (!$event) {
            return response()->json(['message' => 'Event tidak ditemukan'], 404);
        }

        return response()->json($event, 200);
    }

    public function update(Request $request, $id)
    {
        $event = Event::find($id);

        if (!$event) {
            return response()->json(['message' => 'Event tidak ditemukan'], 404);
        }

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
            'location' => 'sometimes|required|string|max:255',
            'event_date' => 'sometimes|required|date',
            'quota' => 'sometimes|required|integer|min:1',
            'price' => 'sometimes|required|numeric|min:0',
        ]);

        $event->update($validated);

        Log::info('Event berhasil diperbarui', LogKonteks::buat(
            aksi: 'memperbarui event',
            sebab: 'input lolos validasi',
            tambahan: ['event_id' => $event->id, 'field_diubah' => array_keys($validated)],
        ));

        return response()->json([
            'message' => 'Event berhasil diperbarui',
            'data' => $event
        ], 200);
    }

    public function destroy($id)
    {
        $event = Event::find($id);

        if (!$event) {
            return response()->json(['message' => 'Event tidak ditemukan'], 404);
        }

        if ($event->registrations()->exists()) {
            Log::warning('Event gagal dihapus', LogKonteks::buat(
                aksi: 'menghapus event',
                sebab: 'event sudah memiliki pendaftar',
                tambahan: ['event_id' => $event->id],
            ));

            return response()->json([
                'message' => 'Event tidak dapat dihapus karena sudah memiliki pendaftar.'
            ], 409);
        }

        $event->delete();

        Log::info('Event berhasil dihapus', LogKonteks::buat(
            aksi: 'menghapus event',
            sebab: 'permintaan pengguna',
            tambahan: ['event_id' => $event->id],
        ));

        return response()->json(['message' => 'Event berhasil dihapus'], 200);
    }
}