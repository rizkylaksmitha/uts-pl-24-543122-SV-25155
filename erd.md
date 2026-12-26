# ERD: Pendaftaran Peserta Event

```mermaid
erDiagram
    EVENTS ||--o{ REGISTRATIONS : "memiliki"
    EVENTS {
        bigint id PK
        string title
        text description
        string location
        date event_date
        int quota
        decimal price
    }
    REGISTRATIONS {
        bigint id PK
        bigint event_id FK
        string name
        string email
        timestamp created_at
        timestamp updated_at
    }
```

Satu event memiliki nol atau banyak pendaftaran. Satu pendaftaran selalu milik
tepat satu event.

## Aturan yang ditegakkan database

| Aturan | Cara menegakkan |
|---|---|
| Email hanya sekali per event (AC 2) | `unique(event_id, email)` |
| Pendaftaran harus milik event yang ada | foreign key `event_id` ke `events.id` |
| Event berpendaftar tidak bisa dihapus (AC 4) | foreign key dengan `restrict on delete` |
| Nama dan email wajib diisi | kolom `name` dan `email` tidak nullable |

## Aturan yang ditegakkan aplikasi

| Aturan | Alasan tidak di database |
|---|---|
| Kuota (AC 1) | Perlu menghitung baris tabel lain. Dicek di dalam transaksi dengan baris event dikunci. |
| Penutupan H-1 (AC 3) | Bergantung pada waktu sekarang di zona WIB. |