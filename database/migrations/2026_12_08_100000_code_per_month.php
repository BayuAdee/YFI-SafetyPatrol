<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Kode TRF mulai lagi dari 001 tiap bulan (WIB), urut waktu input. Dihitung di view, tidak disimpan:
// tanggal input yang dikoreksi langsung ikut menomori ulang. Kode hanya unik dalam satu bulan; id tetap kunci.
// ponytail: row_number atas seluruh tabel tiap query, pakai kolom tersimpan bila temuan sudah puluhan ribu.
return new class extends Migration
{
    private const VIEW = <<<'SQL'
create view v_findings as
select f.*,
       'TRF-' || lpad(%s, 3, '0') as code,
       case when r.finding_id is null then 'open' else 'closed' end as status,
       r.closed_at, r.photo_after, r.score_after, r.rank_after, r.closed_by
from findings f
left join resolutions r on r.finding_id = f.id;
SQL;

    public function up(): void
    {
        DB::unprepared('drop view v_findings; '.sprintf(self::VIEW,
            "(row_number() over (partition by date_trunc('month', f.created_at at time zone 'Asia/Jakarta') order by f.created_at, f.id))::text"));
    }

    public function down(): void
    {
        DB::unprepared('drop view v_findings; '.sprintf(self::VIEW, 'f.id::text'));
    }
};
