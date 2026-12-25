# Klasifikasi Tabel dan Peta Backend Builder Survey

## Klasifikasi

| Tabel | Jenis | Surface API | Generator / implementasi |
|---|---|---|---|
| `lms_question_category` | master | CRUD kategori | `scaffoldv4` LMS, full CRUD |
| `lms_question_category_item` | mapping | assign/unassign/replace kategori soal | action kustom, bukan CRUD |
| `survey_instrument` | aggregate master | CRUD | `scaffoldv4` full CRUD; delete dibatasi jika sudah memiliki version |
| `survey_instrument_version` | versioned aggregate | draft CRUD + publish/retire/clone | `scaffoldv4` + `scaffold-action` + publish snapshot kustom |
| `survey_dimension` | child configuration | CRUD selama version draft | `scaffoldv4`, lifecycle guard kustom |
| `survey_version_question` | snapshot/mapping | assign/reorder/remove pada draft | action kustom; tidak ada generic CRUD |
| `survey_version_question_option` | immutable snapshot | dibaca melalui detail version/form | tidak ada endpoint mutasi langsung |
| `survey_campaign` | aggregate workflow | CRUD draft + schedule/activate/close/cancel | `scaffoldv4` partial + `scaffold-action` + guard kustom |
| `survey_campaign_audience` | child configuration | CRUD draft + preview/materialize | `scaffoldv4` + action kustom |
| `survey_participant` | transaction/internal | list/detail/import/revoke/resend | `scaffoldv4` read-only + workflow kustom; hash tidak diekspos |
| `survey_campaign_target` | child configuration | CRUD sebelum campaign terminal | `scaffoldv4` + guard kustom |
| `survey_response` | transaction aggregate | admin list/detail; respondent start/autosave/submit; invalidate | `scaffoldv4` read-only + workflow kustom |
| `survey_answer` | transaction detail | melalui response form/detail | tidak ada generic CRUD |
| `survey_answer_option` | mapping transaction | melalui autosave/submit | tidak ada generic CRUD |
| `survey_response_score` | derived transaction | melalui response/detail/readmodel | query-only |
| `survey_measurement_run` | async workflow | run/status/refresh | action/job kustom |
| `survey_measurement_result` | derived result | melalui analytics readmodel | query-only |

## Read model

| Object | Jenis | Endpoint |
|---|---|---|
| `vw_survey_campaign_summary` | view | `GET /api/survey/analytics/campaign-summary` |
| `vw_survey_dimension_statistics` | view | `GET /api/survey/analytics/dimension-statistics` |
| `vw_survey_question_statistics` | view | `GET /api/survey/analytics/question-statistics` |
| `vw_survey_option_distribution` | view | `GET /api/survey/analytics/option-distribution` |
| `vw_survey_latest_target_achievement` | view | `GET /api/survey/analytics/latest-target-achievement` |
| `mv_survey_daily_response_statistics` | materialized view | `GET /api/survey/analytics/daily-response-statistics` |

Materialized view direfresh oleh workflow measurement setelah commit. Refresh biasa dipakai ketika view belum pernah terisi; `REFRESH MATERIALIZED VIEW CONCURRENTLY` dapat dipakai setelah unique index tersedia.

## Perintah generator

Semua perintah dijalankan melalui container dan selalu didahului `--dry-run`:

```bash
podman exec superapps-kampus php artisan core:module:scaffoldv4 Survey --table=survey_instrument --folder=Instrument --route=instruments --mode=create-new --action=index,show,store,update,destroy --bulk=0 --interactive=0 --connection=pgsql
podman exec superapps-kampus php artisan core:module:scaffoldv4 Survey --table=survey_instrument_version --folder=Version --route=instrument-versions --mode=incremental --action=index,show,store,update,destroy --bulk=0 --interactive=0 --connection=pgsql
podman exec superapps-kampus php artisan core:module:scaffoldv4 Survey --table=survey_dimension --folder=Dimension --route=dimensions --mode=incremental --action=index,show,store,update,destroy --bulk=0 --interactive=0 --connection=pgsql
podman exec superapps-kampus php artisan core:module:scaffoldv4 Survey --table=survey_campaign --folder=Campaign --route=campaigns --mode=incremental --action=index,show,store,update --bulk=0 --interactive=0 --connection=pgsql
podman exec superapps-kampus php artisan core:module:scaffoldv4 Survey --table=survey_campaign_audience --folder=Audience --route=campaign-audiences --mode=incremental --action=index,show,store,update,destroy --bulk=0 --interactive=0 --connection=pgsql
podman exec superapps-kampus php artisan core:module:scaffoldv4 Survey --table=survey_campaign_target --folder=Target --route=campaign-targets --mode=incremental --action=index,show,store,update,destroy --bulk=0 --interactive=0 --connection=pgsql
podman exec superapps-kampus php artisan core:module:scaffoldv4 Survey --table=survey_response --folder=Response --route=responses --mode=incremental --action=index,show --bulk=0 --interactive=0 --connection=pgsql
podman exec superapps-kampus php artisan core:module:scaffoldv4 Survey --table=survey_participant --folder=Participant --route=participants --mode=incremental --action=index,show --bulk=0 --interactive=0 --connection=pgsql
podman exec superapps-kampus php artisan core:module:scaffold-action Survey --table=survey_instrument_version --folder=Version --route=instrument-versions --status=published,retired --connection=pgsql
podman exec superapps-kampus php artisan core:module:scaffold-action Survey --table=survey_campaign --folder=Campaign --route=campaigns --status=scheduled,active,closed,cancelled --connection=pgsql
podman exec superapps-kampus php artisan core:module:scaffoldv4 LMS --table=lms_question_category --folder=Assessment/QuestionCategory --route=assessment/question-categories --mode=incremental --action=index,show,store,update,destroy --bulk=0 --interactive=0 --connection=pgsql
```

Readmodel digenerate dengan `core:module:readmodel` setelah migration view diterapkan ke PostgreSQL agar introspeksi kolom akurat.

Baseline deployment berada pada migration `2026_08_12_085000_install_survey_framework.php`. Migration ini memakai dua file DDL canonical di folder ini, tidak melakukan apa pun bila seluruh 17 tabel sudah tersedia, dan gagal tertutup bila mendeteksi schema parsial.
