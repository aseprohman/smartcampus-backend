# Jadwal Kelas Widget Calendar

Endpoint ini menyiapkan data jadwal kelas untuk plugin React Big Calendar di frontend.

## Endpoint

`GET /api/akademik/jadwal/kelas/widget`

## Permission

`akademik.jadwal.kelas.widget`

## Query Parameters

| Name | Type | Required | Description |
| --- | --- | --- | --- |
| `id_tahun_akademik` | integer | yes | Tahun akademik jadwal. |
| `id_prodi` | integer | no | Filter program studi. |
| `id_prodi_kelas` | integer | no | Filter kelas program studi. |
| `id_hari` | integer | no | Filter hari. |
| `is_online` | integer | no | Filter kelas online. Gunakan `1` untuk online dan `0` untuk offline. |

## Sample Request

```http
GET /api/akademik/jadwal/kelas/widget?id_tahun_akademik=57&id_prodi=12&id_prodi_kelas=8&is_online=1
Authorization: Bearer {token}
X-Request-Id: req-20260710-001
Accept: application/json
```

## Sample Success Response

```json
{
  "success": true,
  "message": "Jadwal kelas widget retrieved successfully.",
  "data": {
    "filters": {
      "id_tahun_akademik": 57,
      "id_prodi": 12,
      "id_prodi_kelas": 8,
      "id_hari": null,
      "is_online": 1
    },
    "summary": {
      "total_jadwal": 2,
      "total_ruangan": 2,
      "total_matkul": 2,
      "total_dosen_mengajar": 3,
      "total_kelas_online": 1,
      "total_kelas_offline": 1
    },
    "columns": [
      "jadwal_id",
      "tahun_akademik",
      "prodi_id",
      "prodi",
      "kode_prodi",
      "kelas_program",
      "kelas",
      "kode_matkul",
      "mata_kuliah",
      "singkatan_matkul",
      "hari",
      "hari_id",
      "jam",
      "jam_start",
      "jam_end",
      "ruangan",
      "ruangan_id",
      "dosen",
      "sks",
      "kapasitas",
      "kuota_program",
      "periode_mulai",
      "periode_selesai",
      "status"
    ],
    "rows": [
      {
        "jadwal_id": 1042,
        "tahun_akademik": "2025/2026 Genap",
        "prodi_id": 12,
        "prodi": "Informatika",
        "kode_prodi": "IF",
        "kelas_program": "Reguler",
        "kelas": "IF-A",
        "kode_matkul": "IF2201",
        "mata_kuliah": "Algoritma dan Pemrograman",
        "singkatan_matkul": "ALG",
        "hari": "Senin",
        "hari_id": 1,
        "jam": "08:00 - 09:40",
        "jam_start": "08:00:00",
        "jam_end": "09:40:00",
        "ruangan": "LAB-1 - Laboratorium Komputer 1",
        "ruangan_id": 8,
        "dosen": [
          "Asep Rahman",
          "Dini Lestari"
        ],
        "sks": 3,
        "kapasitas": 35,
        "kuota_program": 35,
        "periode_mulai": "2026-02-02",
        "periode_selesai": "2026-06-12",
        "status": {
          "final": true,
          "validasi": true,
          "online": false
        }
      },
      {
        "jadwal_id": 1043,
        "tahun_akademik": "2025/2026 Genap",
        "prodi_id": 12,
        "prodi": "Informatika",
        "kode_prodi": "IF",
        "kelas_program": "Reguler",
        "kelas": "IF-B",
        "kode_matkul": "IF2302",
        "mata_kuliah": "Basis Data",
        "singkatan_matkul": "BD",
        "hari": "Rabu",
        "hari_id": 3,
        "jam": "10:00 - 11:40",
        "jam_start": "10:00:00",
        "jam_end": "11:40:00",
        "ruangan": "ONLINE - Kelas Daring",
        "ruangan_id": 21,
        "dosen": [
          "Rina Permata"
        ],
        "sks": 3,
        "kapasitas": 40,
        "kuota_program": 40,
        "periode_mulai": "2026-02-02",
        "periode_selesai": "2026-06-12",
        "status": {
          "final": true,
          "validasi": false,
          "online": true
        }
      }
    ],
    "events": [
      {
        "id": "1042",
        "title": "ALG - IF-A",
        "start": "2026-02-02T08:00:00+07:00",
        "end": "2026-02-02T09:40:00+07:00",
        "allDay": false,
        "resource": {
          "jadwal_id": 1042,
          "tahun_akademik_id": 57,
          "tahun_akademik": "2025/2026 Genap",
          "prodi_id": 12,
          "prodi": "Informatika",
          "kode_prodi": "IF",
          "kelas_program": "Reguler",
          "kelas": "IF-A",
          "kode_matkul": "IF2201",
          "mata_kuliah": "Algoritma dan Pemrograman",
          "singkatan_matkul": "ALG",
          "hari": "Senin",
          "hari_id": 1,
          "nomor_hari": 1,
          "jam": "08:00 - 09:40",
          "jam_start": "08:00:00",
          "jam_end": "09:40:00",
          "ruangan": "LAB-1 - Laboratorium Komputer 1",
          "ruangan_id": 8,
          "dosen": [
            "Asep Rahman",
            "Dini Lestari"
          ],
          "sks": 3,
          "kapasitas": 35,
          "kuota_program": 35,
          "periode_mulai": "2026-02-02",
          "periode_selesai": "2026-06-12",
          "css_class": "calendar-praktikum",
          "status": {
            "final": true,
            "validasi": true,
            "online": false
          }
        }
      },
      {
        "id": "1043",
        "title": "BD - IF-B",
        "start": "2026-02-04T10:00:00+07:00",
        "end": "2026-02-04T11:40:00+07:00",
        "allDay": false,
        "resource": {
          "jadwal_id": 1043,
          "tahun_akademik_id": 57,
          "tahun_akademik": "2025/2026 Genap",
          "prodi_id": 12,
          "prodi": "Informatika",
          "kode_prodi": "IF",
          "kelas_program": "Reguler",
          "kelas": "IF-B",
          "kode_matkul": "IF2302",
          "mata_kuliah": "Basis Data",
          "singkatan_matkul": "BD",
          "hari": "Rabu",
          "hari_id": 3,
          "nomor_hari": 3,
          "jam": "10:00 - 11:40",
          "jam_start": "10:00:00",
          "jam_end": "11:40:00",
          "ruangan": "ONLINE - Kelas Daring",
          "ruangan_id": 21,
          "dosen": [
            "Rina Permata"
          ],
          "sks": 3,
          "kapasitas": 40,
          "kuota_program": 40,
          "periode_mulai": "2026-02-02",
          "periode_selesai": "2026-06-12",
          "css_class": "calendar-online",
          "status": {
            "final": true,
            "validasi": false,
            "online": true
          }
        }
      }
    ]
  },
  "meta": {
    "correlation_id": "req-20260710-001"
  }
}
```

## React Big Calendar Notes

Use `data.events` as the event source. Use `data.columns` and `data.rows` when the widget also needs a table/list fallback. Convert `start` and `end` to JavaScript `Date` objects before passing them to the calendar:

```ts
const events = response.data.events.map((event) => ({
  ...event,
  start: event.start ? new Date(event.start) : null,
  end: event.end ? new Date(event.end) : null,
}));
```

Rows with incomplete date or time data can return `start: null` and `end: null`. The frontend can hide those rows from the calendar grid and show them in a separate "jadwal belum lengkap" list using the `resource` payload.
