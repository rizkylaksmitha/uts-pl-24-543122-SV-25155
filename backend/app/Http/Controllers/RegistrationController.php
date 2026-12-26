<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Support\LogKonteks;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RegistrationController extends Controller
{
    private const EMAIL_GANDA = 'Email ini sudah terdaftar pada event tersebut.';

    /** Daftar event untuk peserta, tanpa login. */
    public function index()
    {
        $events = Event::withCount('registrations')->orderBy('event_date')->get();

        return response()->json($events->map(fn (Event $event) => [
            'id' => $event->id,
            'title' => $event->title,
            'description' => $event->description,
            'location' => $event->location,
            'event_date' => $event->event_date,
            'price' => $event->price,
            'sisa_kuota' => max(0, $event->quota - $event->registrations_count),
            'pendaftaran_dibuka' => $event->pendaftaranDibuka(),
        ]));
    }

    /** Peserta mendaftar ke satu event. */
    public function store(Request $request, int $event)
    {
        if (! Event::whereKey($event)->exists()) {
            return response()->json(['message' => 'Event tidak ditemukan'], 404);
        }

        // Budi@x.com dan budi@x.com dianggap email yang sama.
        if (is_string($request->email)) {
            $request->merge(['email' => mb_strtolower(trim($request->email))]);
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('registrations')->where('event_id', $event),
            ],
        ], ['email.unique' => self::EMAIL_GANDA]);

        [$pendaftaran, $sisaKuota] = DB::transaction(function () use ($event, $data) {
            // Baris event dikunci supaya dua orang yang mendaftar bersamaan
            // tidak sama-sama mendapat kursi terakhir.
            $terkunci = Event::lockForUpdate()->findOrFail($event);
            $sisa = $terkunci->quota - $terkunci->registrations()->count();

            if (! $terkunci->pendaftaranDibuka()) {
                throw ValidationException::withMessages(['event' => 'Pendaftaran sudah ditutup sejak H-1 berakhir.']);
            }

            if ($sisa <= 0) {
                throw ValidationException::withMessages(['event' => 'Kuota event sudah penuh.']);
            }

            try {
                return [$terkunci->registrations()->create($data), $sisa - 1];
            } catch (UniqueConstraintViolationException) {
                // Lolos validasi karena dikirim bersamaan, tetapi ditolak database.
                throw ValidationException::withMessages(['email' => self::EMAIL_GANDA]);
            }
        });

        // Nama dan email peserta sengaja tidak dicatat.
        Log::info('Peserta berhasil mendaftar', LogKonteks::buat(
            aksi: 'mendaftar event',
            sebab: 'kuota tersedia dan pendaftaran masih dibuka',
            tambahan: ['event_id' => $event, 'registration_id' => $pendaftaran->id],
        ));

        return response()->json(['message' => 'Pendaftaran berhasil.', 'sisa_kuota' => $sisaKuota], 201);
    }
}